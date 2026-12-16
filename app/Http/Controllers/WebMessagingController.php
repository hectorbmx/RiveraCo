<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Messaging\DirectMessages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;

class WebMessagingController extends Controller
{
    public function __construct(private DirectMessages $messages) {}

    private function ready(): void
    {
        abort_unless(Schema::hasTable('message_conversations') && Schema::hasTable('message_participants')
            && Schema::hasTable('messages'), 503, 'Mensajería aún no está configurada.');
    }

    public function index() { $this->ready(); return view('messages.index'); }

    public function summary(Request $request)
    {
        $this->ready();
        $data = $request->validate(['before' => ['nullable', 'integer', 'min:1']]);
        return response()->json(['ok' => true, 'count' => $this->messages->unreadCount($request->user()),
            'conversations' => $this->messages->conversations($request->user(), 50, $data['before'] ?? null)]);
    }

    public function users(Request $request)
    {
        $this->ready();
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'page' => ['nullable', 'integer', 'min:1']]);
        $permission = Permission::findByName('mensajeria.access', 'web');
        $users = User::permission($permission)->whereKeyNot($request->user()->id)
            ->whereDoesntHave('deniedPermissions', fn ($q) => $q->whereKey($permission->id))
            ->when(trim($data['q'] ?? '') !== '', fn ($q) => $q->where('name', 'like', '%'.trim($data['q']).'%'))
            ->orderBy('name')->orderBy('id')->paginate(20, ['id', 'name']);
        return response()->json(['ok' => true, 'users' => $users]);
    }

    public function open(Request $request)
    {
        $this->ready();
        $data = $request->validate(['user_id' => ['required', 'integer', 'exists:users,id']]);
        return response()->json(['ok' => true, 'id' => $this->messages->open($request->user(), User::findOrFail($data['user_id']))]);
    }

    public function history(Request $request, int $conversation)
    {
        $this->ready();
        $data = $request->validate(['before' => ['nullable', 'integer', 'min:1']]);
        return response()->json(['ok' => true, 'messages' => $this->messages->history($request->user(), $conversation, $data['before'] ?? null)]);
    }

    public function send(Request $request, int $conversation)
    {
        $this->ready();
        $data = $request->validate(['body' => ['required', 'string', 'max:4000'], 'client_message_id' => ['required', 'uuid']]);
        return response()->json(['ok' => true, 'message' => $this->messages->send($request->user(), $conversation, $data['body'], $data['client_message_id'])]);
    }

    public function read(Request $request, int $conversation)
    {
        $this->ready();
        $data = $request->validate(['message_id' => ['required', 'integer', 'min:1']]);
        $this->messages->readThrough($request->user(), $conversation, $data['message_id']);
        return response()->json(['ok' => true, 'count' => $this->messages->unreadCount($request->user())]);
    }
}
