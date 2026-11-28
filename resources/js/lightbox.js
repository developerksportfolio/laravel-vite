import { Carousel, Modal } from 'bootstrap';

// Galerie-Lightbox: Klick auf ein Vorschaubild öffnet das Vollbild-Modal beim passenden Foto.
// Strg/Cmd/Shift-Klick und Mittelklick öffnen das Bild weiter wie gewohnt im neuen Tab.
export function initLightbox() {
    const modalEl = document.getElementById('galleryLightbox');
    const carouselEl = document.getElementById('galleryCarousel');
    if (!modalEl || !carouselEl) return;

    const modal = Modal.getOrCreateInstance(modalEl);
    const carousel = Carousel.getOrCreateInstance(carouselEl, { interval: false, touch: true, keyboard: false });
    const caption = modalEl.querySelector('[data-lightbox-caption]');
    const counter = modalEl.querySelector('[data-lightbox-counter]');
    const items = [...carouselEl.querySelectorAll('.carousel-item')];
    let trigger = null;

    const update = (index) => {
        if (caption) caption.textContent = items[index]?.dataset.caption ?? '';
        if (counter) {
            counter.textContent = counter.dataset.template
                .replace(':current', String(index + 1))
                .replace(':total', counter.dataset.total);
        }
    };

    // Ohne Animation direkt zum Foto springen (kein Durchlaufen aller Folien beim Öffnen).
    const showIndex = (index) => {
        items.forEach((item, i) => item.classList.toggle('active', i === index));
        update(index);
    };

    document.querySelectorAll('[data-lightbox-index]').forEach((link) => {
        link.addEventListener('click', (event) => {
            if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            trigger = link;
            showIndex(Number(link.dataset.lightboxIndex));
            modal.show();
        });
    });

    // Laufende Videos anhalten, sobald weitergeblättert oder geschlossen wird.
    const pauseVideos = () => carouselEl.querySelectorAll('video').forEach((v) => v.pause());

    carouselEl.addEventListener('slide.bs.carousel', pauseVideos);
    carouselEl.addEventListener('slid.bs.carousel', (event) => update(event.to));
    modalEl.addEventListener('hide.bs.modal', pauseVideos);
    // Pfeiltasten auch ohne Fokus im Slider.
    modalEl.addEventListener('keydown', (event) => {
        if (event.target instanceof HTMLVideoElement) return; // im Video spulen die Pfeiltasten
        if (event.key === 'ArrowLeft') carousel.prev();
        if (event.key === 'ArrowRight') carousel.next();
    });
    modalEl.addEventListener('hidden.bs.modal', () => trigger?.focus());
}
