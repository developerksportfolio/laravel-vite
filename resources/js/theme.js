// Hell-/Dunkelmodus: "light" | "dark" | "auto" (Standard = Systemeinstellung).
// Das erste Setzen passiert per Inline-Skript im <head>, damit nichts aufblitzt.
const KEY = 'theme';
const media = window.matchMedia('(prefers-color-scheme: dark)');

function stored() {
    try {
        return localStorage.getItem(KEY) || 'auto';
    } catch {
        return 'auto';
    }
}

function apply(mode) {
    const resolved = mode === 'auto' ? (media.matches ? 'dark' : 'light') : mode;
    document.documentElement.setAttribute('data-bs-theme', resolved);
    document.querySelectorAll('[data-theme-value]').forEach((el) => {
        el.classList.toggle('active', el.dataset.themeValue === mode);
        el.setAttribute('aria-pressed', String(el.dataset.themeValue === mode));
    });
}

export function initThemeToggle() {
    apply(stored());

    media.addEventListener('change', () => {
        if (stored() === 'auto') apply('auto');
    });

    document.querySelectorAll('[data-theme-value]').forEach((el) => {
        el.addEventListener('click', () => {
            const mode = el.dataset.themeValue;
            try {
                localStorage.setItem(KEY, mode);
            } catch {
                // Speicher nicht verfügbar (z. B. privater Modus) – nur für diese Seite anwenden
            }
            apply(mode);
        });
    });
}
