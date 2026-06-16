<?php
namespace GA4_Insights;

class URL_Helper {
    /**
     * Get encoded upgrade URL with parameters
     *
     * @param string $email User email
     * @param string $property_name Property name
     * @return string Encoded URL
     */
    public static function get_encoded_upgrade_url($email = '', $property_name = '') {
        $upgrade_url = ga4_get_option('ga4_insights_upgrade_page_url');
        if (empty($upgrade_url)) {
            return '';
        }

        // Base64 encode the parameters
        $encoded_email = base64_encode($email);
        $encoded_property = base64_encode($property_name);

        return add_query_arg(
            array(
                'ue' => $encoded_email,
                'up' => $encoded_property
            ),
            $upgrade_url
        );
    }
} 