<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\AttendanceDevice;
use App\Models\AttendanceLog;
use App\Models\AttendanceUser;
use App\Models\Empleado;
use App\Services\Attendance\DahuaSdkClient;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AttendanceWebController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->logFilters($request);
        ['device_id' => $deviceId, 'employee_id' => $employeeId, 'from' => $from, 'to' => $to] = $filters;
        [$query, $selectedEmployee] = $this->filteredLogs($filters);

        $devices = AttendanceDevice::query()->orderBy('name')->get();
        $syncDevices = $devices->filter(fn (AttendanceDevice $device) => $device->is_active
            && $device->driver === 'dahua_sdk' && (!$deviceId || (string) $device->id === (string) $deviceId));
        $localSyncAvailable = app(DahuaSdkClient::class)->isConfigured();
        $manualSyncAvailable = $localSyncAvailable || $syncDevices->contains(fn (AttendanceDevice $device) => $device->usesConnect());

        $logs = $query->withDeviceUser()->with('user.empleado')
            ->orderByDesc('checked_at')->orderByDesc('id')->paginate(100)->withQueryString();

        return view('attendance.logs.index', compact(
            'logs', 'devices', 'deviceId', 'employeeId', 'from', 'to', 'selectedEmployee', 'syncDevices',
            'manualSyncAvailable', 'localSyncAvailable'
        ));
    }

    public function syncRecent(Request $request, DahuaSdkClient $sdk): RedirectResponse
    {
        $data = $request->validate([
            'sync_device_id' => ['required', 'integer'],
            'device_id' => ['nullable', 'integer'],
            'employee_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $back = to_route('attendance.logs.index', collect($data)->except('sync_device_id')->filter()->all());
        $device = AttendanceDevice::query()->where('driver', 'dahua_sdk')
            ->where('is_active', true)->find($data['sync_device_id']);

        if ($device?->usesConnect()) {
            $queued = DB::transaction(function () use ($device) {
                $current = AttendanceDevice::query()->lockForUpdate()->findOrFail($device->id);
                if (! $current->is_active || ! $current->usesConnect()) {
                    return null;
                }

                $now = now()->timestamp;
                $sync = $current->connect_sync;
                if (($sync['status'] ?? null) === 'pending' && $sync['to'] > $now - 900) {
                    return false;
                }

                $current->connect_sync = [
                    'id' => (string) Str::uuid(),
                    'status' => 'pending',
                    'from' => $now - 86400,
                    'to' => $now,
                ];
                $current->save();

                return true;
            });

            return match ($queued) {
                true => $back->with('success', 'Solicitud enviada. SIRICO Connect la recogerá cuando esté en línea.'),
                false => $back->with('success', 'Este checador ya tiene una solicitud pendiente.'),
                null => $back->with('error', 'El checador ya no está disponible para SIRICO Connect.'),
            };
        }

        if (! $device || ! $sdk->isConfigured()) {
            return $back->with('error', 'Vincula un Dahua activo con SIRICO Connect o configura la lectura local con NetSDK.');
        }

        $lock = Cache::lock('attendance:manual-sync:' . $device->id, 150);
        if (! $lock->get()) {
            return $back->with('error', 'Este checador ya se está sincronizando. Actualiza el listado en un momento.');
        }

        try {
            if (Artisan::call('attendance:dahua-sync', ['deviceId' => $device->id]) !== 0) {
                return $back->with('error', 'No se pudieron bajar las checadas. Revisa la conexión con el Dahua.');
            }

            return $back->with('success', trim(Artisan::output()));
        } catch (\Throwable $error) {
            report($error);

            return $back->with('error', 'La sincronización no pudo completarse.');
        } finally {
            $lock->release();
        }
    }

    // public function index(Request $request)
    // {
    //     $deviceId = $request->query('device_id');  // opcional
    //     $employeeId = $request->query('employee_id'); // attendance_users.id
    //     $from = $request->query('from'); // YYYY-MM-DD
    //     $to = $request->query('to');     // YYYY-MM-DD

    //     // combos para filtros
    //     $devices = AttendanceDevice::query()->orderBy('name')->get();

    //     $employeesQuery = AttendanceUser::query()->orderBy('name');
    //     if ($deviceId) $employeesQuery->where('attendance_device_id', $deviceId);
    //     $employees = $employeesQuery->limit(500)->get(); // evita cargar miles

    //     $logs = AttendanceLog::query()
    //         ->with(['device', 'user']) // definimos relaciones abajo
    //         ->when($deviceId, fn($q) => $q->where('attendance_device_id', $deviceId))
    //         ->when($employeeId, function ($q) use ($employeeId) {
    //             $user = AttendanceUser::find($employeeId);
    //             if ($user) {
    //                 $q->where('attendance_device_id', $user->attendance_device_id)
    //                   ->where('enroll_id', $user->enroll_id);
    //             }
    //         })
    //         ->when($from, fn($q) => $q->whereDate('checked_at', '>=', $from))
    //         ->when($to, fn($q) => $q->whereDate('checked_at', '<=', $to))
    //         ->orderByDesc('checked_at')
    //         ->paginate(100)
    //         ->withQueryString();

    //     return view('attendance.logs.index', compact(
    //         'logs','devices','employees','deviceId','employeeId','from','to'
    //     ));
    // }
public function searchEmployees(Request $request)
{
    $q = trim((string) $request->query('q', ''));
    $deviceId = $request->query('device_id');

    if (mb_strlen($q) < 2) {
        return response()->json(['ok' => true, 'data' => []]);
    }

    $items = AttendanceUser::query()
        ->select(['id','name','enroll_id','attendance_device_id','empleado_id'])
        ->with('empleado')
        ->when($deviceId, fn($qq) => $qq->where('attendance_device_id', $deviceId))
        ->where(function ($query) use ($q) {
            $query->where('name', 'like', "%{$q}%")
                ->orWhereHas('empleado', function ($empleado) use ($q) {
                    $this->matchNombre($empleado, $q);
                });
        })
        ->orderBy('name')
        ->limit(20)
        ->get()
        ->map(function ($u) {
            return [
                'id' => $u->id,
                'text' => $u->display_name . ' (Enroll: ' . $u->enroll_id . ')',
                'name' => $u->display_name,
                'enroll_id' => $u->enroll_id,
                'attendance_device_id' => $u->attendance_device_id,
            ];
        });

    return response()->json(['ok' => true, 'data' => $items]);
}
    public function searchSiricoEmployees(Request $request): JsonResponse
    {
        $validated = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $term = trim($validated['q'] ?? '');
        if (mb_strlen($term) < 2 && ! ctype_digit($term)) {
            return response()->json(['data' => []]);
        }

        $employees = Empleado::query()
            ->select(['id_Empleado', 'Nombre', 'Apellidos', 'Estatus'])
            ->where(function ($query) use ($term) {
                $this->matchNombre($query, $term);
                if (ctype_digit($term)) {
                    $query->orWhere('id_Empleado', $term);
                }
            })
            ->orderByDesc('Estatus')->orderBy('Nombre')->orderBy('Apellidos')->orderBy('id_Empleado')
            ->limit(15)->get()
            ->map(fn (Empleado $empleado) => [
                'id' => $empleado->getKey(),
                'name' => $empleado->nombre_completo,
                'active' => $empleado->Estatus === 1,
            ]);

        return response()->json(['data' => $employees]);
    }

    public function linkEmployee(Request $request, AttendanceUser $employee): JsonResponse
    {
        $validated = $request->validate([
            'empleado_id' => ['required', 'integer', 'exists:empleados,id_Empleado'],
        ]);

        $employee->empleado_id = $validated['empleado_id'];
        $employee->save();

        return response()->json(['message' => 'Empleado vinculado.']);
    }

    private function matchNombre(\Illuminate\Database\Eloquent\Builder $query, string $term): void
    {
        foreach (preg_split('/\s+/u', $term) as $word) {
            $pattern = '%' . addcslashes($word, '\\%_') . '%';
            $query->where(fn ($part) => $part->where('Nombre', 'like', $pattern)
                ->orWhere('Apellidos', 'like', $pattern));
        }
    }

    // public function showEmployee(AttendanceUser $employee, Request $request)
    // {
    //     $from = $request->query('from');
    //     $to   = $request->query('to');

    //     $logs = AttendanceLog::query()
    //         ->where('attendance_device_id', $employee->attendance_device_id)
    //         ->where('enroll_id', $employee->enroll_id)
    //         ->when($from, fn($q) => $q->whereDate('checked_at', '>=', $from))
    //         ->when($to, fn($q) => $q->whereDate('checked_at', '<=', $to))
    //         ->orderByDesc('checked_at')
    //         ->paginate(100)
    //         ->withQueryString();

    //     return view('attendance.employees.show', compact('employee','logs','from','to'));
    // }
//     public function showEmployee(AttendanceUser $employee, Request $request)
// {
//     // Forzamos fechas por defecto (Mes actual) si no existen
//     $from = $request->query('from') ?? now()->startOfMonth()->format('Y-m-d');
//     $to   = $request->query('to')   ?? now()->endOfMonth()->format('Y-m-d');

//     // Obtenemos TODOS los logs del periodo para los KPIs (sin paginar)
//     $allLogs = AttendanceLog::query()
//         ->where('attendance_device_id', $employee->attendance_device_id)
//         ->where('enroll_id', $employee->enroll_id)
//         ->whereDate('checked_at', '>=', $from)
//         ->whereDate('checked_at', '<=', $to)
//         ->orderBy('checked_at', 'asc')
//         ->get();

//     // --- CÁLCULO DE KPIs ---
    
//     // 1. Días trabajados (agrupando por fecha única)
//     $workedDays = $allLogs->groupBy(fn($log) => \Carbon\Carbon::parse($log->checked_at)->format('Y-m-d'))->count();

//     // 2. Horas totales (Basado en primera y última checada de cada día)
//     $totalSeconds = 0;
//     foreach ($allLogs->groupBy(fn($log) => \Carbon\Carbon::parse($log->checked_at)->format('Y-m-d')) as $dayLogs) {
//         if ($dayLogs->count() >= 2) {
//             $first = \Carbon\Carbon::parse($dayLogs->first()->checked_at);
//             $last = \Carbon\Carbon::parse($dayLogs->last()->checked_at);
//             $totalSeconds += $first->diffInSeconds($last);
//         }
//     }
//     $totalHours = round($totalSeconds / 3600, 1);

//     // 3. Promedio de entrada (Solo días que tienen registros)
//     $avgEntry = '—';
//     if ($workedDays > 0) {
//         $totalMinutes = 0;
//         foreach ($allLogs->groupBy(fn($log) => \Carbon\Carbon::parse($log->checked_at)->format('Y-m-d')) as $dayLogs) {
//             $first = \Carbon\Carbon::parse($dayLogs->first()->checked_at);
//             $totalMinutes += ($first->hour * 60) + $first->minute;
//         }
//         $avgEntry = now()->startOfDay()->addMinutes($totalMinutes / $workedDays)->format('h:i A');
//     }

//     // Paginación para la tabla
//     $logs = AttendanceLog::query()
//         ->where('attendance_device_id', $employee->attendance_device_id)
//         ->where('enroll_id', $employee->enroll_id)
//         ->whereDate('checked_at', '>=', $from)
//         ->whereDate('checked_at', '<=', $to)
//         ->orderByDesc('checked_at')
//         ->paginate(100)
//         ->withQueryString();

//     return view('attendance.employees.show', compact(
//         'employee', 'logs', 'from', 'to', 'workedDays', 'totalHours', 'avgEntry'
//     ));
// }
public function showEmployee(AttendanceUser $employee, Request $request)
{
    // Fechas default (mes actual)
    $from = $request->query('from') ?? now()->startOfMonth()->format('Y-m-d');
    $to   = $request->query('to')   ?? now()->endOfMonth()->format('Y-m-d');

    // Traemos todos los logs del periodo (para KPIs + agrupar por día)
    $allLogs = AttendanceLog::query()
        ->where('attendance_device_id', $employee->attendance_device_id)
        ->where('enroll_id', $employee->enroll_id)
        ->whereDate('checked_at', '>=', $from)
        ->whereDate('checked_at', '<=', $to)
        ->orderBy('checked_at', 'asc')
        ->get();

    // Agrupar por fecha (Y-m-d)
    $byDay = $allLogs->groupBy(fn($log) => Carbon::parse($log->checked_at)->format('Y-m-d'));

    // KPI 1) Días trabajados
    $workedDays = $byDay->count();

    // KPI 2) Horas totales estimadas (primera vs última checada de cada día)
    $totalSeconds = 0;
    foreach ($byDay as $dayLogs) {
        if ($dayLogs->count() >= 2) {
            $first = Carbon::parse($dayLogs->first()->checked_at);
            $last  = Carbon::parse($dayLogs->last()->checked_at);
            $totalSeconds += $first->diffInSeconds($last);
        }
    }
    $totalHours = round($totalSeconds / 3600, 1);

    // KPI 3) Promedio de entrada
    $avgEntry = '—';
    if ($workedDays > 0) {
        $totalMinutes = 0;
        foreach ($byDay as $dayLogs) {
            $first = Carbon::parse($dayLogs->first()->checked_at);
            $totalMinutes += ($first->hour * 60) + $first->minute;
        }
        $avgEntry = now()->startOfDay()->addMinutes($totalMinutes / $workedDays)->format('h:i A');
    }

    // Construir filas por día (1 row = 1 día)
    $rows = $byDay->map(function (Collection $dayLogs, string $date) {
        // Aseguramos orden por hora
        $sorted = $dayLogs->sortBy('checked_at')->values();

        $firstLog = $sorted->first();
        $lastLog  = $sorted->last();

        $entryAt = Carbon::parse($firstLog->checked_at);
        $exitAt  = ($sorted->count() >= 2) ? Carbon::parse($lastLog->checked_at) : null;

        $hours = ($exitAt)
            ? round($entryAt->diffInMinutes($exitAt) / 60, 2)
            : 0;

        return (object) [
            'date'       => $date,
            'day_name'   => $entryAt->locale('es')->translatedFormat('l'),
            'entry_at'   => $entryAt,
            'exit_at'    => $exitAt,
            'hours'      => $hours,
            'count'      => $sorted->count(),

            // Si quieres seguir mostrando datos del log (opcional)
            'device_uid' => $firstLog->device_uid ?? null,
        ];
    })
    ->values()
    ->sortByDesc('date') // día más nuevo primero
    ->values();

    // Paginación por días (no por logs)
    $perPage = 31;
    $page    = (int) $request->query('page', 1);
    $slice   = $rows->slice(($page - 1) * $perPage, $perPage)->values();

    $logs = new LengthAwarePaginator(
        $slice,
        $rows->count(),
        $perPage,
        $page,
        ['path' => $request->url(), 'query' => $request->query()]
    );

    return view('attendance.employees.show', compact(
        'employee', 'logs', 'from', 'to',
        'workedDays', 'totalHours', 'avgEntry'
    ));
}
    public function export(Request $request): StreamedResponse
    {
        $filters = $this->logFilters($request);
        [$query] = $this->filteredLogs($filters);
        $lastId = $query->max('id');
        $logs = $query->where('id', '<=', $lastId ?? 0)->withDeviceUser()->with('user.empleado')
            ->orderBy('checked_at')->orderBy('id');

        return response()->streamDownload(function () use ($logs) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Fecha/Hora', 'Empleado', 'Enroll ID', 'Dispositivo', 'Tipo', 'Estado']);

            foreach ($logs->lazy(500) as $log) {
                fputcsv($handle, [
                    $log->checked_at,
                    $log->user->display_name ?? '—',
                    $log->enroll_id,
                    $log->device->name ?? '—',
                    $log->type,
                    $log->state,
                ]);
            }
            fclose($handle);
        }, 'reporte_checadas_'.$filters['from'].'_al_'.$filters['to'].'.csv', [
            'Content-Type' => 'text/csv; charset=utf-8',
        ]);
    }

    private function logFilters(Request $request): array
    {
        $filters = $request->validate([
            'device_id' => ['nullable', 'integer', 'min:1'],
            'employee_id' => ['nullable', 'integer', 'min:1'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $now = now();

        return [
            'device_id' => $filters['device_id'] ?? null,
            'employee_id' => $filters['employee_id'] ?? null,
            'from' => $filters['from'] ?? $now->copy()->startOfMonth()->toDateString(),
            'to' => $filters['to'] ?? $now->endOfMonth()->toDateString(),
        ];
    }

    /** @return array{Builder<AttendanceLog>, ?AttendanceUser} */
    private function filteredLogs(array $filters): array
    {
        $deviceId = $filters['device_id'];
        $employeeId = $filters['employee_id'];
        $query = AttendanceLog::query()
            ->when($deviceId, fn (Builder $query) => $query->where('attendance_device_id', $deviceId))
            ->where('checked_at', '>=', $filters['from'].' 00:00:00')
            ->where('checked_at', '<', Carbon::parse($filters['to'])->addDay()->startOfDay());

        $employee = null;
        if ($employeeId !== null) {
            $employee = AttendanceUser::query()->with('empleado')
                ->when($deviceId, fn (Builder $query) => $query->where('attendance_device_id', $deviceId))
                ->find($employeeId);

            if ($employee) {
                $query->where('attendance_device_id', $employee->attendance_device_id)
                    ->where('enroll_id', $employee->enroll_id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        return [$query, $employee];
    }
}
