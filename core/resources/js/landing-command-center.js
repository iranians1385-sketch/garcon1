/**
 * Landing command center — pinned intro + horizontal card scroll
 */
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { initLandingScroll, REDUCED_MOTION } from './landing-scroll';

gsap.registerPlugin(ScrollTrigger);

function getScrollConfig() {
    const mobile = window.matchMedia('(max-width: 768px)').matches;

    return {
        mobile,
        segmentVh: mobile ? 40 : 34,
        scrub: mobile ? 0.55 : 0.4,
    };
}

function isInView(el, threshold = 0.12) {
    const rect = el.getBoundingClientRect();
    const vh = window.innerHeight || document.documentElement.clientHeight;
    return rect.top < vh * (1 - threshold) && rect.bottom > vh * 0.08;
}

function initIntroTextFill(intro, titleStack, titleFill, subtitle) {
    gsap.set(titleFill, { clipPath: 'inset(0 0 0 100%)' });

    gsap.to(titleFill, {
        clipPath: 'inset(0 0 0 0%)',
        ease: 'none',
        scrollTrigger: {
            trigger: intro,
            start: 'top 80%',
            end: 'top 35%',
            scrub: true,
            onEnter: () => intro.classList.add('is-animated'),
            onLeaveBack: () => intro.classList.remove('is-animated'),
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
                    trigger: intro,
                    start: 'top 88%',
                    end: 'top 60%',
                    scrub: true,
                },
            }
        );
    }

    if (subtitle) {
        gsap.fromTo(
            subtitle,
            { opacity: 0, y: 12 },
            {
                opacity: 1,
                y: 0,
                ease: 'none',
                scrollTrigger: {
                    trigger: intro,
                    start: 'top 55%',
                    end: 'top 30%',
                    scrub: true,
                },
            }
        );
    }
}

function setActiveCard(cards, activeIndex) {
    cards.forEach((card, i) => {
        card.classList.toggle('is-active', i === activeIndex);
    });
}

function resetCardText(cards) {
    cards.forEach((card) => {
        const fill = card.querySelector('[data-cmd-step-headline-fill]');

        if (fill) {
            gsap.set(fill, { clipPath: 'inset(0 0 0 100%)' });
        }
    });
}

function animateCardText(tl, card, position, isFirst = false) {
    const fill = card.querySelector('[data-cmd-step-headline-fill]');

    if (fill) {
        tl.fromTo(
            fill,
            { clipPath: 'inset(0 0 0 100%)' },
            { clipPath: 'inset(0 0 0 0%)', ease: 'none', duration: 0.42 },
            isFirst ? position : position + 0.12
        );
    }
}

function syncSlideLayout(viewport, track, wrappers) {
    if (!viewport || !track || !wrappers.length) return 0;

    track.style.flexDirection = 'row';
    track.style.direction = 'ltr';
    track.style.gap = '0px';

    const slideWidth = viewport.clientWidth;
    wrappers.forEach((wrapper) => {
        wrapper.style.flex = `0 0 ${slideWidth}px`;
        wrapper.style.width = `${slideWidth}px`;
    });

    return slideWidth;
}

function initHorizontalCards(section, stackScroll, stackPin, viewport, track, wrappers, cards) {
    const count = cards.length;
    if (count < 2 || !viewport || !track) return;

    let ctx;
    let activeIndex = 0;

    const build = () => {
        ctx?.revert();

        ctx = gsap.context(() => {
            const cfg = getScrollConfig();
            const slideWidth = syncSlideLayout(viewport, track, wrappers);
            const slideOffsets = Array.from({ length: count }, (_, i) => -i * slideWidth);

            setActiveCard(cards, 0);
            activeIndex = 0;
            gsap.set(track, { x: 0 });
            resetCardText(cards);

            const tl = gsap.timeline({
                scrollTrigger: {
                    trigger: stackScroll,
                    start: 'top top',
                    end: () => `+=${(count - 1) * cfg.segmentVh}%`,
                    pin: stackPin,
                    scrub: cfg.scrub,
                    anticipatePin: 1,
                    invalidateOnRefresh: true,
                    fastScrollEnd: true,
                    onUpdate(self) {
                        const nextIndex = Math.min(
                            count - 1,
                            Math.round(self.progress * (count - 1))
                        );
                        if (nextIndex !== activeIndex) {
                            activeIndex = nextIndex;
                            setActiveCard(cards, activeIndex);
                        }
                    },
                    onLeaveBack: () => {
                        gsap.set(track, { x: 0 });
                        resetCardText(cards);
                        setActiveCard(cards, 0);
                        activeIndex = 0;
                    },
                },
            });

            animateCardText(tl, cards[0], 0, true);

            for (let i = 1; i < count; i++) {
                const at = i - 1;

                tl.to(
                    track,
                    {
                        x: slideOffsets[i],
                        ease: 'none',
                        duration: 1,
                    },
                    at
                );

                animateCardText(tl, cards[i], at + 0.18);
            }
        }, section);
    };

    build();

    ScrollTrigger.addEventListener('refreshInit', () => {
        syncSlideLayout(viewport, track, wrappers);
    });

    let resizeTimer;
    window.addEventListener('resize', () => {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => {
            build();
            ScrollTrigger.refresh();
        }, 160);
    });
}

function init() {
    const section = document.getElementById('command-center');
    if (!section) return;

    const hero = document.getElementById('hero');
    const intro = section.querySelector('[data-cmd-intro]');
    const titleStack = section.querySelector('[data-cmd-title-stack]');
    const subtitle = section.querySelector('[data-cmd-subtitle]');
    const titleFill = section.querySelector('[data-cmd-title-fill]');
    const stackScroll = section.querySelector('[data-cmd-stack-scroll]');
    const stackPin = section.querySelector('[data-cmd-stack-pin]');
    const viewport = section.querySelector('[data-cmd-cards-viewport]');
    const track = section.querySelector('[data-cmd-cards-track]');
    const wrappers = section.querySelectorAll('[data-cmd-card-wrapper]');
    const stepEls = section.querySelectorAll('[data-cmd-step]');

    section.classList.add('cmd-center--ready');

    if (REDUCED_MOTION) {
        intro?.classList.add('is-animated');
        stackPin?.classList.add('is-static');
        if (titleFill) titleFill.style.clipPath = 'inset(0 0 0 0%)';
        stepEls.forEach((step) => {
            step.classList.add('is-active');
            const fill = step.querySelector('[data-cmd-step-headline-fill]');
            if (fill) fill.style.clipPath = 'inset(0 0 0 0%)';
        });
        return;
    }

    initLandingScroll();

    if (titleStack && titleFill && subtitle && intro) {
        initIntroTextFill(intro, titleStack, titleFill, subtitle);

        ScrollTrigger.refresh();
        if (isInView(intro)) {
            intro.classList.add('is-animated');
        }
    }

    if (hero) {
        ScrollTrigger.create({
            trigger: stackScroll,
            start: 'top bottom',
            end: 'top top',
            scrub: 0.25,
            fastScrollEnd: true,
            onUpdate(self) {
                const p = self.progress;
                gsap.set(hero, {
                    opacity: 1 - p,
                    y: -p * 28,
                    pointerEvents: p >= 0.98 ? 'none' : 'auto',
                });
            },
            onLeave() {
                gsap.set(hero, { opacity: 0, pointerEvents: 'none' });
            },
            onEnterBack() {
                gsap.set(hero, { clearProps: 'opacity,transform,pointerEvents' });
            },
        });
    }

    if (stackScroll && stackPin && viewport && track && stepEls.length) {
        initHorizontalCards(section, stackScroll, stackPin, viewport, track, wrappers, stepEls);
    }

}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
