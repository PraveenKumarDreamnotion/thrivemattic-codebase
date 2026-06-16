<?php

if (!defined('ABSPATH')) {
    exit;
}

$is_error = !empty($notice) && isset($notice['status']) && $notice['status'] === 'error';
?>

<div class="wrap">
    <h1>Import / Export Colleges</h1>

    <?php if (!empty($notice)) : ?>
        <div class="notice <?php echo $is_error ? 'notice-error' : 'notice-success'; ?> is-dismissible">
            <p><?php echo esc_html($notice['message']); ?></p>
            <?php if (!$is_error && isset($notice['inserted'], $notice['updated'], $notice['skipped'])) : ?>
                <p><?php echo esc_html('Inserted: ' . (int) $notice['inserted'] . ', Updated: ' . (int) $notice['updated'] . ', Skipped: ' . (int) $notice['skipped']); ?></p>
            <?php endif; ?>
            <?php if (!empty($notice['errors'])) : ?>
                <p>Errors:</p>
                <ul>
                    <?php foreach ($notice['errors'] as $error) : ?>
                        <li><?php echo esc_html($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <h2>Import CSV</h2>
    <p>Upload a CSV matching the expected columns to import or update colleges.</p>
    <form method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="pumr_college_import">
        <?php wp_nonce_field('pumr_college_import'); ?>
        <input type="file" name="pumr_college_csv" accept=".csv,text/csv" required>
        <p><button type="submit" class="button button-primary">Import CSV</button></p>
    </form>

    <hr>

    <h2>Export CSV</h2>
    <p>Export all colleges currently stored in the database.</p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="pumr_college_export">
        <?php wp_nonce_field('pumr_college_export'); ?>
        <p><button type="submit" class="button">Export CSV</button></p>
    </form>
</div>
