<div class="relative" x-data="messageEnvelope()" x-init="start()" @click.outside="open = false" @keydown.escape.window="open = false">
    <button type="button" @click="open = !open; if (open) refresh()" :aria-expanded="open.toString()"
            aria-label="Mensajes" class="relative rounded-full p-2 text-slate-500 hover:bg-slate-100">
        <svg aria-hidden="true" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
            <rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/>
        </svg>
        <span x-cloak x-show="count > 0" x-text="count > 99 ? '99+' : count"
              class="absolute right-0 top-0 rounded-full bg-red-600 px-1.5 text-xs font-bold text-white"></span>
    </button>
    <div x-cloak x-show="open" class="rivera-nav rivera-notifications absolute right-0 z-50 mt-2 w-80 rounded-xl border border-slate-200 bg-white p-3 shadow-xl">
        <div class="flex items-center justify-between gap-3"><strong>Mensajes</strong><a class="text-sm text-blue-600" href="{{ route('messages.index') }}">Abrir buzón</a></div>
        <p x-show="error" class="py-3 text-sm text-red-600">No se pudieron cargar los mensajes.</p>
        <p x-show="!error && !items.length" class="py-3 text-sm text-slate-500">No hay conversaciones.</p>
        <template x-for="item in items.slice(0, 5)" :key="item.id">
            <a :href="'{{ route('messages.index') }}?conversacion=' + item.id" class="block rounded-lg px-2 py-2 text-sm hover:bg-slate-100" x-text="item.other_user_name"></a>
        </template>
    </div>
</div>
@once
<script>
function messageEnvelope() {
    return {
        open: false, count: 0, items: [], error: false, timer: null,
        async refresh() {
            try {
                await fetch(@js(route('messages.presence')), {method: 'POST', headers: {'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content}});
                const response = await fetch(@js(route('messages.summary')), {headers: {'Accept': 'application/json'}});
                if (!response.ok) throw new Error();
                const data = await response.json();
                this.count = data.count; this.items = data.conversations; this.error = false;
            } catch (_) { this.error = true; }
        },
        start() {
            this.refresh();
            this.timer = setInterval(() => { if (!document.hidden) this.refresh(); }, 30000);
            document.addEventListener('visibilitychange', () => { if (!document.hidden) this.refresh(); });
            window.addEventListener('messages-read', () => this.refresh());
            window.addEventListener('pagehide', () => clearInterval(this.timer), {once: true});
        }
    };
}
</script>
@endonce
