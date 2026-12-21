/**
 * HelpDesk RAG - Global Theme Controller (Light & Dark Mode)
 * Gestión persistente del tema sin parpadeos y con sincronización en tiempo real
 */

(function() {
    const THEME_KEY = 'helpdesk-theme';

    const getStoredTheme = () => localStorage.getItem(THEME_KEY);

    const getPreferredTheme = () => {
        const stored = getStoredTheme();
        if (stored) return stored;
        return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    };

    const syncToggleUI = (theme) => {
        const isDark = theme === 'dark';
        const label = isDark ? 'Dark Mode' : 'Light Mode';
        const toggleButtons = document.querySelectorAll('.theme-toggle-btn');

        toggleButtons.forEach(btn => {
            btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
            const textEl = btn.querySelector('.theme-switch-text');
            if (textEl) {
                textEl.textContent = label;
            }
        });
    };

    let transitionTimer = null;

    const setTheme = (theme, smooth = false) => {
        const apply = () => {
            document.documentElement.setAttribute('data-theme', theme);
            localStorage.setItem(THEME_KEY, theme);
            syncToggleUI(theme);
            window.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme } }));
        };

        if (!smooth) {
            apply();
            return;
        }

        document.documentElement.classList.add('theme-transitioning');
        clearTimeout(transitionTimer);
        transitionTimer = setTimeout(() => {
            document.documentElement.classList.remove('theme-transitioning');
        }, 650);

        if (typeof document.startViewTransition === 'function') {
            document.startViewTransition(apply);
        } else {
            apply();
        }
    };

    // Inicializar listeners al cargar el DOM
    document.addEventListener('DOMContentLoaded', () => {
        const initialTheme = document.documentElement.getAttribute('data-theme') || getPreferredTheme();
        document.documentElement.setAttribute('data-theme', initialTheme);
        syncToggleUI(initialTheme);

        // Enlazar todos los botones con clase theme-toggle-btn
        const toggleButtons = document.querySelectorAll('.theme-toggle-btn');

        toggleButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
                const nextTheme = currentTheme === 'dark' ? 'light' : 'dark';
                setTheme(nextTheme, true);
            });
        });

        // Escuchar cambios del sistema operativo si el usuario no ha forzado uno
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
            if (!getStoredTheme()) {
                setTheme(e.matches ? 'dark' : 'light');
            }
        });
    });

    // Sincronizar al volver con botones Atrás/Adelante del navegador (bfcache)
    window.addEventListener('pageshow', () => {
        const currentTheme = getPreferredTheme();
        document.documentElement.setAttribute('data-theme', currentTheme);
        syncToggleUI(currentTheme);
    });

    // Sincronizar si el tema cambia desde otra pestaña
    window.addEventListener('storage', (e) => {
        if (e.key === THEME_KEY && e.newValue) {
            document.documentElement.setAttribute('data-theme', e.newValue);
            syncToggleUI(e.newValue);
        }
    });

    // Exponer API global
    window.HelpDeskTheme = {
        getTheme: () => document.documentElement.getAttribute('data-theme') || 'light',
        setTheme: setTheme
    };
})();
