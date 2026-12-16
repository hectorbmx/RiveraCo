<?php

namespace App\Services\Messaging;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DirectMessages
{
    private function allowed(User $user): void
    {
        if (!$user->exists || $user->hasDeniedPermission('mensajeria.access') || !$user->can('mensajeria.access')) {
            throw new AuthorizationException('No tienes acceso a mensajería.');
        }
    }

    private function participant(User $user, int $conversationId, bool $lock = false): object
    {
        $this->allowed($user);
        $query = DB::table('message_participants')->where('conversation_id', $conversationId)->where('user_id', $user->id);
        if ($lock) $query->lockForUpdate();
        return $query->first() ?? throw new AuthorizationException('No participas en esta conversación.');
    }

    public function open(User $actor, User $recipient): int
    {
        $this->allowed($actor);
        $this->allowed($recipient);
        if ($actor->id === $recipient->id) throw ValidationException::withMessages(['recipient' => 'Selecciona otro usuario.']);
        [$low, $high] = collect([$actor->id, $recipient->id])->sort()->values()->all();
        try {
            return DB::transaction(function () use ($low, $high) {
                $id = DB::table('message_conversations')->insertGetId([
                    'user_low_id' => $low, 'user_high_id' => $high, 'created_at' => now(), 'updated_at' => now(),
                ]);
                foreach ([$low, $high] as $userId) DB::table('message_participants')->insert([
                    'conversation_id' => $id, 'user_id' => $userId, 'created_at' => now(), 'updated_at' => now(),
                ]);
                return $id;
            });
        } catch (QueryException $exception) {
            $existing = DB::table('message_conversations')->where('user_low_id', $low)->where('user_high_id', $high)->value('id');
            if (!$existing) throw $exception;
            return (int) $existing;
        }
    }

    public function send(User $actor, int $conversationId, string $body, string $clientId): object
    {
        $this->participant($actor, $conversationId);
        $otherId = DB::table('message_participants')->where('conversation_id', $conversationId)
            ->where('user_id', '<>', $actor->id)->value('user_id');
        $recipient = $otherId ? User::find($otherId) : null;
        if (!$recipient) throw new AuthorizationException('El destinatario no está disponible.');
        $this->allowed($recipient);
        $body = trim($body);
        if ($body === '' || mb_strlen($body) > 4000 || !Str::isUuid($clientId)) {
            throw ValidationException::withMessages(['message' => 'Escribe un mensaje válido de hasta 4,000 caracteres.']);
        }
        $existing = DB::table('messages')->where('sender_id', $actor->id)->where('client_message_id', $clientId)->first();
        if ($existing) return $this->sameMessage($existing, $conversationId, $body);
        $key = 'internal-message:'.$actor->id;
        if (RateLimiter::tooManyAttempts($key, 30)) throw ValidationException::withMessages(['message' => 'Has enviado demasiados mensajes. Intenta más tarde.']);
        RateLimiter::hit($key, 60);
        try {
            return DB::transaction(function () use ($actor, $conversationId, $clientId, $body) {
                DB::table('message_conversations')->where('id', $conversationId)->lockForUpdate()->first();
                $id = DB::table('messages')->insertGetId([
                    'conversation_id' => $conversationId, 'sender_id' => $actor->id,
                    'client_message_id' => $clientId, 'body' => $body, 'created_at' => now(),
                ]);
                DB::table('message_conversations')->where('id', $conversationId)->update(['updated_at' => now()]);
                return DB::table('messages')->find($id);
            });
        } catch (QueryException $exception) {
            $existing = DB::table('messages')->where('sender_id', $actor->id)->where('client_message_id', $clientId)->first();
            if (!$existing) throw $exception;
            return $this->sameMessage($existing, $conversationId, $body);
        }
    }

    private function sameMessage(object $message, int $conversationId, string $body): object
    {
        if ((int) $message->conversation_id !== $conversationId || $message->body !== $body) {
            throw ValidationException::withMessages(['client_message_id' => 'La clave de envío ya se utilizó.']);
        }
        return $message;
    }

    public function history(User $actor, int $conversationId, ?int $before = null, int $limit = 50)
    {
        $this->participant($actor, $conversationId);
        return DB::table('messages')->where('conversation_id', $conversationId)
            ->when($before, fn ($query) => $query->where('id', '<', $before))
            ->orderByDesc('id')->limit(max(1, min(100, $limit)))->get();
    }

    public function otherParticipantId(User $actor, int $conversationId): int
    {
        $this->participant($actor, $conversationId);
        $id = DB::table('message_participants')->where('conversation_id', $conversationId)
            ->where('user_id', '<>', $actor->id)->value('user_id');
        if (!$id) throw new AuthorizationException('La conversación no está disponible.');
        return (int) $id;
    }

    public function conversations(User $actor, int $limit = 50, ?int $before = null)
    {
        $this->allowed($actor);
        $cursor = $before ? DB::table('message_conversations as c')
            ->join('message_participants as p', 'p.conversation_id', '=', 'c.id')
            ->where('p.user_id', $actor->id)->where('c.id', $before)->select('c.id', 'c.updated_at')->first() : null;
        if ($before && !$cursor) throw ValidationException::withMessages(['before' => 'La conversación no está disponible.']);
        return DB::table('message_conversations as c')
            ->join('message_participants as p', 'p.conversation_id', '=', 'c.id')
            ->join('message_participants as other', function ($join) use ($actor) {
                $join->on('other.conversation_id', '=', 'c.id')->where('other.user_id', '<>', $actor->id);
            })
            ->join('users as u', 'u.id', '=', 'other.user_id')
            ->where('p.user_id', $actor->id)->when($cursor, fn ($query) => $query->where(function ($q) use ($cursor) {
                $q->where('c.updated_at', '<', $cursor->updated_at)
                    ->orWhere(fn ($q) => $q->where('c.updated_at', $cursor->updated_at)->where('c.id', '<', $cursor->id));
            }))
            ->orderByDesc('c.updated_at')->orderByDesc('c.id')
            ->limit(max(1, min(100, $limit)))->select('c.id', 'c.created_at', 'c.updated_at',
                'p.last_read_message_id', 'u.id as other_user_id', 'u.name as other_user_name')->get();
    }

    public function readThrough(User $actor, int $conversationId, int $messageId): void
    {
        DB::transaction(function () use ($actor, $conversationId, $messageId) {
            $participant = $this->participant($actor, $conversationId, true);
            if (!DB::table('messages')->where('conversation_id', $conversationId)->where('id', $messageId)->exists()) {
                throw ValidationException::withMessages(['message' => 'El mensaje no pertenece a esta conversación.']);
            }
            if ($messageId <= (int) $participant->last_read_message_id) return;
            DB::table('message_participants')->where('id', $participant->id)->update([
                'last_read_message_id' => $messageId, 'last_read_at' => now(), 'updated_at' => now(),
            ]);
        });
    }

    public function unreadCount(User $actor): int
    {
        $this->allowed($actor);
        return DB::table('messages as m')->join('message_participants as p', 'p.conversation_id', '=', 'm.conversation_id')
            ->where('p.user_id', $actor->id)->where('m.sender_id', '<>', $actor->id)
            ->whereRaw('(p.last_read_message_id IS NULL OR m.id > p.last_read_message_id)')->count();
    }
}
