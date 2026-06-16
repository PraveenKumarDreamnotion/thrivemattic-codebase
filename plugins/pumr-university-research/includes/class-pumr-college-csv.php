<?php

if (!defined('ABSPATH')) {
    exit;
}

class PUMR_College_CSV {
    public static function import_file($file_path) {
        $result = array(
            'status' => 'success',
            'message' => '',
            'inserted' => 0,
            'updated' => 0,
            'skipped' => 0,
            'errors' => array(),
        );

        if (!file_exists($file_path) || !is_readable($file_path)) {
            $result['status'] = 'error';
            $result['message'] = 'CSV file could not be read.';
            return $result;
        }

        $handle = fopen($file_path, 'r');
        if (!$handle) {
            $result['status'] = 'error';
            $result['message'] = 'CSV file could not be opened.';
            return $result;
        }

        $headers = fgetcsv($handle);
        if (!$headers) {
            fclose($handle);
            $result['status'] = 'error';
            $result['message'] = 'CSV file appears to be empty.';
            return $result;
        }

        $headers[0] = self::strip_bom($headers[0]);
        $headers = array_map('trim', $headers);

        $validation = self::validate_headers($headers);
        if (!$validation['valid']) {
            fclose($handle);
            $result['status'] = 'error';

            $parts = array();
            if (!empty($validation['missing'])) {
                $parts[] = 'Missing columns: ' . implode(', ', $validation['missing']);
            }
            if (!empty($validation['extra'])) {
                $parts[] = 'Unexpected columns: ' . implode(', ', $validation['extra']);
            }
            $result['message'] = implode(' ', $parts);
            return $result;
        }

        $expected = PUMR_College_DB::get_columns();
        $index_map = array_flip($headers);
        $row_number = 1;

        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }

        while (($row = fgetcsv($handle)) !== false) {
            $row_number++;
            if (count($row) === 1 && trim($row[0]) === '') {
                continue;
            }

            $data = array();
            foreach ($expected as $column) {
                $index = $index_map[$column];
                $data[$column] = isset($row[$index]) ? $row[$index] : '';
            }

            $data = PUMR_College_DB::sanitize_row($data);
            if ($data['slug'] === '') {
                $result['skipped']++;
                self::add_error($result, "Row $row_number skipped: missing slug.");
                continue;
            }

            $status = PUMR_College_DB::upsert_row($data);
            if ($status === 'inserted') {
                $result['inserted']++;
            } elseif ($status === 'updated') {
                $result['updated']++;
            } elseif ($status === 'error') {
                $result['skipped']++;
                self::add_error($result, "Row $row_number failed to save.");
            } else {
                $result['skipped']++;
            }
        }

        fclose($handle);
        update_option('pumr_college_last_import', current_time('mysql'));

        $result['message'] = empty($result['errors']) ? 'Import completed successfully.' : 'Import completed with some issues.';
        return $result;
    }

    public static function export_all() {
        global $wpdb;
        $table = PUMR_College_DB::table_name();
        $columns = PUMR_College_DB::get_columns();
        $filename = 'pumr-college-data-' . gmdate('Y-m-d') . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=' . $filename);
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');
        fputcsv($output, $columns);

        $total = PUMR_College_DB::get_total_colleges();
        $batch = 500;

        for ($offset = 0; $offset < $total; $offset += $batch) {
            $sql = 'SELECT ' . self::column_sql($columns) . " FROM $table ORDER BY id ASC LIMIT %d OFFSET %d";
            $rows = $wpdb->get_results($wpdb->prepare($sql, $batch, $offset), ARRAY_A);
            foreach ($rows as $row) {
                $line = array();
                foreach ($columns as $column) {
                    $line[] = isset($row[$column]) ? $row[$column] : '';
                }
                fputcsv($output, $line);
            }
        }

        fclose($output);
        exit;
    }

    private static function validate_headers($headers) {
        $expected = PUMR_College_DB::get_columns();
        $missing = array_values(array_diff($expected, $headers));
        $extra = array_values(array_diff($headers, $expected));
        $valid = empty($missing) && empty($extra);

        return array(
            'valid' => $valid,
            'missing' => $missing,
            'extra' => $extra,
        );
    }

    private static function strip_bom($text) {
        $bom = "\xEF\xBB\xBF";
        if (strpos($text, $bom) === 0) {
            return substr($text, 3);
        }
        return $text;
    }

    private static function column_sql($columns) {
        $escaped = array();
        foreach ($columns as $column) {
            $escaped[] = '`' . esc_sql($column) . '`';
        }
        return implode(',', $escaped);
    }

    private static function add_error(&$result, $message) {
        if (count($result['errors']) >= 20) {
            return;
        }
        $result['errors'][] = $message;
    }
}
