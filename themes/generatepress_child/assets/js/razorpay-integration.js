jQuery(document).ready(function($) {
    // Add this new function to get URL parameters
    function getUrlParameter(name) {
        name = name.replace(/[\[]/, '\\[').replace(/[\]]/, '\\]');
        var regex = new RegExp('[\\?&]' + name + '=([^&#]*)');
        var results = regex.exec(location.search);
        
        if (results === null) {
            return '';
        }

        try {
            // First decode the URL parameter
            const encodedValue = decodeURIComponent(results[1].replace(/\+/g, ' '));
            
            // Remove any whitespace that might have been added
            const trimmedValue = encodedValue.trim();
            
            // Add padding if needed
            let paddedValue = trimmedValue;
            while (paddedValue.length % 4) {
                paddedValue += '=';
            }
            
            // Decode base64
            const decodedValue = atob(paddedValue);
            
            // Additional URL decode for email addresses
            const finalValue = name === 'ue' ? decodeURIComponent(decodedValue) : decodedValue;
            
            // For debugging
            console.log('Parameter:', name);
            console.log('Encoded:', encodedValue);
            console.log('Decoded:', finalValue);
            
            return finalValue;
        } catch (e) {
            console.warn('Failed to decode parameter:', name, e);
            return '';
        }
    }

    // Pre-fill form fields if URL parameters exist
    const userEmail = getUrlParameter('ue');
    const propertyName = getUrlParameter('up');

    console.log('Initial values from URL:', { email: userEmail, propertyName }); // Debug log

    // Function to update form fields
    function updateFormFields(email, property) {
        // Update email field
        if (email) {
            $('#email')
                .val(email)
                .prop('readonly', true);
            console.log('Email field updated with:', email);
        }

        // Update property name field
        if (property) {
            $('#property_name')
                .val(property)
                .prop('readonly', true)
                .css('background', '#ffffff');
            console.log('Property name field updated with:', property);
        }
    }

    // Set initial values from URL parameters
    updateFormFields(userEmail, propertyName);

    const priceList = {
        seo_analysis: {
            monthly: 999,
            yearly: 9990
        },
        competitor_analysis: {
            monthly: 1499,
            yearly: 14990
        },
        prompt_optimizer: {
            monthly: 799,
            yearly: 7990
        },
        image_alt: {
            monthly: 499,
            yearly: 4990
        },
        automated_ga4: {
            monthly: 499,
            yearly: 4990
        }
    };

    // Add modal styles
    const modalStyles = `
        <style>
            .upgrade-form-container {
                display: none; /* Hide the form container by default */
            }
            
            .upgrade-modal {
                display: none;
                position: fixed;
                z-index: 1000;
                left: 0;
                top: 0;
                width: 100%;
                height: 100%;
                background-color: rgba(0,0,0,0.5);
            }
            
            .upgrade-modal-content {
                background-color: #fefefe;
    margin: 4% auto;
    padding: 10px 20px;
                border-radius: 8px;
                width: 90%;
                max-width: 600px;
                position: relative;
            }
            
            .close-modal {
                position: absolute;
                right: 20px;
                top: 10px;
                font-size: 28px;
                font-weight: bold;
                cursor: pointer;
            }
            
            .close-modal:hover {
                color: #666;
            }
            
            .payment-message {
                text-align: center;
                padding: 30px;
            }
            
            .payment-message.success {
                color: #155724;
            }
            
            .payment-message.error {
                color: #721c24;
            }
            
            .payment-message h3 {
                margin-bottom: 15px;
                font-size: 24px;
            }
            
            .payment-message p {
                margin-bottom: 20px;
                font-size: 16px;
                line-height: 1.5;
            }
            
            .close-modal-button {
                background: #7E57C2;
                color: white;
                border: none;
                padding: 12px 24px;
                border-radius: 4px;
                font-size: 16px;
                font-weight: 500;
                cursor: pointer;
                transition: background 0.3s ease;
            }
            
            .close-modal-button:hover {
                background: #6A48B0;
            }
        </style>
    `;
    $('head').append(modalStyles);

    // Create and append modal HTML
    const modalHtml = `
        <div id="upgrade-modal" class="upgrade-modal">
            <div class="upgrade-modal-content">
                <span class="close-modal">&times;</span>
                <div id="upgrade-form-container"></div>
            </div>
        </div>
    `;
    $('body').append(modalHtml);

    // Handle upgrade button click
    $('.upgrade-button').on('click', function(e) {
        e.preventDefault();
        
        // Get and decode URL parameters right when button is clicked
        const userEmail = getUrlParameter('ue');
        const propertyName = getUrlParameter('up');
        
        console.log('Button clicked - Decoded values:', {
            email: userEmail,
            propertyName: propertyName
        });

        const tool = $(this).data('tool') || 'automated_ga4';
        
        // Move the form to modal
        $('#upgrade-form-container').html($('#upgrade-form'));
        $('.upgrade-form-container').show();
        
        // Set form field values
        $('#email').val(userEmail).prop('readonly', true);
        $('#property_name')
            .val(propertyName)
            .prop('readonly', true)
            .css('background', '#ffffff');
            
        console.log('Form fields updated:', {
            email: $('#email').val(),
            propertyName: $('#property_name').val()
        });
        
        // Set the tool value
        $('#tool').val(tool);
        
        // Show property name field
        const $propertyNameGroup = $('#property_name').closest('.form-group');
        $propertyNameGroup.show();
        
        if (tool === 'automated_ga4') {
            $('#property_name').prop('required', true);
            toggleGa4Message();
        }
        
        updateAmount();
        $('#upgrade-modal').fadeIn();
    });

    // Close modal when clicking the close button or outside the modal
    $('.close-modal, .upgrade-modal').on('click', function(e) {
        if (e.target === this) {
            $('#upgrade-modal').fadeOut();
        }
    });

    function updateAmount() {
        const tool = $('#tool').val();
        const period = $('#subscription_period').val();
        
        if (tool && period && priceList[tool] && priceList[tool][period]) {
            $('#total-amount').text('₹' + priceList[tool][period]);
        } else {
            $('#total-amount').text('₹0');
        }
    }

    $('#tool, #subscription_period').on('change', updateAmount);

    // Add this message HTML after the property name field instead of the tool field
    $('#property_name').after(`
        <div id="ga4-message" class="form-message" style="display: none; color: #721c24; background-color: #f8d7da; border: 1px solid #f5c6cb; padding: 10px; margin: 10px 0; border-radius: 4px;">
            Please generate a GA4 report first at <a href="https://thrivemattic.com/ai-tools/automated-ga4-reports/" target="_blank">Automated GA4 Reports</a> before upgrading.
        </div>
    `);

    // Only check property name value
    function toggleGa4Message() {
        const $ga4Message = $('#ga4-message');
        const currentPropertyName = $('#property_name').val();
        
        console.log('Checking property name in toggleGa4Message:', currentPropertyName);
        
        if (!currentPropertyName || currentPropertyName.trim() === '') {
            $ga4Message.slideDown();
            console.log('GA4 Message Displayed - Property Name is empty');
        } else {
            $ga4Message.slideUp();
            console.log('GA4 Message Hidden - Property Name has value:', currentPropertyName);
        }
    }

    // Update form submission handler
    $('#upgrade-form').on('submit', function(e) {
        e.preventDefault();
        
        const propertyName = $('#property_name').val();
        console.log('Form submission - Property Name value:', propertyName);
        
        if (!propertyName || propertyName.trim() === '') {
            $('#ga4-message').slideDown();
            console.log('GA4 Message Displayed - Form Submission Blocked - Property Name is empty');
            $('html, body').animate({
                scrollTop: $('#property_name').offset().top - 100
            }, 500);
            return;
        }

        const period = $('#subscription_period').val();
        const selectedTool = $('#tool').val();

        if (!period) {
            alert('Please select a subscription period');
            return;
        }

        // Show loading state
        const $submitButton = $(this).find('button[type="submit"]');
        const originalButtonText = $submitButton.text();
        $submitButton.prop('disabled', true).text('Processing...');

        // First create an order
        $.ajax({
            url: razorpay_data.ajax_url,
            type: 'POST',
            data: {
                action: 'create_razorpay_order',
                period: period,
                email: $('#email').val(),
                full_name: $('#full_name').val(),
                property_name: $('#property_name').val(),
                nonce: razorpay_data.nonce
            },
            success: function(response) {
                if (response.success) {
                    const options = {
                        key: razorpay_data.key_id,
                        name: razorpay_data.company_name,
                        description: razorpay_data.description,
                        order_id: response.data.order_id,
                        amount: response.data.amount,
                        currency: razorpay_data.currency,
                        handler: function(response) {
                            handlePaymentSuccess(response);
                        },
                        modal: {
                            ondismiss: function() {
                                $submitButton.prop('disabled', false).text(originalButtonText);
                            }
                        },
                        prefill: {
                            name: $('#full_name').val(),
                            email: $('#email').val()
                        },
                        theme: {
                            color: "#7E57C2"
                        }
                    };

                    const rzp = new Razorpay(options);
                    rzp.open();
                } else {
                    alert('Failed to create order: ' + (response.data.message || 'Unknown error'));
                    $submitButton.prop('disabled', false).text(originalButtonText);
                }
            },
            error: function(xhr, status, error) {
                console.error('Order creation failed:', error);
                alert('Failed to create order. Please try again.');
                $submitButton.prop('disabled', false).text(originalButtonText);
            }
        });
    });

    function handlePaymentSuccess(response) {
        $.ajax({
            url: razorpay_data.ajax_url,
            type: 'POST',
            data: {
                action: 'verify_razorpay_subscription',
                payment_id: response.razorpay_payment_id,
                order_id: response.razorpay_order_id,
                signature: response.razorpay_signature,
                email: $('#email').val(),
                full_name: $('#full_name').val(),
                property_name: $('#property_name').val(),
                period: $('#subscription_period').val(),
                nonce: razorpay_data.nonce
            },
            success: function(response) {
                // Hide the form
                $('#upgrade-form').hide();
                
                if (response.success) {
                    // Show success message in modal
                    $('#upgrade-form-container').html(`
                        <div class="payment-message success">
                            <h3>Payment Successful! 🎉</h3>
                            <p>Thank you for your subscription. You will receive a confirmation email shortly.</p>
                            <button class="close-modal-button">Close</button>
                        </div>
                    `);
                } else {
                    // Show error message in modal
                    $('#upgrade-form-container').html(`
                        <div class="payment-message error">
                            <h3>Payment Verification Failed</h3>
                            <p>${response.data.message || 'An error occurred during payment verification.'}</p>
                            <button class="close-modal-button">Close</button>
                        </div>
                    `);
                }
                
                // Handle the new close button
                $('.close-modal-button').on('click', function() {
                    $('#upgrade-modal').fadeOut();
                    location.reload(); // Reload the page when closed
                });
            },
            error: function(xhr, status, error) {
                // Show error message in modal
                $('#upgrade-form').hide();
                $('#upgrade-form-container').html(`
                    <div class="payment-message error">
                        <h3>Payment Verification Failed</h3>
                        <p>An error occurred during payment verification. Please contact support.</p>
                        <button class="close-modal-button">Close</button>
                    </div>
                `);
                
                // Handle the new close button
                $('.close-modal-button').on('click', function() {
                    $('#upgrade-modal').fadeOut();
                    location.reload(); // Reload the page when closed
                });
            }
        });
    }

    // Update amount display based on period selection
    $('#subscription_period').on('change', function() {
        const period = $(this).val();
        const amount = period === 'yearly' ? '₹4,990/year' : '₹499/month';
        $('#total-amount').text(amount);
    });
}); 