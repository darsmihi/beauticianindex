/**
 * Beautician Index – assets/js/autocomplete.js
 * High-performance, accessible type-ahead search autocomplete.
 * Supports debounced queries, AbortController, keyboard navigation,
 * category shortcuts, salon/artist previews, and mobile touch.
 */
(function () {
    'use strict';

    var DEBOUNCE_MS = 250;
    var MIN_CHARS = 2;

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    var formStates = typeof WeakMap === 'function' ? new WeakMap() : null;

    function getFormState(form) {
        if (formStates && formStates.has(form)) {
            return formStates.get(form);
        }

        // Ensure form can host absolute dropdowns
        var formComputedStyle = window.getComputedStyle(form);
        if (formComputedStyle.position === 'static') {
            form.style.position = 'relative';
        }

        var dropdown = document.createElement('div');
        dropdown.className = 'bi-autocomplete-dropdown shadow-lg';
        dropdown.setAttribute('role', 'listbox');
        dropdown.hidden = true;
        form.appendChild(dropdown);

        var state = {
            form: form,
            dropdown: dropdown,
            activeInput: null,
            debounceTimer: null,
            abortController: null,
            activeIndex: -1,
            docListenerBound: false
        };

        if (formStates) {
            formStates.set(form, state);
        }
        return state;
    }

    function initAutocomplete(input) {
        if (!input || input.dataset.biAcInit === 'true') return;
        input.dataset.biAcInit = 'true';

        var form = input.closest('form');
        if (!form) return;

        var state = getFormState(form);
        var dropdown = state.dropdown;
        var fieldName = (input.getAttribute('name') === 'city') ? 'city' : 'q';

        // Accessibility attributes on input
        input.setAttribute('autocomplete', 'off');
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-expanded', 'false');
        input.setAttribute('aria-haspopup', 'listbox');

        function getQueryValue() {
            var qInput = form.querySelector('input[name="q"]');
            return qInput ? qInput.value.trim() : '';
        }

        function getCityValue() {
            var cityInput = form.querySelector('input[name="city"]') ||
                            document.getElementById('homeCityInput') ||
                            document.getElementById('navCityInput');
            return cityInput ? cityInput.value.trim() : '';
        }

        function closeDropdown() {
            dropdown.hidden = true;
            dropdown.innerHTML = '';
            form.querySelectorAll('input[aria-expanded]').forEach(function (el) {
                el.setAttribute('aria-expanded', 'false');
            });
            state.activeIndex = -1;
            if (state.abortController) {
                state.abortController.abort();
                state.abortController = null;
            }
        }

        function getItems() {
            return dropdown.querySelectorAll('.bi-ac-item');
        }

        function setActiveItem(newIndex) {
            var items = getItems();
            if (!items.length) return;

            items.forEach(function (el) { el.classList.remove('is-active'); });

            if (newIndex >= 0 && newIndex < items.length) {
                state.activeIndex = newIndex;
                var activeEl = items[state.activeIndex];
                activeEl.classList.add('is-active');
                activeEl.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            } else {
                state.activeIndex = -1;
            }
        }

        function renderResults(data) {
            var categories = data.categories || [];
            var listings   = data.listings || [];
            var query      = data.query || '';
            var city       = data.city || '';
            var focus      = data.focus || fieldName;
            var html       = '';
            var searchTermLabel = (query && city) ? ('"' + query + '" in ' + city)
                                : (city ? city : ('"' + query + '"'));

            if (categories.length === 0 && listings.length === 0) {
                html += '<div class="bi-ac-empty p-3 text-center">' +
                            '<div class="text-muted mb-1"><i class="bi bi-search me-1"></i> No direct matches for <strong>' + escapeHtml(searchTermLabel) + '</strong></div>' +
                            '<div class="small text-muted">Press <kbd class="px-1 py-0.5 rounded bg-light border">Enter</kbd> to search all listings.</div>' +
                        '</div>';
                dropdown.innerHTML = html;
                dropdown.hidden = false;
                input.setAttribute('aria-expanded', 'true');
                return;
            }

            // Categories Section (only emitted by server for non-location searches)
            if (categories.length > 0 && !city && focus !== 'city') {
                html += '<div class="bi-ac-header"><i class="bi bi-grid-fill me-1 text-primary"></i> Categories</div>';
                categories.forEach(function (cat) {
                    html += '<a href="' + escapeHtml(cat.url) + '" class="bi-ac-item bi-ac-cat" role="option">' +
                                '<div class="bi-ac-cat-icon"><i class="bi ' + escapeHtml(cat.icon) + '"></i></div>' +
                                '<div class="bi-ac-cat-name">' + escapeHtml(cat.name) + '</div>' +
                                '<span class="bi-ac-cat-hint ms-auto small text-muted">Category <i class="bi bi-arrow-right-short"></i></span>' +
                            '</a>';
                });
            }

            // Listings Section (each item clearly mentions its category)
            if (listings.length > 0) {
                var headerText = city
                    ? '<i class="bi bi-geo-alt-fill me-1 text-danger"></i> Listings in ' + escapeHtml(city)
                    : '<i class="bi bi-scissors me-1 text-primary"></i> Matching Salons &amp; Beauticians';
                html += '<div class="bi-ac-header">' + headerText + '</div>';
                listings.forEach(function (item) {
                    var ratingHtml = '';
                    if (item.rating > 0) {
                        ratingHtml = '<span class="bi-ac-rating ms-2"><i class="bi bi-star-fill text-warning"></i> ' +
                                     Number(item.rating).toFixed(1) +
                                     (item.reviews > 0 ? ' <small class="text-muted">(' + item.reviews + ')</small>' : '') +
                                     '</span>';
                    }

                    var locationText = item.city ? (item.city + (item.state ? ', ' + item.state : '')) : (item.state || '');

                    html += '<a href="' + escapeHtml(item.url) + '" class="bi-ac-item bi-ac-listing" role="option">' +
                                '<img src="' + escapeHtml(item.thumb) + '" class="bi-ac-thumb" alt="" loading="lazy" onerror="this.onerror=null;this.src=\'' + (window.APP_URL || '/') + 'assets/images/placeholder.jpg\'">' +
                                '<div class="bi-ac-info flex-grow-1 overflow-hidden">' +
                                    '<div class="bi-ac-name text-truncate fw-semibold">' + escapeHtml(item.name) + '</div>' +
                                    '<div class="bi-ac-meta small text-muted d-flex align-items-center flex-wrap gap-2">' +
                                        '<span class="bi-ac-badge badge rounded-pill bg-light text-dark border">' + escapeHtml(item.category) + '</span>' +
                                        (locationText ? '<span class="bi-ac-city text-truncate"><i class="bi bi-geo-alt me-1"></i>' + escapeHtml(locationText) + '</span>' : '') +
                                        ratingHtml +
                                    '</div>' +
                                '</div>' +
                            '</a>';
                });
            }

            // Footer Search-All Action
            var footerLabel = '';
            if (query && city) {
                footerLabel = 'See all results for "<strong>' + escapeHtml(query) + '</strong>" in <strong>' + escapeHtml(city) + '</strong>';
            } else if (city) {
                footerLabel = 'See all listings in <strong>' + escapeHtml(city) + '</strong>';
            } else {
                footerLabel = 'See all results for "<strong>' + escapeHtml(query) + '</strong>"';
            }

            html += '<div class="bi-ac-footer border-top mt-1 pt-1">' +
                        '<button type="button" class="bi-ac-item bi-ac-search-all w-100 text-start btn btn-link text-decoration-none py-2 px-3">' +
                            '<i class="bi bi-search me-2 text-primary"></i> ' + footerLabel +
                        '</button>' +
                    '</div>';

            dropdown.innerHTML = html;
            dropdown.hidden = false;
            input.setAttribute('aria-expanded', 'true');
            state.activeIndex = -1;

            // Wire search-all button click
            var searchAllBtn = dropdown.querySelector('.bi-ac-search-all');
            if (searchAllBtn) {
                searchAllBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    form.submit();
                });
            }
        }

        function fetchSuggestions() {
            if (state.abortController) {
                state.abortController.abort();
            }
            state.abortController = new AbortController();

            var query   = getQueryValue();
            var city    = getCityValue();
            var baseUrl = window.APP_URL || '/';
            var url     = baseUrl + 'index.php?page=autocomplete' +
                          '&q=' + encodeURIComponent(query) +
                          '&city=' + encodeURIComponent(city) +
                          '&focus=' + encodeURIComponent(fieldName);

            fetch(url, {
                signal: state.abortController.signal,
                headers: { 'Accept': 'application/json' }
            })
            .then(function (res) {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(function (data) {
                renderResults(data);
            })
            .catch(function (err) {
                if (err.name === 'AbortError') return;
                console.warn('Autocomplete fetch failed:', err);
                closeDropdown();
            });
        }

        // Event: input (debounced fetch)
        input.addEventListener('input', function () {
            state.activeInput = input;
            var activeVal = input.value.trim();
            clearTimeout(state.debounceTimer);

            if (activeVal.length < MIN_CHARS && getQueryValue().length < MIN_CHARS && getCityValue().length < MIN_CHARS) {
                closeDropdown();
                return;
            }

            state.debounceTimer = setTimeout(fetchSuggestions, DEBOUNCE_MS);
        });

        // Event: focus (restore cached results for q, or fetch if city has typed input & empty q)
        input.addEventListener('focus', function () {
            state.activeInput = input;
            var val = input.value.trim();
            if (fieldName === 'q' && val.length >= MIN_CHARS && dropdown.hidden && dropdown.innerHTML.trim() !== '') {
                dropdown.hidden = false;
                input.setAttribute('aria-expanded', 'true');
            } else if (fieldName === 'q' && val.length >= MIN_CHARS && dropdown.hidden) {
                fetchSuggestions();
            }
        });

        // Event: keydown for keyboard navigation
        input.addEventListener('keydown', function (e) {
            var items = getItems();

            if (e.key === 'ArrowDown') {
                if (dropdown.hidden) {
                    if (input.value.trim().length >= MIN_CHARS) {
                        fetchSuggestions();
                    }
                    return;
                }
                e.preventDefault();
                var nextIndex = state.activeIndex + 1;
                if (nextIndex >= items.length) nextIndex = 0;
                setActiveItem(nextIndex);
            } else if (e.key === 'ArrowUp') {
                if (dropdown.hidden) return;
                e.preventDefault();
                var prevIndex = state.activeIndex - 1;
                if (prevIndex < 0) prevIndex = items.length - 1;
                setActiveItem(prevIndex);
            } else if (e.key === 'Enter') {
                if (!dropdown.hidden && state.activeIndex >= 0 && items[state.activeIndex]) {
                    e.preventDefault();
                    var activeItem = items[state.activeIndex];
                    if (activeItem.tagName === 'A' && activeItem.href) {
                        window.location.href = activeItem.href;
                    } else {
                        activeItem.click();
                    }
                }
            } else if (e.key === 'Escape') {
                if (!dropdown.hidden) {
                    e.preventDefault();
                    closeDropdown();
                }
            }
        });

        // Event: click outside to dismiss (bind once per form)
        if (!state.docListenerBound) {
            state.docListenerBound = true;
            document.addEventListener('click', function (e) {
                if (!form.contains(e.target) && !dropdown.contains(e.target)) {
                    closeDropdown();
                }
            });
        }
    }

    // Initialize search & city inputs across all search forms on DOM ready
    function initAll() {
        document.querySelectorAll('form').forEach(function (form) {
            var qInput    = form.querySelector('input[name="q"]');
            var cityInput = form.querySelector('input[name="city"]');
            if (qInput) initAutocomplete(qInput);
            if (cityInput && qInput) initAutocomplete(cityInput);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})();
