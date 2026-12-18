/**
 * Beautician Index – razorpay_checkout.js
 * Reads Razorpay options from data-* attributes on #rzpBtn so that
 * no inline <script> is needed in the page (Cloudflare WAF friendly).
 */
(function () {
    'use strict';

    var btn = document.getElementById('rzpBtn');
    if (!btn || typeof Razorpay === 'undefined') return;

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
            document.getElementById('s_order_id').value = response.razorpay_order_id;
            document.getElementById('s_payment_id').value = response.razorpay_payment_id;
            document.getElementById('s_signature').value = response.razorpay_signature;
            document.getElementById('successForm').submit();
        },

        modal: {
            ondismiss: function () {
                var notice = document.getElementById('rzpDismissNotice');
                if (notice) {
                    notice.classList.remove('d-none');
                }
            }
        }
    };

    var rzp = new Razorpay(options);

    btn.addEventListener('click', function (e) {
        e.preventDefault();
        rzp.open();
    });

    // Auto-open on page load
    window.addEventListener('load', function () {
        rzp.open();
    });

})();
