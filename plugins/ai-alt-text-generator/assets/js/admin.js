(function($) {
    'use strict';

    // Initialize when document is ready
    $(document).ready(function() {
        console.log('Document ready handler initialized');
        
        // Check if we're on any of the plugin's admin pages
        if (document.body.classList.contains('toplevel_page_ai-alt-text-generator') || 
            document.body.classList.contains('ai-alt-text_page_ai-alt-text-generator-images')) {
            console.log('On plugin admin page, checking API details');
            checkAPIDetails();
        }

        // Initialize media page handlers
        console.log('Initializing media page handlers');
        initMediaPageHandlers();

        // API key validation handler is already in admin-page.php

        // Handle Generate Alt Text button clicks
        console.log('Setting up generate alt text click handler');
        $(document).on('click', '.generate-alt-text', function(e) {
            console.log('Generate Alt Text button clicked');
            const button = $(this);
            const imageId = button.data('image-id');
            
            // Check if we're on the attachment edit page
            const isAttachmentEditPage = window.location.href.includes('post.php') && 
                                       window.location.href.includes('action=edit');
            
            if (isAttachmentEditPage) {
                // For attachment edit page
                const attachmentAltField = $('#attachment_alt');
                if (!attachmentAltField.length) {
                    console.error('Attachment alt field not found');
                    return;
                }
                
                // Disable button and show loading state
                button.prop('disabled', true).text('Generating...');

                // Make AJAX call to generate alt text
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'aiatg_generate_alt_text',
                        nonce: aiatgData.nonce,
                        image_id: imageId
                    },
                    success: function(response) {
                        console.log('Generate Alt Text Response:', response);
                        
                        if (response.success) {
                            const newAltText = response.data.alt_text;
                            console.log('Setting new alt text:', newAltText);
                            
                            // Update the attachment alt field
                            attachmentAltField.val(newAltText);
                            
                            // Also update the hidden input if it exists
                            $('input[name="_wp_attachment_image_alt"]').val(newAltText);
                            
                            // Trigger change event
                            attachmentAltField.trigger('change');
                            
                            // Show success message
                            alert('Alt text generated successfully. The page will refresh to show the changes.');
                            
                            // Refresh the page after a short delay
                            setTimeout(function() {
                                window.location.reload();
                            }, 1000);
                        } else {
                            console.error('Error response from server:', response.data);
                            alert(response.data);
                        }
                    },
                    error: function(jqXHR, textStatus, errorThrown) {
                        console.error('Generate Alt Text Error:', {
                            status: textStatus,
                            error: errorThrown,
                            response: jqXHR.responseText
                        });
                        alert('Failed to generate alt text. Please try again.');
                    },
                    complete: function() {
                        // Reset button state
                        button.prop('disabled', false).text('Generate Alt Text');
                    }
                });
            } else {
                // For media library and other views
                const container = button.closest('.alt-text-container');
                const altTextField = container.find('.alt-text-field');
                const saveIcon = container.find('.save-icon');
                handleAltTextAction(button, altTextField, imageId, true);
            }
        });

        // Handle Save Title button clicks
        $('.aiatg-save-title').on('click', function(e) {
            // Prevent event from bubbling up and stop other handlers
            e.preventDefault();
            e.stopPropagation();
            
            const button = $(this);
            const imageId = button.data('image-id');
            const container = button.closest('.title-container');
            const titleField = container.find('.title-field');
            const saveIcon = container.find('.save-icon');

            console.log('Save Title clicked:', {
                imageId: imageId,
                titleValue: titleField.val(),
                trimmedValue: titleField.val().trim(),
                titleFieldExists: titleField.length > 0
            });

            // Check if title is empty
            if (!titleField.val().trim()) {
                console.log('Title validation failed - empty title');
                alert('Cannot save empty title. Please enter a valid title.');
                saveIcon.addClass('error').show();
                setTimeout(function() {
                    saveIcon.removeClass('error').hide();
                }, 2000);
                return;
            }

            // Disable button and show loading state
            button.prop('disabled', true).text('Saving...');

            // Make AJAX call to save title
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'aiatg_save_image_title',
                    nonce: aiatgData.nonce,
                    image_id: imageId,
                    title: titleField.val()
                },
                success: function(response) {
                    console.log('Save Title Response:', response);
                    if (response.success) {
                        saveIcon.addClass('saved').show();
                        setTimeout(function() {
                            saveIcon.removeClass('saved').hide();
                        }, 2000);
                    } else {
                        console.error('Server returned error:', response.data);
                        alert(response.data);
                        saveIcon.addClass('error').show();
                        setTimeout(function() {
                            saveIcon.removeClass('error').hide();
                        }, 2000);
                    }
                },
                error: function(jqXHR, textStatus, errorThrown) {
                    console.error('Save Title Error:', {
                        status: textStatus,
                        error: errorThrown,
                        response: jqXHR.responseText
                    });
                    alert('Failed to save image title. Please try again.');
                    saveIcon.addClass('error').show();
                    setTimeout(function() {
                        saveIcon.removeClass('error').hide();
                    }, 2000);
                },
                complete: function() {
                    // Reset button state
                    button.prop('disabled', false).text('Save Title');
                }
            });
        });

        // Handle Save Alt Text button clicks
        $('.save-alt-text').on('click', function() {
            const button = $(this);
            const imageId = button.data('image-id');
            const container = button.closest('.alt-text-container');
            const altTextField = container.find('.alt-text-field');
            const saveIcon = container.find('.save-icon');

            // Disable button and show loading state
            button.prop('disabled', true).text('Saving...');

            // Make AJAX call to save alt text
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'aiatg_save_alt_text',
                    nonce: aiatgData.nonce,
                    image_id: imageId,
                    alt_text: altTextField.val()
                },
                success: function(response) {
                    if (response.success) {
                        saveIcon.addClass('saved').show();
                        setTimeout(function() {
                            saveIcon.removeClass('saved').hide();
                            // Refresh the page after successful save
                            window.location.reload();
                        }, 2000);
                    } else {
                        alert(response.data);
                        saveIcon.addClass('error').show();
                        setTimeout(function() {
                            saveIcon.removeClass('error').hide();
                        }, 2000);
                    }
                },
                error: function() {
                    alert('Failed to save alt text. Please try again.');
                    saveIcon.addClass('error').show();
                    setTimeout(function() {
                        saveIcon.removeClass('error').hide();
                    }, 2000);
                },
                complete: function() {
                    // Reset button state
                    button.prop('disabled', false).text('Save Alt Text');
                }
            });
        });

        // Handle checkbox changes to update bulk generate button
        function updateBulkGenerateButton() {
            const selectedCount = $('.image-checkbox:checked').length;
            const bulkButton = $('#bulk-generate-alt-text');
            
            if (selectedCount > 0) {
                bulkButton.show().text(`Generate Alt Text (${selectedCount})`);
            } else {
                bulkButton.hide();
            }
        }

        // Update button when select all checkbox changes
        $('#select-all-images').on('change', function() {
            const isChecked = $(this).prop('checked');
            $('.image-checkbox').prop('checked', isChecked);
            updateBulkGenerateButton();
        });

        // Update button when individual checkboxes change
        $('.image-checkbox').on('change', function() {
            const allChecked = $('.image-checkbox:checked').length === $('.image-checkbox').length;
            $('#select-all-images').prop('checked', allChecked);
            updateBulkGenerateButton();
        });

        // Handle bulk generate button click
        $('#bulk-generate-alt-text').on('click', function() {
            const button = $(this);
            const selectedImages = $('.image-checkbox:checked').map(function() {
                return {
                    id: $(this).data('image-id'),
                    url: $(this).closest('.image-item').find('img').attr('src')
                };
            }).get();

            if (selectedImages.length === 0) {
                return;
            }

            // Disable button and show loading state
            button.prop('disabled', true).text('Generating...');

            // Disable all checkboxes during generation
            $('.image-checkbox, #select-all-images').prop('disabled', true);

            // Make AJAX call to generate alt text for all selected images
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'aiatg_bulk_generate_alt_text',
                    nonce: aiatgData.nonce,
                    images: selectedImages
                },
                success: function(response) {
                    if (response.success) {
                        // Update all alt text fields
                        response.data.forEach(function(result) {
                            const altTextField = $(`.image-item[data-image-id="${result.id}"] .alt-text-field`);
                            if (altTextField.length && result.alt_text) {
                                altTextField.val(result.alt_text);
                                altTextField.closest('.image-item')
                                    .find('.save-icon')
                                    .addClass('saved')
                                    .show()
                                    .delay(2000)
                                    .fadeOut();
                            }
                        });
                    } else {
                        alert(response.data || 'Failed to generate alt text for selected images. Please try again.');
                    }
                },
                error: function(jqXHR, textStatus, errorThrown) {
                    console.error('Bulk generation error:', textStatus, errorThrown);
                    alert('Failed to generate alt text for selected images. Please try again.');
                },
                complete: function() {
                    // Reset button state
                    button.prop('disabled', false);
                    updateBulkGenerateButton();
                    
                    // Re-enable checkboxes
                    $('.image-checkbox, #select-all-images').prop('disabled', false);
                }
            });
        });
    });

    function checkAPIDetails() {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'aiatg_get_api_details',
                nonce: aiatgData.nonce
            },
            success: function(response) {
                if (response.success) {
                    const details = response.data;
                    
                    // Show warning if GPT-4 Vision is not available
                    if (!details.capabilities.gpt4_vision) {
                        console.warn('Warning: Your API key does not have access to GPT-4 Vision, which is required for image analysis.');
                    }
                } else {
                    console.error('Failed to retrieve API details:', response.data);
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.error('Error checking API details:', textStatus, errorThrown);
            }
        });
    }

    /**
     * Initialize media page event handlers
     */
    function initMediaPageHandlers() {
        // Handle media modal events
        if (wp.media) {
            wp.media.view.Modal.prototype.on('open', function() {
                setTimeout(attachMediaModalHandlers, 100);
            });
        }

        // Handle media grid events
        attachMediaGridHandlers();
    }

    /**
     * Attach event handlers to media modal elements
     */
    function attachMediaModalHandlers() {
        $('.generate-alt-text').off('click').on('click', function(e) {
            e.preventDefault();
            const button = $(this);
            const container = button.closest('.compat-attachment-fields');
            // Use WordPress default alt text field
            const altTextField = container.find('input[name="attachments[' + button.data('image-id') + '][alt]"]');
            const imageId = button.data('image-id');

            handleAltTextAction(button, altTextField, imageId, true);
        });
    }

    /**
     * Attach event handlers to media grid elements
     */
    function attachMediaGridHandlers() {
        $(document).on('click', '.media-frame .generate-alt-text', function(e) {
            e.preventDefault();
            const button = $(this);
            const container = button.closest('.attachment-details');
            // Use WordPress default alt text field
            const altTextField = container.find('textarea[data-setting="alt"]');
            const imageId = button.data('image-id');

            handleAltTextAction(button, altTextField, imageId, true);
        });
    }

    /**
     * Handle alt text generation
     */
    function handleAltTextAction(button, altTextField, imageId, isGenerate) {
        // Disable button and show loading state
        button.prop('disabled', true).text('Generating...');

        // Make AJAX call to generate alt text
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'aiatg_generate_alt_text',
                nonce: aiatgData.nonce,
                image_id: imageId
            },
            success: function(response) {
                if (response.success) {
                    const newAltText = response.data.alt_text;
                    
                    // Update the alt text field
                    altTextField.val(newAltText);
                    
                    // Update the attachment details alt text textarea
                    $('#attachment-details-alt-text').val(newAltText);
                    
                    // If we're in the media modal and wp.media.frame exists
                    if (wp.media && wp.media.frame && wp.media.frame.state()) {
                        try {
                            // Get the current selection
                            const selection = wp.media.frame.state().get('selection');
                            if (selection) {
                                const attachment = selection.get(imageId);
                                
                                if (attachment) {
                                    // Update the attachment model
                                    attachment.set('alt', newAltText);
                                    
                                    // Update all alt text fields in the modal
                                    $('.attachment-details').find('input[data-setting="alt"], textarea[data-setting="alt"]').val(newAltText).trigger('change');
                                    $('.compat-field-alt_text input').val(newAltText).trigger('change');
                                    
                                    // Force the media modal to update
                                    wp.media.frame.trigger('refresh');
                                }
                            }
                        } catch (e) {
                            console.warn('Media frame update failed:', e);
                            // Continue execution even if media frame update fails
                        }
                    }
                    
                    // Update all instances of alt text fields for this image
                    $(`input[name="attachments[${imageId}][alt]"]`).val(newAltText);
                    $(`.attachment[data-id="${imageId}"] textarea[data-setting="alt"]`).val(newAltText);
                    $('#attachment-details-two-column-alt-text').val(newAltText);
                    
                    // Show success feedback
                    showFeedback(button, 'success');
                } else {
                    console.error('Error response from server:', response.data);
                    alert(response.data);
                    showFeedback(button, 'error');
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.error('Generate Alt Text Error:', {
                    status: textStatus,
                    error: errorThrown,
                    response: jqXHR.responseText
                });
                alert('Failed to generate alt text. Please try again.');
                showFeedback(button, 'error');
            },
            complete: function() {
                // Reset button state
                button.prop('disabled', false).text('Generate Alt Text');
            }
        });
    }

    /**
     * Show feedback icon
     */
    function showFeedback(button, type) {
        const container = button.closest('.compat-attachment-fields, .attachment-details, .attachment-info');
        let saveIcon = container.find('.save-icon');
        
        if (!saveIcon.length) {
            saveIcon = $('<span class="save-icon dashicons"></span>').appendTo(container);
        }

        saveIcon.removeClass('saved error')
            .addClass(type)
            .addClass(type === 'saved' ? 'dashicons-yes' : 'dashicons-no')
            .show();

        setTimeout(function() {
            saveIcon.removeClass(type).hide();
        }, 2000);
    }
})(jQuery); 