<?php
/**
 * Update Website Type Detection Database Schema
 * 
 * This script adds the missing columns for website type detection:
 * - website_type_confidence
 * - website_type_detected_at
 * - website_type_indicators
 * 
 * Run this script to update the database schema
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    require_once('../../../wp-config.php');
}

// Ensure we're in WordPress context
if (!function_exists('wp_remote_get')) {
    die('WordPress not loaded');
}

echo "<h1>Website Type Detection Schema Update</h1>\n";

try {
    global $wpdb;
    $auth_table = $wpdb->prefix . 'ga4_insights_auth_details';
    
    // Check current table structure
    echo "<h2>Current Table Structure</h2>\n";
    $columns = $wpdb->get_results("DESCRIBE {$auth_table}");
    $existing_columns = array();
    
    foreach ($columns as $column) {
        $existing_columns[] = $column->Field;
        echo "<p>Column: {$column->Field} - {$column->Type}</p>\n";
    }
    
    $updates_made = false;
    
    // Check and add website_type_confidence column
    if (!in_array('website_type_confidence', $existing_columns)) {
        echo "<h2>Adding website_type_confidence column</h2>\n";
        $result = $wpdb->query("ALTER TABLE {$auth_table} ADD COLUMN website_type_confidence int(3) DEFAULT NULL");
        if ($result !== false) {
            echo "<p>✓ Successfully added website_type_confidence column</p>\n";
            $updates_made = true;
        } else {
            echo "<p>❌ Failed to add website_type_confidence column: " . $wpdb->last_error . "</p>\n";
        }
    } else {
        echo "<p>✓ website_type_confidence column already exists</p>\n";
    }
    
    // Check and add website_type_detected_at column
    if (!in_array('website_type_detected_at', $existing_columns)) {
        echo "<h2>Adding website_type_detected_at column</h2>\n";
        $result = $wpdb->query("ALTER TABLE {$auth_table} ADD COLUMN website_type_detected_at datetime DEFAULT NULL");
        if ($result !== false) {
            echo "<p>✓ Successfully added website_type_detected_at column</p>\n";
            $updates_made = true;
        } else {
            echo "<p>❌ Failed to add website_type_detected_at column: " . $wpdb->last_error . "</p>\n";
        }
    } else {
        echo "<p>✓ website_type_detected_at column already exists</p>\n";
    }
    
    // Check and add website_type_indicators column
    if (!in_array('website_type_indicators', $existing_columns)) {
        echo "<h2>Adding website_type_indicators column</h2>\n";
        $result = $wpdb->query("ALTER TABLE {$auth_table} ADD COLUMN website_type_indicators text DEFAULT NULL");
        if ($result !== false) {
            echo "<p>✓ Successfully added website_type_indicators column</p>\n";
            $updates_made = true;
        } else {
            echo "<p>❌ Failed to add website_type_indicators column: " . $wpdb->last_error . "</p>\n";
        }
    } else {
        echo "<p>✓ website_type_indicators column already exists</p>\n";
    }
    
    // Verify the update
    echo "<h2>Verification</h2>\n";
    $columns_after = $wpdb->get_results("DESCRIBE {$auth_table}");
    $has_confidence = false;
    $has_detected_at = false;
    $has_indicators = false;
    
    foreach ($columns_after as $column) {
        if ($column->Field === 'website_type_confidence') {
            $has_confidence = true;
        }
        if ($column->Field === 'website_type_detected_at') {
            $has_detected_at = true;
        }
        if ($column->Field === 'website_type_indicators') {
            $has_indicators = true;
        }
    }
    
    echo "<p>website_type_confidence column: " . ($has_confidence ? "✓ Exists" : "❌ Still missing") . "</p>\n";
    echo "<p>website_type_detected_at column: " . ($has_detected_at ? "✓ Exists" : "❌ Still missing") . "</p>\n";
    echo "<p>website_type_indicators column: " . ($has_indicators ? "✓ Exists" : "❌ Still missing") . "</p>\n";
    
    // Show updated table structure
    echo "<h2>Updated Table Structure</h2>\n";
    echo "<pre>\n";
    $updated_columns = $wpdb->get_results("DESCRIBE {$auth_table}");
    foreach ($updated_columns as $column) {
        echo "{$column->Field} - {$column->Type}\n";
    }
    echo "</pre>\n";
    
    if ($updates_made) {
        echo "<h2>✅ Schema Update Complete</h2>\n";
        echo "<p>The database schema has been updated successfully. The website type detection system can now store:</p>\n";
        echo "<ul>\n";
        echo "<li><strong>website_type_confidence</strong>: Confidence score (0-100) for the detection</li>\n";
        echo "<li><strong>website_type_detected_at</strong>: Timestamp when the detection was performed</li>\n";
        echo "<li><strong>website_type_indicators</strong>: JSON data containing the detection indicators</li>\n";
        echo "</ul>\n";
    } else {
        echo "<h2>ℹ️ No Updates Needed</h2>\n";
        echo "<p>All required columns already exist in the database.</p>\n";
    }
    
} catch (Exception $e) {
    echo "<h2>❌ Error</h2>\n";
    echo "<p>An error occurred: " . esc_html($e->getMessage()) . "</p>\n";
} 