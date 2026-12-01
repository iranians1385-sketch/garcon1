/**
 * Landing order flow — vertical stacking cards.
 */
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { initLandingScroll, REDUCED_MOTION, isLandingMobile } from './landing-scroll';

gsap.registerPlugin(ScrollTrigger);

const STATIC_STACK_MEDIA = window.matchMedia('(hover: none), (pointer: coarse), (max-width: 1024px)');

function getStackEndTop(index) {
    return 76 + index * 14;
}

function getCardScale(index, total) {
    if (index === total - 1) return 1;
    return 0.92 + 0.012 * index;
}

function initDesktopStacking(section, wrappers, cards) {
    const total = cards.length;
    if (total < 2) return;

    gsap.context(() => {
        cards.forEach((card) => {
            gsap.set(card, {
                transformOrigin: 'top center',
                force3D: true,
                willChange: 'transform, opacity',
            });
        });

        wrappers.forEach((wrapper, index) => {
            const card = cards[index];
            const nextWrapper = wrappers[index + 1];

            gsap.fromTo(
                card,
                { autoAlpha: 0, y: 24 },
                {
                    autoAlpha: 1,
                    y: 0,
                    duration: 0.7,
                    ease: 'power3.out',
                    scrollTrigger: {
                        trigger: wrapper,
                        start: 'top 86%',
                        toggleActions: 'play none none reverse',
                        invalidateOnRefresh: true,
                    },
                }
            );

            if (!nextWrapper) return;

            gsap.to(card, {
                scale: getCardScale(index, total),
                ease: 'none',
                scrollTrigger: {
                    trigger: nextWrapper,
                    start: 'top 72%',
                    end: () => `top ${getStackEndTop(index)}`,
                    scrub: 0.5,
                    invalidateOnRefresh: true,
                    fastScrollEnd: true,
                },
            });
        });
    }, section);
}

function preloadCardImages(section) {
    section.querySelectorAll('.order-flow__card-bg').forEach((img, index) => {
        if (index > 1) return;

        img.loading = 'eager';

        const markLoaded = () => img.classList.add('is-loaded');

        if (img.complete && img.naturalWidth > 0) {
            markLoaded();
            return;
        }

        img.addEventListener('load', markLoaded, { once: true });

        img.addEventListener(
            'error',
            () => {
                const src = img.getAttribute('src');
                if (!src || img.dataset.retried === '1') return;

                img.dataset.retried = '1';
                const retryUrl = src.includes('?') ? `${src}&r=1` : `${src}?r=1`;
                img.src = retryUrl;
            },
            { once: true }
        );
    });
}

function shouldUseStaticStack() {
    return isLandingMobile() || STATIC_STACK_MEDIA.matches;
}

function initStaticStack(section, cards, titleFill) {
    section.classList.add('order-flow--touch');

    if (titleFill) {
        titleFill.style.clipPath = '';
    }

    cards.forEach((card) => {
        card.style.opacity = '1';
        card.style.visibility = 'visible';
        card.style.transform = 'none';
        card.style.willChange = 'auto';
    });

    const header = section.querySelector('.order-flow__header');
    if (!header) {
        section.classList.add('is-header-visible');
        return;
    }

    const observer = new IntersectionObserver(
        ([entry]) => {
            if (entry.isIntersecting) {
                section.classList.add('is-header-visible');
                observer.disconnect();
            }
        },
        { threshold: 0.12 }
    );

    observer.observe(header);
}

function initDesktopTitleFill(section, titleStack, titleFill) {
    if (!titleFill) return;

    gsap.set(titleFill, { clipPath: 'inset(0 0 0 100%)' });

    gsap.to(titleFill, {
        clipPath: 'inset(0 0 0 0%)',
        ease: 'none',
        scrollTrigger: {
            trigger: section,
            start: 'top 82%',
            end: 'top 24%',
            scrub: true,
        },
    });

    if (titleStack) {
        gsap.fromTo(
            titleStack,
            { y: 18, opacity: 0.72 },
            {
                y: 0,
                opacity: 1,
                ease: 'none',
                scrollTrigger: {
                    trigger: section,
                    start: 'top 90%',
                    end: 'top 58%',
                    scrub: true,
                },
            }
        );
    }
}

function init() {
    const section = document.getElementById('order-flow');
    if (!section) return;

    const wrappers = gsap.utils.toArray(section.querySelectorAll('[data-order-flow-card-wrapper]'));
    const cards = gsap.utils.toArray(section.querySelectorAll('[data-order-flow-card]'));
    const titleStack = section.querySelector('[data-order-flow-title-stack]');
    const titleFill = section.querySelector('[data-order-flow-title-fill]');

    if (REDUCED_MOTION) {
        section.classList.add('is-header-visible');
        if (titleFill) titleFill.style.clipPath = 'inset(0 0 0 0%)';

        cards.forEach((card) => {
            card.style.opacity = '1';
            card.style.visibility = 'visible';
            card.style.transform = 'none';
        });
        preloadCardImages(section);
        return;
    }

    initLandingScroll();
    preloadCardImages(section);

    if (shouldUseStaticStack()) {
        initStaticStack(section, cards, titleFill);
    } else {
        initDesktopTitleFill(section, titleStack, titleFill);
        initDesktopStacking(section, wrappers, cards);
        window.addEventListener('load', () => ScrollTrigger.refresh(), { once: true });
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
