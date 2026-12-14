{{-- Run synchronously before styles and deferred Vite modules. --}}
<style media="screen">
    html.dark { background-color: var(--rivera-page, #0f172a); }
</style>
<script>
    (() => {
        const key = 'rivera.theme';
        const root = document.documentElement;

        function apply(theme) {
            root.classList.toggle('dark', theme === 'dark');
        }

        let initial = 'light';
        try {
            initial = localStorage.getItem(key);
        } catch {
            // Storage may be disabled in this browser.
        }
        apply(initial);

        window.addEventListener('storage', event => {
            if (event.key === key || event.key === null) apply(event.newValue);
        });

        window.riveraTheme = {
            get current() {
                return root.classList.contains('dark') ? 'dark' : 'light';
            },
            set(theme) {
                if (theme !== 'dark' && theme !== 'light') return;
                apply(theme);
                try {
                    localStorage.setItem(key, theme);
                } catch {
                    // Keep the selection for the current page.
                }
            },
        };
    })();
</script>
