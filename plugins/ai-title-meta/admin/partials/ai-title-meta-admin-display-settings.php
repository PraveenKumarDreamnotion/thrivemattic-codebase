<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    <form action="options.php" method="post">
        <?php
        settings_fields($this->plugin_name . '-display');
        do_settings_sections($this->plugin_name . '-display');
        $display_settings = get_option('ai_title_meta_display_settings', array());
        $post_types = get_post_types(array('public' => true), 'objects');
        ?>
        <table class="form-table">
            <?php foreach ($post_types as $post_type): ?>
                <tr valign="top">
                    <th scope="row"><?php echo esc_html($post_type->label); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="ai_title_meta_display_settings[<?php echo esc_attr($post_type->name); ?>]" value="1" <?php checked(isset($display_settings[$post_type->name]) && $display_settings[$post_type->name]); ?> />
                            <?php _e('Show AI Title and Meta Description box', 'ai-title-meta'); ?>
                        </label>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
        <?php submit_button(); ?>
    </form>
</div>