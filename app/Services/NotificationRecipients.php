<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Notifications\Notification as Notice;
use Spatie\Permission\Models\Permission;

class NotificationRecipients
{
    public function available(): bool
    {
        return Schema::hasTable('notification_recipient_rules')
            && Schema::hasTable('notification_recipient_overrides');
    }

    public function rules(): Collection
    {
        return DB::table('notification_recipient_rules')->pluck('role_ids', 'event')
            ->map(fn ($ids) => json_decode($ids, true));
    }

    public function send(string $event, iterable $defaults, Notice $notice, ?int $excludedUser = null): void
    {
        $recipients = $this->resolve($event, $defaults, $excludedUser);
        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, $notice);
        }
    }

    public function resolve(string $event, iterable $defaults, ?int $excludedUser = null): Collection
    {
        $users = collect($defaults)->filter();
        if (! $this->available()) {
            return $users->unique('id')->reject(fn (User $user) => (int) $user->id === $excludedUser)->values();
        }

        $definition = config("notification_recipients.{$event}");
        $personal = $definition['personal'] ?? false;
        $rule = DB::table('notification_recipient_rules')->where('event', $event)->value('role_ids');
        $overrides = DB::table('notification_recipient_overrides')->where('event', $event)
            ->pluck('receive', 'user_id');

        if ($rule !== null && ! $personal) {
            $users = $this->usersForRoles(json_decode($rule, true));
        }

        if (! $personal) {
            $additions = $overrides->filter()->keys();
            if ($additions->isNotEmpty()) {
                $users = $users->concat(User::whereKey($additions->all())->get());
            }
        }

        return $users->unique('id')->filter(fn (User $user) => (int) $user->id !== $excludedUser
            && (bool) $overrides->get($user->id, true)
            && $this->eligible($user, $definition))->values();
    }

    public function usersForRoles(array $roleIds): Collection
    {
        return User::whereHas('roles', fn ($query) => $query->whereKey($roleIds))->get();
    }

    public function usersWithPermission(string $ability): Collection
    {
        $permission = Permission::query()->where('name', $ability)->where('guard_name', 'web')->first();

        return $permission ? User::permission($permission)->get() : collect();
    }

    public function preferences(User $user): Collection
    {
        return DB::table('notification_recipient_overrides')->where('user_id', $user->id)
            ->pluck('receive', 'event')->map(fn ($receive) => $receive ? 'receive' : 'mute');
    }

    public function eligible(User $user, array $definition): bool
    {
        return empty($definition['abilities']) || $user->canAny($definition['abilities']);
    }
}
