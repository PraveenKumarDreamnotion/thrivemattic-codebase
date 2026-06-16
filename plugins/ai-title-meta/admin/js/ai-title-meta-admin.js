(function($) {
    'use strict';

    // Create a global object to store our functions
    window.aiTitleMeta = {
        showLoader: function(message = 'Processing...') {
            // Create loader if it doesn't exist
            if (!$('#ai-title-meta-loader').length) {
                $('body').append(`
                    <div id="ai-title-meta-loader" class="ai-title-meta-loader">
                        <div class="ai-title-meta-loader-content">
                            <div class="ai-title-meta-spinner"></div>
                            <div class="ai-title-meta-loader-text"></div>
                        </div>
                    </div>
                `);
            }
            $('#ai-title-meta-loader .ai-title-meta-loader-text').text(message);
            $('#ai-title-meta-loader').css('display', 'flex');
        },

        hideLoader: function() {
            $('#ai-title-meta-loader').hide();
        },

        showSuccess: function(message) {
            // Create success notice if it doesn't exist
            if (!$('#ai-title-meta-success').length) {
                $('body').append(`
                    <div id="ai-title-meta-success" class="ai-title-meta-popup">
                        <div class="ai-title-meta-popup-content success">
                            <span class="ai-title-meta-close">&times;</span>
                            <h3>Success</h3>
                            <p></p>
                        </div>
                    </div>
                `);

                // Handle close button click
                $('#ai-title-meta-success .ai-title-meta-close').on('click', function() {
                    $('#ai-title-meta-success').hide();
                });
            }

            // Update success message and show popup
            $('#ai-title-meta-success p').text(message);
            $('#ai-title-meta-success').show();

            // Auto hide after 2 seconds
            setTimeout(() => {
                $('#ai-title-meta-success').fadeOut();
            }, 2000);
        },

        showError: function(message, type = 'error') {
            // Create error popup if it doesn't exist
            if (!$('#ai-title-meta-error').length) {
                $('body').append(`
                    <div id="ai-title-meta-error" class="ai-title-meta-popup">
                        <div class="ai-title-meta-popup-content">
                            <span class="ai-title-meta-close">&times;</span>
                            <h3>${type.charAt(0).toUpperCase() + type.slice(1)}</h3>
                            <p></p>
                        </div>
                    </div>
                `);

                // Handle close button click
                $('.ai-title-meta-close').on('click', function() {
                    $('#ai-title-meta-error').hide();
                });
            }

            // Update error message and show popup
            $('#ai-title-meta-error p').text(message);
            $('#ai-title-meta-error').show();
        }
    };

    function saveContent(type, content) {
        const postId = $('#post_ID').val();
        const $button = $('.update-saved-content[data-type="' + type + '"]');
        const originalText = $button.text();
        
        if (!content || content.trim() === '') {
            window.aiTitleMeta.showError(`Cannot save empty ${type}. Please enter some content.`);
            return;
        }

        if (!postId) {
            window.aiTitleMeta.showError(`Failed to save ${type}. Post ID not found.`);
            return;
        }
        
        $button.prop('disabled', true).text('Saving...');
        window.aiTitleMeta.showLoader(`Saving ${type}...`);

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'save_ai_generated_content',
                nonce: ai_title_meta_ajax.nonce,
                post_id: postId,
                content_type: type,
                content: content
            },
            success: function(response) {
                if (response.success) {
                    $(`#saved_${type}_editor`).val(content);
                    $button.text('Saved').addClass('saved-state');
                    window.aiTitleMeta.showSuccess(`${type.charAt(0).toUpperCase() + type.slice(1)} saved successfully`);
                    
                    setTimeout(() => {
                        $button.prop('disabled', false)
                              .text(originalText)
                              .removeClass('saved-state');
                    }, 2000);
                } else {
                    let errorMessage = response.data.message || `Error saving ${type}`;
                    if (response.data && response.data.code) {
                        errorMessage += ` (Error code: ${response.data.code})`;
                    }
                    window.aiTitleMeta.showError(errorMessage);
                    console.error(`AI Title Meta: Failed to save ${type}`, response);
                    $button.prop('disabled', false).text(originalText);
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                let errorMessage = `Failed to save ${type}. `;
                
                if (jqXHR.responseJSON && jqXHR.responseJSON.data) {
                    errorMessage += jqXHR.responseJSON.data;
                } else if (jqXHR.status === 0) {
                    errorMessage += 'Could not connect to the server. Please check your internet connection.';
                } else if (jqXHR.status === 403) {
                    errorMessage += 'Permission denied. Please refresh the page and try again.';
                } else if (jqXHR.status === 500) {
                    errorMessage += 'Internal server error. Please try again later.';
                } else if (textStatus === 'timeout') {
                    errorMessage += 'Request timed out. Please try again.';
                } else if (textStatus === 'abort') {
                    errorMessage += 'Request was aborted. Please try again.';
                } else if (errorThrown) {
                    errorMessage += errorThrown;
                } else {
                    errorMessage += 'An unexpected error occurred. Please try again.';
                }
                
                console.error(`AI Title Meta: AJAX error while saving ${type}`, {
                    status: jqXHR.status,
                    textStatus: textStatus,
                    errorThrown: errorThrown,
                    response: jqXHR.responseText
                });
                
                window.aiTitleMeta.showError(errorMessage);
                $button.prop('disabled', false).text(originalText);
            },
            complete: function() {
                window.aiTitleMeta.hideLoader();
            }
        });
    }

    $(document).ready(function() {
        // Function to display generated content
        function displayGeneratedContent(titles, descriptions) {
            const $titlesContainer = $('#ai_generated_titles');
            const $descriptionsContainer = $('#ai_generated_descriptions');
            
            // Clear previous content
            $titlesContainer.empty();
            $descriptionsContainer.empty();

            // Display titles (limit to 3 valid entries)
            if (Array.isArray(titles) && titles.length > 0) {
                titles
                    .map(title => title.replace(/^\d+\.\s*|"|'|"|«|»/g, '').trim())
                    .filter(title => title && title !== '---' && title.length > 0)
                    .slice(0, 3)
                    .forEach((cleanTitle, index) => {
                        $titlesContainer.append(`
                            <div class="ai-option">
                                <input type="radio" name="ai_title" id="title_${index}" value="${escapeHtml(cleanTitle)}">
                                <label for="title_${index}">${escapeHtml(cleanTitle)}</label>
                                <button class="button save-title" data-title="${escapeHtml(cleanTitle)}">Save Title</button>
                            </div>
                        `);
                    });
            }

            // Get the description character limit from the settings
            const descCharLimit = parseInt($('#ai_title_meta_description_char_limit').val()) || 160;

            // Display descriptions (limit to 3 valid entries)
            if (Array.isArray(descriptions) && descriptions.length > 0) {
                const validDescriptions = descriptions
                    .map(desc => desc.replace(/^\d+\.\s*|"|'|"|«|»/g, '').trim())
                    .filter(desc => desc && desc.length > 0 && desc.length <= descCharLimit);

                if (validDescriptions.length === 0) {
                    $descriptionsContainer.append(`
                        <div class="ai-error-message">
                            <p>No valid descriptions were generated within the ${descCharLimit} character limit. Please try again.</p>
                        </div>
                    `);
                } else {
                    validDescriptions.slice(0, 3).forEach((cleanDesc, index) => {
                        $descriptionsContainer.append(`
                            <div class="ai-option">
                                <input type="radio" name="ai_description" id="desc_${index}" value="${escapeHtml(cleanDesc)}">
                                <label for="desc_${index}">
                                    ${escapeHtml(cleanDesc)}
                                    <span class="character-count">(${cleanDesc.length} characters)</span>
                                </label>
                                <button class="button save-description" data-description="${escapeHtml(cleanDesc)}">Save Description</button>
                            </div>
                        `);
                    });
                }
            }

            // Show the generated content container
            $('#ai_generated_content').show();

            // Add click handlers for save buttons
            $('.save-title, .save-description').on('click', function(e) {
                e.preventDefault();
                const type = $(this).hasClass('save-title') ? 'title' : 'description';
                const content = $(this).data(type);
                
                // Validate description length before saving
                if (type === 'description') {
                    const descLength = content.length;
                    if (descLength > descCharLimit) {
                        window.aiTitleMeta.showError(`Description is too long (${descLength} characters). Maximum allowed is ${descCharLimit} characters.`);
                        return;
                    }
                }
                
                // Clean the content one final time before saving
                const cleanContent = content.replace(/^\d+\.\s*|"|'|"|«|»/g, '').trim();
                saveContent(type, cleanContent);
            });
        }

        // Helper function to escape HTML
        function escapeHtml(unsafe) {
            return unsafe
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }

        // Handle generate button click
        $('#generate_ai_title_meta').on('click', function(e) {
            e.preventDefault();
            const $button = $(this);
            const keyword = $('#ai_title_meta_keyword').val() || '';
            const postId = $('#post_ID').val();

            $button.prop('disabled', true).text('Generating...');
            window.aiTitleMeta.showLoader('Generating content...');

            $('#ai-title-meta-error').hide();

            // Make AJAX request
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'generate_ai_title_meta',
                    nonce: ai_title_meta_ajax.nonce,
                    keyword: keyword,
                    post_id: postId
                },
                success: function(response) {
                    try {
                        // Hide the loading message
                        $('#ai-title-meta-error').hide();

                        if (response.success === true) {
                            if (response.data) {
                                let titles = [];
                                let descriptions = [];
                                
                                // Clean and process titles
                                if (typeof response.data.titles === 'string') {
                                    titles = response.data.titles
                                        .split('\n')
                                        .map(t => t.replace(/^\d+\.\s*|"|'|"|«|»/g, '').trim())
                                        .filter(t => t);
                                } else if (Array.isArray(response.data.titles)) {
                                    titles = response.data.titles.map(t => t.replace(/^\d+\.\s*|"|'|"|«|»/g, '').trim());
                                }

                                // Clean and process descriptions - ensure same cleaning as titles
                                if (typeof response.data.descriptions === 'string') {
                                    descriptions = response.data.descriptions
                                        .split('\n')
                                        .map(d => d.replace(/^\d+\.\s*|"|'|"|«|»/g, '').trim())
                                        .filter(d => d);
                                } else if (Array.isArray(response.data.descriptions)) {
                                    descriptions = response.data.descriptions.map(d => d.replace(/^\d+\.\s*|"|'|"|«|»/g, '').trim());
                                }

                                if (titles.length > 0 || descriptions.length > 0) {
                                    displayGeneratedContent(titles, descriptions);
                                } else {
                                    window.aiTitleMeta.showError('No valid content was generated. Please try again.', 'warning');
                                }
                            }
                        } else {
                            window.aiTitleMeta.showError(response.data.message || 'Error generating content');
                        }
                    } catch (e) {
                        console.error('Error processing response:', e);
                        window.aiTitleMeta.showError('Error processing response: ' + e.message, 'error');
                    }
                },
                error: function(jqXHR, textStatus, errorThrown) {
                    let errorMessage = 'Failed to generate content. ';
                    
                    if (jqXHR.responseJSON && jqXHR.responseJSON.data) {
                        // If we have a specific error message from the server
                        errorMessage = jqXHR.responseJSON.data;
                    } else if (jqXHR.status === 0) {
                        errorMessage += 'Could not connect to the server. Please check your internet connection.';
                    } else if (jqXHR.status === 403) {
                        errorMessage += 'Permission denied. Please refresh the page and try again.';
                    } else if (jqXHR.status === 500) {
                        errorMessage += 'Internal server error. Please try again later.';
                    } else if (textStatus === 'timeout') {
                        errorMessage += 'Request timed out. Please try again.';
                    } else if (textStatus === 'abort') {
                        errorMessage += 'Request was aborted. Please try again.';
                    } else if (errorThrown) {
                        errorMessage += errorThrown;
                    } else {
                        errorMessage += 'Please try again.';
                    }
                    
                    error_log("AI Title Meta JS: AJAX error - " + errorMessage);
                    window.aiTitleMeta.showError(errorMessage);
                },
                complete: function() {
                    $button.prop('disabled', false).text('Generate');
                    window.aiTitleMeta.hideLoader();
                }
            });
        });

        // Handle "Use Selected Title" button click
        $('#add_selected_title').on('click', function(e) {
            e.preventDefault();
            const selectedTitle = $('input[name="ai_title"]:checked').val();
            if (selectedTitle) {
                $('#title').val(selectedTitle);
            } else {
                window.aiTitleMeta.showError('Please select a title first.');
            }
        });

        // Handle "Use Selected Description" button click
        $('#add_selected_description').on('click', function(e) {
            e.preventDefault();
            const selectedDesc = $('input[name="ai_description"]:checked').val();
            if (selectedDesc) {
                // Update the meta description field
                // This might need to be adjusted based on your SEO plugin
                $('#_yoast_wpseo_metadesc').val(selectedDesc); // For Yoast SEO
                $('#rank_math_description').val(selectedDesc); // For Rank Math
                $('#aioseo-description').val(selectedDesc); // For All in One SEO
            } else {
                window.aiTitleMeta.showError('Please select a description first.');
            }
        });

        // Handle status confirmation clicks
        $('.ai-confirm-status').on('click', function(e) {
            e.preventDefault();
            const $button = $(this);
            const postId = $button.data('post-id');
            const type = $button.data('type');
            const status = $(`select[name="status_${type}_${postId}"]`).val();

            // Confirm messages based on status
            const confirmMessages = {
                'approved': `Are you sure you want to approve this ${type}? This will update the Yoast SEO ${type}.`,
                'rejected': `Are you sure you want to reject and delete this ${type}?`
            };

            // Show confirmation dialog
            if (!confirm(confirmMessages[status] || 'Are you sure you want to update this status?')) {
                return;
            }

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'update_ai_content_status',
                    nonce: ai_title_meta_ajax.nonce,
                    post_id: postId,
                    type: type,
                    status: status
                },
                success: function(response) {
                    if (response.success) {
                        // Reload the page to show updated status
                        location.reload();
                    } else {
                        alert('Error: ' + response.data.message);
                    }
                },
                error: function() {
                    alert('Error updating status');
                }
            });
        });

        // Add this to your existing jQuery document ready function
        $('.ai-generate-content').on('click', function(e) {
            e.preventDefault();
            const $button = $(this);
            const postId = $button.data('post-id');
            const type = $button.data('type');
            const keyword = $button.siblings('.ai-keyword-input').val();
            
            $button.prop('disabled', true).text('Generating...');
            window.aiTitleMeta.showLoader('Generating new content...');

            // Create modal if it doesn't exist
            if (!$('#ai-generate-modal').length) {
                $('body').append(`
                    <div id="ai-generate-modal" class="ai-title-meta-popup">
                        <div class="ai-title-meta-popup-content">
                            <span class="ai-title-meta-close">&times;</span>
                            <h3>Generated Options</h3>
                            <div id="ai-generated-options"></div>
                        </div>
                    </div>
                `);

                // Handle close button click
                $('#ai-generate-modal .ai-title-meta-close').on('click', function() {
                    $('#ai-generate-modal').hide();
                });
            }

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'generate_ai_title_meta',
                    nonce: ai_title_meta_ajax.nonce,
                    post_id: postId,
                    content_type: type,
                    keyword: keyword
                },
                success: function(response) {
                    if (response.success) {
                        const $container = $('#ai-generated-options');
                        $container.empty();

                        // Process the content based on type
                        let options = [];
                        if (type === 'title' && response.data.titles) {
                            options = typeof response.data.titles === 'string' 
                                ? response.data.titles.split('\n')
                                : response.data.titles;
                        } else if (type === 'description' && response.data.descriptions) {
                            options = typeof response.data.descriptions === 'string'
                                ? response.data.descriptions.split('\n')
                                : response.data.descriptions;
                        }

                        // Add radio buttons for each option
                        options.forEach((content, index) => {
                            const cleanContent = content.replace(/^\d+\.\s*|"|'|"|«|»/g, '').trim();
                            $container.append(`
                                <div class="ai-option">
                                    <input type="radio" name="ai_${type}_${postId}" value="${cleanContent}" id="ai_${type}_${postId}_${index}">
                                    <label for="ai_${type}_${postId}_${index}">${cleanContent}</label>
                                    <button class="button save-option" data-post-id="${postId}" data-type="${type}" data-content="${cleanContent}">Save</button>
                                </div>
                            `);
                        });

                        // Show the modal
                        $('#ai-generate-modal').show();

                        // Add click handler for save buttons
                        $('.save-option').on('click', function() {
                            const $saveButton = $(this);
                            const content = $saveButton.data('content');
                            const savePostId = $saveButton.data('post-id');
                            const saveType = $saveButton.data('type');

                            $saveButton.prop('disabled', true).text('Saving...');

                            $.ajax({
                                url: ajaxurl,
                                type: 'POST',
                                data: {
                                    action: 'save_ai_generated_content',
                                    nonce: ai_title_meta_ajax.nonce,
                                    post_id: savePostId,
                                    content_type: saveType,
                                    content: content
                                },
                                success: function(response) {
                                    if (response.success) {
                                        $('#ai-generate-modal').hide();
                                        location.reload(); // Reload to show new content and status dropdown
                                    } else {
                                        alert('Error: ' + response.data.message);
                                        $saveButton.prop('disabled', false).text('Save');
                                    }
                                },
                                error: function() {
                                    alert('Error saving content');
                                    $saveButton.prop('disabled', false).text('Save');
                                }
                            });
                        });
                    } else {
                        alert('Error: ' + response.data.message);
                    }
                },
                error: function() {
                    alert('Error generating content');
                },
                complete: function() {
                    $button.prop('disabled', false).text('Generate New');
                    window.aiTitleMeta.hideLoader();
                }
            });
        });

        // Handle Export CSV button click
        $('.export-csv').on('click', function(e) {
            e.preventDefault();
            console.log('AI Title Meta: Export CSV button clicked');
            
            // Create a form dynamically
            const $form = $('<form>')
                .attr({
                    method: 'post',
                    action: ajaxurl
                })
                .append(
                    $('<input>').attr({
                        type: 'hidden',
                        name: 'action',
                        value: 'handle_csv_export'
                    }),
                    $('<input>').attr({
                        type: 'hidden',
                        name: 'nonce',
                        value: ai_title_meta_ajax.nonce
                    })
                );
            
            // Append form to body, submit it, and remove it
            $('body').append($form);
            $form.submit();
            $form.remove();
        });

        // Add this inside your document.ready function
        $('.update-saved-content').on('click', function(e) {
            e.preventDefault();
            const $button = $(this);
            const type = $button.data('type');
            const content = $(`#saved_${type}_editor`).val();
            
            // Clean the content before saving
            const cleanContent = content.replace(/^\d+\.\s*|"|'|"|«|»/g, '').trim();
            
            // Reuse existing saveContent function
            saveContent(type, cleanContent);
        });

        // Add this inside your document.ready function
        $('.update-ai-content').on('click', function(e) {
            e.preventDefault();
            const $button = $(this);
            const postId = $button.data('post-id');
            const type = $button.data('type');
            const content = $button.closest('.ai-content-wrapper').find('.ai-content-editor').val();
            
            const cleanContent = content.replace(/^\d+\.\s*|"|'|"|«|»/g, '').trim();
            
            $button.prop('disabled', true).text('Saving...');
            window.aiTitleMeta.showLoader('Saving content...');

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'save_ai_generated_content',
                    nonce: ai_title_meta_ajax.nonce,
                    post_id: postId,
                    content_type: type,
                    content: cleanContent
                },
                success: function(response) {
                    if (response.success) {
                        // Update the editor content with cleaned content
                        $button.closest('.ai-content-wrapper').find('.ai-content-editor').val(cleanContent);
                        
                        // Show success state
                        $button.text('Saved!');
                        setTimeout(() => {
                            $button.prop('disabled', false).text('Update');
                        }, 2000);
                        
                        // Show success message
                        window.aiTitleMeta.showSuccess(`${type.charAt(0).toUpperCase() + type.slice(1)} saved successfully`);
                    } else {
                        window.aiTitleMeta.showError(response.data.message || 'Error saving content');
                        $button.prop('disabled', false).text('Update');
                    }
                },
                error: function() {
                    window.aiTitleMeta.showError('Failed to save content. Please try again.');
                    $button.prop('disabled', false).text('Update');
                },
                complete: function() {
                    window.aiTitleMeta.hideLoader();
                }
            });
        });

        // Filter functionality
        function filterTable() {
            // Only run on AI Content Approval page
            if (!document.querySelector('.ai-approval-page')) {
                return;
            }

            const postType = $('#post_type_filter').val();
            const titleStatus = $('#title_status_filter').val();
            const metaStatus = $('#meta_status_filter').val();

            // Show all rows initially
            $('.wp-list-table tbody tr').show();

            // Filter by post type
            if (postType !== 'any') {
                $('.wp-list-table tbody tr').not('.post-type-' + postType).hide();
            }

            // Filter by title status
            if (titleStatus !== 'all') {
                $('.wp-list-table tbody tr:visible').each(function() {
                    const rowTitleStatus = $(this).find('td.column-title_status select').val();
                    if (rowTitleStatus !== titleStatus) {
                        $(this).hide();
                    }
                });
            }

            // Filter by meta status
            if (metaStatus !== 'all') {
                $('.wp-list-table tbody tr:visible').each(function() {
                    const rowMetaStatus = $(this).find('td.column-meta_status select').val();
                    if (rowMetaStatus !== metaStatus) {
                        $(this).hide();
                    }
                });
            }

            // Update row colors
            $('.wp-list-table tbody tr:visible').each(function(index) {
                $(this).removeClass('alternate');
                if (index % 2 === 1) {
                    $(this).addClass('alternate');
                }
            });

            // Check if any rows are visible
            const visibleRows = $('.wp-list-table tbody tr:visible').length;
            const noDataMessage = $('.no-data-message');

            if (visibleRows === 0) {
                // If no data message doesn't exist, create it
                if (noDataMessage.length === 0) {
                    $('.wp-list-table tbody').append(`
                        <tr class="no-data-message">
                            <td colspan="${$('.wp-list-table thead th').length}" style="text-align: center; padding: 20px;">
                                No data available for the selected filters
                            </td>
                        </tr>
                    `);
                } else {
                    noDataMessage.show();
                }
            } else {
                // Hide the no data message if it exists
                noDataMessage.hide();
            }

            // Update displayed count
            updateDisplayedCount();
        }

        // Update the count of displayed items
        function updateDisplayedCount() {
            const visibleCount = $('.wp-list-table tbody tr:visible').length;
            const totalCount = $('.wp-list-table tbody tr').length;
            $('.tablenav .displaying-num').text(
                `${visibleCount} of ${totalCount} items`
            );
        }

        // Attach event listeners only on AI Content Approval page
        if (document.querySelector('.ai-approval-page')) {
            $('#post_type_filter, #title_status_filter, #meta_status_filter').on('change', function() {
                filterTable();
            });

            // Initialize filters if there are any saved values
            filterTable();
        }

        // Enhance the save title button click handler
        $('.save-title').on('click', function(e) {
            e.preventDefault();
            const $button = $(this);
            const title = $button.data('title');
            
            if (!title || title.trim() === '') {
                window.aiTitleMeta.showError('Cannot save empty title. Please select a valid title.');
                return;
            }
            
            const originalText = $button.text();
            $button.prop('disabled', true).text('Saving...');
            window.aiTitleMeta.showLoader('Saving title...');
            
            saveContent('title', title);
        });

        // Add CSS for character count and error message
        $('head').append(`
            <style>
                .character-count {
                    font-size: 12px;
                    color: #666;
                    margin-left: 8px;
                }
                .ai-error-message {
                    padding: 10px;
                    background-color: #fef8f1;
                    border-left: 4px solid #d63638;
                    margin: 10px 0;
                }
                .ai-error-message p {
                    margin: 0;
                    color: #d63638;
                }
            </style>
        `);
    });
})(jQuery);
