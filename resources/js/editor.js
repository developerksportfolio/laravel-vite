import Quill from 'quill';

const TOOLBAR = [
    [{ header: [2, 3, false] }],
    ['bold', 'italic', 'underline', 'link'],
    ['blockquote', { list: 'ordered' }, { list: 'bullet' }],
    ['image', 'clean'],
];

function showError(container, message) {
    const box = container.parentElement.querySelector('.editor-alert');
    if (!box) return;
    box.innerHTML = '';
    const alert = document.createElement('div');
    alert.className = 'alert alert-danger py-2 small';
    alert.textContent = message;
    box.appendChild(alert);
}

function imageHandler(quill, container) {
    const input = document.createElement('input');
    input.type = 'file';
    input.accept = 'image/jpeg,image/png,image/webp';
    input.addEventListener('change', async () => {
        const file = input.files?.[0];
        if (!file) return;
        const data = new FormData();
        data.append('image', file);
        try {
            const response = await fetch(container.dataset.uploadUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    Accept: 'application/json',
                },
                body: data,
            });
            const json = await response.json();
            if (!response.ok) {
                showError(container, json.errors?.image?.[0] ?? 'Upload fehlgeschlagen.');
                return;
            }
            const range = quill.getSelection(true);
            quill.insertEmbed(range.index, 'image', json.location, 'user');
        } catch {
            showError(container, 'Upload fehlgeschlagen.');
        }
    });
    input.click();
}

// Quill-Editor für jedes [data-editor]; schreibt das HTML beim Absenden ins Hidden-Feld.
// Das HTML wird serverseitig (CleanHtml/Purifier) ein zweites Mal bereinigt.
export function initEditors() {
    document.querySelectorAll('[data-editor]').forEach((container) => {
        const hidden = document.getElementById(container.dataset.input);
        const quill = new Quill(container, {
            theme: 'snow',
            modules: { toolbar: { container: TOOLBAR, handlers: { image: () => imageHandler(quill, container) } } },
        });
        if (hidden.value) {
            quill.clipboard.dangerouslyPasteHTML(hidden.value);
        }
        container.closest('form')?.addEventListener('submit', () => {
            // Quill 2 gibt jedes Leerzeichen als &nbsp; aus; normale Leerzeichen lassen Text umbrechen.
            const html = quill.getSemanticHTML().replaceAll('&nbsp;', ' ');
            hidden.value = quill.getText().trim() === '' && !html.includes('<img') ? '' : html;
        });
    });
}
