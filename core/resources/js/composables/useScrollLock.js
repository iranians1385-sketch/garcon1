import { watch, onUnmounted } from 'vue';

let lockCount = 0;
let previousHtmlOverflow = '';
let previousBodyOverflow = '';
let previousHtmlOverscroll = '';
let previousBodyOverscroll = '';
let previousBodyPaddingRight = '';
let previousHtmlScrollBehavior = '';

/**
 * Lock page scroll without resetting scroll position.
 * Avoids position:fixed (which jumps to top and re-scrolls on unlock,
 * especially with html { scroll-behavior: smooth }).
 */
function lockBody() {
  lockCount += 1;
  if (lockCount !== 1) return;

  const html = document.documentElement;
  const body = document.body;
  const scrollbarGap = Math.max(0, window.innerWidth - html.clientWidth);

  previousHtmlOverflow = html.style.overflow;
  previousBodyOverflow = body.style.overflow;
  previousHtmlOverscroll = html.style.overscrollBehavior;
  previousBodyOverscroll = body.style.overscrollBehavior;
  previousBodyPaddingRight = body.style.paddingRight;
  previousHtmlScrollBehavior = html.style.scrollBehavior;

  // Prevent smooth scroll side-effects from theme CSS while locked.
  html.style.scrollBehavior = 'auto';
  html.style.overflow = 'hidden';
  html.style.overscrollBehavior = 'none';
  body.style.overflow = 'hidden';
  body.style.overscrollBehavior = 'none';

  if (scrollbarGap > 0) {
    const computedPadding = Number.parseFloat(window.getComputedStyle(body).paddingRight) || 0;
    body.style.paddingRight = `${computedPadding + scrollbarGap}px`;
  }

  html.classList.add('mm-scroll-lock');
  body.classList.add('mm-scroll-lock');
}

function unlockBody() {
  if (lockCount === 0) return;
  lockCount -= 1;
  if (lockCount !== 0) return;

  const html = document.documentElement;
  const body = document.body;

  html.classList.remove('mm-scroll-lock');
  body.classList.remove('mm-scroll-lock');

  html.style.overflow = previousHtmlOverflow;
  body.style.overflow = previousBodyOverflow;
  html.style.overscrollBehavior = previousHtmlOverscroll;
  body.style.overscrollBehavior = previousBodyOverscroll;
  body.style.paddingRight = previousBodyPaddingRight;
  html.style.scrollBehavior = previousHtmlScrollBehavior;

  // No scrollTo() — position never changed, so no jump / smooth re-scroll.
}

/**
 * Lock page scroll while a modal/drawer is open.
 * Only unlocks when this instance previously locked.
 */
export function useScrollLock(isOpenSource) {
  let lockedByThis = false;

  watch(
    isOpenSource,
    (open) => {
      if (open) {
        if (!lockedByThis) {
          lockBody();
          lockedByThis = true;
        }
        return;
      }

      if (lockedByThis) {
        unlockBody();
        lockedByThis = false;
      }
    },
    { immediate: true },
  );

  onUnmounted(() => {
    if (!lockedByThis) return;
    unlockBody();
    lockedByThis = false;
  });
}
