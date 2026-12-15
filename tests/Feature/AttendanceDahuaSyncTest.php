<?php

namespace Tests\Feature;

use App\Models\AttendanceDevice;
use App\Models\AttendanceDeviceCheckpoint;
use App\Models\AttendanceLog;
use App\Models\AttendanceUser;
use App\Services\Attendance\DahuaSdkClient;
use App\Http\Controllers\Attendance\AttendanceWebController;
use App\Http\Controllers\EmpresaChecadorController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AttendanceDahuaSyncTest extends TestCase
{
    private AttendanceDevice $device;

    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('La prueba requiere pdo_sqlite para una base temporal.');
        }

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'services.attendance.dahua' => [
                'scheme' => 'https',
                'username' => 'test-user',
                'password' => 'test-password',
            ],
        ]);

        foreach (glob(database_path('migrations/2026_03_02_*_create_attendance_*_table.php')) as $path) {
            (require $path)->up();
        }
        (require database_path('migrations/2026_11_30_000000_add_driver_to_attendance_devices_table.php'))->up();
        (require database_path('migrations/2026_12_01_000000_make_attendance_device_serial_unique.php'))->up();
        (require database_path('migrations/2026_12_01_000100_add_connect_sync_to_attendance_devices_table.php'))->up();

        $this->travelTo(now()->setDate(2026, 11, 30)->setTime(12, 0));
        $this->device = AttendanceDevice::create([
            'name' => 'Dahua', 'ip' => '192.0.2.25', 'port' => 443, 'driver' => 'dahua',
        ]);
        Http::preventStrayRequests();
    }

    public function test_it_registers_and_edits_unique_serials_on_attendance_devices(): void
    {
        $controller = app(EmpresaChecadorController::class);
        $controller->updateSerial(\Illuminate\Http\Request::create('/', 'PATCH', [
            'registered_serial' => 'DAHUA-OFICINA_01',
        ]), $this->device);
        $this->assertSame('DAHUA-OFICINA_01', $this->device->refresh()->serial);

        $newDevice = [
            'name' => 'Almacén Giralda', 'ip' => '192.0.2.26', 'port' => 37777,
            'driver' => 'dahua_sdk', 'serial' => 'DAHUA-GIRALDA_01',
        ];
        $controller->store(\Illuminate\Http\Request::create('/', 'POST', $newDevice));
        $this->assertDatabaseHas('attendance_devices', [
            'name' => $newDevice['name'], 'serial' => $newDevice['serial'],
        ]);

        $this->expectException(ValidationException::class);
        $controller->updateSerial(\Illuminate\Http\Request::create('/', 'PATCH', [
            'registered_serial' => $newDevice['serial'],
        ]), $this->device);
    }

    public function test_scheduled_connect_requests_preserve_pending_work_and_resume_after_confirmation(): void
    {
        $this->device->update(['driver' => 'dahua_sdk', 'serial' => 'AUTO-01']);
        app(EmpresaChecadorController::class)->issueConnectToken($this->device);
        $headers = ['X-Device-Token' => session()->get('attendance_connect_token.token')];
        $command = 'attendance:request-connect-sync';

        $this->artisan($command)->assertSuccessful();
        $sync = $this->device->refresh()->connect_sync;
        $this->assertSame('pending', $sync['status']);
        $this->assertSame(now()->subDays(30)->timestamp, $sync['from']);
        $this->assertSame(now()->timestamp, $sync['requested_at']);
        $this->assertSame(86400, $sync['to'] - $sync['from']);
        $this->assertFalse($this->device->requestConnectSync());
        $this->travel(20)->minutes();
        $this->artisan($command)->assertSuccessful();
        $this->assertSame($sync, $this->device->refresh()->connect_sync);

        $url = '/api/v1/attendance/devices/AUTO-01/sync';
        $this->getJson($url, $headers)->assertOk()->assertJsonPath('sync.id', $sync['id']);
        $this->postJson($url.'/'.$sync['id'], ['status' => 'completed', 'records' => 0], $headers)->assertOk();
        $this->travel(5)->minutes();
        $this->artisan($command)->assertSuccessful();
        $next = $this->device->refresh()->connect_sync;
        $this->assertNotSame($sync['id'], $next['id']);
        $this->assertSame('pending', $next['status']);
        $this->assertSame($sync['to'] - 300, $next['from']);
        $this->assertSame(86400, $next['to'] - $next['from']);
        $this->assertDatabaseCount('attendance_logs', 0);
    }

    public function test_connect_recovers_a_gap_even_after_a_recent_legacy_sync_and_retries_partial_uploads(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 15)->setTime(10, 0));
        $this->device->update(['driver' => 'dahua_sdk', 'serial' => 'HISTORY']);
        app(EmpresaChecadorController::class)->issueConnectToken($this->device);
        $headers = ['X-Device-Token' => session()->get('attendance_connect_token.token')];
        $url = '/api/v1/attendance/devices/HISTORY';
        $this->device->connect_sync = [
            'id' => 'legacy', 'status' => 'completed', 'records' => 1,
            'from' => now()->subDay()->timestamp, 'to' => now()->timestamp,
        ];
        $this->device->save();
        $recent = ['device_uid' => 30, 'enroll_id' => 2, 'checked_at' => '2026-12-15 09:55:21'];
        $missing = ['device_uid' => 20, 'enroll_id' => 2, 'checked_at' => '2026-12-07 08:00:00'];
        $this->postJson($url.'/ingest', ['logs' => [$recent]], $headers)->assertOk();

        $previousEnd = null;
        $retried = false;
        for ($i = 0; $i < 35; $i++) {
            if ($i > 0) {
                $this->travel(5)->minutes();
            }
            $this->assertTrue($this->device->requestConnectSync(automatic: true));
            $sync = $this->getJson($url.'/sync', $headers)->assertOk()->json('sync');
            $this->assertSame($previousEnd === null ? now()->subDays(30)->timestamp : $previousEnd - 300, $sync['from']);
            $this->assertLessThanOrEqual(86400, $sync['to'] - $sync['from']);
            $this->assertLessThanOrEqual(now()->timestamp, $sync['to']);
            $logs = array_values(array_filter([$recent, $missing], function ($row) use ($sync) {
                $time = \Carbon\CarbonImmutable::parse($row['checked_at'])->timestamp;
                return $time >= $sync['from'] && $time <= $sync['to'];
            }));
            if ($logs) {
                $this->postJson($url.'/ingest', ['logs' => $logs], $headers)->assertOk()
                    ->assertJsonPath('inserted_logs', $retried ? 0 : 1);
                if (! $retried) {
                    $this->postJson($url.'/sync/'.$sync['id'], ['status' => 'failed'], $headers)->assertOk();
                    $retried = true;
                    continue;
                }
            }
            $this->postJson($url.'/sync/'.$sync['id'], ['status' => 'completed', 'records' => count($logs)], $headers)->assertOk();
            $previousEnd = $sync['to'];
            if ($previousEnd === now()->timestamp) {
                break;
            }
        }
        $this->assertTrue($retried);
        $this->assertSame(now()->timestamp, $previousEnd);
        $this->assertDatabaseCount('attendance_logs', 2);
        $this->travel(5)->minutes();
        $this->assertTrue($this->device->requestConnectSync());
        $next = $this->device->refresh()->connect_sync;
        $this->assertSame($previousEnd - 300, $next['from']);
        $this->assertSame(now()->timestamp, $next['to']);
    }

    public function test_connect_recovers_an_older_gap_and_manual_retry_preserves_the_window(): void
    {
        $this->device->update(['driver' => 'dahua_sdk', 'serial' => 'OLDER']);
        app(EmpresaChecadorController::class)->issueConnectToken($this->device);
        $last = now()->subDays(60);
        AttendanceLog::create([
            'attendance_device_id' => $this->device->id, 'device_uid' => 1,
            'enroll_id' => 2, 'checked_at' => $last,
        ]);
        $this->assertTrue($this->device->requestConnectSync());
        $sync = $this->device->refresh()->connect_sync;
        $this->assertSame($last->timestamp - 300, $sync['from']);
        $this->assertFalse($this->device->requestConnectSync());
        $this->travel(16)->minutes();
        $this->assertTrue($this->device->requestConnectSync());
        $retry = $this->device->refresh()->connect_sync;
        $this->assertNotSame($sync['id'], $retry['id']);
        $this->assertSame($sync['from'], $retry['from']);
        $this->assertSame($sync['to'], $retry['to']);
    }

    public function test_scheduled_requests_skip_inactive_unlinked_and_non_sdk_devices(): void
    {
        $this->device->update(['driver' => 'dahua_sdk', 'serial' => 'AUTO-02']);
        $this->artisan('attendance:request-connect-sync')->assertSuccessful();
        $this->assertNull($this->device->refresh()->connect_sync);

        app(EmpresaChecadorController::class)->issueConnectToken($this->device);
        $this->device->update(['is_active' => false]);
        $this->artisan('attendance:request-connect-sync')->assertSuccessful();
        $this->assertNull($this->device->refresh()->connect_sync);

        $this->device->update(['is_active' => true, 'driver' => 'zk']);
        $this->artisan('attendance:request-connect-sync')->assertSuccessful();
        $this->assertNull($this->device->refresh()->connect_sync);
    }

    public function test_connect_status_tracks_contact_and_new_marks_across_pending_and_failed_requests(): void
    {
        $this->device->update(['driver' => 'dahua_sdk', 'serial' => 'STATUS']);
        app(EmpresaChecadorController::class)->issueConnectToken($this->device);
        $token = session()->get('attendance_connect_token.token');
        $headers = ['X-Device-Token' => $token];
        $url = '/api/v1/attendance/devices/STATUS';
        $controller = app(AttendanceWebController::class);
        $status = fn () => $controller->syncStatus(\Illuminate\Http\Request::create('/', 'GET'))->getData(true)[0];

        $this->device->requestConnectSync();
        $this->getJson($url.'/sync')->assertUnauthorized();
        $this->assertNull($status()['contact']);
        $this->assertFalse($status()['online']);
        $this->assertNull($status()['next']);
        $sync = $this->getJson($url.'/sync', $headers)->assertOk()->json('sync');
        $this->assertTrue($status()['online']);
        $this->assertNull($status()['success']);

        $mark = ['device_uid' => 1, 'enroll_id' => 3, 'checked_at' => '2026-11-01 08:00:00'];
        $this->postJson($url.'/ingest', ['logs' => [$mark]], $headers)->assertOk();
        $this->postJson($url.'/ingest', ['logs' => [$mark]], $headers)->assertOk();
        $this->postJson($url.'/sync/'.$sync['id'], ['status' => 'completed', 'records' => 2], $headers)->assertOk();
        $done = $status();
        $this->assertSame(1, $done['inserted']);
        $this->assertSame(2, $done['confirmed']);
        $this->assertSame('01/11/2026 08:00:00', $done['latest']);
        $this->assertSame('30/11/2026 12:00:00', $done['success']);
        $this->assertSame('12:05', $done['next']);
        $this->assertArrayNotHasKey('connect_token_hash', $done);
        $this->assertSame([], $controller->syncStatus(\Illuminate\Http\Request::create('/', 'GET', [
            'device_id' => $this->device->id + 1,
        ]))->getData(true));

        $this->travel(6)->minutes();
        $this->device->requestConnectSync();
        $this->assertFalse($status()['online']);
        $this->assertSame($done['success'], $status()['success']);
        $id = $this->device->refresh()->connect_sync['id'];
        $this->postJson($url.'/sync/'.$id, ['status' => 'failed'], $headers)->assertOk();
        $this->assertTrue($status()['online']);
        $this->assertSame('failed', $status()['status']);
        $this->assertSame($done['inserted'], $status()['inserted']);
        $this->assertSame($done['success'], $status()['success']);

        $this->view('attendance.logs._connect_status', [
            'syncDevices' => collect([$this->device->refresh()]), 'deviceId' => $this->device->id,
        ])->assertSee('Última checada guardada')->assertSee('Actualizar estado')
            ->assertDontSee($token)->assertDontSee(hash('sha256', $token));
    }

    public function test_connect_reads_only_its_own_web_requests_and_retries_without_duplicate_logs(): void
    {
        $this->device->update(['driver' => 'dahua_sdk', 'serial' => 'DAHUA-GIRALDA']);
        app(EmpresaChecadorController::class)->issueConnectToken($this->device);
        $token = session()->get('attendance_connect_token.token');
        $this->assertSame(hash('sha256', $token), $this->device->refresh()->connect_token_hash);

        $sdk = $this->mock(DahuaSdkClient::class);
        $sdk->shouldNotReceive('isConfigured');
        $request = \Illuminate\Http\Request::create('/attendance/logs/sync', 'POST', ['sync_device_id' => $this->device->id]);
        $controller = app(AttendanceWebController::class);
        $controller->syncRecent($request, $sdk);
        $sync = $this->device->refresh()->connect_sync;
        $controller->syncRecent($request, $sdk);
        $this->assertSame($sync, $this->device->refresh()->connect_sync);

        $url = '/api/v1/attendance/devices/'.$this->device->serial;
        $headers = ['X-Device-Token' => $token];
        $this->getJson($url.'/sync')->assertUnauthorized();
        $this->getJson('/api/v1/attendance/devices/UNKNOWN/sync', $headers)->assertUnauthorized();
        $this->getJson($url.'/sync', $headers)->assertOk()->assertJsonPath('sync.id', $sync['id']);

        $record = ['device_uid' => 20, 'enroll_id' => 3, 'checked_at' => '2026-11-30 11:58:00'];
        $this->postJson($url.'/ingest', ['logs' => [$record, $record]], $headers)
            ->assertOk()->assertJsonPath('inserted_logs', 1);
        $this->postJson($url.'/ingest', ['logs' => [$record]], $headers)
            ->assertOk()->assertJsonPath('inserted_logs', 0);
        $this->assertDatabaseCount('attendance_logs', 1);
        $this->postJson($url.'/sync/'.$sync['id'], ['status' => 'completed', 'records' => 1], $headers)->assertOk();
        $this->getJson($url.'/sync', $headers)->assertOk()->assertJsonPath('sync', null);
        $this->assertSame('completed', $this->device->refresh()->connect_sync['status']);
    }

    public function test_logs_list_and_export_the_entire_filtered_period(): void
    {
        $employee = AttendanceUser::create([
            'attendance_device_id' => $this->device->id, 'device_uid' => 1, 'enroll_id' => 1, 'name' => 'Empleado filtrado',
        ]);
        $otherDevice = AttendanceDevice::create([
            'name' => 'Otro reloj', 'ip' => '192.0.2.28', 'port' => 37777, 'driver' => 'dahua_sdk',
        ]);
        $log = fn (int $uid, string $checkedAt, ?int $deviceId = null, int $enrollId = 1) => [
            'attendance_device_id' => $deviceId ?? $this->device->id,
            'device_uid' => $uid,
            'enroll_id' => $enrollId,
            'checked_at' => $checkedAt,
        ];
        AttendanceLog::insert(array_map(fn (int $uid) => $log($uid, '2026-11-29 08:00:00'), range(1, 505)));
        AttendanceLog::insert([
            $log(506, '2026-11-30 07:59:01'),
            $log(507, '2026-11-30 11:45:00'),
            $log(508, '2026-11-28 08:00:00'),
            $log(509, '2026-12-01 00:00:00'),
            $log(510, '2026-11-30 10:00:00', $otherDevice->id),
            $log(511, '2026-11-30 09:00:00', null, 2),
        ]);

        $controller = app(AttendanceWebController::class);
        $filters = ['employee_id' => $employee->id, 'from' => '2026-11-29', 'to' => '2026-11-30'];
        $request = \Illuminate\Http\Request::create('/', 'GET', $filters);
        $view = $controller->index($request)->getData();
        $this->assertSame(507, $view['logs']->total());
        $this->assertSame(100, $view['logs']->count());
        $this->assertSame('2026-11-30 11:45:00', $view['logs']->first()->checked_at->toDateTimeString());

        ob_start();
        try {
            $controller->export(\Illuminate\Http\Request::create('/', 'GET', $filters + ['page' => 2]))->sendContent();
            $csv = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        $rows = explode("\n", trim($csv));
        $this->assertCount(508, $rows);
        $this->assertStringContainsString('2026-11-29 08:00:00', $rows[1]);
        $this->assertStringContainsString('2026-11-30 11:45:00', $rows[507]);

        $incompatible = \Illuminate\Http\Request::create('/', 'GET', $filters + ['device_id' => $otherDevice->id]);
        $view = $controller->index($incompatible)->getData();
        $this->assertSame(0, $view['logs']->total());
    }

    public function test_it_previews_then_imports_only_accepted_events_without_duplicates(): void
    {
        $time = now()->subMinute()->timestamp;
        Http::fake(['https://192.0.2.25/*' => Http::response("found=3\n"
            .$this->record(0, 101, $time)
            .$this->record(1, 102, $time)
            .$this->record(2, 103, $time, '0'))]);

        $this->artisan('attendance:dahua-sync', ['deviceId' => $this->device->id, '--dry-run' => true])
            ->assertSuccessful();
        $this->assertSame(0, AttendanceLog::count());
        $this->assertSame(0, AttendanceDeviceCheckpoint::count());

        $legacy = AttendanceDevice::create(['name' => 'ZKTeco', 'ip' => '192.0.2.26']);
        AttendanceUser::create([
            'attendance_device_id' => $legacy->id, 'device_uid' => 12, 'enroll_id' => 12, 'name' => 'Empleado anterior',
        ]);

        for ($run = 0; $run < 2; $run++) {
            $this->artisan('attendance:dahua-sync', ['deviceId' => $this->device->id])->assertSuccessful();
        }

        $this->assertEquals([101, 102], AttendanceLog::orderBy('device_uid')->pluck('device_uid')->all());
        $log = AttendanceLog::withDeviceUser()->firstOrFail();
        $this->assertSame('Empleado Dahua', $log->user->name);
        $this->assertSame(now()->subMinute()->toDateTimeString(), $log->checked_at->toDateTimeString());
        $this->assertSame(now()->toDateTimeString(), AttendanceDeviceCheckpoint::firstOrFail()->last_timestamp);
    }

    public function test_it_splits_a_truncated_range_before_saving(): void
    {
        $end = now()->timestamp;
        $start = now()->subDay()->timestamp;
        $middle = intdiv($start + $end, 2);
        Http::fake(['https://192.0.2.25/*' => function (Request $request) use ($start, $end, $middle) {
            $range = $request->data();
            $this->assertSame('AccessControlCardRec', $range['name']);

            return match ([(int) $range['StartTime'], (int) $range['EndTime']]) {
                [$start, $end] => Http::response("totalCount=2\nfound=1\n".$this->record(0, 101, $start)),
                [$start, $middle] => Http::response("found=1\n".$this->record(0, 101, $start)),
                [$middle + 1, $end] => Http::response("found=1\n".$this->record(0, 102, $end)),
            };
        }]);

        $this->artisan('attendance:dahua-sync', ['deviceId' => $this->device->id])->assertSuccessful();
        $this->assertEquals([101, 102], AttendanceLog::orderBy('device_uid')->pluck('device_uid')->all());
        Http::assertSentCount(3);
    }

    public function test_it_does_not_advance_the_checkpoint_when_the_response_is_incompatible(): void
    {
        Http::fake(['https://192.0.2.25/*' => Http::response('Error')]);

        $this->artisan('attendance:dahua-sync', ['deviceId' => $this->device->id])->assertFailed();
        $this->assertSame(0, AttendanceDeviceCheckpoint::count());
        $this->assertSame(0, AttendanceLog::count());
    }

    public function test_a_registered_netsdk_device_saves_to_the_same_attendance_log(): void
    {
        $this->device->update(['driver' => 'dahua_sdk', 'port' => 37777]);
        $this->mock(DahuaSdkClient::class)->shouldReceive('fetchAttendance')
            ->once()
            ->with($this->device->ip, 37777, now()->subDay()->timestamp, now()->timestamp)
            ->andReturn([[
                'uid' => 101,
                'id' => 12,
                'timestamp' => now()->subMinute()->toDateTimeString(),
                'type' => null,
                'name' => 'Empleado Dahua',
            ]]);

        $this->artisan('attendance:dahua-sync', ['deviceId' => $this->device->id])->assertSuccessful();

        $log = AttendanceLog::withDeviceUser()->firstOrFail();
        $this->assertEquals($this->device->id, $log->attendance_device_id);
        $this->assertSame('Empleado Dahua', $log->user->name);
    }

    public function test_linking_a_clock_user_resolves_all_their_marks_without_crossing_devices(): void
    {
        Schema::create('empleados', function (Blueprint $table) {
            $table->increments('id_Empleado');
            $table->string('Nombre');
            $table->string('Apellidos');
            $table->integer('Estatus');
        });
        (require database_path('migrations/2026_11_30_000100_add_empleado_to_attendance_users_table.php'))->up();

        $empleadoId = \Illuminate\Support\Facades\DB::table('empleados')->insertGetId([
            'Nombre' => 'Ana María',
            'Apellidos' => 'López Garza',
            'Estatus' => 1,
        ], 'id_Empleado');
        $otherDevice = AttendanceDevice::create(['name' => 'Otro reloj', 'ip' => '192.0.2.27']);
        $clockUser = AttendanceUser::create([
            'attendance_device_id' => $this->device->id, 'device_uid' => 12, 'enroll_id' => 12, 'name' => 'Ana López',
        ]);
        AttendanceUser::create([
            'attendance_device_id' => $otherDevice->id, 'device_uid' => 12, 'enroll_id' => 12, 'name' => 'Otro usuario',
        ]);
        foreach ([$this->device->id, $this->device->id, $otherDevice->id] as $index => $deviceId) {
            AttendanceLog::create([
                'attendance_device_id' => $deviceId, 'device_uid' => $index + 1, 'enroll_id' => 12,
                'checked_at' => now()->subMinutes($index),
            ]);
        }

        $controller = app(AttendanceWebController::class);
        $search = $controller->searchSiricoEmployees(\Illuminate\Http\Request::create('/', 'GET', ['q' => 'Ana López']));
        $this->assertEquals($empleadoId, $search->getData(true)['data'][0]['id']);
        $controller->linkEmployee(\Illuminate\Http\Request::create('/', 'PATCH', ['empleado_id' => $empleadoId]), $clockUser);

        $names = AttendanceLog::withDeviceUser()->with('user.empleado')->orderBy('device_uid')->get()
            ->map(fn (AttendanceLog $log) => $log->user->display_name)->all();
        $this->assertSame(['Ana María López Garza', 'Ana María López Garza', 'Otro usuario'], $names);
        $this->assertSame('Ana López', $clockUser->fresh()->name);
    }

    public function test_manual_sync_imports_records_and_returns_to_the_applied_filters(): void
    {
        $this->device->update(['driver' => 'dahua_sdk', 'port' => 37777]);
        $sdk = $this->mock(DahuaSdkClient::class);
        $sdk->shouldReceive('isConfigured')->once()->andReturn(true);
        $sdk->shouldReceive('fetchAttendance')->once()->andReturn([[
            'uid' => 101,
            'id' => 12,
            'timestamp' => now()->subMinute()->toDateTimeString(),
            'type' => null,
            'name' => null,
        ]]);

        $filters = ['device_id' => $this->device->id, 'from' => '2026-11-01', 'to' => '2026-11-30'];
        $request = \Illuminate\Http\Request::create('/', 'POST', ['sync_device_id' => $this->device->id] + $filters);
        $response = app(AttendanceWebController::class)->syncRecent($request, $sdk);

        $this->assertSame(route('attendance.logs.index', $filters), $response->getTargetUrl());
        $this->assertStringContainsString('Checadas nuevas guardadas: 1.', session('success'));
        $this->assertSame(1, AttendanceLog::count());
    }

    private function record(int $index, int $uid, int $time, string $status = '1'): string
    {
        $prefix = "records[{$index}]";

        return "{$prefix}.RecNo={$uid}\n{$prefix}.CreateTime={$time}\n{$prefix}.UserID=12\n"
            ."{$prefix}.Status={$status}\n{$prefix}.Type=Entry\n{$prefix}.CardName=Empleado Dahua\n";
    }
}
