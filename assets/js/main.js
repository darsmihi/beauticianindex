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
    function fillCityFields(districtName, force) {
        document.querySelectorAll('input[name="city"]').forEach(function (el) {
            if (force || !el.value || el.dataset.autoFilled === 'true') {
                el.value = districtName;
                el.dataset.autoFilled = 'true';
                el.style.transition = 'background .4s';
                el.style.background = 'rgba(219,108,124,.10)';
                setTimeout(function () { el.style.background = ''; }, 1400);
            }
        });
    }

    function setDetectIcon(cls, disabled) {
        var icon = document.getElementById('homeDetectCityIcon');
        var btn = document.getElementById('homeDetectCityBtn');
        if (icon) icon.className = cls;
        if (btn && typeof disabled === 'boolean') btn.disabled = disabled;
    }

    function showGeoToast(msg, isError) {
        if (!msg) return;
        var id = 'biGeoToastNotice';
        var existing = document.getElementById(id);
        if (existing) existing.remove();
        var el = document.createElement('div');
        el.id = id;
        el.className = isError ? 'bi-toast-glass is-error' : 'bi-toast-glass';
        el.setAttribute('role', 'status');
        el.setAttribute('aria-live', 'polite');
        el.textContent = msg;
        el.style.cssText = [
            'position:fixed', 'left:50%', 'bottom:92px', 'transform:translateX(-50%)',
            'z-index:1060', 'max-width:90vw', 'padding:10px 16px',
            'font-size:13px', 'font-weight:500'
        ].join(';');
        document.body.appendChild(el);
        setTimeout(function () { if (el.parentNode) el.remove(); }, 3800);
    }

    function readGeoStorage(key, maxAgeMs) {
        try {
            var raw = sessionStorage.getItem(key);
            if (!raw) return null;
            var obj = JSON.parse(raw);
            if (!obj || (Date.now() - (obj.ts || 0)) > maxAgeMs) return null;
            return obj;
        } catch (e) { return null; }
    }

    function writeGeoStorage(key, obj) {
        try {
            obj.ts = Date.now();
            sessionStorage.setItem(key, JSON.stringify(obj));
        } catch (e) { }
    }

    function reverseGeocode(lat, lon, forceFill, onDone) {
        var cachedRes = readGeoStorage('bi_geo_resolved', 180000);
        var coordKey = lat.toFixed(3) + ',' + lon.toFixed(3);
        if (cachedRes && cachedRes.key === coordKey && cachedRes.data && cachedRes.data.district) {
            fillCityFields(cachedRes.data.district, forceFill);
            try { sessionStorage.setItem('bi_detected_city', cachedRes.data.district); } catch (e) { }
            setDetectIcon('bi bi-crosshair', false);
            if (typeof onDone === 'function') onDone();
            return;
        }

        var proxyUrl = (window.APP_URL || '/') + 'index.php?page=geocode'
            + '&lat=' + encodeURIComponent(lat)
            + '&lon=' + encodeURIComponent(lon);

        var ctrl = new AbortController();
        var timedOut = false;
        var timer = setTimeout(function () { timedOut = true; ctrl.abort(); }, 7000);

        fetch(proxyUrl, { cache: 'no-store', signal: ctrl.signal })
            .then(function (res) {
                return res.text().then(function (txt) {
                    var data = {};
                    try { data = JSON.parse(txt); } catch (e) { }
                    if (!res.ok && !data.error) data.error = 'HTTP ' + res.status;
                    return data;
                });
            })
            .then(function (data) {
                if (data && data.district) {
                    fillCityFields(data.district, forceFill);
                    writeGeoStorage('bi_geo_resolved', { key: coordKey, data: data });
                    try { sessionStorage.setItem('bi_detected_city', data.district); } catch (e) { }
                } else {
                    showGeoToast((data && data.error) || 'Could not detect district. Type your district.', true);
                }
            })
            .catch(function (err) {
                var msg = (err && err.name === 'AbortError' && timedOut)
                    ? 'Location server timed out. Please type your district.'
                    : 'Could not detect district. Please type manually.';
                showGeoToast(msg, true);
            })
            .finally(function () {
                clearTimeout(timer);
                setDetectIcon('bi bi-crosshair', false);
                if (typeof onDone === 'function') onDone();
            });
    }

    function doGeolocate(forceFill, onDone) {
        if (!navigator.geolocation) {
            setDetectIcon('bi bi-crosshair', false);
            showGeoToast('Geolocation is not supported by your browser.', true);
            if (typeof onDone === 'function') onDone();
            return;
        }
        if (window.isSecureContext === false) {
            setDetectIcon('bi bi-crosshair', false);
            showGeoToast('Chrome requires HTTPS for location detection.', true);
            if (typeof onDone === 'function') onDone();
            return;
        }

        var cachedCoords = readGeoStorage('bi_geo_coords', 60000);
        if (cachedCoords && typeof cachedCoords.lat === 'number' && typeof cachedCoords.lon === 'number') {
            reverseGeocode(cachedCoords.lat, cachedCoords.lon, forceFill, onDone);
            return;
        }

        navigator.geolocation.getCurrentPosition(
            function (pos) {
                writeGeoStorage('bi_geo_coords', {
                    lat: pos.coords.latitude,
                    lon: pos.coords.longitude,
                    acc: pos.coords.accuracy || 999
                });
                reverseGeocode(pos.coords.latitude, pos.coords.longitude, forceFill, onDone);
            },
            function (err) {
                setDetectIcon('bi bi-crosshair', false);
                var msg = 'Location unavailable. Please type your district.';
                if (err.code === err.PERMISSION_DENIED) msg = 'Location blocked in Chrome. Allow access in the address bar icon.';
                if (err.code === err.POSITION_UNAVAILABLE) msg = 'Location information is unavailable right now.';
                if (err.code === err.TIMEOUT) msg = 'Location request timed out. Try again or type manually.';
                showGeoToast(msg, true);
                if (typeof onDone === 'function') onDone();
            },
            { timeout: 5500, maximumAge: 300000, enableHighAccuracy: false }
        );
    }

    function initGeolocation() {
        // Restore previously detected city from sessionStorage without prompting visitors on load
        try {
            var cached = sessionStorage.getItem('bi_detected_city');
            if (cached) { fillCityFields(cached, false); }
        } catch (e) { }
    }

    // Run after DOM is ready
    function onDomReady() {
        initGeolocation();
        initScrollFeatures();

        var homeDetectBtn = document.getElementById('homeDetectCityBtn');
        if (homeDetectBtn) {
            homeDetectBtn.addEventListener('click', function () {
                setDetectIcon('bi bi-arrow-repeat spin-anim', true);
                doGeolocate(true);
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
        var lastTopVisible = null;
        var lastNavScrolled = null;

        function updateOnScroll() {
            var scrollY = window.pageYOffset || document.documentElement.scrollTop || 0;

            // Back to top visibility (threshold 250px — update DOM only on state change)
            if (backToTopBtn) {
                var wantTop = scrollY > 250;
                if (wantTop !== lastTopVisible) {
                    lastTopVisible = wantTop;
                    backToTopBtn.classList.toggle('visible', wantTop);
                }
            }

            // Navbar elevation on scroll (update DOM only on state change)
            if (navbar) {
                var wantScrolled = scrollY > 24;
                if (wantScrolled !== lastNavScrolled) {
                    lastNavScrolled = wantScrolled;
                    navbar.classList.toggle('scrolled', wantScrolled);
                }
            }
        }

        function syncScrollUi() {
            lastTopVisible = null;
            lastNavScrolled = null;
            updateOnScroll();
        }

        window.addEventListener('pageshow', syncScrollUi);
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) syncScrollUi();
        });

        window.addEventListener('scroll', updateOnScroll, { passive: true });

        // Initial check
        updateOnScroll();

        var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        // Smooth Scroll to Top Click Handler
        if (backToTopBtn) {
            backToTopBtn.addEventListener('click', function (e) {
                e.preventDefault();
                window.scrollTo({
                    top: 0,
                    behavior: reducedMotion ? 'auto' : 'smooth'
                });
            });
        }

        /* ── 4b. Floating Bottom-Center Dock – Subtle First-Visit Spotlight & Soft-Keyboard Guard ── */
        var fabListing = document.getElementById('biFloatingListing');
        if (fabListing && !reducedMotion) {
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
                    }, 1500);
                }, 500);
            }
        }

        // Recede floating dock smoothly while typing on mobile/coarse-pointer screens
        if (document.getElementById('biFloatingNavWrap')) {
            var kbTimer = null;
            var isTextField = function (el) {
                if (!el || !el.tagName) return false;
                var tag = el.tagName.toUpperCase();
                if (tag === 'TEXTAREA' || tag === 'SELECT') return true;
                if (tag !== 'INPUT') return false;
                var tp = (el.type || 'text').toLowerCase();
                return ['checkbox', 'radio', 'submit', 'button', 'reset', 'file', 'hidden', 'image'].indexOf(tp) === -1;
            };
            document.addEventListener('focusin', function (e) {
                if (window.innerWidth > 767) return;
                if (isTextField(e.target)) {
                    clearTimeout(kbTimer);
                    document.body.classList.add('bi-keyboard-open');
                }
            }, true);
            document.addEventListener('focusout', function () {
                clearTimeout(kbTimer);
                kbTimer = setTimeout(function () {
                    if (!isTextField(document.activeElement)) {
                        document.body.classList.remove('bi-keyboard-open');
                    }
                }, 120);
            }, true);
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

    /* ── 6. Form Submission Loading States & Lifecycle / Close-Reopen Cleanup ── */
    function resetStalePageStates() {
        document.body.classList.remove('bi-keyboard-open');
        document.querySelectorAll('.is-loading').forEach(function (btn) {
            btn.classList.remove('is-loading');
            btn.removeAttribute('aria-busy');
            if (btn.getAttribute('data-bi-loader-disabled') === '1') {
                btn.disabled = false;
                btn.removeAttribute('data-bi-loader-disabled');
            }
        });
        // Reveal any visible below-the-fold sections immediately on bfcache restore / reopen
        var vh = window.innerHeight || document.documentElement.clientHeight || 800;
        document.querySelectorAll('.bi-reveal-init:not(.bi-revealed)').forEach(function (el) {
            if (el.getBoundingClientRect().top < vh + 120) {
                el.classList.add('bi-revealed');
            }
        });
    }
    window.addEventListener('pagehide', function () {
        document.body.classList.remove('bi-keyboard-open');
    });
    window.addEventListener('pageshow', resetStalePageStates);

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
            // Do not fire network prefetches on mobile touch scroll drags; preserve desktop hover & mouse click prep
            if (e.type === 'pointerdown' && e.pointerType === 'touch') return;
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
        document.addEventListener('visibilitychange', function () {
            if (document.hidden) resetNavBar();
        });
    })();

    /* ── 7. Cover Frame Self-Classifier (Remote / Fallback Images) ──
     *  Ensures any cover loaded after initial render also switches
     *  between Ambient Stage (contain) and Full-Bleed Landscape cleanly. */
    (function () {
        function syncCoverFrame(img) {
            if (!img || !img.classList || !img.classList.contains('bi-cover-fg')) return;
            var frame = img.closest ? img.closest('[data-cover-frame]') : null;
            if (!frame || !img.naturalWidth || !img.naturalHeight) return;
            var ratio = img.naturalWidth / img.naturalHeight;
            var useStage = ratio < 1.42 || ratio > 2.45;
            frame.classList.toggle('is-cover-stage', useStage);
            frame.classList.toggle('is-cover-landscape', !useStage);
        }

        document.querySelectorAll('[data-cover-frame] img.bi-cover-fg').forEach(function (img) {
            if (img.complete && img.naturalWidth > 0) {
                syncCoverFrame(img);
            }
        });

        document.addEventListener('load', function (e) {
            var target = e.target;
            if (target && target.tagName === 'IMG' && target.classList.contains('bi-cover-fg')) {
                syncCoverFrame(target);
            }
        }, true);
    })();

})();
