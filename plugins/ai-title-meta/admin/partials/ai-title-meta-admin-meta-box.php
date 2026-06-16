<div class="ai-title-meta-container">
    <h3><?php _e('AI Title & Meta Description Generator', 'ai-title-meta'); ?></h3>
    <label for="ai_title_meta_keyword"><?php _e('Focus Keyword:', 'ai-title-meta'); ?></label>
    <input type="text" id="ai_title_meta_keyword" name="ai_title_meta_keyword" value="<?php echo esc_attr($keyword); ?>">
    <button id="generate_ai_title_meta" class="button button-primary"><?php _e('Generate', 'ai-title-meta'); ?></button>

    <div id="ai_generated_content" style="display: none;">
        <h4><?php _e('AI Generated Titles:', 'ai-title-meta'); ?></h4>
        <div id="ai_generated_titles"></div>

        <h4><?php _e('AI Generated Meta Descriptions:', 'ai-title-meta'); ?></h4>
        <div id="ai_generated_descriptions"></div>
    </div>

    <div id="saved_content" class="saved-content">
        <h4><?php _e('Saved AI Title:', 'ai-title-meta'); ?></h4>
        <div id="saved_title" class="saved-item">
            <textarea class="saved-content-editor" id="saved_title_editor" rows="2"><?php 
            $saved_title = get_post_meta($post->ID, '_ai_saved_title', true);
            echo $saved_title ? esc_textarea($saved_title) : __('No saved AI title', 'ai-title-meta');
            ?></textarea>
            <button class="button update-saved-content" data-type="title"><?php _e('Update', 'ai-title-meta'); ?></button>
        </div>

        <h4><?php _e('Saved AI Meta Description:', 'ai-title-meta'); ?></h4>
        <div id="saved_description" class="saved-item">
            <textarea class="saved-content-editor" id="saved_description_editor" rows="3"><?php 
            $saved_description = get_post_meta($post->ID, '_ai_saved_description', true);
            echo $saved_description ? esc_textarea($saved_description) : __('No saved AI description', 'ai-title-meta');
            ?></textarea>
            <button class="button update-saved-content" data-type="description"><?php _e('Update', 'ai-title-meta'); ?></button>
        </div>
    </div>
</div>