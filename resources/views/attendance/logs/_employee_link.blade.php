<dialog id="attendance-employee-link" aria-labelledby="attendance-employee-title"
        class="w-[calc(100%-2rem)] max-w-lg max-h-[90vh] overflow-y-auto rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-900/60"
        data-search-url="{{ route('attendance.sirico-employees.search') }}">
    <form class="space-y-4 p-5">
        @csrf
        <div>
            <h2 id="attendance-employee-title" class="text-lg font-semibold text-[#0B265A]">Vincular empleado de SIRICO</h2>
            <p data-clock-name class="mt-1 text-sm font-medium text-slate-800"></p>
            <p data-clock-label class="text-sm text-slate-600"></p>
            <p data-current-link class="mt-2 text-sm text-slate-600"></p>
        </div>

        <label class="block text-sm font-medium text-slate-800" for="attendance-employee-query">Buscar por nombre o ID de SIRICO</label>
        <input id="attendance-employee-query" type="search" maxlength="100" autocomplete="off"
               class="w-full rounded-xl border-slate-300 text-sm focus:border-[#0B265A] focus:ring-[#0B265A]">
        <div data-search-results class="max-h-56 overflow-y-auto rounded-lg border border-slate-200"></div>
        <p data-feedback role="status" class="text-sm text-slate-700"></p>

        <div class="flex flex-wrap justify-end gap-2">
            <button type="button" data-cancel class="rounded-lg px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Cancelar</button>
            <button type="submit" disabled class="rounded-lg bg-[#0B265A] px-4 py-2 text-sm font-semibold text-white disabled:opacity-40">
                Guardar vínculo
            </button>
        </div>
    </form>
</dialog>

@push('scripts')
<script>
(() => {
    const dialog = document.getElementById('attendance-employee-link');
    const form = dialog.querySelector('form');
    const input = dialog.querySelector('input[type=search]');
    const results = dialog.querySelector('[data-search-results]');
    const feedback = dialog.querySelector('[data-feedback]');
    const submit = dialog.querySelector('[type=submit]');
    const cancel = dialog.querySelector('[data-cancel]');
    let timer;
    let pendingSearch;
    let endpoint;
    let selectedEmployee;
    let saving = false;

    function queueSearch() {
        clearTimeout(timer);
        pendingSearch?.abort();
        selectedEmployee = null;
        submit.disabled = true;
        results.replaceChildren();
        const query = input.value.trim();
        if (query.length < 2 && !/^\d+$/.test(query)) {
            feedback.textContent = 'Escribe al menos dos letras o un ID.';
            return;
        }

        const request = new AbortController();
        pendingSearch = request;
        feedback.textContent = 'Buscando…';
        timer = setTimeout(async () => {
            try {
                const url = new URL(dialog.dataset.searchUrl);
                url.searchParams.set('q', query);
                const response = await fetch(url, { signal: request.signal, headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error();
                const { data } = await response.json();
                if (request.signal.aborted) return;

                feedback.textContent = data.length ? 'Selecciona el empleado que corresponde.' : 'Sin coincidencias.';
                for (const employee of data) {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'block w-full border-b border-slate-100 px-3 py-2 text-left text-sm hover:bg-slate-50';
                    button.textContent = employee.name + ' · ID ' + employee.id + (employee.active ? '' : ' · Inactivo');
                    button.addEventListener('click', () => {
                        selectedEmployee = employee;
                        feedback.textContent = 'Empleado seleccionado: ' + button.textContent;
                        submit.disabled = false;
                    });
                    results.append(button);
                }
            } catch (error) {
                if (!request.signal.aborted) feedback.textContent = 'No se pudo buscar. Intenta de nuevo.';
            }
        }, 250);
    }

    document.querySelectorAll('[data-employee-link]').forEach(button => {
        button.addEventListener('click', () => {
            endpoint = button.dataset.employeeLink;
            dialog.querySelector('p[data-clock-name]').textContent = button.dataset.clockName;
            dialog.querySelector('p[data-clock-label]').textContent = button.dataset.clockLabel;
            dialog.querySelector('[data-current-link]').textContent = button.dataset.linkedName
                ? 'Vínculo actual: ' + button.dataset.linkedName : 'Sin vincular';
            input.value = button.dataset.clockName === 'Sin nombre' ? '' : button.dataset.clockName.slice(0, input.maxLength);
            dialog.showModal();
            input.focus();
            input.select();
            queueSearch();
        });
    });

    input.addEventListener('input', queueSearch);
    cancel.addEventListener('click', () => dialog.close());
    dialog.addEventListener('cancel', event => { if (saving) event.preventDefault(); });
    dialog.addEventListener('close', () => {
        clearTimeout(timer);
        pendingSearch?.abort();
    });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (!selectedEmployee || saving) return;
        saving = true;
        submit.disabled = cancel.disabled = input.disabled = true;
        results.replaceChildren();
        feedback.textContent = 'Guardando vínculo…';
        try {
            const response = await fetch(endpoint, {
                method: 'PATCH',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': form.elements._token.value,
                },
                body: JSON.stringify({ empleado_id: selectedEmployee.id }),
            });
            const payload = await response.json();
            if (!response.ok) {
                feedback.textContent = payload.errors?.empleado_id?.[0] || 'No se pudo guardar el vínculo.';
                return;
            }
            window.location.reload();
        } catch {
            feedback.textContent = 'No se pudo guardar el vínculo. Intenta de nuevo.';
        } finally {
            saving = false;
            submit.disabled = cancel.disabled = input.disabled = false;
        }
    });
})();
</script>
@endpush
