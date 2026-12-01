import { ref, watch, nextTick, onMounted, onBeforeUnmount } from 'vue';

/**
 * Horizontal scroll affordances: edge fades (hide at ends), optional first-paint nudge,
 * and pointer drag for mouse users. RTL-aware via first/last child geometry.
 */
export function useHorizontalScrollAffordance(trackRef, options = {}) {
  const {
    nudge = true,
    drag = true,
    deps = () => [],
  } = options;

  const fadeStart = ref(false);
  const fadeEnd = ref(false);
  const overflowing = ref(false);
  const nudging = ref(false);

  let dragState = null;
  let nudgeTimer = null;
  let nudgeDone = false;
  let ro = null;

  const measure = () => {
    const track = trackRef.value;
    if (!track) {
      fadeStart.value = false;
      fadeEnd.value = false;
      overflowing.value = false;
      return;
    }

    const kids = Array.from(track.children).filter((el) => el.nodeType === 1);
    const hasOverflow = track.scrollWidth > track.clientWidth + 2;
    overflowing.value = hasOverflow;

    if (!hasOverflow || kids.length === 0) {
      fadeStart.value = false;
      fadeEnd.value = false;
      return;
    }

    const tr = track.getBoundingClientRect();
    const first = kids[0].getBoundingClientRect();
    const last = kids[kids.length - 1].getBoundingClientRect();
    const rtl = getComputedStyle(track).direction === 'rtl';
    const eps = 3;

    let atStart;
    let atEnd;
    if (rtl) {
      // RTL: start = right edge, end = left edge. "At end" means last item
      // has reached the physical left (same idea as LTR last.right <= track.right).
      // Using <= here wrongly treated overflow-past-left as "at end" and hid the left fade.
      atStart = first.right >= tr.right - eps;
      atEnd = last.left >= tr.left - eps;
    } else {
      atStart = first.left >= tr.left - eps;
      atEnd = last.right <= tr.right + eps;
    }

    fadeStart.value = !atStart;
    fadeEnd.value = !atEnd;
  };

  const onScroll = () => measure();

  const maybeNudge = async () => {
    if (!nudge || nudgeDone) return;
    await nextTick();
    measure();
    if (!overflowing.value || !trackRef.value) return;
    nudgeDone = true;
    const track = trackRef.value;
    const rtl = getComputedStyle(track).direction === 'rtl';
    track.style.setProperty('--mm-nudge', rtl ? '14px' : '-14px');
    track.style.setProperty('--mm-nudge-mid', rtl ? '-6px' : '6px');
    nudging.value = true;
    nudgeTimer = window.setTimeout(() => {
      nudging.value = false;
    }, 1200);
  };

  const onPointerDown = (event) => {
    if (!drag || !trackRef.value) return;
    if (event.pointerType === 'touch') return;
    if (event.button != null && event.button !== 0) return;
    const track = trackRef.value;
    dragState = {
      pointerId: event.pointerId,
      startX: event.clientX,
      startScroll: track.scrollLeft,
      moved: false,
    };
    // Pointer capture is taken only once the user actually drags (see onPointerMove);
    // capturing on pointerdown retargets the click to the track and breaks taps on cards.
  };

  const onPointerMove = (event) => {
    if (!dragState || !trackRef.value) return;
    if (event.pointerId !== dragState.pointerId) return;
    const dx = event.clientX - dragState.startX;
    if (!dragState.moved && Math.abs(dx) > 3) {
      dragState.moved = true;
      try {
        trackRef.value.setPointerCapture(event.pointerId);
      } catch (_) {
        /* ignore */
      }
    }
    trackRef.value.scrollLeft = dragState.startScroll - dx;
    if (dragState.moved) {
      event.preventDefault();
    }
  };

  const endDrag = (event) => {
    if (!dragState) return;
    if (event && event.pointerId !== dragState.pointerId) return;
    const track = trackRef.value;
    if (track && dragState.moved) {
      // Prevent the click that follows a drag on buttons inside the track
      const blockClick = (e) => {
        e.preventDefault();
        e.stopPropagation();
        track.removeEventListener('click', blockClick, true);
      };
      track.addEventListener('click', blockClick, true);
      window.setTimeout(() => track.removeEventListener('click', blockClick, true), 0);
    }
    dragState = null;
  };

  const bind = () => {
    const track = trackRef.value;
    if (!track) return;
    track.addEventListener('scroll', onScroll, { passive: true });
    if (drag) {
      track.addEventListener('pointerdown', onPointerDown);
      track.addEventListener('pointermove', onPointerMove);
      track.addEventListener('pointerup', endDrag);
      track.addEventListener('pointercancel', endDrag);
      track.addEventListener('lostpointercapture', endDrag);
    }
    if (typeof ResizeObserver !== 'undefined') {
      ro = new ResizeObserver(() => measure());
      ro.observe(track);
    }
    measure();
    maybeNudge();
  };

  const unbind = () => {
    const track = trackRef.value;
    if (track) {
      track.removeEventListener('scroll', onScroll);
      track.removeEventListener('pointerdown', onPointerDown);
      track.removeEventListener('pointermove', onPointerMove);
      track.removeEventListener('pointerup', endDrag);
      track.removeEventListener('pointercancel', endDrag);
      track.removeEventListener('lostpointercapture', endDrag);
    }
    if (ro) {
      ro.disconnect();
      ro = null;
    }
    if (nudgeTimer) {
      window.clearTimeout(nudgeTimer);
      nudgeTimer = null;
    }
  };

  onMounted(() => {
    nextTick(() => bind());
  });

  onBeforeUnmount(() => unbind());

  watch(
    deps,
    async () => {
      await nextTick();
      measure();
      maybeNudge();
    },
    { flush: 'post' },
  );

  const hscrollClass = () => ({
    'mm-hscroll': true,
    'is-overflowing': overflowing.value,
    'is-fade-start': fadeStart.value,
    'is-fade-end': fadeEnd.value,
  });

  return {
    fadeStart,
    fadeEnd,
    overflowing,
    nudging,
    measure,
    hscrollClass,
  };
}
