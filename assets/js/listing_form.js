/**
 * Beautician Index – listing_form.js
 * Handles:
 *  1. Category picker card visual selection (Step 1)
 *  2. Service row add/remove (parlour Step 4)
 *  3. "Same as Phone" WhatsApp checkbox (Step 3)
 *  4. City/District auto-detect via GPS + Nominatim (Step 2)
 *  5. Map URL GPS-generate + preview link (Step 2)
 *  6. Work-photo multi-file accumulation + count guard (Step 4)
 *  7. Cover / Logo / Video single-file preview (Step 4)
 *  8. Step 4 (Services & Media) required-field validation toasts
 */

(function () {
  'use strict';

  /* ── Spinner CSS ───────────────────────────────────────────── */
  if (!document.getElementById('bi-spin-style')) {
    var ss = document.createElement('style');
    ss.id = 'bi-spin-style';
    ss.textContent = '@keyframes biSpin{to{transform:rotate(360deg)}} .spin-anim{display:inline-block;animation:biSpin .7s linear infinite;}';
    document.head.appendChild(ss);
  }

  /* ── Shared toast helper (re-uses upload-validate's if loaded) ── */
  function showToast(msg, type) {
    if (typeof window.biShowToast === 'function') {
      window.biShowToast(msg, type || 'error');
    } else {
      alert(msg.replace(/<[^>]+>/g, ''));
    }
  }

  /* ── 1. Category picker – reliable on re-click & bfcache Back ── */
  var catSubmitting = false;
  var catResetTimer = null;

  function resetCategoryCards() {
    catSubmitting = false;
    if (catResetTimer) {
      clearTimeout(catResetTimer);
      catResetTimer = null;
    }
    document.querySelectorAll('.bi-cat-pick-card').forEach(function (card) {
      card.style.transform = '';
      card.style.opacity = '';
      card.removeAttribute('aria-busy');
      var isInitial = card.getAttribute('data-initial-selected') === 'true';
      card.classList.toggle('selected', isInitial);
      var icon = card.querySelector('.bi-cat-pick-icon i');
      if (icon) {
        var origIcon = icon.getAttribute('data-orig-icon');
        if (origIcon) icon.className = origIcon;
      }
    });
  }

  // Always reset on pageshow (handles bfcache & history back/forward navigation)
  window.addEventListener('pageshow', resetCategoryCards);
  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'visible' && catSubmitting) {
      resetCategoryCards();
    }
  });

  // Native submit buttons: clicking the SAME already-selected category ALWAYS submits,
  // and double-clicks are blocked without disabling the button (which would drop name/value from POST).
  document.querySelectorAll('#catPickForm .bi-cat-pick-card').forEach(function (card) {
    var icon = card.querySelector('.bi-cat-pick-icon i');
    if (icon && !icon.getAttribute('data-orig-icon')) {
      icon.setAttribute('data-orig-icon', icon.className);
    }
    card.addEventListener('click', function (e) {
      if (catSubmitting) {
        e.preventDefault();
        return;
      }
      catSubmitting = true;
      document.querySelectorAll('#catPickForm .bi-cat-pick-card').forEach(function (c) {
        c.classList.remove('selected');
        c.style.opacity = '0.7';
      });
      card.classList.add('selected');
      card.style.opacity = '1';
      card.style.transform = 'scale(0.98)';
      card.setAttribute('aria-busy', 'true');

      // Safety fallback in case navigation is cancelled or slow
      catResetTimer = setTimeout(resetCategoryCards, 4000);
    });
  });

  /* ── 2. Service rows (Parlour Step 4 + Dashboard/Admin Edit) ── */
  var svcContainer = document.getElementById('servicesContainer');
  var addSvcBtn = document.getElementById('addServiceBtn');

  if (addSvcBtn && svcContainer) {
    var hasPriceCol = !!svcContainer.querySelector('input[name="service_price[]"]');
    addSvcBtn.addEventListener('click', function () {
      var row = document.createElement('div');
      if (hasPriceCol) {
        row.className = 'row g-2 mb-2 service-row';
        row.innerHTML =
          '<div class="col-8"><input type="text" name="service_name[]" class="form-control bi-form-input" placeholder="Service name"></div>' +
          '<div class="col-3"><div class="input-group"><span class="input-group-text">₹</span>' +
          '<input type="number" name="service_price[]" class="form-control bi-form-input" placeholder="Price"></div></div>' +
          '<div class="col-1"><button type="button" class="btn btn-outline-danger btn-sm remove-service" title="Remove"><i class="bi bi-trash"></i></button></div>';
      } else {
        row.className = 'd-flex gap-2 mb-2 service-row';
        row.innerHTML =
          '<input type="text" name="service_name[]" class="form-control bi-form-input" placeholder="Service name…">' +
          '<button type="button" class="btn btn-outline-danger btn-sm remove-service" title="Remove"><i class="bi bi-trash"></i></button>';
      }
      svcContainer.appendChild(row);
    });
    svcContainer.addEventListener('click', function (e) {
      var btn = e.target.closest('.remove-service');
      if (!btn) return;
      var rows = svcContainer.querySelectorAll('.service-row');
      if (rows.length > 1) { btn.closest('.service-row').remove(); }
      else { btn.closest('.service-row').querySelectorAll('input').forEach(function (inp) { inp.value = ''; }); }
    });
  }

  /* ── 3. Same-as-Phone checkbox (supports source phone attr for MUA) ── */
  var sameChk = document.getElementById('sameAsPhone');
  var phoneInp = document.getElementById('phoneInput');
  var waInp = document.getElementById('whatsappInput');

  if (sameChk && waInp) {
    function sourcePhoneVal() {
      if (phoneInp) return phoneInp.value;
      return sameChk.getAttribute('data-source-phone') || '';
    }
    function syncWa() {
      if (sameChk.checked) {
        waInp.value = sourcePhoneVal();
        waInp.readOnly = true;
        waInp.style.background = '#fdf0f3';
      } else {
        waInp.readOnly = false;
        waInp.style.background = '';
      }
    }
    if (sameChk.checked) syncWa();
    sameChk.addEventListener('change', syncWa);
    if (phoneInp) {
      phoneInp.addEventListener('input', function () { if (sameChk.checked) waInp.value = phoneInp.value; });
    }
  }

  /* ── 4. Detect City button ─────────────────────────────────── */
  var detectBtn = document.getElementById('detectCityBtn');
  var detectIcon = document.getElementById('detectCityIcon');
  var detectStatus = document.getElementById('detectCityStatus');

  function getCityField() {
    return document.getElementById('cityInput');
  }

  function applyDetectedDistrict(cityEl, district) {
    if (!cityEl || !district) return;
    if (cityEl.tagName === 'SELECT') {
      var low = district.toLowerCase();
      var target = Array.from(cityEl.options).find(function (o) {
        var ov = (o.value || '').toLowerCase();
        return ov === low || ov.indexOf('(' + low + ')') !== -1;
      });
      if (!target) {
        target = document.createElement('option');
        target.value = district;
        target.text = district;
        cityEl.insertBefore(target, cityEl.lastElementChild || null);
      }
      cityEl.value = target.value;
    } else {
      cityEl.value = district;
    }
  }

  function setStatus(el, msg, color) {
    if (!el) return;
    el.textContent = msg;
    el.style.color = color || 'var(--bi-muted)';
  }

  if (detectBtn && getCityField()) {
    detectBtn.addEventListener('click', function () {
      if (!navigator.geolocation) { setStatus(detectStatus, 'Geolocation not supported.', '#dc3545'); return; }
      detectIcon.className = 'bi bi-arrow-repeat spin-anim';
      detectBtn.disabled = true;
      setStatus(detectStatus, 'Fetching location…', 'var(--bi-sunglo)');

      navigator.geolocation.getCurrentPosition(function (pos) {
        var proxyUrl = window.APP_URL + 'index.php?page=geocode' +
          '&lat=' + encodeURIComponent(pos.coords.latitude) +
          '&lon=' + encodeURIComponent(pos.coords.longitude);

        fetch(proxyUrl)
          .then(function (r) { return r.json(); })
          .then(function (d) {
            if (d.district) {
              var matchedState = '';
              if (typeof window.biSetStateAndDistrict === 'function') {
                var res = window.biSetStateAndDistrict(d.state || '', d.district);
                matchedState = res.state || '';
              } else {
                if (d.state) {
                  var stateSelect = document.querySelector('select[name="state"]');
                  if (stateSelect) {
                    var lowSt = d.state.toLowerCase().replace(/\s*&\s*/g, ' and ');
                    var match = Array.from(stateSelect.options).find(function (o) {
                      return o.value.toLowerCase().replace(/\s*&\s*/g, ' and ') === lowSt;
                    });
                    if (match) {
                      stateSelect.value = match.value;
                      matchedState = match.value;
                      stateSelect.dispatchEvent(new CustomEvent('change', { bubbles: true, detail: { preserveDistrict: d.district } }));
                    }
                  }
                }
                applyDetectedDistrict(getCityField(), d.district);
              }
              try { sessionStorage.setItem('bi_detected_city', d.district); } catch (e) { }

              if (matchedState) {
                setStatus(detectStatus, '✓ District: ' + d.district + ' · State: ' + matchedState, 'green');
              } else {
                setStatus(detectStatus, '✓ District: ' + d.district, 'green');
              }
            } else {
              setStatus(detectStatus, d.error || 'Could not determine district. Type manually.', '#dc3545');
            }
          })
          .catch(function () { setStatus(detectStatus, 'Network error. Type manually.', '#dc3545'); })
          .finally(function () { detectIcon.className = 'bi bi-crosshair2'; detectBtn.disabled = false; });
      }, function () {
        setStatus(detectStatus, 'Location denied. Type manually.', '#dc3545');
        detectIcon.className = 'bi bi-crosshair2'; detectBtn.disabled = false;
      }, { timeout: 10000 });
    });
  }

  /* ── 5. Get My Location → Map URL ──────────────────────────── */
  var getLocBtn = document.getElementById('getLocationBtn');
  var getLocIcon = document.getElementById('getLocationIcon');
  var locStatus = document.getElementById('locationStatus');
  var mapUrlInp = document.getElementById('mapUrlInput');
  var mapPreview = document.getElementById('mapPreview');
  var mapPrevLnk = document.getElementById('mapPreviewLink');
  var latInp = document.getElementById('latInput');
  var lngInp = document.getElementById('lngInput');

  function showMapPreview(url) {
    if (!mapPreview) return;
    if (url) { if (mapPrevLnk) mapPrevLnk.href = url; mapPreview.style.display = ''; }
    else { mapPreview.style.display = 'none'; }
  }

  if (mapUrlInp) {
    mapUrlInp.addEventListener('input', function () {
      var val = this.value.trim();
      // When user manually edits/pastes a new Map URL, extract @lat,lng if present or clear stale coords
      var coordMatch = val.match(/@(-?\d+\.\d+),(-?\d+\.\d+)/) || val.match(/[?&](?:q|query)=(-?\d+\.\d+),(-?\d+\.\d+)/);
      if (coordMatch) {
        if (latInp) latInp.value = parseFloat(coordMatch[1]).toFixed(7);
        if (lngInp) lngInp.value = parseFloat(coordMatch[2]).toFixed(7);
      } else {
        if (latInp) latInp.value = '';
        if (lngInp) lngInp.value = '';
      }
      showMapPreview(val || null);
    });
    if (mapUrlInp.value) showMapPreview(mapUrlInp.value);
  }

  if (getLocBtn) {
    getLocBtn.addEventListener('click', function () {
      if (!navigator.geolocation) { setStatus(locStatus, 'Geolocation not supported.', '#dc3545'); return; }
      getLocIcon.className = 'bi bi-arrow-repeat spin-anim me-1';
      getLocBtn.disabled = true;
      setStatus(locStatus, 'Getting GPS coordinates…', 'var(--bi-sunglo)');

      navigator.geolocation.getCurrentPosition(function (pos) {
        var lat = pos.coords.latitude.toFixed(7);
        var lon = pos.coords.longitude.toFixed(7);
        if (latInp) latInp.value = lat;
        if (lngInp) lngInp.value = lon;
        var url = 'https://www.google.com/maps/search/?api=1&query=' + lat + ',' + lon;
        if (mapUrlInp) mapUrlInp.value = url;
        showMapPreview(url);
        setStatus(locStatus, '✓ Location: ' + lat + ', ' + lon, 'green');
        getLocIcon.className = 'bi bi-crosshair2 me-1'; getLocBtn.disabled = false;
      }, function () {
        setStatus(locStatus, 'Location denied. Paste a Maps link manually.', '#dc3545');
        getLocIcon.className = 'bi bi-crosshair2 me-1'; getLocBtn.disabled = false;
      }, { timeout: 10000 });
    });
  }

  /* ── 6. Work-photos: accumulate + preview with × remove ─────── */
  var photosInput = document.getElementById('workPhotosInput');
  var photoPreview = document.getElementById('photoPreviewWrap');
  var updateBadgeRef = null;

  if (photosInput && photoPreview) {
    var maxFiles = parseInt(photosInput.getAttribute('data-max-files') || '5', 10);
    var photoFiles = [];   // plain JS array – cross-browser
    var allowedPhotoExts = ['jpg', 'jpeg', 'png', 'webp'];
    var maxPhotoBytes = 3 * 1024 * 1024; // matches UploadHelper::MAX_PHOTO_BYTES

    /* ── Styled thumbnail helper ── */
    function makeThumb(src, isBlob) {
      var wrap = document.createElement('div');
      wrap.style.cssText = [
        'position:relative', 'display:inline-block',
        'width:90px', 'height:90px',
        'border-radius:10px', 'overflow:visible',
        'box-shadow:0 2px 8px rgba(0,0,0,.14)',
        'margin:4px', 'flex-shrink:0',
      ].join(';');

      var img = document.createElement('img');
      img.style.cssText = 'width:90px;height:90px;object-fit:cover;border-radius:10px;display:block;border:2px solid #e9ecef;';
      img.src = src;
      if (isBlob) { img.onload = function () { URL.revokeObjectURL(this.src); }; }

      var btn = document.createElement('button');
      btn.type = 'button';
      btn.title = 'Remove';
      btn.style.cssText = [
        'position:absolute', 'top:-7px', 'right:-7px',
        'width:22px', 'height:22px', 'border-radius:50%',
        'background:#dc3545', 'border:2px solid #fff',
        'color:#fff', 'font-size:13px', 'line-height:1',
        'cursor:pointer', 'display:flex',
        'align-items:center', 'justify-content:center',
        'padding:0', 'z-index:2',
      ].join(';');
      btn.innerHTML = '&times;';

      wrap.appendChild(img);
      wrap.appendChild(btn);
      return { wrap: wrap, btn: btn, img: img };
    }

    function countKeptExisting() {
      var existingCount = 0;
      var existingWrapLocal = document.getElementById('existingGalleryPreviews');
      if (existingWrapLocal) {
        existingWrapLocal.querySelectorAll('[data-gallery-card]').forEach(function (card) {
          if (card.getAttribute('data-marked-remove') !== '1') {
            existingCount++;
          }
        });
      }
      return existingCount;
    }

    /* ── Count badge ── */
    function updateBadge() {
      var countEl = document.getElementById('photoCountBadge');
      if (!countEl) {
        countEl = document.createElement('span');
        countEl.id = 'photoCountBadge';
        countEl.style.cssText = [
          'display:inline-block', 'margin-top:8px',
          'padding:3px 10px', 'border-radius:20px',
          'background:var(--bi-hibiscus,#a62a60)',
          'color:#fff', 'font-size:.78rem', 'font-weight:700',
        ].join(';');
        photoPreview.parentNode.insertBefore(countEl, photoPreview.nextSibling);
      }

      var totalPhotos = photoFiles.length + countKeptExisting();

      countEl.textContent = totalPhotos > 0
        ? totalPhotos + ' / ' + maxFiles + ' photo(s) selected'
        : '';

      countEl.style.display = totalPhotos > 0 ? '' : 'none';

      // Disable add button if limit reached
      var triggerBtn = document.getElementById('workPhotosBtn') || photosInput.nextElementSibling;
      if (triggerBtn && triggerBtn.tagName === 'BUTTON') {
        if (totalPhotos >= maxFiles) {
          triggerBtn.disabled = true;
          triggerBtn.style.opacity = '0.5';
          triggerBtn.style.cursor = 'not-allowed';
        } else {
          triggerBtn.disabled = false;
          triggerBtn.style.opacity = '1';
          triggerBtn.style.cursor = 'pointer';
        }
      }
    }
    updateBadgeRef = updateBadge;
    window.biUpdateGalleryBadge = updateBadge;

    /* ── Render new-file previews ── */
    function renderPreviews() {
      photoPreview.innerHTML = '';
      photoFiles.forEach(function (file, i) {
        var t = makeThumb(URL.createObjectURL(file), true);
        t.btn.addEventListener('click', function () {
          URL.revokeObjectURL(t.img.src);
          photoFiles.splice(i, 1);
          syncInputFiles();
          renderPreviews();
        });
        photoPreview.appendChild(t.wrap);
      });
      updateBadge();
    }

    /* ── Sync JS array → input.files (submit time) ── */
    function syncInputFiles() {
      if (!window.DataTransfer) return;
      try {
        var dt = new DataTransfer();
        photoFiles.forEach(function (f) { dt.items.add(f); });
        photosInput.files = dt.files;
      } catch (e) { }
    }

    /* ── Listen for new file picks (validate BEFORE queuing!) ── */
    photosInput.addEventListener('change', function () {
      var existingCount = countKeptExisting();
      var rejected = [];

      Array.from(this.files || []).forEach(function (file) {
        if ((photoFiles.length + existingCount) >= maxFiles) return;
        var ext = (file.name.split('.').pop() || '').toLowerCase();
        if (allowedPhotoExts.indexOf(ext) === -1 || !file.type.startsWith('image/')) {
          rejected.push(file.name + ': invalid format (use JPG/PNG/WebP).');
          return;
        }
        if (file.size > maxPhotoBytes) {
          rejected.push(file.name + ': exceeds 3 MB limit.');
          return;
        }
        var isDupe = photoFiles.some(function (f) {
          return f.name === file.name && f.size === file.size;
        });
        if (!isDupe) photoFiles.push(file);
      });

      if (rejected.length > 0) {
        showToast('Skipped invalid file(s): ' + rejected.join(' | '), 'error');
      }
      if ((photoFiles.length + existingCount) >= maxFiles) {
        showToast('Maximum ' + maxFiles + ' photos allowed.', 'warning');
      }
      syncInputFiles();
      renderPreviews();
    });

    /* ── Sync at submit time ── */
    var mediaFormSync = photosInput.closest('form');
    if (mediaFormSync) {
      mediaFormSync.addEventListener('submit', syncInputFiles, true);
    }
    updateBadge();
  }

  /* ── 6b. Existing/pending gallery photos – toggle mark/undo removal ── */
  var existingWrap = document.getElementById('existingGalleryPreviews');
  if (existingWrap) {
    existingWrap.querySelectorAll('[data-remove-photo]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var filename = btn.getAttribute('data-remove-photo');
        var inputName = btn.getAttribute('data-remove-input') || 'remove_photos[]';
        var card = btn.closest('[data-gallery-card]') || btn.parentNode;
        var hiddenForm = card.closest('form');
        var marked = card.getAttribute('data-marked-remove') === '1';

        if (!marked) {
          card.setAttribute('data-marked-remove', '1');
          card.style.opacity = '0.35';
          card.style.outline = '2px dashed #dc3545';
          btn.title = 'Undo remove';
          btn.style.background = '#6c757d';
          btn.innerHTML = '&#8634;';
          if (hiddenForm) {
            var inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = inputName;
            inp.value = filename;
            inp.setAttribute('data-for-photo', filename);
            hiddenForm.appendChild(inp);
          }
        } else {
          card.removeAttribute('data-marked-remove');
          card.style.opacity = '1';
          card.style.outline = 'none';
          btn.title = 'Remove this photo';
          btn.style.background = '#dc3545';
          btn.innerHTML = '&times;';
          if (hiddenForm) {
            hiddenForm.querySelectorAll('input[name="' + inputName + '"]').forEach(function (el) {
              if (el.getAttribute('data-for-photo') === filename) el.remove();
            });
          }
        }

        if (typeof updateBadgeRef === 'function') updateBadgeRef();
      });
    });
  }



  /* ── 7. Single-file previews (cover, logo) ─────────────────── */
  function singlePreview(inputId, previewId) {
    var inp = document.getElementById(inputId);
    var wrap = document.getElementById(previewId);
    if (!inp || !wrap) return;
    inp.addEventListener('change', function () {
      wrap.innerHTML = '';
      var file = this.files[0];
      if (!file || !file.type.startsWith('image/')) return;
      var reader = new FileReader();
      reader.onload = function (e) {
        var img = document.createElement('img');
        img.src = e.target.result;
        img.className = 'img-thumbnail';
        img.style.maxHeight = '100px';
        wrap.appendChild(img);
      };
      reader.readAsDataURL(file);
    });
  }
  singlePreview('coverImageInput', 'coverPreview');
  singlePreview('logoImageInput', 'logoPreview');

  /* ── 8. Step 4 (Services & Media) – required-field validation ─
     Runs BEFORE the form submits. Shows toast popups for each
     missing required field so the user knows exactly what to fix.  */
  var mediaForm = document.querySelector('form[action*="step=4"]');
  if (mediaForm) {
    mediaForm.addEventListener('submit', function (e) {
      var missing = [];

      // Cover image: required unless data-uploaded="1"
      var coverInp = document.getElementById('coverImageInput');
      if (coverInp && coverInp.getAttribute('data-uploaded') !== '1' && (!coverInp.files || coverInp.files.length === 0)) {
        missing.push('Cover Image is required.');
      }

      // Logo / square photo: required unless data-uploaded="1"
      var logoInp = document.getElementById('logoImageInput');
      if (logoInp && logoInp.getAttribute('data-uploaded') !== '1' && (!logoInp.files || logoInp.files.length === 0)) {
        var logoLabel = (logoInp.getAttribute('data-label') || 'Logo / Artist Photo') + ' is required.';
        missing.push(logoLabel);
      }

      // Services: at least one non-empty service name (parlour only)
      var svcInputs = mediaForm.querySelectorAll('input[name="service_name[]"]');
      if (svcInputs.length > 0) {
        var hasService = Array.from(svcInputs).some(function (inp) { return inp.value.trim() !== ''; });
        if (!hasService) missing.push('Please add at least one service.');
      }

      // Work Photos Limit Enforcer at submission time
      var photosInput = document.getElementById('workPhotosInput');
      if (photosInput && photosInput.files.length > 0) {
        var maxFiles = parseInt(photosInput.getAttribute('data-max-files') || '5', 10);
        if (photosInput.files.length > maxFiles) {
          missing.push('Maximum ' + maxFiles + ' work photos allowed. You selected ' + photosInput.files.length + '.');
        }
      }

      if (missing.length > 0) {
        e.preventDefault();
        missing.forEach(function (msg) { showToast('Validation Error: ' + msg, 'error'); });
      }
    });
  }

  /* ── 9. Step 2 & 3 Generic validation ── */
  var stepForms = document.querySelectorAll('form[action*="step=2"], form[action*="step=3"]');
  stepForms.forEach(function (form) {
    form.addEventListener('submit', function (e) {
      var missing = [];
      var inputs = form.querySelectorAll('input[required], select[required], textarea[required]');

      inputs.forEach(function (inp) {
        if (!inp.value.trim()) {
          var fieldCol = inp.closest('.col-12, .col-md-3, .col-md-4, .col-md-5, .col-md-6, .col-md-8, .col-md-12') || inp.parentElement;
          var label = fieldCol ? fieldCol.querySelector('label') : null;
          var labelText = label ? label.textContent.replace('*', '').trim() : 'A required field';
          missing.push(labelText + ' is required.');
        }
      });

      var telInputs = form.querySelectorAll('input[type="tel"]');
      telInputs.forEach(function (inp) {
        if (inp.value.trim() && !/^[\d\+\-\s]+$/.test(inp.value.trim())) {
          missing.push('Please enter a valid phone number.');
        }
      });

      var emailInputs = form.querySelectorAll('input[type="email"]');
      emailInputs.forEach(function (inp) {
        if (inp.value.trim() && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(inp.value.trim())) {
          missing.push('Please enter a valid email address.');
        }
      });

      if (missing.length > 0) {
        e.preventDefault();
        // unique
        missing = missing.filter(function (value, index, self) {
          return self.indexOf(value) === index;
        });
        missing.forEach(function (msg) { showToast('Required: ' + msg, 'error'); });
      }
    });
  });

})();
