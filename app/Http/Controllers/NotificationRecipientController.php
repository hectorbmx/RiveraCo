<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class NotificationRecipientController extends Controller
{
    public function saveRule(Request $request, string $event)
    {
        $definition = config('notification_recipients')[$event] ?? null;
        abort_unless($definition && empty($definition['personal']) && empty($definition['pending']), 404);

        $data = $request->validate([
            'mode' => ['required', Rule::in(['default', 'roles'])],
            'roles' => ['sometimes', 'array'],
            'roles.*' => ['integer', 'distinct', Rule::exists('roles', 'id')->where('guard_name', 'web')],
        ]);

        if ($data['mode'] === 'default') {
            DB::table('notification_recipient_rules')->where('event', $event)->delete();
        } else {
            $ids = array_map('intval', $data['roles'] ?? []);
            DB::table('notification_recipient_rules')->upsert([
                ['event' => $event, 'role_ids' => json_encode($ids, JSON_THROW_ON_ERROR)],
            ], ['event'], ['role_ids']);
        }

        return redirect()->route('empresa_config.edit', ['tab' => 'alertas'])
            ->with('success', 'Regla de notificación guardada.');
    }

    public function saveOverrides(Request $request, User $usuario)
    {
        $events = collect(config('notification_recipients'))->reject(fn ($definition) => ! empty($definition['pending']));
        $data = $request->validate([
            'overrides' => ['required', 'array:'.$events->keys()->implode(',')],
            'overrides.*' => ['required', Rule::in(['inherit', 'receive', 'mute'])],
        ]);

        foreach ($data['overrides'] as $event => $mode) {
            abort_if(! empty($events[$event]['personal']) && $mode === 'receive', 422);
        }

        DB::transaction(function () use ($usuario, $data) {
            foreach ($data['overrides'] as $event => $mode) {
                $key = ['user_id' => $usuario->id, 'event' => $event];
                if ($mode === 'inherit') {
                    DB::table('notification_recipient_overrides')->where($key)->delete();
                } else {
                    DB::table('notification_recipient_overrides')->upsert([
                        $key + ['receive' => $mode === 'receive'],
                    ], ['event', 'user_id'], ['receive']);
                }
            }
        }, 3);

        return redirect()->route('usuarios.edit', ['usuario' => $usuario, 'tab' => 'permisos'])
            ->with('success', 'Preferencias de notificación guardadas.');
    }
}
