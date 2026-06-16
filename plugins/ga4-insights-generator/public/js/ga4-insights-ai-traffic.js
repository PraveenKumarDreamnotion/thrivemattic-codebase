/**
 * GA4 AI Traffic Tracking
 * 
 * Tracks traffic from AI Overviews, Featured Snippets, and People Also Ask results
 * Based on URL fragment pattern: #:~:text=
 * 
 * @package GA4_Insights_Generator
 * @since 1.0.0
 */

(function() {
    'use strict';

    /**
     * Extract snippet text from URL fragment
     * Based on method by Brodie Clark
     * 
     * @param {string} url - The full URL
     * @returns {object|null} Object with snippet_start and snippet_end, or null
     */
    function extractSnippetFromUrl(url) {
        try {
            // Check if URL contains the AI snippet pattern
            const match = url.match(/#:~:text=(.*)/);
            if (!match || !match[1]) {
                return null;
            }

            // Decode the URL component
            const entries = decodeURIComponent(match[1]);
            
            // Replace comma-space with placeholder, then commas with separator, then restore comma-space
            let frag = entries.replace(/, /g, '*').replace(/,/g, '...').replace(/\*/g, ', ');
            
            // Split by separator
            const splitArray = frag.split('...');
            
            if (splitArray.length < 2) {
                return null;
            }

            return {
                snippet_start: splitArray[0],
                snippet_end: splitArray.slice(1).join('...')
            };
        } catch (e) {
            console.error('GA4 AI Traffic: Error extracting snippet', e);
            return null;
        }
    }

    /**
     * Get snippet text from current page URL
     * 
     * @returns {object|null} Snippet data or null
     */
    function getSnippetFromCurrentUrl() {
        // Check current URL
        const currentUrl = window.location.href;
        const snippet = extractSnippetFromUrl(currentUrl);
        
        // Also check performance entries (for initial page load)
        if (!snippet && window.performance && window.performance.getEntries) {
            try {
                const entries = window.performance.getEntries();
                if (entries && entries.length > 0 && entries[0].name) {
                    const perfSnippet = extractSnippetFromUrl(entries[0].name);
                    if (perfSnippet) {
                        return perfSnippet;
                    }
                }
            } catch (e) {
                // Performance API might not be available
            }
        }
        
        return snippet;
    }

    /**
     * Send AI traffic data to GA4
     * 
     * @param {object} snippetData - Object with snippet_start and snippet_end
     */
    function sendToGA4(snippetData) {
        // Check if gtag is available
        if (typeof gtag === 'undefined') {
            // If gtag is not available, try to find GA4 measurement ID from dataLayer
            if (typeof window.dataLayer !== 'undefined' && window.dataLayer.length > 0) {
                // Look for config events with measurement IDs
                for (let i = 0; i < window.dataLayer.length; i++) {
                    const item = window.dataLayer[i];
                    if (item && item[0] === 'config' && item[1]) {
                        // Found a measurement ID, but we can't send events without gtag
                        // Log for debugging
                        console.log('GA4 AI Traffic: gtag not available, but GA4 detected. Please ensure gtag.js is loaded.');
                        return;
                    }
                }
            }
            console.log('GA4 AI Traffic: gtag not available. Skipping AI traffic tracking.');
            return;
        }

        // Truncate snippet text to 100 characters (GA4 event parameter limit)
        const snippetStart = snippetData.snippet_start.substring(0, 100);
        const snippetEnd = snippetData.snippet_end.substring(0, 100);

        // Send as custom event
        try {
            gtag('event', 'ai_traffic', {
                'snippet_text_start': snippetStart,
                'snippet_text_end': snippetEnd,
                'event_category': 'AI Traffic',
                'event_label': 'AI Overview/Featured Snippet/PAA'
            });

            // Also add to page_view if we can intercept it
            // Note: This requires the page_view to fire after this script
            // For better compatibility, we'll send it as a separate event
            console.log('GA4 AI Traffic: Event sent successfully', {
                snippet_start: snippetStart,
                snippet_end: snippetEnd
            });
        } catch (e) {
            console.error('GA4 AI Traffic: Error sending event', e);
        }
    }

    /**
     * Initialize AI traffic tracking
     */
    function initAITrafficTracking() {
        // Wait for DOM to be ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                checkAndTrack();
            });
        } else {
            checkAndTrack();
        }
    }

    /**
     * Check for AI traffic and track it
     */
    function checkAndTrack() {
        const snippetData = getSnippetFromCurrentUrl();
        
        if (snippetData) {
            // Wait a bit for gtag to be available (in case it loads after this script)
            setTimeout(function() {
                sendToGA4(snippetData);
            }, 500);
            
            // Also try after a longer delay in case gtag loads very late
            setTimeout(function() {
                sendToGA4(snippetData);
            }, 2000);
        }
    }

    // Initialize tracking
    initAITrafficTracking();

    // Also listen for hash changes (in case user navigates with hash)
    window.addEventListener('hashchange', function() {
        checkAndTrack();
    });

})();

