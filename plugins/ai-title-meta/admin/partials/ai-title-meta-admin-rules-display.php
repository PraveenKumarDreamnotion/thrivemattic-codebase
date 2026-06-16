<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    <form action="options.php" method="post">
        <?php
        settings_fields($this->plugin_name . '-rules');
        do_settings_sections($this->plugin_name . '-rules');
        ?>
        <table class="form-table">
            <tr valign="top">
                <th scope="row"><?php _e('Title Rules', 'ai-title-meta'); ?></th>
                <td>
                    <textarea name="ai_title_meta_title_rules" rows="5" cols="50"><?php echo esc_textarea(get_option('ai_title_meta_title_rules')); ?></textarea>
                    <p class="description"><?php _e('Enter rules for generating titles, one per line.', 'ai-title-meta'); ?></p>
                </td>
            </tr>
            <tr valign="top">
                <th scope="row"><?php _e('Description Rules', 'ai-title-meta'); ?></th>
                <td>
                    <textarea name="ai_title_meta_description_rules" rows="5" cols="50"><?php echo esc_textarea(get_option('ai_title_meta_description_rules')); ?></textarea>
                    <p class="description"><?php _e('Enter rules for generating descriptions, one per line.', 'ai-title-meta'); ?></p>
                </td>
            </tr>
            <tr valign="top">
                <th scope="row">
                    <label for="ai_title_meta_num_options">Number of AI-generated options</label>
                </th>
                <td>
                    <input type="number" name="ai_title_meta_num_options" id="ai_title_meta_num_options" 
                           value="<?php echo esc_attr(get_option('ai_title_meta_num_options', 3)); ?>" 
                           min="1" max="10" step="1" required>
                    <p class="description">Choose how many AI-generated options to display (1-10).</p>
                </td>
            </tr>
        </table>
        <?php submit_button(); ?>
    </form>
</div>