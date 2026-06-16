<?php
/**
 * Custom Footer Template — Thrivemattic v2
 * Brand: charcoal #1c2529 · olive #808000 · cream #faf7f2
 *
 * @package GeneratePress Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<footer class="tmf-footer" role="contentinfo" aria-label="Site footer" style="margin-top: 80px;">

	<!-- ── Full-width outer ── -->
	<div class="tmf-outer">
		<div class="tmf-inner">

			<!-- ─── TOP ROW: Logo + Social ─────────────────── -->
			<div class="tmf-top-row">

				<!-- Logo -->
				<div class="tmf-logo">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Thrivemattic — Home">
						<img
							src="/wp-content/uploads/2026/02/Option-1-Secondary1-1.png"
							alt="Thrivemattic"
							width="180"
							height="auto"
							loading="lazy"
						>
					</a>
				</div>

				<!-- Social icons -->
				<div class="tmf-social" aria-label="Social media links">
					<a href="https://www.linkedin.com/company/thrivemattic/" target="_blank" rel="noopener noreferrer" aria-label="Thrivemattic on LinkedIn">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
							<path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.064 2.064 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/>
						</svg>
					</a>
					<a href="https://x.com/thrivemattic" target="_blank" rel="noopener noreferrer" aria-label="Thrivemattic on X (Twitter)">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
							<path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-4.714-6.231-5.401 6.231H2.748l7.73-8.835L1.254 2.25H8.08l4.259 5.631 5.905-5.631zm-1.161 17.52h1.833L7.084 4.126H5.117L17.083 19.77z"/>
						</svg>
					</a>
					<a href="https://www.instagram.com/thrivemattic/" target="_blank" rel="noopener noreferrer" aria-label="Thrivemattic on Instagram">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
							<path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/>
						</svg>
					</a>
				</div>

			</div><!-- .tmf-top-row -->

			<!-- ─── DIVIDER ─────────────────────────────────── -->
			<div class="tmf-divider" aria-hidden="true"></div>

			<!-- ─── 4-COLUMN GRID ────────────────────────────── -->
			<div class="tmf-columns">

				<!-- Col 1: Education -->
				<div class="tmf-col">
					<h6 class="tmf-col-title" style="color: #fff !important;margin-bottom: 1rem !important;">Solutions</h6>
					<ul class="tmf-links">
						<li><a href="/marketing-communication-strategy/">Marketing Communication</a></li>
						<li><a href="/ai-marketing-automation/">AI Marketing Automation</a></li>
						<li><a href="/digital-campaign-management/">Digital Campaign Management</a></li>
						<li><a href="/website-optimisation/">Website Optimisation</a></li>
					</ul>
				</div>

				<!-- Col 2: Services -->
				<div class="tmf-col">
					<h6 class="tmf-col-title" style="color: #fff !important;margin-bottom: 1rem !important;">AI-Powered Services</h6>
					<ul class="tmf-links">
						<li><a href="/geo-seo-audit/">GEO / AEO Audit</a></li>
						<li><a href="/geo-seo-audit/seo-sprint-pack/">SEO Sprints</a></li>
						<li><a href="/ai-content-engine/">AI Content Engine</a></li>
					</ul>
				</div>

				<!-- Col 3: Resources -->
				<div class="tmf-col">
					<h6 class="tmf-col-title" style="color: #fff !important;margin-bottom: 1rem !important;">Resources</h6>
					<ul class="tmf-links">
						<li><a href="https://marketingskills.directory/" target="_blank" rel="noopener noreferrer">AI Skills for Marketing</a></li>
						<li><a href="/tm-research/">Market Intelligence</a></li>
						<li><a href="/ai-tools/automated-ga4-reports/">GA4 Reports</a></li>
						<li><a href="https://bit.ly/3WX6t1X" target="_blank" rel="noopener noreferrer">Newsletter</a></li>
					</ul>
				</div>

				<!-- Col 4: Company -->
				<div class="tmf-col">
					<h6 class="tmf-col-title" style="color: #fff !important;margin-bottom: 1rem !important;">Company</h6>
					<ul class="tmf-links">
						<li><a href="/about/">About</a></li>
						<li><a href="/contact/">Contact</a></li>
					</ul>
				</div>

			</div><!-- .tmf-columns -->

			<!-- ─── INDUSTRIES ROW ───────────────────────────── -->
			<div class="tmf-industries">
				<span class="tmf-industries-label">Industries</span>
				<a href="/ai-marketing-services-for-education/">Education</a>
				<span class="tmf-sep" aria-hidden="true">·</span>
				<a href="/ai-marketing-for-it-services-msp/">IT Services</a>
			</div>

			<!-- ─── BOTTOM BAR ───────────────────────────────── -->
			<div class="tmf-bottom">
				<p class="tmf-copyright">
					&copy; <?php echo esc_html( date( 'Y' ) ); ?> Thrivemattic &middot;
					<span class="tmf-legal-entity">A Dreamnotion Innovations LLP company</span>
				</p>
				<nav class="tmf-legal-links" aria-label="Legal links">
					<a href="/privacy-policy/">Privacy Policy</a>
					<a href="/terms-and-conditions/">Terms &amp; Conditions</a>
					<a href="/refund-policy/">Refund Policy</a>
					<a href="/pricing-policy/">Pricing</a>
				</nav>
			</div><!-- .tmf-bottom -->

		</div><!-- .tmf-inner -->
	</div><!-- .tmf-outer -->

</footer>

<style>
/* ════════════════════════════════════════════════════════
   THRIVEMATTIC FOOTER v2
   Scope: .tmf-* — zero collision with GP / Divi / theme
   ════════════════════════════════════════════════════════ */

/* ── Reset scope ── */
.tmf-footer *,
.tmf-footer *::before,
.tmf-footer *::after {
	box-sizing: border-box;
	margin: 0;
	padding: 0;
}

/* ── CSS tokens ── */
.tmf-footer {
	--tmf-charcoal:      #1c2529;
	--tmf-charcoal-lt:   #2a363c;
	--tmf-olive:         #808000;
	--tmf-olive-bright:  #9a9a00;
	--tmf-olive-dim:     rgba(128, 128, 0, 0.15);
	--tmf-white:         #ffffff;
	--tmf-text-inv:      rgba(255, 255, 255, 0.85);
	--tmf-text-muted:    rgba(255, 255, 255, 0.45);
	--tmf-border:        rgba(255, 255, 255, 0.10);
	--tmf-font-body:     'Lato', system-ui, sans-serif;
	--tmf-font-display:  'Oswald', system-ui, sans-serif;
	--tmf-radius:        12px;
	--tmf-max:           1280px;
}

/* ── Footer — single flat background ── */
.tmf-footer {
	background: var(--tmf-charcoal);
	padding: 0;
	margin-top: 0;
}

.tmf-outer {
	max-width: var(--tmf-max);
	margin: 0 auto;
	/* No inner card — single background throughout */
}

.tmf-inner {
	padding: 48px 48px 32px;
}

/* ─── TOP ROW ────────────────────────────────────────── */
.tmf-top-row {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 24px;
	margin-bottom: 28px;
}

.tmf-logo {
	line-height: 0;
}

.tmf-logo a {
	display: inline-flex;
	align-items: center;
}

.tmf-logo img {
	width: 180px;
	max-width: 100%;
	height: auto;
	display: block;
	/* Make image visible on dark bg — assumes logo has light text variant */
	/* filter: brightness(0) invert(1); */
}

/* ── Social ── */
.tmf-social {
	display: flex;
	align-items: center;
	gap: 16px;
}

.tmf-social a {
	display: flex;
	align-items: center;
	justify-content: center;
	width: 38px;
	height: 38px;
	border-radius: 50%;
	border: 1px solid var(--tmf-border);
	color: var(--tmf-text-inv);
	transition: background 0.2s, border-color 0.2s, color 0.2s;
	text-decoration: none;
}

.tmf-social a:hover {
	background: var(--tmf-olive-dim);
	border-color: var(--tmf-olive);
	color: var(--tmf-olive-bright);
	text-decoration: none;
}

/* ─── DIVIDER ─────────────────────────────────────────── */
.tmf-divider {
	height: 1px;
	background: var(--tmf-border);
	margin-bottom: 36px;
}

/* ─── 4-COLUMN GRID ──────────────────────────────────── */
.tmf-columns {
	display: grid;
	grid-template-columns: repeat(4, 1fr);
	gap: 32px 24px;
	margin-bottom: 36px;
}

.tmf-col-title {
	font-family: var(--tmf-font-display);
	font-size: 13px;
	font-weight: 500;
	letter-spacing: 1.5px;
	text-transform: uppercase;
	color: var(--tmf-olive-bright);
	margin-bottom: 16px;
}

.tmf-links {
	list-style: none;
	display: flex;
	flex-direction: column;
	gap: 10px;
}

.tmf-links li a {
	font-family: var(--tmf-font-body);
	font-size: 14px;
	font-weight: 400;
	color: var(--tmf-text-inv);
	text-decoration: none;
	transition: color 0.2s;
	line-height: 1.4;
}

.tmf-links li a:hover {
	color: var(--tmf-olive-bright);
	text-decoration: none;
}

/* ─── INDUSTRIES ──────────────────────────────────────── */
.tmf-industries {
	display: flex;
	align-items: center;
	flex-wrap: wrap;
	gap: 10px 16px;
	padding: 20px 0;
	border-top: 1px solid var(--tmf-border);
	border-bottom: 1px solid var(--tmf-border);
	margin-bottom: 28px;
}

.tmf-industries-label {
	font-family: var(--tmf-font-body);
	font-size: 11px;
	font-weight: 700;
	letter-spacing: 1.5px;
	text-transform: uppercase;
	color: var(--tmf-text-muted);
}

.tmf-industries a {
	font-family: var(--tmf-font-body);
	font-size: 13px;
	font-weight: 400;
	color: var(--tmf-text-inv);
	text-decoration: none;
	transition: color 0.2s;
}

.tmf-industries a:hover {
	color: var(--tmf-olive-bright);
}

.tmf-sep {
	color: var(--tmf-text-muted);
	font-size: 14px;
}

/* ─── BOTTOM BAR ─────────────────────────────────────── */
.tmf-bottom {
	display: flex;
	align-items: center;
	justify-content: space-between;
	flex-wrap: wrap;
	gap: 16px;
}

.tmf-copyright {
	font-family: var(--tmf-font-body);
	font-size: 13px;
	color: var(--tmf-text-muted);
	line-height: 1.5;
}

.tmf-legal-entity {
	opacity: 0.7;
}

.tmf-legal-links {
	display: flex;
	flex-wrap: wrap;
	gap: 8px 20px;
}

.tmf-legal-links a {
	font-family: var(--tmf-font-body);
	font-size: 13px;
	color: var(--tmf-text-muted);
	text-decoration: none;
	transition: color 0.2s;
}

.tmf-legal-links a:hover {
	color: var(--tmf-text-inv);
	text-decoration: none;
}

/* ════════════════════════════════════════════════════════
   RESPONSIVE
   ════════════════════════════════════════════════════════ */

/* ── Tablet: 2-column grid ── */
@media (max-width: 900px) {
	.tmf-inner {
		padding: 36px 28px 24px;
	}

	.tmf-columns {
		grid-template-columns: repeat(2, 1fr);
		gap: 28px 20px;
	}
}

/* ── Mobile ── */
@media (max-width: 600px) {
	.tmf-inner {
		padding: 28px 20px 20px;
	}

	.tmf-top-row {
		flex-direction: column;
		align-items: flex-start;
		gap: 20px;
	}

	.tmf-logo img {
		width: 150px;
	}

	.tmf-columns {
		grid-template-columns: repeat(2, 1fr);
		gap: 24px 16px;
	}

	.tmf-bottom {
		flex-direction: column;
		align-items: flex-start;
	}

	.tmf-legal-links {
		gap: 8px 16px;
	}
}

/* ── Small mobile: 1-column ── */
@media (max-width: 380px) {
	.tmf-columns {
		grid-template-columns: 1fr;
	}
}
</style>
