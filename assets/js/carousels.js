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
     1. HERO AD CAROUSEL (#biCar) — Dot Sync & Touch 5s Pause
     ═══════════════════════════════════════════════════════════ */
  (function () {
    const biCar = document.getElementById("biCar");
    if (!biCar) return;
    const dots = document.querySelectorAll(".bi-carousel-wrap .bi-car-dot");

    function syncHeroDots(activeIdx) {
      dots.forEach(function (dot, idx) {
        const isActive = idx === activeIdx;
        dot.classList.toggle("active", isActive);
        if (isActive) dot.setAttribute("aria-current", "true");
        else dot.removeAttribute("aria-current");
      });
    }

    if (dots.length) {
      biCar.addEventListener("slide.bs.carousel", function (e) {
        syncHeroDots(e.to);
      });
    }

    // Match 5s idle resume after touch or manual indicator/arrow interaction
    let heroResumeTimer = null;
    let isHeroVisible = true;
    function clearHeroTimer() {
      if (heroResumeTimer) {
        clearTimeout(heroResumeTimer);
        heroResumeTimer = null;
      }
    }
    function getHeroCarousel() {
      return (typeof bootstrap !== "undefined" && bootstrap.Carousel)
        ? bootstrap.Carousel.getOrCreateInstance(biCar)
        : null;
    }
    function pauseHero() {
      clearHeroTimer();
      const inst = getHeroCarousel();
      if (inst) inst.pause();
    }
    function pauseHeroThenResume() {
      if (REDUCED_MOTION) return;
      const inst = getHeroCarousel();
      if (!inst) return;
      inst.pause();
      clearHeroTimer();
      if (document.hidden || !isHeroVisible) return;
      heroResumeTimer = setTimeout(function () {
        heroResumeTimer = null;
        if (!document.hidden && isHeroVisible) inst.cycle();
      }, INACTIVITY_RESUME_MS);
    }

    biCar.addEventListener("touchstart", function () {
      const inst = getHeroCarousel();
      if (inst) inst.pause();
      clearHeroTimer();
    }, { passive: true });
    biCar.addEventListener("touchend", pauseHeroThenResume, { passive: true });
    biCar.addEventListener("touchcancel", pauseHeroThenResume, { passive: true });
    biCar.querySelectorAll(".bi-car-arrow").forEach(function (btn) {
      btn.addEventListener("click", pauseHeroThenResume);
      btn.addEventListener("pointerup", function (e) {
        if (e.pointerType === "touch") btn.blur();
      });
    });
    dots.forEach(function (dot) {
      dot.addEventListener("click", pauseHeroThenResume);
    });

    if ("IntersectionObserver" in window) {
      const heroObs = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.target !== biCar) return;
          isHeroVisible = entry.isIntersecting;
          if (!isHeroVisible) pauseHero();
          else pauseHeroThenResume();
        });
      }, { threshold: 0.05 });
      heroObs.observe(biCar);
    }

    document.addEventListener("visibilitychange", function () {
      if (document.hidden) {
        pauseHero();
      } else {
        const r = biCar.getBoundingClientRect();
        isHeroVisible = r.bottom > 0 && r.top < (window.innerHeight || 800);
        if (isHeroVisible) pauseHeroThenResume();
      }
    });
    window.addEventListener("pagehide", pauseHero);
    window.addEventListener("pageshow", function () {
      const r = biCar.getBoundingClientRect();
      isHeroVisible = r.bottom > 0 && r.top < (window.innerHeight || 800);
      if (isHeroVisible && !document.hidden) pauseHeroThenResume();
      else pauseHero();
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
    const dotsWrap = (wrapper && wrapper.parentElement
      ? wrapper.parentElement.querySelector('.bi-car-dots[data-dots-for="' + opts.containerId + '"]')
      : null) || document.querySelector('.bi-car-dots[data-dots-for="' + opts.containerId + '"]');
    const dots = dotsWrap ? Array.from(dotsWrap.querySelectorAll(".bi-car-dot")) : [];

    const SETS     = opts.sets || 3;
    const INTERVAL = opts.interval || 3600;
    const EASE_MS  = opts.easeMs || 560;
    const useCenter = !!opts.centerFocus;

    const setCount = Math.floor(items.length / SETS);
    const hasLoop = setCount >= 1 && items.length === setCount * SETS;

    let cardW = 0;
    let oneSetW = 0;
    let firstItemLeft = 0;
    let cachedCenterPad = 0;
    let currentCenterItem = null;
    let isInViewport = false;
    let animId = null;
    let autoTimer = null;
    let resumeTimer = null;
    let settleTimer = null;
    let scrollRaf = null;
    let isPointerDown = false;
    let isHovering = false;
    let isFocusInside = false;
    let isProgrammatic = false;
    let isSeekingDots = false;
    let initialized = false;
    let lastActiveDot = -1;

    function isCenterMode() {
      return useCenter && window.innerWidth >= 992;
    }

    function getCenterPad() {
      return isCenterMode() ? cachedCenterPad : 0;
    }

    function getItemLeft(idx) {
      if (!items.length) return 0;
      const clamped = Math.max(0, Math.min(items.length - 1, idx));
      return Math.max(0, Math.round(items[clamped].offsetLeft - getCenterPad()));
    }

    function syncDots(activeIdx) {
      if (!dots.length || setCount <= 0) return;
      const normalized = ((activeIdx % setCount) + setCount) % setCount;
      if (normalized === lastActiveDot && dots[normalized] && dots[normalized].classList.contains("active")) {
        return;
      }
      lastActiveDot = normalized;
      dots.forEach(function (dot, i) {
        const isActive = i === normalized;
        dot.classList.toggle("active", isActive);
        if (isActive) dot.setAttribute("aria-current", "true");
        else dot.removeAttribute("aria-current");
      });
    }

    function syncDotsFromScroll() {
      if (!dots.length || cardW <= 0 || setCount <= 0) return;
      const rawIdx = Math.round((scroller.scrollLeft + getCenterPad() - firstItemLeft) / cardW);
      syncDots(rawIdx);
    }

    function highlightCenter(skipDotSync) {
      if (!isCenterMode()) {
        if (currentCenterItem) {
          currentCenterItem.classList.remove("bi-adv-center");
          currentCenterItem = null;
        }
        items.forEach(function (it) { it.classList.remove("bi-adv-center"); });
        if (!skipDotSync) syncDotsFromScroll();
        return;
      }
      if (cardW <= 0) {
        if (!skipDotSync) syncDotsFromScroll();
        return;
      }
      const rawIdx = Math.round((scroller.scrollLeft + getCenterPad() - firstItemLeft) / cardW);
      const bestIdx = Math.max(0, Math.min(items.length - 1, rawIdx));
      const best = items[bestIdx] || null;
      if (best !== currentCenterItem) {
        if (currentCenterItem) currentCenterItem.classList.remove("bi-adv-center");
        items.forEach(function (it) {
          if (it !== best && it.classList.contains("bi-adv-center")) {
            it.classList.remove("bi-adv-center");
          }
        });
        if (best) best.classList.add("bi-adv-center");
        currentCenterItem = best;
      }
      if (!skipDotSync) {
        syncDots(setCount > 0 ? bestIdx : 0);
      }
    }

    function measure(resetToMiddle) {
      const first = items[0];
      const second = items[1];
      if (!first) return;

      cachedCenterPad = (isCenterMode() && first)
        ? Math.max(0, Math.round((scroller.clientWidth - first.offsetWidth) / 2))
        : 0;
      firstItemLeft = first.offsetLeft;
      if (second) {
        cardW = Math.round(second.offsetLeft - firstItemLeft);
      } else {
        cardW = Math.round(first.getBoundingClientRect().width);
      }
      if (cardW <= 0) {
        cardW = Math.round(first.getBoundingClientRect().width);
      }
      if (cardW <= 0) return;

      oneSetW = (hasLoop && items[setCount])
        ? Math.max(1, Math.round(items[setCount].offsetLeft - firstItemLeft))
        : (hasLoop ? setCount * cardW : 0);

      // Start at middle copy (Set 1) so users can swipe left OR right seamlessly.
      // When centerFocus is enabled on desktop (>= 992px), center Set 1's first card (Dot 0).
      if (hasLoop && (resetToMiddle || !initialized)) {
        const initialLeft = items[setCount] ? getItemLeft(setCount) : oneSetW;
        const prevSnap = scroller.style.scrollSnapType;
        scroller.style.scrollSnapType = "none";
        isProgrammatic = true;
        scroller.scrollLeft = initialLeft;
        scroller.style.scrollSnapType = prevSnap;
        requestAnimationFrame(() => { isProgrammatic = false; });
        initialized = true;
      }

      // Vertically center prev/next arrows cleanly on the card media area across all breakpoints
      if (wrapper && wrapper.classList.contains("bi-adv-carousel-container--cards")) {
        const mediaEl = first.querySelector(".bi-card-img-wrap, .bi-event-img-wrap, .ratio, picture");
        if (mediaEl) {
          const wRect = wrapper.getBoundingClientRect();
          const mRect = mediaEl.getBoundingClientRect();
          if (mRect.height > 40) {
            const centerY = Math.round((mRect.top - wRect.top) + (mRect.height / 2));
            if (prevBtn) prevBtn.style.top = centerY + "px";
            if (nextBtn) nextBtn.style.top = centerY + "px";
          }
        }
      }

      highlightCenter(false);
    }

    function wrapScrollValue(val) {
      if (!hasLoop || oneSetW <= 0) return val;
      const setStart = items[setCount] ? getItemLeft(setCount) : Math.max(0, oneSetW - getCenterPad());
      const setEnd   = items[setCount * 2] ? getItemLeft(setCount * 2) : Math.max(0, oneSetW * 2 - getCenterPad());
      const minBound = setStart - cardW * 0.55;
      const maxBound = setEnd - 2;
      if (val < minBound) return Math.round(val + oneSetW);
      if (val >= maxBound) return Math.round(val - oneSetW);
      return val;
    }

    function silentWrapIfNeeded() {
      if (!hasLoop || oneSetW <= 0 || isPointerDown || animId !== null) return;
      const cur = scroller.scrollLeft;
      const next = wrapScrollValue(cur);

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
      isSeekingDots = false;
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
      return isPointerDown || isHovering || isFocusInside || !isInViewport || document.hidden || REDUCED_MOTION;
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

    function animateTo(target, onComplete, lockDotSync) {
      cancelAnim();
      isProgrammatic = true;
      isSeekingDots = !!lockDotSync;
      scroller.style.scrollSnapType = "none";

      const start = scroller.scrollLeft;
      const distance = target - start;
      let t0 = null;

      function tick(now) {
        if (t0 === null) t0 = now;
        const progress = Math.max(0, Math.min((now - t0) / EASE_MS, 1));
        const eased = 1 - Math.pow(1 - progress, 4);
        scroller.scrollLeft = start + distance * eased;

        if (isCenterMode()) {
          highlightCenter(isSeekingDots);
        } else if (!isSeekingDots) {
          syncDotsFromScroll();
        }

        if (progress < 1) {
          animId = requestAnimationFrame(tick);
        } else {
          scroller.scrollLeft = target;
          animId = null;
          if (typeof onComplete === "function") onComplete();
          isSeekingDots = false;
          scroller.style.scrollSnapType = "";
          highlightCenter(false);
          requestAnimationFrame(() => { isProgrammatic = false; });
        }
      }

      animId = requestAnimationFrame(tick);
    }

    function stepBy(direction, isAuto) {
      if (cardW <= 0) measure(false);
      if (cardW <= 0) return;
      if (isAuto && isPaused()) return;

      const centerPad = getCenterPad();

      // Wrap before animating backwards out of Set 0
      if (hasLoop && direction < 0 && scroller.scrollLeft < cardW * 0.5) {
        scroller.style.scrollSnapType = "none";
        isProgrammatic = true;
        scroller.scrollLeft += oneSetW;
      }

      const currentIdx = Math.round((scroller.scrollLeft + centerPad) / cardW);
      const nextIdx = Math.max(0, Math.min(items.length - 1, currentIdx + direction));
      let target = getItemLeft(nextIdx);

      // Clamp gracefully for non-looping carousels
      if (!hasLoop) {
        const maxScroll = Math.max(0, scroller.scrollWidth - scroller.clientWidth);
        target = Math.max(0, Math.min(maxScroll, target));
      }

      if (setCount > 0) syncDots(nextIdx);
      animateTo(target, function () {
        if (hasLoop) {
          const wrapped = wrapScrollValue(target);
          if (wrapped !== target) scroller.scrollLeft = wrapped;
        }
      }, true);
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

    function goToSlide(targetIdx) {
      if (cardW <= 0) measure(false);
      if (cardW <= 0 || setCount <= 0) return;

      const idx = ((targetIdx % setCount) + setCount) % setCount;
      let target;
      if (hasLoop) {
        target = items[setCount + idx] ? getItemLeft(setCount + idx) : (oneSetW + idx * cardW);
      } else {
        target = Math.max(0, Math.min(scroller.scrollWidth - scroller.clientWidth, getItemLeft(idx)));
      }

      syncDots(idx);
      animateTo(target, function () {
        if (hasLoop) {
          const wrapped = wrapScrollValue(target);
          if (wrapped !== target) scroller.scrollLeft = wrapped;
        }
      }, true);
      scheduleResume();
    }

    window["nav_" + opts.containerId] = handleNavClick;
    if (prevBtn) {
      prevBtn.addEventListener("click", (e) => { e.preventDefault(); handleNavClick(-1); });
      prevBtn.addEventListener("pointerup", (e) => { if (e.pointerType === "touch") prevBtn.blur(); });
    }
    if (nextBtn) {
      nextBtn.addEventListener("click", (e) => { e.preventDefault(); handleNavClick(1); });
      nextBtn.addEventListener("pointerup", (e) => { if (e.pointerType === "touch") nextBtn.blur(); });
    }
    if (dots.length) {
      dots.forEach(function (dot) {
        dot.addEventListener("click", function (e) {
          e.preventDefault();
          const idx = parseInt(dot.getAttribute("data-slide-to") || "0", 10);
          goToSlide(isNaN(idx) ? 0 : idx);
        });
      });
    }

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

    // Pointer hold support for non-touch stylus (touch already handled above without double timers)
    scroller.addEventListener("pointerdown", function (e) {
      if (e.pointerType === "pen") {
        isPointerDown = true;
        handleUserActivity(true);
      }
    }, { passive: true });
    scroller.addEventListener("pointerup", function (e) {
      if (e.pointerType === "pen") {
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

    // Track manual scrolling & silently wrap after momentum stops (UI updates rAF-throttled)
    scroller.addEventListener("scroll", function () {
      if (!scrollRaf) {
        scrollRaf = requestAnimationFrame(function () {
          scrollRaf = null;
          if (isCenterMode()) {
            highlightCenter(isSeekingDots);
          } else if (!isSeekingDots) {
            syncDotsFromScroll();
          }
        });
      }
      if (!isProgrammatic) {
        scheduleResume();
      }
      if (settleTimer) clearTimeout(settleTimer);
      settleTimer = setTimeout(function () {
        settleTimer = null;
        if (!isPointerDown && animId === null) {
          silentWrapIfNeeded();
          highlightCenter(false);
        }
      }, 180);
    }, { passive: true });

    function checkViewportNow() {
      const r = scroller.getBoundingClientRect();
      return r.width > 0 && r.height > 0 && r.bottom > 0 && r.top < (window.innerHeight || 800);
    }

    function pauseAllOnHide() {
      cancelAnim();
      stopAuto();
      clearResume();
      if (scrollRaf !== null) {
        cancelAnimationFrame(scrollRaf);
        scrollRaf = null;
      }
      if (settleTimer) {
        clearTimeout(settleTimer);
        settleTimer = null;
      }
      isPointerDown = false;
      isHovering = false;
      isProgrammatic = false;
      scroller.style.scrollSnapType = "";
    }

    function restoreIfVisible() {
      isInViewport = checkViewportNow();
      if (!isInViewport || document.hidden) {
        pauseAllOnHide();
        return;
      }
      if (cardW <= 0) measure(false);
      else silentWrapIfNeeded();
      scheduleResume();
    }

    // Pause cleanly when tab/app goes to background or closes into bfcache; restore without timer spikes
    document.addEventListener("visibilitychange", function () {
      if (document.hidden) {
        pauseAllOnHide();
      } else {
        restoreIfVisible();
      }
    });
    window.addEventListener("pagehide", pauseAllOnHide);
    window.addEventListener("pageshow", restoreIfVisible);

    // Pause off-screen carousels so they never burn CPU/battery while unread
    if ("IntersectionObserver" in window) {
      const visObserver = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.target !== scroller) return;
          isInViewport = entry.isIntersecting;
          if (!isInViewport) {
            stopAuto();
            clearResume();
          } else {
            if (cardW <= 0) measure(false);
            scheduleResume();
          }
        });
      }, { threshold: 0.05 });
      visObserver.observe(scroller);
    }

    // Initialize measurements & start smooth loop only if currently in viewport
    requestAnimationFrame(function () {
      measure(true);
      isInViewport = checkViewportNow();
      if (isInViewport && !document.hidden) {
        startAuto();
      }
    });

    let resizeTimer = null;
    window.addEventListener("resize", function () {
      if (resizeTimer) clearTimeout(resizeTimer);
      resizeTimer = setTimeout(function () {
        const oldW = cardW;
        measure(false);
        if (oldW !== cardW && hasLoop && cardW > 0) {
          scroller.style.scrollSnapType = "none";
          isProgrammatic = true;
          scroller.scrollLeft = getItemLeft(setCount + Math.max(0, lastActiveDot));
          scroller.style.scrollSnapType = "";
          requestAnimationFrame(() => { isProgrammatic = false; });
        }
        highlightCenter(false);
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
    easeMs: 560,
    centerFocus: false
  });

  // Initialize Brands, Events & Shop Carousels
  createLoopCarousel({
    containerId: "advCarousel",
    trackSelector: ".bi-adv-track",
    itemSelector: ".bi-adv-item",
    sets: 3,
    interval: 3800,
    easeMs: 560,
    centerFocus: true
  });

  createLoopCarousel({
    containerId: "eventCarousel",
    trackSelector: ".bi-adv-track",
    itemSelector: ".bi-adv-item",
    sets: 3,
    interval: 4000,
    easeMs: 560,
    centerFocus: true
  });

  createLoopCarousel({
    containerId: "shopCarousel",
    trackSelector: ".bi-adv-track",
    itemSelector: ".bi-adv-item",
    sets: 3,
    interval: 3800,
    easeMs: 560,
    centerFocus: true
  });
});
