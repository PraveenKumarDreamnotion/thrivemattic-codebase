<div id="ga4-insights-privacy-modal" class="ga4-insights-modal">
    <div class="ga4-insights-modal-content">
        <h3><?php _e('Privacy Settings', 'ga4-insights-generator'); ?></h3>
        
        <!-- Message container -->
        <div id="ga4-insights-privacy-message" class="privacy-message success" style="display: none;"></div>
        
        <!-- Privacy options -->
        <div class="ga4-insights-privacy-options">
            <label>
                <input type="checkbox" id="ga4-insights-analytics-consent" name="analytics_consent">
                <?php _e('Allow analytics data processing', 'ga4-insights-generator'); ?>
            </label>
            <p class="privacy-description">
                <?php _e('When enabled, we will process analytics data to provide insights about your website traffic.', 'ga4-insights-generator'); ?>
            </p>
        </div>

        <!-- Hidden fields - only include once -->
        <input type="hidden" id="ga4-insights-days" value="30">
        <input type="hidden" id="ga4-insights-comparison" value="true">
        <input type="hidden" id="ga4-insights-existing-user" value="false">

        <!-- Modal actions -->
        <div class="ga4-insights-modal-actions">
            <button type="button" class="button button-primary" onclick="ga4SavePrivacySettings()">
                <?php _e('Save Settings', 'ga4-insights-generator'); ?>
            </button>
            <button type="button" class="button" onclick="ga4ClosePrivacyModal()">
                <?php _e('Close', 'ga4-insights-generator'); ?>
            </button>
        </div>
    </div>
</div> 