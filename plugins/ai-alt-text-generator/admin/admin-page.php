<?php
/**
 * Admin page template
 *
 * @package AI_Alt_Text_Generator
 */

// Prevent direct access to this file
if (!defined('ABSPATH')) {
    exit;
}

?>

<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

    <form method="post" action="options.php">
        <?php
        settings_fields('aiatg_settings');
        do_settings_sections('aiatg_settings');
        ?>

        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="aiatg_openai_api_key">
                        <?php _e('OpenAI API Key', 'ai-alt-text-generator'); ?>
                    </label>
                </th>
                <td>
                    <input type="password"
                           id="aiatg_openai_api_key"
                           name="aiatg_openai_api_key"
                           value="<?php echo esc_attr($api_key); ?>"
                           class="regular-text"
                    />
                    <p class="description">
                        <?php _e('Enter your OpenAI API key. You can get one from the OpenAI dashboard.', 'ai-alt-text-generator'); ?>
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="aiatg_openai_model">
                        <?php _e('OpenAI Model', 'ai-alt-text-generator'); ?>
                    </label>
                </th>
                <td>
                    <select id="aiatg_openai_model" 
                            name="aiatg_openai_model" 
                            class="regular-text">
                        <option value="gpt-4o" <?php selected(get_option('aiatg_openai_model', 'gpt-4o'), 'gpt-4o'); ?>>
                            <?php _e('GPT-4 Omega (Latest)', 'ai-alt-text-generator'); ?>
                        </option>
                        <option value="gpt-4o-mini" <?php selected(get_option('aiatg_openai_model'), 'gpt-4o-mini'); ?>>
                            <?php _e('GPT-4 Omega Mini (Faster)', 'ai-alt-text-generator'); ?>
                        </option>
                    </select>
                    <p class="description">
                        <?php _e('Select the OpenAI model to use for generating alt text. GPT-4 Omega provides optimal results.', 'ai-alt-text-generator'); ?>
                    </p>
                </td>
            </tr>
        </table>

        <button type="button" id="validate-api-key" class="button button-secondary">
            <?php _e('Validate API Key', 'ai-alt-text-generator'); ?>
        </button>

        <?php submit_button(); ?>
    </form>

    <?php
    // Get current page number
    $current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
    $images_per_page = 10;
    
    // Get total number of images
    $args = array(
        'post_type' => 'attachment',
        'post_mime_type' => 'image',
        'posts_per_page' => -1,
        'post_status' => 'inherit'
    );
    $all_images = get_posts($args);
    $total_images = count($all_images);
    $total_pages = ceil($total_images / $images_per_page);

    // Get paginated images
    $args['posts_per_page'] = $images_per_page;
    $args['offset'] = ($current_page - 1) * $images_per_page;
    $images = get_posts($args);
    ?>

    <div class="images-table-container">
        <div class="table-header">
            <div class="header-checkbox"></div>
            <div class="header-image"><?php _e('Image', 'ai-alt-text-generator'); ?></div>
            <div class="header-title"><?php _e('Title', 'ai-alt-text-generator'); ?></div>
            <div class="header-alt"><?php _e('Alt Text', 'ai-alt-text-generator'); ?></div>
        </div>
        
        <div class="images-grid">
            <?php foreach ($images as $image): ?>
                <div class="image-item" data-image-id="<?php echo esc_attr($image->ID); ?>">
                    <!-- ... existing image item code ... -->
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($total_pages > 1): ?>
            <div class="tablenav">
                <div class="tablenav-pages">
                    <span class="displaying-num">
                        <?php printf(
                            _n('%s item', '%s items', $total_images, 'ai-alt-text-generator'),
                            number_format_i18n($total_images)
                        ); ?>
                    </span>
                    <?php
                    echo paginate_links(array(
                        'base' => add_query_arg('paged', '%#%'),
                        'format' => '',
                        'prev_text' => __('&laquo;'),
                        'next_text' => __('&raquo;'),
                        'total' => $total_pages,
                        'current' => $current_page
                    ));
                    ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
/* Add these styles to your existing CSS */
.tablenav {
    margin: 20px 0;
    padding: 10px;
    background: #fff;
    border-top: 1px solid #ddd;
}

.tablenav-pages {
    float: right;
    display: flex;
    align-items: center;
    gap: 10px;
}

.tablenav-pages .page-numbers {
    display: inline-block;
    min-width: 30px;
    height: 30px;
    margin: 0 2px;
    padding: 0 4px;
    border: 1px solid #ddd;
    border-radius: 3px;
    background: #f7f7f7;
    font-size: 13px;
    line-height: 28px;
    text-align: center;
    text-decoration: none;
    color: #555;
}

.tablenav-pages .page-numbers.current {
    border-color: #2271b1;
    background: #2271b1;
    color: #fff;
}

.tablenav-pages .page-numbers:hover {
    background: #e5e5e5;
    border-color: #999;
}

.tablenav-pages .page-numbers.current:hover {
    background: #2271b1;
    border-color: #2271b1;
}

.displaying-num {
    margin-right: 10px;
    color: #666;
}
</style>

<script type="text/javascript">
jQuery(document).ready(function($) {
    $('#validate-api-key').on('click', function(e) {
        e.preventDefault();
        const button = $(this);
        const apiKey = $('#aiatg_openai_api_key').val();
        
        if (!apiKey) {
            alert('<?php echo esc_js(__('Please enter an API key', 'ai-alt-text-generator')); ?>');
            return;
        }
        
        button.prop('disabled', true).text('<?php echo esc_js(__('Validating...', 'ai-alt-text-generator')); ?>');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'aiatg_validate_api_key',
                api_key: apiKey,
                nonce: '<?php echo wp_create_nonce('aiatg_nonce'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    alert(response.data);
                    // Add visual feedback
                    $('#aiatg_openai_api_key').css('border-color', '#46b450');
                } else {
                    alert(response.data);
                    // Add visual feedback
                    $('#aiatg_openai_api_key').css('border-color', '#dc3232');
                }
            },
            error: function() {
                alert('<?php echo esc_js(__('Failed to validate API key', 'ai-alt-text-generator')); ?>');
                $('#aiatg_openai_api_key').css('border-color', '#dc3232');
            },
            complete: function() {
                button.prop('disabled', false).text('<?php echo esc_js(__('Validate API Key', 'ai-alt-text-generator')); ?>');
            }
        });
    });

    // Add save feedback
    $('form').on('submit', function() {
        const button = $(this).find('input[type="submit"]');
        button.val('<?php echo esc_js(__('Saving...', 'ai-alt-text-generator')); ?>');
    });

    // Add AJAX pagination handling if needed
    $('.tablenav-pages a').on('click', function(e) {
        e.preventDefault();
        const page = $(this).attr('href').match(/paged=(\d+)/)[1];
        window.location.href = $(this).attr('href');
    });
});
</script> 