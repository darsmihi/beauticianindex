/**
 * Beautician Index – razorpay_checkout.js
 * Reads Razorpay options from data-* attributes on #rzpBtn so that
 * no inline <script> is needed in the page (Cloudflare WAF friendly).
 * Handles dropped internet, CDN load failure, and payment.failed retries cleanly.
 */
(function () {
    'use strict';

    var btn = document.getElementById('rzpBtn');
    if (!btn) return;

    var cancelBtn   = document.getElementById('cancelPayBtn');
    var dismissBox  = document.getElementById('rzpDismissNotice');
    var failBox     = document.getElementById('rzpFailNotice');
    var offlineBox  = document.getElementById('rzpOfflineNotice');
    var offlineMsg  = document.getElementById('rzpOfflineMsg');
    var verifyBox   = document.getElementById('rzpVerifyingNotice');

    if (typeof Razorpay === 'undefined') {
        if (offlineBox) offlineBox.classList.remove('d-none');
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            if (offlineBox) offlineBox.classList.remove('d-none');
            window.location.reload();
        });
        return;
    }

    var lastFailReason = '';
    var submitted = false;

    var options = {
        key: btn.getAttribute('data-key'),
        amount: parseInt(btn.getAttribute('data-amount'), 10),
        currency: btn.getAttribute('data-currency') || 'INR',
        name: btn.getAttribute('data-name'),
        description: btn.getAttribute('data-description') || 'Business Listing Fee',
        order_id: btn.getAttribute('data-order-id'),
        prefill: {},
        theme: { color: '#F59E0B' },

        handler: function (response) {
            if (submitted) return;
            submitted = true;
            btn.disabled = true;
            if (cancelBtn) cancelBtn.disabled = true;
            if (dismissBox) dismissBox.classList.add('d-none');
            if (failBox) failBox.classList.add('d-none');
            if (verifyBox) verifyBox.classList.remove('d-none');

            document.getElementById('s_order_id').value = response.razorpay_order_id;
            document.getElementById('s_payment_id').value = response.razorpay_payment_id;
            document.getElementById('s_signature').value = response.razorpay_signature;

            if (navigator.onLine === false) {
                if (offlineMsg) offlineMsg.textContent = 'Payment captured, waiting for internet to reconnect so we can activate your listing…';
                if (offlineBox) offlineBox.classList.remove('d-none');
                window.addEventListener('online', function () {
                    document.getElementById('successForm').submit();
                }, { once: true });
                return;
            }
            document.getElementById('successForm').submit();
        },

        modal: {
            ondismiss: function () {
                if (submitted) return;
                if (lastFailReason) {
                    if (failBox) {
                        failBox.textContent = 'Payment did not go through: ' + lastFailReason + ' You can safely click Pay Securely below to retry.';
                        failBox.classList.remove('d-none');
                    }
                    if (dismissBox) dismissBox.classList.add('d-none');
                } else if (dismissBox) {
                    dismissBox.classList.remove('d-none');
                }
            }
        }
    };

    var rzp = new Razorpay(options);
    rzp.on('payment.failed', function (resp) {
        lastFailReason = (resp && resp.error && (resp.error.description || resp.error.reason)) || '';
    });

    function openCheckout() {
        if (submitted) return;
        if (navigator.onLine === false) {
            if (offlineMsg) offlineMsg.textContent = 'You appear to be offline. Reconnect to the internet and tap Pay Securely again — your link stays valid.';
            if (offlineBox) offlineBox.classList.remove('d-none');
            return;
        }
        if (offlineBox) offlineBox.classList.add('d-none');
        lastFailReason = '';
        rzp.open();
    }

    btn.addEventListener('click', function (e) {
        e.preventDefault();
        openCheckout();
    });

    // Auto-open on page load when online
    window.addEventListener('load', function () {
        if (navigator.onLine !== false) {
            rzp.open();
        } else if (offlineBox) {
            offlineBox.classList.remove('d-none');
        }
    });

})();
