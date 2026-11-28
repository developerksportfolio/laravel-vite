import 'quill/dist/quill.snow.css';
import { initEditors } from './editor';

initEditors();

// Aufgeklappte Menügruppen merken (die Gruppe der aktuellen Seite ist immer offen).
const NAV_KEY = 'admin-nav-open';
function readOpen() {
    try {
        return JSON.parse(localStorage.getItem(NAV_KEY) ?? '[]');
    } catch {
        return [];
    }
}
function writeOpen(ids) {
    try {
        localStorage.setItem(NAV_KEY, JSON.stringify(ids));
    } catch {
        // Speicher nicht verfügbar (z. B. privates Fenster) – dann eben ohne Merken.
    }
}
document.querySelectorAll('[data-nav-group]').forEach((group) => {
    const toggle = document.querySelector(`[data-bs-target="#${group.id}"]`);
    if (readOpen().includes(group.id) && !group.classList.contains('show')) {
        group.classList.add('show');
        toggle?.classList.remove('collapsed');
        toggle?.setAttribute('aria-expanded', 'true');
    }
    group.addEventListener('shown.bs.collapse', () => writeOpen([...new Set([...readOpen(), group.id])]));
    group.addEventListener('hidden.bs.collapse', () => writeOpen(readOpen().filter((id) => id !== group.id)));
});
