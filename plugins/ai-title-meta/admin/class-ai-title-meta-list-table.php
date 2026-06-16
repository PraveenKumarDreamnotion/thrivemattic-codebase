<?php

if (!class_exists('WP_List_Table')) {
    require_once(ABSPATH . 'wp-admin/includes/class-wp-list-table.php');
}

class AI_Title_Meta_List_Table extends WP_List_Table {
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct([
            'singular' => 'ai_content',
            'plural'   => 'ai_contents',
            'ajax'     => false
        ]);
    }

    /**
     * Get table columns
     */
    public function get_columns() {
        return [
            'cb'              => '<input type="checkbox" />',
            'title'           => __('Post Title', 'ai-title-meta'),
            'post_type'       => __('Post Type', 'ai-title-meta'),
            'ai_title'        => __('Generated Title', 'ai-title-meta'),
            'yoast_title'     => __('Yoast SEO Title', 'ai-title-meta'),
            'title_status'    => __('Title Status', 'ai-title-meta'),
            'ai_description'  => __('Generated Meta', 'ai-title-meta'),
            'yoast_meta'      => __('Yoast SEO Meta', 'ai-title-meta'),
            'meta_status'     => __('Meta Status', 'ai-title-meta'),
            'date'            => __('Date', 'ai-title-meta')
        ];
    }

    /**
     * Get sortable columns
     */
    public function get_sortable_columns() {
        return [
            'title'     => ['title', true],
            'post_type' => ['post_type', false],
            'date'      => ['date', false]
        ];
    }

    /**
     * Prepare items for table
     */
    public function prepare_items($post_type = 'any', $title_status = 'all', $meta_status = 'all') {
        global $wpdb;
        $per_page = 20;
        $current_page = $this->get_pagenum();

        // Base meta query
        $meta_query = [
            'relation' => 'OR',
            [
                'key'     => '_ai_saved_title',
                'compare' => 'EXISTS',
            ],
            [
                'key'     => '_ai_saved_description',
                'compare' => 'EXISTS',
            ]
        ];

        // Add title status filter
        if ($title_status !== 'all') {
            $title_condition = [
                'relation' => 'OR',
                [
                    'key'     => '_ai_title_approval_status',
                    'value'   => $title_status,
                    'compare' => '='
                ]
            ];
            
            if ($title_status === 'pending') {
                $title_condition[] = [
                    'key'     => '_ai_title_approval_status',
                    'compare' => 'NOT EXISTS'
                ];
            }
            
            $meta_query = [
                'relation' => 'AND',
                $meta_query,
                $title_condition
            ];
        }

        // Add meta status filter
        if ($meta_status !== 'all') {
            $meta_condition = [
                'relation' => 'OR',
                [
                    'key'     => '_ai_meta_approval_status',
                    'value'   => $meta_status,
                    'compare' => '='
                ]
            ];
            
            if ($meta_status === 'pending') {
                $meta_condition[] = [
                    'key'     => '_ai_meta_approval_status',
                    'compare' => 'NOT EXISTS'
                ];
            }
            
            $meta_query = [
                'relation' => 'AND',
                $meta_query,
                $meta_condition
            ];
        }

        // Query arguments
        $args = [
            'post_type'        => $post_type === 'any' ? get_post_types(['public' => true]) : $post_type,
            'posts_per_page'   => $per_page,
            'paged'           => $current_page,
            'post_status'     => 'publish',
            'meta_query'      => $meta_query,
            'orderby'         => 'date',
            'order'           => 'DESC',
            'fields'          => 'all',
            'suppress_filters' => false
        ];

        // Add sorting
        if (!empty($_REQUEST['orderby'])) {
            $args['orderby'] = sanitize_text_field($_REQUEST['orderby']);
            $args['order'] = !empty($_REQUEST['order']) ? sanitize_text_field($_REQUEST['order']) : 'ASC';
        }

        // Debug log
        error_log('AI Title Meta Query Args: ' . print_r($args, true));

        // Run the query
        $query = new WP_Query($args);
        $this->items = $query->posts;

        // Debug log
        error_log('AI Title Meta Found Posts: ' . count($this->items) . ' for post type: ' . $post_type);
        error_log('SQL Query: ' . $query->request);

        $this->set_pagination_args([
            'total_items' => $query->found_posts,
            'per_page'    => $per_page,
            'total_pages' => ceil($query->found_posts / $per_page)
        ]);

        $this->_column_headers = [
            $this->get_columns(),
            [],
            $this->get_sortable_columns()
        ];
    }

    /**
     * Column default
     */
    public function column_default($item, $column_name) {
        switch ($column_name) {
            case 'ai_title':
                return get_post_meta($item->ID, '_ai_saved_title', true) ?: '-';
            case 'yoast_title':
                return get_post_meta($item->ID, '_yoast_wpseo_title', true) ?: '-';
            case 'ai_description':
                return get_post_meta($item->ID, '_ai_saved_description', true) ?: '-';
            case 'yoast_meta':
                return get_post_meta($item->ID, '_yoast_wpseo_metadesc', true) ?: '-';
            case 'title_status':
                return $this->get_status_dropdown($item->ID, 'title');
            case 'meta_status':
                return $this->get_status_dropdown($item->ID, 'description');
            case 'post_type':
                $post_type_obj = get_post_type_object($item->post_type);
                return $post_type_obj ? $post_type_obj->labels->singular_name : $item->post_type;
            case 'date':
                return get_the_date('Y-m-d', $item->ID);
            default:
                return print_r($item, true);
        }
    }

    /**
     * Single row output
     * Override parent method to add post type class to row
     */
    public function single_row($item) {
        $post_type = $item->post_type;
        echo '<tr class="ai-content-row post-type-' . esc_attr($post_type) . '">';
        $this->single_row_columns($item);
        echo '</tr>';
    }

    /**
     * Generate status dropdown HTML
     */
    private function get_status_dropdown($post_id, $type) {
        $current_status = get_post_meta($post_id, "_ai_{$type}_approval_status", true) ?: 'pending';
        $content = get_post_meta($post_id, $type === 'title' ? '_ai_saved_title' : '_ai_saved_description', true);
        
        if (empty($content)) {
            return sprintf(
                '<div class="generate-content-wrapper">
                    <input type="text" class="ai-keyword-input" placeholder="%s" data-post-id="%d" data-type="%s">
                    <button class="ai-generate-content" data-post-id="%d" data-type="%s">%s</button>
                </div>',
                esc_attr__('Keyword', 'ai-title-meta'),
                esc_attr($post_id),
                esc_attr($type),
                esc_attr($post_id),
                esc_attr($type),
                esc_html__('Generate', 'ai-title-meta')
            );
        }

        // Add status text with appropriate styling
        $status_text = sprintf(
            '<div class="current-status status-%s">%s</div>',
            esc_attr($current_status),
            esc_html(ucfirst($current_status))
        );

        $html = $status_text . sprintf(
            '<select name="status_%s_%d" class="ai-status-select" data-post-id="%d" data-type="%s">
                <option value="pending" %s>%s</option>
                <option value="approved" %s>%s</option>
                <option value="rejected" %s>%s</option>
            </select>
            <button class="button ai-confirm-status" data-post-id="%d" data-type="%s">%s</button>',
            esc_attr($type),
            esc_attr($post_id),
            esc_attr($post_id),
            esc_attr($type),
            selected($current_status, 'pending', false),
            esc_html__('Pending', 'ai-title-meta'),
            selected($current_status, 'approved', false),
            esc_html__('Approve', 'ai-title-meta'),
            selected($current_status, 'rejected', false),
            esc_html__('Reject', 'ai-title-meta'),
            esc_attr($post_id),
            esc_attr($type),
            esc_html__('Confirm', 'ai-title-meta')
        );

        return $html;
    }

    /**
     * Column title
     */
    public function column_title($item) {
        $title = empty($item->post_title) ? __('(no title)') : $item->post_title;
        
        // Build row actions
        $actions = array(
            'edit' => sprintf(
                '<a href="%s">%s</a>',
                get_edit_post_link($item->ID),
                __('Edit', 'ai-title-meta')
            ),
            'view' => sprintf(
                '<a href="%s">%s</a>',
                get_permalink($item->ID),
                __('View', 'ai-title-meta')
            )
        );

        // Return the title contents
        return sprintf(
            '%1$s %2$s',
            $title,
            $this->row_actions($actions)
        );
    }

    /**
     * Get bulk actions
     */
    public function get_bulk_actions() {
        return [
            'approve' => __('Approve', 'ai-title-meta'),
            'reject' => __('Reject', 'ai-title-meta')
        ];
    }

    /**
     * Display extra tablenav blocks
     */
    public function extra_tablenav($which) {
        if ($which === 'top') {
            echo sprintf(
                '<div class="alignright actions">
                    <button type="button" class="button export-csv">%s</button>
                </div>',
                esc_html__('Export CSV', 'ai-title-meta')
            );
        }
    }

    /**
     * Process bulk actions
     */
    public function process_bulk_action() {
        $action = $this->current_action();
        
        if ('export_csv' === $action) {
            try {
                error_log('AI Title Meta: Starting CSV export');
                
                // Get all items
                $items = $this->get_all_items();
                error_log('AI Title Meta: Retrieved ' . count($items) . ' items for export');
                
                if (empty($items)) {
                    error_log('AI Title Meta: No items found for export');
                    wp_die('No items found for export');
                    return;
                }

                // Prevent any output before headers
                if (ob_get_length()) {
                    error_log('AI Title Meta: Cleaning output buffer');
                    ob_clean();
                }
                
                // Set headers for CSV download
                header('Content-Type: text/csv; charset=utf-8');
                header('Content-Disposition: attachment; filename=ai-title-meta-export-' . date('Y-m-d') . '.csv');
                header('Pragma: no-cache');
                header('Expires: 0');
                
                error_log('AI Title Meta: Headers set for CSV download');
                
                // Create output stream
                $output = fopen('php://output', 'w');
                if ($output === false) {
                    error_log('AI Title Meta: Failed to open output stream');
                    wp_die('Failed to create export file');
                    return;
                }
                
                error_log('AI Title Meta: Output stream opened successfully');
                
                // Add UTF-8 BOM for Excel compatibility
                fputs($output, "\xEF\xBB\xBF");
                
                // Add headers
                $headers = [
                    'Post Title',
                    'Post Type',
                    'Generated Title',
                    'Yoast SEO Title',
                    'Title Status',
                    'Generated Meta',
                    'Yoast SEO Meta',
                    'Meta Status',
                    'Date'
                ];
                
                if (fputcsv($output, $headers) === false) {
                    error_log('AI Title Meta: Failed to write headers to CSV');
                    fclose($output);
                    wp_die('Failed to write headers');
                    return;
                }
                
                error_log('AI Title Meta: CSV headers written successfully');
                
                // Add rows
                foreach ($items as $item) {
                    try {
                        error_log('AI Title Meta: Processing row for post ID ' . $item->ID);
                        
                        $row = [
                            $item->post_title,
                            get_post_type_object($item->post_type)->labels->singular_name,
                            get_post_meta($item->ID, '_ai_saved_title', true) ?: '',
                            get_post_meta($item->ID, '_yoast_wpseo_title', true) ?: '',
                            get_post_meta($item->ID, '_ai_title_approval_status', true) ?: 'pending',
                            get_post_meta($item->ID, '_ai_saved_description', true) ?: '',
                            get_post_meta($item->ID, '_yoast_wpseo_metadesc', true) ?: '',
                            get_post_meta($item->ID, '_ai_description_approval_status', true) ?: 'pending',
                            get_the_date('Y-m-d', $item->ID)
                        ];
                        
                        if (fputcsv($output, $row) === false) {
                            error_log('AI Title Meta: Failed to write row for post ID ' . $item->ID);
                        }
                    } catch (Exception $e) {
                        error_log('AI Title Meta: Error processing row for post ID ' . $item->ID . ': ' . $e->getMessage());
                    }
                }
                
                fclose($output);
                error_log('AI Title Meta: CSV export completed successfully');
                exit;
                
            } catch (Exception $e) {
                error_log('AI Title Meta: Export failed with error: ' . $e->getMessage());
                error_log('AI Title Meta: Error trace: ' . $e->getTraceAsString());
                wp_die('Export failed: ' . esc_html($e->getMessage()));
            }
        }
        
        // Process other bulk actions...
    }

    /**
     * Get all items for export
     */
    private function get_all_items() {
        try {
            $args = [
                'post_type' => 'any',
                'posts_per_page' => -1,
                'post_status' => 'publish',
                'orderby' => 'date',
                'order' => 'DESC',
                'meta_query' => [
                    'relation' => 'OR',
                    [
                        'key' => '_ai_saved_title',
                        'compare' => 'EXISTS',
                    ],
                    [
                        'key' => '_ai_saved_description',
                        'compare' => 'EXISTS',
                    ]
                ]
            ];
            
            error_log('AI Title Meta: Fetching posts with args: ' . print_r($args, true));
            $posts = get_posts($args);
            error_log('AI Title Meta: Found ' . count($posts) . ' posts');
            
            return $posts;
        } catch (Exception $e) {
            error_log('AI Title Meta: Error fetching posts: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Column cb
     */
    public function column_cb($item) {
        return sprintf(
            '<input type="checkbox" name="bulk-approve[]" value="%s" />', 
            $item->ID
        );
    }

    /**
     * Display the approval table
     */
    private function display_approval_table($post_type, $title_status, $meta_status) {
        require_once plugin_dir_path(__FILE__) . 'class-ai-title-meta-list-table.php';
        $list_table = new AI_Title_Meta_List_Table();
        
        // Process bulk actions before preparing items
        $list_table->process_bulk_action();
        
        $list_table->prepare_items($post_type, $title_status, $meta_status);
        $list_table->display();
    }

    public function column_ai_title($item) {
        $ai_title = get_post_meta($item->ID, '_ai_saved_title', true);
        if (!$ai_title) {
            return __('No AI title', 'ai-title-meta');
        }
        
        return sprintf(
            '<div class="ai-content-wrapper">
                <textarea class="ai-content-editor" data-post-id="%d" data-type="title" rows="3">%s</textarea>
                <button class="button update-ai-content" data-post-id="%d" data-type="title">%s</button>
            </div>',
            $item->ID,
            esc_textarea($ai_title),
            $item->ID,
            __('Update', 'ai-title-meta')
        );
    }

    public function column_ai_description($item) {
        $ai_description = get_post_meta($item->ID, '_ai_saved_description', true);
        if (!$ai_description) {
            return __('No AI description', 'ai-title-meta');
        }
        
        return sprintf(
            '<div class="ai-content-wrapper">
                <textarea class="ai-content-editor" data-post-id="%d" data-type="description" rows="3">%s</textarea>
                <button class="button update-ai-content" data-post-id="%d" data-type="description">%s</button>
            </div>',
            $item->ID,
            esc_textarea($ai_description),
            $item->ID,
            __('Update', 'ai-title-meta')
        );
    }
} 