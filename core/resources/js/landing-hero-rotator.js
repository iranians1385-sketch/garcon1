"use strict";

const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");

document.querySelectorAll("[data-hero-rotator]").forEach((rotator) => {
    const words = Array.from(rotator.querySelectorAll(".word"));

    if (words.length === 0) {
        return;
    }

    words.forEach((word, wordIndex) => {
        word.classList.toggle("in", wordIndex === 0);
        word.classList.toggle("behind", wordIndex !== 0);
    });
    rotator.classList.add("is-ready");

    if (reducedMotion.matches || words.length === 1) {
        return;
    }

    let currentWordIndex = 0;
    const maxWordIndex = words.length - 1;

    const rotateText = () => {
        const currentWord = words[currentWordIndex];
        const nextWord = currentWordIndex === maxWordIndex ? words[0] : words[currentWordIndex + 1];

        currentWord.classList.remove("in", "behind");
        currentWord.classList.add("out");

        nextWord.classList.remove("in", "out");
        nextWord.classList.add("behind");

        window.setTimeout(() => {
            nextWord.classList.remove("behind");
            nextWord.classList.add("in");
        }, 120);

        window.setTimeout(() => {
            currentWord.classList.remove("out");
            currentWord.classList.add("behind");
        }, 420);

        currentWordIndex = currentWordIndex === maxWordIndex ? 0 : currentWordIndex + 1;
    };

    window.setTimeout(() => {
        rotateText();
        window.setInterval(rotateText, 1800);
    }, 800);
});
