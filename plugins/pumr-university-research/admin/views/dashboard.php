<?php

if (!defined('ABSPATH')) {
    exit;
}

$last_import_display = $last_import ? date_i18n(
    get_option('date_format') . ' ' . get_option('time_format'),
    strtotime($last_import)
) : 'N/A';
?>

<div class="wrap">
    <h1>University Research Dashboard</h1>
    <p>Summary for Private University Marketing Research.</p>

    <table class="widefat striped">
        <tbody>
            <tr>
                <th>Total universities imported</th>
                <td><?php echo esc_html($total); ?></td>
            </tr>
            <tr>
                <th>Last import date</th>
                <td><?php echo esc_html($last_import_display); ?></td>
            </tr>
        </tbody>
    </table>

    <h2>Universities by discipline/category</h2>
    <table class="widefat striped">
        <thead>
            <tr>
                <th>Discipline/Category</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($type_counts)) : ?>
                <?php foreach ($type_counts as $row) : ?>
                    <?php
                    $label = isset($row['university_type']) && $row['university_type'] !== '' ? $row['university_type'] : 'Unspecified';
                    ?>
                    <tr>
                        <td><?php echo esc_html($label); ?></td>
                        <td><?php echo esc_html($row['total']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else : ?>
                <tr>
                    <td colspan="2">No data available.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

