/**
 * Landing fund emptying — staggered people exit animation.
 */
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { initLandingScroll, REDUCED_MOTION } from './landing-scroll';

gsap.registerPlugin(ScrollTrigger);

function showStatic(section, box, people, result) {
    section.classList.add('is-revealed');

    gsap.set([box, result].filter(Boolean), {
        clearProps: 'all',
        autoAlpha: 1,
        xPercent: -50,
        y: 0,
        scale: 1,
    });

    gsap.set(people, {
        clearProps: 'transform',
        autoAlpha: 0,
    });
}

function init() {
    const section = document.getElementById('fund-emptying');
    if (!section) return;

    const stage = section.querySelector('[data-fund-stage]');
    const box = section.querySelector('[data-fund-box]');
    const result = section.querySelector('[data-fund-result]');
    const people = gsap.utils.toArray(section.querySelectorAll('[data-fund-person]'));
    const firstExitPeople = people.filter((person) => person.dataset.fundExit === 'first');
    const middleExitPeople = people.filter((person) => person.dataset.fundExit === 'middle');
    const lastExitPeople = people.filter((person) => person.dataset.fundExit === 'last');

    if (!stage || !box || !result || !people.length) return;

    if (REDUCED_MOTION) {
        showStatic(section, box, people, result);
        return;
    }

    initLandingScroll();

    section.classList.add('is-revealed');
    gsap.set(box, { autoAlpha: 1, y: 0, scale: 1, force3D: true });
    gsap.set(people, {
        autoAlpha: 1,
        y: 0,
        x: 0,
        scale: 1,
        force3D: true,
    });
    gsap.set(result, {
        autoAlpha: 0,
        xPercent: -50,
        y: 18,
        scale: 0.94,
        force3D: true,
    });

    const tl = gsap.timeline({
        scrollTrigger: {
            trigger: section,
            start: 'top top',
            end: '+=165%',
            pin: true,
            scrub: 0.75,
            anticipatePin: 1,
            invalidateOnRefresh: true,
        },
    });

    const exitPeople = (targets, xDirection = 0) => ({
        autoAlpha: 0,
        y: () => gsap.utils.random(118, 164),
        x: xDirection,
        scale: 0.68,
        duration: 0.32,
        ease: 'power2.in',
        stagger: targets.length > 1 ? 0.06 : 0,
    });

    tl.to(box, {
        scale: 1.02,
        '--fund-glow': 1,
        duration: 0.25,
        ease: 'sine.inOut',
    })
        .to(
            firstExitPeople,
            exitPeople(firstExitPeople, -8),
            0.22
        )
        .to(
            middleExitPeople,
            exitPeople(middleExitPeople, 24),
            0.56
        )
        .to(
            lastExitPeople,
            {
                ...exitPeople(lastExitPeople, -22),
                stagger: 0,
            },
            0.9
        )
        .to(
            box,
            {
                scale: 1,
                '--fund-glow': 0.18,
                duration: 0.3,
                ease: 'power2.out',
            },
            1.08
        )
        .to(
            result,
            {
                autoAlpha: 1,
                y: 0,
                scale: 1,
                duration: 0.28,
                ease: 'back.out(1.4)',
            },
            1.23
        );

    window.addEventListener('load', () => ScrollTrigger.refresh(), { once: true });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
