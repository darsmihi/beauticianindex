/**
 * Beautician Index – carousels.js
 * High-performance carousel engine:
 *  1. Hero Carousel dot synchronization
 *  2. Featured Listings infinite marquee
 *  3. Dynamic Carousels (Ads, Events, Shop) with center focus & swipe
 */

document.addEventListener("DOMContentLoaded", function () {
  'use strict';

  // Global carousel navigation helper (handles onclick="navigateCarousel")
  window.navigateCarousel = function (containerId, dir) {
    if (typeof window["nav_" + containerId] === "function") {
      window["nav_" + containerId](dir);
    }
  };

  /* ═══════════════════════════════════════════════════════════
     HERO AD CAROUSEL (#biCar) — Smooth Dot Sync & Slide Motion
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
     FEATURED LISTINGS — Infinite Auto-Play Marquee (Mobile-Optimized)
     ═══════════════════════════════════════════════════════════ */
  (function () {
    const outer = document.getElementById("featuredMarqueeOuter");
    const track = document.getElementById("featuredMarqueeTrack");
    if (!outer || !track) return;

    const INTERVAL = 3500;  // 3.5s per slide
    const SETS     = 3;
    const EASE_MS  = 550;   // Silky 550ms glide

    let cardW    = 0;
    let oneSetW  = 0;
    let scrollX  = 0;
    let isInteracting = false;
    let animId   = null;
    let timer    = null;
    let resumeTimeout = null;

    function measure () {
      const items = track.querySelectorAll(".bi-marquee-item");
      if (items.length >= 2) {
        cardW = items[1].getBoundingClientRect().left - items[0].getBoundingClientRect().left;
      } else if (items.length === 1) {
        cardW = items[0].getBoundingClientRect().width;
      }
      if (cardW <= 0) return;
      const totalItemsInSet = Math.floor(items.length / SETS);
      oneSetW = totalItemsInSet * cardW;
    }

    function animateTo (target, onComplete) {
      if (animId) cancelAnimationFrame(animId);
      // Temporarily disable scroll-snap during programmatic slide so it does not fight RAF
      outer.style.scrollSnapType = "none";

      const start    = outer.scrollLeft;
      const distance = target - start;
      const t0       = performance.now();

      function step (now) {
        const elapsed  = now - t0;
        const progress = Math.min(elapsed / EASE_MS, 1);
        const ease = 1 - Math.pow(1 - progress, 3);

        outer.scrollLeft = start + distance * ease;

        if (progress < 1) {
          animId = requestAnimationFrame(step);
        } else {
          outer.scrollLeft = target;
          scrollX = target;
          animId  = null;
          // Restore CSS scroll-snap for native touch swiping
          outer.style.scrollSnapType = "";
          if (typeof onComplete === "function") onComplete();
        }
      }

      animId = requestAnimationFrame(step);
    }

    function advance () {
      if (isInteracting || cardW <= 0) return;
      
      // Calculate target from nearest card boundary
      const currentIdx = Math.round(outer.scrollLeft / cardW);
      const target = (currentIdx + 1) * cardW;

      if (target >= oneSetW) {
        animateTo(target, function () {
          scrollX = target - oneSetW;
          outer.scrollLeft = scrollX;
        });
      } else {
        animateTo(target, function () {
          scrollX = target;
        });
      }
    }

    function startTimer () {
      if (timer) return;
      timer = setInterval(advance, INTERVAL);
    }

    function stopTimer () {
      if (timer) clearInterval(timer);
      timer = null;
    }

    // Desktop hover
    outer.addEventListener("mouseenter", function () {
      isInteracting = true;
      stopTimer();
    });

    outer.addEventListener("mouseleave", function () {
      isInteracting = false;
      startTimer();
    });

    // Touch events: gracefully handle mobile finger swipe and inertial momentum
    outer.addEventListener("touchstart", function () {
      isInteracting = true;
      clearTimeout(resumeTimeout);
      stopTimer();
      if (animId) cancelAnimationFrame(animId);
      outer.style.scrollSnapType = ""; // enable native snap for finger gesture
    }, { passive: true });

    outer.addEventListener("touchend", function () {
      isInteracting = false;
      clearTimeout(resumeTimeout);
      // Wait for touch momentum to come to a complete rest before resuming
      resumeTimeout = setTimeout(function () {
        scrollX = outer.scrollLeft;
        startTimer();
      }, 800);
    }, { passive: true });

    outer.addEventListener("touchcancel", function () {
      isInteracting = false;
      clearTimeout(resumeTimeout);
      resumeTimeout = setTimeout(function () {
        scrollX = outer.scrollLeft;
        startTimer();
      }, 800);
    }, { passive: true });

    // Track scroll position seamlessly across swipes and momentum scrolls
    outer.addEventListener("scroll", function () {
      scrollX = outer.scrollLeft;
      if (!isInteracting) {
        clearTimeout(resumeTimeout);
        resumeTimeout = setTimeout(function () {
          scrollX = outer.scrollLeft;
          startTimer();
        }, 800);
      }
    }, { passive: true });

    requestAnimationFrame(function () {
      measure();
      startTimer();
    });

    window.addEventListener("resize", function () {
      measure();
    }, { passive: true });

  })();

  /* ═══════════════════════════════════════════════════════════
     DYNAMIC CAROUSELS — Infinite Auto-Play + Center Focus (Mobile-Optimized)
     ═══════════════════════════════════════════════════════════ */
  function initDynamicCarousel(containerId) {
    const advContainer = document.getElementById(containerId);
    if (!advContainer) return;
    const advTrack = advContainer.querySelector(".bi-adv-track");
    const advItems = advContainer.querySelectorAll(".bi-adv-item");
    if (!advTrack) return;

    const wrapper = advContainer.closest(".bi-adv-carousel-container");
    const advPrev = wrapper ? wrapper.querySelector(".bi-adv-prev") : null;
    const advNext = wrapper ? wrapper.querySelector(".bi-adv-next") : null;

    const INTERVAL = 3800;
    const SETS = 3;
    const EASE_MS = 550;

    let cardW = 0;
    let oneSetW = 0;
    let scrollX = 0;
    let isInteracting = false;
    let animId = null;
    let timer = null;
    let resumeTimeout = null;

    function measure() {
      const items = advTrack.querySelectorAll(".bi-adv-item");
      if (items.length >= 2) {
        cardW = items[1].getBoundingClientRect().left - items[0].getBoundingClientRect().left;
      } else if (items.length === 1) {
        cardW = items[0].getBoundingClientRect().width;
      }
      if (cardW <= 0) return;
      const totalItemsInSet = Math.floor(items.length / SETS);
      oneSetW = totalItemsInSet * cardW;
    }

    function animateTo(target, onComplete) {
      if (animId) cancelAnimationFrame(animId);
      // Temporarily disable scroll-snap during programmatic slide so it does not fight RAF
      advContainer.style.scrollSnapType = "none";

      const start = advContainer.scrollLeft;
      const distance = target - start;
      const t0 = performance.now();

      function step(now) {
        const elapsed = now - t0;
        const progress = Math.min(elapsed / EASE_MS, 1);
        const ease = 1 - Math.pow(1 - progress, 3);

        advContainer.scrollLeft = start + distance * ease;

        if (progress < 1) {
          animId = requestAnimationFrame(step);
        } else {
          advContainer.scrollLeft = target;
          scrollX = target;
          animId = null;
          // Restore CSS scroll-snap
          advContainer.style.scrollSnapType = "";
          if (typeof onComplete === "function") onComplete();
          if (window.innerWidth >= 576) highlightCenter();
        }
      }
      animId = requestAnimationFrame(step);
    }

    function advance(direction = 1) {
      if (isInteracting || cardW <= 0) return;
      
      const currentIdx = Math.round(advContainer.scrollLeft / cardW);
      const target = (currentIdx + direction) * cardW;

      if (target >= oneSetW && direction > 0) {
        animateTo(target, function () {
          scrollX = target - oneSetW;
          advContainer.scrollLeft = scrollX;
        });
      } 
      else if (target < 0 && direction < 0) {
        advContainer.scrollLeft = scrollX + oneSetW; 
        scrollX = scrollX + oneSetW;
        const prevTarget = scrollX - cardW;
        animateTo(prevTarget, function () {
          scrollX = prevTarget;
        });
      } else {
        animateTo(target, function () {
          scrollX = target;
        });
      }
    }

    function startTimer() { if (!timer) timer = setInterval(() => advance(1), INTERVAL); }
    function stopTimer()  { if (timer) clearInterval(timer); timer = null; }

    // Desktop hover
    advContainer.addEventListener("mouseenter", function () {
      isInteracting = true;
      stopTimer();
    });

    advContainer.addEventListener("mouseleave", function () {
      isInteracting = false;
      startTimer();
    });

    // Touch events for mobile
    advContainer.addEventListener("touchstart", function () {
      isInteracting = true;
      clearTimeout(resumeTimeout);
      stopTimer();
      if (animId) cancelAnimationFrame(animId);
      advContainer.style.scrollSnapType = "";
    }, { passive: true });

    advContainer.addEventListener("touchend", function () {
      isInteracting = false;
      clearTimeout(resumeTimeout);
      resumeTimeout = setTimeout(function () {
        scrollX = advContainer.scrollLeft;
        startTimer();
      }, 800);
    }, { passive: true });

    advContainer.addEventListener("touchcancel", function () {
      isInteracting = false;
      clearTimeout(resumeTimeout);
      resumeTimeout = setTimeout(function () {
        scrollX = advContainer.scrollLeft;
        startTimer();
      }, 800);
    }, { passive: true });

    // Continuous scroll synchronization
    advContainer.addEventListener("scroll", () => {
      scrollX = advContainer.scrollLeft;
      // Skip getBoundingClientRect on mobile to eliminate layout thrashing
      if (window.innerWidth >= 576) {
        highlightCenter();
      }
      if (!isInteracting) {
        clearTimeout(resumeTimeout);
        resumeTimeout = setTimeout(function () {
          scrollX = advContainer.scrollLeft;
          startTimer();
        }, 800);
      }
    }, { passive: true });

    window["nav_" + containerId] = function(dir) {
      stopTimer();
      advance(dir);
      startTimer();
    };

    if (advPrev) {
      advPrev.addEventListener("click", () => window["nav_" + containerId](-1));
    }
    if (advNext) {
      advNext.addEventListener("click", () => window["nav_" + containerId](1));
    }

    function highlightCenter() {
      if (window.innerWidth < 576) return; // Desktop/tablet only
      const cx = advContainer.getBoundingClientRect().left + advContainer.clientWidth / 2;
      let best = null, bestDist = Infinity;
      advItems.forEach((item) => {
        const r = item.getBoundingClientRect();
        const dist = Math.abs(cx - (r.left + r.width / 2));
        item.classList.remove("bi-adv-center");
        if (dist < bestDist) { bestDist = dist; best = item; }
      });
      if (best) best.classList.add("bi-adv-center");
    }

    requestAnimationFrame(() => {
      measure();
      if (window.innerWidth >= 576) highlightCenter();
      startTimer();
    });

    window.addEventListener("resize", () => {
      measure();
      if (window.innerWidth >= 576) highlightCenter();
    }, { passive: true });
  }

  // Initialize all three instances
  initDynamicCarousel("advCarousel");
  initDynamicCarousel("eventCarousel");
  initDynamicCarousel("shopCarousel");

});
