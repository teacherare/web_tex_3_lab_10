(() => {
    const banner = document.querySelector('#online-books.carousel');
    if (!banner || !window.bootstrap?.Carousel) {
        return;
    }

    const carousel = window.bootstrap.Carousel.getOrCreateInstance(banner);
    const toggle = banner.querySelector('[data-pause-label]');
    const slides = banner.querySelector('.carousel-inner');

    const setPaused = paused => {
        if (paused) {
            carousel.pause();
        } else {
            carousel.cycle();
        }

        toggle.classList.toggle('is-paused', paused);
        toggle.setAttribute('aria-label', paused ? toggle.dataset.resumeLabel : toggle.dataset.pauseLabel);
        slides.setAttribute('aria-live', paused ? 'polite' : 'off');
    };

    toggle.addEventListener('click', () => setPaused(!toggle.classList.contains('is-paused')));
    slides.addEventListener('focusin', () => setPaused(true));
    setPaused(window.matchMedia('(prefers-reduced-motion: reduce)').matches);
})();
