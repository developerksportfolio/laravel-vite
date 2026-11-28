import { Modal } from 'bootstrap';

// Formulare mit data-confirm erst nach Bestätigung im Bootstrap-Dialog absenden (kein alert/confirm).
export function initConfirm() {
    const el = document.getElementById('confirmModal');
    if (!el) return;
    const modal = new Modal(el);
    let pending = null;

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === '1') return;
            event.preventDefault();
            pending = form;
            el.querySelector('[data-confirm-text]').textContent = form.dataset.confirm;
            modal.show();
        });
    });

    el.querySelector('[data-confirm-ok]').addEventListener('click', () => {
        if (!pending) return;
        pending.dataset.confirmed = '1';
        modal.hide();
        pending.requestSubmit();
    });
}
