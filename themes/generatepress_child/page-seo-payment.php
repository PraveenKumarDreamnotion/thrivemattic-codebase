<?php
/**
 * Template Name: SEO Payment Page
 *
 * Custom payment page for SEO Snapshot / Sprint / Launch packages.
 * Design adapted from thrivemattic SEO Sprint intake reference.
 *
 * @package GeneratePress_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header(); ?>

<style>
/* ===========================================
   CSS VARIABLES — THRIVEMATTIC BRAND SYSTEM
   =========================================== */
:root {
    --olive: #7F8100;
    --olive-light: #9B9D1A;
    --olive-bright: #B5B72E;
    --olive-glow: rgba(127, 129, 0, 0.12);
    --olive-border: rgba(127, 129, 0, 0.3);
    --dark: #111114;
    --charcoal: #1A1A2E;
    --slate: #2D2D38;
    --body-color: #4A4A54;
    --muted: #8A8A94;
    --light-bg: #FAFAF7;
    --warm-bg: #F5F4EF;
    --card: #FFFFFF;
    --border-color: #E8E8E2;
    --red: #C0392B;
    --green: #27AE60;
    --font-primary: 'DM Sans', system-ui, -apple-system, sans-serif;
    --font-mono: 'JetBrains Mono', monospace;
}

/* Reset for this template */
.seo-pay-wrapper * { box-sizing: border-box; }

.seo-pay-wrapper {
    font-family: var(--font-primary);
    color: var(--body-color);
    /* background: var(--light-bg); */
    min-height: 80vh;
    padding-bottom: 60px;
}

/* Top Bar */
.seo-pay-topbar {
    background: var(--dark);
    padding: 18px 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
}

.seo-pay-topbar img {
    height: 28px;
    opacity: 0.9;
}

.seo-pay-topbar .divider {
    width: 1px;
    height: 20px;
    background: rgba(255,255,255,0.15);
}

.seo-pay-topbar span {
    font-size: 13px;
    color: rgba(255,255,255,0.5);
    font-weight: 500;
}

/* Page Container */
.seo-pay-container {
    max-width: 640px;
    margin: 0 auto;
    padding: 0 24px;
}

/* Progress Bar */
.seo-pay-progress {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0;
    padding: 40px 0 32px;
}

.seo-pay-progress .step {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
}

.seo-pay-progress .dot {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    font-weight: 700;
    transition: all 0.3s ease;
}

.seo-pay-progress .dot.completed {
    background: var(--olive);
    color: #fff;
}

.seo-pay-progress .dot.active {
    background: var(--olive);
    color: #fff;
    box-shadow: 0 0 0 4px var(--olive-glow);
}

.seo-pay-progress .dot.pending {
    background: var(--warm-bg);
    color: var(--muted);
    border: 2px solid var(--border-color);
}

.seo-pay-progress .label {
    font-size: 11.5px;
    font-weight: 600;
    white-space: nowrap;
}

.seo-pay-progress .label.completed { color: var(--olive); }
.seo-pay-progress .label.active { color: var(--olive); }
.seo-pay-progress .label.pending { color: var(--muted); }

.seo-pay-progress .line {
    width: 60px;
    height: 2px;
    margin: 0 8px;
    margin-bottom: 20px;
}

.seo-pay-progress .line.completed { background: var(--olive); }
.seo-pay-progress .line.pending { background: var(--border-color); }

/* Package Card */
.seo-pay-package-card {
    background: var(--card);
    border: 1px solid var(--border-color);
    border-radius: 16px;
    padding: 28px 28px 24px;
    margin-bottom: 28px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
}

.seo-pay-package-card h2 {
    font-size: 22px;
    font-weight: 800;
    color: var(--dark);
    margin: 0 0 4px;
}

.seo-pay-package-card .pkg-desc {
    font-size: 14px;
    color: var(--muted);
    margin: 0;
}

.seo-pay-package-card .pkg-price {
    font-size: 28px;
    font-weight: 800;
    color: var(--dark);
    font-family: var(--font-mono);
    white-space: nowrap;
}

.seo-pay-package-card .pkg-price small {
    display: block;
    font-size: 12px;
    color: var(--muted);
    font-weight: 500;
    font-family: var(--font-primary);
    text-align: right;
}

/* Info Callout */
.seo-pay-callout {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    padding: 18px 22px;
    background: var(--olive-glow);
    border: 1px solid var(--olive-border);
    border-radius: 12px;
    margin-bottom: 28px;
}

.seo-pay-callout .icon {
    flex-shrink: 0;
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: var(--olive);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
}

.seo-pay-callout p {
    font-size: 14px;
    color: var(--dark);
    line-height: 1.6;
    margin: 0;
}

.seo-pay-callout strong { font-weight: 700; }

/* Form Fieldset */
.seo-pay-fieldset {
    border: 1px solid var(--border-color);
    border-radius: 16px;
    padding: 30px 28px 24px;
    margin-bottom: 24px;
    background: var(--card);
    transition: border-color 0.3s ease;
}

.seo-pay-fieldset:focus-within {
    border-color: var(--olive-border);
}

.seo-pay-fieldset legend {
    font-size: 12px;
    font-weight: 700;
    color: var(--olive);
    text-transform: uppercase;
    letter-spacing: 1.4px;
    padding: 0 10px;
}

.seo-pay-fieldset .fieldset-desc {
    font-size: 13.5px;
    color: var(--muted);
    margin-bottom: 20px;
    margin-top: 0;
    line-height: 1.6;
}

.seo-pay-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}

.seo-pay-group {
    display: flex;
    flex-direction: column;
}

.seo-pay-group.full { grid-column: 1 / -1; }

.seo-pay-group label {
    font-size: 13px;
    font-weight: 600;
    color: var(--body-color);
    margin-bottom: 7px;
    display: flex;
    align-items: center;
    gap: 4px;
}

.seo-pay-group label .req {
    color: var(--red);
    font-size: 11px;
}

.seo-pay-group .helper {
    font-size: 11.5px;
    color: var(--muted);
    margin-top: 5px;
    line-height: 1.5;
}

.seo-pay-group input,
.seo-pay-group select {
    width: 100%;
    padding: 12px 16px;
    border-radius: 10px;
    border: 1.5px solid var(--border-color);
    font-size: 14.5px;
    color: var(--dark);
    background: var(--light-bg);
    font-family: var(--font-primary);
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
    outline: none;
}

.seo-pay-group input::placeholder {
    color: #B0B0B4;
}

.seo-pay-group input:focus,
.seo-pay-group select:focus {
    border-color: var(--olive);
    box-shadow: 0 0 0 3px rgba(127, 129, 0, 0.1);
    background: #fff;
}

.seo-pay-group input.error {
    border-color: var(--red);
    box-shadow: 0 0 0 3px rgba(192, 57, 43, 0.08);
}

/* Submit Section */
.seo-pay-submit {
    background: var(--card);
    border: 1px solid var(--border-color);
    border-radius: 16px;
    padding: 36px 28px;
    text-align: center;
    margin-top: 8px;
}

.seo-pay-submit h3 {
    font-size: 20px;
    font-weight: 700;
    color: var(--dark);
    margin: 0 0 8px;
}

.seo-pay-submit p {
    font-size: 14px;
    color: var(--muted);
    margin: 0 auto 28px;
    max-width: 440px;
}

.seo-pay-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 17px 56px;
    border-radius: 12px;
    background: var(--olive);
    color: #fff;
    font-weight: 700;
    font-size: 16.5px;
    font-family: var(--font-primary);
    border: none;
    cursor: pointer;
    transition: all 0.25s ease;
    min-width: 320px;
}

.seo-pay-btn:hover {
    background: var(--olive-light);
    transform: translateY(-1px);
    box-shadow: 0 8px 28px rgba(127, 129, 0, 0.3);
}

.seo-pay-btn:disabled {
    opacity: 0.35;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
    background: var(--muted);
}

.seo-pay-meta {
    font-size: 12.5px;
    color: var(--muted);
    margin-top: 16px;
}

/* Amount Display */
.seo-pay-amount-display {
    background: var(--warm-bg);
    border: 1px solid var(--border-color);
    border-radius: 12px;
    padding: 16px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
}

.seo-pay-amount-display .label-text {
    font-size: 14px;
    font-weight: 600;
    color: var(--body-color);
}

.seo-pay-amount-display .amount-text {
    font-size: 22px;
    font-weight: 800;
    color: var(--dark);
    font-family: var(--font-mono);
}

/* Success/Error States */
.seo-pay-result {
    display: none;
    text-align: center;
    padding: 60px 24px 80px;
}

.seo-pay-result.active { display: block; }

.seo-pay-result .result-icon {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 28px;
    font-size: 36px;
    color: #fff;
}

.seo-pay-result .result-icon.success { background: var(--green); }
.seo-pay-result .result-icon.error { background: var(--red); }

.seo-pay-result h2 {
    font-size: 28px;
    font-weight: 800;
    color: var(--dark);
    margin: 0 0 12px;
}

.seo-pay-result p {
    font-size: 16px;
    color: var(--muted);
    max-width: 520px;
    margin: 0 auto 20px;
    line-height: 1.7;
}

.seo-pay-result .detail-box {
    background: var(--card);
    border: 1px solid var(--border-color);
    border-radius: 16px;
    padding: 24px 28px;
    max-width: 420px;
    margin: 0 auto 28px;
    text-align: left;
}

.seo-pay-result .detail-row {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid var(--border-color);
    font-size: 14px;
}

.seo-pay-result .detail-row:last-child { border-bottom: none; }
.seo-pay-result .detail-row .dl { color: var(--muted); }
.seo-pay-result .detail-row .dv { color: var(--dark); font-weight: 600; }

/* Footer */
.seo-pay-footer {
    padding: 22px 24px;
    border-top: 1px solid var(--border-color);
    text-align: center;
    font-size: 12.5px;
    color: var(--muted);
    margin-top: 40px;
}

.seo-pay-footer a {
    color: var(--olive);
    text-decoration: none;
    font-weight: 500;
}

/* Invalid package state */
.seo-pay-error-state {
    text-align: center;
    padding: 80px 24px;
}

.seo-pay-error-state h2 {
    font-size: 24px;
    font-weight: 700;
    color: var(--dark);
    margin-bottom: 12px;
}

.seo-pay-error-state p {
    color: var(--muted);
    font-size: 15px;
}

.seo-pay-error-state a {
    display: inline-block;
    margin-top: 20px;
    padding: 12px 32px;
    background: var(--olive);
    color: #fff;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 600;
}

/* Responsive */
@media (max-width: 700px) {
    .seo-pay-grid { grid-template-columns: 1fr; }
    .seo-pay-package-card { flex-direction: column; align-items: flex-start; }
    .seo-pay-package-card .pkg-price small { text-align: left; }
    .seo-pay-progress .label { display: none; }
    .seo-pay-progress .line { width: 40px; }
    .seo-pay-btn { min-width: auto; width: 100%; }
}
</style>

<!-- Google Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

<div class="seo-pay-wrapper">

    <!-- Top Bar -->
    <!-- <div class="seo-pay-topbar">
        <img src="https://thrivemattic.com/wp-content/uploads/2026/02/Option-1-Secondary1-1.png" alt="Thrivemattic">
        <div class="divider"></div>
        <span>AI SEO Sprint</span>
    </div> -->

    <div class="seo-pay-container">

        <!-- === FORM STATE === -->
        <div id="seo-pay-form-state">

            <!-- Progress Bar -->
            <div class="seo-pay-progress">
                <div class="step">
                    <div class="dot completed">&#10003;</div>
                    <span class="label completed">Plan Selected</span>
                </div>
                <div class="line completed"></div>
                <div class="step">
                    <div class="dot active">2</div>
                    <span class="label active">Your Details</span>
                </div>
                <div class="line pending"></div>
                <div class="step">
                    <div class="dot pending">3</div>
                    <span class="label pending">Payment</span>
                </div>
                <div class="line pending"></div>
                <div class="step">
                    <div class="dot pending">4</div>
                    <span class="label pending">Sprint Begins</span>
                </div>
            </div>

            <!-- Package Card -->
            <div class="seo-pay-package-card">
                <div>
                    <h2 id="seo-pay-pkg-name">—</h2>
                    <p class="pkg-desc" id="seo-pay-pkg-desc">Loading package details...</p>
                </div>
                <div class="pkg-price">
                    <span id="seo-pay-pkg-price">—</span>
                    <small>one-time</small>
                </div>
            </div>

            <!-- Info Callout -->
            <div class="seo-pay-callout">
                <div class="icon">&#128274;</div>
                <p>
                    <strong>Secure checkout powered by Razorpay.</strong>
                    Fill in your details below and proceed to payment. Your information is encrypted and never shared.
                </p>
            </div>

            <!-- Form -->
            <form id="seo-payment-form">
                <?php wp_nonce_field( 'seo_payment_nonce', 'seo_payment_nonce_field' ); ?>
                <input type="hidden" id="seo-pay-package" name="package" value="">

                <!-- Fieldset: Your Details -->
                <fieldset class="seo-pay-fieldset">
                    <legend>Your Details</legend>
                    <p class="fieldset-desc">We need this to process your payment and deliver your SEO sprint results.</p>
                    <div class="seo-pay-grid">
                        <div class="seo-pay-group full">
                            <label>Full Name <span class="req">*</span></label>
                            <input type="text" id="seo-pay-name" name="name" placeholder="Your full name" required minlength="2" pattern="[A-Za-z .,'-]{2,100}">
                        </div>
                        <div class="seo-pay-group">
                            <label>Email Address <span class="req">*</span></label>
                            <input type="email" id="seo-pay-email" name="email" placeholder="you@company.com" required>
                            <span class="helper">Report and invoice will be sent here.</span>
                        </div>
                        <div class="seo-pay-group">
                            <label>Phone <span class="req">*</span></label>
                            <input type="tel" id="seo-pay-phone" name="phone" placeholder="+91 XXXXX XXXXX" required minlength="10" maxlength="15" pattern="[+]?[0-9 -]{10,15}">
                            <span class="helper">For delivery notification only.</span>
                        </div>
                        <div class="seo-pay-group full">
                            <label>Company / Business Name</label>
                            <input type="text" id="seo-pay-company" name="company" placeholder="Your company name (optional)" maxlength="200">
                        </div>
                    </div>
                </fieldset>

                <!-- Amount Display -->
                <div class="seo-pay-amount-display">
                    <span class="label-text">Total Amount</span>
                    <span class="amount-text" id="seo-pay-total">&#8377;0</span>
                </div>

                <!-- Submit -->
                <div class="seo-pay-submit">
                    <h3>Complete Your Payment</h3>
                    <p>Click below to securely pay via Razorpay. You'll receive instant confirmation.</p>
                    <button type="submit" class="seo-pay-btn" id="seo-pay-submit-btn">
                        Pay &amp; Start My SEO Sprint &#8594;
                    </button>
                    <p class="seo-pay-meta">
                        Payments secured by Razorpay &nbsp;&bull;&nbsp;
                        <a href="/pricing-policy/" style="color: var(--olive);">Pricing Policy</a> &nbsp;&bull;&nbsp;
                        <a href="/refund-policy/" style="color: var(--olive);">Refund Policy</a>
                    </p>
                </div>
            </form>
        </div>

        <!-- === SUCCESS STATE === -->
        <div class="seo-pay-result" id="seo-pay-success">
            <div class="result-icon success">&#10003;</div>
            <h2>Payment Successful!</h2>
            <p>Thank you for your purchase. You'll receive a confirmation email shortly with next steps.</p>
            <div class="detail-box">
                <div class="detail-row">
                    <span class="dl">Package</span>
                    <span class="dv" id="success-package">—</span>
                </div>
                <div class="detail-row">
                    <span class="dl">Amount</span>
                    <span class="dv" id="success-amount">—</span>
                </div>
                <div class="detail-row">
                    <span class="dl">Payment ID</span>
                    <span class="dv" id="success-payment-id">—</span>
                </div>
                <div class="detail-row">
                    <span class="dl">Email</span>
                    <span class="dv" id="success-email">—</span>
                </div>
            </div>
            <a href="<?php echo esc_url( home_url( '/seo-sprint-pack/' ) ); ?>" class="seo-pay-btn" style="text-decoration:none;">
                Back to SEO Packages
            </a>
        </div>

        <!-- === ERROR STATE === -->
        <div class="seo-pay-result" id="seo-pay-error">
            <div class="result-icon error">&#10007;</div>
            <h2>Payment Failed</h2>
            <p id="seo-pay-error-msg">Something went wrong with your payment. Please try again or contact support.</p>
            <button class="seo-pay-btn" onclick="location.reload();">Try Again</button>
        </div>

        <!-- === INVALID PACKAGE STATE === -->
        <div class="seo-pay-error-state" id="seo-pay-invalid" style="display:none;">
            <h2>Invalid Package</h2>
            <p>No valid package was selected. Please go back and choose a package.</p>
            <a href="<?php echo esc_url( home_url( '/seo-sprint-pack/' ) ); ?>">View SEO Packages</a>
        </div>

    </div><!-- /.seo-pay-container -->

    <!-- Footer -->
    <!-- <div class="seo-pay-footer">
        Powered by <a href="https://thrivemattic.com">Thrivemattic</a>'s AI Marketing Systems &nbsp;&bull;&nbsp;
        <a href="mailto:hello@thrivemattic.com">hello@thrivemattic.com</a>
    </div> -->

</div><!-- /.seo-pay-wrapper -->

<?php get_footer(); ?>
