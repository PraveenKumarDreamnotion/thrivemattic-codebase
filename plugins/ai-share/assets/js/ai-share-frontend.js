/**
 * AI Share Frontend JavaScript
 *
 * @package AI_Share
 * @since 1.0.0
 */

(function($) {
    'use strict';

    // AI Share Frontend Object
    var AIShareFrontend = {
        
        /**
         * Initialize the frontend functionality
         */
        init: function() {
            this.bindEvents();
            this.setupAnalytics();
        },

        /**
         * Bind event handlers
         */
        bindEvents: function() {
            // Track share button clicks
            $(document).on('click', '.ai-share-link', this.handleShareClick);
            
            // Handle button states
            $(document).on('mouseenter', '.ai-share-link', this.handleButtonHover);
            $(document).on('mouseleave', '.ai-share-link', this.handleButtonLeave);
        },

        /**
         * Setup analytics tracking
         */
        setupAnalytics: function() {
            // Check if analytics is enabled
            if (typeof aiShareFrontend !== 'undefined' && aiShareFrontend.analyticsEnabled) {
                this.analyticsEnabled = true;
            }
        },

        /**
         * Handle share button click
         */
        handleShareClick: function(e) {
            // Prevent duplicate tracking
            if ($(this).hasClass('tracking')) {
                return;
            }
            
            var $button = $(this).closest('.ai-share-button, .ai-share-sticky-button');
            var postId = $button.data('post-id');
            
            // Mark as tracking to prevent duplicates
            $(this).addClass('tracking');
            
            // Add loading state
            $button.addClass('loading');
            
            // Track the share if analytics is enabled
            if (AIShareFrontend.analyticsEnabled) {
                AIShareFrontend.trackShare(postId, $button);
            } else {
                // Remove loading state after a short delay
                setTimeout(function() {
                    $button.removeClass('loading');
                    $(this).removeClass('tracking');
                }, 500);
            }
        },

        /**
         * Track share analytics
         */
        trackShare: function(postId, $button) {
            $.ajax({
                url: aiShareFrontend.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'ai_share_track',
                    post_id: postId,
                    nonce: aiShareFrontend.nonce
                },
                success: function(response) {
                    $button.removeClass('loading');
                    $button.find('.ai-share-link').removeClass('tracking');
                    
                    if (response.success) {
                        // Show success state briefly
                        $button.addClass('success');
                        setTimeout(function() {
                            $button.removeClass('success');
                        }, 2000);
                        
                        // Log success
                        if (console && console.log) {
                            console.log('AI Share: Share tracked successfully');
                        }
                    } else {
                        // Show error state
                        $button.addClass('error');
                        setTimeout(function() {
                            $button.removeClass('error');
                        }, 3000);
                        
                        // Log error
                        if (console && console.error) {
                            console.error('AI Share: Error tracking share', response.data);
                        }
                    }
                },
                error: function(xhr, status, error) {
                    $button.removeClass('loading');
                    $button.find('.ai-share-link').removeClass('tracking');
                    $button.addClass('error');
                    
                    setTimeout(function() {
                        $button.removeClass('error');
                    }, 3000);
                    
                    // Log error
                    if (console && console.error) {
                        console.error('AI Share: AJAX error', error);
                    }
                }
            });
        },

        /**
         * Handle button hover
         */
        handleButtonHover: function() {
            var $button = $(this).closest('.ai-share-button');
            $button.addClass('hover');
        },

        /**
         * Handle button leave
         */
        handleButtonLeave: function() {
            var $button = $(this).closest('.ai-share-button');
            $button.removeClass('hover');
        },

        /**
         * Get share button for external use
         */
        getShareButton: function(postId) {
            return $('.ai-share-button[data-post-id="' + postId + '"]');
        },

        /**
         * Get share URL for external use
         */
        getShareUrl: function(postId) {
            var $button = this.getShareButton(postId);
            var $link = $button.find('.ai-share-link');
            return $link.attr('href');
        },

        /**
         * Programmatically trigger share
         */
        triggerShare: function(postId) {
            var $button = this.getShareButton(postId);
            if ($button.length) {
                $button.find('.ai-share-link').trigger('click');
            }
        },

        /**
         * Update button text
         */
        updateButtonText: function(postId, text) {
            var $button = this.getShareButton(postId);
            if ($button.length) {
                $button.find('.ai-share-text').text(text);
            }
        },

        /**
         * Update button style
         */
        updateButtonStyle: function(postId, style) {
            var $button = this.getShareButton(postId);
            if ($button.length) {
                // Remove existing style classes
                $button.removeClass('ai-share-style-default ai-share-style-minimal ai-share-style-rounded');
                // Add new style class
                $button.addClass('ai-share-style-' + style);
            }
        },

        /**
         * Show loading state
         */
        showLoading: function(postId) {
            var $button = this.getShareButton(postId);
            if ($button.length) {
                $button.addClass('loading');
            }
        },

        /**
         * Hide loading state
         */
        hideLoading: function(postId) {
            var $button = this.getShareButton(postId);
            if ($button.length) {
                $button.removeClass('loading');
            }
        },

        /**
         * Show success state
         */
        showSuccess: function(postId) {
            var $button = this.getShareButton(postId);
            if ($button.length) {
                $button.addClass('success');
                setTimeout(function() {
                    $button.removeClass('success');
                }, 2000);
            }
        },

        /**
         * Show error state
         */
        showError: function(postId) {
            var $button = this.getShareButton(postId);
            if ($button.length) {
                $button.addClass('error');
                setTimeout(function() {
                    $button.removeClass('error');
                }, 3000);
            }
        },

        /**
         * Get analytics data
         */
        getAnalytics: function() {
            if (!this.analyticsEnabled) {
                return null;
            }

            var analytics = {
                totalShares: $('.ai-share-button').length,
                enabledButtons: $('.ai-share-button').filter(function() {
                    return !$(this).hasClass('loading') && !$(this).hasClass('error');
                }).length
            };

            return analytics;
        },

        /**
         * Utility function to check if element is in viewport
         */
        isInViewport: function(element) {
            var rect = element.getBoundingClientRect();
            return (
                rect.top >= 0 &&
                rect.left >= 0 &&
                rect.bottom <= (window.innerHeight || document.documentElement.clientHeight) &&
                rect.right <= (window.innerWidth || document.documentElement.clientWidth)
            );
        },

        /**
         * Lazy load share buttons when they come into viewport
         */
        setupLazyLoading: function() {
            var self = this;
            
            // Check if Intersection Observer is supported
            if ('IntersectionObserver' in window) {
                var observer = new IntersectionObserver(function(entries) {
                    entries.forEach(function(entry) {
                        if (entry.isIntersecting) {
                            var $button = $(entry.target);
                            if (!$button.hasClass('loaded')) {
                                $button.addClass('loaded');
                                // Trigger any lazy loading logic here
                            }
                        }
                    });
                });

                // Observe all share buttons
                $('.ai-share-button').each(function() {
                    observer.observe(this);
                });
            }
        },

        /**
         * Handle keyboard navigation
         */
        setupKeyboardNavigation: function() {
            $(document).on('keydown', '.ai-share-link', function(e) {
                // Enter or Space key
                if (e.keyCode === 13 || e.keyCode === 32) {
                    e.preventDefault();
                    $(this).trigger('click');
                }
            });
        },

        /**
         * Setup accessibility features
         */
        setupAccessibility: function() {
            // Add ARIA labels if not present
            $('.ai-share-link').each(function() {
                var $link = $(this);
                if (!$link.attr('aria-label')) {
                    var text = $link.find('.ai-share-text').text();
                    $link.attr('aria-label', text + ' - Opens in new window');
                }
            });

            // Add role attributes
            $('.ai-share-button').attr('role', 'button');
            $('.ai-share-link').attr('role', 'button');
        },

        /**
         * Handle responsive behavior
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
            
            $('.ai-share-button').each(function() {
                var $button = $(this);
                
                // Remove existing responsive classes
                $button.removeClass('ai-share-mobile ai-share-tablet ai-share-desktop');
                
                // Add appropriate class
                if (width < 768) {
                    $button.addClass('ai-share-mobile');
                } else if (width < 1024) {
                    $button.addClass('ai-share-tablet');
                } else {
                    $button.addClass('ai-share-desktop');
                }
            });
        },

        /**
         * Setup performance optimizations
         */
        setupPerformance: function() {
            // Debounce share tracking
            this.debouncedTrack = this.debounce(this.trackShare, 300);
            
            // Throttle hover events
            this.throttledHover = this.throttle(this.handleButtonHover, 100);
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
        AIShareFrontend.init();
        AIShareFrontend.setupLazyLoading();
        AIShareFrontend.setupKeyboardNavigation();
        AIShareFrontend.setupAccessibility();
        AIShareFrontend.setupResponsive();
        AIShareFrontend.setupPerformance();
    });

    // Make AIShareFrontend available globally
    window.AIShareFrontend = AIShareFrontend;

})(jQuery);
