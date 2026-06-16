<?php
/**
 * Public-facing view for the GA4 Insights Generator
 */
?>

<div class="ga4-insights-container">
    <div class="ga4-insights-form-wrapper">
        <?php if (isset($template_args['existing_user']) && $template_args['existing_user']) : ?>
            <!-- Saved accounts dropdown -->
            <div class="ga4-insights-saved-accounts" style="margin-bottom: 1.5rem;">
                <select id="ga4-insights-saved-account" style="width: 100%;">
                    <option value=""><?php esc_html_e('Select a saved account', 'ga4-insights-generator'); ?></option>
                </select>
            </div>
        <?php endif; ?>

        <!-- Message container -->
        <div id="ga4-insights-privacy-message" class="privacy-message" style="display: none;"></div>

        <!-- Existing form content -->
        <div class="ga4-insights-form">
            <button type="button" id="ga4-insights-google-signin" class="ga4-insights-google-button">
                <span class="google-icon"></span>
                <?php esc_html_e('Sign in with Google', 'ga4-insights-generator'); ?>
            </button>

            <!-- Move consent section below the sign-in button -->
            <div class="ga4-insights-consent-section">
                <div class="ga4-insights-consent-wrapper">
                    <label class="ga4-insights-consent-label" style="text-align: center;">
                        <input type="checkbox" id="ga4-insights-consent" name="consent" required checked>
                        <?php 
                            echo wp_kses(
                                sprintf(
                                    __('I explicitly consent to <a href="%s" target="_blank">Google Analytics data to generate insights</a>.', 'ga4-insights-generator'),
                                    'https://thrivemattic.com/privacy-policy/'
                                ),
                                array(
                                    'a' => array(
                                        'href' => array(),
                                        'target' => array()
                                    )
                                )
                            );
                        ?>
                    </label>
                </div>

                <!-- Consent required message -->
                <div id="ga4-insights-consent-message" class="consent-message" style="display: none;">
                    <?php esc_html_e('Please provide consent to process analytics data.', 'ga4-insights-generator'); ?>
                </div>
            </div>
        </div>

        <!-- User info display -->
        <div class="ga4-insights-user-info" style="margin-top:10px;"></div>

        <!-- Account Selection -->
        <div id="ga4-insights-account-selection" style="display: none;">
            <h3>Select Google Analytics Account</h3>
            <div class="account-select-wrapper">
                <select class="account-select">
                    <option value="">Select an account</option>
                </select>
            </div>
        </div>

        <!-- Property Selection -->
        <div id="ga4-insights-property-selection" style="display: none;">
            <h3>Select Google Analytics Property</h3>
            <div class="property-select-wrapper">
                <select class="property-select">
                    <option value="">Select a property</option>
                </select>
            </div>
            <button id="ga4-insights-generate-report" class="button button-primary" style="display: none; margin-top: 15px;">
                <?php esc_html_e('Generate Google Analytics Report', 'ga4-insights-generator'); ?>
            </button>
        </div>

        <!-- Progress Indicator -->
        <div id="ga4-insights-progress" style="display: none;">
            <div class="progress-bar-container">
                <div class="progress-bar"></div>
            </div>
            <div class="progress-message">Processing...</div>
            <div class="progress-percentage">0%</div>
        </div>

        <!-- Results Display -->
        <div id="ga4-insights-result" style="display: none;">
            <div class="result-content"></div>
        </div>
    </div>
</div>

<!-- Add privacy settings modal -->
<div id="ga4-insights-privacy-modal" class="ga4-insights-modal" style="display: none;">
    <div class="ga4-insights-modal-content">
        <h3><?php esc_html_e('Privacy Settings', 'ga4-insights-generator'); ?></h3>
        
        <!-- Add message container -->
        <div id="ga4-insights-privacy-message" class="privacy-message" style="display: none;"></div>
        
        <div class="ga4-insights-privacy-options">
            <label>
                <input type="checkbox" id="ga4-insights-analytics-consent" name="analytics_consent">
                <?php esc_html_e('Allow analytics data processing', 'ga4-insights-generator'); ?>
            </label>
            <p class="privacy-description">
                <?php esc_html_e('When enabled, we will process analytics data to provide insights about your website traffic.', 'ga4-insights-generator'); ?>
            </p>
        </div>
        <div class="ga4-insights-modal-actions">
            <button type="button" class="button button-primary" onclick="ga4SavePrivacySettings()">
                <?php esc_html_e('Save Settings', 'ga4-insights-generator'); ?>
            </button>
            <button type="button" class="button" onclick="ga4ClosePrivacyModal()">
                <?php esc_html_e('Close', 'ga4-insights-generator'); ?>
            </button>
        </div>
    </div>
</div>

<style>
/* .ga4-insights-container {
    max-width: 800px;
    margin: 2em auto;
    padding: 20px;
} */

.google-signin-button {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 10px 20px;
    cursor: pointer;
    font-size: 16px;
    transition: all 0.3s ease;
}

.google-signin-button:hover {
    background: #f8f8f8;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.google-icon {
    width: 24px;
    height: 24px;
}

#ga4-insights-property-selection {
    margin: 2em 0;
}

.property-select-wrapper {
    margin: 1em 0;
}

.property-select {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 16px;
}

#ga4-insights-progress {
    text-align: center;
    margin: 2em 0;
    padding: 20px;
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.progress-bar-container {
    width: 100%;
    height: 20px;
    background-color: #f3f3f3;
    border-radius: 10px;
    overflow: hidden;
    margin-bottom: 15px;
    border: 1px solid #ddd;
}

.progress-bar {
    width: 0%;
    height: 100%;
    background: linear-gradient(90deg, #2271b1, #72aee6);
    border-radius: 10px;
    transition: width 0.3s ease;
}

.progress-message {
    color: #2271b1;
    font-size: 16px;
    font-weight: 500;
    margin-bottom: 8px;
}

.progress-percentage {
    color: #666;
    font-size: 14px;
    font-weight: 500;
}

#ga4-insights-result {
    margin: 2em 0;
}

.account-select-wrapper {
    margin: 1em 0;
}

.account-select {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 16px;
}

#ga4-insights-account-selection {
    margin: 2em 0;
}

#ga4-insights-generate-report {
    width: 100%;
    padding: 12px;
    font-size: 16px;
    font-weight: 500;
    text-align: center;
    background: #2271b1;
    color: #fff;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    transition: all 0.3s ease;
}

#ga4-insights-generate-report:hover {
    background: #135e96;
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

#ga4-insights-generate-report:active {
    transform: translateY(0);
    box-shadow: none;
}

.ga4-insights-consent-section {
    margin-top: 1rem;
}

.ga4-insights-consent-wrapper {
    margin-top: 1rem !important;
    padding: 10px !important;
    border-radius: 4px !important;
    transition: all 0.3sease !important;
}

.ga4-insights-consent-wrapper.highlight {
    background-color: #fff4f4 !important;
    border: 1px solid #f5c6cb !important;
    box-shadow: 0 0 5px rgba(220, 50, 50, 0.2) !important;
}

.ga4-insights-consent-label {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    font-size: 14px;
    color: #666;
}

.consent-message {
    margin-top: 0.5rem !important;
    padding: 8px 12px !important;
    background-color: #fbeaea !important;
    color: #dc3232 !important;
    border: 1px solid #f5c6cb !important;
    border-radius: 4px !important;
    font-size: 13px;
    text-align: center !important;
}

.ga4-insights-privacy-settings {
    margin-top: 1rem;
    text-align: center;
}

.ga4-insights-privacy-button {
    font-size: 12px;
    color: #666;
    text-decoration: underline;
    background: none;
    border: none;
    cursor: pointer;
    padding: 0;
}

.ga4-insights-modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 9999;
}

.ga4-insights-modal-content {
    position: relative;
    background: #fff;
    max-width: 500px;
    margin: 100px auto;
    padding: 2rem;
    border-radius: 4px;
}

.ga4-insights-privacy-options {
    margin: 1.5rem 0;
}

.privacy-description {
    margin: 0.5rem 0 0 1.8rem;
    font-size: 13px;
    color: #666;
}

.ga4-insights-modal-actions {
    margin-top: 1.5rem;
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
}

.privacy-message {
    margin-bottom: 1rem;
    padding: 10px 15px;
    border-radius: 4px;
    font-size: 14px;
}

.privacy-message.success {
    background-color: #ecf8ef;
    color: #1b7c2c;
    border: 1px solid #d4edda;
}

.privacy-message.error {
    background-color: #fbeaea;
    color: #dc3232;
    border: 1px solid #f5c6cb;
}

.ga4-insights-consent-details {
    list-style: none;
    margin: 1rem 0;
    padding: 0 1rem;
    font-size: 14px;
    color: #666;
}

.ga4-insights-consent-details li {
    margin-bottom: 0.5rem;
    position: relative;
    padding-left: 1.5rem;
}

.ga4-insights-consent-details li:before {
    content: "•";
    position: absolute;
    left: 0;
    color: #2271b1;
}

.ga4-insights-consent-footer {
    font-size: 13px;
    color: #666;
    text-align: center;
    margin-top: 1rem;
}

/* Add GA4 Error Popup Modal */
#ga4-error-popup {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 9999;
}

#ga4-error-popup .ga4-insights-modal-content {
    position: relative;
    background: #fff;
    max-width: 600px;
    margin: 100px auto;
    padding: 2rem;
    border-radius: 4px;
    max-height: 80vh;
    overflow-y: auto;
}

#ga4-error-popup .ga4-error {
    color: #333;
}

#ga4-error-popup h3 {
    color: #dc3232;
    margin-bottom: 1.5rem;
    font-size: 1.2em;
    font-weight: 600;
}

#ga4-error-popup h4 {
    color: #23282d;
    margin: 1.5rem 0 1rem;
    font-size: 1.1em;
}

#ga4-error-popup .troubleshooting-steps,
#ga4-error-popup .permission-steps {
    margin: 1rem 0;
    padding-left: 1.5rem;
}

#ga4-error-popup .troubleshooting-steps li,
#ga4-error-popup .permission-steps li {
    margin-bottom: 0.8rem;
    line-height: 1.5;
}

#ga4-error-popup .sub-steps {
    margin: 0.8rem 0 0.8rem 1.5rem;
}

#ga4-error-popup .sub-steps li {
    margin-bottom: 0.5rem;
}

#ga4-error-popup .error-actions {
    margin-top: 2rem;
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
}

#ga4-error-popup .retry-button,
#ga4-error-popup .close-button {
    padding: 0.5rem 1rem;
    border-radius: 4px;
    cursor: pointer;
    font-size: 14px;
    transition: all 0.3s ease;
}

#ga4-error-popup .retry-button {
    background: #2271b1;
    color: #fff;
    border: none;
}

#ga4-error-popup .retry-button:hover {
    background: #135e96;
}

#ga4-error-popup .close-button {
    background: #f6f7f7;
    border: 1px solid #ddd;
    color: #50575e;
}

#ga4-error-popup .close-button:hover {
    background: #f0f0f1;
    border-color: #c3c4c7;
}

#ga4-error-popup .ga4-insights-modal-close {
    position: absolute;
    top: 1rem;
    right: 1rem;
    cursor: pointer;
    font-size: 1.5em;
    color: #666;
    transition: color 0.3s ease;
}

#ga4-error-popup .ga4-insights-modal-close:hover {
    color: #dc3232;
}

#ga4-error-popup a {
    color: #2271b1;
    text-decoration: none;
    transition: color 0.3s ease;
}

#ga4-error-popup a:hover {
    color: #135e96;
    text-decoration: underline;
}

#ga4-error-popup .troubleshooting-section {
    background: #f8f9fa;
    padding: 1.5rem;
    border-radius: 4px;
    border-left: 4px solid #2271b1;
    margin: 1.5rem 0;
}
</style>

<!-- GA4 Error Popup Modal -->
<div id="ga4-error-popup" class="ga4-insights-modal">
    <div class="ga4-insights-modal-content">
        <span class="ga4-insights-modal-close">&times;</span>
        <h3 class="ga4-error-title"><?php esc_html_e('Insufficient GA4 Permissions', 'ga4-insights-generator'); ?></h3>
        <p><?php esc_html_e('To resolve the permission issue, please follow these steps:', 'ga4-insights-generator'); ?></p>
        
        <ol class="ga4-error-steps">
            <li><?php esc_html_e('Sign in to Google Analytics (analytics.google.com) with your Google account', 'ga4-insights-generator'); ?></li>
            <li><?php esc_html_e('Go to Admin (gear icon) in the bottom left corner', 'ga4-insights-generator'); ?></li>
            <li><?php esc_html_e('In the Account column, select the desired account', 'ga4-insights-generator'); ?></li>
            <li><?php esc_html_e('In the Property column, select the property you want to access', 'ga4-insights-generator'); ?></li>
            <li><?php esc_html_e('Click on "Access Management" in the Property column', 'ga4-insights-generator'); ?></li>
            <li><?php esc_html_e('Click the blue "+" button to add a new user', 'ga4-insights-generator'); ?></li>
            <li><?php esc_html_e('Enter your email address and select these roles:', 'ga4-insights-generator'); ?>
                <ul style="margin-left: 1.5rem; margin-top: 0.5rem;">
                    <li><?php esc_html_e('Viewer (minimum required)', 'ga4-insights-generator'); ?></li>
                    <li><?php esc_html_e('Analyst (recommended for full access)', 'ga4-insights-generator'); ?></li>
                </ul>
            </li>
            <li><?php esc_html_e('Click "Add" to save the permissions', 'ga4-insights-generator'); ?></li>
            <li><?php esc_html_e('Wait 5-10 minutes for permissions to propagate', 'ga4-insights-generator'); ?></li>
            <li><?php esc_html_e('Return to this page and try generating the report again', 'ga4-insights-generator'); ?></li>
        </ol>

        <div class="ga4-error-note">
            <strong><?php esc_html_e('Note:', 'ga4-insights-generator'); ?></strong>
            <?php esc_html_e('If you\'re not the GA4 property admin, please contact your Google Analytics administrator to grant you the necessary permissions.', 'ga4-insights-generator'); ?>
        </div>
    </div>
</div> 