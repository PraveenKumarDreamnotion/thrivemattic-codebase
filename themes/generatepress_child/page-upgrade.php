<?php
/**
 * Template Name: Upgrade Page Template
 *
 * This is a custom page template for the upgrade page.
 *
 * @package GeneratePress_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// Initialize Razorpay
function tm_init_razorpay_page() {
    wp_enqueue_script('razorpay', 'https://checkout.razorpay.com/v1/checkout.js', array(), null, true);
    wp_enqueue_script(
        'razorpay-integration',
        get_stylesheet_directory_uri() . '/assets/js/razorpay-integration.js',
        array('jquery'),
        '1.0.0',
        true
    );
}
tm_init_razorpay_page();

get_header(); ?>

    <div id="primary" <?php generate_do_element_classes( 'content' ); ?>>
        <main id="main" <?php generate_do_element_classes( 'main' ); ?>>
            <?php
            while ( have_posts() ) :
                the_post();
                ?>

                <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
                    <div class="inside-article" style="max-width: 1280px;margin: auto;">
                        <?php if ( generate_show_entry_header() ) : ?>
                            <header class="entry-header">
                                <?php
                                if ( generate_show_title() ) {
                                    the_title( '<h1 class="entry-title">', '</h1>' );
                                }
                                ?>
                            </header>
                        <?php endif; ?>

                        <div class="entry-content">
                            <?php
                            the_content();

                            // Add upgrade form
                            ?>
                            <div class="ga4-insights-upgrade-page">

    <div class="upgrade-header">
        <h1>Upgrade to GA4 Insights Premium</h1>
        <p>Unlock powerful analytics insights and automated reporting to make data-driven decisions for your website's growth</p>
    </div>

    <div class="benefits-grid">
        <div class="benefit-card">
            <h3>Advanced AI Insights</h3>
            <p>Get deeper, more sophisticated AI-powered analysis of your traffic patterns, user behavior, and conversion trends.</p>
        </div>
        <div class="benefit-card">
            <h3>Automated Weekly Reports</h3>
            <p>Set up automated weekly report delivery to your team or clients. Save time and ensure consistent monitoring.</p>
        </div>
    </div>

    <div class="upgrade-cta">
        <div class="price-tag">
         ₹499 <span class="price-period">/ month</span>
        </div>
        <p>Unlock all premium features and take your analytics to the next level</p>
        <button class="upgrade-button" data-tool="automated_ga4">Upgrade Now</button>
        <p class="guarantee">30-day money-back guarantee. No questions asked.</p>
    </div>

    <h2>Everything in Premium:</h2>
    <ul class="features-list">
        <li>Unlimited report generation</li>
        <li>Unlimited email reports</li>
        <li>Advanced AI-powered insights</li>
        <li>Custom report branding</li>
        <li>Weekly automated reports</li>
        <li>Priority support</li>
        <li>365-day comparison periods</li>
        <li>Multiple property management</li>
        <li>Custom report scheduling</li>
        <li>Advanced data visualization</li>
        <li>Team collaboration features</li>
    </ul>

    <div class="upgrade-cta" style="margin-bottom: 0;">
        <h2>Ready to Upgrade?</h2>
        <p>Join thousands of website owners who trust GA4 Insights Premium for their analytics needs</p>
        <button class="upgrade-button" data-tool="automated_ga4">Get Started with Premium</button>
        <p style="margin-top: 20px; font-size: 14px;">Need help? <a href="/contact/">Contact our support team</a></p>
    </div>
</div>
                            <div class="upgrade-form-container">
                                <form id="upgrade-form" class="upgrade-form">
                                <h2 style="text-align:center;">Upgrade to Premium</h2>
                                    <div class="form-group">
                                        <!-- <label for="full_name">Full Name *</label> -->
                                        <input type="text" id="full_name" placeholder="Full Name *" name="full_name" required>
                                    </div>

                                    <div class="form-group">
                                        <input type="email" id="email" placeholder="Associated Email" name="email" value="" required readonly>
                                        <label for="email">Associated Email</label>
                                    </div>

                                    <div class="form-group">
                                        <input type="hidden" id="tool" placeholder="Tool" name="tool" value="automated_ga4">
                                    </div>

<div class="form-group">
    <input type="text" id="property_name" placeholder="Property Name" name="property_name" value="" readonly>
    <label for="property_name">Property Name</label>
</div>

                                    <div class="form-group">
                                        <!-- <label for="subscription_period">Subscription Period *</label> -->
                                        <select id="subscription_period" placeholder="Subscription Period *" name="subscription_period" required>
                                            <option value="">Select period</option>
                                            <option value="monthly">Monthly</option>
                                            <option value="yearly">Yearly</option>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <div class="subscription-amount">
                                            Total Amount: <span id="total-amount">₹0</span>
                                        </div>
                                    </div>

                                    <button type="submit" id="razorpay-button" class="razorpay-button">
                                        Proceed to Payment
                                    </button>
                                <p style="text-align:center;margin-top:20px;margin-bottom: 10px !important;">Need help? <a href="/contact/">Contact our support team</a></p>
                                <p style="text-align:center;"><a href="/pricing-policy/">Pricing Policy</a> | <a href="/refund-policy/">Refund Policy</a> | <a href="/terms-and-conditions/">Terms and Conditions</a> | <a href="/privacy-policy/">Privacy Policy</a></p>
                                </form>
                            </div>

                            <?php
                            wp_link_pages(
                                array(
                                    'before' => '<div class="page-links">' . __( 'Pages:', 'generatepress-child' ),
                                    'after'  => '</div>',
                                )
                            );
                            ?>
                        </div>

                        <?php
                        /**
                         * generate_after_entry_content hook.
                         *
                         * @since 1.0.0
                         */
                        do_action( 'generate_after_entry_content' );
                        ?>
                    </div>
                </article>

                <?php
                // If comments are open or we have at least one comment, load up the comment template.
                if ( comments_open() || get_comments_number() ) :
                    comments_template();
                endif;

            endwhile;
            ?>
        </main>
    </div>

    <?php
    /**
     * generate_after_primary_content_area hook.
     *
     * @since 2.0
     */
    do_action( 'generate_after_primary_content_area' );

    generate_construct_sidebars();

get_footer(); 