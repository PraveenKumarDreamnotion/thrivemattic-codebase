jQuery(document).ready(function ($) {
    'use strict';

    // Package definitions.
    var packages = {
        snapshot: { name: 'SEO Snapshot',    price: 9999,  priceFormatted: '₹9,999',  desc: 'Quick SEO health check for your website.' },
        sprint:   { name: 'SEO Sprint Pack', price: 19999, priceFormatted: '₹19,999', desc: 'Complete SEO audit + content strategy + keyword research.' },
        launch:   { name: 'SEO Launch Kit',  price: 49999, priceFormatted: '₹49,999', desc: 'Full SEO launch: audit, content, keywords, landing pages & schema.' }
    };

    // Read package from URL param.
    var urlParams = new URLSearchParams(window.location.search);
    var packageKey = urlParams.get('package') || '';
    var selectedPkg = packages[packageKey] || null;

    if (!selectedPkg) {
        // Invalid or missing package — show error.
        $('#seo-pay-form-state').hide();
        $('#seo-pay-invalid').show();
        return;
    }

    // Populate package details.
    $('#seo-pay-package').val(packageKey);
    $('#seo-pay-pkg-name').text(selectedPkg.name);
    $('#seo-pay-pkg-desc').text(selectedPkg.desc);
    $('#seo-pay-pkg-price').text(selectedPkg.priceFormatted);
    $('#seo-pay-total').text(selectedPkg.priceFormatted);

    // Form validation.
    function validateForm() {
        var valid = true;
        var firstError = null;

        var fields = [
            { id: '#seo-pay-name',  check: function (v) { return v.trim().length >= 2; } },
            { id: '#seo-pay-email', check: function (v) { return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v); } },
            { id: '#seo-pay-phone', check: function (v) { return v.trim().length >= 10; } }
        ];

        fields.forEach(function (f) {
            var $el = $(f.id);
            var val = $el.val() || '';
            if (!f.check(val)) {
                $el.addClass('error');
                valid = false;
                if (!firstError) firstError = $el;
                $el.one('input', function () { $(this).removeClass('error'); });
            } else {
                $el.removeClass('error');
            }
        });

        if (!valid && firstError) {
            $('html, body').animate({ scrollTop: firstError.offset().top - 100 }, 400);
            firstError.focus();
        }

        return valid;
    }

    // Form submission.
    $('#seo-payment-form').on('submit', function (e) {
        e.preventDefault();

        if (!validateForm()) return;

        var $btn = $('#seo-pay-submit-btn');
        var originalText = $btn.html();
        $btn.prop('disabled', true).text('Creating order...');

        var formData = {
            action:  'create_seo_razorpay_order',
            nonce:   seoPaymentData.nonce,
            name:    $('#seo-pay-name').val().trim(),
            email:   $('#seo-pay-email').val().trim(),
            phone:   $('#seo-pay-phone').val().trim(),
            company: $('#seo-pay-company').val().trim(),
            package: packageKey
        };

        $.ajax({
            url:  seoPaymentData.ajax_url,
            type: 'POST',
            data: formData,
            success: function (response) {
                if (response.success) {
                    openRazorpay(response.data.order_id, response.data.amount, $btn, originalText);
                } else {
                    alert('Error: ' + (response.data.message || 'Failed to create order.'));
                    $btn.prop('disabled', false).html(originalText);
                }
            },
            error: function () {
                alert('Network error. Please check your connection and try again.');
                $btn.prop('disabled', false).html(originalText);
            }
        });
    });

    // Open Razorpay checkout.
    function openRazorpay(orderId, amount, $btn, originalText) {
        var options = {
            key:         seoPaymentData.key_id,
            amount:      amount,
            currency:    seoPaymentData.currency,
            name:        seoPaymentData.company_name,
            description: selectedPkg.name + ' — Thrivemattic',
            image:       seoPaymentData.logo_url,
            order_id:    orderId,
            handler:     function (response) {
                $btn.text('Verifying payment...');
                verifyPayment(response, $btn, originalText);
            },
            prefill: {
                name:    $('#seo-pay-name').val().trim(),
                email:   $('#seo-pay-email').val().trim(),
                contact: $('#seo-pay-phone').val().trim()
            },
            theme: {
                color: '#7F8100'
            },
            modal: {
                ondismiss: function () {
                    $btn.prop('disabled', false).html(originalText);
                }
            }
        };

        var rzp = new Razorpay(options);
        rzp.on('payment.failed', function (response) {
            showError('Payment failed: ' + (response.error.description || 'Unknown error'));
            $btn.prop('disabled', false).html(originalText);
        });
        rzp.open();
    }

    // Verify payment on server.
    function verifyPayment(rzpResponse, $btn, originalText) {
        $.ajax({
            url:  seoPaymentData.ajax_url,
            type: 'POST',
            data: {
                action:     'verify_seo_razorpay_payment',
                nonce:      seoPaymentData.nonce,
                payment_id: rzpResponse.razorpay_payment_id,
                order_id:   rzpResponse.razorpay_order_id,
                signature:  rzpResponse.razorpay_signature
            },
            success: function (response) {
                if (response.success) {
                    showSuccess(rzpResponse.razorpay_payment_id);
                } else {
                    showError(response.data.message || 'Payment verification failed.');
                    $btn.prop('disabled', false).html(originalText);
                }
            },
            error: function () {
                showError('Network error during verification. Your payment may have been processed — please contact support with your payment ID: ' + rzpResponse.razorpay_payment_id);
                $btn.prop('disabled', false).html(originalText);
            }
        });
    }

    // Redirect to intake form after successful payment.
    function showSuccess(paymentId) {
        // Redirect to intake page with payment_id for pre-filling.
        var intakeUrl = '/seo-intake/?payment_id=' + encodeURIComponent(paymentId);
        window.location.href = intakeUrl;
    }

    // Show error screen.
    function showError(message) {
        $('#seo-pay-form-state').hide();
        $('#seo-pay-error-msg').text(message);
        $('#seo-pay-error').addClass('active');
        $('html, body').animate({ scrollTop: 0 }, 300);
    }

    // Security: strip HTML tags from text inputs on blur (defense-in-depth).
    $("#seo-payment-form input[type=text], #seo-payment-form input[type=tel]").on("blur", function () {
        var val = $(this).val();
        if (val) {
            $(this).val(val.replace(/<[^>]*>/g, "").trim());
        }
    });

    // Sanitize phone to digits, spaces, hyphens, plus, and parens only.
    $("#seo-pay-phone").on("blur", function () {
        var val = $(this).val();
        if (val) {
            $(this).val(val.replace(/[^0-9+\-() ]/g, "").trim());
        }
    });

});
