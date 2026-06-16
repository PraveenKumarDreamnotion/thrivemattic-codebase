jQuery(document).ready(function ($) {
    'use strict';

    var packages = {
        snapshot: { name: 'SEO Snapshot',    delivery: '24 hours' },
        sprint:   { name: 'SEO Sprint Pack', delivery: '48 hours' },
        launch:   { name: 'SEO Launch Kit',  delivery: '48\u201372 hours' }
    };

    var params = new URLSearchParams(window.location.search);
    var paymentId = params.get('payment_id') || '';
    var orderId   = params.get('order_id') || '';

    if (!paymentId && !orderId) {
        $('#si-loading').hide();
        $('#si-invalid').show();
        return;
    }

    // Fetch payment info from DB.
    $.ajax({
        url: seoIntakeData.ajax_url,
        type: 'POST',
        data: {
            action: 'get_seo_payment_info',
            nonce: seoIntakeData.nonce,
            payment_id: paymentId,
            order_id: orderId
        },
        success: function (res) {
            $('#si-loading').hide();

            if (!res.success) {
                $('#si-invalid').show();
                return;
            }

            var d = res.data;

            if (d.already_submitted) {
                $('#si-already').show();
                return;
            }

            var pkg = packages[d.selected_package] || packages.sprint;

            // Populate hidden fields.
            $('#si-payment-id').val(d.payment_id);
            $('#si-order-id').val(d.order_id);
            $('#si-package').val(d.selected_package);
            $('#si-name').val(d.name);
            $('#si-email-h').val(d.email);
            $('#si-phone-h').val(d.phone);
            $('#si-company-h').val(d.company);

            // Populate visible elements.
            $('#si-pkg-name').text(pkg.name);
            $('#si-pay-id').text(d.payment_id);
            $('#si-delivery-time').text(pkg.delivery);

            // Pre-fill delivery email and phone from payment data.
            $('#f-del-email').val(d.email);
            $('#f-del-phone').val(d.phone);

            // Pre-fill business name from company if available.
            if (d.company) {
                $('#f-business').val(d.company);
            }

            // Show form.
            $('#si-form-state').show();
        },
        error: function () {
            $('#si-loading').hide();
            $('#si-invalid').show();
        }
    });

    // Character counters.
    var charFields = [
        { input: 'f-description', counter: 'desc-count' },
        { input: 'f-usps', counter: 'usps-count' },
        { input: 'f-services-list', counter: 'services-count' },
        { input: 'f-topics', counter: 'topics-count' },
        { input: 'f-notes', counter: 'notes-count' }
    ];
    charFields.forEach(function (f) {
        var $el = $('#' + f.input);
        var $ct = $('#' + f.counter);
        if ($el.length && $ct.length) {
            $el.on('input', function () { $ct.text($el.val().length); });
        }
    });

    // Add competitor rows.
    var competitorCount = 3;
    $('#add-competitor-btn').on('click', function () {
        if (competitorCount >= 6) return;
        competitorCount++;
        $('#competitor-list').append(
            '<div class="si-url-row"><span class="url-label">' + competitorCount + '</span>' +
            '<input type="url" placeholder="https://competitor.com" class="competitor-url"></div>'
        );
        if (competitorCount >= 6) $(this).hide();
    });

    // Validation.
    // Helper: validate email format.
    function isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email);
    }

    // Helper: validate URL format.
    function isValidUrl(url) {
        try { new URL(url); return true; } catch (e) { return false; }
    }

    function validateForm() {
        var valid = true;
        var firstErr = null;
        var requiredIds = ['f-website', 'f-business', 'f-industry', 'f-service', 'f-usps', 'f-kw1', 'f-geo-primary', 'f-del-email'];

        requiredIds.forEach(function (id) {
            var $el = $('#' + id);
            var val = $el.val() || '';
            var fieldValid = true;

            if (!val.trim()) {
                fieldValid = false;
            } else if (id === 'f-del-email' && !isValidEmail(val.trim())) {
                fieldValid = false;
            } else if (id === 'f-website' && !isValidUrl(val.trim())) {
                fieldValid = false;
            }

            if (!fieldValid) {
                $el.addClass('error');
                valid = false;
                if (!firstErr) firstErr = $el;
                $el.one('input change', function () { $(this).removeClass('error'); });
            } else {
                $el.removeClass('error');
            }
        });

        // Validate competitor URLs (optional but must be valid URLs if filled).
        $('.competitor-url').each(function () {
            var val = $(this).val().trim();
            if (val && !isValidUrl(val)) {
                $(this).addClass('error');
                valid = false;
                if (!firstErr) firstErr = $(this);
                $(this).one('input', function () { $(this).removeClass('error'); });
            }
        });

        // Validate optional business email format if filled.
        var bizEmail = $('#f-biz-email').val() || '';
        if (bizEmail.trim() && !isValidEmail(bizEmail.trim())) {
            $('#f-biz-email').addClass('error');
            valid = false;
            if (!firstErr) firstErr = $('#f-biz-email');
            $('#f-biz-email').one('input', function () { $(this).removeClass('error'); });
        }

        // Validate GBP URL if filled.
        var gbpUrl = $('#f-gbp').val() || '';
        if (gbpUrl.trim() && !isValidUrl(gbpUrl.trim())) {
            $('#f-gbp').addClass('error');
            valid = false;
            if (!firstErr) firstErr = $('#f-gbp');
            $('#f-gbp').one('input', function () { $(this).removeClass('error'); });
        }

        if (!valid && firstErr) {
            $('html, body').animate({ scrollTop: firstErr.offset().top - 100 }, 400);
            firstErr.focus();
        }
        return valid;
    }

    // Form submission.
    $('#si-intake-form').on('submit', function (e) {
        e.preventDefault();
        if (!validateForm()) return;

        var $btn = $('#si-submit-btn');
        var origText = $btn.html();
        $btn.prop('disabled', true).text('Submitting...');

        var competitors = [];
        $('.competitor-url').each(function () {
            var v = $(this).val().trim();
            if (v) competitors.push(v);
        });

        var formData = {
            action:               'submit_seo_intake',
            nonce:                seoIntakeData.nonce,
            payment_id:           $('#si-payment-id').val(),
            order_id:             $('#si-order-id').val(),
            selected_package:     $('#si-package').val(),
            name:                 $('#si-name').val(),
            email:                $('#si-email-h').val(),
            phone:                $('#si-phone-h').val(),
            company:              $('#si-company-h').val(),
            website_url:          $('#f-website').val().trim(),
            cms_platform:         $('#f-cms').val(),
            gsc_access:           $('#f-gsc').val(),
            business_name:        $('#f-business').val().trim(),
            industry:             $('#f-industry').val(),
            primary_service:      $('#f-service').val().trim(),
            business_description: $('#f-description').val(),
            usps:                 $('#f-usps').val().trim(),
            brand_name:           $('#f-brandname').val().trim(),
            existing_blog:        $('#f-existing-blog').val(),
            business_address:     $('#f-address').val().trim(),
            business_phone:       $('#f-biz-phone').val().trim(),
            business_email:       $('#f-biz-email').val().trim(),
            business_hours:       $('#f-hours').val(),
            gbp_url:              $('#f-gbp').val().trim(),
            keyword_1:            $('#f-kw1').val().trim(),
            keyword_2:            $('#f-kw2').val().trim(),
            keyword_3:            $('#f-kw3').val().trim(),
            keyword_4:            $('#f-kw4').val().trim(),
            keyword_5:            $('#f-kw5').val().trim(),
            geo_primary:          $('#f-geo-primary').val().trim(),
            geo_secondary:        $('#f-geo-secondary').val().trim(),
            target_country:       $('#f-country').val(),
            target_language:      $('#f-language').val(),
            competitors:          competitors.join('\n'),
            services_list:        $('#f-services-list').val(),
            content_tone:         $('#f-tone').val(),
            target_audience:      $('#f-audience').val(),
            social_profiles:      $('#f-socials').val().trim(),
            requested_topics:     $('#f-topics').val(),
            delivery_email:       $('#f-del-email').val().trim(),
            delivery_phone:       $('#f-del-phone').val().trim(),
            notes:                $('#f-notes').val()
        };

        $.ajax({
            url: seoIntakeData.ajax_url,
            type: 'POST',
            data: formData,
            success: function (res) {
                if (res.success) {
                    showConfirmation(formData);
                } else {
                    alert('Error: ' + (res.data.message || 'Submission failed.'));
                    $btn.prop('disabled', false).html(origText);
                }
            },
            error: function () {
                alert('Network error. Please try again.');
                $btn.prop('disabled', false).html(origText);
            }
        });
    });

    function showConfirmation(data) {
        var pkg = packages[data.selected_package] || packages.sprint;
        $('#si-form-state').hide();
        $('#c-plan').text(pkg.name);
        $('#c-website').text(data.website_url);
        $('#c-keyword').text(data.keyword_1);
        $('#c-email').text(data.delivery_email);
        $('#c-delivery').text(pkg.delivery);
        $('#si-confirm-state').addClass('active');
        $('html, body').animate({ scrollTop: 0 }, 300);
    }

    // Security: sanitize text inputs on blur to strip HTML tags (defense-in-depth).
    $("#si-intake-form").on("blur", "input[type=text], input[type=tel], input[type=email], input[type=url], textarea", function () {
        var val = $(this).val();
        if (val) {
            $(this).val(val.replace(/<[^>]*>/g, "").trim());
        }
    });

});
