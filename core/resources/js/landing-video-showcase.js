/**
 * Landing video showcase — scroll reveal for title + placeholder frame
 */
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { initLandingScroll, REDUCED_MOTION } from './landing-scroll';

gsap.registerPlugin(ScrollTrigger);

function isInView(el, threshold = 0.15) {
    const rect = el.getBoundingClientRect();
    const vh = window.innerHeight || document.documentElement.clientHeight;
    return rect.top < vh * (1 - threshold) && rect.bottom > vh * 0.1;
}

function revealSection(section, eyebrow, title, subtitle, media) {
    section.classList.add('is-revealed');

    gsap
        .timeline({ defaults: { ease: 'power3.out' } })
        .fromTo(eyebrow, { y: 14, opacity: 0 }, { y: 0, opacity: 1, duration: 0.5 }, 0)
        .fromTo(title, { y: 22, opacity: 0, filter: 'blur(6px)' }, { y: 0, opacity: 1, filter: 'blur(0px)', duration: 0.65 }, 0.08)
        .fromTo(subtitle, { y: 16, opacity: 0 }, { y: 0, opacity: 1, duration: 0.55 }, 0.22)
        .fromTo(
            media,
            { y: 36, opacity: 0, scale: 0.94 },
            { y: 0, opacity: 1, scale: 1, duration: 0.85, ease: 'power2.out' },
            0.32
        );
}

function init() {
    const section = document.getElementById('video-showcase');
    if (!section) return;

    const eyebrow = section.querySelector('[data-video-eyebrow]');
    const title = section.querySelector('[data-video-title]');
    const subtitle = section.querySelector('[data-video-subtitle]');
    const media = section.querySelector('[data-video-media]');

    if (!eyebrow || !title || !subtitle || !media) return;

    if (REDUCED_MOTION) {
        section.classList.add('is-revealed');
        return;
    }

    initLandingScroll();

    const played = { done: false };

    const run = () => {
        if (played.done) return;
        played.done = true;
        revealSection(section, eyebrow, title, subtitle, media);
    };

    ScrollTrigger.create({
        trigger: section,
        start: 'top 82%',
        once: true,
        onEnter: run,
    });

    ScrollTrigger.refresh();

    if (isInView(section)) {
        run();
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
