jQuery(document).ready(function($) {
    $('#tm-subscribe-form').on('submit', function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var $message = $form.find('.tm-form-message');
        var email = $form.find('input[name="subscriber_email"]').val();
        
        // Execute reCAPTCHA v3
        grecaptcha.ready(function() {
            grecaptcha.execute('6LfLeuQqAAAAAKdfP8UWONW7nTHOXnhpTnfBF3sO', {action: 'submit'}).then(function(token) {
                // Add token to form
                $form.find('#recaptcha_response').val(token);
                
                // Submit the form
                $.ajax({
                    url: tm_newsletter_vars.ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'tm_subscribe_to_newsletter',
                        subscriber_email: email,
                        nonce: tm_newsletter_vars.nonce,
                        recaptcha_response: token
                    },
                    beforeSend: function() {
                        $form.find('button').prop('disabled', true);
                        $message.removeClass('success error').text('Subscribing...');
                    },
                    success: function(response) {
                        if (response.success) {
                            $message.addClass('success').text('Thank you for subscribing!');
                            $form[0].reset();
                        } else {
                            $message.addClass('error').text(response.data);
                        }
                    },
                    error: function() {
                        $message.addClass('error').text('An error occurred. Please try again.');
                    },
                    complete: function() {
                        $form.find('button').prop('disabled', false);
                    }
                });
            });
        });
    });
}); 