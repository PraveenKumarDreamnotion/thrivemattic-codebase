<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    
    <form method="post" action="options.php">
        <?php
        settings_fields('ai_title_meta_structure');
        do_settings_sections('ai_title_meta_structure');
        ?>

        <h2><?php _e('Title Structure', 'ai-title-meta'); ?></h2>
        <div class="title-structure-section">
            <div class="structure-builder">
                <select class="title-structure-element">
                    <option value=""><?php _e('Select Element', 'ai-title-meta'); ?></option>
                    <option value="%site_name%"><?php _e('Site Name', 'ai-title-meta'); ?></option>
                    <option value="%page_name%"><?php _e('Page Name', 'ai-title-meta'); ?></option>
                    <option value="%category%"><?php _e('Category', 'ai-title-meta'); ?></option>
                    <option value="%ai_generated%"><?php _e('AI Generated', 'ai-title-meta'); ?></option>
                    <option value="|"><?php _e('Separator (|)', 'ai-title-meta'); ?></option>
                    <option value="-"><?php _e('Separator (-)', 'ai-title-meta'); ?></option>
                </select>
                <button type="button" class="button add-title-element"><?php _e('Add', 'ai-title-meta'); ?></button>
            </div>
            <input type="text" name="ai_title_meta_title_structure" id="ai_title_meta_title_structure" 
                   value="<?php echo esc_attr(get_option('ai_title_meta_title_structure', '%site_name% | %page_name% | %ai_generated%')); ?>" class="large-text">
            <p class="description"><?php _e('Available characters for AI-generated text:', 'ai-title-meta'); ?> <span id="title-available-characters">60</span></p>
            
            <label for="ai_title_meta_title_char_limit"><?php _e('Title Character Limit:', 'ai-title-meta'); ?></label>
            <input type="number" name="ai_title_meta_title_char_limit" id="ai_title_meta_title_char_limit" 
                   value="<?php echo esc_attr(get_option('ai_title_meta_title_char_limit', 60)); ?>" min="50" max="120">
            <p class="description"><?php _e('Minimum: 50 characters. Recommended: 50-60 characters for optimal SEO.', 'ai-title-meta'); ?></p>
        </div>

        <h2><?php _e('Meta Description Structure', 'ai-title-meta'); ?></h2>
        <div class="meta-description-section">
            <div class="structure-builder">
                <select class="description-structure-element">
                    <option value=""><?php _e('Select Element', 'ai-title-meta'); ?></option>
                    <option value="%site_name%"><?php _e('Site Name', 'ai-title-meta'); ?></option>
                    <option value="%page_name%"><?php _e('Page Name', 'ai-title-meta'); ?></option>
                    <option value="%category%"><?php _e('Category', 'ai-title-meta'); ?></option>
                    <option value="%ai_generated%"><?php _e('AI Generated', 'ai-title-meta'); ?></option>
                    <option value="|"><?php _e('Separator (|)', 'ai-title-meta'); ?></option>
                    <option value="-"><?php _e('Separator (-)', 'ai-title-meta'); ?></option>
                </select>
                <button type="button" class="button add-description-element"><?php _e('Add', 'ai-title-meta'); ?></button>
            </div>
            <input type="text" name="ai_title_meta_meta_description_structure" id="ai_title_meta_meta_description_structure" 
                   value="<?php echo esc_attr(get_option('ai_title_meta_meta_description_structure', '%ai_generated%')); ?>" class="large-text">
            <p class="description"><?php _e('Available characters for AI-generated text:', 'ai-title-meta'); ?> <span id="description-available-characters">160</span></p>
            
            <label for="ai_title_meta_description_char_limit"><?php _e('Description Character Limit:', 'ai-title-meta'); ?></label>
            <input type="number" name="ai_title_meta_description_char_limit" id="ai_title_meta_description_char_limit" 
                   value="<?php echo esc_attr(get_option('ai_title_meta_description_char_limit', 160)); ?>" min="150" max="320">
            <p class="description"><?php _e('Minimum: 150 characters. Recommended: 150-160 characters for optimal SEO.', 'ai-title-meta'); ?></p>
        </div>

        <?php submit_button(); ?>
    </form>
</div> 