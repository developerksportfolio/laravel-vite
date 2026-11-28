// Druckansicht: Button „Drucken“ ohne Inline-JavaScript.
document.querySelectorAll('[data-print]').forEach((button) => {
    button.addEventListener('click', () => window.print());
});
