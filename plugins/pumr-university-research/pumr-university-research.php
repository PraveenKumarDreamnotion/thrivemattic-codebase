<?php
/**
 * Plugin Name: Private University Marketing Research
 * Description: Admin tools to import and export university research data via CSV and store it in custom tables.
 * Version: 1.2.0
 * Author: Private University Marketing Research
 * Text Domain: pumr
 */

if (!defined('ABSPATH')) {
    exit;
}

define('PUMR_VERSION', '1.2.0');
define('PUMR_DB_VERSION', '1.0.0');
define('PUMR_PLUGIN_FILE', __FILE__);
define('PUMR_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('PUMR_PLUGIN_URL', plugin_dir_url(__FILE__));

if (!defined('PUMR_CF7_FORM_ID')) {
    define('PUMR_CF7_FORM_ID', 3387);
}

if (!defined('PUMR_CF7_SHORTCODE')) {
    define('PUMR_CF7_SHORTCODE', '[contact-form-7 id="6b54ecd" title="University Report Card - Search and report card"]');
}

if (!defined('PUMR_BREVO_API_KEY')) {
    define('PUMR_BREVO_API_KEY', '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');
}

if (!defined('PUMR_BREVO_LIST_ID')) {
    define('PUMR_BREVO_LIST_ID', 18);
}

if (!defined('PUMR_PARENT_PAGE_SLUG')) {
    define('PUMR_PARENT_PAGE_SLUG', 'find-university-digital-ranking');
}

require_once PUMR_PLUGIN_DIR . 'includes/class-pumr-db.php';
require_once PUMR_PLUGIN_DIR . 'includes/class-pumr-csv.php';
require_once PUMR_PLUGIN_DIR . 'includes/class-pumr-admin.php';
require_once PUMR_PLUGIN_DIR . 'includes/frontend/class-pumr-frontend.php';
require_once PUMR_PLUGIN_DIR . 'includes/ajax/class-pumr-ajax.php';
require_once PUMR_PLUGIN_DIR . 'includes/frontend/class-pumr-cf7.php';
require_once PUMR_PLUGIN_DIR . 'includes/frontend/class-pumr-pdf.php';

require_once PUMR_PLUGIN_DIR . 'includes/class-pumr-college-db.php';
require_once PUMR_PLUGIN_DIR . 'includes/class-pumr-college-csv.php';
require_once PUMR_PLUGIN_DIR . 'includes/class-pumr-college-admin.php';
require_once PUMR_PLUGIN_DIR . 'includes/frontend/class-pumr-college-frontend.php';
require_once PUMR_PLUGIN_DIR . 'includes/ajax/class-pumr-college-ajax.php';

register_activation_hook(__FILE__, array('PUMR_DB', 'install'));
register_activation_hook(__FILE__, array('PUMR_College_DB', 'install'));
register_activation_hook(__FILE__, 'pumr_flush_rewrites_on_activate');

function pumr_flush_rewrites_on_activate() {
    PUMR_Frontend::register_rewrite_rules();
    PUMR_College_Frontend::register_rewrite_rules();
    flush_rewrite_rules();
}

add_action('plugins_loaded', array('PUMR_DB', 'maybe_upgrade'));
add_action('plugins_loaded', array('PUMR_Admin', 'init'));
add_action('plugins_loaded', array('PUMR_Frontend', 'init'));
add_action('plugins_loaded', array('PUMR_Ajax', 'init'));
add_action('plugins_loaded', array('PUMR_CF7', 'init'));

add_action('plugins_loaded', array('PUMR_College_DB', 'maybe_upgrade'));
add_action('plugins_loaded', array('PUMR_College_Admin', 'init'));
add_action('plugins_loaded', array('PUMR_College_Frontend', 'init'));
add_action('plugins_loaded', array('PUMR_College_Ajax', 'init'));

// Flush rewrite rules on version change
add_action('init', function () {
    $stored = get_option('pumr_rewrite_version', '');
    if ($stored !== PUMR_VERSION) {
        flush_rewrite_rules();
        update_option('pumr_rewrite_version', PUMR_VERSION);
    }
}, 99);
