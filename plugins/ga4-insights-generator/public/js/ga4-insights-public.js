// Define share functions in global scope
window.ga4ShareReport = function() {
    const overlay = document.getElementById('sharePopupOverlay');
    const form = document.getElementById('shareReportForm');
    const messageContainer = document.getElementById('shareFormMessage');
    messageContainer.className = 'share-form-message'; // Reset message styling
    messageContainer.style.display = 'none'; // Hide any previous messages
    overlay.style.display = 'block';
};

window.ga4CloseSharePopup = function(event) {
    if (event) {
        if (event.target.id === 'sharePopupOverlay' || event.target.classList.contains('share-form-close')) {
            document.getElementById('sharePopupOverlay').style.display = 'none';
        }
    } else {
        document.getElementById('sharePopupOverlay').style.display = 'none';
    }
};

// Define close function in global scope (add this near the top with other window functions)
window.ga4CloseSubscribePopup = function() {
    const popup = document.getElementById('ga4-insights-subscribe-popup');
    if (popup) {
        popup.style.display = 'none';
    }
};

// Add this helper function at the top of the file
function getEncodedUpgradeUrl(email, propertyName) {
    const upgradeUrl = ga4_insights_public.upgrade_url;
    if (!upgradeUrl) return '';
    
    // Base64 encode the parameters
    const encodedEmail = btoa(encodeURIComponent(email || ''));
    const encodedProperty = btoa(encodeURIComponent(propertyName || ''));
    
    return `${upgradeUrl}?ue=${encodedEmail}&up=${encodedProperty}`;
}

// Add this function to get property details from database
async function getPropertyDetails(email) {
    const data = new FormData();
    data.append('action', 'ga4_insights_get_property_details');
    data.append('nonce', ga4_insights_public.nonce);
    data.append('email', email);

    try {
        const response = await fetch(ga4_insights_public.ajax_url, {
            method: 'POST',
            body: data,
            credentials: 'same-origin'
        });
        const result = await response.json();
        
        if (result.success && result.data) {
            return result.data;
        }
        return null;
    } catch (error) {
        console.error('Error fetching property details:', error);
        return null;
    }
}

// Update showShareMessage function
async function showShareMessage(message, isSuccess) {
    const messageContainer = document.getElementById('shareFormMessage');
    const modal = document.getElementById('sharePopupOverlay');
    if (!messageContainer) {
        console.warn('Message container not found');
        return;
    }
    messageContainer.innerHTML = message;
    messageContainer.style.display = 'block';
    messageContainer.className = 'share-form-message ' + (isSuccess ? 'success' : 'error');
    setTimeout(() => {
        if (messageContainer) {
            messageContainer.style.display = 'none';
        }
        if (modal) {
            modal.style.display = 'none';
        }
    }, 3000);
}

// Show loader function
function showShareLoader() {
    // Create loader if it doesn't exist
    if (!document.querySelector('.share-report-loader')) {
        const loader = document.createElement('div');
        loader.className = 'share-report-loader';
        loader.innerHTML = `
            <div class="loader-spinner"></div>
            <div class="loader-text">Sending report...</div>
        `;
        document.body.appendChild(loader);
    }
    
    // Show loader
    const loaderEl = document.querySelector('.share-report-loader');
    loaderEl.style.display = 'flex';
}

// Hide loader function
function hideShareLoader() {
    const loader = document.querySelector('.share-report-loader');
    if (loader) {
        loader.style.display = 'none';
    }
}

// Update ga4SendReport function
window.ga4SendReport = async function() {
    const emailInput = document.getElementById('shareReportEmail').value;
    const form = document.getElementById('shareReportForm');
    const messageContainer = document.getElementById('shareFormMessage');
    
    // Reset any previous messages
    messageContainer.style.display = 'none';
    messageContainer.className = 'share-form-message';
    
    // Split emails by comma and trim whitespace
    const emails = emailInput.split(',').map(email => email.trim()).filter(Boolean);
    
    // Validate email count
    if (emails.length > 5) {
        showShareMessage('Please enter no more than 5 email addresses', false);
        return;
    }
    
    // Validate each email
    const invalidEmails = emails.filter(email => !email.match(/^[^\s@]+@[^\s@]+\.[^\s@]+$/));
    if (invalidEmails.length > 0) {
        showShareMessage('Please enter valid email addresses', false);
        return;
    }

    // Add submitting class to show animation
    form.classList.add('submitting');

    // Get the report content and user details
    const reportContent = document.querySelector('.ga4-insights-report')?.innerHTML || '';
    const userEmail = document.getElementById('ga4_user_email')?.value || '';
    // Get property name from the report header
    const propertyName = document.querySelector('.report-title h2')?.textContent.replace('Analytics Report for ', '') || '';

    if (!reportContent) {
        showShareMessage('No report content found to share', false);
        form.classList.remove('submitting');
        return;
    }

    try {
        const response = await fetch(ga4_insights_public.ajax_url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                action: 'ga4_insights_share_report',
                nonce: ga4_insights_public.nonce,
                emails: JSON.stringify(emails),
                report_content: reportContent,
                property_name: propertyName,
                user_email: userEmail
            })
        });

        const data = await response.json();

        // GA4-DEBUG: surface the real Brevo error in the console (remove after debugging)
        if (data?.data?.debug) {
            console.error('[GA4 Brevo DEBUG — share report]', data.data.debug);
        }

        // Handle limit reached error specifically
        if (!data.success && data.data?.code === 'free_limit_reached') {
            showShareMessage(data.data.message, false);
            // Show upgrade popup if available
            if (typeof ga4ShowSubscribePopup === 'function') {
                ga4ShowSubscribePopup();
            }
            return;
        }

        showShareMessage(data.data.message, data.success);
        
        if (data.success) {
            // Hide the share button
            document.querySelector('.share-report-button').style.display = 'none';
            
            // Clear the email input and close popup after 2 seconds
            setTimeout(() => {
                document.getElementById('shareReportEmail').value = '';
                ga4CloseSharePopup();
            }, 2000);
        }
    } catch (error) {
        console.error('Error sharing report:', error);
        showShareMessage('An error occurred while sharing the report', false);
    } finally {
        form.classList.remove('submitting');
    }
};

(function($) {
    'use strict';

    let authWindow = null;
    let allProperties = [];
    let savedAccounts = [];
    let isReportQueued = false;
    let lastSignupTime = null;
    let lastSignupMessage = null;
    let signupId = null;

    // Initialize Google Sign-in
    function initGoogleSignIn() {
        const googleButton = document.getElementById('ga4-insights-google-signin');
        const consentCheckbox = document.getElementById('ga4-insights-consent');
        if (!document.querySelector('.ga4-insights-container')) return;
        if (!googleButton || !consentCheckbox) return;
        consentCheckbox.checked = true;
        googleButton.disabled = !consentCheckbox.checked;
        consentCheckbox.addEventListener('change', function() {
            googleButton.disabled = !this.checked;
            googleButton.style.opacity = this.checked ? '1' : '0.5';
        });
        // Restore click handler for Google sign-in
        googleButton.addEventListener('click', function() {
            if (!consentCheckbox.checked) return;
            const clientId = ga4_insights_public.google_client_id;
            const redirectUri = ga4_insights_public.ajax_url + '?action=ga4_insights_oauth_callback';
            const scopes = [
                'https://www.googleapis.com/auth/analytics.readonly',
                'https://www.googleapis.com/auth/userinfo.email'
            ].join(' ');
            const authUrl = `https://accounts.google.com/o/oauth2/v2/auth?` +
                `client_id=${encodeURIComponent(clientId)}` +
                `&redirect_uri=${encodeURIComponent(redirectUri)}` +
                `&response_type=code` +
                `&scope=${encodeURIComponent(scopes)}` +
                `&access_type=offline` +
                `&include_granted_scopes=true` +
                `&prompt=consent`;
            // Open the auth window in a popup
            const width = 600;
            const height = 600;
            const left = (window.innerWidth - width) / 2;
            const top = (window.innerHeight - height) / 2;
            const authWindow = window.open(
                authUrl,
                'google_auth',
                `width=${width},height=${height},left=${left},top=${top},resizable=yes,scrollbars=yes`
            );
            // Listen for OAuth callback from popup
            function messageHandler(event) {
                if (event.origin !== window.location.origin) return;
                if (event.data && event.data.type === 'ga4_oauth_callback' && event.data.code) {
                    window.removeEventListener('message', messageHandler);
                    // Try to close the popup, but suppress browser security warnings
                    if (authWindow) {
                        try { authWindow.close(); } catch (e) { /* Suppress COOP warning, see https://web.dev/coop-coep/ */ }
                    }
                    handleOAuthCallback(event.data.code);
                }
            }
            window.addEventListener('message', messageHandler);
        });
    }

    // Function to check if another user is active
    function checkActiveUserStatus() {
        const googleButton = document.getElementById('ga4-insights-google-signin');
        if (!googleButton) return;

        jQuery.ajax({
            url: ga4_insights_public.ajax_url,
            type: 'POST',
            data: {
                action: 'ga4_insights_check_active_user',
                nonce: ga4_insights_public.nonce
            },
            success: function(response) {
                if (response.success) {
                    if (response.data.is_active) {
                        // Disable the button and show message
                        googleButton.disabled = true;
                        googleButton.style.opacity = '0.5';
                        googleButton.style.cursor = 'not-allowed';
                        
                        // Create or update message container
                        let messageContainer = document.getElementById('ga4-insights-active-user-message');
                        if (!messageContainer) {
                            messageContainer = document.createElement('div');
                            messageContainer.id = 'ga4-insights-active-user-message';
                            messageContainer.className = 'ga4-insights-message';
                            googleButton.parentNode.insertBefore(messageContainer, googleButton.nextSibling);
                        }
                        messageContainer.textContent = 'Please wait a moment. Another user is currently generating a report on the server.';
                        messageContainer.style.display = 'block';

                        // Set up periodic check
                        setTimeout(checkActiveUserStatus, 10000); // Check every 10 seconds
                    } else {
                        // Enable the button and hide message
                        googleButton.disabled = false;
                        googleButton.style.opacity = '1';
                        googleButton.style.cursor = 'pointer';
                        
                        // Hide message if it exists
                        const messageContainer = document.getElementById('ga4-insights-active-user-message');
                        if (messageContainer) {
                            messageContainer.style.display = 'none';
                        }
                    }
                }
            },
            error: function(xhr, status, error) {
                console.error('GA4 Insights - Error checking active user status:', error);
                // Retry after error
                setTimeout(checkActiveUserStatus, 10000);
            }
        });
    }

    // Add CSS for all components
    const ga4InsightsStyles = document.createElement('style');
    ga4InsightsStyles.textContent = `
        .ga4-insights-message {
            margin-top: 10px;
            padding: 10px;
            background-color: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 4px;
            color: #495057;
            font-size: 14px;
            line-height: 1.4;
            text-align: center;
            display: none;
        }
        #ga4-insights-google-signin:disabled {
            transition: opacity 0.3s ease;
        }
        .ga4-insights-modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        .ga4-insights-modal-content {
            background-color: #fefefe;
            margin: 15% auto;
            padding: 25px;
            border: 1px solid #888;
            width: 90%;
            max-width: 600px;
            border-radius: 8px;
            position: relative;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .ga4-insights-modal-content h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 24px;
        }
        .ga4-insights-modal-content p {
            color: #34495e;
            line-height: 1.6;
            margin-bottom: 15px;
        }
        .ga4-insights-modal-content ol {
            margin: 15px 0;
            padding-left: 20px;
        }
        .ga4-insights-modal-content li {
            color: #34495e;
            margin-bottom: 10px;
            line-height: 1.4;
        }
        .timer-display {
            margin: 20px 0;
            font-size: 16px;
            color: #7f8c8d;
            text-align: center;
        }
        .countdown {
            font-weight: bold;
            color: #e74c3c;
        }
        .modal-buttons {
            text-align: center;
            margin-top: 25px;
        }
        .continue-button {
            padding: 12px 30px;
            background-color: #3498db;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s ease;
        }
        .continue-button:hover {
            background-color: #2980b9;
        }
    `;
    document.head.appendChild(ga4InsightsStyles);

    // Function to check Google sign-in status and control button state
    function checkGoogleSignInStatus() {
        const googleButton = document.getElementById('ga4-insights-google-signin');
        if (!googleButton) return;

        jQuery.ajax({
            url: ga4_insights_public.ajax_url,
            type: 'POST',
            data: {
                action: 'ga4_insights_check_realtime_status',
                nonce: ga4_insights_public.nonce
            },
            success: function(response) {
                if (response.success) {
                    const currentTime = response.data.signed_in ? response.data.signup_time : null;
                    
                    // Always log the initial state
                    if (lastSignupTime === null) {
                        if (response.data.signed_in) {
                            const message = 'User has signed up with Google at: ' + response.data.signup_time;
                            console.log(message);
                            lastSignupMessage = message;
                            localStorage.setItem('ga4_last_signup_time', response.data.signup_time);
                            
                            // Disable button and show waiting message
                            disableGoogleButton('Please wait a moment. Another user is currently generating a report on the server.');
                        } else {
                            const message = 'No user has signed up with Google at this time';
                            console.log(message);
                            lastSignupMessage = message;
                            localStorage.removeItem('ga4_last_signup_time');
                            
                            // Enable button and hide waiting message
                            enableGoogleButton();
                        }
                        lastSignupTime = currentTime;
                    }
                    // Only update if the status has changed
                    else if (currentTime !== lastSignupTime) {
                        lastSignupTime = currentTime;
                        
                        if (response.data.signed_in) {
                            const message = 'User has signed up with Google at: ' + response.data.signup_time;
                            if (message !== lastSignupMessage) {
                                console.log(message);
                                lastSignupMessage = message;
                                localStorage.setItem('ga4_last_signup_time', response.data.signup_time);
                                
                                // Disable button and show waiting message
                                disableGoogleButton('Please wait a moment. Another user is currently generating a report on the server.');
                            }
                        } else {
                            const message = 'No user has signed up with Google at this time';
                            if (message !== lastSignupMessage) {
                                console.log(message);
                                lastSignupMessage = message;
                                localStorage.removeItem('ga4_last_signup_time');
                                
                                // Enable button and hide waiting message
                                enableGoogleButton();
                            }
                        }
                    }
                }
            },
            error: function(xhr, status, error) {
                console.error('GA4 Insights - Error checking Google sign-in status:', error);
            }
        });
    }

    // Function to disable Google sign-in button and show waiting message
    function disableGoogleButton(message) {
        const googleButton = document.getElementById('ga4-insights-google-signin');
        if (!googleButton) return;

        // Check if progress div is visible - if so, don't show waiting message
        const progressDiv = document.querySelector('div#ga4-insights-progress');
        const isProgressVisible = progressDiv && window.getComputedStyle(progressDiv).display !== 'none';
        
        // Check if report is visible - if so, don't show waiting message
        var reportDiv = document.getElementById('ga4-insights-result');
        if (reportDiv && window.getComputedStyle(reportDiv).display !== 'none') {
            // Report is visible, do not show the waiting message
            googleButton.disabled = true;
            googleButton.style.opacity = '0.5';
            googleButton.style.cursor = 'not-allowed';
            return;
        }

        if (isProgressVisible) {
            // Progress is visible, just disable the button but don't show waiting message
            googleButton.disabled = true;
            googleButton.style.opacity = '0.5';
            googleButton.style.cursor = 'not-allowed';
            return;
        }

        // Disable the button
        googleButton.disabled = true;
        googleButton.style.opacity = '0.5';
        googleButton.style.cursor = 'not-allowed';
        
        // Create or update waiting message
        let messageContainer = document.getElementById('ga4-insights-waiting-message');
        if (!messageContainer) {
            messageContainer = document.createElement('div');
            messageContainer.id = 'ga4-insights-waiting-message';
            messageContainer.className = 'ga4-insights-message ga4-insights-waiting-message';
            messageContainer.style.cssText = `
                color: #d63384;
                font-weight: 500;
                margin-top: 8px;
                font-size: 14px;
                text-align: center;
                padding: 8px;
                background-color: #f8f9fa;
                border: 1px solid #dee2e6;
                border-radius: 4px;
                display: block;
            `;
            googleButton.parentNode.insertBefore(messageContainer, googleButton.nextSibling);
        }
        messageContainer.textContent = message;
        messageContainer.style.display = 'block';
    }

    // Function to enable Google sign-in button and hide waiting message
    function enableGoogleButton() {
        const googleButton = document.getElementById('ga4-insights-google-signin');
        if (!googleButton) return;

        // Check if consent is given before enabling
        const consentCheckbox = document.getElementById('ga4-insights-consent');
        if (consentCheckbox && !consentCheckbox.checked) {
            return; // Don't enable if consent is not given
        }

        // Enable the button
        googleButton.disabled = false;
        googleButton.style.opacity = '1';
        googleButton.style.cursor = 'pointer';
        
        // Hide waiting message if it exists
        const messageContainer = document.getElementById('ga4-insights-waiting-message');
        if (messageContainer) {
            messageContainer.style.display = 'none';
        }
    }

    // Function to start real-time monitoring
    function startRealtimeMonitoring() {
        // Initial check
        checkGoogleSignInStatus();
        
        // Set up periodic monitoring every 5 seconds
        const monitoringInterval = setInterval(function() {
            // Only check if the page is visible (to save resources)
            if (!document.hidden) {
                checkGoogleSignInStatus();
            }
        }, 5000); // Check every 5 seconds

        // Store interval ID for cleanup
        window.ga4MonitoringInterval = monitoringInterval;

        // Clear interval when page is unloaded
        window.addEventListener('beforeunload', function() {
            if (window.ga4MonitoringInterval) {
                clearInterval(window.ga4MonitoringInterval);
            }
        });

        // Also clear interval when page becomes hidden (tab switch)
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                // Page is hidden, we can pause monitoring
                if (window.ga4MonitoringInterval) {
                    clearInterval(window.ga4MonitoringInterval);
                    window.ga4MonitoringInterval = null;
                }
            } else {
                // Page is visible again, restart monitoring if it was stopped
                if (!window.ga4MonitoringInterval) {
                    startRealtimeMonitoring();
                }
            }
        });

        // Fallback: Ensure monitoring is active after a delay
        setTimeout(function() {
            if (!window.ga4MonitoringInterval) {
                console.log('GA4 Insights - Restarting real-time monitoring (fallback)');
                startRealtimeMonitoring();
            }
        }, 10000); // Check after 10 seconds
    }

    // Function to create and show inactivity modal
    function showInactivityModal() {
        // Create modal if it doesn't exist
        if (!inactivityModal) {
            inactivityModal = document.createElement('div');
            inactivityModal.className = 'ga4-insights-modal';
            inactivityModal.innerHTML = `
                <div class="ga4-insights-modal-content">
                    <h3>Complete Your Analytics Report Setup</h3>
                    <p>To proceed with generating your Google Analytics report, please:</p>
                    <ol>
                        <li>Select your Google Analytics account</li>
                        <li>Choose your desired property</li>
                        <li>Click the "Generate Google Analytics Report" button</li>
                    </ol>
                    <p>This will ensure you receive the most accurate and relevant analytics data for your website.</p>
                    <div class="timer-display">Session will refresh in <span class="countdown">30</span> seconds</div>
                    <div class="modal-buttons">
                        <button class="continue-button">Continue Session</button>
                    </div>
                </div>
            `;
            document.body.appendChild(inactivityModal);

            // Add event listener for continue button
            inactivityModal.querySelector('.continue-button').addEventListener('click', function() {
                clearInactivityTimers();
                inactivityModal.style.display = 'none';
                resetInactivityTimer();
            });
        }

        // Show modal
        inactivityModal.style.display = 'block';

        // Start accurate countdown timer
        let timeLeft = 30;
        const countdownElement = inactivityModal.querySelector('.countdown');
        const startTime = Date.now();

        // Clear any previous timer
        if (inactivityModalTimer) {
            clearInterval(inactivityModalTimer);
            inactivityModalTimer = null;
        }

        inactivityModalTimer = setInterval(() => {
            // Calculate elapsed time
            const elapsed = Math.floor((Date.now() - startTime) / 1000);
            timeLeft = 30 - elapsed;
            countdownElement.textContent = timeLeft > 0 ? timeLeft : 0;

            if (timeLeft <= 0) {
                clearInactivityTimers();
                // Remove any beforeunload event listeners
                window.onbeforeunload = null;
                // Clear any form data or state that might trigger the unsaved changes alert
                if (signupId) {
                    handleSignOut();
                }
                // Use a flag to indicate this is an automatic refresh
                sessionStorage.setItem('ga4_auto_refresh', 'true');
                // Refresh the page
                window.location.reload();
            }
        }, 1000);
    }

    // Function to check if account selection is visible and generate button is not clicked
    function shouldShowInactivityModal() {
        const accountSelect = document.querySelector('.account-select');
        const propertySelect = document.querySelector('.property-select');
        const generateButton = document.querySelector('#ga4-insights-generate-report');
        
        // Check if account selection is visible and generate button exists but hasn't been clicked
        return accountSelect && 
               accountSelect.style.display !== 'none' && 
               generateButton && 
               generateButton.style.display !== 'none' &&
               !generateButton.hasAttribute('data-clicked');
    }

    // Modify the showAccountSelection function
    function showAccountSelection(properties) {
        const container = $('#ga4-insights-account-selection');
        const select = container.find('select');
        select.empty();
        
        // Get unique accounts
        const accounts = {};
        properties.forEach(function(property) {
            accounts[property.accountId] = property.accountName;
        });
        
        select.append('<option value="">Select an account</option>');
        Object.entries(accounts).forEach(function([accountId, accountName]) {
            select.append(`<option value="${accountId}">${accountName}</option>`);
        });
        
        // Hide progress bar before showing account selection
        $('#ga4-insights-progress').hide();
        container.show();
        $('#ga4-insights-property-selection').hide();
        
        // Handle account selection
        select.off('change').on('change', function() {
            const accountId = $(this).val();
            if (accountId) {
                showPropertySelection(properties.filter(property => property.accountId === accountId));
            } else {
                $('#ga4-insights-property-selection').hide();
            }
        });
    }

    // Modify the showPropertySelection function
    function showPropertySelection(properties) {
        const container = $('#ga4-insights-property-selection');
        const select = container.find('select');
        select.empty();
        
        select.append('<option value="">Select a property</option>');
        properties.forEach(function(property) {
            select.append(`<option value="${property.propertyId}" data-property-name="${property.propertyName}">
                ${property.propertyName}
            </option>`);
        });
        
        container.show();
        $('#ga4-insights-generate-report').hide();
        
        // Handle property selection
        select.off('change').on('change', function() {
            const propertyId = $(this).val();
            if (propertyId) {
                const selectedOption = $(this).find('option:selected');
                const propertyName = selectedOption.data('property-name');
                $('#ga4-insights-generate-report').show();
                // Store both the property ID and name for later use
                $('#ga4-insights-generate-report')
                    .data('property-id', propertyId)
                    .data('property-name', propertyName);
                
                // Start inactivity timer when generate button is shown
                // resetInactivityTimer();
            } else {
                $('#ga4-insights-generate-report').hide();
            }
        });
    }

    // Show progress indicator with progress bar
    function showProgress(message, startProgress = true, initialProgress = 0) {
        const progressBar = $('#ga4-insights-progress .progress-bar');
        const progressPercentage = $('#ga4-insights-progress .progress-percentage');
        
        // Hide consent dialog when progress indicator becomes visible
        $('.ga4-insights-consent-section').hide();
        
        $('#ga4-insights-progress').show();
        $('#ga4-insights-progress .progress-message').text(message);
        
        // Only reset progress if no initial progress is specified
        if (initialProgress === 0) {
            progressBar.css('width', '0%');
            progressPercentage.text('0%');
        }
        
        if (startProgress) {
            simulateProgress();
        }
    }

    // Update progress message without resetting progress
    function updateProgressMessage(message) {
        $('#ga4-insights-progress .progress-message').text(message);
    }

    // Set specific progress percentage
    function setProgress(percentage) {
        const progressBar = $('#ga4-insights-progress .progress-bar');
        const progressPercentage = $('#ga4-insights-progress .progress-percentage');
        
        progressBar.css('width', percentage + '%');
        progressPercentage.text(percentage + '%');
    }

    // Hide progress indicator
    function hideProgress() {
        const progressBar = $('#ga4-insights-progress .progress-bar');
        const progressPercentage = $('#ga4-insights-progress .progress-percentage');
        
        // Clear any running progress interval
        if (window.progressInterval) {
            clearInterval(window.progressInterval);
            window.progressInterval = null;
        }
        
        // Complete the progress bar
        progressBar.css('width', '100%');
        progressPercentage.text('100%');
        
        // Hide after a short delay
        setTimeout(() => {
            $('#ga4-insights-progress').hide();
            // Reset progress bar
            progressBar.css('width', '0%');
            progressPercentage.text('0%');
        }, 500);
    }

    // Simulate progress
    function simulateProgress() {
        // Don't start progress simulation if report is queued
        if (isReportQueued) {
            return;
        }

        const progressBar = $('#ga4-insights-progress .progress-bar');
        const progressPercentage = $('#ga4-insights-progress .progress-percentage');
        let progress = 0;
        
        // Clear any existing interval
        if (window.progressInterval) {
            clearInterval(window.progressInterval);
        }
        
        // Store the interval reference globally
        window.progressInterval = setInterval(() => {
            // Stop if report becomes queued
            if (isReportQueued) {
                clearInterval(window.progressInterval);
                return;
            }

            if (progress < 85) {
                progress += 0.5;
                progress = Math.min(85, progress);
                
                progressBar.css('width', progress + '%');
                progressPercentage.text(Math.round(progress) + '%');
            }
        }, 300);
    }

    // Show result
    function showResult(reportContent) {
        const resultContainer = $('#ga4-insights-result');
        const resultContent = resultContainer.find('.result-content');
        
        // Clear previous content
        resultContent.empty();
        
        // Add the new content
        resultContent.html(reportContent);
        
        // Initialize tabs
        initTabs();
        
        // Show the container
        resultContainer.show();
        
        // Hide the progress indicator
        hideProgress();
        
        // Scroll to the result
        $('html, body').animate({
            scrollTop: resultContainer.offset().top - 50
        }, 500);

        // Add new code to move website audit section
        setTimeout(() => {
            const auditSection = document.querySelector(".ga4-insights-report .website-audit-section");
            const targetSection = document.querySelector(".ga4-insights-report .tab-content.dashboard .weekly_update_sec_btn");
            
            // Check if both elements exist before moving
            if (auditSection && targetSection) {
                targetSection.appendChild(auditSection);
            }
        }, 100);

        // After the report is displayed, calculate and update acquisition metric
        const updateAcquisitionMetric = () => {
            const metricCards = document.querySelectorAll('.metric-card');
            metricCards.forEach(card => {
                if (card.getAttribute('data-metric') === 'acquisition') {
                    const newUsersCard = document.querySelector('.metric-card[data-metric="newUsers"]');
                    const totalUsersCard = document.querySelector('.metric-card[data-metric="totalUsers"]');

                    if (newUsersCard && totalUsersCard) {
                        const newUsers = parseFloat(newUsersCard.querySelector('.metric-value').textContent.replace(/,/g, ''));
                        const totalUsers = parseFloat(totalUsersCard.querySelector('.metric-value').textContent.replace(/,/g, ''));

                        if (!isNaN(newUsers) && !isNaN(totalUsers) && totalUsers > 0) {
                            const acquisitionRate = (newUsers / totalUsers) * 100;
                            card.querySelector('.metric-value').textContent = acquisitionRate.toFixed(1) + '%';
                        }
                    }
                }
            });
        };

        // After the report is displayed, calculate and update engagement rate
        const updateEngagementRate = () => {
            const metricCards = document.querySelectorAll('.metric-card');
            metricCards.forEach(card => {
                if (card.getAttribute('data-metric') === 'engagement_rate') {
                    const engagedSessionsCard = document.querySelector('.metric-card[data-metric="engagedSessions"]');
                    const sessionsCard = document.querySelector('.metric-card[data-metric="sessions"]');

                    if (engagedSessionsCard && sessionsCard) {
                        const engagedSessions = parseFloat(engagedSessionsCard.querySelector('.metric-value').textContent.replace(/,/g, ''));
                        const totalSessions = parseFloat(sessionsCard.querySelector('.metric-value').textContent.replace(/,/g, ''));

                        if (!isNaN(engagedSessions) && !isNaN(totalSessions) && totalSessions > 0) {
                            const engagementRate = (engagedSessions / totalSessions) * 100;
                            card.querySelector('.metric-value').textContent = engagementRate.toFixed(1) + '%';
                        }
                    }
                }
            });
        };

        // Add retention rate calculation
        const updateRetentionRate = () => {
            const metricCards = document.querySelectorAll('.metric-card');
            metricCards.forEach(card => {
                if (card.getAttribute('data-metric') === 'retention_rate') {
                    const totalUsersCard = document.querySelector('.metric-card[data-metric="totalUsers"]');
                    const newUsersCard = document.querySelector('.metric-card[data-metric="newUsers"]');

                    if (totalUsersCard && newUsersCard) {
                        const totalUsers = parseFloat(totalUsersCard.querySelector('.metric-value').textContent.replace(/,/g, ''));
                        const newUsers = parseFloat(newUsersCard.querySelector('.metric-value').textContent.replace(/,/g, ''));
                        
                        if (!isNaN(totalUsers) && !isNaN(newUsers) && totalUsers > 0) {
                            const returningUsers = totalUsers - newUsers;
                            const retentionRate = (returningUsers / totalUsers) * 100;
                            card.querySelector('.metric-value').textContent = retentionRate.toFixed(1) + '%';
                        }
                    }
                }
            });
        };

        // Add bounce rate calculation
        const updateBounceRate = () => {
            const metricCards = document.querySelectorAll('.metric-card');
            metricCards.forEach(card => {
                if (card.getAttribute('data-metric') === 'bounceRate') {
                    const engagedSessionsCard = document.querySelector('.metric-card[data-metric="engagedSessions"]');
                    const sessionsCard = document.querySelector('.metric-card[data-metric="sessions"]');

                    if (engagedSessionsCard && sessionsCard) {
                        const engagedSessions = parseFloat(engagedSessionsCard.querySelector('.metric-value').textContent.replace(/,/g, ''));
                        const totalSessions = parseFloat(sessionsCard.querySelector('.metric-value').textContent.replace(/,/g, ''));
                        card.querySelector('.metric-value').textContent = calculateBounceRate(engagedSessions, totalSessions);
                    }
                }
            });
        };

        // Call all metric updates
        setTimeout(() => {
            updateAcquisitionMetric();
            updateEngagementRate();
            updateRetentionRate();
            updateBounceRate();
            adjustXAxisLabels();

            // Add new code to move metrics
            const insightsContainer = document.querySelector(".tab-content.dashboard .metrics-grid");
        
            if (insightsContainer) {
                // List of metric data attributes to move
                const metricsToMove = [
                    "screenpageviews",
                    "averagesessionduration",
                    "bouncerate",
                    "eventcount"
                ];

                metricsToMove.forEach(metric => {
                    const metricCard = document.querySelector(`.tab-content.analytics .metric-card[data-metric="${metric}"]`);
                    if (metricCard) {
                        insightsContainer.appendChild(metricCard);
                    }
                });
            }
        }, 100);
    }

    // Handle OAuth callback
    function handleOAuthCallback(code) {
        if (!code) {
            console.error('GA4 Insights: No authorization code received');
            showShareMessage('Authentication failed. Please try again.', false);
            return;
        }

        // Show initial progress
        showProgress('Authenticating...', false);
        setProgress(30);

        // Add error handling and retry logic
        const maxRetries = 3;
        let retryCount = 0;

        function makeRequest() {
            const formData = new FormData();
            formData.append('action', 'ga4_insights_process_form');
            formData.append('nonce', ga4_insights_public.nonce);
            formData.append('auth_code', code);

            // Add timestamp to prevent caching
            formData.append('_', Date.now());

            $.ajax({
                url: ga4_insights_public.ajax_url,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Cache-Control': 'no-cache',
                    'Pragma': 'no-cache'
                },
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                },
                success: function(response) {
                    if (response.success) {
                        // Display user_email and report_id below the form
                        var userEmail = response.data.user_info && response.data.user_info.email ? response.data.user_info.email : '';
                        var reportId = response.data.report_id ? response.data.report_id : '';
                        var sessionKey = response.data.session_key ? response.data.session_key : '';
                        updateUserInfo(userEmail, reportId, sessionKey);
                        setProgress(50);
                        updateProgressMessage('Fetching properties...');
                        getProperties();
                    } else {
                        handleError(response.data?.message || 'Authentication failed');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('GA4 Insights Error:', {
                        status: xhr.status,
                        statusText: xhr.statusText,
                        responseText: xhr.responseText,
                        headers: xhr.getAllResponseHeaders()
                    });
                    
                    // Handle specific Cloudflare errors
                    if (xhr.status === 403) {
                        // Wait briefly and retry once for 403 errors
                        setTimeout(() => {
                            retryRequest(formData);
                        }, 1000);
                        return;
                    }
                    
                    if (retryCount < maxRetries) {
                        retryCount++;
                        const delay = Math.min(1000 * Math.pow(2, retryCount), 10000);
                        setTimeout(makeRequest, delay);
                    } else {
                        handleError('Failed to connect to the server. Please try again later.');
                    }
                }
            });
        }

        function retryRequest(formData) {
            $.ajax({
                url: ga4_insights_public.ajax_url + '?retry=1&_=' + Date.now(),
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Cache-Control': 'no-cache',
                    'Pragma': 'no-cache'
                },
                success: function(response) {
                    if (response.success) {
                        setProgress(50);
                        updateProgressMessage('Fetching properties...');
                        getProperties();
                    } else {
                        handleError(response.data?.message || 'Authentication failed');
                    }
                },
                error: function(xhr, status, error) {
                    handleError('Request blocked. Please check your Cloudflare settings or try again later.');
                }
            });
        }

        function handleError(message) {
            hideProgress();
            showShareMessage(message, false).catch(error => {
                console.error('Error showing error message:', error);
            });
            $('#ga4-insights-google-signin').show();
            
            // Reset consent section visibility
            $('.ga4-insights-consent-section').show();
        }

        makeRequest();
    }

    // Reset form
    function resetForm() {
        $('#ga4-insights-account-selection').hide();
        $('#ga4-insights-property-selection').hide();
        $('#ga4-insights-result').hide();
        $('#ga4-insights-progress').hide();
    }

    // Generate report for selected property
    function generateReport(propertyId) {
        // Get property name from data attribute
        const propertyName = $('#ga4-insights-generate-report').data('property-name');
        
        // Log the request data
        console.log('GA4 Insights - AJAX Request Data:', {
            action: 'ga4_insights_generate_report',
            nonce: ga4_insights_public.nonce,
            property_id: propertyId,
            property_name: propertyName,
            days: $('#ga4-insights-days').val() || 30,
            comparison: $('#ga4-insights-comparison').is(':checked')
        });

        // Hide consent section when starting report generation
        $('.ga4-insights-consent-section').hide();
        
        // Start progress updates
        updateReportProgress();
        
        console.log('Generating report for property:', propertyId, 'Name:', propertyName);
        showProgress('Initializing report generation...', false);
        setProgress(10);

        // Simulate detailed progress updates for different report sections
        function updateReportProgress() {
            const reportSteps = [
                { progress: 25, message: 'Fetching GA4 data...', duration: 5000 },
                { progress: 45, message: 'Processing metrics...', duration: 4000 },
                { progress: 65, message: 'Analyzing trends...', duration: 4000 },
                { progress: 85, message: 'Generating insights...', duration: 5000 },
                { progress: 99, message: 'Finalizing report...', duration: 20000 }
            ];

            let stepIndex = 0;
            
            function processNextStep() {
                // Don't process next step if report is queued
                if (isReportQueued) {
                    return;
                }

                if (stepIndex < reportSteps.length) {
                    const step = reportSteps[stepIndex];
                    
                    if (step.progress === 99) {
                        // Special handling for final phase (85% to 99%)
                        const startProgress = reportSteps[stepIndex - 1].progress; // 85%
                        const totalDiff = step.progress - startProgress; // 14%
                        const startTime = Date.now();
                        const duration = step.duration; // 20 seconds
                        
                        function updateFinalProgress() {
                            const elapsedTime = Date.now() - startTime;
                            if (elapsedTime < duration) {
                                // Calculate progress based on elapsed time
                                const progressPercent = elapsedTime / duration;
                                const currentProgress = startProgress + (totalDiff * progressPercent);
                                setProgress(Math.round(currentProgress));
                                setTimeout(updateFinalProgress, 500); // Update every 500ms
                            } else {
                                setProgress(99);
                                updateProgressMessage(step.message);
                            }
                        }
                        
                        updateFinalProgress();
                    } else {
                        // Normal steps (up to 85%)
                        const currentProgress = stepIndex > 0 ? reportSteps[stepIndex - 1].progress : 10;
                        const progressDiff = step.progress - currentProgress;
                        const intermediateSteps = 5;
                        
                        let intermediateIndex = 0;
                        function updateIntermediateProgress() {
                            if (intermediateIndex < intermediateSteps) {
                                const intermediateProgress = currentProgress + 
                                    (progressDiff * (intermediateIndex + 1) / intermediateSteps);
                                setProgress(Math.round(intermediateProgress));
                                intermediateIndex++;
                                setTimeout(updateIntermediateProgress, 1200);
                            } else {
                                setProgress(step.progress);
                                updateProgressMessage(step.message);
                                stepIndex++;
                                setTimeout(processNextStep, 1000);
                            }
                        }
                        
                        updateIntermediateProgress();
                    }
                }
            }
            
            processNextStep();
        }

        // Get days value from hidden input
        const days = parseInt($('#ga4-insights-days').val()) || 30;
        // Get comparison value from hidden input
        const comparison = $('#ga4-insights-comparison').val() === 'true';
        // Get ai_traffic value from hidden input
        const ai_traffic = $('#ga4-insights-ai-traffic').val() !== 'false';
        
        console.log('Report parameters:', { days, comparison, ai_traffic, propertyName });
        
        // Helper to get user email and session key from the DOM
        function getUserInfoFromDOM() {
            const userEmailDiv = document.querySelector('.ga4-insights-user-info .ga4-user-email');
            const sessionKeyDiv = document.querySelector('.ga4-insights-user-info .ga4-session-key');
            const userEmail = userEmailDiv ? userEmailDiv.textContent.replace('User Email:', '').trim() : '';
            const sessionKey = sessionKeyDiv ? sessionKeyDiv.textContent.replace('Session Key:', '').trim() : '';
            return { userEmail, sessionKey };
        }

        const { userEmail, sessionKey } = getUserInfoFromDOM();
        $.ajax({
            url: ga4_insights_public.ajax_url,
            type: 'POST',
            data: {
                action: 'ga4_insights_generate_report',
                nonce: ga4_insights_public.nonce,
                property_id: propertyId,
                property_name: propertyName,
                days: days,
                comparison: comparison,
                ai_traffic: ai_traffic,
                user_email: userEmail,
                session_key: sessionKey
            },
            success: function(response) {
                if (response.concurrent) {
                    // Set queued state
                    isReportQueued = true;

                    // Show concurrent generation message
                    const messageDiv = $('<div/>', {
                        class: 'concurrent-message',
                        text: response.message + ' Retrying in 60 seconds...'
                    }).css({
                        'margin-top': '10px',
                        'padding': '10px',
                        'background-color': '#fff3cd',
                        'border': '1px solid #ffeeba',
                        'border-radius': '4px',
                        'color': '#856404'
                    });
                    
                    $('#ga4-insights-progress').append(messageDiv);
                    
                    // Stop any existing progress simulation
                    if (window.progressInterval) {
                        clearInterval(window.progressInterval);
                    }
                    
                    // Set static waiting state
                    setProgress(15);
                    updateProgressMessage('Waiting in queue...');
                    
                    // Retry after 60 seconds (1 minute)
                    const retryTimer = $('<div/>', {
                        class: 'retry-timer',
                        text: '60'
                    }).css({
                        'margin-top': '5px',
                        'font-size': '12px',
                        'color': '#856404'
                    });
                    messageDiv.append(retryTimer);

                    // Update countdown timer
                    let timeLeft = 60;
                    const countdownInterval = setInterval(() => {
                        timeLeft--;
                        retryTimer.text(`Retrying in ${timeLeft} seconds...`);
                        if (timeLeft <= 0) {
                            clearInterval(countdownInterval);
                        }
                    }, 1000);

                    setTimeout(() => {
                        clearInterval(countdownInterval);
                        messageDiv.remove();
                        // Reset queued state
                        isReportQueued = false;
                        // Reset progress before retrying
                        setProgress(0);
                        generateReport(propertyId);
                    }, 60000);
                    
                    return;
                }

                // Check if this is an async response
                if (response.async && response.process_id) {
                    // Handle async processing
                    handleAsyncReportGeneration(response.process_id);
                    return;
                }

                // Reset queued state if response is successful
                isReportQueued = false;

                console.log('Report generation response:', response);
                if (response.success) {
                    // Complete the progress bar
                    setProgress(100);
                    updateProgressMessage('Report generation complete!');
                    setTimeout(() => {
                        hideProgress();
                        
                        // Store the current user data in session storage
                        if (response.data.user_data) {
                            sessionStorage.setItem('ga4_subscribe_user_email', response.data.user_data.user_email);
                            sessionStorage.setItem('ga4_subscribe_property_name', response.data.user_data.property_name);
                        }

                        // If response.data.content is a string, replace the property ID with property name
                        let reportContent = response.data.content;
                        if (typeof reportContent === 'string' && response.data.user_data) {
                            if (response.data.user_data.property_name) {
                                reportContent = reportContent.replace(
                                    /Analytics Report for Property properties\/\d+/, // Only replace if property_name is non-empty
                                    `Analytics Report for ${response.data.user_data.property_name}`
                                );
                            }
                        }

                        showResult(reportContent);

                        // Trigger sign-out after successful report generation
                        if (signupId) {
                            console.log('Triggering sign-out after successful report generation');
                            handleSignOut();
                        }
                    }, 500);
                } else {
                    hideProgress();
                    const errorMessage = response.data?.message || response.data || 'Failed to generate report';
                    const errorCode = response.data?.code || 'unknown';
                    const userData = response.data?.data || {};

                    // Trigger sign-out for all error cases
                    if (signupId) {
                        console.log('Triggering sign-out due to report generation error:', errorCode);
                        handleSignOut();
                    }

                    // Check if it's a 403 error
                    if (typeof response.data === 'string' && (response.data.includes('403') || response.data.includes('sufficient permissions'))) {
                        showErrorPopup(response.data, true);
                    } else {
                        // Create popup content based on error type
                        let popupContent = '';
                        if (errorCode === 'free_limit_reached') {
                            // Store the user data for the subscribe form
                            if (userData.user_email && userData.property_name) {
                                sessionStorage.setItem('ga4_subscribe_user_email', userData.user_email);
                                sessionStorage.setItem('ga4_subscribe_property_name', userData.property_name);
                            }
                            
                            popupContent = `
                                <div class="ga4-limit-reached">
                                    <h3>Report Limit Reached</h3>
                                    <p>${errorMessage}</p>
                                    <button class="website-audit-button" onclick="ga4ShowSubscribePopup()">
                                        <span class="audit-icon">📊</span> Get Weekly Updates
                                    </button>
                                </div>`;
                            // Show the original error popup for limit reached
                            let popup = document.getElementById('ga4-error-popup');
                            if (!popup) {
                                popup = document.createElement('div');
                                popup.id = 'ga4-error-popup';
                                popup.className = 'ga4-insights-modal';
                                document.body.appendChild(popup);
                            }
                            popup.innerHTML = `
                                <div class="ga4-insights-modal-content">
                                    <span class="ga4-insights-modal-close" onclick="closeErrorPopup()">&times;</span>
                                    ${popupContent}
                                </div>`;
                            popup.style.display = 'block';
                        } else if (errorCode === 'free_limit_reached_subscribed') {
                            popupContent = `
                                <div class="ga4-limit-reached">
                                    <h3>Report Limit Reached</h3>
                                    <p>${errorMessage}</p>
                                </div>`;
                            // Show the original error popup for subscribed limit reached
                            let popup = document.getElementById('ga4-error-popup');
                            if (!popup) {
                                popup = document.createElement('div');
                                popup.id = 'ga4-error-popup';
                                popup.className = 'ga4-insights-modal';
                                document.body.appendChild(popup);
                            }
                            popup.innerHTML = `
                                <div class="ga4-insights-modal-content">
                                    <span class="ga4-insights-modal-close" onclick="closeErrorPopup()">&times;</span>
                                    ${popupContent}
                                </div>`;
                            popup.style.display = 'block';
                        } else if (errorCode === 'paid_limit_reached') {
                            popupContent = `
                                <div class="ga4-limit-reached">
                                    <h3>Weekly Limit Reached</h3>
                                    <p>${errorMessage}</p>
                                </div>`;
                            // Show the original error popup for paid limit reached
                            let popup = document.getElementById('ga4-error-popup');
                            if (!popup) {
                                popup = document.createElement('div');
                                popup.id = 'ga4-error-popup';
                                popup.className = 'ga4-insights-modal';
                                document.body.appendChild(popup);
                            }
                            popup.innerHTML = `
                                <div class="ga4-insights-modal-content">
                                    <span class="ga4-insights-modal-close" onclick="closeErrorPopup()">&times;</span>
                                    ${popupContent}
                                </div>`;
                            popup.style.display = 'block';
                        } else {
                            // Use the new detailed error popup for other errors
                            showErrorPopup(errorMessage, true);
                        }
                    }
                }
            },
            error: function(xhr, status, error) {
                // Reset queued state on error
                isReportQueued = false;
                console.error('Report generation error:', { status, error, xhr });
                hideProgress();

                // Trigger sign-out for AJAX errors
                if (signupId) {
                    console.log('Triggering sign-out due to AJAX error');
                    handleSignOut();
                }

                showErrorPopup('Failed to generate report. Please try again.', true);
            }
        });
    }

    // Add this function to handle cleanup when report generation is interrupted
    function handleReportInterruption() {
        if (signupId) {
            console.log('Triggering sign-out due to report generation interruption');
            handleSignOut();
        }
    }

    // Add event listener for when user leaves the page during report generation
    window.addEventListener('beforeunload', function(e) {
        // Only show the unsaved changes alert if it's not an automatic refresh
        if (!sessionStorage.getItem('ga4_auto_refresh')) {
            if (isReportQueued || document.querySelector('#ga4-insights-progress').style.display !== 'none') {
                handleReportInterruption();
            }
            if (signupId) {
                handleSignOut(e);
            }
        } else {
            // Clear the auto refresh flag
            sessionStorage.removeItem('ga4_auto_refresh');
        }
    });

    // Document ready
    $(function() {
        // Add the new handler inside document ready with event delegation
        $(document).on('click', '#ga4-insights-generate-report', function() {
            const propertyId = $(this).data('property-id');
            console.log('Generate report button clicked, property ID:', propertyId);
            if (propertyId) {
                generateReport(propertyId);
            } else {
                console.log('No property ID found');
            }
        });

        // Only load saved accounts if existing_user is true
        const existingUser = $('#ga4-insights-existing-user').val() === 'true';
        if (existingUser) {
            loadSavedAccounts();
        }

        // Add click handler for share form close button
        document.querySelector('.share-form-close')?.addEventListener('click', ga4CloseSharePopup);

        // Update the event listener to use the global function
        $(document).on('click', '#ga4-insights-subscribe-popup .ga4-insights-popup-close', function(e) {
            e.preventDefault();
            window.ga4CloseSubscribePopup();
        });

        // Optional: Add click handler for clicking outside the popup
        $(document).on('click', '#ga4-insights-subscribe-popup', function(e) {
            if (e.target === this) {
                window.ga4CloseSubscribePopup();
            }
        });
    });

    function initTabs() {
        const tabButtons = document.querySelectorAll('.tab-button');
        const tabContents = document.querySelectorAll('.tab-content');
        
        tabButtons.forEach(button => {
            button.addEventListener('click', () => {
                // Remove active class from all buttons and contents
                tabButtons.forEach(btn => btn.classList.remove('active'));
                tabContents.forEach(content => content.classList.remove('active'));
                
                // Add active class to clicked button and corresponding content
                button.classList.add('active');
                const tabId = button.getAttribute('data-tab');
                document.querySelector(`.tab-content.${tabId}`).classList.add('active');
            });
        });
    }

    // Function to hide selection sections when report is generated
    function hideSelectionSections() {
        const sectionsToHide = [
            '#ga4-insights-google-signin',
            '#ga4-insights-account-selection',
            '#ga4-insights-property-selection'
        ];
        
        sectionsToHide.forEach(selector => {
            const element = document.querySelector(selector);
            if (element) {
                // Add the hiding class to trigger transition
                element.classList.add('hiding');
                
                // After transition completes, set display none
                setTimeout(() => {
                    element.style.display = 'none';
                }, 500); // Match this with CSS transition duration
            }
        });
    }

    // Add event listener for report generation
    document.addEventListener('DOMContentLoaded', function() {
        const generateButton = document.getElementById('ga4-insights-generate-report');
        if (generateButton) {
            generateButton.addEventListener('click', function() {
                // Start hiding animation immediately after click
                hideSelectionSections();
            });
        }
        
        // Also hide sections if report is already present
        const report = document.querySelector('.ga4-insights-report');
        if (report) {
            hideSelectionSections();
        }

        // Initialize Google Sign-in and start real-time monitoring
        initGoogleSignIn();

        // Add observer to hide signin and waiting message when progress becomes visible
        const progressDiv = document.querySelector('div#ga4-insights-progress');
        const signinDiv = document.querySelector('#ga4-insights-google-signin');
        const waitingMessageDiv = document.querySelector('div#ga4-insights-waiting-message');

        // Create an observer to watch for changes in the style attribute
        const observer = new MutationObserver(function () {
            const isVisible = window.getComputedStyle(progressDiv).display !== 'none';

            if (isVisible) {
                if (signinDiv) signinDiv.style.display = 'none';
                if (waitingMessageDiv) waitingMessageDiv.style.display = 'none';
            }
        });

        // Start observing changes to the style attribute of progressDiv
        if (progressDiv) {
            observer.observe(progressDiv, { attributes: true, attributeFilter: ['style'] });
        }
    });

    // Subscribe popup functions
    window.ga4ShowSubscribePopup = function() {
        // Hide the error/limit message popup first
        const errorPopup = document.getElementById('ga4-error-popup');
        if (errorPopup) {
            errorPopup.style.display = 'none';
        }

        // Show the subscribe popup
        const popup = document.getElementById('ga4-insights-subscribe-popup');
        if (popup) {
            // Get stored user data (GA4 authenticated user)
            const userEmail = sessionStorage.getItem('ga4_subscribe_user_email');
            const propertyName = sessionStorage.getItem('ga4_subscribe_property_name');
            
            // Find form inputs
            const emailInput = popup.querySelector('input[name="subscriber_email"]'); // Changed from user_email
            const userEmailInput = popup.querySelector('input[name="user_email"]'); // Hidden field for GA4 user
            const propertyInput = popup.querySelector('input[name="property_name"]');
            
            // Set GA4 user email in hidden field
            if (userEmailInput && userEmail) {
                userEmailInput.value = userEmail;
            }
            
            // Set property name
            if (propertyInput && propertyName) {
                propertyInput.value = propertyName;
            }

            // Log for debugging
            console.log('Populating subscribe form with:', { 
                ga4UserEmail: userEmail, 
                propertyName: propertyName 
            });
            
            popup.style.display = 'block';
        }
    };

    // Update the subscription form handler
    $(document).on('submit', '#ga4-insights-subscribe-form', function(e) {
        e.preventDefault();
        
        const form = $(this);
        const messageDiv = $('#ga4-insights-subscribe-message');
        const submitButton = form.find('button[type="submit"]');
        
        // Show loading state
        submitButton.prop('disabled', true);
        messageDiv.html('Processing...').removeClass('error success').show();

        // Get form data
        const formData = new FormData(this);
        
        // Create the data object for submission
        const submitData = {
            action: 'ga4_insights_subscribe',
            ga4_insights_subscribe_nonce: $('#ga4_insights_subscribe_nonce').val(),
            subscriber_email: formData.get('email'),
            user_email: formData.get('user_email'),
            name: formData.get('name'),
            designation: formData.get('designation'),
            website_type: formData.get('website_type'),
            property_name: formData.get('property_name')
        };

        // Make the AJAX request
        $.ajax({
            url: ga4_insights_public.ajax_url,
            type: 'POST',
            data: submitData,
            success: function(response) {
                // GA4-DEBUG: surface the real Brevo error in the console (remove after debugging)
                if (response?.data?.debug) {
                    console.error('[GA4 Brevo DEBUG — subscribe]', response.data.debug);
                }
                if (response.success && response.data) {
                    messageDiv.removeClass('error').addClass('success')
                        .html(response.data.message)
                        .show();
                    
                    // Reset form if it's a new subscription
                    if (!response.data.updated) {
                        form[0].reset();
                    }
                    
                    // Restore hidden fields
                    $('#user_email').val(submitData.user_email);
                    $('#property_name').val(submitData.property_name);
                    
                    // Hide popup after success
                    setTimeout(() => {
                        $('#ga4-insights-subscribe-popup').hide();
                        messageDiv.hide();
                    }, 2000);
                } else {
                    messageDiv.removeClass('success').addClass('error')
                        .html(response.data ? response.data.message : 'An error occurred. Please try again.')
                        .show();
                }
            },
            error: function(xhr, status, error) {
                console.error('GA4 Insights - AJAX Error:', { status, error, response: xhr.responseText });
                messageDiv.removeClass('success').addClass('error')
                    .html('An error occurred. Please try again.')
                    .show();
            },
            complete: function() {
                submitButton.prop('disabled', false);
            }
        });
    });

    // Move website audit section to weekly update section
    const auditSection = document.querySelector(".ga4-insights-report .website-audit-section");
    const targetSection = document.querySelector(".ga4-insights-report .tab-content.dashboard .weekly_update_sec_btn");

    // Check if both elements exist before moving
    if (auditSection && targetSection) {
        targetSection.appendChild(auditSection);
    }

    // Add this function to load saved accounts
    function loadSavedAccounts() {
        $.ajax({
            url: ga4_insights_public.ajax_url,
            type: 'POST',
            data: {
                action: 'ga4_insights_get_saved_accounts',
                nonce: ga4_insights_public.nonce
            },
            success: function(response) {
                if (response.success && response.data.accounts) {
                    savedAccounts = response.data.accounts;
                    updateSavedAccountsDropdown();
                }
            }
        });
    }

    // Add this function to update the dropdown
    function updateSavedAccountsDropdown() {
        const $dropdown = $('#ga4-insights-saved-account');
        $dropdown.empty();
        
        $dropdown.append($('<option>', {
            value: '',
            text: 'Select a saved account'
        }));

        savedAccounts.forEach(function(account) {
            $dropdown.append($('<option>', {
                value: JSON.stringify({
                    user_email: account.user_email,
                    property_id: account.property_id,
                    property_name: account.property_name,
                    access_token: account.access_token,
                    refresh_token: account.refresh_token
                }),
                text: `${account.user_email} - ${account.property_name}`
            }));
        });
    }

    // Add dropdown change handler
    $(document).on('change', '#ga4-insights-saved-account', function() {
        const selectedValue = $(this).val();
        if (selectedValue) {
            const accountData = JSON.parse(selectedValue);
            // Use the selected account data to auto-authenticate
            handleSavedAccountSelection(accountData);
        }
    });

    // Add this function to handle saved account selection
    function handleSavedAccountSelection(accountData) {
        // Format email for Brevo
        const originalEmail = accountData.user_email;
        const propertyName = accountData.property_name;
        const formattedEmail = formatEmailForBrevo(originalEmail, propertyName);
        
        // Hide the Google sign-in button
        $('#ga4-insights-google-signin').hide();
        
        // Show progress
        showProgress('Authenticating with saved account...', false);
        setProgress(30);

        // Use the saved tokens to proceed with report generation
        $.ajax({
            url: ga4_insights_public.ajax_url,
            type: 'POST',
            data: {
                action: 'ga4_insights_generate_report',
                nonce: ga4_insights_public.nonce,
                property_id: accountData.property_id,
                property_name: accountData.property_name,
                user_email: originalEmail, // Keep original email for internal use
                brevo_email: formattedEmail, // Add formatted email for Brevo
                days: $('#ga4-insights-days').val() || 30,
                comparison: $('#ga4-insights-comparison').val() || false,
                ai_traffic: $('#ga4-insights-ai-traffic').val() !== 'false'
            },
            success: function(response) {
                if (response.success) {
                    hideProgress();
                    showResult(response.data);
                } else {
                    hideProgress();
                    alert(response.data || 'Failed to generate report');
                }
            },
            error: function() {
                hideProgress();
                alert('Failed to connect to the server');
            }
        });
    }

    // Add new helper function to format email for Brevo
    function formatEmailForBrevo(subscriberEmail, propertyName, userEmail) {
        if (!subscriberEmail || !propertyName || !userEmail) {
            console.error('GA4 Insights - Missing required data for Brevo email format:', {
                subscriberEmail,
                propertyName,
                userEmail
            });
            return subscriberEmail;
        }
        
        try {
            // Extract usernames from both emails
            const [subscriberUsername, subscriberDomain] = subscriberEmail.split('@');
            const [userUsername, userDomain] = userEmail.split('@');
            
            // Format property name: remove spaces, special chars, convert to lowercase
            const formattedProperty = propertyName
                .toLowerCase()
                .replace(/[^a-z0-9]/g, '_')
                .replace(/_+/g, '_')
                .replace(/^_|_$/g, '');
            
            // Create new email format: subscriber+property+user@user.domain
            const brevoEmail = `${subscriberUsername}+${formattedProperty}+${userUsername}@${userDomain}`;
            
            console.log('GA4 Insights - Formatted Brevo Email:', {
                original: subscriberEmail,
                formatted: brevoEmail,
                components: {
                    subscriberUsername,
                    formattedProperty,
                    userUsername,
                    userDomain
                }
            });
            
            return brevoEmail;
        } catch (error) {
            console.error('GA4 Insights - Error formatting Brevo email:', error);
            return subscriberEmail;
        }
    }

    function showSubscribePopup(userEmail, propertyName) {
        const popup = document.getElementById('ga4-insights-subscribe-popup');
        if (popup) {
            // Get authenticated user's email and property name from auth details
            const authUserEmail = document.querySelector('#ga4-insights-generate-report').dataset.userEmail;
            const authPropertyName = document.querySelector('#ga4-insights-generate-report').dataset.propertyName;
            
            // Set hidden field values
            document.getElementById('user_email').value = authUserEmail || '';
            document.getElementById('property_name').value = authPropertyName || '';
            popup.style.display = 'block';
        }
    }

    function adjustXAxisLabels() {
        const xAxis = document.querySelector('.graph-wrapper .x-axis');
        if (!xAxis) return;

        const labels = xAxis.querySelectorAll('.x-label');
        const labelCount = labels.length;

        // If 10 or fewer labels, show all
        if (labelCount <= 10) return;

        // Calculate how many labels to skip between visible ones
        const skipInterval = Math.floor(labelCount / 10);

        // Show first and last labels, hide others based on interval
        labels.forEach((label, index) => {
            if (index === 0 || index === labelCount - 1) {
                // Always show first and last labels
                label.style.display = 'block';
            } else if ((index + 1) % skipInterval === 0 && index < labelCount - 1) {
                // Show labels at interval points
                label.style.display = 'block';
            } else {
                // Hide other labels
                label.style.display = 'none';
            }
        });
    }

    function handleReportGeneration(propertyId, days = 30) {
        const reportContainer = document.getElementById('ga4-insights-report-container');
        const loadingElement = document.createElement('div');
        loadingElement.className = 'ga4-loading';
        loadingElement.textContent = 'Generating report...';
        
        reportContainer.innerHTML = '';
        reportContainer.appendChild(loadingElement);

        // Get ai_traffic value from hidden input
        const ai_traffic = jQuery('#ga4-insights-ai-traffic').val() !== 'false';
        
        jQuery.ajax({
            url: ga4_insights_public.ajax_url,
            type: 'POST',
            data: {
                action: 'ga4_insights_generate_report',
                nonce: ga4_insights_public.nonce,
                property_id: propertyId,
                days: days,
                ai_traffic: ai_traffic
            },
            success: function(response) {
                if (response.success) {
                    reportContainer.innerHTML = response.data.data;
                    if (response.data.property_name) {
                        document.querySelector('.property-name').textContent = response.data.property_name;
                    }
                    // Patch: If report title is 'Unknown Property', use input#property_name value
                    var reportTitle = document.querySelector('.report-title h2');
                    var propertyInput = document.getElementById('property_name');
                    if (reportTitle && propertyInput) {
                        var currentTitle = reportTitle.textContent.trim();
                        var propertyName = propertyInput.value.trim();
                        if (currentTitle.match(/Unknown Property$/) && propertyName) {
                            reportTitle.textContent = currentTitle.replace(/Unknown Property$/, propertyName);
                        }
                    }
                } else {
                    const errorMessage = response.data.message || 'Failed to generate report';
                    const errorCode = response.data.code || 'unknown';
                    
                    let errorHtml = `<div class="ga4-error">`;
                    
                    // Handle limit reached messages
                    if (errorCode === 'free_limit_reached' || errorCode === 'paid_limit_reached') {
                        errorHtml += `<div class="ga4-limit-reached">
                            <h3>${errorCode === 'free_limit_reached' ? 'Report Limit Reached' : 'Weekly Limit Reached'}</h3>
                            <p>${errorMessage}</p>
                        </div>`;
                    } else {
                        errorHtml += `<p>Error: ${errorMessage}</p>
                            <button onclick="retryGeneration()">Retry</button>`;
                    }
                    
                    errorHtml += '</div>';
                    reportContainer.innerHTML = errorHtml;
                }
            },
            error: function() {
                reportContainer.innerHTML = `
                    <div class="ga4-error">
                        <p>Failed to generate report. Please try again.</p>
                        <button onclick="retryGeneration()">Retry</button>
                    </div>`;
            }
        });
    }

    function handleReauth() {
        // Redirect to Google OAuth flow
        window.location.href = ga4_insights_public.auth_url;
    }

    // Make retryGeneration function globally accessible
    window.retryGeneration = function() {
        // Clear plugin-specific cache from localStorage
        Object.keys(localStorage).forEach(key => {
            if (key.startsWith('ga4_insights_')) {
                localStorage.removeItem(key);
            }
        });

        // Clear plugin-specific cache from sessionStorage
        Object.keys(sessionStorage).forEach(key => {
            if (key.startsWith('ga4_insights_')) {
                sessionStorage.removeItem(key);
            }
        });

        // Clear any existing error messages
        jQuery('.ga4-insights-error').empty().hide();
        jQuery('.ga4-error-popup').remove();

        // Get the current property ID and days value with fallbacks
        let propertyId, days;
        
        // Try to get property ID from multiple possible sources
        const propertyIdElement = document.querySelector('[name="property_id"]') || 
                                document.querySelector('#ga4-insights-generate-report[data-property-id]');
        
        if (propertyIdElement) {
            propertyId = propertyIdElement.value || propertyIdElement.getAttribute('data-property-id');
        }
        
        // If still no property ID, try to get from URL
        if (!propertyId) {
            const urlParams = new URLSearchParams(window.location.search);
            propertyId = urlParams.get('property_id');
        }

        // Get days value with fallback
        const daysElement = document.querySelector('[name="days"]');
        days = (daysElement && daysElement.value) || 30;

        // If we still don't have a property ID, reload the page
        if (!propertyId) {
            console.warn('GA4 Insights: No property ID found, refreshing page');
            window.location.reload();
            return;
        }

        // Show loading state
        const loadingDiv = jQuery('.ga4-insights-loading');
        if (loadingDiv.length) {
            loadingDiv.show();
        }

        // Reset any progress indicators
        if (window.progressInterval) {
            clearInterval(window.progressInterval);
        }

        // Call the report generation with a fresh state
        handleReportGeneration(propertyId, days);
    };

    // Add this helper function
    function calculateBounceRate(engagedSessions, totalSessions) {
        if (!isNaN(engagedSessions) && !isNaN(totalSessions) && totalSessions > 0) {
            const engagementRate = (engagedSessions / totalSessions) * 100;
            return (100 - engagementRate).toFixed(1) + '%';
        }
        return '0%';
    }

    // Add this function after handleOAuthCallback
    function getProperties() {
        const formData = new FormData();
        formData.append('action', 'ga4_insights_get_properties');
        formData.append('nonce', ga4_insights_public.nonce);
        formData.append('_', Date.now());

        $.ajax({
            url: ga4_insights_public.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Cache-Control': 'no-cache',
                'Pragma': 'no-cache'
            },
            success: function(propertiesResponse) {
                if (propertiesResponse.success) {
                    const properties = propertiesResponse.data.properties;
                    // Get unique accounts and their names
                    const accounts = {};
                    properties.forEach(function(property) {
                        accounts[property.accountId] = property.accountName;
                    });
                    
                    const accountNames = Object.values(accounts);
                    let currentIndex = 0;
                    
                    function processNextAccount() {
                        if (currentIndex < accountNames.length) {
                            const accountName = accountNames[currentIndex];
                            const progress = 60 + ((currentIndex / accountNames.length) * 30);
                            
                            setProgress(Math.round(progress));
                            updateProgressMessage(`Loading Properties for ${accountName}...`);
                            
                            currentIndex++;
                            setTimeout(processNextAccount, 800); // Process next account after 800ms
                        } else {
                            // All accounts processed
                            setProgress(100);
                            setTimeout(() => {
                                hideProgress();
                                allProperties = properties;
                                showAccountSelection(properties);
                            }, 500);
                        }
                    }
                    
                    // Start processing accounts
                    processNextAccount();
                    
                } else {
                    hideProgress();
                    handleError(propertiesResponse.data || 'Failed to fetch GA4 properties');
                }
            },
            error: function(xhr, status, error) {
                console.error('GA4 Insights Error:', error);
                handleError('Failed to fetch GA4 properties');
            }
        });
    }

    // Add these functions at the top level
    window.ga4ShowPrivacySettings = function() {
        const modal = document.getElementById('ga4-insights-privacy-modal');
        const messageContainer = document.getElementById('ga4-insights-privacy-message');
        if (modal) {
            // Load current consent state
            const hasConsent = localStorage.getItem('ga4_insights_consent') === 'true';
            document.getElementById('ga4-insights-analytics-consent').checked = hasConsent;
            
            // Clear any previous message
            if (messageContainer) {
                messageContainer.style.display = 'none';
                messageContainer.textContent = '';
            }
            
            modal.style.display = 'block';
        }
    };

    window.ga4ClosePrivacyModal = function() {
        const modal = document.getElementById('ga4-insights-privacy-modal');
        const messageContainer = document.getElementById('ga4-insights-privacy-message');
        if (modal) {
            modal.style.display = 'none';
            // Clear any displayed message
            if (messageContainer) {
                messageContainer.style.display = 'none';
                messageContainer.textContent = '';
            }
        }
    };

    window.ga4SavePrivacySettings = function() {
        const consentCheckbox = document.getElementById('ga4-insights-analytics-consent');
        const hasConsent = consentCheckbox.checked;
        
        // Store consent state
        localStorage.setItem('ga4_insights_consent', hasConsent);
        
        // Update UI based on consent
        const signInButton = document.getElementById('ga4-insights-google-signin');
        if (signInButton) {
            signInButton.disabled = !hasConsent;
        }
        
        // If consent is withdrawn, clear any stored data
        if (!hasConsent) {
            localStorage.removeItem('ga4_insights_user');
            localStorage.removeItem('ga4_insights_property');
        }
        
        // Show message in the modal
        const messageContainer = document.getElementById('ga4-insights-privacy-message');
        const message = hasConsent ? 
            ga4_insights_public.messages.consent_enabled :
            ga4_insights_public.messages.consent_disabled;
        
        messageContainer.textContent = message;
        messageContainer.className = 'privacy-message ' + (hasConsent ? 'success' : 'error');
        messageContainer.style.display = 'block';
        
        // Close modal after delay
        setTimeout(() => {
            ga4ClosePrivacyModal();
            messageContainer.style.display = 'none';
        }, 2000);
    };

    // Define global error popup function
    window.showErrorPopup = function(content, isRetryable = true) {
        // Create popup if it doesn't exist
        let popup = document.getElementById('ga4-error-popup');
        if (!popup) {
            popup = document.createElement('div');
            popup.id = 'ga4-error-popup';
            popup.className = 'ga4-insights-modal';
            document.body.appendChild(popup);
        }

        // Common troubleshooting steps
        const commonSteps = `
            <ol class="troubleshooting-steps">
                <li>Check your internet connection</li>
                <li>Ensure you're logged into your Google account</li>
                <li>Clear your browser cache and cookies</li>
                <li>Verify your Google Analytics access:
                    <ol class="sub-steps">
                        <li>Go to <a href="https://analytics.google.com/" target="_blank">Google Analytics</a></li>
                        <li>Click the "Admin" gear icon in the bottom left</li>
                        <li>In the "Property" column, select your property</li>
                        <li>Click "Property Access Management"</li>
                        <li>Verify you have at least "Viewer" access</li>
                    </ol>
                </li>
                <li>If the issue persists, try signing out and back in.</li>
            </ol>
        `;

        // If content contains "403" or "sufficient permissions", show permission steps
        if (content.includes('403') || content.includes('sufficient permissions')) {
            const userEmail = document.getElementById('ga4_user_email')?.value || 'your email';
            content = `
                <div class="ga4-error">
                    <h3>Google Analytics Permission Required</h3>
                    <p>You need to grant proper permissions in Google Analytics to access this data.</p>
                    <ol class="permission-steps">
                        <li>Go to <a href="https://analytics.google.com/" target="_blank">Google Analytics</a></li>
                        <li>Click the "Admin" gear icon in the bottom left</li>
                        <li>In the "Property" column, select your property</li>
                        <li>Click "Property Access Management"</li>
                        <li>Click the blue "+" button</li>
                        <li>Add your email: <strong>${userEmail}</strong></li>
                        <li>Select at least "Viewer" role</li>
                        <li>Click "Add" to save changes</li>
                    </ol>
                    <div class="error-actions">
                        <button onclick="retryGeneration()" class="retry-button">Try Again After Granting Access</button>
                        <button onclick="closeErrorPopup()" class="close-button">Close</button>
                    </div>
                </div>`;
        } else {
            // For other errors, show a simpler message with retry option and common steps
            content = `
                <div class="ga4-error">
                    <h3>Error: Failed to Generate Report</h3>
                    <p>An error occurred while generating the report.</p>
                    <div class="troubleshooting-section">
                        <h4>Please try these steps:</h4>
                        ${commonSteps}
                    </div>
                    <div class="error-actions">
                        ${isRetryable ? `<button onclick="retryGeneration()" class="retry-button">Retry</button>` : ''}
                        <button onclick="closeErrorPopup()" class="close-button">Close</button>
                    </div>
                </div>`;
        }

        // Set popup content
        popup.innerHTML = `
            <div class="ga4-insights-modal-content">
                <span class="ga4-insights-modal-close" onclick="closeErrorPopup()">&times;</span>
                ${content}
            </div>`;

        // Show popup
        popup.style.display = 'block';
    };

    // Add close error popup function to global scope
    window.closeErrorPopup = function() {
        const popup = document.getElementById('ga4-error-popup');
        if (popup) {
            popup.style.display = 'none';
        }
    };

    // Add a function to handle report generation errors
    function handleReportError(error) {
        console.error('GA4 Insights Report Error:', error);
        hideProgress();
        
        let errorMessage = 'An error occurred while generating the report. ';
        if (error.includes('Bad Request')) {
            errorMessage += 'Please check your Google Analytics configuration.';
        } else {
            errorMessage += 'Please try again later.';
        }
        
        showShareMessage(errorMessage, false);
    }

    // Listen for custom event when logs are generated
    $(document).on('ga4ReportGenerating', function(e, data) {
        if (data && data.userEmail && data.propertyName) {
            // Find the subscription form and populate fields
            var $subscribeForm = $('#ga4-insights-subscribe-form');
            if ($subscribeForm.length) {
                $subscribeForm.find('input[name="user_email"]').val(data.userEmail);
                $subscribeForm.find('input[name="property_name"]').val(data.propertyName);
            }
        }
    });

    $('.delete-subscriber').on('click', function() {
        const id = $(this).data('id');
        const subscriber_id = $(this).data('subscriber-id');
        
        if (confirm(`Are you sure you want to delete this subscriber?`)) {
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'ga4_insights_delete_subscriber',
                    nonce: ga4_insights_admin_nonce,
                    id: id,
                    subscriber_id: subscriber_id
                },
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        alert(response.data || 'Error deleting subscriber');
                    }
                }
            });
        }
    });

    function handleSubscriptionResponse(response) {
        const messageDiv = $('#subscription-message');
        
        if (response.success) {
            if (response.data.updated) {
                messageDiv.removeClass('error').addClass('success')
                    .html('Subscriber email updated successfully!')
                    .show();
            } else {
                messageDiv.removeClass('error').addClass('success')
                    .html('Subscription successful! You will receive weekly updates.')
                    .show();
            }
            
            // Close modal after success
            setTimeout(() => {
                $('#subscription-modal').hide();
                messageDiv.hide();
            }, 2000);
        } else {
            messageDiv.removeClass('success').addClass('error')
                .html(response.data)
                .show();
        }
    }

    // Add function to store logs in sessionStorage
    function storeLog(type, message) {
        try {
            const logs = JSON.parse(sessionStorage.getItem('ga4_insights_logs') || '[]');
            logs.push({
                type: type,
                message: message,
                timestamp: new Date().toISOString()
            });
            sessionStorage.setItem('ga4_insights_logs', JSON.stringify(logs));
            // Also log to console immediately
            switch(type) {
                case 'error':
                    console.error(message);
                    break;
                case 'warn':
                    console.warn(message);
                    break;
                default:
                    console.log(message);
            }
        } catch (e) {
            console.error('Error storing log:', e);
        }
    }

    // Add function to display stored logs
    function displayStoredLogs() {
        const logs = JSON.parse(sessionStorage.getItem('ga4_insights_logs') || '[]');
        if (logs.length > 0) {
            console.group('GA4 Insights - Previous Session Logs');
            logs.forEach(log => {
                switch(log.type) {
                    case 'error':
                        console.error(log.message);
                        break;
                    case 'warn':
                        console.warn(log.message);
                        break;
                    default:
                        console.log(log.message);
                }
            });
            console.groupEnd();
            // Clear logs after displaying
            sessionStorage.removeItem('ga4_insights_logs');
        }
    }

    // Call this when the page loads
    document.addEventListener('DOMContentLoaded', displayStoredLogs);

    // Function to handle sign-out
    function handleSignOut(e) {
        if (e) {
            e.preventDefault(); // Prevent default page refresh
        }
        
        if (!signupId) {
            console.log('No signup ID found, skipping signout');
            return;
        }

        console.log('Attempting to delete signup record:', signupId);
        
        // Create form data for the beacon
        const formData = new FormData();
        formData.append('action', 'ga4_insights_handle_signout');
        formData.append('nonce', ga4_insights_public.nonce);
        formData.append('signup_id', signupId);

        // Use sendBeacon for page unload
        const success = navigator.sendBeacon(ga4_insights_public.ajax_url, formData);
        
        if (success) {
            console.log('Signout request sent successfully');
            signupId = null;
        } else {
            console.error('Failed to send signout request');
        }
    }

    // Handle Google Sign In
    function handleGoogleSignIn(response) {
        if (response.credential) {
            const payload = JSON.parse(atob(response.credential.split('.')[1]));
            const email = payload.email;
            
            // Store the email in localStorage
            localStorage.setItem('ga4_insights_user_email', email);
            
            // Track sign-up
            jQuery.ajax({
                url: ga4_insights_public.ajax_url,
                type: 'POST',
                data: {
                    action: 'ga4_insights_track_signup',
                    nonce: ga4_insights_public.nonce,
                    email: email
                },
                success: function(response) {
                    if (response.success) {
                        signupId = response.data.signup_id;
                        console.log('User has signed up with Google at:', new Date().toLocaleString());
                    }
                },
                error: function(xhr, status, error) {
                    console.error('GA4 Insights - Signup tracking failed:', error);
                }
            });
        }
    }

    // Add click handler for generate report button
    $(document).on('click', '#ga4-insights-generate-report', function() {
        $(this).attr('data-clicked', 'true');
        // clearInactivityTimers();
    });

    // Add CSS for all components
    const style = document.createElement('style');
    style.textContent = `
        .ga4-insights-message {
            margin-top: 10px;
            padding: 10px;
            background-color: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 4px;
            color: #495057;
            font-size: 14px;
            line-height: 1.4;
            text-align: center;
            display: none;
        }
        .ga4-insights-waiting-message {
            color: #d63384 !important;
            font-weight: 500;
            background-color: #f8f9fa !important;
            border: 1px solid #dee2e6 !important;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.7; }
            100% { opacity: 1; }
        }
        #ga4-insights-google-signin:disabled {
            transition: opacity 0.3s ease;
        }
        .ga4-insights-modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        .ga4-insights-modal-content {
            background-color: #fefefe;
            margin: 15% auto;
            padding: 25px;
            border: 1px solid #888;
            width: 90%;
            max-width: 600px;
            border-radius: 8px;
            position: relative;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .ga4-insights-modal-content h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 24px;
        }
        .ga4-insights-modal-content p {
            color: #34495e;
            line-height: 1.6;
            margin-bottom: 15px;
        }
        .ga4-insights-modal-content ol {
            margin: 15px 0;
            padding-left: 20px;
        }
        .ga4-insights-modal-content li {
            color: #34495e;
            margin-bottom: 10px;
            line-height: 1.4;
        }
        .timer-display {
            margin: 20px 0;
            font-size: 16px;
            color: #7f8c8d;
            text-align: center;
        }
        .countdown {
            font-weight: bold;
            color: #e74c3c;
        }
        .modal-buttons {
            text-align: center;
            margin-top: 25px;
        }
        .continue-button {
            padding: 12px 30px;
            background-color: #3498db;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s ease;
        }
        .continue-button:hover {
            background-color: #2980b9;
        }
    `;
    document.head.appendChild(style);

    // --- Inactivity Modal and Timer Logic ---
    // (Keep all existing inactivity functions: showInactivityModal, resetInactivityTimer, etc.)

    // Add visibility change handler to trigger inactivity modal when user leaves tab/window
    if (typeof document !== 'undefined' && typeof document.addEventListener === 'function') {
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                // If the user leaves the tab/window during account selection phase
                if (typeof shouldShowInactivityModal === 'function' && shouldShowInactivityModal()) {
                    // Show the inactivity modal immediately
                    showInactivityModal();
                }
            } else {
                // Optionally, reset the inactivity timer when user returns
                if (typeof shouldShowInactivityModal === 'function' && shouldShowInactivityModal()) {
                    resetInactivityTimer();
                }
            }
        });
    }

    // Helper to update user info display
    function updateUserInfo(userEmail, reportId, sessionKey) {
        const userInfoDiv = document.querySelector('.ga4-insights-user-info');
        if (userInfoDiv) {
            userInfoDiv.innerHTML =
                `<div class="ga4-user-email"><strong>User Email:</strong> ${userEmail ? userEmail : ''}</div>` +
                `<div class="ga4-report-id"><strong>Report ID:</strong> ${reportId ? reportId : ''}</div>` +
                `<div class="ga4-session-key"><strong>Session Key:</strong> ${sessionKey ? sessionKey : ''}</div>`;
        }
    }

    // Patch: If report title is 'Unknown Property', use input#property_name value
    (function patchReportTitleIfUnknown() {
        document.addEventListener('DOMContentLoaded', function() {
            // Run after DOM is ready
            setTimeout(function() {
                var reportTitle = document.querySelector('.report-title h2');
                var propertyInput = document.getElementById('property_name');
                if (reportTitle && propertyInput) {
                    var currentTitle = reportTitle.textContent.trim();
                    var propertyName = propertyInput.value.trim();
                    if (currentTitle.match(/Unknown Property$/) && propertyName) {
                        // Replace only the property part, keep any prefix
                        reportTitle.textContent = currentTitle.replace(/Unknown Property$/, propertyName);
                    }
                }
            }, 300); // Delay to ensure report is rendered
        });
    })();

    // --- GA4 Insights: Page Refresh Detection for Report Generation ---
    (function() {
        // Helper to get session key from DOM
        function getSessionKeyFromDOM() {
            var sessionKeyDiv = document.querySelector('.ga4-insights-user-info .ga4-session-key');
            if (sessionKeyDiv) {
                var text = sessionKeyDiv.textContent || '';
                // Extract session key from: 'Session Key: [value]'
                var match = text.match(/Session Key:\s*(.+)$/);
                if (match && match[1]) {
                    return match[1].trim();
                }
            }
            return '';
        }

        window.addEventListener('beforeunload', function() {
            var sessionKey = getSessionKeyFromDOM();
            if (sessionKey) {
                // Use sendBeacon for reliability on unload
                var data = new FormData();
                data.append('action', 'ga4_insights_observer_refresh');
                data.append('session_key', sessionKey);
                if (navigator.sendBeacon) {
                    navigator.sendBeacon(ga4_insights_public.ajax_url, data);
                } else {
                    // Fallback to synchronous AJAX
                    var xhr = new XMLHttpRequest();
                    xhr.open('POST', ga4_insights_public.ajax_url, false); // false = synchronous
                    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                    xhr.send('action=ga4_insights_observer_refresh&session_key=' + encodeURIComponent(sessionKey));
                }
            }
        });
    })();

    // Handle async report generation
    function handleAsyncReportGeneration(processId) {
        console.log('Starting async report generation for process:', processId);
        
        // Update progress message
        updateProgressMessage('Generating AI insights. This may take up to 2 minutes...');
        setProgress(25);
        
        // Start polling for status
        const pollInterval = setInterval(() => {
            checkProcessStatus(processId, pollInterval);
        }, 3000); // Check every 3 seconds
        
        // Store the interval for cleanup
        window.asyncPollInterval = pollInterval;
    }
    
    // Check process status
    function checkProcessStatus(processId, pollInterval) {
        $.ajax({
            url: ga4_insights_public.ajax_url,
            type: 'POST',
            data: {
                action: 'ga4_insights_check_process_status',
                nonce: ga4_insights_public.nonce,
                process_id: processId
            },
            success: function(response) {
                if (response.success) {
                    const status = response.data.status;
                    const progress = response.data.progress;
                    const message = response.data.message;
                    
                    // Update progress
                    setProgress(progress);
                    updateProgressMessage(message);
                    
                    if (status === 'completed') {
                        // Clear polling interval
                        clearInterval(pollInterval);
                        window.asyncPollInterval = null;
                        
                        // Get the final report
                        getFinalReport(processId);
                    } else if (status === 'failed') {
                        // Clear polling interval
                        clearInterval(pollInterval);
                        window.asyncPollInterval = null;
                        
                        // Show error
                        hideProgress();
                        showMessage('Report generation failed. Please try again.', false);
                    }
                } else {
                    console.error('Error checking process status:', response);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX error checking process status:', error);
            }
        });
    }
    
    // Get final report
    function getFinalReport(processId) {
        $.ajax({
            url: ga4_insights_public.ajax_url,
            type: 'POST',
            data: {
                action: 'ga4_insights_get_final_report',
                nonce: ga4_insights_public.nonce,
                process_id: processId
            },
            success: function(response) {
                if (response.success) {
                    // Complete the progress bar
                    setProgress(100);
                    updateProgressMessage('Report generation complete!');
                    
                    setTimeout(() => {
                        hideProgress();
                        
                        // Display the report
                        const reportContainer = document.getElementById('ga4-insights-report');
                        if (reportContainer) {
                            reportContainer.innerHTML = response.data.report_html;
                            reportContainer.style.display = 'block';
                        }
                        
                        // Show success message
                        showMessage('Report generated successfully!', true);
                    }, 1000);
                } else {
                    hideProgress();
                    showMessage('Failed to retrieve final report. Please try again.', false);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX error getting final report:', error);
                hideProgress();
                showMessage('Failed to retrieve final report. Please try again.', false);
            }
        });
    }

})(jQuery); 