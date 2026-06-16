/**
 * AI Share Meta Box JavaScript
 *
 * @package AI_Share
 * @since 1.0.0
 */

(function($) {
    'use strict';

    // AI Share Meta Box Object
    var AIShareMetaBox = {
        
        /**
         * Initialize the meta box functionality
         */
        init: function() {
            this.bindEvents();
            this.setupCustomPrompt();
            this.setupCharacterCount();
        },

        /**
         * Bind event handlers
         */
        bindEvents: function() {
            // Enable/disable toggle
            $(document).on('change', '#ai_share_enabled', this.handleToggle);
            
            // Custom prompt changes
            $(document).on('input', '#ai_share_custom_prompt', this.handleCustomPromptChange);
        },

        /**
         * Handle enable/disable toggle
         */
        handleToggle: function() {
            var isEnabled = $(this).is(':checked');
            AIShareMetaBox.updateVisibility(isEnabled);
            AIShareMetaBox.updateToggleText(isEnabled);
        },

        /**
         * Update visibility of meta box sections
         */
        updateVisibility: function(isEnabled) {
            var $customPrompt = $('.ai-share-custom-prompt');
            var $preview = $('.ai-share-preview');
            var $stats = $('.ai-share-stats');
            
            if (isEnabled) {
                $customPrompt.slideDown(200);
                $preview.slideDown(200);
                $stats.slideDown(200);
            } else {
                $customPrompt.slideUp(200);
                $preview.slideUp(200);
                $stats.slideUp(200);
            }
        },

        /**
         * Update toggle text
         */
        updateToggleText: function(isEnabled) {
            var $label = $('#ai_share_enabled').siblings('label');
            var originalText = $label.text();
            
            if (isEnabled) {
                $label.addClass('enabled').text(originalText.replace('Enable', 'Enabled'));
            } else {
                $label.removeClass('enabled').text(originalText.replace('Enabled', 'Enable'));
            }
        },

        /**
         * Setup custom prompt field
         */
        setupCustomPrompt: function() {
            var $customPrompt = $('#ai_share_custom_prompt');
            var $globalPrompt = $customPrompt.attr('placeholder');
            
            // Add help text
            $customPrompt.after('<p class="description">Leave empty to use the global prompt: "' + $globalPrompt + '"</p>');
            
            // Add clear button
            $customPrompt.after('<button type="button" class="button button-small ai-share-clear-prompt">Clear</button>');
            
            // Handle clear button
            $(document).on('click', '.ai-share-clear-prompt', function() {
                $customPrompt.val('').trigger('input');
            });
        },

        /**
         * Setup character count
         */
        setupCharacterCount: function() {
            var $customPrompt = $('#ai_share_custom_prompt');
            var maxLength = 500;
            
            // Add character count display
            $customPrompt.after('<div class="ai-share-char-count"><span class="current">0</span> / <span class="max">' + maxLength + '</span> characters</div>');
            
            // Update count on input
            $customPrompt.on('input', function() {
                var length = $(this).val().length;
                var $charCount = $(this).siblings('.ai-share-char-count');
                var $current = $charCount.find('.current');
                
                $current.text(length);
                
                // Add warning class if approaching limit
                if (length > maxLength * 0.9) {
                    $charCount.addClass('warning');
                } else {
                    $charCount.removeClass('warning');
                }
                
                // Disable if over limit
                if (length > maxLength) {
                    $charCount.addClass('error');
                    $current.text(maxLength);
                } else {
                    $charCount.removeClass('error');
                }
            });
            
            // Trigger initial count
            $customPrompt.trigger('input');
        },

        /**
         * Handle custom prompt change
         */
        handleCustomPromptChange: function() {
            var $customPrompt = $(this);
            var value = $customPrompt.val();
            var $preview = $('.ai-share-preview-content p');
            
            if (value) {
                $preview.text('Custom prompt will be used: "' + value + '"');
            } else {
                $preview.text('Share button will appear on the frontend.');
            }
        },



        /**
         * Get meta box data
         */
        getMetaBoxData: function() {
            var data = {
                enabled: $('#ai_share_enabled').is(':checked'),
                customPrompt: $('#ai_share_custom_prompt').val()
            };
            
            return data;
        },

        /**
         * Set meta box data
         */
        setMetaBoxData: function(data) {
            if (data.enabled !== undefined) {
                $('#ai_share_enabled').prop('checked', data.enabled).trigger('change');
            }
            
            if (data.customPrompt !== undefined) {
                $('#ai_share_custom_prompt').val(data.customPrompt).trigger('input');
            }
        },

        /**
         * Validate meta box data
         */
        validateMetaBoxData: function() {
            var $customPrompt = $('#ai_share_custom_prompt');
            var value = $customPrompt.val();
            var errors = [];
            
            // Check character limit
            if (value && value.length > 500) {
                errors.push('Custom prompt cannot exceed 500 characters.');
            }
            
            // Check for invalid characters
            if (value && /[<>]/.test(value)) {
                errors.push('Custom prompt contains invalid characters.');
            }
            
            return errors;
        },

        /**
         * Show validation errors (disabled - validation happens on post save)
         */
        showValidationErrors: function(errors) {
            // Validation happens when post is saved via WordPress
        },

        /**
         * Clear validation errors (disabled)
         */
        clearValidationErrors: function() {
            // No AJAX validation errors to clear
        },

        /**
         * Save meta box data (disabled - saves only on post update)
         */
        saveMetaBoxData: function() {
            // Settings are saved when the post is updated via WordPress
            // This prevents AJAX errors and follows WordPress workflow
            return true;
        },

        /**
         * Show success message (disabled - no AJAX saves)
         */
        showSuccessMessage: function(message) {
            // No AJAX saves, so no success messages needed
        },

        /**
         * Show error message (disabled - no AJAX saves)
         */
        showErrorMessage: function(message) {
            // No AJAX saves, so no error messages needed
        },

        /**
         * Show message (disabled - no AJAX saves)
         */
        showMessage: function(message, type) {
            // No AJAX saves, so no messages needed
        },

        /**
         * Setup auto-save (disabled - saves only on post update)
         */
        setupAutoSave: function() {
            // Auto-save is disabled - settings will be saved when post is updated
            // This prevents AJAX errors and ensures proper WordPress workflow
        },

        /**
         * Setup keyboard shortcuts
         */
        setupKeyboardShortcuts: function() {
            // Keyboard shortcuts disabled - settings save with post update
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
         * Setup responsive behavior
         */
        setupResponsive: function() {
            var self = this;
            
            // Handle window resize
            $(window).on('resize', function() {
                self.updateResponsiveClasses();
            });
            
            // Initial setup
            this.updateResponsiveClasses();
        },

        /**
         * Update responsive classes
         */
        updateResponsiveClasses: function() {
            var width = $(window).width();
            
            $('.ai-share-meta-box').each(function() {
                var $metaBox = $(this);
                
                // Remove existing responsive classes
                $metaBox.removeClass('ai-share-mobile ai-share-tablet ai-share-desktop');
                
                // Add appropriate class
                if (width < 768) {
                    $metaBox.addClass('ai-share-mobile');
                } else if (width < 1024) {
                    $metaBox.addClass('ai-share-tablet');
                } else {
                    $metaBox.addClass('ai-share-desktop');
                }
            });
        },

        /**
         * Setup accessibility features
         */
        setupAccessibility: function() {
            // Add ARIA labels
            $('#ai_share_enabled').attr('aria-label', 'Enable AI Share for this post');
            $('#ai_share_custom_prompt').attr('aria-label', 'Custom prompt for AI Share');
            
            // Add role attributes
            $('.ai-share-meta-box').attr('role', 'region');
            $('.ai-share-meta-box').attr('aria-label', 'AI Share Settings');
            
            // Add keyboard navigation
            $('.ai-share-meta-box input, .ai-share-meta-box textarea').on('keydown', function(e) {
                if (e.keyCode === 13) { // Enter key
                    e.preventDefault();
                    AIShareMetaBox.saveMetaBoxData();
                }
            });
        },

        /**
         * Setup performance optimizations
         */
        setupPerformance: function() {
            // Debounce input events
            this.debouncedInput = this.debounce(function() {
                AIShareMetaBox.saveMetaBoxData();
            }, 1000);
            
            // Throttle resize events
            this.throttledResize = this.throttle(function() {
                AIShareMetaBox.updateResponsiveClasses();
            }, 100);
        },

        /**
         * Debounce function
         */
        debounce: function(func, wait) {
            var timeout;
            return function executedFunction() {
                var later = function() {
                    clearTimeout(timeout);
                    func.apply(this, arguments);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        },

        /**
         * Throttle function
         */
        throttle: function(func, limit) {
            var inThrottle;
            return function() {
                var args = arguments;
                var context = this;
                if (!inThrottle) {
                    func.apply(context, args);
                    inThrottle = true;
                    setTimeout(function() {
                        inThrottle = false;
                    }, limit);
                }
            };
        }
    };

    // Initialize when document is ready
    $(document).ready(function() {
        AIShareMetaBox.init();
        AIShareMetaBox.setupTooltips();
        AIShareMetaBox.setupResponsive();
        AIShareMetaBox.setupAccessibility();
        AIShareMetaBox.setupPerformance();
    });

    // Make AIShareMetaBox available globally
    window.AIShareMetaBox = AIShareMetaBox;

})(jQuery);
