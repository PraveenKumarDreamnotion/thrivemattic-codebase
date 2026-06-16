<?php
/**
 * Images page template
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
    
    <div class="images-table-container">
        <div class="top-controls">
            <div class="select-all-wrapper">
                <label class="checkbox-container">
                    <input type="checkbox" id="select-all-images" />
                    <span class="checkmark"></span>
                    <?php _e('Select All', 'ai-alt-text-generator'); ?>
                </label>
                <button type="button" 
                        id="bulk-generate-alt-text" 
                        class="button button-primary" 
                        style="display: none;">
                    <?php _e('Generate Alt Text (0)', 'ai-alt-text-generator'); ?>
                </button>
                <button type="button" 
                        id="filter-no-alt-text" 
                        class="button">
                    <?php _e('Show Images Without Alt Text', 'ai-alt-text-generator'); ?>
                </button>
            </div>
            
            <?php if ($total_pages > 1): ?>
                <div class="pagination-info">
                    <?php printf(
                        __('Showing %1$s-%2$s of %3$s images', 'ai-alt-text-generator'),
                        (($current_page - 1) * $images_per_page + 1),
                        min($current_page * $images_per_page, $total_images),
                        $total_images
                    ); ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="table-header">
            <div class="header-checkbox"></div>
            <div class="header-image"><?php _e('Image', 'ai-alt-text-generator'); ?></div>
            <div class="header-title"><?php _e('Title', 'ai-alt-text-generator'); ?></div>
            <div class="header-alt"><?php _e('Alt Text', 'ai-alt-text-generator'); ?></div>
        </div>
        
        <div class="images-grid">
            <?php foreach ($images as $image): ?>
                <div class="image-item" data-image-id="<?php echo esc_attr($image->ID); ?>">
                    <label class="checkbox-container">
                        <input type="checkbox" class="image-checkbox" data-image-id="<?php echo esc_attr($image->ID); ?>" />
                        <span class="checkmark"></span>
                    </label>
                    
                    <div class="image-preview">
                        <?php echo wp_get_attachment_image($image->ID, 'thumbnail'); ?>
                    </div>
                    
                    <div class="title-container">
                        <textarea 
                            class="title-field" 
                            rows="3"
                            placeholder="<?php _e('Image title...', 'ai-alt-text-generator'); ?>"
                        ><?php echo esc_textarea(get_the_title($image->ID)); ?></textarea>
                        <button type="button" 
                                class="button aiatg-save-title" 
                                data-image-id="<?php echo esc_attr($image->ID); ?>">
                            <?php _e('Save Title', 'ai-alt-text-generator'); ?>
                        </button>
                        <span class="save-icon dashicons dashicons-yes" style="display: none;"></span>
                    </div>
                    
                    <div class="alt-text-container">
                        <textarea 
                            class="alt-text-field" 
                            rows="3"
                            placeholder="<?php _e('Alt text...', 'ai-alt-text-generator'); ?>"
                        ><?php echo esc_textarea(get_post_meta($image->ID, '_wp_attachment_image_alt', true)); ?></textarea>
                        <div class="button-container">
                            <button type="button" 
                                    class="button generate-alt-text" 
                                    data-image-id="<?php echo esc_attr($image->ID); ?>">
                                <?php _e('Generate Alt Text', 'ai-alt-text-generator'); ?>
                            </button>
                            <button type="button" 
                                    class="button save-alt-text" 
                                    data-image-id="<?php echo esc_attr($image->ID); ?>">
                                <?php _e('Save Alt Text', 'ai-alt-text-generator'); ?>
                            </button>
                        </div>
                        <span class="save-icon dashicons dashicons-yes" style="display: none;"></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($total_pages > 1): ?>
            <div class="tablenav bottom">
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
                        'current' => $current_page,
                        'mid_size' => 2,
                        'type' => 'list'
                    ));
                    ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
/* Add to your existing CSS */
.top-controls {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.pagination-info {
    color: #666;
    font-style: italic;
}

.tablenav.bottom {
    margin-top: 20px;
    display: flex;
    justify-content: center;
    padding: 15px;
    background: #fff;
    border-top: 1px solid #ddd;
}

.tablenav-pages {
    display: flex;
    align-items: center;
    gap: 15px;
}

.displaying-num {
    color: #666;
    margin-right: 15px;
    padding-right: 15px;
    border-right: 1px solid #ddd;
}

.tablenav-pages ul {
    display: flex;
    list-style: none;
    margin: 0;
    padding: 0;
    gap: 8px;
    align-items: center;
}

.tablenav-pages li {
    margin: 0;
}

.tablenav-pages .page-numbers {
    min-width: 30px;
    height: 30px;
    padding: 0 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
    text-decoration: none;
    background: #f7f7f7;
    color: #555;
    font-size: 13px;
    line-height: 28px;
    text-align: center;
    display: inline-block;
    transition: all 0.2s ease;
}

.tablenav-pages .page-numbers.current {
    background: #2271b1;
    border-color: #2271b1;
    color: #fff;
    font-weight: 500;
}

.tablenav-pages .page-numbers:hover:not(.current) {
    background: #e5e5e5;
    border-color: #999;
    color: #000;
}

.tablenav-pages .prev,
.tablenav-pages .next {
    padding: 0 8px;
}

/* Optional: Add a subtle box shadow on hover */
.tablenav-pages .page-numbers:hover {
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

#filter-no-alt-text {
    margin-left: 10px;
}

#filter-no-alt-text.active {
    background: #2271b1;
    color: #fff;
    border-color: #2271b1;
}

.image-item.hidden {
    display: none;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const filterButton = document.getElementById('filter-no-alt-text');
    const imageItems = document.querySelectorAll('.image-item');
    let filterActive = false;

    filterButton.addEventListener('click', function() {
        filterActive = !filterActive;
        filterButton.classList.toggle('active');
        filterButton.textContent = filterActive ? 
            '<?php _e('Show All Images', 'ai-alt-text-generator'); ?>' : 
            '<?php _e('Show Images Without Alt Text', 'ai-alt-text-generator'); ?>';

        imageItems.forEach(item => {
            const altTextArea = item.querySelector('.alt-text-field');
            const hasAltText = altTextArea.value.trim().length > 0;
            
            if (filterActive) {
                item.classList.toggle('hidden', hasAltText);
            } else {
                item.classList.remove('hidden');
            }
        });
    });
});
</script> 