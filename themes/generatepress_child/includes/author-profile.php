<?php
/**
 * Author Profile Management
 */

// Create the database table on plugin activation
function create_author_profile_table() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'author_profiles';
    
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        user_id bigint(20) NOT NULL,
        display_name varchar(100) NOT NULL,
        job_title varchar(100),
        bio text,
        profile_image varchar(255),
        website varchar(255),
        linkedin varchar(255),
        twitter varchar(255),
        instagram varchar(255),
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        UNIQUE KEY user_id (user_id)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}
register_activation_hook(__FILE__, 'create_author_profile_table');

// Add Author Profiles menu to admin
function add_author_profiles_menu() {
    add_menu_page(
        'Author Profiles',
        'Author Profiles',
        'edit_posts',
        'author-profiles',
        'author_profiles_page',
        'dashicons-businessperson',
        30
    );

    add_submenu_page(
        'author-profiles',
        'All Authors',
        'All Authors',
        'edit_posts',
        'author-profiles',
        'author_profiles_page'
    );

    add_submenu_page(
        'author-profiles',
        'Add New Author Profile',
        'Add New',
        'edit_posts',
        'add-author-profile',
        'add_author_profile_page'
    );
}
add_action('admin_menu', 'add_author_profiles_menu');

// Author Profiles main page
function author_profiles_page() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'author_profiles';
    
    // Handle profile deletion
    if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
        $wpdb->delete($table_name, ['id' => $_GET['id']], ['%d']);
        echo '<div class="notice notice-success"><p>Author profile deleted successfully.</p></div>';
    }

    // Get all author profiles
    $profiles = $wpdb->get_results("SELECT * FROM $table_name ORDER BY display_name ASC");
    ?>
    <div class="wrap">
        <h1 class="wp-heading-inline">Author Profiles</h1>
        <a href="<?php echo admin_url('admin.php?page=add-author-profile'); ?>" class="page-title-action">Add New</a>
        
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>Display Name</th>
                    <th>Job Title</th>
                    <th>Social Links</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($profiles as $profile): ?>
                <tr>
                    <td>
                        <strong><?php echo esc_html($profile->display_name); ?></strong>
                    </td>
                    <td><?php echo esc_html($profile->job_title); ?></td>
                    <td>
                        <?php if ($profile->linkedin): ?>
                            <a href="<?php echo esc_url($profile->linkedin); ?>" target="_blank">LinkedIn</a> |
                        <?php endif; ?>
                        <?php if ($profile->twitter): ?>
                            <a href="<?php echo esc_url($profile->twitter); ?>" target="_blank">Twitter</a> |
                        <?php endif; ?>
                        <?php if ($profile->instagram): ?>
                            <a href="<?php echo esc_url($profile->instagram); ?>" target="_blank">Instagram</a>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="<?php echo admin_url('admin.php?page=add-author-profile&action=edit&id=' . $profile->id); ?>">Edit</a> |
                        <a href="<?php echo admin_url('admin.php?page=author-profiles&action=delete&id=' . $profile->id); ?>" 
                           onclick="return confirm('Are you sure you want to delete this profile?')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

// Add/Edit Author Profile page
function add_author_profile_page() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'author_profiles';
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_author_profile'])) {
        $data = [
            'user_id' => intval($_POST['user_id']),
            'display_name' => sanitize_text_field($_POST['display_name']),
            'job_title' => sanitize_text_field($_POST['job_title']),
            'bio' => wp_kses_post($_POST['bio']),
            'website' => esc_url_raw($_POST['website']),
            'linkedin' => esc_url_raw($_POST['linkedin']),
            'twitter' => esc_url_raw($_POST['twitter']),
            'instagram' => esc_url_raw($_POST['instagram'])
        ];

        if (isset($_POST['profile_id'])) {
            // Update existing profile
            $wpdb->update($table_name, $data, ['id' => $_POST['profile_id']], ['%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s'], ['%d']);
            echo '<div class="notice notice-success"><p>Author profile updated successfully.</p></div>';
        } else {
            // Insert new profile
            $wpdb->insert($table_name, $data, ['%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s']);
            echo '<div class="notice notice-success"><p>Author profile created successfully.</p></div>';
        }
    }

    // Get profile data if editing
    $profile = null;
    if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
        $profile = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $_GET['id']));
    }

    // Get all WordPress users who can be authors
    $users = get_users(['role__in' => ['administrator', 'editor', 'author', 'contributor']]);
    ?>
    <div class="wrap">
        <h1><?php echo $profile ? 'Edit Author Profile' : 'Add New Author Profile'; ?></h1>
        
        <form method="post" action="">
            <?php if ($profile): ?>
                <input type="hidden" name="profile_id" value="<?php echo $profile->id; ?>">
            <?php endif; ?>

            <table class="form-table">
                <tr>
                    <th><label for="user_id">Select User</label></th>
                    <td>
                        <select name="user_id" id="user_id" required>
                            <option value="">Select a user</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?php echo $user->ID; ?>" <?php selected($profile && $profile->user_id == $user->ID); ?>>
                                    <?php echo esc_html($user->display_name); ?> (<?php echo esc_html($user->user_email); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><label for="display_name">Display Name</label></th>
                    <td>
                        <input type="text" name="display_name" id="display_name" class="regular-text" 
                               value="<?php echo $profile ? esc_attr($profile->display_name) : ''; ?>" required>
                    </td>
                </tr>
                <tr>
                    <th><label for="job_title">Job Title</label></th>
                    <td>
                        <input type="text" name="job_title" id="job_title" class="regular-text" 
                               value="<?php echo $profile ? esc_attr($profile->job_title) : ''; ?>">
                    </td>
                </tr>
                <tr>
                    <th><label for="bio">Biography</label></th>
                    <td>
                        <?php 
                        wp_editor(
                            $profile ? $profile->bio : '', 
                            'bio', 
                            [
                                'textarea_name' => 'bio',
                                'textarea_rows' => 10,
                                'media_buttons' => true
                            ]
                        ); 
                        ?>
                    </td>
                </tr>
                <tr>
                    <th><label for="website">Website</label></th>
                    <td>
                        <input type="url" name="website" id="website" class="regular-text" 
                               value="<?php echo $profile ? esc_url($profile->website) : ''; ?>">
                    </td>
                </tr>
                <tr>
                    <th><label for="linkedin">LinkedIn URL</label></th>
                    <td>
                        <input type="url" name="linkedin" id="linkedin" class="regular-text" 
                               value="<?php echo $profile ? esc_url($profile->linkedin) : ''; ?>">
                    </td>
                </tr>
                <tr>
                    <th><label for="twitter">Twitter URL</label></th>
                    <td>
                        <input type="url" name="twitter" id="twitter" class="regular-text" 
                               value="<?php echo $profile ? esc_url($profile->twitter) : ''; ?>">
                    </td>
                </tr>
                <tr>
                    <th><label for="instagram">Instagram URL</label></th>
                    <td>
                        <input type="url" name="instagram" id="instagram" class="regular-text" 
                               value="<?php echo $profile ? esc_url($profile->instagram) : ''; ?>">
                    </td>
                </tr>
            </table>

            <p class="submit">
                <input type="submit" name="submit_author_profile" class="button button-primary" 
                       value="<?php echo $profile ? 'Update Profile' : 'Create Profile'; ?>">
            </p>
        </form>
    </div>
    <?php
}

// Function to get author profile data
function get_author_profile($user_id) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'author_profiles';
    return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE user_id = %d", $user_id));
}

// Override the default author data with custom profile data
function override_author_display_name($display_name) {
    $post = get_post();
    if (!$post) {
        return $display_name;
    }
    
    $user_id = $post->post_author;
    $profile = get_author_profile($user_id);
    return $profile ? $profile->display_name : $display_name;
}
add_filter('the_author', 'override_author_display_name');

// Override author description
function override_author_description($description) {
    $post = get_post();
    if (!$post) {
        return $description;
    }
    
    $user_id = $post->post_author;
    $profile = get_author_profile($user_id);
    return $profile ? $profile->bio : $description;
}
add_filter('get_the_author_description', 'override_author_description');

// Add profile image support
function add_profile_image_support() {
    add_theme_support('custom-header');
}
add_action('after_setup_theme', 'add_profile_image_support');

// Override author link
function override_author_link($link) {
    $post = get_post();
    if (!$post) {
        return $link;
    }
    
    $user_id = $post->post_author;
    $profile = get_author_profile($user_id);
    if ($profile) {
        return get_author_posts_url($user_id);
    }
    return $link;
}
add_filter('author_link', 'override_author_link');

// Override author display name in various places
function override_author_display_name_global($display_name, $user) {
    if (is_numeric($user)) {
        $user_id = $user;
    } elseif (is_object($user) && isset($user->ID)) {
        $user_id = $user->ID;
    } else {
        return $display_name;
    }
    
    $profile = get_author_profile($user_id);
    return $profile ? $profile->display_name : $display_name;
}
add_filter('get_the_author_display_name', 'override_author_display_name_global', 10, 2);

// Create database table on theme activation
function create_author_profile_table_on_activation() {
    create_author_profile_table();
}
add_action('after_switch_theme', 'create_author_profile_table_on_activation');

// Initialize the author profile system
function initialize_author_profile_system() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'author_profiles';
    
    // Check if table exists
    if($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
        create_author_profile_table();
    }
}
add_action('init', 'initialize_author_profile_system'); 