/**
 * Beautician Index – upload-validate.js
 * Client-side file validation with toast popups.
 * Validates size, extension, and type before form submission.
 * Works on: wizard (add_listing), dashboard edit, admin edit.
 */
(function () {
    'use strict';

    /* ══════════════════════════════════════════════════════════
       TOAST SYSTEM
    ══════════════════════════════════════════════════════════ */
    var toastContainer = null;

    function ensureToastContainer() {
        if (toastContainer) return;
        toastContainer = document.createElement('div');
        toastContainer.id = 'bi-upload-toasts';
        toastContainer.style.cssText = [
            'position:fixed',
            'top:16px',
            'right:16px',
            'z-index:9999',
            'display:flex',
            'flex-direction:column',
            'gap:10px',
            'pointer-events:none',
            'max-width:360px',
            'width:calc(100% - 32px)',
        ].join(';');
        document.body.appendChild(toastContainer);
    }

    /**
     * @param {string} message
     * @param {'error'|'warning'|'success'} type
     */
    function showToast(message, type) {
        ensureToastContainer();
        type = type || 'error';

        var colors = {
            error: { bg: '#dc3545', icon: '✕' },
            warning: { bg: '#e6a817', icon: '⚠' },
            success: { bg: '#28a745', icon: '✓' },
        };
        var c = colors[type] || colors.error;

        var toast = document.createElement('div');
        toast.style.cssText = [
            'background:' + c.bg,
            'color:#fff',
            'border-radius:10px',
            'padding:12px 16px',
            'font-size:.9rem',
            'font-weight:600',
            'line-height:1.4',
            'box-shadow:0 6px 20px rgba(0,0,0,.25)',
            'display:flex',
            'align-items:flex-start',
            'gap:10px',
            'pointer-events:auto',
            'opacity:0',
            'transition:opacity .25s',
        ].join(';');

        var icon = document.createElement('span');
        icon.textContent = c.icon;
        icon.style.cssText = 'font-size:1.1rem;flex-shrink:0;margin-top:1px';

        var txt = document.createElement('span');
        txt.textContent = String(message == null ? '' : message);

        var closeBtn = document.createElement('button');
        closeBtn.textContent = '×';
        closeBtn.style.cssText = [
            'margin-left:auto',
            'background:none',
            'border:none',
            'color:#fff',
            'font-size:1.2rem',
            'line-height:1',
            'cursor:pointer',
            'padding:0',
            'flex-shrink:0',
        ].join(';');
        closeBtn.onclick = function () { dismiss(toast); };

        toast.appendChild(icon);
        toast.appendChild(txt);
        toast.appendChild(closeBtn);
        toastContainer.appendChild(toast);

        // Fade in
        requestAnimationFrame(function () {
            toast.style.opacity = '1';
        });

        // Auto-dismiss after 6 s
        var timer = setTimeout(function () { dismiss(toast); }, 6000);
        toast._timer = timer;

        function dismiss(el) {
            clearTimeout(el._timer);
            el.style.opacity = '0';
            setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 300);
        }

        return toast;
    }

    /* ══════════════════════════════════════════════════════════
       FILE VALIDATION RULES
    ══════════════════════════════════════════════════════════ */
    var RULES = {
        // name attr  →  { maxMB, exts, label }
        'listing_image': { maxMB: 5, exts: ['jpg', 'jpeg', 'png', 'webp'], label: 'Cover Image' },
        'cover_image': { maxMB: 5, exts: ['jpg', 'jpeg', 'png', 'webp'], label: 'Cover Image' },
        'logo_image': { maxMB: 5, exts: ['jpg', 'jpeg', 'png', 'webp'], label: 'Logo / Photo' },
        'work_photos': { maxMB: 3, exts: ['jpg', 'jpeg', 'png', 'webp'], label: 'Work Photo' },
        'work_video': { maxMB: 20, exts: ['mp4', 'mov', 'avi', 'webm'], label: 'Video' },
        'listing_video': { maxMB: 20, exts: ['mp4', 'mov', 'avi', 'webm'], label: 'Video' },
    };

    /**
     * Validate a FileList against rules.
     * @returns {string[]} Array of error messages (empty = all ok)
     */
    function validateFiles(fileList, rule) {
        var errors = [];
        var maxBytes = rule.maxMB * 1024 * 1024;
        Array.from(fileList).forEach(function (file, idx) {
            var ext = (file.name.split('.').pop() || '').toLowerCase();
            if (rule.exts.indexOf(ext) === -1) {
                errors.push(rule.label + ' #' + (idx + 1) + ': extension .' + ext + ' is not allowed. Use: ' + rule.exts.join(', '));
            }
            if (file.size > maxBytes) {
                var sizeMB = (file.size / 1048576).toFixed(1);
                errors.push(rule.label + ' #' + (idx + 1) + ': file is ' + sizeMB + ' MB — must be under ' + rule.maxMB + ' MB.');
            }
        });
        return errors;
    }

    /* ══════════════════════════════════════════════════════════
       ATTACH CHANGE LISTENERS TO ALL FILE INPUTS
    ══════════════════════════════════════════════════════════ */
    function attachValidation(input) {
        var nameAttr = input.getAttribute('name') || '';
        // strip [] and fallback
        var key = nameAttr.replace('[]', '');
        var rule = RULES[key];
        if (!rule) return;

        input.addEventListener('change', function () {
            var errs = validateFiles(this.files, rule);
            if (errs.length > 0) {
                showToast('Upload Blocked: ' + errs.join(' | '), 'error');
                this.value = '';   // clear the input
            } else if (this.files.length > 0) {
                var totalMB = Array.from(this.files).reduce(function (s, f) { return s + f.size; }, 0) / 1048576;
                showToast(rule.label + ' selected (' + totalMB.toFixed(1) + ' MB) ✓', 'success');
            }
        });
    }

    // Run on existing inputs
    document.querySelectorAll('input[type="file"]').forEach(attachValidation);

    // Also watch for dynamically added inputs (MediaObserver)
    if (window.MutationObserver) {
        new MutationObserver(function (mutations) {
            mutations.forEach(function (m) {
                m.addedNodes.forEach(function (node) {
                    if (node.nodeType !== 1) return;
                    if (node.tagName === 'INPUT' && node.type === 'file') attachValidation(node);
                    node.querySelectorAll && node.querySelectorAll('input[type="file"]').forEach(attachValidation);
                });
            });
        }).observe(document.body, { childList: true, subtree: true });
    }

    /* ══════════════════════════════════════════════════════════
       FORM SUBMIT GUARD
       Block submit if any file input has files that fail rules.
    ══════════════════════════════════════════════════════════ */
    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var hasError = false;
            form.querySelectorAll('input[type="file"]').forEach(function (inp) {
                if (!inp.files || inp.files.length === 0) return;
                var key = (inp.getAttribute('name') || '').replace('[]', '');
                var rule = RULES[key];
                if (!rule) return;
                var errs = validateFiles(inp.files, rule);
                if (errs.length > 0) {
                    showToast('Cannot submit — fix uploads first: ' + errs.join(' | '), 'error');
                    hasError = true;
                }
            });
            if (hasError) e.preventDefault();
        });
    });

    /* ══════════════════════════════════════════════════════════
       EXPOSE GLOBALLY (so inline handlers can show toasts)
    ══════════════════════════════════════════════════════════ */
    window.biShowToast = showToast;

})();
