<?php
/**
 * GeneratePress child theme functions and definitions.
 *
 * Add your custom PHP in this file.
 * Only edit this file if you have direct access to it on your server (to fix errors if they happen).
 */

/**
 * Ensure OG image is always present for social media previews.
 *
 * If Yoast SEO is active, hooks into its image pipeline to provide a fallback.
 * If Yoast is not active, outputs full OG tags directly via wp_head.
 */
function thrivemattic_default_og_image_url() {
    return home_url( '/wp-content/uploads/2026/02/cropped-tm-__-logo-2-1.png' );
}

add_filter( 'wpseo_add_opengraph_additional_images', 'thrivemattic_yoast_og_image_fallback' );
function thrivemattic_yoast_og_image_fallback( $image_container ) {
    if ( ! $image_container->has_images() ) {
        $image_container->add_image_by_url( thrivemattic_default_og_image_url() );
    }
    return $image_container;
}

function thrivemattic_og_meta_tags() {
    if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) ) {
        return;
    }

    $default_image = thrivemattic_default_og_image_url();
    $site_name     = get_bloginfo( 'name' );

    if ( is_singular() ) {
        $og_title       = get_the_title();
        $og_description = has_excerpt() ? get_the_excerpt() : wp_trim_words( wp_strip_all_tags( get_the_content() ), 30, '...' );
        $og_url         = get_permalink();
        $og_type        = 'article';
        $og_image       = has_post_thumbnail() ? get_the_post_thumbnail_url( get_the_ID(), 'large' ) : $default_image;
    } else {
        $og_title       = $site_name;
        $og_description = get_bloginfo( 'description' );
        $og_url         = home_url( $_SERVER['REQUEST_URI'] );
        $og_type        = 'website';
        $og_image       = $default_image;
    }

    $og_description = esc_attr( wp_strip_all_tags( $og_description ) );

    echo '<meta property="og:title" content="' . esc_attr( $og_title ) . '" />' . "\n";
    echo '<meta property="og:description" content="' . $og_description . '" />' . "\n";
    echo '<meta property="og:url" content="' . esc_url( $og_url ) . '" />' . "\n";
    echo '<meta property="og:type" content="' . esc_attr( $og_type ) . '" />' . "\n";
    echo '<meta property="og:site_name" content="' . esc_attr( $site_name ) . '" />' . "\n";
    echo '<meta property="og:image" content="' . esc_url( $og_image ) . '" />' . "\n";
    echo '<meta property="og:image:width" content="1200" />' . "\n";
    echo '<meta property="og:image:height" content="630" />' . "\n";
    echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
    echo '<meta name="twitter:title" content="' . esc_attr( $og_title ) . '" />' . "\n";
    echo '<meta name="twitter:description" content="' . $og_description . '" />' . "\n";
    echo '<meta name="twitter:image" content="' . esc_url( $og_image ) . '" />' . "\n";
}
add_action( 'wp_head', 'thrivemattic_og_meta_tags', 5 );

// function add_owlcarousel_script() {
//     wp_enqueue_script( 'owl-carousel', get_stylesheet_directory_uri() . '/assets/js/owl.carousel.min.js', array('jquery'), '1.0', true );
//     wp_enqueue_style( 'owl-carousel', get_stylesheet_directory_uri() . '/assets/css/owl.carousel.min.css', array(), '1.6', 'all' );
// }
// add_action( 'wp_enqueue_scripts', 'add_owlcarousel_script' );

function custom_excerpt_length($length) {
    return 20; // Set the excerpt length to 20 words (adjust as needed)
}
add_filter('excerpt_length', 'custom_excerpt_length', 999);

function custom_excerpt_more($more) {
    return ''; // Remove the default "Read More" text
}
add_filter('excerpt_more', 'custom_excerpt_more');

function custom_excerpt_with_more_link() {
    global $post;

    // Get the content and apply shortcodes
    $content = apply_filters('the_content', get_the_content());
    
    // Strip shortcodes and HTML tags
    $content = strip_shortcodes($content);
    $content = wp_strip_all_tags($content);

    // Generate the excerpt, limiting to 20 words
    $excerpt = wp_trim_words($content, 20, '...');

    // Generate the "Read More" link
    $more_link = '<a href="' . get_permalink($post->ID) . '" class="read-more-link">' . __('Read More') . '</a>';

    // Return the combined excerpt and "Read More" link
    return $excerpt . '<br>' . $more_link;
}





if ( ! function_exists( 'generate_posted_on' ) ) :
    /**
     * Prints HTML with meta information for the current post-date/time and tags.
     */
    function generate_posted_on() {
        // Add author byline
        $author_string = sprintf(
            '<span class="author vcard"><a class="url fn n" href="%1$s">%2$s</a></span>',
            esc_url(get_author_posts_url(get_the_author_meta('ID'))),
            esc_html(get_the_author())
        );

        $time_string = '<time class="entry-date published updated" datetime="%1$s">%2$s</time>';
    
        if ( get_the_time( 'U' ) !== get_the_modified_time( 'U' ) ) {
            $time_string = '<time class="entry-date published" datetime="%1$s">%2$s</time><time class="updated" datetime="%3$s">%4$s</time>';
        }
    
        $time_string = sprintf(
            $time_string,
            esc_attr( get_the_date( DATE_W3C ) ),
            esc_html( get_the_date() ),
            esc_attr( get_the_modified_date( DATE_W3C ) ),
            esc_html( get_the_modified_date() )
        );
    
        $posted_on = sprintf(
            esc_html_x( '%s', 'post date', 'generatepress' ),
            '<span class="entry-date-link">' . $time_string . '</span>'
        );
        
        // Group posted_on and posted_by in a div
        echo '<div class="post-meta-line">';
        echo '<span class="posted-on"><img src="' . get_stylesheet_directory_uri() . '/assets/images/Date.png" alt="Calendar Icon"> ' . $posted_on . '</span>'; 
        echo '<span class="posted-by"><img src="' . get_stylesheet_directory_uri() . '/assets/images/Author.png" alt="Author Icon">  ' . $author_string . '</span>';
        
        
        $categories_list = get_the_category_list( esc_html__( ', ', 'generatepress' ) );
        $tags_list = get_the_tag_list( '', esc_html__( ', ', 'generatepress' ) );
        
        // Get number of tags
        $tags = get_the_tags();
        $tag_count = is_array($tags) ? count($tags) : 0;
        $tag_label = $tag_count === 1 ? 'Tag: ' : 'Tags: ';
        
        // Group categories and tags in a div
        if ( $categories_list || $tags_list ) {
            // echo '<div class="taxonomy-meta-line">';
            if ( $categories_list ) {
                echo '<span class="category-links"><img src="' . get_stylesheet_directory_uri() . '/assets/images/Category.png" alt="Category Icon"> ' . $categories_list . '</span>';
            }
            if ( $tags_list ) {
                echo '<span class="tag-links"><img src="' . get_stylesheet_directory_uri() . '/assets/images/tag.png" alt="tag Icon"> ' . $tags_list . '</span>';
            }
            // echo '</div>';
        }
        echo '</div>';
    }
endif;
    
function enqueue_fontawesome() {
    wp_enqueue_style( 'font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css' );
}
add_action( 'wp_enqueue_scripts', 'enqueue_fontawesome' );

// Add a new function to display meta information above thumbnail
function generate_meta_above_thumbnail() {
    if (is_single()) {  // Only show on single posts
        // Add author byline
        $author_string = sprintf(
            '<span class="author vcard"><a class="url fn n" href="%1$s">%2$s</a></span>',
            esc_url(get_author_posts_url(get_the_author_meta('ID'))),
            esc_html(get_the_author())
        );

        $time_string = '<time class="entry-date published updated" datetime="%1$s">%2$s</time>';
    
        if ( get_the_time( 'U' ) !== get_the_modified_time( 'U' ) ) {
            $time_string = '<time class="entry-date published" datetime="%1$s">%2$s</time><time class="updated" datetime="%3$s">%4$s</time>';
        }
    
        $time_string = sprintf(
            $time_string,
            esc_attr( get_the_date( DATE_W3C ) ),
            esc_html( get_the_date() ),
            esc_attr( get_the_modified_date( DATE_W3C ) ),
            esc_html( get_the_modified_date() )
        );
    
        $posted_on = sprintf(
            esc_html_x( '%s', 'post date', 'generatepress' ),
            '<span class="entry-date-link">' . $time_string . '</span>'
        );
        
        $categories_list = get_the_category_list( esc_html__( ', ', 'generatepress' ) );
        $tags_list = get_the_tag_list( '', esc_html__( ', ', 'generatepress' ) );
        
        // Output all meta information
        echo '<div class="post-meta-line above-thumbnail">';
        echo '<span class="posted-on"><img src="' . get_stylesheet_directory_uri() . '/assets/images/Date.png" alt="Calendar Icon"> ' . $posted_on . '</span>'; 
        echo '<span class="posted-by"><img src="' . get_stylesheet_directory_uri() . '/assets/images/Author.png" alt="Author Icon">  ' . $author_string . '</span>';
        
        if ( $categories_list ) {
            echo '<span class="category-links"><img src="' . get_stylesheet_directory_uri() . '/assets/images/Category.png" alt="Category Icon"> ' . $categories_list . '</span>';
        }
        if ( $tags_list ) {
            echo '<span class="tag-links"><img src="' . get_stylesheet_directory_uri() . '/assets/images/tag.png" alt="tag Icon"> ' . $tags_list . '</span>';
        }
        echo '</div>';
    }
}

// Hook the new function before the thumbnail
add_action('generate_before_content', 'generate_meta_above_thumbnail', 5);

// Remove the default meta position for single posts
function remove_default_meta_position() {
    if (is_single()) {
        remove_action('generate_after_entry_title', 'generate_post_meta');
    }
}
add_action('wp', 'remove_default_meta_position');

function enqueue_custom_scripts() {
    wp_enqueue_script('custom-scripts', get_stylesheet_directory_uri() . '/assets/js/custom.js', array('jquery'), '1.0', true);
}
add_action('wp_enqueue_scripts', 'enqueue_custom_scripts');

// Chart scroll-in animations (bar grow, count-up stats, Chart.js replay, card fade).
// Singular posts + report pages only; scoped in JS to [data-embed-id] chart wrappers.
function tm_enqueue_chart_anim() {
    if ( ! is_singular() ) {
        return;
    }
    wp_enqueue_script(
        'tm-chart-anim',
        get_stylesheet_directory_uri() . '/assets/js/tm-chart-anim.js',
        array(),
        '20260531j',
        true
    );
}
add_action('wp_enqueue_scripts', 'tm_enqueue_chart_anim');

// Chart.js for the Private University Research hub (page renders raw Chart.js
// canvases via wp:html blocks instead of tm/chart, so Chart.js must be loaded
// explicitly). Page-gated so it never affects any other page.
function tm_enqueue_pur_chartjs() {
    if ( ! is_page( 'private-university-marketing-research' ) ) {
        return;
    }
    wp_enqueue_script(
        'tm-chartjs',
        'https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js',
        array(),
        '4',
        true
    );
}
add_action('wp_enqueue_scripts', 'tm_enqueue_pur_chartjs');

// Homepage hero radar + Halo dashboard animation. Front page only; the JS is
// namespaced to .tmhp- selectors so it is inert anywhere else even if loaded.
function tm_enqueue_home_anim() {
    if ( ! is_front_page() ) {
        return;
    }
    wp_enqueue_script(
        'tm-home-anim',
        get_stylesheet_directory_uri() . '/assets/js/tm-home.js',
        array(),
        '20260612home4',
        true
    );
}
add_action('wp_enqueue_scripts', 'tm_enqueue_home_anim');

// chartjs-plugin-datalabels crash guard. Must load in the HEAD (in_footer = false) so its
// window.ChartDataLabels accessor is installed BEFORE the body's inline chart scripts assign
// the plugin and create charts. Prevents the "_labels of undefined" draw crash that blanked
// charts on pages where a load-time chart raced the global datalabels registration.
function tm_enqueue_datalabels_guard() {
    if ( ! is_singular() ) {
        return;
    }
    wp_enqueue_script(
        'tm-datalabels-guard',
        get_stylesheet_directory_uri() . '/assets/js/tm-datalabels-guard.js',
        array(),
        '20260531a',
        false   // HEAD, not footer — must run before inline CDN datalabels load
    );
}
add_action('wp_enqueue_scripts', 'tm_enqueue_datalabels_guard');

// Hide the GeneratePress featured image on archive/excerpt views for posts flagged
// _tm_hide_featured_image (covers tag/default archives rendered via content.php).
// OG image is untouched: this filter only runs in GP's non-singular excerpt output.
add_filter('generate_featured_image_output', function ($output) {
    if ( get_post_meta( get_the_ID(), '_tm_hide_featured_image', true ) && (int) get_the_ID() !== (int) get_queried_object_id() ) {
        return '';
    }
    return $output;
});


// Customize comment form fields
function custom_comment_form_fields($fields) {
    // Remove the default fields completely
    $fields = array();
    
    $commenter = wp_get_current_commenter();
    $req = get_option('require_name_email');
    $aria_req = ($req ? " aria-required='true'" : '');

    // Create new array with desired order
    $new_fields = array();
    
    // Wrap the three input fields in a div
    $new_fields['author_email_url'] = '<div class="comment-form-inputs">';
    
    // 1. Name field
    $new_fields['author_email_url'] .= '<p class="comment-form-author">' .
        '<input id="author" name="author" type="text" placeholder="' . __('Name *', 'generatepress_child') . '" value="' . 
        esc_attr($commenter['comment_author']) . '" size="30"' . $aria_req . ' /></p>';

    // 2. Email field
    $new_fields['author_email_url'] .= '<p class="comment-form-email">' .
        '<input id="email" name="email" type="email" placeholder="' . __('Email *', 'generatepress_child') . '" value="' . 
        esc_attr($commenter['comment_author_email']) . '" size="30"' . $aria_req . ' /></p>';

    // 3. Website field
    $new_fields['author_email_url'] .= '<p class="comment-form-url">' .
        '<input id="url" name="url" type="url" placeholder="' . __('Website', 'generatepress_child') . '" value="' . 
        esc_attr($commenter['comment_author_url']) . '" size="30" /></p>';
    
    $new_fields['author_email_url'] .= '</div>';

    return $new_fields;
}
add_filter('comment_form_default_fields', 'custom_comment_form_fields', 20);

// Remove the parent theme's comment fields filter
function remove_parent_comment_fields() {
    remove_filter('comment_form_default_fields', 'generate_filter_comment_fields');
}
add_action('init', 'remove_parent_comment_fields');

// Customize comment form defaults
function custom_comment_form_defaults($defaults) {
    $defaults['title_reply'] = __('Leave a Comment', 'generatepress_child');
    $defaults['title_reply_before'] = '<h3 id="reply-title" class="comment-reply-title">';
    $defaults['title_reply_after'] = '</h3>';
    
    // 4. Comment textarea
    $defaults['comment_field'] = '<p class="comment-form-comment">' .
        '<textarea id="comment" name="comment" placeholder="' . __('Your Comment *', 'generatepress_child') . 
        '" cols="45" rows="8" aria-required="true"></textarea></p>';
    
    // Remove the notes that appear before the form
    $defaults['comment_notes_before'] = '';
    
    // Remove the default cookies consent position
    $defaults['comment_notes_after'] = '';
    
    // Submit button
    $defaults['submit_button'] = '<input name="submit" type="submit" id="submit" class="submit" value="' . __('Post Comment', 'generatepress_child') . '">';
    $defaults['submit_field'] = '<p class="form-submit">%1$s %2$s</p>';
    
    return $defaults;
}
add_filter('comment_form_defaults', 'custom_comment_form_defaults');

// Reorder the comment form fields
function reorder_comment_form_fields($fields) {
    if (isset($fields['comment'])) {
        $comment_field = $fields['comment'];
        unset($fields['comment']);
    }
    
    if (isset($fields['cookies'])) {
        $cookies_field = $fields['cookies'];
        unset($fields['cookies']);
    }
    
    // Add fields back in desired order
    if (isset($fields['author'])) {
        $fields['author'] = $fields['author'];
    }
    if (isset($fields['email'])) {
        $fields['email'] = $fields['email'];
    }
    if (isset($fields['url'])) {
        $fields['url'] = $fields['url'];
    }
    if (isset($comment_field)) {
        $fields['comment'] = $comment_field;
    }
    
    // Add cookies consent field
    $fields['cookies'] = '<p class="comment-form-cookies-consent">
        <input id="wp-comment-cookies-consent" name="wp-comment-cookies-consent" type="checkbox" value="yes">
        <label for="wp-comment-cookies-consent">' . __('Save my name, email, and website in this browser for the next time I comment.', 'generatepress_child') . '</label>
    </p>';
    
    return $fields;
}
add_filter('comment_form_fields', 'reorder_comment_form_fields');

/**
 * Register Custom Post Type 'Project' and its taxonomies
 */
function create_project_post_type() {
    // First, unregister any existing 'project' post type
    if (post_type_exists('project')) {
        unregister_post_type('project');
    }

    // Then register our new project post type
    // Register Project Custom Post Type
    $labels = array(
        'name'               => _x('Projects', 'post type general name', 'generatepress_child'),
        'singular_name'      => _x('Project', 'post type singular name', 'generatepress_child'),
        'menu_name'          => _x('Projects', 'admin menu', 'generatepress_child'),
        'name_admin_bar'     => _x('Project', 'add new on admin bar', 'generatepress_child'),
        'add_new'            => _x('Add New', 'project', 'generatepress_child'),
        'add_new_item'       => __('Add New Project', 'generatepress_child'),
        'new_item'           => __('New Project', 'generatepress_child'),
        'edit_item'          => __('Edit Project', 'generatepress_child'),
        'view_item'          => __('View Project', 'generatepress_child'),
        'all_items'          => __('All Projects', 'generatepress_child'),
        'search_items'       => __('Search Projects', 'generatepress_child'),
        'not_found'          => __('No projects found.', 'generatepress_child'),
        'not_found_in_trash' => __('No projects found in Trash.', 'generatepress_child')
    );

    $args = array(
        'labels'             => $labels,
        'public'             => true,
        'publicly_queryable' => true,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'query_var'          => true,
        'rewrite'            => array(
            'slug' => 'project',  // This will create URLs like /project/post-name
            'with_front' => false // This prevents the /blog/ prefix from being added
        ),
        'capability_type'    => 'post',
        'has_archive'        => false,
        'hierarchical'       => false,
        'menu_position'      => 5,
        'menu_icon'          => 'dashicons-portfolio',
        'supports'           => array('title', 'editor', 'thumbnail', 'excerpt', 'custom-fields')
    );

    register_post_type('project', $args);

    // Project taxonomies removed
}
add_action('init', 'create_project_post_type');

// Flush rewrite rules only on theme activation
function project_rewrite_flush() {
    create_project_post_type();
    flush_rewrite_rules();
}
add_action('after_switch_theme', 'project_rewrite_flush');

// Add this code temporarily for debugging
add_action('init', 'debug_post_types', 999);
function debug_post_types() {
    $post_types = get_post_types(array(), 'names');
    error_log('Registered post types: ' . print_r($post_types, true));
}

// Update the project template styles
function project_template_styles() {
    if (is_singular('project')) {
        wp_add_inline_style('generate-style', '
            .inside-article {
                padding: 40px;
            }
            
            .entry-header {
                margin-bottom: 2em;
            }
            
            .featured-image {
                margin-bottom: 2em;
            }
            
            .featured-image img {
                width: 100%;
                height: auto;
            }
            
            .project-meta {
                margin: 1.5em 0;
                padding: 1.5em;
                background: #f7f7f7;
                border-radius: 4px;
            }
            
            .project-categories,
            .project-tags {
                margin-bottom: 0.5em;
            }
            
            .meta-label {
                font-weight: bold;
                color: #333;
                margin-right: 0.5em;
            }
            
            .project-meta a {
                color: #1e73be;
                text-decoration: none;
            }
            
            .project-meta a:hover {
                text-decoration: underline;
            }
            
            .entry-content {
                margin: 2em 0;
                line-height: 1.8;
            }
            
            .entry-content p {
                margin-bottom: 1.5em;
            }
            
            .entry-content img {
                max-width: 100%;
                height: auto;
            }
        ');
    }
}
add_action('wp_enqueue_scripts', 'project_template_styles');

function enqueue_footer_scripts() {
    wp_enqueue_script('footer-scripts', get_stylesheet_directory_uri() . '/assets/js/footer.js', array('jquery'), '1.0', true);
}
add_action('wp_enqueue_scripts', 'enqueue_footer_scripts');

// Include newsletter form functionality
require_once get_stylesheet_directory() . '/includes/newsletter-form.php';

/**
 * Add custom user profile fields
 */
function thrivemattic_add_user_fields( $user ) {
    ?>
    <h3><?php _e('Additional Profile Information', 'generatepress-child'); ?></h3>
    <table class="form-table">
        <tr>
            <th><label for="job_title"><?php _e('Job Title', 'generatepress-child'); ?></label></th>
            <td>
                <input type="text" name="job_title" id="job_title" value="<?php echo esc_attr(get_user_meta($user->ID, 'job_title', true)); ?>" class="regular-text" />
            </td>
        </tr>
        <tr>
            <th><label for="linkedin"><?php _e('LinkedIn URL', 'generatepress-child'); ?></label></th>
            <td>
                <input type="url" name="linkedin" id="linkedin" value="<?php echo esc_attr(get_user_meta($user->ID, 'linkedin', true)); ?>" class="regular-text" />
            </td>
        </tr>
        <tr>
            <th><label for="twitter"><?php _e('Twitter URL', 'generatepress-child'); ?></label></th>
            <td>
                <input type="url" name="twitter" id="twitter" value="<?php echo esc_attr(get_user_meta($user->ID, 'twitter', true)); ?>" class="regular-text" />
            </td>
        </tr>
        <tr>
            <th><label for="instagram"><?php _e('Instagram URL', 'generatepress-child'); ?></label></th>
            <td>
                <input type="url" name="instagram" id="instagram" value="<?php echo esc_attr(get_user_meta($user->ID, 'instagram', true)); ?>" class="regular-text" />
            </td>
        </tr>
    </table>
    <?php
}
add_action( 'show_user_profile', 'thrivemattic_add_user_fields' );
add_action( 'edit_user_profile', 'thrivemattic_add_user_fields' );

/**
 * Save custom user profile fields
 */
function thrivemattic_save_user_fields( $user_id ) {
    if ( !current_user_can( 'edit_user', $user_id ) ) {
        return false;
    }

    update_user_meta( $user_id, 'job_title', sanitize_text_field( $_POST['job_title'] ) );
    update_user_meta( $user_id, 'linkedin', esc_url_raw( $_POST['linkedin'] ) );
    update_user_meta( $user_id, 'twitter', esc_url_raw( $_POST['twitter'] ) );
    update_user_meta( $user_id, 'instagram', esc_url_raw( $_POST['instagram'] ) );
}
add_action( 'personal_options_update', 'thrivemattic_save_user_fields' );
add_action( 'edit_user_profile_update', 'thrivemattic_save_user_fields' );

/**
 * Register Custom Post Type for Author Profiles
 */
function create_author_profile_post_type() {
    $labels = array(
        'name'               => _x('Author Profiles', 'post type general name', 'generatepress-child'),
        'singular_name'      => _x('Author Profile', 'post type singular name', 'generatepress-child'),
        'menu_name'          => _x('Author Profiles', 'admin menu', 'generatepress-child'),
        'name_admin_bar'     => _x('Author Profile', 'add new on admin bar', 'generatepress-child'),
        'add_new'            => _x('Add New Profile', 'author profile', 'generatepress-child'),
        'add_new_item'       => __('Add New Author Profile', 'generatepress-child'),
        'new_item'           => __('New Author Profile', 'generatepress-child'),
        'edit_item'          => __('Edit Author Profile', 'generatepress-child'),
        'view_item'          => __('View Author Profile', 'generatepress-child'),
        'all_items'          => __('All Author Profiles', 'generatepress-child'),
        'search_items'       => __('Search Author Profiles', 'generatepress-child'),
        'not_found'          => __('No author profiles found.', 'generatepress-child'),
        'not_found_in_trash' => __('No author profiles found in Trash.', 'generatepress-child')
    );

    $args = array(
        'labels'             => $labels,
        'public'             => true,
        'publicly_queryable' => true,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'query_var'          => true,
        'rewrite'            => array('slug' => 'author-profile'),
        'capability_type'    => 'post',
        'has_archive'        => false,
        'hierarchical'       => false,
        'menu_position'      => 5,
        'menu_icon'          => 'dashicons-businessperson',
        'supports'           => array('title', 'editor', 'thumbnail', 'custom-fields'),
        'show_in_rest'       => true,
    );

    register_post_type('author_profile', $args);
}
add_action('init', 'create_author_profile_post_type');

/**
 * Add custom meta box for author profile details
 */
function add_author_profile_meta_boxes() {
    add_meta_box(
        'author_profile_details',
        __('Author Profile Details', 'generatepress-child'),
        'render_author_profile_meta_box',
        'author_profile',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'add_author_profile_meta_boxes');

/**
 * Render meta box content
 */
function render_author_profile_meta_box($post) {
    // Add nonce for security
    wp_nonce_field('author_profile_meta_box', 'author_profile_meta_box_nonce');

    // Get existing values
    $job_title = get_post_meta($post->ID, '_job_title', true);
    $linkedin = get_post_meta($post->ID, '_linkedin', true);
    $twitter = get_post_meta($post->ID, '_twitter', true);
    $instagram = get_post_meta($post->ID, '_instagram', true);
    $website = get_post_meta($post->ID, '_website', true);
    $associated_user = get_post_meta($post->ID, '_associated_user', true);

    // Get all WordPress users
    $users = get_users(array('role__in' => array('administrator', 'editor', 'author', 'contributor')));
    ?>
    <div class="author-profile-fields">
        <p>
            <label for="associated_user"><?php _e('Associated WordPress User:', 'generatepress-child'); ?></label><br>
            <select name="associated_user" id="associated_user" class="widefat">
                <option value=""><?php _e('Select a user...', 'generatepress-child'); ?></option>
                <?php foreach ($users as $user) : ?>
                    <option value="<?php echo esc_attr($user->ID); ?>" <?php selected($associated_user, $user->ID); ?>>
                        <?php echo esc_html($user->display_name) . ' (' . esc_html($user->user_email) . ')'; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <label for="job_title"><?php _e('Job Title:', 'generatepress-child'); ?></label><br>
            <input type="text" id="job_title" name="job_title" value="<?php echo esc_attr($job_title); ?>" class="widefat">
        </p>
        <p>
            <label for="website"><?php _e('Website:', 'generatepress-child'); ?></label><br>
            <input type="url" id="website" name="website" value="<?php echo esc_url($website); ?>" class="widefat">
        </p>
        <p>
            <label for="linkedin"><?php _e('LinkedIn URL:', 'generatepress-child'); ?></label><br>
            <input type="url" id="linkedin" name="linkedin" value="<?php echo esc_url($linkedin); ?>" class="widefat">
        </p>
        <p>
            <label for="twitter"><?php _e('Twitter URL:', 'generatepress-child'); ?></label><br>
            <input type="url" id="twitter" name="twitter" value="<?php echo esc_url($twitter); ?>" class="widefat">
        </p>
        <p>
            <label for="instagram"><?php _e('Instagram URL:', 'generatepress-child'); ?></label><br>
            <input type="url" id="instagram" name="instagram" value="<?php echo esc_url($instagram); ?>" class="widefat">
        </p>
    </div>
    <?php
}

/**
 * Save meta box data
 */
function save_author_profile_meta_box($post_id) {
    // Check if our nonce is set and verify it
    if (!isset($_POST['author_profile_meta_box_nonce']) || 
        !wp_verify_nonce($_POST['author_profile_meta_box_nonce'], 'author_profile_meta_box')) {
        return;
    }

    // If this is an autosave, don't do anything
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    // Check the user's permissions
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    // Save the data
    $fields = array(
        'job_title' => 'sanitize_text_field',
        'website' => 'esc_url_raw',
        'linkedin' => 'esc_url_raw',
        'twitter' => 'esc_url_raw',
        'instagram' => 'esc_url_raw',
        'associated_user' => 'intval'
    );

    foreach ($fields as $field => $sanitize_callback) {
        if (isset($_POST[$field])) {
            update_post_meta(
                $post_id,
                '_' . $field,
                $sanitize_callback($_POST[$field])
            );
        }
    }
}
add_action('save_post_author_profile', 'save_author_profile_meta_box');

/**
 * Get author profile data by user ID with improved error handling
 */
function get_author_profile_by_user($user_id) {
    if (!$user_id) {
        return false;
    }

    $args = array(
        'post_type' => 'author_profile',
        'meta_key' => '_associated_user',
        'meta_value' => $user_id,
        'posts_per_page' => 1,
        'post_status' => 'publish'
    );

    $profile_query = new WP_Query($args);
    
    if ($profile_query->have_posts()) {
        $profile_query->the_post();
        $profile_id = get_the_ID();
        
        $profile_data = array(
            'profile_id' => $profile_id,
            'job_title' => get_post_meta($profile_id, '_job_title', true),
            'website' => get_post_meta($profile_id, '_website', true),
            'linkedin' => get_post_meta($profile_id, '_linkedin', true),
            'twitter' => get_post_meta($profile_id, '_twitter', true),
            'instagram' => get_post_meta($profile_id, '_instagram', true),
            'bio' => get_post_field('post_content', $profile_id),
            'avatar' => get_the_post_thumbnail_url($profile_id, 'full')
        );
        
        wp_reset_postdata();
        return $profile_data;
    }
    
    wp_reset_postdata();
    return false;
}

/**
 * Override the default author data with custom profile data
 */
function override_author_data($data, $user_id) {
    $profile = get_author_profile_by_user($user_id);
    
    if ($profile) {
        return array(
            'job_title' => $profile['job_title'],
            'website' => $profile['website'],
            'linkedin' => $profile['linkedin'],
            'twitter' => $profile['twitter'],
            'instagram' => $profile['instagram'],
            'bio' => $profile['bio'],
            'avatar' => $profile['avatar']
        );
    }
    
    return $data;
}

/**
 * Add debug logging for author page
 */
function debug_author_page() {
    if (is_author()) {
        $author = get_queried_object();
        $author_id = $author->ID;
        $author_profile = get_author_profile_by_user($author_id);
        
        error_log('Author ID: ' . $author_id);
        error_log('Author Display Name: ' . $author->display_name);
        error_log('Author Profile Data: ' . print_r($author_profile, true));
    }
}
add_action('template_redirect', 'debug_author_page');

/**
 * Remove Custom Fields metabox from Author Profile
 */
function remove_custom_fields_from_author_profile() {
    remove_meta_box('postcustom', 'author_profile', 'normal');
}
add_action('add_meta_boxes', 'remove_custom_fields_from_author_profile', 40);

function enqueue_author_filter_script() {
    if (is_page('posts-by-author')) {  // Only load on posts-by-author page
        wp_enqueue_script('author-filter', get_stylesheet_directory_uri() . '/assets/js/author-filter.js', array('jquery'), '1.0', true);
    }
}
add_action('wp_enqueue_scripts', 'enqueue_author_filter_script');

function enqueue_author_page_script() {
    if (is_author()) {  // Only load on author pages
        wp_enqueue_script('author-page', get_stylesheet_directory_uri() . '/assets/js/author-page.js', array('jquery'), '1.0', true);
        
        // Add inline CSS for the author articles button
        $css = "
            .author-articles-button {
                display: inline-block;
                padding: 10px 20px;
                margin-top: 20px;
                background: linear-gradient(73.86deg, #02010F 10.11%, #490F81 46.28%, #02010F 87.9%);
                color: #fff;
                text-decoration: none;
                border-radius: 5px;
                transition: opacity 0.3s ease;
            }
            .author-articles-button:hover {
                opacity: 0.9;
                color: #fff;
            }
        ";
        wp_add_inline_style('generate-style', $css);
    }
}
add_action('wp_enqueue_scripts', 'enqueue_author_page_script');

/**
 * Modify admin bar menu to change "Edit User" to "Edit Author"
 */
function modify_admin_bar_menu($wp_admin_bar) {
    if (is_author()) {
        // Get the current author
        $author = get_queried_object();
        
        // Get the author profile post
        $args = array(
            'post_type' => 'author_profile',
            'meta_key' => '_associated_user',
            'meta_value' => $author->ID,
            'posts_per_page' => 1
        );
        $profile_query = new WP_Query($args);
        
        if ($profile_query->have_posts()) {
            $profile_query->the_post();
            $profile_id = get_the_ID();
            wp_reset_postdata();
            
            // Remove the original "Edit User" node
            $wp_admin_bar->remove_node('edit');
            
            // Add new "Edit Author" node
            $wp_admin_bar->add_node(array(
                'id' => 'edit-author',
                'title' => 'Edit Author',
                'href' => admin_url('post.php?post=' . $profile_id . '&action=edit')
            ));
        }
    }
}
add_action('admin_bar_menu', 'modify_admin_bar_menu', 80);

/**
 * Modify author profile permalink to use author's full name
 */
function modify_author_profile_link($post_link, $post) {
    if ($post->post_type === 'author_profile') {
        // Get the associated user
        $user_id = get_post_meta($post->ID, '_associated_user', true);
        if ($user_id) {
            $user = get_user_by('id', $user_id);
            if ($user) {
                // Get the full name from display name
                $full_name = $user->display_name;
                // Create URL-friendly version of the name
                $name_slug = sanitize_title($full_name);
                return home_url('/author/' . $name_slug . '/');
            }
        }
    }
    return $post_link;
}
add_filter('post_type_link', 'modify_author_profile_link', 10, 2);

/**
 * Modify author base permalink structure
 */
function modify_author_link($link, $author_id) {
    $author = get_user_by('id', $author_id);
    if ($author) {
        // Get the full name from display name
        $full_name = $author->display_name;
        // Create URL-friendly version of the name
        $name_slug = sanitize_title($full_name);
        return home_url('/author/' . $name_slug);
    }
    return $link;
}
add_filter('author_link', 'modify_author_link', 10, 2);

/**
 * Add custom rewrite rules for author URLs
 */
function add_custom_author_rewrite_rules() {
    // Get all authors
    $authors = get_users(['who' => 'authors']);
    
    foreach ($authors as $author) {
        $name_slug = sanitize_title($author->display_name);
        
        // Add rewrite rule for the full name
        add_rewrite_rule(
            '^author/' . $name_slug . '/?$',
            'index.php?author=' . $author->ID,
            'top'
        );
    }
}
add_action('init', 'add_custom_author_rewrite_rules');

/**
 * Flush rewrite rules when saving user profile or author profile
 */
function flush_rules_on_save($user_id) {
    delete_option('rewrite_rules');
}
add_action('profile_update', 'flush_rules_on_save');
add_action('user_register', 'flush_rules_on_save');
add_action('save_post_author_profile', 'flush_rules_on_save');

/**
 * Filter author template to ensure correct template is loaded
 */
function custom_author_template($template) {
    if (is_author()) {
        $author = get_queried_object();
        $name_slug = sanitize_title($author->display_name);
        
        // Check if we're on the correct URL format
        if (strpos($_SERVER['REQUEST_URI'], '/author/' . $name_slug) !== false) {
            return $template;
        }
        
        // If not on correct format, redirect once
        $correct_url = home_url('/author/' . $name_slug);
        if ($correct_url !== home_url($_SERVER['REQUEST_URI'])) {
            wp_redirect($correct_url, 301);
            exit;
        }
    }
    return $template;
}
add_filter('template_include', 'custom_author_template', 99);

// Add this temporarily, visit the site once, then remove it
add_action('init', function() {
    flush_rewrite_rules();
}, 20);

// Add this line to your existing functions.php
require_once get_stylesheet_directory() . '/includes/comment-form.php';

// Add Razorpay integration
require_once get_stylesheet_directory() . '/includes/razorpay-integration.php';
// Add SEO Payment handler
require_once get_stylesheet_directory() . "/includes/seo-payment-handler.php";
// Add SEO Intake handler
require_once get_stylesheet_directory() . "/includes/seo-intake-handler.php";

add_action('init', function() {
    error_log('Theme directory: ' . get_stylesheet_directory());
});






function add_custom_footer_script() {
    ?>
    <script>
      document.addEventListener("DOMContentLoaded", function () {
        const elements = [
          document.querySelector("form#commentform input#submit"),
          document.querySelector(".ai-title-meta-form-wrapper button.generate-button"),
          document.querySelector("button#analyze-prompt"),
          document.querySelector(".seo-analyzer-widget form.seo-analyzer-form button"),
          document.querySelector("p.cf7_submit_btn input.cf7-submit")
        ];

        elements.forEach(function (el) {
          if (el) {
            el.classList.add("et_pb_button");
          }
        });
      });
    </script>
    <?php
}
add_action('wp_footer', 'add_custom_footer_script');



// Prevent caching of admin-ajax.php requests
add_action('init', function() {
    if (strpos($_SERVER['REQUEST_URI'], 'admin-ajax.php') !== false) {
        header_remove('Cache-Control');
        header_remove('Pragma');
        header_remove('Expires');
        
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Cache-Control: post-check=0, pre-check=0', false);
        header('Pragma: no-cache');
        header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
        header('X-Cloudflare-Skip-Cache: 1');
    }
});

// Add cache-control headers
add_filter('wp_headers', function($headers) {
    if (strpos($_SERVER['REQUEST_URI'], 'admin-ajax.php') !== false) {
        $headers['Cache-Control'] = 'no-store, no-cache, must-revalidate, max-age=0';
        $headers['Pragma'] = 'no-cache';
        $headers['Expires'] = 'Thu, 01 Jan 1970 00:00:00 GMT';
        $headers['X-Cloudflare-Skip-Cache'] = '1';
        $headers['X-Accel-Expires'] = '0';
    }
    return $headers;
}); 





add_filter('wpcf7_validate', 'limit_cf7_submissions_by_ip', 10, 2);

function limit_cf7_submissions_by_ip($result, $tags) {
    // Only apply to specific form ID (optional)
    $form_id = absint(WPCF7_ContactForm::get_current()->id());
    $target_form_id = 1844; // Change to your actual form ID

    if ($form_id !== $target_form_id) {
        return $result;
    }

    $ip_address = $_SERVER['REMOTE_ADDR'];
    $limit = 1;
    $duration = HOUR_IN_SECONDS;

    $key = 'cf7_ip_limit_' . md5($form_id . '_' . $ip_address);
    $count = (int) get_transient($key);

    if ($count >= $limit) {
        $result->invalidate('', "You have already submitted this form. Try again later.");
    } else {
        set_transient($key, $count + 1, $duration);
    }

    return $result;
}

add_action('wpcf7_mail_sent', 'send_cf7_data_to_brevo');

function send_cf7_data_to_brevo($contact_form) {
    // Replace with your CF7 form ID
    $form_id = 2707;
    $target_list_id = 16; // Brevo list ID
    $api_key = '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'; // replace with your real key

    if ($contact_form->id() != $form_id) {
        return;
    }

    // Get submitted data
    $submission = WPCF7_Submission::get_instance();
    if (!$submission) return;

    $data = $submission->get_posted_data();

    // Map CF7 fields → Brevo attributes
    $name        = sanitize_text_field($data['your-name'] ?? '');
    $email       = sanitize_email($data['your-email'] ?? '');
    $designation = sanitize_text_field($data['your-designation'] ?? '');
    $company     = sanitize_text_field($data['your-company'] ?? '');

    if (empty($email)) return; // email required by Brevo

    // Build payload
    $payload = [
        "email" => $email,
        "attributes" => [
            "FIRSTNAME"   => $name,
            "DESIGNATION" => $designation,
            "COMPANY"     => $company,
        ],
        "listIds" => [$target_list_id],
        "updateEnabled" => true
    ];

    // Send to Brevo API
    $response = wp_remote_post('https://api.brevo.com/v3/contacts', [
        'headers' => [
            'api-key' => $api_key,
            'Content-Type' => 'application/json'
        ],
        'body' => json_encode($payload),
        'timeout' => 20
    ]);

    // Optional: log errors to debug.log
    if (is_wp_error($response)) {
        error_log('Brevo API Error: ' . $response->get_error_message());
    } else {
        error_log('Brevo API Response: ' . wp_remote_retrieve_body($response));
    }
}




/**
 * Inject page URL into CF7 hidden field (page_url)
 */
add_action('wp_footer', function () {
    ?>
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('input[name="page_url"]').forEach(function (el) {
          el.value = window.location.href;
        });
      });
    </script>
    <?php
  });

  /**
 * Send CF7 Subscribe Form (ID: 2947) data to Brevo List (ID: 17)
 */
add_action('wpcf7_mail_sent', 'tm_send_cf7_subscribe_to_brevo');

function tm_send_cf7_subscribe_to_brevo($contact_form) {

  // Only run for CF7 form ID 2947
  if ($contact_form->id() != 2919) {
    return;
  }

  $submission = WPCF7_Submission::get_instance();
  if (!$submission) {
    return;
  }

  $data = $submission->get_posted_data();

  // Capture email
  $email = isset($data['user_email']) ? sanitize_email($data['user_email']) : '';

  // Capture page URL (JS first, fallback to referer)
  $page_url = '';
  if (!empty($data['page_url'])) {
    $page_url = esc_url_raw($data['page_url']);
  } elseif (!empty($_SERVER['HTTP_REFERER'])) {
    $page_url = esc_url_raw($_SERVER['HTTP_REFERER']);
  }

  if (empty($email)) {
    return;
  }

  // 🔑 Brevo API key (replace this)
  $api_key = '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';

  $body = array(
    'email' => $email,
    'attributes' => array(
      'URL' => $page_url
    ),
    'listIds' => array(17),
    'updateEnabled' => true
  );

  wp_remote_post(
    'https://api.brevo.com/v3/contacts',
    array(
      'headers' => array(
        'Content-Type' => 'application/json',
        'api-key' => $api_key
      ),
      'body' => wp_json_encode($body),
      'timeout' => 15
    )
  );
}



/**
 * ===================================================================
 * Inside the Digital Presence of Foreign Universities in India - Report Download Gate
 * ===================================================================
 * 1. Renders a modal with CF7 form on the target page
 * 2. JS intercepts .Download_Univ_Report clicks, shows modal, sets hidden report_title
 * 3. On CF7 submission success, opens the original PDF link
 * 4. Sends form data to Brevo list 21
 * ===================================================================
 */

/**
 * Send CF7 form (ID 4105) data to Brevo List ID 21
 */
add_action( 'wpcf7_mail_sent', 'tm_send_report_download_to_brevo' );

function tm_send_report_download_to_brevo( $contact_form ) {
    if ( $contact_form->id() != 4105 ) {
        return;
    }

    $submission = WPCF7_Submission::get_instance();
    if ( ! $submission ) {
        return;
    }

    $data = $submission->get_posted_data();

    $name         = sanitize_text_field( $data['your-name'] ?? '' );
    $email        = sanitize_email( $data['your-email'] ?? '' );
    $designation  = sanitize_text_field( $data['your-designation'] ?? '' );
    $report_title = sanitize_text_field( $data['report_title'] ?? '' );

    if ( empty( $email ) ) {
        return;
    }

    $api_key = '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';

    $payload = array(
        'email'      => $email,
        'attributes' => array(
            'NAME'         => $name,
            'DESIGNATION'  => $designation,
            'REPORT_TITLE' => $report_title,
        ),
        'listIds'       => array( 21 ),
        'updateEnabled' => true,
    );

    $response = wp_remote_post( 'https://api.brevo.com/v3/contacts', array(
        'headers' => array(
            'api-key'      => $api_key,
            'Content-Type' => 'application/json',
        ),
        'body'    => wp_json_encode( $payload ),
        'timeout' => 20,
    ) );

    if ( is_wp_error( $response ) ) {
        error_log( 'Brevo Report Download Error: ' . $response->get_error_message() );
    } else {
        error_log( 'Brevo Report Download Response: ' . wp_remote_retrieve_body( $response ) );
    }
}

/**
 * Send CF7 form (ID 4345) "Get Free Content Strategy Report" data to Brevo
 */
add_action( 'wpcf7_mail_sent', 'tm_send_content_strategy_to_brevo' );

function tm_send_content_strategy_to_brevo( $contact_form ) {
    if ( $contact_form->id() != 4345 ) {
        return;
    }

    $submission = WPCF7_Submission::get_instance();
    if ( ! $submission ) {
        return;
    }

    $data = $submission->get_posted_data();

    $email = sanitize_email( $data['your-email'] ?? '' );
    $url   = esc_url_raw( $data['your-url'] ?? '' );

    if ( empty( $email ) ) {
        return;
    }

    $api_key = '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';

    $payload = array(
        'email'      => $email,
        'attributes' => array(
            'URL' => $url,
        ),
        'listIds'       => array( 16 ),
        'updateEnabled' => true,
    );

    $response = wp_remote_post( 'https://api.brevo.com/v3/contacts', array(
        'headers' => array(
            'api-key'      => $api_key,
            'Content-Type' => 'application/json',
        ),
        'body'    => wp_json_encode( $payload ),
        'timeout' => 20,
    ) );

    if ( is_wp_error( $response ) ) {
        error_log( 'Brevo Content Strategy Error: ' . $response->get_error_message() );
    } else {
        error_log( 'Brevo Content Strategy Response: ' . wp_remote_retrieve_body( $response ) );
    }
}

/**
 * Send CF7 form 4583 data to Brevo (List 24)
 * Fields: your-email → EMAIL, your-url → URL
 */
add_action( 'wpcf7_mail_sent', 'tm_send_cf7_form_4583_to_brevo' );

function tm_send_cf7_form_4583_to_brevo( $contact_form ) {
    if ( $contact_form->id() != 4583 ) {
        return;
    }

    $submission = WPCF7_Submission::get_instance();
    if ( ! $submission ) {
        return;
    }

    $data = $submission->get_posted_data();

    $email = sanitize_email( $data['your-email'] ?? '' );
    $url   = esc_url_raw( $data['your-url'] ?? '' );

    if ( empty( $email ) ) {
        return;
    }

    $api_key = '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';

    $payload = array(
        'email'      => $email,
        'attributes' => array(
            'URL' => $url,
        ),
        'listIds'       => array( 24 ),
        'updateEnabled' => true,
    );

    $response = wp_remote_post( 'https://api.brevo.com/v3/contacts', array(
        'headers' => array(
            'api-key'      => $api_key,
            'Content-Type' => 'application/json',
        ),
        'body'    => wp_json_encode( $payload ),
        'timeout' => 20,
    ) );

    if ( is_wp_error( $response ) ) {
        error_log( 'Brevo Form 4583 Error: ' . $response->get_error_message() );
    } else {
        error_log( 'Brevo Form 4583 Response: ' . wp_remote_retrieve_body( $response ) );
    }
}

/**
 * Render the modal + CF7 form + JS + CSS on the target page
 */
add_action( 'wp_footer', 'tm_render_report_download_modal' );

function tm_render_report_download_modal() {
    if ( ! is_page( 'foreign-university-marketing-research' ) ) {
        return;
    }
    ?>

    <!-- Report Download Modal -->
    <div id="report-download-modal" class="rdm-hidden" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="rdm-title">
      <div class="rdm-overlay" data-rdm-close></div>
      <div class="rdm-card" role="document">
        <button type="button" class="rdm-close" aria-label="Close" data-rdm-close>&times;</button>
        <p class="rdm-eyebrow">Deep Dive Report</p>
        <h3 id="rdm-title" class="rdm-title">Get instant access</h3>
        <p class="rdm-desc rdm-report-name"></p>
        <p class="rdm-helper">Share a few details and your PDF will open in a new tab.</p>
        <div class="rdm-form-wrap">
          <?php echo do_shortcode( '[contact-form-7 id="a88dcbd" title="Inside the Digital Presence of Foreign Universities in India"]' ); ?>
        </div>
      </div>
    </div>
<script>
(function () {
  document.addEventListener("DOMContentLoaded", function () {
    var modal = document.getElementById("report-download-modal");
    if (!modal) return;

    var SESSION_KEY = "tm_report_gate_unlocked";

    // All report PDF anchors: Deep Dive Reports tiles + "The Five Research Areas" CTAs.
    var reportLinks = document.querySelectorAll('#deep-dives .tm-report-tile a[href$=".pdf"], .tm-research-area-cta a[href$=".pdf"]');
    if (!reportLinks.length) return;

    var pendingHref  = null;
    var pendingTitle = "";
    var form         = modal.querySelector("form.wpcf7-form");
    var hiddenField  = modal.querySelector('input[name="report_title"]');
    var nameEl       = modal.querySelector(".rdm-report-name");
    var lastFocus    = null;

    function isUnlocked() {
      try { return window.sessionStorage.getItem(SESSION_KEY) === "1"; }
      catch (e) { return false; }
    }
    function markUnlocked() {
      try { window.sessionStorage.setItem(SESSION_KEY, "1"); } catch (e) {}
    }

    function openPdf(href) {
      if (!href) return;
      var win = window.open(href, "_blank", "noopener");
      if (win) win.opener = null;
    }

    function showModal() {
      lastFocus = document.activeElement;
      modal.classList.remove("rdm-hidden");
      modal.classList.add("rdm-open");
      modal.setAttribute("aria-hidden", "false");
      document.body.classList.add("rdm-lock");
      var firstInput = modal.querySelector('input:not([type="hidden"]), select, textarea, button');
      if (firstInput) setTimeout(function(){ firstInput.focus(); }, 50);
    }

    function hideModal() {
      modal.classList.remove("rdm-open");
      modal.classList.add("rdm-hidden");
      modal.setAttribute("aria-hidden", "true");
      document.body.classList.remove("rdm-lock");
      pendingHref  = null;
      pendingTitle = "";
      if (lastFocus && typeof lastFocus.focus === "function") lastFocus.focus();
    }

    function resetForm() {
      if (!form) return;
      form.reset();
      form.classList.remove("invalid", "sent", "failed");
      var ro = form.querySelector(".wpcf7-response-output");
      if (ro) { ro.textContent = ""; ro.removeAttribute("style"); }
      form.querySelectorAll(".wpcf7-not-valid-tip").forEach(function (t) { t.remove(); });
      form.querySelectorAll(".wpcf7-not-valid").forEach(function (f) { f.classList.remove("wpcf7-not-valid"); });
    }

    reportLinks.forEach(function (link) {
      link.addEventListener("click", function (e) {
        // If already gated through in this session, allow the native click.
        if (isUnlocked()) return;

        e.preventDefault();
        e.stopPropagation();

        pendingHref = link.getAttribute("href");

        var tile  = link.closest(".tm-report-tile, .tm-research-area");
        var title = tile ? tile.querySelector(".tm-report-tile-title, h3") : null;
        pendingTitle = title ? title.innerText.trim() : link.innerText.trim();

        if (hiddenField) hiddenField.value = pendingTitle;
        if (nameEl)      nameEl.textContent = pendingTitle;

        resetForm();
        showModal();
      });
    });

    // Close handlers (overlay, X button, Escape)
    modal.querySelectorAll("[data-rdm-close]").forEach(function (el) {
      el.addEventListener("click", hideModal);
    });
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && modal.classList.contains("rdm-open")) hideModal();
    });

    // On successful CF7 submission for our form: unlock the session and open the PDF.
    document.addEventListener("wpcf7mailsent", function (event) {
      if (!event || !event.detail) return;
      if (event.detail.contactFormId != 4105) return;
      if (form && event.target !== form) return; // ignore other instances

      markUnlocked();
      var href = pendingHref;
      setTimeout(function () {
        openPdf(href);
        hideModal();
      }, 900);
    });
  });
})();
</script>

    <?php
}

/**
 * Add noindex meta tag for SEO Payment and SEO Intake pages.
 * These are transactional pages that should not be indexed by search engines.
 */
function tm_noindex_seo_transactional_pages() {
    if ( is_page_template( "page-seo-payment.php" ) || is_page_template( "page-seo-intake.php" ) ) {
        echo "<meta name=\"robots\" content=\"noindex, nofollow\" />\n";
    }
}
add_action( "wp_head", "tm_noindex_seo_transactional_pages", 1 );


/**
 * Add security headers for SEO transactional pages.
 * Prevents clickjacking, MIME-sniffing, and limits referrer leakage.
 */
function tm_seo_security_headers() {
    if ( is_page_template( "page-seo-payment.php" ) || is_page_template( "page-seo-intake.php" ) ) {
        header( "X-Content-Type-Options: nosniff" );
        header( "X-Frame-Options: DENY" );
        header( "Referrer-Policy: strict-origin-when-cross-origin" );
    }
}
add_action( "send_headers", "tm_seo_security_headers" );

/**
 * Rate-limit SEO payment/intake AJAX requests.
 * Uses WordPress transients to track request counts per IP per action.
 *
 * @param string $action       Identifier for the rate-limited action.
 * @param int    $max_requests Maximum requests allowed within the window.
 * @param int    $window       Time window in seconds.
 * @return bool True if within limit, false if rate-limited.
 */
function tm_check_rate_limit( $action, $max_requests = 5, $window = 60 ) {
    $ip  = sanitize_text_field( $_SERVER["REMOTE_ADDR"] ?? "unknown" );
    $key = "tm_rate_" . md5( $action . $ip );

    $count = (int) get_transient( $key );
    if ( $count >= $max_requests ) {
        return false;
    }

    set_transient( $key, $count + 1, $window );
    return true;
}
// Enqueue blog archive page styles
function tm_blog_archive_styles() {
    // Load on blog page, category archives, and tag archives
    if (is_page_template('page-blog.php') || is_category() || is_tag()) {
        wp_enqueue_style('tm-blog-archive', get_stylesheet_directory_uri() . '/assets/css/blog-archive.css', array(), '1.6');
    }
}
add_action('wp_enqueue_scripts', 'tm_blog_archive_styles');


// Force custom template for blog page, category archives, and tag archives, bypassing Divi Theme Builder
function tm_force_blog_template($template) {
    // Tag archive: use custom tag.php
    if (is_tag()) {
        $tag_tpl = get_stylesheet_directory() . '/tag.php';
        if (file_exists($tag_tpl)) {
            remove_filter('the_content', 'et_builder_render_layout');
            return $tag_tpl;
        }
    }
    // Category archive: use custom category.php
    if (is_category()) {
        $cat_tpl = get_stylesheet_directory() . '/category.php';
        if (file_exists($cat_tpl)) {
            remove_filter('the_content', 'et_builder_render_layout');
            return $cat_tpl;
        }
    }
    // Blog page: use custom page-blog.php
    if (is_page('blog') || (is_page() && get_page_template_slug() === 'page-blog.php')) {
        $custom = get_stylesheet_directory() . '/page-blog.php';
        if (file_exists($custom)) {
            remove_filter('the_content', 'et_builder_render_layout');
            return $custom;
        }
    }
    return $template;
}
add_filter('template_include', 'tm_force_blog_template', 99999);

// Disable Divi Theme Builder for blog page, category archives, and tag archives
function tm_disable_divi_tb_blog($enabled) {
    if (is_page('blog') || (is_page() && get_page_template_slug() === 'page-blog.php') || is_category() || is_tag()) {
        return false;
    }
    return $enabled;
}
add_filter('et_theme_builder_is_layout_post_type', 'tm_disable_divi_tb_blog');

// Remove TB layouts for blog page, category archives, and tag archives
function tm_remove_tb_blog($layouts) {
    if (is_page('blog') || (is_page() && get_page_template_slug() === 'page-blog.php') || is_category() || is_tag()) {
        return array();
    }
    return $layouts;
}
add_filter('et_theme_builder_template_layouts', 'tm_remove_tb_blog', 99999);

// Helper: get read time (strips Divi/shortcode markup before counting)
if (!function_exists('tm_get_read_time')) {
    function tm_get_read_time($post_id) {
        $post = get_post($post_id);
        if (!$post) return 1;
        $content = $post->post_content;
        $content = preg_replace('/\[et_pb_[^\]]*\]/', '', $content);
        $content = preg_replace('/\[\/et_pb_[^\]]*\]/', '', $content);
        $content = preg_replace('/\[[^\]]*\]/', '', $content);
        $content = wp_strip_all_tags($content);
        $content = preg_replace('/\{[^}]*\}/', '', $content);
        $content = preg_replace('/\s+/', ' ', trim($content));
        $word_count = str_word_count($content);
        return max(1, ceil($word_count / 250));
    }
}

// Helper: get post image (featured or first content image fallback)
if (!function_exists('tm_get_post_image')) {
    function tm_get_post_image($post_id, $size = 'medium_large') {
        // Hidden-featured-image posts show no image on archive/listing cards (gradient placeholder instead).
        // Use queried-object comparison, NOT is_singular(): the /blog/ listing is itself a Page
        // (is_singular()===true) rendering OTHER posts' cards. Hide whenever this post is not the
        // page/term currently being viewed. OG is unaffected (Yoast/single use the thumbnail directly).
        // if ( get_post_meta( $post_id, '_tm_hide_featured_image', true ) && (int) $post_id !== (int) get_queried_object_id() ) {
        //     return '';
        // }
        $thumb = get_the_post_thumbnail_url($post_id, $size);
        if ($thumb) return $thumb;
        $yoast_og = get_post_meta($post_id, '_yoast_wpseo_opengraph-image', true);
        if ($yoast_og) return $yoast_og;
        $post = get_post($post_id);
        if ($post) {
            if (preg_match('/<img[^>]+src=["\']([^"\']+)["\']/', $post->post_content, $matches)) {
                return $matches[1];
            }
        }
        return '';
    }
}

// Helper: responsive listing-card image markup (featured → OG → first content image).
// Unlike tm_get_post_image(), this ALWAYS renders an image on listing cards even when
// _tm_hide_featured_image is set — that flag only suppresses the large hero on single posts.
// Prefers an attachment ID (featured, then Yoast OG image) so wp_get_attachment_image()
// can emit srcset/sizes + native lazy loading; falls back to a plain <img> for URL-only
// OG values. Returns full <img> markup, or '' when no image exists (caller shows placeholder).
if (!function_exists('tm_get_card_image_html')) {
    function tm_get_card_image_html($post_id, $size = 'medium_large') {
        $alt = get_the_title($post_id);

        // 1. Featured image, else 2. Yoast OG image — responsive via wp_get_attachment_image().
        $att_id = (int) get_post_thumbnail_id($post_id);
        if (!$att_id) {
            $att_id = (int) get_post_meta($post_id, '_yoast_wpseo_opengraph-image-id', true);
        }
        if ($att_id) {
            return wp_get_attachment_image($att_id, $size, false, array(
                'alt'      => $alt,
                'loading'  => 'lazy',
                'decoding' => 'async',
                // Card grid: 3-up >1024px, 2-up 641-1024px, 1-up ≤640px.
                'sizes'    => '(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 33vw',
            ));
        }

        // 3. OG image URL with no attachment, else 4. first inline content image.
        $url = get_post_meta($post_id, '_yoast_wpseo_opengraph-image', true);
        if (!$url) {
            $post = get_post($post_id);
            if ($post && preg_match('/<img[^>]+src=["\']([^"\']+)["\']/', $post->post_content, $m)) {
                $url = $m[1];
            }
        }
        if ($url) {
            return '<img src="' . esc_url($url) . '" alt="' . esc_attr($alt) . '" loading="lazy" decoding="async" />';
        }

        return '';
    }
}

// AJAX handler for Load More on blog archive
function tm_load_more_posts() {
    check_ajax_referer('tm_load_more', 'nonce');

    $page = intval($_POST['page']);
    $hero_id = intval($_POST['hero_id']);
    $excluded_cats = json_decode(stripslashes($_POST['excluded_cats']), true);
    if (!is_array($excluded_cats)) $excluded_cats = array();

    $tax_query_exclude = array(
        array(
            'taxonomy' => 'category',
            'field'    => 'term_id',
            'terms'    => $excluded_cats,
            'operator' => 'NOT IN',
        ),
    );

    $query = new WP_Query(array(
        'post_type'      => 'post',
        'post_status'    => 'publish',
        'posts_per_page' => 6,
        'paged'          => $page,
        'post__not_in'   => array($hero_id),
        'tax_query'      => $tax_query_exclude,
    ));

    $html = '';
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $cats = get_the_category();
            $cat = null;
            if (!empty($cats)) {
                foreach ($cats as $c) {
                    if (!in_array($c->term_id, $excluded_cats)) {
                        $cat = $c;
                        break;
                    }
                }
            }
            $cat_name = $cat ? $cat->name : '';
            $cat_slug = $cat ? $cat->slug : '';
            $thumb = tm_get_post_image(get_the_ID(), 'medium_large');
            $rt = tm_get_read_time(get_the_ID());
            $title = get_the_title();
            if (mb_strlen($title) > 70) {
                $title = mb_substr($title, 0, 67) . '...';
            }
            $exc = wp_trim_words(get_the_excerpt(), 25, '...');
            if (strlen($exc) > 150) {
                $exc = mb_substr($exc, 0, 147) . '...';
            }

            $img_html = '';
            $card_img = tm_get_card_image_html(get_the_ID(), 'medium_large');
            if ($card_img) {
                $img_html = $card_img;
            } else {
                $img_html = '<div class="tm-card-image__placeholder tm-gradient--' . esc_attr($cat_slug) . '"><svg viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.4)" stroke-width="1.7"><path d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25"/></svg></div>';
            }

            $badge_html = '';
            if ($cat) {
                $badge_html = '<span class="tm-card-badge tm-badge--' . esc_attr($cat_slug) . '">' . esc_html($cat_name) . '</span>';
            }

            $html .= '<a class="tm-blog-card" href="' . get_the_permalink() . '">';
            $html .= '<div class="tm-card-image">' . $img_html . $badge_html . '</div>';
            $html .= '<div class="tm-card-body">';
            $html .= '<h2 class="tm-card-title">' . esc_html($title) . '</h2>';
            $html .= '<p class="tm-card-excerpt">' . esc_html($exc) . '</p>';
            $html .= '</div>';
            $html .= '<div class="tm-card-footer">';
            $html .= '<span>' . get_the_date('M j, Y') . '</span>';
            $html .= '<span class="tm-dot"></span>';
            $html .= '<span>' . $rt . ' min read</span>';
            $html .= '</div></a>';
        }
        wp_reset_postdata();
    }

    wp_send_json_success(array('html' => $html));
}
add_action('wp_ajax_tm_load_more_posts', 'tm_load_more_posts');
add_action('wp_ajax_nopriv_tm_load_more_posts', 'tm_load_more_posts');

// Enqueue single post styles
function tm_single_post_styles() {
    if (is_singular("post")) {
        wp_enqueue_style("tm-single-post", get_stylesheet_directory_uri() . "/assets/css/single-post.css", array(), "1.0");
    }
}
add_action("wp_enqueue_scripts", "tm_single_post_styles");

/**
 * Send CF7 Tool Download Form (ID: 4469) data to Brevo List (ID: 23)
 */
add_action( 'wpcf7_submit', 'tm_send_cf7_tool_to_brevo', 10, 2 );

function tm_send_cf7_tool_to_brevo( $contact_form ) {

    if ( $contact_form->id() != 4469 ) {
        return;
    }

    $submission = WPCF7_Submission::get_instance();
    if ( ! $submission ) {
        return;
    }

    $data = $submission->get_posted_data();

    $email     = isset( $data['your-email'] ) ? sanitize_email( $data['your-email'] ) : '';
    $tool_name = isset( $data['tool_name'] ) ? sanitize_text_field( $data['tool_name'] ) : '';

    if ( empty( $email ) ) {
        return;
    }

    $api_key = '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';

    $payload = array(
        'email'      => $email,
        'attributes' => array(
            'TOOL' => $tool_name,
        ),
        'listIds'      => array( 23 ),
        'updateEnabled' => true,
    );

    $response = wp_remote_post( 'https://api.brevo.com/v3/contacts', array(
        'headers' => array(
            'api-key'      => $api_key,
            'Content-Type' => 'application/json',
        ),
        'body'    => wp_json_encode( $payload ),
        'timeout' => 15,
    ) );

    if ( is_wp_error( $response ) ) {
        error_log( 'Brevo API Error (Form 4469): ' . $response->get_error_message() );
    } else {
        error_log( 'Brevo API Response (Form 4469): ' . wp_remote_retrieve_body( $response ) );
    }
}


/**
 * Remove featured image from single pages only.
 * Does NOT affect blog posts or other post types.
 */
add_action( 'wp', function() {
    if ( is_page() ) {
        remove_action( 'generate_after_header', 'generate_featured_page_header', 10 );
    }
} );

/**
 * Enqueue styles and scripts for the tm tagger landing page.
 * Loads Google Fonts, landing page CSS, and scroll behavior JS
 * only on the page with slug "tm-tagger".
 */
function tm_landing_page_assets() {
    if ( ! is_page( "tm-tagger" ) ) {
        return;
    }

    wp_enqueue_style(
        "tm-tagger-landing",
        get_stylesheet_directory_uri() . "/assets/css/tm-tagger-landing.css",
        array( "tm-blocks-fonts" ),
        "1.7"
    );

    wp_enqueue_script(
        "tm-tagger-landing-js",
        get_stylesheet_directory_uri() . "/assets/js/tm-tagger-landing.js",
        array(),
        "1.0",
        true
    );
}
add_action( "wp_enqueue_scripts", "tm_landing_page_assets" );

/**
 * Hide GeneratePress header, footer, and sidebar on the tm-tagger landing page
 * so the Custom HTML blocks provide their own nav and footer.
 */
function tm_landing_page_hide_gp_elements() {
    if ( ! is_page( "tm-tagger" ) ) {
        return;
    }

    wp_add_inline_style( "tm-tagger-landing", "
        /* Hide GP header, sidebar on the tm-tagger landing page */
        .tm-tagger-landing .site-header,
        .tm-tagger-landing .site-footer,
        .tm-tagger-landing #right-sidebar,
        .tm-tagger-landing #left-sidebar,
        .tm-tagger-landing .entry-header,
        .tm-tagger-landing .site-content .content-area { padding: 0 !important; margin: 0 !important; max-width: 100% !important; width: 100% !important; }
        body.tm-tagger-landing div#primary { padding: 0 !important; max-width: 100% !important; }
        .tm-tagger-landing .site-content .inside-article { padding: 0; margin: 0; }
        .tm-tagger-landing .site-main .entry-content { margin: 0; padding: 0; max-width: 100%; }
        .tm-tagger-landing .inside-page-header { display: none; }

        /* Neutralise global heading SPACING overrides from style.css on this page.
           font-size / weight / color / line-height are handled by the
           class-based selectors (.tm-hero-title, .tm-section-title, etc.)
           which already beat GP bare element selectors on specificity. */
        .tm-tagger-landing main h1,
        .tm-tagger-landing main h2,
        .tm-tagger-landing main h3,
        .tm-tagger-landing main h4,
        .tm-tagger-landing main h5,
        .tm-tagger-landing main h6 {
            margin-top: 0 !important;
            margin-bottom: 0 !important;
            padding-bottom: 0 !important;
        }

        /* Override GP accent color (blue) with olive on this page */
        .tm-tagger-landing a { color: var(--olive, #808000); }
    " );
}
add_action( "wp_enqueue_scripts", "tm_landing_page_hide_gp_elements" );

/**
 * Add custom body class for the tm-tagger landing page.
 */
function tm_landing_page_body_class( $classes ) {
    if ( is_page( "tm-tagger" ) ) {
        $classes[] = "tm-landing-page";
        $classes[] = "tm-tagger-landing";
    }
    return $classes;
}
add_filter( "body_class", "tm_landing_page_body_class" );

/**
 * Force Gutenberg block editor on the tm-tagger landing page,
 * even when Divi Builder or Classic Editor is active.
 */
function tm_force_gutenberg_for_landing( $use_block_editor, $post ) {
    if ( $post->post_name === "tm-tagger" || $post->ID === 4541 ) {
        return true;
    }
    return $use_block_editor;
}
add_filter( "use_block_editor_for_post", "tm_force_gutenberg_for_landing", 999, 2 );

/* ──────────────────────────────────────────────
   CASE STUDY — Custom Post Type
   Single posts: /case-studies/{slug}/
   Archive: disabled — existing /case-studies/ Divi page (ID 4628) serves as index.
   (Singles at /case-studies/{slug}/ coexist with the /case-studies/ index page.)
   Gutenberg is forced for all case_study posts via tm-blocks plugin.
   ────────────────────────────────────────────── */
function tm_register_case_study_cpt() {
	$labels = array(
		'name'               => 'Case Studies',
		'singular_name'      => 'Case Study',
		'add_new'            => 'Add New',
		'add_new_item'       => 'Add New Case Study',
		'edit_item'          => 'Edit Case Study',
		'new_item'           => 'New Case Study',
		'view_item'          => 'View Case Study',
		'search_items'       => 'Search Case Studies',
		'not_found'          => 'No case studies found',
		'not_found_in_trash' => 'No case studies in trash',
		'menu_name'          => 'Case Studies',
		'all_items'          => 'All Case Studies',
	);

	register_post_type( 'case_study', array(
		'labels'             => $labels,
		'public'             => true,
		'publicly_queryable' => true,
		'show_ui'            => true,
		'show_in_menu'       => true,
		'menu_icon'          => 'dashicons-portfolio',
		'menu_position'      => 5,
		'query_var'          => true,
		'rewrite'            => array( 'slug' => 'case-studies', 'with_front' => false ),
		'has_archive'        => false,
		'hierarchical'       => false,
		'supports'           => array( 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields' ),
		'show_in_rest'       => true,
	) );
}
add_action( 'init', 'tm_register_case_study_cpt', 5 );

/* ──────────────────────────────────────────────
   CASE STUDY — "Explore More" related cards (dynamic)
   [tm_related_case_studies] renders the Explore More section listing the OTHER
   published case studies (excludes the current post), max 3, newest first.
   The card markup is built as native block markup and passed through do_blocks()
   so the existing tm-blocks.css design (spacing, typography, hover, responsive)
   applies unchanged — zero new CSS. Placed in each case_study post where the old
   hardcoded Explore More section used to live, so future case studies appear
   automatically with no manual edits.
   ────────────────────────────────────────────── */
function tm_related_case_studies_shortcode() {
	$current_id = get_the_ID();

	$q = new WP_Query( array(
		'post_type'           => 'case_study',
		'post_status'         => 'publish',
		'post__not_in'        => array( (int) $current_id ),
		'posts_per_page'      => 3,
		'orderby'             => 'date',
		'order'               => 'DESC',
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	) );

	if ( empty( $q->posts ) ) {
		wp_reset_postdata();
		return '';
	}

	$cards = '';
	foreach ( $q->posts as $cs ) {
		$title = get_the_title( $cs );                       // entity-encoded, safe to echo
		$href  = esc_url( wp_make_link_relative( get_permalink( $cs ) ) );
		$cards .=
			'<!-- wp:column {"className":"tm-related-card"} -->' . "\n" .
			'<div class="wp-block-column tm-related-card"><!-- wp:paragraph {"className":"tm-related-card-tag"} -->' . "\n" .
			'<p class="tm-related-card-tag">Case Study</p>' . "\n" .
			'<!-- /wp:paragraph -->' . "\n\n" .
			'<!-- wp:heading {"level":3,"className":"tm-related-card-title"} -->' . "\n" .
			'<h3 class="wp-block-heading tm-related-card-title"><a href="' . $href . '">' . $title . '</a></h3>' . "\n" .
			'<!-- /wp:heading -->' . "\n\n" .
			'<!-- wp:paragraph {"className":"tm-related-card-meta"} -->' . "\n" .
			'<p class="tm-related-card-meta"><a href="' . $href . '">Read the case study &#8594;</a></p>' . "\n" .
			'<!-- /wp:paragraph --></div>' . "\n" .
			'<!-- /wp:column -->' . "\n\n";
	}
	wp_reset_postdata();

	$blocks =
		'<!-- wp:group {"className":"tm-section tm-bg-cream-dark"} -->' . "\n" .
		'<div class="wp-block-group tm-section tm-bg-cream-dark"><!-- wp:columns {"className":"tm-container"} -->' . "\n" .
		'<div class="wp-block-columns tm-container"><!-- wp:column -->' . "\n" .
		'<div class="wp-block-column"><!-- wp:paragraph {"align":"center","className":"tm-section-label"} -->' . "\n" .
		'<p class="has-text-align-center tm-section-label">Explore More</p>' . "\n" .
		'<!-- /wp:paragraph -->' . "\n\n" .
		'<!-- wp:columns {"className":"tm-features-grid"} -->' . "\n" .
		'<div class="wp-block-columns tm-features-grid">' . $cards . '</div>' . "\n" .
		'<!-- /wp:columns --></div>' . "\n" .
		'<!-- /wp:column --></div>' . "\n" .
		'<!-- /wp:columns --></div>' . "\n" .
		'<!-- /wp:group -->';

	return do_blocks( $blocks );
}
add_shortcode( 'tm_related_case_studies', 'tm_related_case_studies_shortcode' );

/* ──────────────────────────────────────────────
   CASE STUDIES GRID — reusable shortcode for any page/post
   [tm_case_studies_grid] renders ALL published case_study posts as a 2-column
   card grid that mirrors the /case-studies/ archive "standard" card design
   (tm-cs-archive-card--standard): banner image + title + hero-intro excerpt +
   "Read the full case study →" link. Per spec it OMITS the archive card's
   category tags and stat-pill chips.

   The archive's card CSS lives in tm-blocks.css but is scoped under the
   .tm-blocks-page body class — a class that ALSO hides the site header/footer
   and restyles every link/font (the tm-blocks landing-page reset). Adding it to
   an ordinary host page would be destructive, so this shortcode ships its own
   self-contained styles (literal copies of the archive's design tokens) scoped
   under .tm-cs-grid. That keeps the host page's chrome intact and leaves the
   existing /case-studies/ archive page completely untouched.

   Data per card: title  = get_the_title(); image = featured image, else Yoast
   OG image (via the existing tm_get_card_image_html() helper, responsive
   srcset); excerpt = the hero intro paragraph (.tm-hero-sub) pulled from the
   case study content, with manual-excerpt / Yoast meta-description fallbacks.

   Atts: limit (default -1 = all), orderby (default date), order (default DESC).
   ────────────────────────────────────────────── */

/* Hero-intro extractor: first non-empty .tm-hero-sub paragraph, decoded to
   clean UTF-8; falls back to the manual excerpt, then the Yoast meta desc. */
function tm_case_studies_grid_intro( $post ) {
	if ( preg_match_all( '/<p[^>]*\btm-hero-sub\b[^>]*>(.*?)<\/p>/is', $post->post_content, $m ) ) {
		foreach ( $m[1] as $frag ) {
			$txt = trim( html_entity_decode( wp_strip_all_tags( $frag ), ENT_QUOTES, 'UTF-8' ) );
			if ( '' !== $txt ) {
				return $txt;
			}
		}
	}
	if ( has_excerpt( $post ) ) {
		return trim( html_entity_decode( wp_strip_all_tags( $post->post_excerpt ), ENT_QUOTES, 'UTF-8' ) );
	}
	$meta = get_post_meta( $post->ID, '_yoast_wpseo_metadesc', true );
	if ( $meta ) {
		return trim( $meta );
	}
	return '';
}

/* Self-contained fonts + styles, emitted once per request (handles the
   shortcode-inside-a-reusable-block case where a has_shortcode() enqueue would
   miss it). All design tokens are byte-exact copies of tm-blocks.css lines
   8-43 so the card matches the archive without needing .tm-blocks-page. */
function tm_case_studies_grid_assets() {
	static $printed = false;
	if ( $printed ) {
		return '';
	}
	$printed = true;

	$css = <<<CSS
.tm-cs-grid{--tmg-olive:#808000;--tmg-olive-hover:#6d6d00;--tmg-charcoal:#1c2529;--tmg-cream-dark:#f0ede6;--tmg-white:#ffffff;--tmg-text-secondary:#777777;--tmg-shadow-sm:0 1px 3px rgba(0,0,0,0.04),0 1px 2px rgba(0,0,0,0.03);--tmg-shadow-hover:0 16px 48px rgba(0,0,0,0.12),0 4px 12px rgba(0,0,0,0.06);--tmg-radius-lg:12px;--tmg-font-display:'Oswald',system-ui,sans-serif;--tmg-font-body:'Lato',system-ui,-apple-system,sans-serif;max-width:1200px;margin:0 auto !important;padding:20px clamp(1.5rem,4vw,3rem) 40px;box-sizing:border-box;font-family:var(--tmg-font-body);}
.tm-cs-grid *,.tm-cs-grid *::before,.tm-cs-grid *::after{box-sizing:border-box;}
.tm-cs-grid-inner{display:grid;grid-template-columns:1fr 1fr;gap:28px;}
.tm-cs-grid .tm-cs-archive-card{background:var(--tmg-white);border-radius:var(--tmg-radius-lg);overflow:hidden;color:inherit;display:block;position:relative;box-shadow:var(--tmg-shadow-sm);transition:box-shadow .3s,transform .3s;}
.tm-cs-grid .tm-cs-archive-card:hover{box-shadow:var(--tmg-shadow-hover);transform:translateY(-3px);}
.tm-cs-grid .tm-cs-archive-card-image{height:220px;overflow:hidden;background:var(--tmg-cream-dark);position:relative;display:block;}
.tm-cs-grid .tm-cs-archive-card-image img{position:absolute !important;inset:0 !important;width:100% !important;height:100% !important;max-width:none !important;object-fit:cover;display:block;margin:0 !important;padding:0 !important;border:0 !important;border-radius:0 !important;}
.tm-cs-grid .tm-cs-archive-card-body{padding:32px !important;}
.tm-cs-grid .tm-cs-archive-card-title{font-family:var(--tmg-font-display) !important;font-size:22px !important;font-weight:500 !important;letter-spacing:.3px !important;line-height:1.3 !important;margin:0 0 12px !important;padding:0 !important;}
.tm-cs-grid .tm-cs-archive-card-title a{color:var(--tmg-charcoal) !important;text-decoration:none !important;box-shadow:none !important;}
.tm-cs-grid .tm-cs-archive-card-title a:hover{color:var(--tmg-olive) !important;}
.tm-cs-grid .tm-cs-archive-card-desc{font-size:15px !important;line-height:1.7 !important;color:var(--tmg-text-secondary) !important;margin:0 0 24px !important;padding:0 !important;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;}
.tm-cs-grid .tm-cs-archive-card-link{margin:0 !important;padding:0 !important;}
.tm-cs-grid .tm-cs-archive-card-link a{display:inline-flex;align-items:center;gap:8px;font-size:14px !important;font-weight:700 !important;color:var(--tmg-olive) !important;text-decoration:none !important;box-shadow:none !important;transition:gap .2s;}
.tm-cs-grid .tm-cs-archive-card-link a:hover{gap:12px;}
@media (max-width:768px){.tm-cs-grid{padding-left:24px;padding-right:24px;}.tm-cs-grid-inner{grid-template-columns:1fr;}}
CSS;

	return
		'<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n" .
		'<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n" .
		'<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Oswald:wght@300;400;500;600;700&amp;family=Lato:wght@300;400;700&amp;display=swap">' . "\n" .
		'<style id="tm-cs-grid-css">' . $css . '</style>' . "\n";
}

function tm_case_studies_grid_shortcode( $atts ) {
	$atts = shortcode_atts( array(
		'limit'   => -1,
		'orderby' => 'date',
		'order'   => 'DESC',
	), $atts, 'tm_case_studies_grid' );

	$q = new WP_Query( array(
		'post_type'           => 'case_study',
		'post_status'         => 'publish',
		'posts_per_page'      => (int) $atts['limit'],
		'orderby'             => sanitize_key( $atts['orderby'] ),
		'order'               => ( strtoupper( $atts['order'] ) === 'ASC' ) ? 'ASC' : 'DESC',
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	) );

	if ( empty( $q->posts ) ) {
		wp_reset_postdata();
		return '';
	}

	ob_start();
	echo tm_case_studies_grid_assets();
	?>
<div class="tm-cs-grid">
	<div class="tm-cs-grid-inner">
		<?php foreach ( $q->posts as $cs ) :
			$href  = esc_url( get_permalink( $cs ) );
			$title = get_the_title( $cs );                 // entity-encoded by WP; echo raw
			$img   = tm_get_card_image_html( $cs->ID, 'large' );
			$intro = tm_case_studies_grid_intro( $cs );
		?>
		<article class="tm-cs-archive-card tm-cs-archive-card--standard">
			<div class="tm-cs-archive-card-image"><?php echo $img; // safe: wp_get_attachment_image() / escaped <img> ?></div>
			<div class="tm-cs-archive-card-body">
				<h3 class="tm-cs-archive-card-title"><a href="<?php echo $href; ?>"><?php echo $title; ?></a></h3>
				<?php if ( '' !== $intro ) : ?>
				<p class="tm-cs-archive-card-desc"><?php echo esc_html( $intro ); ?></p>
				<?php endif; ?>
				<p class="tm-cs-archive-card-link"><a href="<?php echo $href; ?>">Read the full case study &#8594;</a></p>
			</div>
		</article>
		<?php endforeach; ?>
	</div>
</div>
	<?php
	wp_reset_postdata();
	return ob_get_clean();
}
add_shortcode( 'tm_case_studies_grid', 'tm_case_studies_grid_shortcode' );

/**
 * Add custom SEO metadata for Indian Colleges Digital Readiness Report 2026 page.
 */
function thrivemattic_custom_nirf_seo_meta() {
    if ( is_page( 4653 ) ) {
        // Output additional Open Graph tags
        echo '<meta property="og:image:width" content="1200" />' . "\n";
        echo '<meta property="og:image:height" content="630" />' . "\n";
        echo '<meta property="og:image:alt" content="Thrivemattic Indian Colleges Digital Readiness Report 2026 – 124 institutions evaluated across 8 dimensions" />' . "\n";
        echo '<meta property="article:published_time" content="2026-04-27T08:36:54+00:00" />' . "\n";
    }
}
add_action( 'wp_head', 'thrivemattic_custom_nirf_seo_meta', 10 );

/*
 * NOTE: The former thrivemattic_redirect_legacy_case_study_pages() function was
 * removed on 2026-06-03 when the case_study CPT rewrite base was changed from
 * 'case-study' to 'case-studies'. The CPT singles now live natively at
 * /case-studies/{slug}/, so the old redirect (case-studies/explorers-lab -> 4859)
 * would have 301-looped Explorers Lab onto itself. Bare-slug redirects
 * (/ila-hsr/, /explorers-lab/) are handled by the Redirection plugin instead.
 */

