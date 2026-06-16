/**
 * AI Share Admin JavaScript
 *
 * @package AI_Share
 * @since 1.0.0
 */

(function($) {
    'use strict';

    // AI Share Admin Object
    var AIShareAdmin = {
        
        /**
         * Initialize the admin functionality
         */
        init: function() {
            this.bindEvents();
            this.setupMetaBox();
            this.setupAnalytics();
        },

        /**
         * Bind event handlers
         */
        bindEvents: function() {
            // Settings form submission
            $(document).on('submit', '.ai-share-settings-container form', this.handleSettingsSubmit);
            
            // Analytics cleanup
            $(document).on('click', '#ai-share-cleanup-analytics', this.handleCleanupAnalytics);
            
            // Analytics cleanup all
            $(document).on('click', '#ai-share-cleanup-all', this.handleCleanupAllAnalytics);
            
            // Meta box toggle
            $(document).on('change', '#ai_share_enabled', this.handleMetaBoxToggle);
            
            // Settings field changes
            $(document).on('change', '.ai-share-settings-section input, .ai-share-settings-section select, .ai-share-settings-section textarea', this.handleSettingsChange);
        },

        /**
         * Setup meta box functionality
         */
        setupMetaBox: function() {
            // Initialize meta box state
            this.updateMetaBoxVisibility();
            
            // Handle custom prompt field
            this.setupCustomPromptField();
        },

        /**
         * Setup analytics functionality
         */
        setupAnalytics: function() {
            // Refresh analytics data periodically
            this.setupAnalyticsRefresh();
        },

        /**
         * Handle settings form submission
         */
        handleSettingsSubmit: function(e) {
            var $form = $(this);
            var $submitButton = $form.find('input[type="submit"]');
            
            // Show loading state
            $submitButton.prop('disabled', true).val(aiShareAdmin.strings.saving);
            
            // Add loading class to form
            $form.addClass('ai-share-loading');
            
            // Form will submit normally, loading state will be cleared on page reload
        },

        /**
         * Handle meta box toggle
         */
        handleMetaBoxToggle: function() {
            var isEnabled = $(this).is(':checked');
            AIShareAdmin.updateMetaBoxVisibility(isEnabled);
        },

        /**
         * Update meta box visibility based on enabled state
         */
        updateMetaBoxVisibility: function(isEnabled) {
            if (typeof isEnabled === 'undefined') {
                isEnabled = $('#ai_share_enabled').is(':checked');
            }
            
            var $customPrompt = $('.ai-share-custom-prompt');
            var $preview = $('.ai-share-preview');
            
            if (isEnabled) {
                $customPrompt.slideDown(200);
                $preview.slideDown(200);
            } else {
                $customPrompt.slideUp(200);
                $preview.slideUp(200);
            }
        },

        /**
         * Setup custom prompt field
         */
        setupCustomPromptField: function() {
            var $customPrompt = $('#ai_share_custom_prompt');
            var $globalPrompt = $customPrompt.attr('placeholder');
            
            // Show character count
            $customPrompt.after('<div class="ai-share-char-count"><span class="current">0</span> / <span class="max">500</span> characters</div>');
            
            // Update character count on input
            $customPrompt.on('input', function() {
                var length = $(this).val().length;
                var $charCount = $(this).siblings('.ai-share-char-count');
                $charCount.find('.current').text(length);
                
                if (length > 450) {
                    $charCount.addClass('warning');
                } else {
                    $charCount.removeClass('warning');
                }
            });
            
            // Trigger initial count
            $customPrompt.trigger('input');
        },

        /**
         * Handle settings change
         */
        handleSettingsChange: function() {
            var $field = $(this);
            var fieldName = $field.attr('name');
            
            // Add changed class
            $field.addClass('ai-share-changed');
            
            // Auto-save for certain fields
            if (fieldName === 'ai_share_prompt' || fieldName === 'ai_share_button_text') {
                AIShareAdmin.autoSaveSettings();
            }
        },

        /**
         * Auto-save settings
         */
        autoSaveSettings: function() {
            var self = this;
            
            // Clear existing timeout
            if (this.autoSaveTimeout) {
                clearTimeout(this.autoSaveTimeout);
            }
            
            // Set new timeout
            this.autoSaveTimeout = setTimeout(function() {
                self.saveSettings();
            }, 2000);
        },

        /**
         * Save settings via AJAX
         */
        saveSettings: function() {
            var $form = $('.ai-share-settings-container form');
            var formData = $form.serialize();
            
            $.ajax({
                url: aiShareAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'ai_share_save_settings',
                    settings: formData,
                    nonce: aiShareAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        AIShareAdmin.showNotice(aiShareAdmin.strings.saved, 'success');
                        $('.ai-share-changed').removeClass('ai-share-changed');
                    } else {
                        AIShareAdmin.showNotice(aiShareAdmin.strings.error, 'error');
                    }
                },
                error: function() {
                    AIShareAdmin.showNotice(aiShareAdmin.strings.error, 'error');
                }
            });
        },

        /**
         * Handle analytics cleanup
         */
        handleCleanupAnalytics: function(e) {
            e.preventDefault();
            
            if (!confirm(aiShareAdmin.strings.confirmCleanup)) {
                return;
            }
            
            var $button = $(this);
            var originalText = $button.text();
            
            // Show loading state
            $button.prop('disabled', true).text('Cleaning up...');
            
            $.ajax({
                url: aiShareAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'ai_share_cleanup_analytics',
                    nonce: aiShareAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        AIShareAdmin.showNotice(response.data, 'success');
                        // Refresh the page to update analytics data
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    } else {
                        AIShareAdmin.showNotice('Error cleaning up analytics data.', 'error');
                    }
                },
                error: function() {
                    AIShareAdmin.showNotice('Error cleaning up analytics data.', 'error');
                },
                complete: function() {
                    $button.prop('disabled', false).text(originalText);
                }
            });
        },

        /**
         * Handle analytics cleanup all
         */
        handleCleanupAllAnalytics: function(e) {
            e.preventDefault();
            
            if (!confirm('Are you sure you want to delete ALL analytics data? This action cannot be undone.')) {
                return;
            }
            
            var $button = $(this);
            var originalText = $button.text();
            
            // Show loading state
            $button.prop('disabled', true).text('Deleting all data...');
            
            $.ajax({
                url: aiShareAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'ai_share_cleanup_all_analytics',
                    nonce: aiShareAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        AIShareAdmin.showNotice(response.data, 'success');
                        // Refresh the page to update analytics data
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    } else {
                        AIShareAdmin.showNotice('Error deleting all analytics data.', 'error');
                    }
                },
                error: function() {
                    AIShareAdmin.showNotice('Error deleting all analytics data.', 'error');
                },
                complete: function() {
                    $button.prop('disabled', false).text(originalText);
                }
            });
        },

        /**
         * Setup analytics refresh
         */
        setupAnalyticsRefresh: function() {
            // Refresh analytics data every 5 minutes
            setInterval(function() {
                AIShareAdmin.refreshAnalytics();
            }, 300000);
        },

        /**
         * Refresh analytics data
         */
        refreshAnalytics: function() {
            $.ajax({
                url: aiShareAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'ai_share_get_analytics',
                    nonce: aiShareAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        AIShareAdmin.updateAnalyticsDisplay(response.data);
                    }
                }
            });
        },

        /**
         * Update analytics display
         */
        updateAnalyticsDisplay: function(data) {
            // Update total shares
            if (data.total_shares !== undefined) {
                $('.ai-share-stat-card .stat-number').first().text(data.total_shares);
            }
            
            // Update recent shares table
            if (data.recent_shares) {
                AIShareAdmin.updateRecentSharesTable(data.recent_shares);
            }
            
            // Update top posts table
            if (data.top_posts) {
                AIShareAdmin.updateTopPostsTable(data.top_posts);
            }
        },

        /**
         * Update recent shares table
         */
        updateRecentSharesTable: function(shares) {
            var $table = $('.ai-share-analytics-section:eq(1) .wp-list-table tbody');
            $table.empty();
            
            shares.forEach(function(share) {
                var row = '<tr>' +
                    '<td><a href="' + share.post_url + '" target="_blank">' + share.post_title + '</a></td>' +
                    '<td>' + share.shared_at + '</td>' +
                    '<td>' + (share.user_ip || 'Unknown') + '</td>' +
                    '</tr>';
                $table.append(row);
            });
        },

        /**
         * Update top posts table
         */
        updateTopPostsTable: function(posts) {
            var $table = $('.ai-share-analytics-section:eq(0) .wp-list-table tbody');
            $table.empty();
            
            posts.forEach(function(post) {
                var row = '<tr>' +
                    '<td><a href="' + post.post_url + '" target="_blank">' + post.post_title + '</a></td>' +
                    '<td>' + post.post_type + '</td>' +
                    '<td>' + post.share_count + '</td>' +
                    '<td>' + (post.last_shared || 'Never') + '</td>' +
                    '</tr>';
                $table.append(row);
            });
        },

        /**
         * Show notice message
         */
        showNotice: function(message, type) {
            var $notice = $('<div class="ai-share-notice ' + type + '">' + message + '</div>');
            
            // Remove existing notices
            $('.ai-share-notice').remove();
            
            // Add new notice
            $('.wrap h1').after($notice);
            
            // Auto-remove after 5 seconds
            setTimeout(function() {
                $notice.fadeOut(300, function() {
                    $(this).remove();
                });
            }, 5000);
        },

        /**
         * Export settings
         */
        exportSettings: function() {
            $.ajax({
                url: aiShareAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'ai_share_export_settings',
                    nonce: aiShareAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        // Create download link
                        var dataStr = JSON.stringify(response.data, null, 2);
                        var dataBlob = new Blob([dataStr], {type: 'application/json'});
                        var url = window.URL.createObjectURL(dataBlob);
                        var link = document.createElement('a');
                        link.href = url;
                        link.download = 'ai-share-settings.json';
                        link.click();
                        window.URL.revokeObjectURL(url);
                    }
                }
            });
        },

        /**
         * Import settings
         */
        importSettings: function(file) {
            var reader = new FileReader();
            reader.onload = function(e) {
                try {
                    var data = JSON.parse(e.target.result);
                    
                    $.ajax({
                        url: aiShareAdmin.ajaxUrl,
                        type: 'POST',
                        data: {
                            action: 'ai_share_import_settings',
                            settings: data,
                            nonce: aiShareAdmin.nonce
                        },
                        success: function(response) {
                            if (response.success) {
                                AIShareAdmin.showNotice('Settings imported successfully!', 'success');
                                setTimeout(function() {
                                    location.reload();
                                }, 1500);
                            } else {
                                AIShareAdmin.showNotice('Error importing settings.', 'error');
                            }
                        }
                    });
                } catch (error) {
                    AIShareAdmin.showNotice('Invalid settings file.', 'error');
                }
            };
            reader.readAsText(file);
        },

        /**
         * Reset settings to defaults
         */
        resetSettings: function() {
            if (!confirm('Are you sure you want to reset all settings to defaults? This action cannot be undone.')) {
                return;
            }
            
            $.ajax({
                url: aiShareAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'ai_share_reset_settings',
                    nonce: aiShareAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        AIShareAdmin.showNotice('Settings reset to defaults!', 'success');
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    } else {
                        AIShareAdmin.showNotice('Error resetting settings.', 'error');
                    }
                }
            });
        },

        /**
         * Setup tooltips
         */
        setupTooltips: function() {
            $('.ai-share-help-tip').each(function() {
                var $tip = $(this);
                var $content = $tip.find('.ai-share-tooltip-content');
                
                $tip.on('mouseenter', function() {
                    $content.show();
                }).on('mouseleave', function() {
                    $content.hide();
                });
            });
        },

        /**
         * Setup color picker
         */
        setupColorPicker: function() {
            if (typeof wp !== 'undefined' && wp.colorPicker) {
                $('.ai-share-color-picker').wpColorPicker();
            }
        },

        /**
         * Setup date picker
         */
        setupDatePicker: function() {
            if (typeof jQuery !== 'undefined' && jQuery.ui && jQuery.ui.datepicker) {
                $('.ai-share-date-picker').datepicker({
                    dateFormat: 'yy-mm-dd',
                    changeMonth: true,
                    changeYear: true
                });
            }
        },

        /**
         * Setup sortable tables
         */
        setupSortableTables: function() {
            $('.ai-share-sortable-table').each(function() {
                var $table = $(this);
                var $tbody = $table.find('tbody');
                
                $tbody.sortable({
                    items: 'tr',
                    handle: '.sort-handle',
                    axis: 'y',
                    update: function(event, ui) {
                        // Handle sort update
                        AIShareAdmin.updateSortOrder($table);
                    }
                });
            });
        },

        /**
         * Update sort order
         */
        updateSortOrder: function($table) {
            var order = [];
            $table.find('tbody tr').each(function(index) {
                order.push({
                    id: $(this).data('id'),
                    order: index
                });
            });
            
            $.ajax({
                url: aiShareAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'ai_share_update_sort_order',
                    order: order,
                    nonce: aiShareAdmin.nonce
                }
            });
        }
    };

    // Initialize when document is ready
    $(document).ready(function() {
        AIShareAdmin.init();
        AIShareAdmin.setupTooltips();
        AIShareAdmin.setupColorPicker();
        AIShareAdmin.setupDatePicker();
        AIShareAdmin.setupSortableTables();
    });

    // Make AIShareAdmin available globally
    window.AIShareAdmin = AIShareAdmin;

})(jQuery);
