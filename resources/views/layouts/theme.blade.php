{{-- Run synchronously before styles and deferred Vite modules. --}}
<style media="screen">
    html.dark { background-color: var(--rivera-page, #0f172a); }
</style>
<script>
    (() => {
        const key = 'rivera.theme';
        const root = document.documentElement;
        let selected;
        let printing = false;

        function apply(theme) {
            selected = theme === 'dark' ? 'dark' : 'light';
            root.classList.toggle('dark', !printing && selected === 'dark');
        }

        let initial = 'light';
        try {
            initial = localStorage.getItem(key);
        } catch {
            // Storage may be disabled in this browser.
        }
        apply(initial);

        // Tailwind's dark utilities also apply to print, including pagination.
        window.addEventListener('beforeprint', () => {
            printing = true;
            apply(selected);
        });
        window.addEventListener('afterprint', () => {
            printing = false;
            apply(selected);
        });

        window.addEventListener('storage', event => {
            if (event.key === key || event.key === null) apply(event.newValue);
        });

        window.riveraTheme = {
            get current() {
                return selected;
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
