<button type="button"
        x-data="{ dark: window.riveraTheme.current === 'dark' }"
        @storage.window="dark = window.riveraTheme.current === 'dark'"
        @click="dark = !dark; window.riveraTheme.set(dark ? 'dark' : 'light')"
        aria-label="Modo oscuro"
        :aria-pressed="dark"
        :title="dark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'"
        class="rivera-theme-toggle inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-slate-600 hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-500 print:hidden">
    <svg aria-hidden="true" class="h-5 w-5 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round">
        <path d="M20.8 13A9 9 0 0 1 11 3.2 9 9 0 1 0 20.8 13Z"/>
    </svg>
    <svg aria-hidden="true" class="hidden h-5 w-5 dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
        <circle cx="12" cy="12" r="4"/>
        <path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/>
    </svg>
</button>
