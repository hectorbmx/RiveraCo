@extends('layouts.admin')
@section('title', 'Mensajes')
@section('content')
<div class="mx-auto max-w-6xl space-y-4" x-data="messageInbox()" x-init="start()">
    <div><h1 class="text-2xl font-bold text-slate-900">Mensajes</h1><p class="text-sm text-slate-600">Conversaciones privadas entre usuarios.</p></div>
    <p x-cloak x-show="error" x-text="error" role="alert" class="rounded-lg bg-red-100 p-3 text-sm text-red-800"></p>
    <div class="grid gap-4 md:grid-cols-3">
        <section class="rounded-xl border border-slate-200 bg-white p-4">
            <h2 class="font-semibold">Nueva conversación</h2>
            <form @submit.prevent="search(1)" class="mt-2 flex gap-2">
                <label for="message-search" class="sr-only">Buscar usuario</label>
                <input id="message-search" x-model="query" maxlength="100" class="w-full min-w-0 rounded-lg border-slate-300 text-sm" placeholder="Buscar usuario">
                <button class="rounded-lg bg-blue-700 px-3 text-sm text-white">Buscar</button>
            </form>
            <div class="mt-2 max-h-40 overflow-auto">
                <template x-for="user in users" :key="user.id"><button type="button" @click="openUser(user)" class="block w-full rounded p-2 text-left text-sm hover:bg-slate-100" x-text="user.name"></button></template>
                <p x-show="searched && !users.length" class="p-2 text-sm text-slate-500">Sin resultados.</p>
                <button x-show="nextUsers" type="button" @click="search(userPage + 1)" class="p-2 text-sm text-blue-600">Más usuarios</button>
            </div>
            <h2 class="mt-5 font-semibold">Conversaciones</h2>
            <p x-show="!conversations.length" class="mt-2 text-sm text-slate-500">Aún no hay conversaciones.</p>
            <template x-for="item in conversations" :key="item.id">
                <button type="button" @click="select(item)" class="mt-1 block w-full rounded-lg p-2 text-left text-sm hover:bg-slate-100" :class="selected?.id === item.id ? 'bg-slate-100 font-semibold' : ''" x-text="item.other_user_name"></button>
            </template>
            <button x-show="moreConversations" type="button" @click="loadMoreConversations()" class="mt-2 text-sm text-blue-600">Más conversaciones</button>
        </section>
        <section class="rounded-xl border border-slate-200 bg-white p-4 md:col-span-2">
            <p x-show="!selected" class="py-8 text-center text-sm text-slate-500">Selecciona una conversación para empezar.</p>
            <div x-cloak x-show="selected">
                <h2 class="border-b border-slate-200 pb-3 font-semibold" x-text="selected?.other_user_name"></h2>
                <div x-ref="messageList" @scroll.debounce.150ms="confirmVisible()" tabindex="0" aria-label="Historial de mensajes" class="mt-3 h-80 space-y-3 overflow-y-auto" aria-live="polite">
                    <button x-show="hasOlder" type="button" @click="loadOlder()" class="text-sm text-blue-600">Cargar mensajes anteriores</button>
                    <template x-for="message in messages" :key="message.id">
                        <div :data-message-id="message.id" :class="Number(message.sender_id) === userId ? 'ml-auto bg-blue-100 text-slate-900' : 'bg-slate-100 text-slate-900'" class="rivera-message-bubble max-w-[85%] whitespace-pre-wrap break-words rounded-xl p-3 text-sm">
                            <span x-text="message.body"></span><time class="mt-1 block text-xs text-slate-600" x-text="message.created_at"></time>
                        </div>
                    </template>
                </div>
                <form @submit.prevent="send()" class="mt-4 space-y-2">
                    <label for="message-body" class="block text-sm font-medium">Mensaje</label>
                    <textarea id="message-body" x-model="body" maxlength="4000" rows="3" required class="w-full rounded-lg border-slate-300"></textarea>
                    <button :disabled="sending" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">Enviar</button>
                </form>
            </div>
        </section>
    </div>
</div>
@endsection
@push('scripts')
<script>
function messageInbox() {
    return {
        userId: @js(auth()->id()), query: '', users: [], userPage: 1, nextUsers: false, searched: false,
        conversations: [], moreConversations: false, selected: null, messages: [], body: '', error: '', sending: false, pending: null, hasOlder: false, readCursor: 0, readBusy: false,
        async call(url, options = {}) {
            const response = await fetch(url, { ...options, headers: {'Accept': 'application/json', 'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content} });
            if (!response.ok) { const data = await response.json().catch(() => ({})); throw new Error(data.message || 'No se pudo completar la operación.'); }
            return response.json();
        },
        post(url, data) { return this.call(url, {method: 'POST', body: JSON.stringify(data)}); },
        url(id, suffix = '') { return @js(url('/mensajes/conversaciones')) + '/' + id + suffix; },
        async refresh() {
            try { const data = await this.call(@js(route('messages.summary')));
                const combined = new Map([...this.conversations, ...data.conversations].map(item => [item.id, item]));
                this.conversations = [...combined.values()].sort((a, b) => String(b.updated_at).localeCompare(String(a.updated_at)) || Number(b.id) - Number(a.id));
                if (this.conversations.length === data.conversations.length) this.moreConversations = data.conversations.length === 50;
                if (!this.selected) { const id = Number(new URLSearchParams(location.search).get('conversacion')); const item = this.conversations.find(x => Number(x.id) === id); if (item) await this.select(item); }
                else await this.load(false);
            } catch (e) { this.error = e.message; }
        },
        async loadMoreConversations() {
            try { const last = this.conversations[this.conversations.length - 1];
                const data = await this.call(@js(route('messages.summary')) + '?before=' + last.id);
                const combined = new Map([...this.conversations, ...data.conversations].map(item => [item.id, item]));
                this.conversations = [...combined.values()].sort((a, b) => String(b.updated_at).localeCompare(String(a.updated_at)) || Number(b.id) - Number(a.id));
                this.moreConversations = data.conversations.length === 50;
            } catch (e) { this.error = e.message; }
        },
        async search(page) {
            try { const data = await this.call(@js(route('messages.users')) + '?q=' + encodeURIComponent(this.query) + '&page=' + page);
                this.users = page === 1 ? data.users.data : [...this.users, ...data.users.data]; this.userPage = page; this.nextUsers = !!data.users.next_page_url; this.searched = true;
            } catch (e) { this.error = e.message; }
        },
        async openUser(user) {
            try { const data = await this.post(@js(route('messages.open')), {user_id: user.id});
                await this.select({id: data.id, other_user_name: user.name}); await this.refresh();
            } catch (e) { this.error = e.message; }
        },
        async select(item) { this.selected = item; this.messages = []; this.hasOlder = false; this.pending = null; this.readCursor = Number(item.last_read_message_id || 0); await this.load(false, true); },
        async load(older, initial = false) {
            const id = this.selected?.id; if (!id) return;
            const list = this.$refs.messageList;
            const nearBottom = list && list.scrollHeight - list.scrollTop - list.clientHeight < 48;
            try { const before = older && this.messages.length ? '?before=' + this.messages[0].id : '';
                const data = await this.call(this.url(id) + before);
                if (Number(this.selected?.id) !== Number(id)) return;
                const rows = data.messages.reverse();
                if (older) { this.messages = [...rows, ...this.messages]; this.hasOlder = rows.length === 50; }
                else {
                    const combined = new Map([...this.messages, ...rows].map(message => [message.id, message]));
                    this.messages = [...combined.values()].sort((a, b) => Number(a.id) - Number(b.id));
                    if (this.messages.length === rows.length) this.hasOlder = rows.length === 50;
                }
                if (!older && (initial || nearBottom)) this.$nextTick(() => {
                    if (Number(this.selected?.id) !== Number(id)) return;
                    list.scrollTop = list.scrollHeight;
                    this.confirmVisible();
                });
            } catch (e) { this.error = e.message; }
        },
        async confirmVisible() {
            if (document.hidden || !this.selected || this.readBusy) return;
            const list = this.$refs.messageList;
            if (!list || list.scrollHeight - list.scrollTop - list.clientHeight > 4) return;
            const last = list.querySelector('[data-message-id]:last-child');
            const rect = last?.getBoundingClientRect();
            const container = list.getBoundingClientRect();
            if (!rect || rect.bottom > Math.min(container.bottom, window.innerHeight) || rect.bottom <= Math.max(container.top, 0)) return;
            const id = Number(last?.dataset.messageId || 0);
            if (!id || id <= this.readCursor) return;
            const conversation = this.selected.id;
            this.readBusy = true;
            try {
                await this.post(this.url(conversation, '/lectura'), {message_id: id});
                if (Number(this.selected?.id) === Number(conversation)) this.readCursor = Math.max(this.readCursor, id);
                window.dispatchEvent(new Event('messages-read'));
            } catch (e) { this.error = e.message; }
            finally { this.readBusy = false; }
        },
        loadOlder() { return this.load(true); },
        async send() {
            const text = this.body.trim(); if (!text || this.sending || !this.selected) return;
            if (!this.pending || this.pending.body !== text || this.pending.id !== this.selected.id)
                this.pending = {body: text, id: this.selected.id, key: crypto.randomUUID()};
            this.sending = true;
            try { await this.post(this.url(this.pending.id, '/mensajes'), {body: this.pending.body, client_message_id: this.pending.key});
                this.body = ''; this.pending = null; this.error = ''; await this.refresh();
            } catch (e) { this.error = e.message; } finally { this.sending = false; }
        },
        start() { this.refresh(); const timer = setInterval(() => { if (!document.hidden) this.refresh(); }, 30000);
            document.addEventListener('visibilitychange', () => { if (!document.hidden) this.refresh(); });
            window.addEventListener('scroll', () => this.confirmVisible(), {passive: true, capture: true});
            window.addEventListener('pagehide', () => clearInterval(timer), {once: true}); }
    };
}
</script>
@endpush
