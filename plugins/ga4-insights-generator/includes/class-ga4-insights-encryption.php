<?php
namespace GA4_Insights;

class Encryption {
    private $encryption_key;
    
    public function __construct() {
        // Use WordPress salt as base for encryption key
        $this->encryption_key = $this->get_encryption_key();
    }
    
    private function get_encryption_key() {
        if (defined('LOGGED_IN_KEY') && defined('LOGGED_IN_SALT')) {
            return hash('sha256', LOGGED_IN_KEY . LOGGED_IN_SALT);
        }
        // Fallback if salts aren't defined (not recommended)
        return hash('sha256', DB_PASSWORD . AUTH_KEY);
    }
    
    public function encrypt($value) {
        if (empty($value)) {
            return '';
        }
        
        $method = 'aes-256-cbc';
        $iv_length = openssl_cipher_iv_length($method);
        $iv = openssl_random_pseudo_bytes($iv_length);
        
        $encrypted = openssl_encrypt(
            $value,
            $method,
            $this->encryption_key,
            OPENSSL_RAW_DATA,
            $iv
        );
        
        // Combine IV and encrypted data
        return base64_encode($iv . $encrypted);
    }
    
    public function decrypt($encrypted_value) {
        if (empty($encrypted_value)) {
            return '';
        }
        
        $method = 'aes-256-cbc';
        $encrypted = base64_decode($encrypted_value);
        
        $iv_length = openssl_cipher_iv_length($method);
        $iv = substr($encrypted, 0, $iv_length);
        $encrypted_data = substr($encrypted, $iv_length);
        
        return openssl_decrypt(
            $encrypted_data,
            $method,
            $this->encryption_key,
            OPENSSL_RAW_DATA,
            $iv
        );
    }
    
    /**
     * Test encryption functionality
     *
     * @return bool|WP_Error Returns true if encryption is working, WP_Error on failure
     */
    public function test_encryption() {
        try {
            $test_string = 'test_encryption_' . time();
            
            // Test encryption
            $encrypted = $this->encrypt($test_string);
            if (empty($encrypted)) {
                return new \WP_Error('encryption_failed', 'Failed to encrypt test string');
            }
            
            // Test decryption
            $decrypted = $this->decrypt($encrypted);
            if ($decrypted !== $test_string) {
                return new \WP_Error('decryption_failed', 'Decrypted value does not match original');
            }
            
            return true;
        } catch (\Exception $e) {
            return new \WP_Error('encryption_test_failed', $e->getMessage());
        }
    }
    
    /**
     * Verify if a string is encrypted
     *
     * @param string $value The string to check
     * @return bool Whether the string appears to be encrypted
     */
    public function is_encrypted($value) {
        if (empty($value)) {
            return false;
        }
        
        // Try to base64 decode
        $decoded = base64_decode($value, true);
        if ($decoded === false) {
            return false;
        }
        
        // Check if decoded value has minimum length for IV + encrypted data
        return strlen($decoded) >= openssl_cipher_iv_length('aes-256-cbc');
    }
} 