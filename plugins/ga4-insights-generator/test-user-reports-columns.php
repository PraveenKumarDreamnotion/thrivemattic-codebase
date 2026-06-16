<?php
/**
 * Test script to verify user_reports table columns
 * 
 * This script checks if the 'status' and 'updated_to_admin' columns 
 * are properly added to the wp_ga4_insights_user_reports table.
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    require_once('../../../wp-load.php');
}

// Ensure we're in admin context
if (!current_user_can('manage_options')) {
    wp_die('Unauthorized access');
}

global $wpdb;

echo "<h2>GA4 Insights - User Reports Table Column Verification</h2>";

$table_name = $wpdb->prefix . 'ga4_insights_user_reports';

// Check if table exists
$table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'") == $table_name;

if (!$table_exists) {
    echo "<p style='color: red;'>❌ Table '$table_name' does not exist!</p>";
    exit;
}

echo "<p style='color: green;'>✅ Table '$table_name' exists.</p>";

// Get all columns in the table
$columns = $wpdb->get_results("SHOW COLUMNS FROM $table_name");

echo "<h3>Current Table Structure:</h3>";
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";

$found_status = false;
$found_updated_to_admin = false;

foreach ($columns as $column) {
    $row_color = '';
    if ($column->Field === 'status') {
        $row_color = 'background-color: #90EE90;';
        $found_status = true;
    } elseif ($column->Field === 'updated_to_admin') {
        $row_color = 'background-color: #90EE90;';
        $found_updated_to_admin = true;
    }
    
    echo "<tr style='$row_color'>";
    echo "<td>{$column->Field}</td>";
    echo "<td>{$column->Type}</td>";
    echo "<td>{$column->Null}</td>";
    echo "<td>{$column->Key}</td>";
    echo "<td>{$column->Default}</td>";
    echo "<td>{$column->Extra}</td>";
    echo "</tr>";
}

echo "</table>";

echo "<h3>Column Status Check:</h3>";

if ($found_status) {
    echo "<p style='color: green;'>✅ 'status' column exists</p>";
} else {
    echo "<p style='color: red;'>❌ 'status' column is missing</p>";
}

if ($found_updated_to_admin) {
    echo "<p style='color: green;'>✅ 'updated_to_admin' column exists</p>";
} else {
    echo "<p style='color: red;'>❌ 'updated_to_admin' column is missing</p>";
}

// Test the activator method directly
echo "<h3>Testing Activator Method:</h3>";

try {
    // Include the activator class
    require_once(plugin_dir_path(__FILE__) . 'includes/class-ga4-insights-activator.php');
    
    // Call the method using reflection to access private method
    $reflection = new ReflectionClass('GA4_Insights\Activator');
    $method = $reflection->getMethod('add_user_reports_status_columns');
    $method->setAccessible(true);
    $method->invoke(null);
    
    echo "<p style='color: green;'>✅ Activator method executed successfully</p>";
    
    // Check again after running the method
    $columns_after = $wpdb->get_results("SHOW COLUMNS FROM $table_name");
    $found_status_after = false;
    $found_updated_to_admin_after = false;
    
    foreach ($columns_after as $column) {
        if ($column->Field === 'status') {
            $found_status_after = true;
        } elseif ($column->Field === 'updated_to_admin') {
            $found_updated_to_admin_after = true;
        }
    }
    
    if ($found_status_after && !$found_status) {
        echo "<p style='color: green;'>✅ 'status' column was added by activator method</p>";
    } elseif ($found_status_after) {
        echo "<p style='color: blue;'>ℹ️ 'status' column already existed</p>";
    } else {
        echo "<p style='color: red;'>❌ 'status' column was not added</p>";
    }
    
    if ($found_updated_to_admin_after && !$found_updated_to_admin) {
        echo "<p style='color: green;'>✅ 'updated_to_admin' column was added by activator method</p>";
    } elseif ($found_updated_to_admin_after) {
        echo "<p style='color: blue;'>ℹ️ 'updated_to_admin' column already existed</p>";
    } else {
        echo "<p style='color: red;'>❌ 'updated_to_admin' column was not added</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error testing activator method: " . $e->getMessage() . "</p>";
}

echo "<h3>Manual Column Addition Test:</h3>";

// Test manual column addition
$status_exists = $wpdb->get_var($wpdb->prepare(
    "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = %s 
    AND TABLE_NAME = %s 
    AND COLUMN_NAME = 'status'",
    DB_NAME,
    $table_name
));

if (!$status_exists) {
    $result = $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN status varchar(50) DEFAULT NULL AFTER session_key");
    if ($result !== false) {
        echo "<p style='color: green;'>✅ Manually added 'status' column</p>";
    } else {
        echo "<p style='color: red;'>❌ Failed to manually add 'status' column</p>";
    }
} else {
    echo "<p style='color: blue;'>ℹ️ 'status' column already exists</p>";
}

$updated_to_admin_exists = $wpdb->get_var($wpdb->prepare(
    "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = %s 
    AND TABLE_NAME = %s 
    AND COLUMN_NAME = 'updated_to_admin'",
    DB_NAME,
    $table_name
));

if (!$updated_to_admin_exists) {
    $result = $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN updated_to_admin tinyint(1) NOT NULL DEFAULT 0 AFTER status");
    if ($result !== false) {
        echo "<p style='color: green;'>✅ Manually added 'updated_to_admin' column</p>";
    } else {
        echo "<p style='color: red;'>❌ Failed to manually add 'updated_to_admin' column</p>";
    }
} else {
    echo "<p style='color: blue;'>ℹ️ 'updated_to_admin' column already exists</p>";
}

echo "<h3>Final Verification:</h3>";

// Final check
$final_columns = $wpdb->get_results("SHOW COLUMNS FROM $table_name");
$final_status = false;
$final_updated_to_admin = false;

foreach ($final_columns as $column) {
    if ($column->Field === 'status') {
        $final_status = true;
    } elseif ($column->Field === 'updated_to_admin') {
        $final_updated_to_admin = true;
    }
}

if ($final_status && $final_updated_to_admin) {
    echo "<p style='color: green; font-weight: bold;'>🎉 SUCCESS: Both 'status' and 'updated_to_admin' columns are now present in the table!</p>";
} else {
    echo "<p style='color: red; font-weight: bold;'>❌ FAILURE: One or both columns are still missing.</p>";
    if (!$final_status) {
        echo "<p style='color: red;'>- 'status' column is missing</p>";
    }
    if (!$final_updated_to_admin) {
        echo "<p style='color: red;'>- 'updated_to_admin' column is missing</p>";
    }
}

echo "<hr>";
echo "<p><strong>Note:</strong> This test script verifies that the columns are added correctly. When you reactivate the plugin, these columns should be automatically added to the wp_ga4_insights_user_reports table.</p>";
?> 