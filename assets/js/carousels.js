/**
 * Beautician Index – carousels.js
 * Unified, accessible infinite carousel engine for:
 *  1. Hero Carousel dot synchronization (#biCar)
 *  2. Featured Listings (#featuredMarqueeOuter) — 1 card at a time on mobile, seamless loop
 *  3. Dynamic Carousels (#advCarousel, #eventCarousel, #shopCarousel) — center focus + seamless loop
 *
 * Interaction contract (all carousels):
 *  - Pink circular prev/next arrows work on desktop, tablet, AND mobile (even while hovering).
 *  - Touch/hold/hover/focus/scroll/arrow click immediately pauses auto-loop so users can select.
 *  - After release/inactivity, waits 5 seconds (5000ms) with zero activity before resuming the loop.
 *  - Initializes at the middle set (Set 1 of 3) so users can swipe left OR right with zero wall.
 */

document.addEventListener("DOMContentLoaded", function () {
  'use strict';

  const INACTIVITY_RESUME_MS = 5000;
  const REDUCED_MOTION = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  const CAN_HOVER = window.matchMedia && window.matchMedia("(hover: hover) and (pointer: fine)").matches;

  // Global carousel navigation helper (kept for backwards compatibility)
  window.navigateCarousel = function (containerId, dir) {
    if (typeof window["nav_" + containerId] === "function") {
      window["nav_" + containerId](dir);
    }
  };

  /* ═══════════════════════════════════════════════════════════
     1. HERO AD CAROUSEL (#biCar) — Smooth Dot Sync
     ═══════════════════════════════════════════════════════════ */
  (function () {
    const biCar = document.getElementById("biCar");
    if (!biCar) return;
    const dots = document.querySelectorAll(".bi-car-dot");
    if (!dots.length) return;

    biCar.addEventListener("slide.bs.carousel", function (e) {
      dots.forEach(function (dot, idx) {
        const isActive = idx === e.to;
        dot.classList.toggle("active", isActive);
        if (isActive) {
          dot.setAttribute("aria-current", "true");
        } else {
          dot.removeAttribute("aria-current");
        }
      });
    });
  })();

  /* ═══════════════════════════════════════════════════════════
     2. UNIFIED INFINITE LOOP CAROUSEL FACTORY
     ═══════════════════════════════════════════════════════════ */
  function createLoopCarousel(opts) {
    const scroller = document.getElementById(opts.containerId);
    if (!scroller) return;

    const track = scroller.querySelector(opts.trackSelector);
    if (!track) return;

    const items = track.querySelectorAll(opts.itemSelector);
    if (items.length <= 1) return;

    const wrapper = scroller.closest(".bi-adv-carousel-container") || scroller.parentElement;
    const prevBtn = wrapper ? wrapper.querySelector(opts.prevSelector || ".bi-adv-prev") : null;
    const nextBtn = wrapper ? wrapper.querySelector(opts.nextSelector || ".bi-adv-next") : null;

    const SETS     = opts.sets || 3;
    const INTERVAL = opts.interval || 3600;
    const EASE_MS  = opts.easeMs || 520;
    const useCenter = !!opts.centerFocus;

    const setCount = Math.floor(items.length / SETS);
    const hasLoop = setCount >= 1 && items.length === setCount * SETS;

    let cardW = 0;
    let oneSetW = 0;
    let animId = null;
    let autoTimer = null;
    let resumeTimer = null;
    let settleTimer = null;
    let isPointerDown = false;
    let isHovering = false;
    let isFocusInside = false;
    let isProgrammatic = false;
    let initialized = false;

    function highlightCenter() {
      if (!useCenter || window.innerWidth < 576) {
        items.forEach((it) => it.classList.remove("bi-adv-center"));
        return;
      }
      const rect = scroller.getBoundingClientRect();
      const cx = rect.left + scroller.clientWidth / 2;
      let best = null;
      let bestDist = Infinity;
      items.forEach((item) => {
        const r = item.getBoundingClientRect();
        const dist = Math.abs(cx - (r.left + r.width / 2));
        item.classList.remove("bi-adv-center");
        if (dist < bestDist) {
          bestDist = dist;
          best = item;
        }
      });
      if (best) best.classList.add("bi-adv-center");
    }

    function measure(resetToMiddle) {
      const first = items[0];
      const second = items[1];
      if (!first) return;

      if (second) {
        cardW = Math.round(second.offsetLeft - first.offsetLeft);
      } else {
        cardW = Math.round(first.getBoundingClientRect().width);
      }
      if (cardW <= 0) {
        cardW = Math.round(first.getBoundingClientRect().width);
      }
      if (cardW <= 0) return;

      oneSetW = hasLoop ? setCount * cardW : 0;

      // Start at middle copy (Set 1) so users can swipe left OR right seamlessly
      if (hasLoop && (resetToMiddle || !initialized)) {
        const prevSnap = scroller.style.scrollSnapType;
        scroller.style.scrollSnapType = "none";
        isProgrammatic = true;
        scroller.scrollLeft = oneSetW;
        scroller.style.scrollSnapType = prevSnap;
        requestAnimationFrame(() => { isProgrammatic = false; });
        initialized = true;
      }

      highlightCenter();
    }

    function silentWrapIfNeeded() {
      if (!hasLoop || oneSetW <= 0 || isPointerDown || animId !== null) return;
      const cur = scroller.scrollLeft;
      let next = cur;

      if (cur < oneSetW * 0.45) {
        next = cur + oneSetW;
      } else if (cur >= oneSetW * 2) {
        next = cur - oneSetW;
      }

      if (next !== cur) {
        const prevSnap = scroller.style.scrollSnapType;
        scroller.style.scrollSnapType = "none";
        isProgrammatic = true;
        scroller.scrollLeft = next;
        scroller.style.scrollSnapType = prevSnap;
        requestAnimationFrame(() => { isProgrammatic = false; });
      }
    }

    function cancelAnim() {
      if (animId !== null) {
        cancelAnimationFrame(animId);
        animId = null;
      }
    }

    function stopAuto() {
      if (autoTimer !== null) {
        clearInterval(autoTimer);
        autoTimer = null;
      }
    }

    function clearResume() {
      if (resumeTimer !== null) {
        clearTimeout(resumeTimer);
        resumeTimer = null;
      }
    }

    function isPaused() {
      return isPointerDown || isHovering || isFocusInside || document.hidden || REDUCED_MOTION;
    }

    function startAuto() {
      if (isPaused() || autoTimer !== null || cardW <= 0) return;
      autoTimer = setInterval(function () {
        if (!isPaused()) {
          stepBy(1, true);
        }
      }, INTERVAL);
    }

    function scheduleResume() {
      stopAuto();
      clearResume();
      if (REDUCED_MOTION || document.hidden) return;
      resumeTimer = setTimeout(function () {
        resumeTimer = null;
        if (!isPaused()) {
          silentWrapIfNeeded();
          startAuto();
        }
      }, INACTIVITY_RESUME_MS);
    }

    function animateTo(target, onComplete) {
      cancelAnim();
      isProgrammatic = true;
      scroller.style.scrollSnapType = "none";

      const start = scroller.scrollLeft;
      const distance = target - start;
      const t0 = performance.now();

      function tick(now) {
        const progress = Math.min((now - t0) / EASE_MS, 1);
        const eased = 1 - Math.pow(1 - progress, 3);
        scroller.scrollLeft = start + distance * eased;

        if (useCenter && window.innerWidth >= 576) {
          highlightCenter();
        }

        if (progress < 1) {
          animId = requestAnimationFrame(tick);
        } else {
          scroller.scrollLeft = target;
          animId = null;
          if (typeof onComplete === "function") onComplete();
          scroller.style.scrollSnapType = "";
          highlightCenter();
          requestAnimationFrame(() => { isProgrammatic = false; });
        }
      }

      animId = requestAnimationFrame(tick);
    }

    function stepBy(direction, isAuto) {
      if (cardW <= 0) measure(false);
      if (cardW <= 0) return;
      if (isAuto && isPaused()) return;

      // Wrap before animating backwards out of Set 0
      if (hasLoop && direction < 0 && scroller.scrollLeft < cardW * 0.5) {
        scroller.style.scrollSnapType = "none";
        isProgrammatic = true;
        scroller.scrollLeft += oneSetW;
      }

      const currentIdx = Math.round(scroller.scrollLeft / cardW);
      let target = (currentIdx + direction) * cardW;

      // Clamp gracefully for non-looping carousels
      if (!hasLoop) {
        const maxScroll = Math.max(0, scroller.scrollWidth - scroller.clientWidth);
        target = Math.max(0, Math.min(maxScroll, target));
      }

      animateTo(target, function () {
        if (hasLoop) {
          if (target >= oneSetW * 2) {
            scroller.scrollLeft = target - oneSetW;
          } else if (target < oneSetW * 0.5) {
            scroller.scrollLeft = target + oneSetW;
          }
        }
      });
    }

    function handleUserActivity(keepPausedNow) {
      cancelAnim();
      stopAuto();
      scroller.style.scrollSnapType = "";
      if (keepPausedNow) {
        clearResume();
      } else {
        scheduleResume();
      }
    }

    // ── Manual arrow controls (always responsive, then wait 5s idle) ──
    function handleNavClick(dir) {
      stepBy(dir, false);
      scheduleResume();
    }

    window["nav_" + opts.containerId] = handleNavClick;
    if (prevBtn) prevBtn.addEventListener("click", (e) => { e.preventDefault(); handleNavClick(-1); });
    if (nextBtn) nextBtn.addEventListener("click", (e) => { e.preventDefault(); handleNavClick(1); });

    // ── Desktop hover (fine pointers only — avoids sticky synthetic hover on touch devices) ──
    const hoverTarget = wrapper || scroller;
    if (CAN_HOVER) {
      hoverTarget.addEventListener("mouseenter", function () {
        isHovering = true;
        stopAuto();
        clearResume();
      });
      hoverTarget.addEventListener("mouseleave", function () {
        isHovering = false;
        scheduleResume();
      });
    }

    // ── Touch / hold on mobile: pause immediately, allow user to select, resume 5s after release ──
    scroller.addEventListener("touchstart", function () {
      isPointerDown = true;
      handleUserActivity(true);
    }, { passive: true });

    function onTouchFinish() {
      isPointerDown = false;
      scheduleResume();
    }
    scroller.addEventListener("touchend", onTouchFinish, { passive: true });
    scroller.addEventListener("touchcancel", onTouchFinish, { passive: true });

    // Pointer hold support (mouse drag / stylus / touch)
    scroller.addEventListener("pointerdown", function (e) {
      if (e.pointerType === "touch" || e.pointerType === "pen") {
        isPointerDown = true;
        handleUserActivity(true);
      }
    }, { passive: true });
    scroller.addEventListener("pointerup", function (e) {
      if (e.pointerType === "touch" || e.pointerType === "pen") {
        isPointerDown = false;
        scheduleResume();
      }
    }, { passive: true });

    // Keyboard focus inside carousel pauses auto-advance (ignores sticky click/tap focus on arrows)
    hoverTarget.addEventListener("focusin", function (e) {
      let isKeyboardFocus = false;
      try {
        isKeyboardFocus = !!(e.target && e.target.matches && e.target.matches(":focus-visible"));
      } catch (err) {
        isKeyboardFocus = false;
      }
      if (!isKeyboardFocus) return;
      isFocusInside = true;
      stopAuto();
      clearResume();
    });
    hoverTarget.addEventListener("focusout", function (e) {
      if (!hoverTarget.contains(e.relatedTarget)) {
        isFocusInside = false;
        scheduleResume();
      }
    });

    // Track manual scrolling & silently wrap after momentum stops
    scroller.addEventListener("scroll", function () {
      if (useCenter && window.innerWidth >= 576) {
        highlightCenter();
      }
      if (!isProgrammatic) {
        scheduleResume();
      }
      if (settleTimer) clearTimeout(settleTimer);
      settleTimer = setTimeout(function () {
        if (!isPointerDown && animId === null) {
          silentWrapIfNeeded();
          highlightCenter();
        }
      }, 180);
    }, { passive: true });

    // Pause when browser tab is hidden
    document.addEventListener("visibilitychange", function () {
      if (document.hidden) {
        stopAuto();
        clearResume();
      } else {
        scheduleResume();
      }
    });

    // Initialize measurements & start smooth loop
    requestAnimationFrame(function () {
      measure(true);
      startAuto();
    });

    let resizeTimer = null;
    window.addEventListener("resize", function () {
      if (resizeTimer) clearTimeout(resizeTimer);
      resizeTimer = setTimeout(function () {
        const oldW = cardW;
        measure(false);
        if (oldW !== cardW && hasLoop && cardW > 0) {
          const idx = Math.round(scroller.scrollLeft / Math.max(1, oldW));
          scroller.style.scrollSnapType = "none";
          isProgrammatic = true;
          scroller.scrollLeft = idx * cardW;
          scroller.style.scrollSnapType = "";
          requestAnimationFrame(() => { isProgrammatic = false; });
        }
        highlightCenter();
      }, 120);
    }, { passive: true });
  }

  // Initialize Featured Listings (one card at a time on mobile, 2 tablet, 3 desktop)
  createLoopCarousel({
    containerId: "featuredMarqueeOuter",
    trackSelector: "#featuredMarqueeTrack",
    itemSelector: ".bi-marquee-item",
    prevSelector: "#featuredPrev",
    nextSelector: "#featuredNext",
    sets: 3,
    interval: 3500,
    easeMs: 520,
    centerFocus: false
  });

  // Initialize Brands, Events & Shop Carousels
  createLoopCarousel({
    containerId: "advCarousel",
    trackSelector: ".bi-adv-track",
    itemSelector: ".bi-adv-item",
    sets: 3,
    interval: 3800,
    easeMs: 520,
    centerFocus: true
  });

  createLoopCarousel({
    containerId: "eventCarousel",
    trackSelector: ".bi-adv-track",
    itemSelector: ".bi-adv-item",
    sets: 3,
    interval: 4000,
    easeMs: 520,
    centerFocus: true
  });

  createLoopCarousel({
    containerId: "shopCarousel",
    trackSelector: ".bi-adv-track",
    itemSelector: ".bi-adv-item",
    sets: 3,
    interval: 3800,
    easeMs: 520,
    centerFocus: true
  });
});
