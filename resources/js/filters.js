// Filter der Kursliste: Auswahlfelder schicken das Formular sofort ab.
// Ohne JavaScript funktioniert der "Filtern"-Button weiterhin.
export function initFilters() {
    document.querySelectorAll('[data-filter-form] [data-autosubmit]').forEach((el) => {
        el.addEventListener('change', () => el.form.requestSubmit());
    });
}
