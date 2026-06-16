<?php
/**
 * Template Name: SEO Sprint Intake Form
 *
 * Post-payment intake form for SEO Sprint customers.
 * Pre-fills name/email from payment DB record.
 *
 * @package GeneratePress_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header(); ?>

<!-- Google Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

<style>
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
.si-wrap * { box-sizing: border-box; }
.si-wrap {
    font-family: var(--font-primary);
    color: var(--body-color);
    /* background: var(--light-bg); */
    min-height: 80vh;
    line-height: 1.65;
    font-size: 16px;
}

/* Top Bar */
.si-topbar {
    background: var(--dark);
    padding: 18px 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
}
.si-topbar img { height: 28px; opacity: 0.9; }
.si-topbar .divider { width: 1px; height: 20px; background: rgba(255,255,255,0.15); }
.si-topbar span { font-size: 13px; color: rgba(255,255,255,0.5); font-weight: 500; }

/* Container */
.si-container { max-width: 820px; margin: 0 auto; padding: 0 24px; }

/* Progress */
.si-progress {
    display: flex; align-items: center; justify-content: center;
    padding: 40px 0 32px; gap: 0;
}
.si-progress .step { display: flex; flex-direction: column; align-items: center; gap: 8px; }
.si-progress .dot {
    width: 36px; height: 36px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 13px; font-weight: 700;
}
.si-progress .dot.completed { background: var(--olive); color: #fff; }
.si-progress .dot.active { background: var(--olive); color: #fff; box-shadow: 0 0 0 4px var(--olive-glow); }
.si-progress .dot.pending { background: var(--warm-bg); color: var(--muted); border: 2px solid var(--border-color); }
.si-progress .lbl { font-size: 11.5px; font-weight: 600; white-space: nowrap; }
.si-progress .lbl.completed, .si-progress .lbl.active { color: var(--olive); }
.si-progress .lbl.pending { color: var(--muted); }
.si-progress .line { width: 60px; height: 2px; margin: 0 8px; margin-bottom: 20px; }
.si-progress .line.completed { background: var(--olive); }
.si-progress .line.pending { background: var(--border-color); }

/* Order Card */
.si-order-card {
    background: var(--card); border: 1px solid var(--border-color); border-radius: 16px;
    padding: 24px 28px; margin-bottom: 24px;
    display: flex; justify-content: space-between; align-items: center; gap: 20px; flex-wrap: wrap;
}
.si-order-card h2 { font-size: 22px; font-weight: 800; color: var(--dark); margin: 0 0 4px; }
.si-order-card p { font-size: 14px; color: var(--muted); margin: 0; }
.si-order-card .pay-id { font-size: 12px; color: var(--olive); font-family: var(--font-mono); font-weight: 500; }
.si-order-card .status-badge {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 6px 14px; border-radius: 100px;
    background: rgba(39,174,96,0.1); color: var(--green);
    font-size: 12.5px; font-weight: 600;
}
.si-order-card .status-badge::before {
    content: ''; width: 7px; height: 7px; border-radius: 50%; background: var(--green);
}

/* Info Callout */
.si-callout {
    display: flex; align-items: flex-start; gap: 14px;
    padding: 18px 22px; background: var(--olive-glow);
    border: 1px solid var(--olive-border); border-radius: 12px; margin-bottom: 32px;
}
.si-callout .icon {
    flex-shrink: 0; width: 32px; height: 32px; border-radius: 8px;
    background: var(--olive); color: #fff;
    display: flex; align-items: center; justify-content: center; font-size: 16px;
}
.si-callout p { font-size: 14px; color: var(--dark); line-height: 1.6; margin: 0; }
.si-callout strong { font-weight: 700; }

/* Fieldset */
.si-fieldset {
    border: 1px solid var(--border-color); border-radius: 16px;
    padding: 30px 28px 24px; margin-bottom: 24px;
    background: var(--card); transition: border-color 0.3s ease;
}
.si-fieldset:focus-within { border-color: var(--olive-border); }
.si-fieldset legend {
    font-size: 12px; font-weight: 700; color: var(--olive);
    text-transform: uppercase; letter-spacing: 1.4px; padding: 0 10px;
}
.si-fieldset .fs-desc {
    font-size: 13.5px; color: var(--muted); margin-bottom: 20px; margin-top: 0; line-height: 1.6;
}

/* Grid */
.si-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
.si-grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 14px; }

/* Form Group */
.si-group { display: flex; flex-direction: column; }
.si-group.full { grid-column: 1 / -1; }
.si-group label {
    font-size: 13px; font-weight: 600; color: var(--body-color);
    margin-bottom: 7px; display: flex; align-items: center; gap: 4px;
}
.si-group label .req { color: var(--red); font-size: 11px; }
.si-group .helper { font-size: 11.5px; color: var(--muted); margin-top: 5px; line-height: 1.5; }

.si-group input, .si-group select, .si-group textarea {
    width: 100%; padding: 12px 16px; border-radius: 10px;
    border: 1.5px solid var(--border-color); font-size: 14.5px;
    color: var(--dark); background: var(--light-bg);
    font-family: var(--font-primary);
    transition: border-color 0.2s ease, box-shadow 0.2s ease; outline: none;
}
.si-group input::placeholder, .si-group textarea::placeholder { color: #B0B0B4; }
.si-group input:focus, .si-group select:focus, .si-group textarea:focus {
    border-color: var(--olive); box-shadow: 0 0 0 3px rgba(127,129,0,0.1); background: #fff;
}
.si-group input.error, .si-group textarea.error, .si-group select.error {
    border-color: var(--red); box-shadow: 0 0 0 3px rgba(192,57,43,0.08);
}
.si-group input[readonly] { background: var(--warm-bg); color: var(--muted); cursor: not-allowed; }
.si-group textarea { resize: vertical; min-height: 88px; }
.char-count { font-size: 11px; color: var(--muted); text-align: right; margin-top: 4px; }

/* URL list for competitors */
.si-url-list { display: flex; flex-direction: column; gap: 10px; margin-top: 8px; }
.si-url-row { display: flex; align-items: center; gap: 10px; }
.si-url-row input { flex: 1; }
.si-url-row .url-label { font-size: 12px; color: var(--muted); font-weight: 600; width: 24px; text-align: center; flex-shrink: 0; }
.si-add-url {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 8px 16px; border-radius: 8px; border: 1px dashed var(--olive-border);
    background: transparent; color: var(--olive); font-size: 13px; font-weight: 600;
    cursor: pointer; font-family: var(--font-primary); margin-top: 10px;
}
.si-add-url:hover { background: var(--olive-glow); }

/* Submit */
.si-submit {
    background: var(--card); border: 1px solid var(--border-color);
    border-radius: 16px; padding: 36px 28px; text-align: center;
}
.si-submit h3 { font-size: 20px; font-weight: 700; color: var(--dark); margin: 0 0 8px; }
.si-submit p { font-size: 14px; color: var(--muted); margin: 0 auto 28px; max-width: 440px; }
.si-btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 8px;
    padding: 17px 56px; border-radius: 12px; background: var(--olive); color: #fff;
    font-weight: 700; font-size: 16.5px; font-family: var(--font-primary);
    border: none; cursor: pointer; transition: all 0.25s ease; min-width: 320px;
}
.si-btn:hover { background: var(--olive-light); transform: translateY(-1px); box-shadow: 0 8px 28px rgba(127,129,0,0.3); }
.si-btn:disabled { opacity: 0.35; cursor: not-allowed; transform: none; box-shadow: none; background: var(--muted); }
.si-meta { font-size: 12.5px; color: var(--muted); margin-top: 16px; }

/* Confirmation */
.si-confirm { display: none; padding: 60px 24px 80px; text-align: center; }
.si-confirm.active { display: block; }
.si-confirm .ci { width: 80px; height: 80px; border-radius: 50%; background: var(--olive); display: flex; align-items: center; justify-content: center; margin: 0 auto 28px; font-size: 36px; color: #fff; }
.si-confirm h1 { font-size: 28px; font-weight: 800; color: var(--dark); margin-bottom: 12px; }
.si-confirm .sub { font-size: 16px; color: var(--muted); max-width: 520px; margin: 0 auto 40px; line-height: 1.7; }
.si-confirm-details {
    background: var(--card); border: 1px solid var(--border-color); border-radius: 16px;
    padding: 32px 36px; max-width: 480px; margin: 0 auto 36px; text-align: left;
}
.si-confirm-details .cd-title { font-size: 12px; font-weight: 700; color: var(--olive); text-transform: uppercase; letter-spacing: 1.5px; margin-bottom: 18px; }
.si-confirm-details .cd-row { display: flex; justify-content: space-between; padding: 11px 0; border-bottom: 1px solid var(--border-color); font-size: 14px; }
.si-confirm-details .cd-row:last-child { border-bottom: none; }
.si-confirm-details .cd-row .cdl { color: var(--muted); }
.si-confirm-details .cd-row .cdv { color: var(--dark); font-weight: 600; }
.si-confirm-next {
    background: var(--olive-glow); border: 1px solid var(--olive-border);
    border-radius: 12px; padding: 20px 28px; max-width: 480px; margin: 0 auto;
}
.si-confirm-next p { font-size: 14px; color: var(--dark); line-height: 1.65; margin: 0; }
.si-confirm-next strong { font-weight: 700; }

/* Invalid / Loading / Already submitted */
.si-state-msg { text-align: center; padding: 80px 24px; }
.si-state-msg h2 { font-size: 24px; font-weight: 700; color: var(--dark); margin-bottom: 12px; }
.si-state-msg p { color: var(--muted); font-size: 15px; margin: 0; }
.si-state-msg a {
    display: inline-block; margin-top: 20px; padding: 12px 32px;
    background: var(--olive); color: #fff; border-radius: 10px;
    text-decoration: none; font-weight: 600;
}

/* Footer */
.si-footer {
    padding: 22px 24px; border-top: 1px solid var(--border-color);
    text-align: center; font-size: 12.5px; color: var(--muted); margin-top: 40px;
}
.si-footer a { color: var(--olive); text-decoration: none; font-weight: 500; }

/* Responsive */
@media (max-width: 700px) {
    .si-grid, .si-grid-3 { grid-template-columns: 1fr; }
    .si-order-card { flex-direction: column; align-items: flex-start; }
    .si-progress .lbl { display: none; }
    .si-progress .line { width: 40px; }
    .si-btn { min-width: auto; width: 100%; }
}
</style>

<div class="si-wrap">

<!-- Top Bar -->
<!-- <div class="si-topbar">
    <img src="https://thrivemattic.com/wp-content/uploads/2026/02/Option-1-Secondary1-1.png" alt="Thrivemattic">
    <div class="divider"></div>
    <span>AI SEO Sprint</span>
</div> -->

<div class="si-container">

    <!-- Loading State -->
    <div class="si-state-msg" id="si-loading">
        <h2>Loading your order...</h2>
        <p>Please wait while we fetch your payment details.</p>
    </div>

    <!-- Invalid State -->
    <div class="si-state-msg" id="si-invalid" style="display:none;">
        <h2>Invalid or Expired Link</h2>
        <p>We couldn't find a completed payment matching this link. Please check your email for the correct link or contact support.</p>
        <a href="<?php echo esc_url( home_url( '/geo-seo-audit/seo-sprint-pack/' ) ); ?>">View SEO Packages</a>
    </div>

    <!-- Already Submitted State -->
    <div class="si-state-msg" id="si-already" style="display:none;">
        <h2>Already Submitted</h2>
        <p>The intake form for this payment has already been submitted. Our team is working on your deliverables.</p>
        <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Go to Homepage</a>
    </div>

    <!-- === FORM STATE === -->
    <div id="si-form-state" style="display:none;">

        <!-- Progress -->
        <div class="si-progress">
            <div class="step"><div class="dot completed">&#10003;</div><span class="lbl completed">Plan Selected</span></div>
            <div class="line completed"></div>
            <div class="step"><div class="dot completed">&#10003;</div><span class="lbl completed">Payment</span></div>
            <div class="line completed"></div>
            <div class="step"><div class="dot active">3</div><span class="lbl active">Your Details</span></div>
            <div class="line pending"></div>
            <div class="step"><div class="dot pending">4</div><span class="lbl pending">Sprint Begins</span></div>
        </div>

        <!-- Order Card -->
        <div class="si-order-card">
            <div>
                <h2 id="si-pkg-name">—</h2>
                <p>One last step — tell us about your business so our AI can get to work.</p>
                <span class="pay-id" id="si-pay-id">—</span>
            </div>
            <div><div class="status-badge">Payment Confirmed</div></div>
        </div>

        <!-- Callout -->
        <div class="si-callout">
            <div class="icon">&#9201;</div>
            <p>
                <strong>This takes about 7–8 minutes.</strong> The more detail you provide, the better your deliverables will be.
                Fields marked with <span style="color:var(--red);">*</span> are required — everything else helps our AI generate more relevant, specific content.
            </p>
        </div>

        <!-- THE FORM -->
        <form id="si-intake-form">
            <input type="hidden" id="si-payment-id" name="payment_id" value="">
            <input type="hidden" id="si-order-id" name="order_id" value="">
            <input type="hidden" id="si-package" name="selected_package" value="">
            <input type="hidden" id="si-name" name="name" value="">
            <input type="hidden" id="si-email-h" name="email" value="">
            <input type="hidden" id="si-phone-h" name="phone" value="">
            <input type="hidden" id="si-company-h" name="company" value="">

            <!-- ====== FIELDSET 1: YOUR WEBSITE ====== -->
            <fieldset class="si-fieldset">
                <legend>Your Website</legend>
                <p class="fs-desc">We'll crawl this URL to analyze your technical SEO, page structure, and current content.</p>
                <div class="si-grid">
                    <div class="si-group full">
                        <label>Website URL <span class="req">*</span></label>
                        <input type="url" id="f-website" placeholder="https://yoursite.com" required minlength="5">
                        <span class="helper">Enter your homepage URL. We'll discover and analyze all linked pages automatically.</span>
                    </div>
                    <div class="si-group">
                        <label>CMS Platform</label>
                        <select id="f-cms">
                            <option value="">Select your CMS...</option>
                            <option value="wordpress">WordPress</option>
                            <option value="wix">Wix</option>
                            <option value="shopify">Shopify</option>
                            <option value="squarespace">Squarespace</option>
                            <option value="webflow">Webflow</option>
                            <option value="custom">Custom / Other</option>
                            <option value="unknown">Not sure</option>
                        </select>
                        <span class="helper">Helps us tailor technical recommendations to your platform.</span>
                    </div>
                    <div class="si-group">
                        <label>Google Search Console Access</label>
                        <select id="f-gsc">
                            <option value="no">No / Not sure</option>
                            <option value="yes">Yes, I can grant access</option>
                            <option value="share">I'll share a report</option>
                        </select>
                        <span class="helper">Optional. Improves keyword accuracy if available.</span>
                    </div>
                </div>
            </fieldset>

            <!-- ====== FIELDSET 2: YOUR BUSINESS ====== -->
            <fieldset class="si-fieldset">
                <legend>Your Business</legend>
                <p class="fs-desc">This context helps our AI understand your market, write relevant content, and target the right audience.</p>
                <div class="si-grid">
                    <div class="si-group">
                        <label>Business Name <span class="req">*</span></label>
                        <input type="text" id="f-business" placeholder="Your Business Name" required minlength="2" maxlength="200">
                    </div>
                    <div class="si-group">
                        <label>Industry <span class="req">*</span></label>
                        <select id="f-industry" required>
                            <option value="">Select industry...</option>
                            <option value="tour-travel">Tour &amp; Travel</option>
                            <option value="education">Education / University</option>
                            <option value="it-services">IT Services / MSP</option>
                            <option value="healthcare">Healthcare / Wellness</option>
                            <option value="ecommerce">E-commerce / Retail</option>
                            <option value="real-estate">Real Estate</option>
                            <option value="saas">SaaS / Technology</option>
                            <option value="professional-services">Professional Services</option>
                            <option value="manufacturing">Manufacturing / Industrial</option>
                            <option value="life-sciences">Life Sciences / Pharma</option>
                            <option value="finance">Finance / Insurance</option>
                            <option value="nonprofit">Non-Profit</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="si-group full">
                        <label>Primary Service or Product to Focus On <span class="req">*</span></label>
                        <input type="text" id="f-service" placeholder="e.g., cloud managed services, MBA admissions, organic skincare products" required minlength="3" maxlength="300">
                        <span class="helper">This becomes the core focus of your keyword research and content strategy.</span>
                    </div>
                    <div class="si-group full">
                        <label>Business Description</label>
                        <textarea id="f-description" placeholder="What does your business do? Who are your ideal customers? What makes you different from competitors?" maxlength="400"></textarea>
                        <div class="char-count"><span id="desc-count">0</span>/400</div>
                    </div>
                    <div class="si-group full">
                        <label>Key Differentiators / USPs <span class="req">*</span></label>
                        <textarea id="f-usps" placeholder="What makes you different from competitors? List 2-3 things." maxlength="400" required></textarea>
                        <span class="helper">Specific claims beat generic ones — numbers, years, awards, unique processes.</span>
                        <div class="char-count"><span id="usps-count">0</span>/400</div>
                    </div>
                    <div class="si-group">
                        <label>Brand Name (as you want it written)</label>
                        <input type="text" id="f-brandname" placeholder="e.g., CloudFirst IT, Greenleaf Academy">
                        <span class="helper">How should we refer to your business in content?</span>
                    </div>
                    <div class="si-group">
                        <label>Do you have an existing blog?</label>
                        <select id="f-existing-blog">
                            <option value="no">No existing blog</option>
                            <option value="few">Yes, a few posts (under 10)</option>
                            <option value="active">Yes, active blog (10+)</option>
                            <option value="url">Yes — I'll provide URL below</option>
                        </select>
                        <span class="helper">Helps us avoid overlapping content.</span>
                    </div>
                </div>
            </fieldset>

            <!-- ====== FIELDSET 3: BUSINESS CONTACT & LOCATION ====== -->
            <fieldset class="si-fieldset">
                <legend>Business Contact &amp; Location</legend>
                <p class="fs-desc">Used to generate accurate Schema markup (JSON-LD) and local SEO signals.</p>
                <div class="si-grid">
                    <div class="si-group full">
                        <label>Business Address</label>
                        <input type="text" id="f-address" placeholder="e.g., 42 MG Road, Bengaluru, Karnataka 560001">
                        <span class="helper">Full address for LocalBusiness schema. Leave blank if online-only.</span>
                    </div>
                    <div class="si-group">
                        <label>Business Phone</label>
                        <input type="tel" id="f-biz-phone" placeholder="+91 XXXXX XXXXX" maxlength="15" pattern="[+]?[0-9 -]{10,15}">
                    </div>
                    <div class="si-group">
                        <label>Business Email (public-facing)</label>
                        <input type="email" id="f-biz-email" placeholder="info@yourbusiness.com">
                    </div>
                    <div class="si-group">
                        <label>Business Hours</label>
                        <select id="f-hours">
                            <option value="">Select...</option>
                            <option value="24-7">24/7</option>
                            <option value="mon-fri-9-6">Mon–Fri, 9 AM – 6 PM</option>
                            <option value="mon-sat-9-6">Mon–Sat, 9 AM – 6 PM</option>
                            <option value="mon-sat-10-7">Mon–Sat, 10 AM – 7 PM</option>
                            <option value="all-days-9-6">All days, 9 AM – 6 PM</option>
                            <option value="custom">Custom (specify in notes)</option>
                        </select>
                    </div>
                    <div class="si-group">
                        <label>Google Business Profile URL</label>
                        <input type="url" id="f-gbp" placeholder="https://g.co/kgs/xxxxxxx">
                        <span class="helper">Required for Launch Kit's GBP optimization guide.</span>
                    </div>
                </div>
            </fieldset>

            <!-- ====== FIELDSET 4: TARGET KEYWORDS ====== -->
            <fieldset class="si-fieldset">
                <legend>Target Keywords</legend>
                <p class="fs-desc">Seed keywords for our research. We'll expand these into 100+ keyword clusters.</p>
                <div class="si-grid">
                    <div class="si-group full">
                        <label>Primary Keyword <span class="req">*</span></label>
                        <input type="text" id="f-kw1" placeholder="e.g., managed IT services for small business" required minlength="2" maxlength="300">
                        <span class="helper">The one search term you'd most want to rank #1 for.</span>
                    </div>
                    <div class="si-group"><label>Keyword 2</label><input type="text" id="f-kw2" placeholder="e.g., best MBA colleges in Bangalore"></div>
                    <div class="si-group"><label>Keyword 3</label><input type="text" id="f-kw3" placeholder="e.g., cybersecurity services for healthcare"></div>
                    <div class="si-group"><label>Keyword 4</label><input type="text" id="f-kw4" placeholder="e.g., cloud migration cost for SMBs"></div>
                    <div class="si-group"><label>Keyword 5</label><input type="text" id="f-kw5" placeholder="e.g., IT support company near me"></div>
                </div>
            </fieldset>

            <!-- ====== FIELDSET 5: GEOGRAPHY ====== -->
            <fieldset class="si-fieldset">
                <legend>Target Geography</legend>
                <p class="fs-desc">Where are your customers? We use this for city-specific landing pages and location-based keywords.</p>
                <div class="si-grid">
                    <div class="si-group full">
                        <label>Primary Location / City <span class="req">*</span></label>
                        <input type="text" id="f-geo-primary" placeholder="e.g., Bengaluru, Mumbai" required minlength="2" maxlength="200">
                        <span class="helper">The main city or region you want to target.</span>
                    </div>
                    <div class="si-group full">
                        <label>Additional Locations (for landing pages)</label>
                        <input type="text" id="f-geo-secondary" placeholder="e.g., Mumbai, Bangalore, Kolkata — comma separated">
                        <span class="helper">Sprint Pack includes 3 locations, Launch Kit includes 5.</span>
                    </div>
                    <div class="si-group">
                        <label>Target Country</label>
                        <select id="f-country">
                            <option value="india">India</option>
                            <option value="us">United States</option>
                            <option value="uk">United Kingdom</option>
                            <option value="australia">Australia</option>
                            <option value="canada">Canada</option>
                            <option value="uae">UAE</option>
                            <option value="singapore">Singapore</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="si-group">
                        <label>Target Language</label>
                        <select id="f-language">
                            <option value="english">English</option>
                            <option value="hindi">Hindi</option>
                            <option value="bilingual">Bilingual (English + Hindi)</option>
                        </select>
                    </div>
                </div>
            </fieldset>

            <!-- ====== FIELDSET 6: COMPETITORS ====== -->
            <fieldset class="si-fieldset">
                <legend>Competitors (Optional)</legend>
                <p class="fs-desc">Know who you're competing against? If blank, our AI identifies top competitors automatically.</p>
                <div class="si-url-list" id="competitor-list">
                    <div class="si-url-row"><span class="url-label">1</span><input type="url" placeholder="https://competitor-one.com" class="competitor-url"></div>
                    <div class="si-url-row"><span class="url-label">2</span><input type="url" placeholder="https://competitor-two.com" class="competitor-url"></div>
                    <div class="si-url-row"><span class="url-label">3</span><input type="url" placeholder="https://competitor-three.com" class="competitor-url"></div>
                </div>
                <button type="button" class="si-add-url" id="add-competitor-btn">+ Add another competitor</button>
            </fieldset>

            <!-- ====== FIELDSET 7: SERVICES ====== -->
            <fieldset class="si-fieldset">
                <legend>Your Services &amp; Offerings</legend>
                <p class="fs-desc">List your services or product lines. We weave these into content and landing pages.</p>
                <div class="si-grid">
                    <div class="si-group full">
                        <label>Key Services or Packages</label>
                        <textarea id="f-services-list" placeholder="List your main services — one per line." maxlength="600"></textarea>
                        <span class="helper">Include pricing if comfortable — helps write conversion-focused content.</span>
                        <div class="char-count"><span id="services-count">0</span>/600</div>
                    </div>
                </div>
            </fieldset>

            <!-- ====== FIELDSET 8: CONTENT PREFERENCES ====== -->
            <fieldset class="si-fieldset">
                <legend>Content Preferences</legend>
                <p class="fs-desc">Help us match your brand voice and write for your actual audience.</p>
                <div class="si-grid">
                    <div class="si-group">
                        <label>Preferred Tone of Content</label>
                        <select id="f-tone">
                            <option value="professional">Professional &amp; Authoritative</option>
                            <option value="friendly">Friendly &amp; Conversational</option>
                            <option value="formal">Formal &amp; Technical</option>
                            <option value="inspirational">Inspirational &amp; Emotional</option>
                            <option value="no-preference">No preference</option>
                        </select>
                    </div>
                    <div class="si-group">
                        <label>Target Audience</label>
                        <select id="f-audience">
                            <option value="">Select...</option>
                            <option value="consumers">Consumers (B2C)</option>
                            <option value="businesses">Businesses (B2B)</option>
                            <option value="both">Both B2B and B2C</option>
                            <option value="students">Students / Prospective Students</option>
                            <option value="patients">Patients / Healthcare Consumers</option>
                        </select>
                    </div>
                    <div class="si-group full">
                        <label>Social Media Profiles</label>
                        <input type="text" id="f-socials" placeholder="e.g., instagram.com/yourbrand, facebook.com/yourbrand — comma separated">
                        <span class="helper">Used in schema markup and cross-linking recommendations.</span>
                    </div>
                    <div class="si-group full">
                        <label>Specific Topics or Pages You Want Created</label>
                        <textarea id="f-topics" placeholder="Leave blank and we'll recommend topics based on keyword research." maxlength="600"></textarea>
                        <div class="char-count"><span id="topics-count">0</span>/600</div>
                    </div>
                </div>
            </fieldset>

            <!-- ====== FIELDSET 9: DELIVERY ====== -->
            <fieldset class="si-fieldset">
                <legend>Delivery Details</legend>
                <div class="si-grid">
                    <div class="si-group">
                        <label>Delivery Email <span class="req">*</span></label>
                        <input type="email" id="f-del-email" placeholder="you@company.com" required maxlength="200">
                        <span class="helper">Report and content files will be delivered here.</span>
                    </div>
                    <div class="si-group">
                        <label>Phone (WhatsApp preferred)</label>
                        <input type="tel" id="f-del-phone" placeholder="+91 XXXXX XXXXX" maxlength="15" pattern="[+]?[0-9 -]{10,15}">
                        <span class="helper">For delivery notification only.</span>
                    </div>
                    <div class="si-group full">
                        <label>Anything Else We Should Know?</label>
                        <textarea id="f-notes" placeholder="Deadlines, seasonal context, specific pages to prioritize, existing SEO work..." maxlength="500"></textarea>
                        <div class="char-count"><span id="notes-count">0</span>/500</div>
                    </div>
                </div>
            </fieldset>

            <!-- ====== SUBMIT ====== -->
            <div class="si-submit">
                <h3>Ready to Launch Your SEO Sprint</h3>
                <p>Once you submit, our AI systems begin analyzing your website and generating your deliverables immediately.</p>
                <button type="submit" class="si-btn" id="si-submit-btn">
                    Submit &amp; Start My SEO Sprint &#8594;
                </button>
                <p class="si-meta">Expected delivery: <strong id="si-delivery-time">48 hours</strong> to your inbox</p>
            </div>
        </form>
    </div>

    <!-- === CONFIRMATION STATE === -->
    <div class="si-confirm" id="si-confirm-state">
        <div class="ci">&#10003;</div>
        <h1>Your SEO Sprint Has Begun</h1>
        <p class="sub">Our AI systems are now crawling your website, researching keywords, analyzing competitors, and generating your content.</p>
        <div class="si-confirm-details">
            <div class="cd-title">Order Summary</div>
            <div class="cd-row"><span class="cdl">Plan</span><span class="cdv" id="c-plan">—</span></div>
            <div class="cd-row"><span class="cdl">Website</span><span class="cdv" id="c-website">—</span></div>
            <div class="cd-row"><span class="cdl">Primary Keyword</span><span class="cdv" id="c-keyword">—</span></div>
            <div class="cd-row"><span class="cdl">Delivery to</span><span class="cdv" id="c-email">—</span></div>
            <div class="cd-row"><span class="cdl">Expected delivery</span><span class="cdv" id="c-delivery">—</span></div>
        </div>
        <div class="si-confirm-next">
            <p>
                <strong>What happens next:</strong> You'll receive a confirmation email shortly.
                Your complete branded report and content files will be delivered within the stated timeframe.
                Questions? Reach us at <a href="mailto:hello@thrivemattic.com" style="color:var(--olive);font-weight:600;">hello@thrivemattic.com</a>
            </p>
        </div>
    </div>

</div><!-- /.si-container -->

<!-- <div class="si-footer">
    Powered by <a href="https://thrivemattic.com">Thrivemattic</a>'s AI Marketing Systems &nbsp;&bull;&nbsp;
    <a href="mailto:hello@thrivemattic.com">hello@thrivemattic.com</a>
</div> -->

</div><!-- /.si-wrap -->

<?php get_footer(); ?>
