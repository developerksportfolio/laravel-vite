// Startseite: Hintergrundvideo anhalten/fortsetzen (WCAG 2.2.2 – bewegte Inhalte müssen sich stoppen lassen).
export function initHeroVideo() {
    const button = document.querySelector('[data-hero-video-toggle]');
    const video = document.querySelector('.hero-video');
    if (!button || !video) return;

    button.addEventListener('click', () => {
        const paused = video.paused;
        paused ? video.play() : video.pause();
        button.setAttribute('aria-label', paused ? button.dataset.labelPause : button.dataset.labelPlay);
        button.querySelector('i')?.classList.toggle('bi-pause-fill', paused);
        button.querySelector('i')?.classList.toggle('bi-play-fill', !paused);
    });
}
