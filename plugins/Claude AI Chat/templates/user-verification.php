<?php defined( 'ABSPATH' ) || exit; ?>

<div class="wp-claude-verification" id="wp-claude-verification">
    <form id="wp-claude-verify-form">
        <h3><?php esc_html_e('Welcome to WP Claude Assistant', 'wp-claude-assistant'); ?></h3>
        
        <div class="form-field">
            <label for="user-name"><?php esc_html_e('Name', 'wp-claude-assistant'); ?></label>
            <input 
                type="text" 
                id="user-name" 
                name="user_name" 
                required
                placeholder="<?php esc_attr_e('Enter your name', 'wp-claude-assistant'); ?>"
            >
        </div>

        <div class="form-field">
            <label for="user-email"><?php esc_html_e('Email', 'wp-claude-assistant'); ?></label>
            <input 
                type="email" 
                id="user-email" 
                name="user_email" 
                required
                placeholder="<?php esc_attr_e('your.name@dreamnotion.com', 'wp-claude-assistant'); ?>"
            >
            <p class="field-hint"><?php esc_html_e('Please use your @dreamnotion.com email', 'wp-claude-assistant'); ?></p>
        </div>

        <div class="form-submit">
            <button type="submit" class="wp-claude-verify-submit">
                <?php esc_html_e('Start Chat', 'wp-claude-assistant'); ?>
            </button>
        </div>
    </form>
</div> 