<?php
/**
 * Chat interface template
 *
 * @package WPClaudeAssistant
 */

defined( 'ABSPATH' ) || exit;
?>

<div class="wp-claude-assistant" id="wp-claude-assistant">
    <?php 
    if (!$this->session->is_user_verified()) {
        include WP_CLAUDE_ASSISTANT_PATH . 'templates/user-verification.php';
    }
    ?>

    <div class="wp-claude-chat">
        <?php 
        $user_data = $this->session->get_user_data();
        if (!empty($user_data['name'])) : 
        ?>
        <div class="wp-claude-user-info">
            <span class="user-name"><?php echo esc_html($user_data['name']); ?></span>
        </div>
        <?php endif; ?>

        <div class="wp-claude-messages" id="wp-claude-messages">
            <div class="wp-claude-loading-history">
                <?php esc_html_e('Loading chat history...', 'wp-claude-assistant'); ?>
            </div>
        </div>

        <div class="wp-claude-input">
            <form id="wp-claude-form">
                <div class="wp-claude-file-upload">
                    <input 
                        type="file" 
                        id="wp-claude-file" 
                        class="wp-claude-file-input"
                        accept=".txt,.md,.csv,.json,.yaml,.yml,.xml,.html,.htm,.css,.js,.php,.sql,.py,.java,.c,.cpp,.rb,.ts,
                                .pdf,.rtf,.doc,.docx,
                                .jpg,.jpeg,.png,.gif,.webp,.svg"
                    >
                    <label for="wp-claude-file" class="wp-claude-file-label">
                        <?php esc_html_e('Attach File', 'wp-claude-assistant'); ?>
                    </label>
                    <div class="wp-claude-file-info"></div>
                </div>
                
                <textarea 
                    id="wp-claude-message" 
                    name="message"
                    rows="4"
                    placeholder="<?php esc_attr_e('Ask your WordPress development question...', 'wp-claude-assistant'); ?>"
                    required
                ></textarea>
                
                <div class="wp-claude-actions">
                    <button type="button" class="wp-claude-reset">
                        <?php esc_html_e('Reset Chat', 'wp-claude-assistant'); ?>
                    </button>
                    <button type="submit" class="wp-claude-submit">
                        <?php esc_html_e('Send Message', 'wp-claude-assistant'); ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<link rel="stylesheet" href="<?php echo esc_url(WP_CLAUDE_ASSISTANT_URL . 'assets/css/prism.css'); ?>">
<script src="<?php echo esc_url(WP_CLAUDE_ASSISTANT_URL . 'assets/js/prism.js'); ?>"></script> 