<?php
/**
 * Chat session handler
 *
 * @package WPClaudeAssistant
 */

namespace WPClaudeAssistant\Frontend;

/**
 * Session class
 */
class Session {

    /**
     * Session key prefix
     */
    const SESSION_PREFIX = 'wp_claude_assistant_';

    /**
     * Session cookie name
     */
    const SESSION_COOKIE = 'wp_claude_session';

    /**
     * Initialize session
     */
    public function init() {
        if ( ! session_id() ) {
            session_start();
        }
        
        // Validate session on each request
        $this->validate_session();
    }

    /**
     * Validate session
     */
    private function validate_session() {
        // Check if session is expired
        if ($this->is_expired()) {
            $this->destroy_session();
            return;
        }

        // Validate session ID
        if (!$this->validate_session_id()) {
            $this->destroy_session();
            return;
        }

        // Update last activity time
        $this->update_activity();
    }

    /**
     * Validate session ID
     */
    private function validate_session_id() {
        $session_cookie = $_COOKIE[self::SESSION_COOKIE] ?? '';
        $session_stored = $_SESSION[self::SESSION_PREFIX . 'session_id'] ?? '';

        // If no session ID stored, create one
        if (empty($session_stored)) {
            $session_id = wp_hash(uniqid('claude_', true));
            $_SESSION[self::SESSION_PREFIX . 'session_id'] = $session_id;
            setcookie(
                self::SESSION_COOKIE,
                $session_id,
                time() + DAY_IN_SECONDS,
                COOKIEPATH,
                COOKIE_DOMAIN,
                is_ssl(),
                true
            );
            return true;
        }

        // Validate stored session ID matches cookie
        return hash_equals($session_stored, $session_cookie);
    }

    /**
     * Get chat history
     *
     * @return array
     */
    public function get_chat_history() {
        // Initialize if not set
        if (!isset($_SESSION[self::SESSION_PREFIX . 'chat_history'])) {
            $_SESSION[self::SESSION_PREFIX . 'chat_history'] = array();
        }

        // Ensure it's an array
        $history = $_SESSION[self::SESSION_PREFIX . 'chat_history'];
        if (!is_array($history)) {
            $history = array();
            $_SESSION[self::SESSION_PREFIX . 'chat_history'] = $history;
        }

        return $history;
    }

    /**
     * Add message to chat history
     *
     * @param string $role Message role (user/assistant).
     * @param string $content Message content.
     */
    public function add_message($role, $content) {
        $history = $this->get_chat_history();
        
        $message = array(
            'role' => $role,
            'content' => $content,
            'time' => time(),
            'id' => uniqid('msg_', true)  // Add unique ID for each message
        );
        
        $history[] = $message;
        
        // Store in session
        $_SESSION[self::SESSION_PREFIX . 'chat_history'] = $history;
        
        // Update last activity
        $this->update_activity();
        
        return $message;
    }

    /**
     * Clear chat history
     */
    public function clear_history() {
        $_SESSION[self::SESSION_PREFIX . 'chat_history'] = array();
    }

    /**
     * Check if session is expired
     *
     * @return boolean
     */
    public function is_expired() {
        $options = get_option( 'wp_claude_assistant_options' );
        $timeout = $options['session_timeout'] ?? 3600;
        $last_activity = $_SESSION[self::SESSION_PREFIX . 'last_activity'] ?? 0;
        
        return ( time() - $last_activity ) > $timeout;
    }

    /**
     * Update last activity time
     */
    public function update_activity() {
        $_SESSION[self::SESSION_PREFIX . 'last_activity'] = time();
    }

    /**
     * Check if user is verified with valid session
     */
    public function is_user_verified() {
        // Check session state
        $is_verified = !empty($_SESSION[self::SESSION_PREFIX . 'user_verified']) &&
                      !empty($_SESSION[self::SESSION_PREFIX . 'session_id']) &&
                      !$this->is_expired();

        // If not verified but has cookie, try to restore session
        if (!$is_verified && isset($_COOKIE['wp_claude_user'])) {
            try {
                $user_data = json_decode(base64_decode($_COOKIE['wp_claude_user']), true);
                if (!empty($user_data['name']) && !empty($user_data['email'])) {
                    $this->set_user_data($user_data['name'], $user_data['email']);
                    return true;
                }
            } catch (\Exception $e) {
                // Invalid cookie data
                return false;
            }
        }

        return $is_verified;
    }

    /**
     * Get user data
     */
    public function get_user_data() {
        return array(
            'name' => $_SESSION[self::SESSION_PREFIX . 'user_name'] ?? '',
            'email' => $_SESSION[self::SESSION_PREFIX . 'user_email'] ?? ''
        );
    }

    /**
     * Set user data
     */
    public function set_user_data($name, $email) {
        // Set session data
        $_SESSION[self::SESSION_PREFIX . 'user_name'] = $name;
        $_SESSION[self::SESSION_PREFIX . 'user_email'] = $email;
        $_SESSION[self::SESSION_PREFIX . 'user_verified'] = true;
        $_SESSION[self::SESSION_PREFIX . 'last_activity'] = time();

        // Set/update session ID if not exists
        if (empty($_SESSION[self::SESSION_PREFIX . 'session_id'])) {
            $_SESSION[self::SESSION_PREFIX . 'session_id'] = wp_hash(uniqid('claude_', true));
        }

        // Set cookies
        $user_data = base64_encode(json_encode(array(
            'name' => $name,
            'email' => $email
        )));
        
        setcookie(
            'wp_claude_user',
            $user_data,
            time() + (30 * DAY_IN_SECONDS),
            COOKIEPATH,
            COOKIE_DOMAIN,
            is_ssl(),
            true
        );

        setcookie(
            self::SESSION_COOKIE,
            $_SESSION[self::SESSION_PREFIX . 'session_id'],
            time() + DAY_IN_SECONDS,
            COOKIEPATH,
            COOKIE_DOMAIN,
            is_ssl(),
            true
        );
    }

    /**
     * Destroy session
     */
    public function destroy_session() {
        // Clear session data
        foreach ($_SESSION as $key => $value) {
            if (strpos($key, self::SESSION_PREFIX) === 0) {
                unset($_SESSION[$key]);
            }
        }

        // Clear session cookie
        setcookie(
            self::SESSION_COOKIE,
            '',
            time() - YEAR_IN_SECONDS,
            COOKIEPATH,
            COOKIE_DOMAIN
        );

        // Force user to re-verify
        $_SESSION[self::SESSION_PREFIX . 'user_verified'] = false;
    }
} 