/**
 * Beautician Index – main.js
 * Global site interactivity:
 *  1. Auto-detect district via Geolocation + OpenStreetMap Nominatim
 *  2. Password visibility toggle
 *  3. Flash message auto-dismiss
 */

(function () {
    'use strict';

    /* ── 1. Geolocation: Auto-fill city fields ───────────────────
     *  Uses navigator.geolocation (modern Web API), then calls our
     *  PHP proxy (?page=geocode) which reverse-geocodes via
     *  OpenStreetMap Nominatim server-side (no CORS issues, correct UA).
     *  Extracts the district field and fills every [name="city"] input.
     * ─────────────────────────────────────────────────────────── */
    function fillCityFields(districtName) {
        document.querySelectorAll('input[name="city"]').forEach(function (el) {
            // Only auto-fill if the user hasn't typed anything yet
            if (!el.value || el.dataset.autoFilled === 'true') {
                el.value = districtName;
                el.dataset.autoFilled = 'true';
                // Subtle highlight to show it was auto-filled
                el.style.transition = 'background .4s';
                el.style.background = 'rgba(219,108,124,.10)';
                setTimeout(function () { el.style.background = ''; }, 1400);
            }
        });
    }

    function setDetectIcon(cls) {
        var icon = document.getElementById('homeDetectCityIcon');
        if (icon) icon.className = cls;
    }

    function reverseGeocode(lat, lon, onDone) {
        // Call our own PHP proxy — avoids CORS & Nominatim UA restrictions
        var proxyUrl = (window.APP_URL || '/') + 'index.php?page=geocode'
            + '&lat=' + encodeURIComponent(lat)
            + '&lon=' + encodeURIComponent(lon);

        fetch(proxyUrl, { cache: 'no-store' })
            .then(function (res) {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(function (data) {
                if (data.district) {
                    fillCityFields(data.district);
                    try { sessionStorage.setItem('bi_detected_city', data.district); } catch (e) { }
                } else if (data.error) {
                    console.warn('Geocode proxy:', data.error);
                }
            })
            .catch(function (err) {
                console.warn('Geolocation reverse-geocode failed:', err);
            })
            .finally(function () {
                setDetectIcon('bi bi-crosshair');
                if (typeof onDone === 'function') onDone();
            });
    }

    function doGeolocate(onDone) {
        if (!navigator.geolocation) {
            alert('Geolocation is not supported by your browser.');
            if (typeof onDone === 'function') onDone();
            return;
        }
        navigator.geolocation.getCurrentPosition(
            function (pos) {
                reverseGeocode(pos.coords.latitude, pos.coords.longitude, onDone);
            },
            function (err) {
                setDetectIcon('bi bi-crosshair');
                var msg = 'Location access denied or unavailable.';
                if (err.code === err.PERMISSION_DENIED) msg = 'Location permission denied. Please allow access and try again.';
                if (err.code === err.POSITION_UNAVAILABLE) msg = 'Location information is unavailable.';
                if (err.code === err.TIMEOUT) msg = 'Location request timed out.';
                alert(msg);
                if (typeof onDone === 'function') onDone();
            },
            { timeout: 10000, maximumAge: 300000, enableHighAccuracy: false }
        );
    }

    function initGeolocation() {
        // Restore previously detected city from sessionStorage without prompting visitors on load
        try {
            var cached = sessionStorage.getItem('bi_detected_city');
            if (cached) { fillCityFields(cached); }
        } catch (e) { }
    }

    // Run after DOM is ready
    function onDomReady() {
        initGeolocation();
        initScrollFeatures();

        var homeDetectBtn = document.getElementById('homeDetectCityBtn');
        if (homeDetectBtn) {
            homeDetectBtn.addEventListener('click', function () {
                setDetectIcon('bi bi-arrow-repeat spin-anim');
                // Clear cache so we force a fresh lookup
                try { sessionStorage.removeItem('bi_detected_city'); } catch (e) { }
                doGeolocate();
            });
        }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', onDomReady);
    } else {
        onDomReady();
    }

    /* ── 2. Password visibility toggle ──────────────────────────── */
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-toggle-password]');
        if (!btn) return;
        var targetId = btn.getAttribute('data-toggle-password');
        var input = document.getElementById(targetId);
        if (!input) return;
        var isText = input.type === 'text';
        input.type = isText ? 'password' : 'text';
        var icon = btn.querySelector('i');
        if (icon) {
            icon.classList.toggle('bi-eye', isText);
            icon.classList.toggle('bi-eye-slash', !isText);
        }
    });

    /* ── 3. Flash message auto-dismiss (5 seconds) ──────────────── */
    document.querySelectorAll('.alert.alert-dismissible').forEach(function (el) {
        setTimeout(function () {
            var bsAlert = bootstrap && bootstrap.Alert ? bootstrap.Alert.getOrCreateInstance(el) : null;
            if (bsAlert) { bsAlert.close(); }
            else { el.style.opacity = '0'; setTimeout(function () { el.remove(); }, 400); }
        }, 5000);
    });

    /* ── 4. Smooth Scroll-to-Top & Navbar Elevation ─────────────── */
    function initScrollFeatures() {
        var backToTopBtn = document.getElementById('biBackToTop');
        var navbar = document.querySelector('.bi-navbar');
        var ticking = false;

        function updateOnScroll() {
            var scrollY = window.pageYOffset || document.documentElement.scrollTop || 0;

            // Back to top visibility (threshold 250px)
            if (backToTopBtn) {
                if (scrollY > 250) {
                    backToTopBtn.classList.add('visible');
                } else {
                    backToTopBtn.classList.remove('visible');
                }
            }

            // Navbar elevation on scroll
            if (navbar) {
                if (scrollY > 24) {
                    navbar.classList.add('scrolled');
                } else {
                    navbar.classList.remove('scrolled');
                }
            }

            ticking = false;
        }

        window.addEventListener('scroll', function () {
            if (!ticking) {
                window.requestAnimationFrame(updateOnScroll);
                ticking = true;
            }
        }, { passive: true });

        // Initial check
        updateOnScroll();

        // Smooth Scroll to Top Click Handler
        if (backToTopBtn) {
            backToTopBtn.addEventListener('click', function (e) {
                e.preventDefault();
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            });
        }

        /* ── 4b. Floating Bottom-Center Dock – Subtle First-Visit Spotlight ── */
        var fabListing = document.getElementById('biFloatingListing');
        if (fabListing && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            var fabKey = 'bi_dock_intro_v2';
            var alreadySeen = false;
            try {
                alreadySeen = (localStorage.getItem(fabKey) === '1');
            } catch (e) {
                try { alreadySeen = (sessionStorage.getItem(fabKey) === '1'); } catch (e2) { }
            }
            if (!alreadySeen) {
                setTimeout(function () {
                    fabListing.classList.add('is-spotlight');
                    try { localStorage.setItem(fabKey, '1'); } catch (e) {
                        try { sessionStorage.setItem(fabKey, '1'); } catch (e2) { }
                    }
                    setTimeout(function () {
                        fabListing.classList.remove('is-spotlight');
                    }, 1600);
                }, 550);
            }
        }

        /* ── 5. Subtle Viewport Entry Animation (Safe for Tall & Above-the-Fold Pages) ── */
        if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            var allSections = Array.prototype.slice.call(document.querySelectorAll('.bi-section, .bi-adv-section'));
            var vpH = window.innerHeight || document.documentElement.clientHeight || 800;

            // Only animate lower, compact sections on multi-section pages (never primary page wrappers or tall content)
            var revealElements = allSections.filter(function (el) {
                if (allSections.length <= 1) return false;
                if (el.hasAttribute('data-no-reveal')) return false;
                var rect = el.getBoundingClientRect();
                if (rect.top < vpH * 0.92) return false;
                if (el.offsetHeight > vpH * 1.35) return false;
                return true;
            });

            if (revealElements.length > 0) {
                var revealNow = function (target) {
                    target.classList.add('bi-revealed');
                    setTimeout(function () {
                        target.style.willChange = 'auto';
                    }, 360);
                };

                var observer = new IntersectionObserver(function (entries, obs) {
                    entries.forEach(function (entry) {
                        if (entry.isIntersecting) {
                            revealNow(entry.target);
                            obs.unobserve(entry.target);
                        }
                    });
                }, {
                    rootMargin: '80px 0px 80px 0px',
                    threshold: 0
                });

                revealElements.forEach(function (el) {
                    el.classList.add('bi-reveal-init');
                    observer.observe(el);
                });

                // Safety fallback: ensure no section can ever stay hidden if observer skips a frame/resize
                setTimeout(function () {
                    revealElements.forEach(function (el) {
                        if (!el.classList.contains('bi-revealed')) {
                            var r = el.getBoundingClientRect();
                            if (r.top < (window.innerHeight || 800) + 120) {
                                revealNow(el);
                                observer.unobserve(el);
                            }
                        }
                    });
                }, 900);
            }
        }
    }

    /* ── 6. Form Submission Loading States (Double-Submit Prevention) ── */
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('.is-loading').forEach(function (btn) {
            btn.classList.remove('is-loading');
            btn.removeAttribute('aria-busy');
            if (btn.getAttribute('data-bi-loader-disabled') === '1') {
                btn.disabled = false;
                btn.removeAttribute('data-bi-loader-disabled');
            }
        });
    });

    document.addEventListener('submit', function (e) {
        if (e.defaultPrevented) return;
        var form = e.target;
        if (!form || form.tagName !== 'FORM') return;

        // Skip forms that manage their own submit UI
        if (form.hasAttribute('data-no-global-loader')) return;

        // Skip search filter forms or GET forms where instant response is expected
        if (form.method && form.method.toUpperCase() === 'GET') return;

        // Check if form is valid (HTML5 validation)
        if (form.checkValidity && !form.checkValidity()) {
            return;
        }

        // Use the actually clicked button (e.submitter) when available
        var btn = (e.submitter && form.contains(e.submitter))
            ? e.submitter
            : form.querySelector('button[type="submit"], input[type="submit"]');
        if (!btn || btn.classList.contains('is-loading')) return;

        // Wrap button contents in .btn-text-content if not already wrapped
        if (!btn.querySelector('.btn-text-content')) {
            var span = document.createElement('span');
            span.className = 'btn-text-content';
            while (btn.firstChild) {
                span.appendChild(btn.firstChild);
            }
            btn.appendChild(span);
        }

        btn.classList.add('is-loading');
        btn.setAttribute('aria-busy', 'true');

        // Disable on next tick to allow native submit event to complete
        setTimeout(function () {
            if (!btn.disabled) {
                btn.disabled = true;
                btn.setAttribute('data-bi-loader-disabled', '1');
            }
        }, 0);

        // Safety fallback: re-enable after 12s if user didn't navigate away
        setTimeout(function () {
            btn.classList.remove('is-loading');
            btn.removeAttribute('aria-busy');
            if (btn.getAttribute('data-bi-loader-disabled') === '1') {
                btn.disabled = false;
                btn.removeAttribute('data-bi-loader-disabled');
            }
        }, 12000);
    });

    /* ── 7. Privacy-Safe Lead Click Beacon (Call / WhatsApp / Map / Website) ── */
    document.addEventListener('click', function (e) {
        var el = e.target.closest('[data-lead-id][data-lead-type]');
        if (!el) return;
        var lid = el.getAttribute('data-lead-id');
        var type = el.getAttribute('data-lead-type');
        if (!lid || !type) return;
        var url = (window.APP_URL || '/') + 'index.php?page=track_lead';
        var body = 'listing_id=' + encodeURIComponent(lid) + '&channel=' + encodeURIComponent(type);
        try {
            if (navigator.sendBeacon) {
                var blob = new Blob([body], { type: 'application/x-www-form-urlencoded;charset=UTF-8' });
                navigator.sendBeacon(url, blob);
            } else if (window.fetch) {
                fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: body,
                    keepalive: true
                }).catch(function () { });
            }
        } catch (err) {
            // Never block customer Call/WhatsApp/Map clicks
        }
    });

    /* ── 8. Mobile Hamburger Drawer & Search Trigger Controller ── */
    document.addEventListener('DOMContentLoaded', function () {
        var mainNav = document.getElementById('mainNav');
        var toggler = document.querySelector('.bi-mobile-toggler');
        var searchTrigger = document.getElementById('biMobileSearchBtn');
        var navbar = document.querySelector('.bi-navbar');
        if (!mainNav) return;

        // Scrim backdrop behind full-width mobile drawer
        var scrim = document.getElementById('biNavScrim');
        if (!scrim) {
            scrim = document.createElement('div');
            scrim.id = 'biNavScrim';
            scrim.className = 'bi-nav-scrim';
            scrim.setAttribute('aria-hidden', 'true');
            document.body.appendChild(scrim);
        }

        function setOpenUi(open) {
            if (open && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                var openPromo = document.getElementById('globalPromoPopup');
                if (openPromo && openPromo.classList.contains('show')) {
                    var promoInst = bootstrap.Modal.getInstance(openPromo);
                    if (promoInst) promoInst.hide();
                }
            }
            document.body.classList.toggle('bi-nav-open', !!open);
            scrim.classList.toggle('is-open', !!open);
            if (searchTrigger) searchTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (toggler) toggler.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        function showNav(thenFocusSearch) {
            if (typeof bootstrap !== 'undefined' && bootstrap.Collapse) {
                var inst = bootstrap.Collapse.getOrCreateInstance(mainNav, { toggle: false });
                if (!mainNav.classList.contains('show')) {
                    if (thenFocusSearch) {
                        mainNav.addEventListener('shown.bs.collapse', function onShown() {
                            mainNav.removeEventListener('shown.bs.collapse', onShown);
                            focusDrawerSearch();
                        });
                    }
                    inst.show();
                } else if (thenFocusSearch) {
                    focusDrawerSearch();
                }
            } else {
                mainNav.classList.add('show');
                setOpenUi(true);
                if (thenFocusSearch) focusDrawerSearch();
            }
        }

        function hideNav() {
            if (typeof bootstrap !== 'undefined' && bootstrap.Collapse) {
                if (mainNav.classList.contains('show') || mainNav.classList.contains('collapsing')) {
                    bootstrap.Collapse.getOrCreateInstance(mainNav, { toggle: false }).hide();
                } else {
                    setOpenUi(false);
                }
            } else {
                mainNav.classList.remove('show');
                setOpenUi(false);
            }
        }

        function focusDrawerSearch() {
            mainNav.scrollTop = 0;
            var inp = mainNav.querySelector('.bi-ham-input');
            if (inp) {
                setTimeout(function () { try { inp.focus(); } catch (e) { } }, 40);
            }
        }

        mainNav.addEventListener('show.bs.collapse', function () { setOpenUi(true); });
        mainNav.addEventListener('shown.bs.collapse', function () { setOpenUi(true); });
        mainNav.addEventListener('hide.bs.collapse', function () { setOpenUi(false); });
        mainNav.addEventListener('hidden.bs.collapse', function () { setOpenUi(false); });

        // Graceful fallback only if Bootstrap bundle didn't initialize
        if (toggler && (typeof bootstrap === 'undefined' || !bootstrap.Collapse)) {
            toggler.addEventListener('click', function () {
                if (mainNav.classList.contains('show')) hideNav();
                else showNav(false);
            });
        }

        if (searchTrigger) {
            searchTrigger.addEventListener('click', function (e) {
                e.preventDefault();
                showNav(true);
            });
        }

        scrim.addEventListener('click', hideNav);

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && mainNav.classList.contains('show')) {
                hideNav();
                if (toggler) toggler.focus();
            }
        });

        // Close drawer smoothly if user clicks outside navbar on mobile/tablet
        document.addEventListener('click', function (e) {
            if (window.innerWidth >= 992) return;
            if (!mainNav.classList.contains('show')) return;
            if (navbar && navbar.contains(e.target)) return;
            hideNav();
        });

        // Close drawer when navigating via any link inside #mainNav
        mainNav.addEventListener('click', function (e) {
            if (window.innerWidth >= 992) return;
            var link = e.target.closest('a[href]');
            if (!link || link.getAttribute('href') === '#' || link.hasAttribute('data-bs-toggle')) return;
            hideNav();
        });

        // Clear mobile drawer/scrim state automatically if viewport widens to desktop >= 992px
        var navResizeRaf = null;
        window.addEventListener('resize', function () {
            if (navResizeRaf !== null) return;
            navResizeRaf = window.requestAnimationFrame(function () {
                navResizeRaf = null;
                if (window.innerWidth >= 992 && (mainNav.classList.contains('show') || document.body.classList.contains('bi-nav-open'))) {
                    hideNav();
                }
            });
        }, { passive: true });
    });

    /* ── 9. Admin Pill Bar Active Tab Auto-Center (Mobile/Tablet) ── */
    function centerAdminNavPill() {
        var adminNav = document.querySelector('.bi-admin-nav');
        var activePill = adminNav ? adminNav.querySelector('.bi-admin-nav-item.active') : null;
        if (!adminNav || !activePill) return;
        if (adminNav.scrollWidth <= adminNav.clientWidth + 2) return;
        var targetLeft = Math.max(0, activePill.offsetLeft - (adminNav.clientWidth - activePill.offsetWidth) / 2);
        adminNav.scrollLeft = Math.round(targetLeft);
    }
    document.addEventListener('DOMContentLoaded', centerAdminNavPill);
    window.addEventListener('load', centerAdminNavPill);

    /* ── 10. Instant Page-to-Page Prefetcher & Sleek Hairline Progress ── */
    (function initPageTransitionFlow() {
        var prefetchedUrls = {};
        var prefetchCount = 0;
        var navBar = null;
        var navTimer = null;

        function isSaveDataOrSlow() {
            var c = navigator.connection;
            if (!c) return false;
            return !!(c.saveData || c.effectiveType === 'slow-2g' || c.effectiveType === '2g');
        }

        function isSafeInternalLink(link) {
            if (!link || !link.href) return false;
            if (link.target === '_blank' || link.hasAttribute('download') || link.hasAttribute('data-no-prefetch')) return false;
            if (link.hasAttribute('data-bs-toggle')) return false;
            var rawHref = link.getAttribute('href') || '';
            if (!rawHref || rawHref.charAt(0) === '#' || /^(tel:|mailto:|javascript:)/i.test(rawHref)) return false;
            try {
                var u = new URL(link.href, window.location.href);
                if (u.origin !== window.location.origin) return false;
                if (u.pathname === window.location.pathname && u.search === window.location.search) return false;
                if (/(page=(logout|admin|dashboard|add_listing|edit_listing|renew_listing|checkout|razorpay|client_pay|dev_logs)|action=|delete=|remove=|callback|token=)/i.test(u.href)) {
                    return false;
                }
                return true;
            } catch (e) {
                return false;
            }
        }

        function warmLink(e) {
            if (prefetchCount >= 20 || isSaveDataOrSlow()) return;
            if (window.location.protocol !== 'http:' && window.location.protocol !== 'https:') return;
            var link = e.target && e.target.closest ? e.target.closest('a[href]') : null;
            if (!isSafeInternalLink(link)) return;
            var href = link.href;
            if (prefetchedUrls[href]) return;
            prefetchedUrls[href] = true;
            prefetchCount++;
            var tag = document.createElement('link');
            tag.rel = 'prefetch';
            tag.as = 'document';
            tag.href = href;
            document.head.appendChild(tag);
        }

        function startNavBar() {
            if (navTimer) clearTimeout(navTimer);
            navTimer = setTimeout(function () {
                if (!navBar) {
                    navBar = document.createElement('div');
                    navBar.className = 'bi-nav-progress';
                    navBar.setAttribute('aria-hidden', 'true');
                    document.body.appendChild(navBar);
                }
                navBar.classList.remove('is-finishing');
                void navBar.offsetWidth;
                navBar.classList.add('is-active');
                setTimeout(resetNavBar, 5000);
            }, 110);
        }

        function resetNavBar() {
            if (navTimer) {
                clearTimeout(navTimer);
                navTimer = null;
            }
            if (navBar) {
                navBar.classList.remove('is-active', 'is-finishing');
            }
        }

        document.addEventListener('pointerdown', warmLink, { passive: true });
        document.addEventListener('mouseover', warmLink, { passive: true });

        document.addEventListener('click', function (e) {
            if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
            var link = e.target && e.target.closest ? e.target.closest('a[href]') : null;
            if (!isSafeInternalLink(link)) return;
            startNavBar();
        }, { passive: true });

        window.addEventListener('pagehide', resetNavBar);
        window.addEventListener('pageshow', resetNavBar);
    })();

})();
