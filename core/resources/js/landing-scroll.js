/**
 * Landing — premium smooth scroll (Lenis + GSAP ScrollTrigger)
 * Mobile uses native scroll for better touch performance.
 */
import Lenis from 'lenis';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import 'lenis/dist/lenis.css';

gsap.registerPlugin(ScrollTrigger);

const REDUCED_MOTION = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const MOBILE = window.matchMedia('(max-width: 768px)').matches;

let lenisInstance = null;
let scrollInitialized = false;
let tickerBound = false;

function bindLenisTicker(lenis) {
    if (tickerBound) return;

    gsap.ticker.add((time) => {
        lenis.raf(time * 1000);
    });
    gsap.ticker.lagSmoothing(0);
    tickerBound = true;
}

function createLenis() {
    return new Lenis({
        lerp: 0.075,
        wheelMultiplier: 0.82,
        touchMultiplier: 1,
        smoothWheel: true,
        syncTouch: false,
        anchors: true,
        stopInertiaOnNavigate: true,
        autoResize: true,
    });
}

export function initLandingScroll() {
    if (REDUCED_MOTION || scrollInitialized) {
        return lenisInstance;
    }

    scrollInitialized = true;

    ScrollTrigger.config({
        limitCallbacks: true,
        ignoreMobileResize: true,
    });

    window.addEventListener('load', () => {
        ScrollTrigger.refresh();
    }, { once: true });

    if (MOBILE) {
        return null;
    }

    lenisInstance = createLenis();
    bindLenisTicker(lenisInstance);
    lenisInstance.on('scroll', ScrollTrigger.update);

    ScrollTrigger.addEventListener('refresh', () => {
        lenisInstance?.resize();
    });

    return lenisInstance;
}

export function getLandingScroll() {
    return lenisInstance;
}

export function isLandingMobile() {
    return MOBILE;
}

export { REDUCED_MOTION, MOBILE };
