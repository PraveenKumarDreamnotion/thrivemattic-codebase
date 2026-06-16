jQuery(document).ready(function($) {
    // Initialize generation counter in session storage if not exists
    if (!sessionStorage.getItem('aiTitleMetaGenerations')) {
        sessionStorage.setItem('aiTitleMetaGenerations', '0');
    }

    // Create and append the popup HTML if it doesn't exist
    if (!$('#ai-title-meta-demo-form-ai-limit-popup').length) {
        $('body').append(`
            <div id="ai-title-meta-demo-form-ai-limit-popup" class="ai-limit-popup">
                <div class="ai-limit-popup-content">
                    <span class="ai-limit-close">&times;</span>
                    <h3>Need More Generations?</h3>
                    <form id="ai-title-meta-demo-form-ai-limit-form">
                        <input type="hidden" name="Tool" value="AI Meta Title">
                        <div class="ai-limit-form-group">
                            <input type="text" id="ai-title-meta-demo-form-ai-limit-name" name="name" placeholder="Your Name" required>
                        </div>
                        <div class="ai-limit-form-group">
                            <input type="email" id="ai-title-meta-demo-form-ai-limit-email" name="email" placeholder="Your Email" required>
                        </div>
                        <div class="ai-limit-form-group">
                            <input type="url" id="ai-title-meta-demo-form-ai-limit-website" name="website" placeholder="Your Website URL" required>
                        </div>
                        <button type="submit" class="ai-limit-form-submit">I Need More</button>
                    </form>
                </div>
            </div>
        `);

        // Handle popup close button
        $('.ai-limit-close').on('click', function() {
            $('#ai-title-meta-demo-form-ai-limit-popup').removeClass('show').hide();
        });

        // Handle form submission
        $('#ai-title-meta-demo-form-ai-limit-form').on('submit', function(e) {
            e.preventDefault();
            
            const $form = $(this);
            const $submitButton = $form.find('button[type="submit"]');
            const formData = {
                action: 'ai_title_meta_submit_lead',
                nonce: ai_title_meta_ajax.nonce,
                name: $('#ai-title-meta-demo-form-ai-limit-name').val(),
                email: $('#ai-title-meta-demo-form-ai-limit-email').val(),
                website: $('#ai-title-meta-demo-form-ai-limit-website').val()
            };

            // Disable submit button
            $submitButton.prop('disabled', true).text('Submitting...');

            // Send AJAX request
            $.ajax({
                url: ai_title_meta_ajax.ajax_url,
                type: 'POST',
                data: formData,
                success: function(response) {
                    if (response.success) {
                        $('#ai-title-meta-demo-form-ai-limit-popup').removeClass('show').hide();
                        alert(response.data.message);
                        
                        // Reset form
                        $form[0].reset();
                    } else {
                        alert(response.data.message || 'An error occurred. Please try again.');
                    }
                },
                error: function() {
                    alert('An error occurred. Please try again.');
                },
                complete: function() {
                    $submitButton.prop('disabled', false).text('I Need More');
                }
            });
        });
    }

    $('#ai-title-meta-demo-form').on('submit', function(e) {
        e.preventDefault();
        
        // Check generation limit
        const generations = parseInt(sessionStorage.getItem('aiTitleMetaGenerations'));
        if (generations >= 3) {
            $('#ai-title-meta-demo-form-ai-limit-popup').addClass('show').show();
            return;
        }
        
        const keyword = $('#ai-title-meta-demo-form-keyword').val();
        const url = $('#ai-title-meta-demo-form-url').val();
        const resultsContainer = $('#ai-title-meta-results');
        const generateButton = $(this).find('button[type="submit"]');
        
        // Check if URL has protocol
        if (!url.startsWith('http://') && !url.startsWith('https://')) {
            alert('Please include "http://" or "https://" in your URL.\nFor example: https://' + url);
            return;
        }
        
        // Disable button and show loading state
        generateButton.prop('disabled', true).text('Generating...');
        
        // First, fetch content from the URL
        console.log('Fetching content from URL:', url);
        
        $.ajax({
            url: ai_title_meta_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'ai_title_meta_fetch_content',
                url: url,
                nonce: ai_title_meta_ajax.nonce
            },
            success: function(response) {
                console.log('URL content response:', response);
                
                if (response.success) {
                    // Now generate title and description
                    $.ajax({
                        url: ai_title_meta_ajax.ajax_url,
                        type: 'POST',
                        data: {
                            action: 'ai_title_meta_generate',
                            content: response.data.content,
                            keyword: keyword,
                            nonce: ai_title_meta_ajax.nonce
                        },
                        success: function(genResponse) {
                            console.log('Generation response:', genResponse);
                            
                            if (genResponse.success) {
                                $('#generated-title').text(genResponse.data.title);
                                $('#generated-description').text(genResponse.data.description);
                                resultsContainer.show();
                                
                                // Increment generation counter
                                const newCount = parseInt(sessionStorage.getItem('aiTitleMetaGenerations')) + 1;
                                sessionStorage.setItem('aiTitleMetaGenerations', newCount.toString());
                            } else {
                                alert('Error generating content: ' + genResponse.data.message);
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error('Generation error:', error);
                            alert('Error generating content. Please try again.');
                        },
                        complete: function() {
                            generateButton.prop('disabled', false).text('Generate');
                        }
                    });
                } else {
                    alert('Error fetching URL content: ' + response.data.message);
                    generateButton.prop('disabled', false).text('Generate');
                }
            },
            error: function(xhr, status, error) {
                console.error('URL fetch error:', error);
                alert('Error fetching URL content. Please try again.');
                generateButton.prop('disabled', false).text('Generate');
            }
        });
    });

    // Close popup when clicking outside
    $(window).on('click', function(e) {
        if ($(e.target).hasClass('ai-limit-popup')) {
            $('#ai-title-meta-demo-form-ai-limit-popup').removeClass('show').hide();
        }
    });
}); 