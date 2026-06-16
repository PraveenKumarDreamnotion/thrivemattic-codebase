<?php
/**
 * Template Name: Test Payment
 *
 * @package GeneratePress_Child
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header(); ?>

<div id="primary" <?php generate_do_element_classes('content'); ?>>
    <main id="main" <?php generate_do_element_classes('main'); ?>>
        <div class="inside-article">
            <header class="entry-header">
                <h1 class="entry-title">Test Payment</h1>
            </header>

            <div class="entry-content">
                <div class="test-payment-container">
                    <form id="test-payment-form">
                        <div class="form-group">
                            <label for="amount">Amount (₹)</label>
                            <input type="number" id="amount" name="amount" value="100" min="1" required>
                        </div>
                        <button type="submit" class="button">Make Test Payment</button>
                    </form>
                </div>

                <div class="test-cards-info">
                    <h3>Test Card Details</h3>
                    <ul>
                        <li>Card Number: 4111 1111 1111 1111</li>
                        <li>Expiry: Any future date</li>
                        <li>CVV: Any 3 digits</li>
                        <li>Name: Any name</li>
                    </ul>
                </div>
            </div>
        </div>
    </main>
</div>

<?php
get_footer(); 