<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Messaging\DirectMessages;
use App\Services\Mobile\AppMobileAccessService;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;

class MessagingController extends Controller
{
    public function __construct(private DirectMessages $messages, private AppMobileAccessService $access) {}

    private function authorizeUser(Request $request): User
    {
        $user = $request->user();
        $this->access->usuarioActivo($user);
        abort_if($user->hasDeniedPermission('mensajeria.access') || !$user->can('mensajeria.access'), 403);
        return $user;
    }

    public function users(Request $request)
    {
        $user = $this->authorizeUser($request);
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'page' => ['sometimes', 'integer', 'min:1']]);
        $permission = Permission::findByName('mensajeria.access', 'web');
        $query = User::permission($permission)->whereKeyNot($user->id)
            ->whereDoesntHave('deniedPermissions', fn ($query) => $query->whereKey($permission->id))
            ->when(trim($data['q'] ?? '') !== '', fn ($query) => $query->where('name', 'like', '%'.trim($data['q']).'%'))
            ->orderBy('name')->orderBy('id')->paginate(20, ['id', 'name']);
        return response()->json(['ok' => true, 'data' => $query]);
    }

    public function conversations(Request $request)
    {
        $user = $this->authorizeUser($request);
        $data = $request->validate(['before' => ['nullable', 'integer', 'min:1'], 'limit' => ['nullable', 'integer', 'between:1,100']]);
        $rows = $this->messages->conversations($user, $data['limit'] ?? 50, $data['before'] ?? null);
        return response()->json(['ok' => true, 'data' => $rows]);
    }

    public function open(Request $request)
    {
        $user = $this->authorizeUser($request);
        $data = $request->validate(['user_id' => ['required', 'integer', 'exists:users,id']]);
        $id = $this->messages->open($user, User::findOrFail($data['user_id']));
        return response()->json(['ok' => true, 'conversation_id' => $id]);
    }

    public function messages(Request $request, int $conversation)
    {
        $user = $this->authorizeUser($request);
        $data = $request->validate(['before' => ['nullable', 'integer', 'min:1'], 'limit' => ['nullable', 'integer', 'between:1,100']]);
        return response()->json(['ok' => true, 'data' => $this->messages->history($user, $conversation, $data['before'] ?? null, $data['limit'] ?? 50)]);
    }

    public function send(Request $request, int $conversation)
    {
        $user = $this->authorizeUser($request);
        $data = $request->validate(['body' => ['required', 'string', 'max:4000'], 'client_message_id' => ['required', 'uuid']]);
        return response()->json(['ok' => true, 'data' => $this->messages->send($user, $conversation, $data['body'], $data['client_message_id'])]);
    }

    public function read(Request $request, int $conversation)
    {
        $user = $this->authorizeUser($request);
        $data = $request->validate(['message_id' => ['required', 'integer', 'min:1']]);
        $this->messages->readThrough($user, $conversation, $data['message_id']);
        return response()->json(['ok' => true, 'unread_count' => $this->messages->unreadCount($user)]);
    }

    public function unread(Request $request)
    {
        return response()->json(['ok' => true, 'count' => $this->messages->unreadCount($this->authorizeUser($request))]);
    }
}
