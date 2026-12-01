/**
 * Landing process merge — pinned bubble convergence.
 */
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { initLandingScroll, MOBILE, REDUCED_MOTION } from './landing-scroll';

gsap.registerPlugin(ScrollTrigger);

const DESKTOP_MERGE_SCROLL_DISTANCE = 2.4;
const MOBILE_MERGE_SCROLL_DISTANCE = 4.8;
const DESKTOP_MERGE_SCRUB = 0.75;
const MOBILE_MERGE_SCRUB = 1.35;
const DESKTOP_RESULT_START_SCALE = 0.48;
const MOBILE_RESULT_START_SCALE = 0.72;

function getBubbleOffset(bubble, stage) {
    const bubbleRect = bubble.getBoundingClientRect();
    const stageRect = stage.getBoundingClientRect();
    const stageCenterX = stageRect.left + stageRect.width / 2;
    const stageCenterY = stageRect.top + stageRect.height / 2;
    const bubbleCenterX = bubbleRect.left + bubbleRect.width / 2;
    const bubbleCenterY = bubbleRect.top + bubbleRect.height / 2;

    return {
        x: stageCenterX - bubbleCenterX,
        y: stageCenterY - bubbleCenterY,
    };
}

function revealStatic(section, bubbles, result) {
    section.classList.add('is-ready', 'is-static');

    gsap.set(bubbles, {
        autoAlpha: 1,
        scale: 1,
        xPercent: -50,
        yPercent: -50,
        x: 0,
        y: 0,
        clearProps: 'willChange',
    });

    gsap.set(result, {
        autoAlpha: 1,
        scale: 1,
        xPercent: -50,
        yPercent: -50,
        clearProps: 'willChange',
    });
}

function initTitleFill(section, titleStack, titleFill) {
    if (!titleFill) return;

    gsap.set(titleFill, { clipPath: 'inset(0 0 0 100%)' });

    gsap.to(titleFill, {
        clipPath: 'inset(0 0 0 0%)',
        ease: 'none',
        scrollTrigger: {
            trigger: section,
            start: 'top 90%',
            end: 'top 48%',
            scrub: true,
        },
    });

    if (titleStack) {
        gsap.fromTo(
            titleStack,
            { y: 16, opacity: 0.76 },
            {
                y: 0,
                opacity: 1,
                ease: 'none',
                scrollTrigger: {
                    trigger: section,
                    start: 'top 90%',
                    end: 'top 62%',
                    scrub: true,
                },
            }
        );
    }
}

function initMergeAnimation(section, pin, stage, bubbles, result) {
    gsap.context(() => {
        section.classList.add('is-ready');
        const scrollDistance = MOBILE ? MOBILE_MERGE_SCROLL_DISTANCE : DESKTOP_MERGE_SCROLL_DISTANCE;
        const scrub = MOBILE ? MOBILE_MERGE_SCRUB : DESKTOP_MERGE_SCRUB;
        const resultStartScale = MOBILE ? MOBILE_RESULT_START_SCALE : DESKTOP_RESULT_START_SCALE;

        gsap.set(bubbles, {
            xPercent: -50,
            yPercent: -50,
            x: 0,
            y: 0,
            scale: 1,
            autoAlpha: 1,
            transformOrigin: '50% 50%',
            force3D: true,
        });

        gsap.set(result, {
            autoAlpha: 0,
            scale: resultStartScale,
            xPercent: -50,
            yPercent: -50,
            x: 0,
            y: 0,
            transformOrigin: '50% 50%',
            force3D: true,
        });

        const tl = gsap.timeline({
            defaults: { ease: 'none' },
            scrollTrigger: {
                trigger: stage,
                start: 'center center',
                end: () => `+=${Math.round(window.innerHeight * scrollDistance)}`,
                pin,
                scrub,
                anticipatePin: 1,
                invalidateOnRefresh: true,
                fastScrollEnd: !MOBILE,
            },
        });

        tl.to(
            bubbles,
            {
                x: (index, bubble) => getBubbleOffset(bubble, stage).x,
                y: (index, bubble) => getBubbleOffset(bubble, stage).y,
                scale: 0.64,
                autoAlpha: 0.58,
                duration: 0.72,
                stagger: {
                    amount: 0.18,
                    from: 'center',
                },
            },
            0
        )
            .to(
                bubbles,
                {
                    scale: 0.18,
                    autoAlpha: 0,
                    duration: 0.28,
                    stagger: {
                        amount: 0.08,
                        from: 'center',
                    },
                },
                0.68
            )
            .to(
                result,
                {
                    autoAlpha: 1,
                    scale: 1,
                    duration: 0.34,
                    ease: 'power3.out',
                },
                0.72
            );

        window.addEventListener('load', () => ScrollTrigger.refresh(), { once: true });
    }, section);
}

function init() {
    const section = document.getElementById('process-merge');
    if (!section) return;

    const pin = section.querySelector('[data-process-merge-pin]');
    const stage = section.querySelector('[data-process-merge-stage]');
    const result = section.querySelector('[data-process-merge-result]');
    const titleStack = section.querySelector('[data-process-merge-title-stack]');
    const titleFill = section.querySelector('[data-process-merge-title-fill]');
    const bubbles = gsap.utils.toArray(section.querySelectorAll('[data-process-merge-bubble]'));

    if (!pin || !stage || !result || !bubbles.length) return;

    if (REDUCED_MOTION) {
        revealStatic(section, bubbles, result);
        if (titleFill) titleFill.style.clipPath = 'inset(0 0 0 0%)';
        return;
    }

    initLandingScroll();
    initTitleFill(section, titleStack, titleFill);
    initMergeAnimation(section, pin, stage, bubbles, result);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
