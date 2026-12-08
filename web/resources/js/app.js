import './bootstrap';

function initHomeMotion() {
    const home = document.querySelector('.gh-home');

    if (!home) {
        return;
    }

    const motionItems = home.querySelectorAll('[data-home-reveal-item]');
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (reduceMotion || !('IntersectionObserver' in window)) {
        home.classList.add('is-motion-reduced', 'is-intro-visible');
        motionItems.forEach((item) => item.classList.add('is-visible'));
        return;
    }

    home.classList.add('is-motion-ready');
    void home.offsetWidth;
    home.classList.add('is-intro-visible');

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) {
                return;
            }

            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
        });
    }, {
        threshold: 0.12,
        rootMargin: '0px 0px -7% 0px',
    });

    motionItems.forEach((item) => observer.observe(item));

    let frameRequested = false;

    const updateParallax = () => {
        const offset = Math.min(window.scrollY * 0.045, 32);
        home.style.setProperty('--gh-home-parallax', `${offset}px`);
        frameRequested = false;
    };

    window.addEventListener('scroll', () => {
        if (!frameRequested) {
            frameRequested = true;
            window.requestAnimationFrame(updateParallax);
        }
    }, { passive: true });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initHomeMotion, { once: true });
} else {
    initHomeMotion();
}
