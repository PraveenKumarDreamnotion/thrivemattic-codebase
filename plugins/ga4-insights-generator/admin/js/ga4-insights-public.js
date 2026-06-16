function handleAjaxError(xhr, status, error) {
    // Enhanced error logging with request details
    console.group('GA4 Insights - Report Generation Error');
    console.log('Status:', status);
    console.log('Error:', error);
    console.log('Response:', xhr.responseText);
    console.log('Status Code:', xhr.status);
    console.log('Headers:', xhr.getAllResponseHeaders());
    console.groupEnd();

    // Force create error container if it doesn't exist
    const $container = jQuery('.ga4-insights-container');
    const $errorDiv = jQuery('.ga4-insights-error');
    const $loadingDiv = jQuery('.ga4-insights-loading');

    if (!$errorDiv.length) {
        $loadingDiv.after('<div class="ga4-insights-error" style="display: none;"></div>');
    }

    let errorMessage = 'Failed to generate report. ';
    let isRetryable = true;
    
    try {
        // Handle 400 status specifically for GA4 requests
        if (xhr.status === 400) {
            const isMacOS = /Mac|iPhone|iPad/i.test(navigator.platform);
            errorMessage = isMacOS ? 
                'Failed to generate report due to a known issue on macOS. Please click "Try Again" to retry.' :
                'The GA4 report request failed. Please click "Try Again" to retry.';
            isRetryable = true;
            
            console.log('GA4 400 Error', {
                requestId: lastRequestId,
                retryCount: retryCount,
                platform: navigator.platform,
                isMacOS: isMacOS,
                timestamp: new Date().toISOString()
            });
        } else {
            try {
                const response = JSON.parse(xhr.responseText);
                if (response && response.data && response.data.message) {
                    errorMessage += response.data.message;
                    
                    if (response.data.code === 'token_expired') {
                        errorMessage = 'Your session has expired. Please refresh the page and try again.';
                        isRetryable = false;
                        setTimeout(() => {
                            window.location.reload();
                        }, 2000);
                    }
                }
            } catch (parseError) {
                console.error('Error parsing response:', parseError);
                errorMessage = 'An unexpected error occurred. Please try again.';
            }
        }
    } catch (e) {
        console.error('Error in handleAjaxError:', e);
        errorMessage = 'An unexpected error occurred. Please try again.';
    }

    // Ensure loading is hidden
    $loadingDiv.hide();
    
    // Show the error message
    showInlineRetryMessage(errorMessage, isRetryable);
}

function showInlineRetryMessage(message, isRetryable = true) {
    const $loadingElement = jQuery('.ga4-insights-loading');
    const $errorElement = jQuery('.ga4-insights-error');
    
    // Force show error container
    $errorElement.show();
    
    // Create retry message HTML
    const retryHtml = `
        <div class="ga4-retry-message" style="display: block !important;">
            <div class="ga4-error-text">
                ${message}
                ${retryCount > 0 ? `<br><small>(Attempt ${retryCount} of ${MAX_RETRIES})</small>` : ''}
            </div>
            ${isRetryable ? `
                <div class="ga4-retry-actions">
                    <button class="ga4-retry-inline-button button button-primary">Try Again</button>
                </div>
            ` : ''}
        </div>
    `;
    
    // Show error message with retry button
    $errorElement.html(retryHtml).show();
    
    // Remove any existing click handlers
    jQuery('.ga4-retry-inline-button').off('click');
    
    // Add event listener for retry button
    if (isRetryable) {
        jQuery('.ga4-retry-inline-button').on('click', async function() {
            $errorElement.hide();
            $loadingElement.show();
            await retryReportGeneration();
        });
    }
}

let lastReportData = null;
let retryCount = 0;
const MAX_RETRIES = 3;
let lastRequestId = null;

async function retryReportGeneration() {
    if (!lastReportData || retryCount >= MAX_RETRIES) {
        showErrorModal('Maximum retry attempts reached. Please refresh the page and try again.', false);
        return;
    }

    retryCount++;
    try {
        // Add delay before retry to avoid rapid requests
        await new Promise(resolve => setTimeout(resolve, 1000 * retryCount));
        await generateReport(lastReportData);
    } catch (error) {
        console.error('Retry failed:', error);
    }
}

function checkAjaxBlocked() {
    return new Promise((resolve) => {
        const testRequest = jQuery.ajax({
            url: ga4_insights_public.ajax_url,
            type: 'POST',
            data: {
                action: 'ga4_insights_test_connection',
                nonce: ga4_insights_public.nonce
            }
        });

        testRequest.always((xhr) => {
            resolve(xhr.status === 0 && xhr.statusText === 'error');
        });
    });
}

async function generateReport(reportData) {
    lastReportData = reportData;
    retryCount = 0;
    
    try {
        jQuery('.ga4-insights-error').hide();
        jQuery('.ga4-insights-loading').show();

        const requestId = Math.random().toString(36).substring(7);
        lastRequestId = requestId;
        const timestamp = new Date().getTime();

        // Add platform info to headers
        const headers = {
            'X-Requested-With': 'XMLHttpRequest',
            'Cache-Control': 'no-cache, no-store, must-revalidate, max-age=0',
            'Pragma': 'no-cache',
            'X-GA4-Request-ID': requestId,
            'X-GA4-Timestamp': timestamp,
            'X-GA4-Retry-Count': retryCount,
            'X-GA4-Platform': navigator.platform // Add platform info
        };

        const response = await jQuery.ajax({
            url: ga4_insights_public.ajax_url,
            type: 'POST',
            data: {
                ...reportData,
                action: 'ga4_insights_generate_report',
                nonce: ga4_insights_public.nonce,
                request_id: requestId,
                retry_count: retryCount,
                _: timestamp // Additional cache-busting
            },
            dataType: 'json',
            headers: headers,
            cache: false,
            timeout: 30000
        });

        if (response.success) {
            handleReportSuccess(response.data);
            lastReportData = null; // Clear stored data on success
            lastRequestId = null;
        } else {
            throw new Error(response.data?.message || 'Failed to generate report');
        }
    } catch (error) {
        console.error('GA4 Insights Error:', error);
        handleAjaxError({
            responseText: JSON.stringify({
                data: {
                    message: error.message,
                    code: error.message === 'token_expired' ? 'token_expired' : 'request_failed',
                    platform: navigator.platform
                }
            }),
            status: error.status || 400
        }, 'error', error);
    } finally {
        // Don't hide loading here - it's handled by error handler
    }
}

// Helper function to format dates
function formatDate(dateStr) {
    const date = new Date(dateStr);
    if (isNaN(date.getTime())) {
        throw new Error('Invalid date');
    }
    return date.toISOString().split('T')[0];
}

jQuery(document).ready(function($) {
    // Initialize error container
    if (!$('.ga4-insights-error').length) {
        $('#ga4-insights-generate-report').before('<div class="ga4-insights-error" style="display: none;"></div>');
    }

    $('#ga4-insights-generate-report').on('click', async function(e) {
        e.preventDefault();
        
        // Clear any existing error messages
        $('.ga4-insights-error').empty().hide();
        
        try {
            // Your existing report generation code...
            await generateReport({
                // ... your existing report data ...
            });
        } catch (error) {
            console.error('Failed to generate report:', error);
            handleAjaxError({
                status: 400,
                responseText: JSON.stringify({
                    data: { message: error.message }
                })
            }, 'error', error);
        }
    });
});

function ga4SavePrivacySettings() {
    const consent = document.getElementById('ga4-insights-analytics-consent').checked;
    const days = document.getElementById('ga4-insights-days').value;
    const comparison = document.getElementById('ga4-insights-comparison').value;
    
    // Save settings
    jQuery.ajax({
        url: ga4_insights_public.ajax_url,
        type: 'POST',
        data: {
            action: 'ga4_insights_save_privacy',
            nonce: ga4_insights_public.nonce,
            consent: consent,
            days: days,
            comparison: comparison
        },
        success: function(response) {
            if (response.success) {
                showPrivacyMessage('Settings saved successfully', 'success');
                setTimeout(() => {
                    ga4ClosePrivacyModal();
                    // Reload report if consent was given
                    if (consent) {
                        location.reload();
                    }
                }, 1500);
            } else {
                showPrivacyMessage('Failed to save settings', 'error');
            }
        },
        error: function() {
            showPrivacyMessage('Failed to save settings', 'error');
        }
    });
}

function ga4ClosePrivacyModal() {
    const modal = document.getElementById('ga4-insights-privacy-modal');
    if (modal) {
        modal.style.display = 'none';
    }
}

function showPrivacyMessage(message, type) {
    const messageEl = document.getElementById('ga4-insights-privacy-message');
    if (messageEl) {
        messageEl.textContent = message;
        messageEl.className = `privacy-message ${type}`;
        messageEl.style.display = 'block';
    }
} 