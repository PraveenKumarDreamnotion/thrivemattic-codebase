<?php
/**
 * Image Processing Handler
 *
 * @package AI_Alt_Text_Generator
 */

class AIATG_Image_Handler {
    /**
     * OpenAI handler instance
     *
     * @var AIATG_OpenAI_Handler
     */
    private $openai_handler;

    /**
     * Constructor
     *
     * @param AIATG_OpenAI_Handler $openai_handler OpenAI handler instance
     */
    public function __construct($openai_handler) {
        $this->openai_handler = $openai_handler;
    }

    /**
     * Get images without alt text
     *
     * @param int $limit Maximum number of images to retrieve
     * @param int $offset Offset for pagination
     * @return array Array of image objects
     */
    public function get_images_without_alt_text($limit = 10, $offset = 0) {
        global $wpdb;

        $query = $wpdb->prepare(
            "SELECT ID, post_title, guid 
            FROM {$wpdb->posts} p 
            LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_wp_attachment_image_alt'
            WHERE post_type = 'attachment' 
            AND post_mime_type LIKE 'image/%'
            AND (pm.meta_value IS NULL OR pm.meta_value = '')
            ORDER BY ID DESC
            LIMIT %d OFFSET %d",
            $limit,
            $offset
        );

        return $wpdb->get_results($query);
    }

    /**
     * Count images without alt text
     *
     * @return int Number of images without alt text
     */
    public function count_images_without_alt_text() {
        global $wpdb;

        $query = "SELECT COUNT(*)
            FROM {$wpdb->posts} p 
            LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_wp_attachment_image_alt'
            WHERE post_type = 'attachment' 
            AND post_mime_type LIKE 'image/%'
            AND (pm.meta_value IS NULL OR pm.meta_value = '')";

        return (int) $wpdb->get_var($query);
    }

    /**
     * Process single image
     *
     * @param int $image_id Image attachment ID
     * @return array|WP_Error Result of the processing
     */
    public function process_image($image_id) {
        $image_url = wp_get_attachment_url($image_id);
        if (!$image_url) {
            return new WP_Error('invalid_image', __('Invalid image ID', 'ai-alt-text-generator'));
        }

        $alt_text = $this->openai_handler->generate_alt_text($image_url);
        if (is_wp_error($alt_text)) {
            return $alt_text;
        }

        update_post_meta($image_id, '_wp_attachment_image_alt', $alt_text);

        return array(
            'success' => true,
            'image_id' => $image_id,
            'alt_text' => $alt_text
        );
    }

    /**
     * Process batch of images
     *
     * @param array $image_ids Array of image IDs
     * @return array Processing results
     */
    public function process_batch($image_ids) {
        $results = array(
            'success' => array(),
            'failed' => array()
        );

        foreach ($image_ids as $image_id) {
            $result = $this->process_image($image_id);
            if (is_wp_error($result)) {
                $results['failed'][] = array(
                    'image_id' => $image_id,
                    'error' => $result->get_error_message()
                );
            } else {
                $results['success'][] = $result;
            }
        }

        return $results;
    }
} 