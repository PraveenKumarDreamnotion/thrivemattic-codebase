<!-- Subscribe Form Popup -->
<div id="ga4-insights-subscribe-popup" class="ga4-insights-popup" style="display: none;">
    <div class="ga4-insights-popup-content">
        <span class="ga4-insights-popup-close">&times;</span>
        <h3><?php _e('Subscribe for Weekly Updates', 'ga4-insights-generator'); ?></h3>
        <p class="form-description"><?php _e('Get weekly insights about your website performance delivered straight to your inbox.', 'ga4-insights-generator'); ?></p>
        
        <form id="ga4-insights-subscribe-form" class="ga4-insights-subscribe-form">
            <?php wp_nonce_field('ga4_insights_subscribe', 'ga4_insights_subscribe_nonce'); ?>
            
            <div id="ga4-insights-subscribe-message" class="subscribe-form-message" style="display: none;"></div>
            
            <div class="form-field">
                <input type="text" id="name" name="name" placeholder="<?php _e('Full Name *', 'ga4-insights-generator'); ?>" required>
            </div>
            
            <div class="form-field">
                <input type="email" id="email" name="email" placeholder="<?php _e('Email Address [weekly insights will be sent here]*', 'ga4-insights-generator'); ?>" required>
                <!-- <p style="font-size:14px !important;">We'll send your weekly insights to this address</p> -->
            </div>
            
            <div class="form-field">
                <input type="text" id="designation" name="designation" placeholder="<?php _e('Designation *', 'ga4-insights-generator'); ?>" required>
            </div>
            
            <div class="form-field">
                <select id="website_type" name="website_type" required>
                    <option value=""><?php _e('Select Industry Type *', 'ga4-insights-generator'); ?></option>
                    <option value="e-commerce-retail"><?php _e('E-commerce & Retail', 'ga4-insights-generator'); ?></option>
                    <option value="technology-software"><?php _e('Technology & Software', 'ga4-insights-generator'); ?></option>
                    <option value="finance-insurance"><?php _e('Finance & Insurance', 'ga4-insights-generator'); ?></option>
                    <option value="healthcare-wellness"><?php _e('Healthcare & Wellness', 'ga4-insights-generator'); ?></option>
                    <option value="education-training"><?php _e('Education & Training', 'ga4-insights-generator'); ?></option>
                    <option value="travel-hospitality"><?php _e('Travel & Hospitality', 'ga4-insights-generator'); ?></option>
                    <option value="real-estate"><?php _e('Real Estate', 'ga4-insights-generator'); ?></option>
                    <option value="media-entertainment"><?php _e('Media & Entertainment', 'ga4-insights-generator'); ?></option>
                    <option value="professional-services"><?php _e('Professional Services', 'ga4-insights-generator'); ?></option>
                    <option value="manufacturing-industrial"><?php _e('Manufacturing & Industrial', 'ga4-insights-generator'); ?></option>
                    <option value="non-profit-government"><?php _e('Non-Profit & Government', 'ga4-insights-generator'); ?></option>
                    <option value="energy-utilities"><?php _e('Energy & Utilities', 'ga4-insights-generator'); ?></option>
                    <option value="others"><?php _e('Others', 'ga4-insights-generator'); ?></option>
                </select>
            </div>
            
            <!-- Hidden fields -->
            <input type="hidden" name="user_email" id="user_email" value="">
            <input type="hidden" name="property_name" id="property_name" value="">
            <input type="hidden" name="tool" value="GA4 Insights Generator">
            
            <button type="submit" class="ga4-insights-submit-btn">
                <span class="btn-text"><?php _e('Subscribe Now', 'ga4-insights-generator'); ?></span>
                <span class="btn-icon">→</span>
            </button>
            
            <p class="form-privacy"><?php _e('We respect your privacy and will never share your information.', 'ga4-insights-generator'); ?></p>
        </form>
    </div>
</div>

<style>
.ga4-insights-popup {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.6);
    z-index: 9999;
    backdrop-filter: blur(4px);
}

.ga4-insights-popup-content {
    position: relative;
    background-color: #fff;
    max-width: 460px;
    width: 90%;
    margin: 40px auto;
    padding: 40px;
    border-radius: 16px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    animation: slideIn 0.3s ease-out;
}

@keyframes slideIn {
    from {
        transform: translateY(-20px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.ga4-insights-popup-close {
    position: absolute;
    top: 16px;
    right: 16px;
    font-size: 28px;
    cursor: pointer;
    color: #666;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    transition: all 0.2s ease;
}

.ga4-insights-popup-close:hover {
    background-color: #f5f5f5;
    color: #333;
}

.ga4-insights-popup-content h3 {
    color: #1a1a1a;
    font-size: 24px;
    font-weight: 600;
    margin: 0 0 12px 0;
    text-align: center;
}

.form-description {
    color: #666;
    text-align: center;
    margin: 0 0 30px 0;
    font-size: 15px;
    line-height: 1.5;
}

.ga4-insights-subscribe-form {
    margin: 0;
}

.form-field {
    margin-bottom: 16px;
}

.form-label {
    display: block;
    margin-bottom: 6px;
    color: #333;
    font-size: 14px;
    font-weight: 500;
}

.form-helper-text {
    margin: 6px 0 0 0;
    font-size: 12px;
    color: #666;
    line-height: 1.4;
}

.form-field input,
.form-field select {
    width: 100%;
    padding: 8px 12px;
    border: 2px solid #e6e6e6;
    border-radius: 12px;
    font-size: 15px;
    transition: all 0.2s ease;
    background-color: #f8f9fa;
    box-sizing: border-box;
}

.form-field input:focus,
.form-field select:focus {
    outline: none;
    border-color: #2271b1;
    background-color: #fff;
    box-shadow: 0 0 0 4px rgba(34, 113, 177, 0.1);
}

.form-field input::placeholder {
    color: #757575;
}

.form-field select {
    cursor: pointer;
    appearance: none;
    background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6,9 12,15 18,9'%3e%3c/polyline%3e%3c/svg%3e");
    background-repeat: no-repeat;
    background-position: right 12px center;
    background-size: 16px;
    padding-right: 40px;
}

.form-field select option {
    padding: 8px 12px;
    background-color: #fff;
    color: #333;
}

.ga4-insights-submit-btn {
    width: 100%;
    padding: 10px;
    background: #2271b1;
    color: white;
    border: none;
    border-radius: 12px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    margin-top: 24px;
}

.ga4-insights-submit-btn:hover {
    background: #135e96;
    transform: translateY(-1px);
}

.ga4-insights-submit-btn:active {
    transform: translateY(0);
}

.btn-icon {
    font-size: 20px;
    transition: transform 0.2s ease;
}

.ga4-insights-submit-btn:hover .btn-icon {
    transform: translateX(4px);
}

.form-privacy {
    color: #757575;
    font-size: 13px;
    text-align: center;
    margin: 16px 0 0 0;
}

/* Loading state */
.ga4-insights-submit-btn.loading {
    background: #135e96;
    pointer-events: none;
}

.ga4-insights-submit-btn.loading .btn-text {
    opacity: 0;
}

.ga4-insights-submit-btn.loading::after {
    content: '';
    position: absolute;
    width: 20px;
    height: 20px;
    border: 2px solid #fff;
    border-radius: 50%;
    border-top-color: transparent;
    animation: spin 0.8s linear infinite;
}

@keyframes spin {
    to {
        transform: rotate(360deg);
    }
}

/* Responsive adjustments */
@media screen and (max-width: 480px) {
    .ga4-insights-popup-content {
        padding: 30px 20px;
        margin: 20px auto;
    }
    
    .ga4-insights-popup-content h3 {
        font-size: 20px;
    }
    
    .form-field input {
        padding: 12px 14px;
        font-size: 14px;
    }
    
    .ga4-insights-submit-btn {
        padding: 14px;
        font-size: 15px;
    }
}
</style> 