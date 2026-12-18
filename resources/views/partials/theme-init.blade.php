<script>
    (function () {
        var STORAGE_KEY = 'sb_theme';
        function readSavedTheme() {
            try {
                var val = window.localStorage.getItem(STORAGE_KEY);
                return val === 'dark' ? 'dark' : 'light';
            } catch (e) {
                return 'light';
            }
        }
        function syncButtons(theme) {
            document.querySelectorAll('[data-sb-theme-btn]').forEach(function (btn) {
                var target = btn.getAttribute('data-sb-theme-btn');
                var active = target === theme;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
        }
        function applyTheme(theme, persist) {
            var resolved = theme === 'dark' ? 'dark' : 'light';
            document.documentElement.setAttribute('data-theme', resolved);
            document.documentElement.setAttribute('data-bs-theme', resolved);
            if (persist) {
                try {
                    window.localStorage.setItem(STORAGE_KEY, resolved);
                } catch (e) {}
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', function () {
                    syncButtons(resolved);
                }, { once: true });
            } else {
                syncButtons(resolved);
            }
            return resolved;
        }

        window.sbApplyTheme = function (theme) {
            return applyTheme(theme, true);
        };
        window.sbToggleTheme = function () {
            var current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            return applyTheme(current === 'dark' ? 'light' : 'dark', true);
        };
        window.addEventListener('storage', function (e) {
            if (e.key === STORAGE_KEY) {
                applyTheme(e.newValue === 'dark' ? 'dark' : 'light', false);
            }
        });

        applyTheme(readSavedTheme(), false);
    })();
</script>
