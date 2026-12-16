<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Messaging\DirectMessages;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DirectMessagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (!extension_loaded('pdo_sqlite')) $this->markTestSkipped('Requiere PDO SQLite.');
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array']);
        DB::purge('sqlite');
        Schema::create('users', function (Blueprint $table) { $table->id(); $table->string('name'); });
        (require database_path('migrations/2025_11_24_190700_create_permission_tables.php'))->up();
        Schema::create('user_permission_overrides', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id'); $table->unsignedBigInteger('permission_id');
            $table->string('effect'); $table->timestamps();
        });
        Schema::create('usuarios_app', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('user_id'); $table->boolean('is_active');
            $table->softDeletes(); $table->timestamps();
        });
        (require database_path('migrations/2026_12_15_120000_create_internal_messaging_tables.php'))->up();
        (require database_path('migrations/2026_12_16_120000_create_messaging_presence_table.php'))->up();
        DB::table('users')->insert([['id' => 1, 'name' => 'A'], ['id' => 2, 'name' => 'B'], ['id' => 3, 'name' => 'C']]);
        $permission = \Spatie\Permission\Models\Permission::findOrCreate('mensajeria.access', 'web');
        foreach ([1, 2, 3] as $id) User::findOrFail($id)->givePermissionTo($permission);
        foreach ([1, 2, 3] as $id) DB::table('usuarios_app')->insert(['user_id' => $id, 'is_active' => true]);
        RateLimiter::clear('internal-message:1');
    }

    public function test_mensajes_privados_reintentos_y_lectura_compartida(): void
    {
        $service = app(DirectMessages::class);
        $a = User::findOrFail(1); $b = User::findOrFail(2); $c = User::findOrFail(3);
        $id = $service->open($a, $b);
        $this->assertSame($id, $service->open($b, $a));
        $key = (string) Str::uuid();
        $m1 = $service->send($a, $id, 'Hola', $key);
        $this->assertEquals($m1->id, $service->send($a, $id, 'Hola', $key)->id);
        $m2 = $service->send($a, $id, 'Segundo', (string) Str::uuid());
        $this->assertSame(2, $service->unreadCount($b));
        $this->assertSame(0, $service->unreadCount($a));
        $service->readThrough($b, $id, $m1->id);
        $this->assertSame(1, $service->unreadCount($b));
        $service->readThrough($b, $id, $m2->id);
        $service->readThrough($b, $id, $m1->id);
        $this->assertSame(0, $service->unreadCount($b));
        $service->send($a, $id, 'Después', (string) Str::uuid());
        $this->assertSame(1, $service->unreadCount($b));
        $this->assertCount(1, $service->conversations($b));
        $this->assertCount(0, $service->conversations($c));
        try { $service->send($a, $id, 'Diferente', $key); $this->fail('Debe rechazar la clave reutilizada.'); }
        catch (ValidationException $e) { $this->assertArrayHasKey('client_message_id', $e->errors()); }
        $this->expectException(AuthorizationException::class);
        $service->history($c, $id);
    }

    public function test_permiso_denegado_bloquea_envio_y_recepcion(): void
    {
        $service = app(DirectMessages::class);
        $a = User::findOrFail(1); $b = User::findOrFail(2);
        $id = $service->open($a, $b);
        $permission = \Spatie\Permission\Models\Permission::findByName('mensajeria.access', 'web');
        DB::table('user_permission_overrides')->insert(['user_id' => 2, 'permission_id' => $permission->id, 'effect' => 'deny']);
        $this->expectException(AuthorizationException::class);
        $service->send($a, $id, 'Hola', (string) Str::uuid());
    }

    public function test_usuario_sin_permiso_no_puede_iniciar_conversacion(): void
    {
        $a = User::findOrFail(1);
        $b = User::findOrFail(2);
        $b->revokePermissionTo('mensajeria.access');
        $this->expectException(AuthorizationException::class);
        app(DirectMessages::class)->open($a, $b->fresh());
    }

    public function test_conversaciones_ordenadas_por_actividad_y_cursor_protegido(): void
    {
        $service = app(DirectMessages::class);
        $a = User::findOrFail(1); $b = User::findOrFail(2); $c = User::findOrFail(3);
        $first = $service->open($a, $b);
        $second = $service->open($a, $c);
        DB::table('message_conversations')->where('id', $first)->update(['updated_at' => '2026-01-01 10:00:00']);
        DB::table('message_conversations')->where('id', $second)->update(['updated_at' => '2026-01-01 09:00:00']);
        $page = $service->conversations($a, 1);
        $this->assertEquals($first, $page->sole()->id);
        $this->assertEquals($second, $service->conversations($a, 1, $first)->sole()->id);
        $this->expectException(ValidationException::class);
        $service->conversations($b, 1, $second);
    }

    public function test_api_movil_comparte_lectura_y_protege_conversaciones(): void
    {
        $a = User::findOrFail(1); $b = User::findOrFail(2); $c = User::findOrFail(3);
        $this->getJson('/api/v1/mensajeria/no-leidos')->assertUnauthorized();
        \Laravel\Sanctum\Sanctum::actingAs($a);
        $id = $this->postJson('/api/v1/mensajeria/conversaciones', ['user_id' => 2])
            ->assertOk()->json('conversation_id');
        $this->getJson('/api/v1/mensajeria/usuarios')->assertOk()->assertJsonFragment(['id' => 2, 'name' => 'B']);
        $data = ['body' => 'Hola móvil', 'client_message_id' => (string) Str::uuid()];
        $message = $this->postJson("/api/v1/mensajeria/conversaciones/$id/mensajes", $data)->assertOk()->json('data.id');
        $this->postJson("/api/v1/mensajeria/conversaciones/$id/mensajes", $data)->assertOk()->assertJsonPath('data.id', $message);
        \Laravel\Sanctum\Sanctum::actingAs($c);
        $this->getJson("/api/v1/mensajeria/conversaciones/$id/mensajes")->assertForbidden();
        $this->postJson("/api/v1/mensajeria/conversaciones/$id/lectura", ['message_id' => $message])->assertForbidden();
        \Laravel\Sanctum\Sanctum::actingAs($b);
        $this->getJson('/api/v1/mensajeria/no-leidos')->assertOk()->assertJsonPath('count', 1);
        $this->getJson('/api/v1/mensajeria/conversaciones')->assertOk()->assertJsonFragment(['other_user_id' => 1, 'other_user_name' => 'A']);
        $this->getJson("/api/v1/mensajeria/conversaciones/$id/mensajes")->assertOk()->assertJsonFragment(['body' => 'Hola móvil']);
        $this->postJson("/api/v1/mensajeria/conversaciones/$id/lectura", ['message_id' => $message])->assertOk()->assertJsonPath('unread_count', 0);
        DB::table('usuarios_app')->where('user_id', 2)->update(['is_active' => false]);
        $this->getJson('/api/v1/mensajeria/no-leidos')->assertForbidden();
    }

    public function test_web_intercambia_mensajes_y_protege_el_historial(): void
    {
        $a = User::findOrFail(1); $b = User::findOrFail(2); $c = User::findOrFail(3);
        $this->actingAs($a);
        $id = $this->postJson(route('messages.open'), ['user_id' => 2])->assertOk()->json('id');
        $payload = ['body' => 'Hola web', 'client_message_id' => (string) Str::uuid()];
        $message = $this->postJson(route('messages.send', $id), $payload)->assertOk()->json('message.id');
        $this->actingAs($c)->getJson(route('messages.history', $id))->assertForbidden();
        $this->actingAs($b)->getJson(route('messages.summary'))->assertOk()->assertJsonPath('count', 1);
        $this->getJson(route('messages.history', $id))->assertOk()->assertJsonFragment(['body' => 'Hola web']);
        $this->postJson(route('messages.read', $id), ['message_id' => $message])->assertOk()->assertJsonPath('count', 0);
        $b->revokePermissionTo('mensajeria.access');
        $this->actingAs($b->fresh())->getJson(route('messages.summary'))->assertForbidden();
    }

    public function test_directorio_muestra_permisos_y_presencia_reciente(): void
    {
        $a = User::findOrFail(1); $b = User::findOrFail(2); $c = User::findOrFail(3);
        $c->revokePermissionTo('mensajeria.access');
        $this->actingAs($b)->postJson(route('messages.presence'))->assertOk();
        $this->actingAs($a)->getJson(route('messages.users'))->assertOk()
            ->assertJsonFragment(['id' => 2, 'name' => 'B', 'online' => true])
            ->assertJsonMissing(['id' => 3, 'name' => 'C']);
        DB::table('messaging_presence')->where('user_id', 2)->update(['last_seen_at' => now()->subMinutes(3)]);
        $this->getJson(route('messages.users'))->assertOk()
            ->assertJsonFragment(['id' => 2, 'name' => 'B', 'online' => false]);
        $permission = \Spatie\Permission\Models\Permission::findByName('mensajeria.access', 'web');
        DB::table('user_permission_overrides')->insert(['user_id' => 2, 'permission_id' => $permission->id, 'effect' => 'deny']);
        $this->getJson(route('messages.users'))->assertOk()->assertJsonMissing(['id' => 2, 'name' => 'B']);
    }

    public function test_presencia_del_chat_solo_para_participantes(): void
    {
        $a = User::findOrFail(1); $b = User::findOrFail(2); $c = User::findOrFail(3);
        $id = app(DirectMessages::class)->open($a, $b);
        $url = route('messages.conversationPresence', $id);
        $this->actingAs($a)->getJson($url)->assertOk()->assertJsonPath('online', false)->assertJsonPath('last_seen_at', null);
        $this->actingAs($b)->postJson(route('messages.presence'))->assertOk();
        $this->actingAs($a)->getJson($url)->assertOk()->assertJsonPath('online', true)->assertJsonPath('last_seen_at', now()->toIso8601String());
        DB::table('messaging_presence')->where('user_id', 2)->update(['last_seen_at' => now()->subMinutes(5)]);
        $this->getJson($url)->assertOk()->assertJsonPath('online', false)->assertJsonPath('last_seen_at', now()->subMinutes(5)->toIso8601String());
        $this->actingAs($c)->getJson($url)->assertForbidden();
        Schema::drop('messaging_presence');
        $this->actingAs($a)->getJson($url)->assertOk()->assertJsonPath('online', null);
    }

    public function test_directorio_incluye_permiso_heredado_del_rol(): void
    {
        $b = User::findOrFail(2);
        $b->revokePermissionTo('mensajeria.access');
        $role = \Spatie\Permission\Models\Role::findOrCreate('Mensajería', 'web');
        $role->givePermissionTo('mensajeria.access');
        $b->assignRole($role);
        $this->actingAs(User::findOrFail(1))->getJson(route('messages.users'))->assertOk()
            ->assertJsonFragment(['id' => 2, 'name' => 'B', 'online' => false]);
    }

    public function test_limite_de_envio_y_reintento_identico(): void
    {
        $service = app(DirectMessages::class);
        $a = User::findOrFail(1); $b = User::findOrFail(2);
        $id = $service->open($a, $b);
        $key = (string) Str::uuid();
        $first = $service->send($a, $id, 'Primero', $key);
        for ($i = 0; $i < 29; $i++) $service->send($a, $id, "Mensaje $i", (string) Str::uuid());
        $this->assertEquals($first->id, $service->send($a, $id, 'Primero', $key)->id);
        $this->assertSame(30, $service->unreadCount($b));
        $this->expectException(ValidationException::class);
        $service->send($a, $id, 'Excede el límite', (string) Str::uuid());
    }

    public function test_cursor_de_otra_conversacion_y_contenido_invalido(): void
    {
        $service = app(DirectMessages::class);
        $a = User::findOrFail(1); $b = User::findOrFail(2); $c = User::findOrFail(3);
        $ab = $service->open($a, $b); $ac = $service->open($a, $c);
        $message = $service->send($a, $ac, 'Privado', (string) Str::uuid());
        try { $service->readThrough($b, $ab, $message->id); $this->fail('Debe rechazar cursores ajenos.'); }
        catch (ValidationException $e) { $this->assertArrayHasKey('message', $e->errors()); }
        foreach ([' ', str_repeat('a', 4001)] as $body) {
            try { $service->send($a, $ab, $body, (string) Str::uuid()); $this->fail('Debe rechazar el texto.'); }
            catch (ValidationException $e) { $this->assertArrayHasKey('message', $e->errors()); }
        }
        $this->assertSame(0, $service->unreadCount($b));
    }
}
