<?php
/**
 * Custom Header Template — Thrivemattic v2
 * Brand: charcoal #1c2529 · olive #808000 · cream #faf7f2
 *
 * @package GeneratePress Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="tmh-wrap" id="tmh-wrap">

	<header class="tmh-header" id="tmh-header" role="banner">
		<div class="tmh-inner">

			<!-- ── Logo ── -->
			<div class="tmh-logo">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Thrivemattic — Home">
					<img
						class="tmh-logo-img"
						src="/wp-content/uploads/2026/02/Option-1-Secondary-2.png"
						alt="Thrivemattic"
						width="190"
						height="auto"
						loading="eager"
					>
				</a>
			</div>

			<!-- ── Primary Navigation ── -->
			<nav class="tmh-nav" id="tmh-nav" aria-label="Primary navigation">

				<!-- ── Mobile close bar ── -->
				<div class="tmh-nav-topbar">
					<div class="tmh-nav-topbar-logo">
						<img src="/wp-content/uploads/2026/02/Option-1-Secondary-2.png" alt="Thrivemattic" width="140">
					</div>
					<button class="tmh-nav-close" id="tmh-nav-close" aria-label="Close navigation menu">
						<svg width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true">
							<path d="M2 2L18 18M18 2L2 18" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
						</svg>
					</button>
				</div>

				<ul class="tmh-menu" role="list">

					<!-- Education Marketing (dropdown) -->
					<li class="tmh-item tmh-has-dropdown">
						<a class="tmh-link" aria-haspopup="true" aria-expanded="false">
							Industries
							<svg class="tmh-chevron" aria-hidden="true" width="10" height="6" viewBox="0 0 10 6" fill="none">
								<path d="M1 1L5 5L9 1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
							</svg>
						</a>
						<ul class="tmh-dropdown" role="list">
							<li><a href="/ai-marketing-services-for-education/">Education</a></li>
							<li><a href="/ai-marketing-for-it-services-msp/">IT & MSPs</a></li>
						</ul>
					</li>

					<!-- Research (dropdown) -->
					<li class="tmh-item tmh-has-dropdown">
						<a href="/tm-research/"
						   class="tmh-link"
						   aria-haspopup="true"
						   aria-expanded="false">
							Market Intelligence
							<svg class="tmh-chevron" aria-hidden="true" width="10" height="6" viewBox="0 0 10 6" fill="none">
								<path d="M1 1L5 5L9 1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
							</svg>
						</a>
						<ul class="tmh-dropdown" role="list">
							<li><a href="/private-university-marketing-research/">Private University Digital Index</a></li>
							<li><a href="/foreign-university-marketing-research/">Foreign Campus India Report</a></li>
							<li><a href="/indian-colleges-digital-readiness/">College Digital Presence Review</a></li>
						</ul>
					</li>

					<!-- AI Tools (dropdown) -->
					<li class="tmh-item tmh-has-dropdown">
						<a href="/ai-tools/"
						   class="tmh-link"
						   aria-haspopup="true"
						   aria-expanded="false">
							Tools
							<svg class="tmh-chevron" aria-hidden="true" width="10" height="6" viewBox="0 0 10 6" fill="none">
								<path d="M1 1L5 5L9 1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
							</svg>
						</a>
						<ul class="tmh-dropdown" role="list">
							<li><a href="/ai-tools/seo-analysis/">SEO Analysis</a></li>
							<li><a href="/ai-tools/competitor-analysis/">Competitor Analysis</a></li>
							<li><a href="/ai-tools/ai-title-and-meta-description-generator/">Meta Generator</a></li>
							<li><a href="/ai-tools/automated-ga4-reports/">GA4 Reports</a></li>
							<li><a href="/ai-tools/prompt-optimizer/">Prompt Optimiser</a></li>
							<li><a href="/ai-tools/image-alt-text-generator/">Image Alt Text</a></li>
						</ul>
					</li>

					<!-- Education Marketing (dropdown) -->
					<li class="tmh-item tmh-has-dropdown">
						<a class="tmh-link" aria-haspopup="true" aria-expanded="false">
							Insights
							<svg class="tmh-chevron" aria-hidden="true" width="10" height="6" viewBox="0 0 10 6" fill="none">
								<path d="M1 1L5 5L9 1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
							</svg>
						</a>
						<ul class="tmh-dropdown" role="list">
							<li><a href="/blog/">Blog</a></li>
							<li><a href="/tm-podcast/">Podcast</a></li>
							<li><a href="/case-studies/">Case Studies</a></li>
						</ul>
					</li>

					<!-- CTA — visible inside mobile menu only -->
					<li class="tmh-item tmh-mobile-cta-item">
						<a href="/contact/" class="tmh-cta-btn">Book a Discovery Call</a>
					</li>

				</ul>
			</nav>

			<!-- ── CTA Button — desktop only ── -->
			<a href="/contact/" class="tmh-cta-btn tmh-cta-desktop" aria-label="Book a Discovery Call">Book a Discovery Call</a>

			<!-- ── Mobile hamburger toggle ── -->
			<button
				class="tmh-toggle"
				id="tmh-toggle"
				aria-controls="tmh-nav"
				aria-expanded="false"
				aria-label="Open navigation menu"
			>
				<span class="tmh-bar"></span>
				<span class="tmh-bar"></span>
				<span class="tmh-bar"></span>
			</button>

		</div><!-- .tmh-inner -->
	</header>
	<a class="tmh-halo-fab" href="/halo-seo-for-universities/" aria-label="Halo SEO">
		<span class="tmh-halo-fab__pulse" aria-hidden="true"></span>
		<span class="tmh-halo-fab__label">Halo SEO</span>
	</a>

</div><!-- .tmh-wrap -->

<?php
/*
 * ── Secondary scroll menus for research pages ─────────────────────────
 * Preserved from v1 — shown only on specific research pages.
 */
$secondary_menus = array(
	// 'private-university-marketing-research' => array(
	// 	'Key_Findings'                    => 'Key Findings',
	// 	'Research_Methodology'            => 'Process',
	// 	'SERP_Overview_Analysis'          => 'SERP Data',
	// 	'Admission_Information_Accessibility' => 'Admissions UX',
	// 	'Technical_Performance_Analysis'  => 'Tech & Performance',
	// 	'Technology_Landscape'            => 'Tech Stack',
	// 	'Sentiment_Reputation_Analysis'   => 'Sentiment Analysis',
	// 	'Deep_Dive_Reports'               => 'Deep Dive Reports',
	// ),
	// 'foreign-university-marketing-research' => array(
	// 	'Key_Findings'                    => 'Key Findings',
	// 	'Research_Methodology'            => 'Process',
	// 	'SERP_Overview_Analysis'          => 'SERP Data',
	// 	'Admission_Information_Accessibility' => 'Admissions UX',
	// 	'Technical_Performance_Analysis'  => 'Tech & Performance',
	// 	'Technology_Landscape'            => 'Tech Stack',
	// 	'Sentiment_Reputation_Analysis'   => 'Sentiment Analysis',
	// 	'Rankings'                        => 'Rankings',
	// 	'faq'                             => 'FAQ',
	// 	'Deep_Dive_Reports'               => 'Deep Dive Reports',
	// ),
	'private-university-research-technical-report' => array(
		'Key_Findings'  => 'Key Findings',
		'Methodology'   => 'Methodology',
		'tech_performance' => 'Tech Performance',
		'techstack'     => 'Tech Stack',
		'insights'      => 'Insights',
		'faq'           => 'FAQ',
		'Deep_Dive_Reports' => 'Deep Dive Reports',
	),
	'glossary' => array(
		'cat-performance' => 'Performance &amp; Speed',
		'cat-ai'          => 'AI &amp; Visibility',
		'cat-search'      => 'Search &amp; SERP',
		'cat-admissions'  => 'Admissions &amp; Content',
		'cat-reputation'  => 'Reputation &amp; Social',
	),
);

foreach ( $secondary_menus as $page_slug => $sections ) :
	if ( is_page( $page_slug ) ) :
?>
<div class="tmh-secondary-wrap" id="tmh-secondary-wrap">
	<button class="tmh-sec-btn tmh-sec-left" aria-label="Scroll left">&#8249;</button>
	<nav class="tmh-secondary-nav" aria-label="Research sections">
		<ul>
			<li><strong>Research Sections:</strong></li>
			<?php foreach ( $sections as $anchor => $label ) : ?>
			<li><a href="#<?php echo esc_attr( $anchor ); ?>"><?php echo esc_html( $label ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</nav>
	<button class="tmh-sec-btn tmh-sec-right" aria-label="Scroll right">&#8250;</button>
</div>
<?php
	endif;
endforeach;
?>

<style>
/* ════════════════════════════════════════════════════════
   THRIVEMATTIC HEADER v2
   Scope: .tmh-* — zero collision with GP / Divi / theme
   ════════════════════════════════════════════════════════ */

/* ── Reset scope ── */
.tmh-wrap *,
.tmh-wrap *::before,
.tmh-wrap *::after {
	box-sizing: border-box;
	margin: 0;
	padding: 0;
}

/* ── CSS tokens — on :root so siblings like .tmh-secondary-wrap can access them ── */
:root {
	--tmh-charcoal:    #1c2529;
	--tmh-olive:       #808000;
	--tmh-olive-dark:  #6d6d00;
	--tmh-cream:       #faf7f2;
	--tmh-white:       #ffffff;
	--tmh-text:        #333333;
	--tmh-text-muted:  #777777;
	--tmh-border:      rgba(0, 0, 0, 0.07);
	--tmh-shadow:      0 2px 20px rgba(0, 0, 0, 0.07);
	--tmh-height:      72px;
	--tmh-height-mob:  62px;
	--tmh-font-body:   'Lato', system-ui, sans-serif;
	--tmh-radius:      6px;
	--tmh-transition:  0.2s ease;
}

/* ── Wrap — sticky container ── */
.tmh-wrap {
	position: sticky;
	top: 0;
	z-index: 9990;
	background: var(--tmh-white);
	box-shadow: 0 1px 0 var(--tmh-border);
	transition: box-shadow var(--tmh-transition);
}

.tmh-wrap.is-scrolled {
	box-shadow: var(--tmh-shadow);
}

/* ── Sticky "Halo SEO" tab — fixed right edge, all pages, all devices ── */
.tmh-halo-fab {
	position: fixed;
	right: 0;
	top: 50%;
	transform: translateY(-50%);
	z-index: 9989;
	display: flex;
	align-items: center;
	gap: 8px;
	writing-mode: vertical-rl;
	text-orientation: mixed;
	padding: 14px 10px;
	background: var(--tmh-olive);
	color: var(--tmh-white) !important;
	text-decoration: none;
	font-family: 'Oswald', system-ui, sans-serif;
	font-size: 13px;
	font-weight: 600;
	letter-spacing: 1px;
	text-transform: uppercase;
	border-radius: 8px 0 0 8px;
	box-shadow: -2px 2px 12px rgba(0, 0, 0, 0.2);
	transition: background var(--tmh-transition), padding var(--tmh-transition);
}
.tmh-halo-fab:hover {
	background: var(--tmh-olive-dark);
	padding: 14px 14px;
}
.tmh-halo-fab__pulse {
	width: 6px;
	height: 6px;
	border-radius: 50%;
	background: #3fb950;
	flex-shrink: 0;
	animation: tmh-halo-fab-pulse 2s ease-in-out infinite;
}
@keyframes tmh-halo-fab-pulse {
	0%, 100% { box-shadow: 0 0 0 0 rgba(63, 185, 80, 0.5); }
	50%      { box-shadow: 0 0 0 5px rgba(63, 185, 80, 0); }
}
@media (max-width: 600px) {
	.tmh-halo-fab { padding: 11px 7px; font-size: 11px; letter-spacing: 0.5px; }
	.tmh-halo-fab__pulse { width: 5px; height: 5px; }
}

/* ── Header inner constraint ── */
.tmh-header {
	width: 100%;
}

.tmh-inner {
	display: flex;
	align-items: center;
	max-width: 1280px;
	margin: 0 auto;
	padding: 0 24px;
	height: var(--tmh-height);
	gap: 32px;
}

/* ── Logo ── */
.tmh-logo {
	flex-shrink: 0;
	line-height: 0;
}

.tmh-logo a {
	display: flex;
	align-items: center;
	text-decoration: none;
}

.tmh-logo-img {
	width: 190px;
	max-width: 100%;
	height: auto;
	display: block;
}

/* ── Nav — desktop ── */
.tmh-nav {
	display: flex;
	margin-left: auto;
}

.tmh-menu {
	display: flex;
	list-style: none;
	align-items: center;
	gap: 0;
}

/* ── Nav item ── */
.tmh-item {
	position: relative;
}

/* ── Nav link ── */
.tmh-link {
	display: flex;
	align-items: center;
	gap: 5px;
	padding: 0 16px;
	height: var(--tmh-height);
	font-family: var(--tmh-font-body);
	font-size: 15px;
	font-weight: 400;
	color: var(--tmh-text) !important;
	text-decoration: none;
	white-space: nowrap;
	transition: color var(--tmh-transition);
	line-height: 1;
}

.tmh-link:hover,
.tmh-item.is-active > .tmh-link {
	color: var(--tmh-olive) !important;
	text-decoration: none;
}

/* ── Chevron ── */
.tmh-chevron {
	flex-shrink: 0;
	transition: transform var(--tmh-transition);
	color: currentColor;
	opacity: 0.6;
}

.tmh-item:hover .tmh-chevron,
.tmh-item[data-open="true"] .tmh-chevron {
	transform: rotate(180deg);
}

/* ── Dropdown ── */
.tmh-dropdown {
	position: absolute;
	top: calc(100% + 0px);
	left: 50%;
	transform: translateX(-50%) translateY(6px);
	background: var(--tmh-white);
	border: 1px solid var(--tmh-border);
	border-top: 2px solid var(--tmh-olive);
	border-radius: 0 0 var(--tmh-radius) var(--tmh-radius);
	box-shadow: 0 8px 32px rgba(0, 0, 0, 0.09);
	list-style: none;
	min-width: 230px;
	padding: 6px 0;
	opacity: 0;
	visibility: hidden;
	pointer-events: none;
	transition: opacity var(--tmh-transition), transform var(--tmh-transition), visibility var(--tmh-transition);
	z-index: 100;
}

/* Show on hover (desktop) */
.tmh-item:hover .tmh-dropdown,
.tmh-item:focus-within .tmh-dropdown {
	opacity: 1;
	visibility: visible;
	pointer-events: auto;
	transform: translateX(-50%) translateY(0);
}

.tmh-dropdown li {
	list-style: none;
}

.tmh-dropdown li a {
	display: block;
	padding: 10px 20px;
	font-family: var(--tmh-font-body);
	font-size: 14px;
	font-weight: 400;
	color: var(--tmh-text);
	text-decoration: none;
	transition: background var(--tmh-transition), color var(--tmh-transition);
	white-space: nowrap;
}

.tmh-dropdown li a:hover {
	background: rgba(128, 128, 0, 0.06);
	color: var(--tmh-olive);
	text-decoration: none;
}

/* ── CTA Button — desktop ── */
.tmh-cta-btn {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	height: 40px;
	padding: 0 20px;
	background: var(--tmh-olive);
	color: var(--tmh-white) !important;
	font-family: var(--tmh-font-body);
	font-size: 15px;
	font-weight: 700;
	text-decoration: none !important;
	border-radius: var(--tmh-radius);
	white-space: nowrap;
	flex-shrink: 0;
	transition: background var(--tmh-transition);
	cursor: pointer;
}

.tmh-cta-btn:hover {
	background: var(--tmh-olive-dark);
	color: var(--tmh-white) !important;
	text-decoration: none !important;
}

/* Mobile CTA list item — hidden on desktop */
.tmh-mobile-cta-item {
	display: none;
}

/* ── Close bar — hidden on desktop ── */
.tmh-nav-topbar {
	display: none;
}

/* ── Mobile toggle ── */
.tmh-toggle {
	display: none;
	flex-direction: column;
	justify-content: center;
	gap: 5px;
	width: 40px;
	height: 40px;
	padding: 8px;
	background: none;
	border: none;
	cursor: pointer;
	flex-shrink: 0;
	margin-left: auto;
}

.tmh-bar {
	display: block;
	width: 22px;
	height: 2px;
	background: var(--tmh-charcoal);
	border-radius: 2px;
	transition: transform 0.3s ease, opacity 0.3s ease;
	transform-origin: center;
}

/* Active state — X icon */
.tmh-toggle[aria-expanded="true"] .tmh-bar:nth-child(1) {
	transform: translateY(7px) rotate(45deg);
}
.tmh-toggle[aria-expanded="true"] .tmh-bar:nth-child(2) {
	opacity: 0;
	transform: scaleX(0);
}
.tmh-toggle[aria-expanded="true"] .tmh-bar:nth-child(3) {
	transform: translateY(-7px) rotate(-45deg);
}

/* ════════════════════════════════════════════════════════
   RESPONSIVE — ≤1024px
   ════════════════════════════════════════════════════════ */
@media (max-width: 1024px) {

	.tmh-inner {
		height: var(--tmh-height-mob);
		padding: 0 16px;
		gap: 0;
	}

	.tmh-logo-img {
		width: 155px;
	}

	/* Hide desktop CTA */
	.tmh-cta-desktop {
		display: none;
	}

	/* Show toggle */
	.tmh-toggle {
		display: flex;
	}

	/* ── Mobile nav drawer ── */
	.tmh-nav {
		display: block;
		position: fixed;
		inset: 0;
		background: var(--tmh-white);
		padding: 0;
		overflow-y: auto;
		z-index: 9989;
		transform: translateX(100%);
		transition: transform 0.3s ease;
		margin-left: 0;
		visibility: hidden;
	}

	.tmh-nav.is-open {
		transform: translateX(0);
		visibility: visible;
	}

	/* ── Close bar at top of mobile drawer ── */
	.tmh-nav-topbar {
		display: flex !important;
		align-items: center;
		justify-content: space-between;
		padding: 0 16px;
		height: var(--tmh-height-mob);
		border-bottom: 1px solid var(--tmh-border);
		background: var(--tmh-white);
		position: sticky;
		top: 0;
		z-index: 10;
		flex-shrink: 0;
	}

	.tmh-nav-topbar-logo img {
		display: block;
		width: 140px;
		height: auto;
	}

	.tmh-nav-close {
		display: flex !important;
		align-items: center;
		justify-content: center;
		width: 40px;
		height: 40px;
		background: none;
		border: none;
		cursor: pointer;
		color: var(--tmh-charcoal);
		border-radius: 6px;
		transition: background 0.2s;
		padding: 0;
	}

	.tmh-nav-close:hover {
		background: rgba(0, 0, 0, 0.05);
	}

	.tmh-menu {
		flex-direction: column;
		align-items: stretch;
		padding: 0 0 32px;
	}

	.tmh-item {
		border-bottom: 1px solid var(--tmh-border);
	}

	.tmh-link {
		height: auto;
		padding: 16px 24px;
		font-size: 16px;
		font-weight: 500;
		justify-content: space-between;
		color: var(--tmh-text) !important;
	}

	.tmh-link:hover,
	.tmh-item.is-active > .tmh-link {
		color: var(--tmh-olive) !important;
	}

	/* ── Mobile dropdown: white bg, explicit dark text ── */
	.tmh-dropdown {
		position: static !important;
		transform: none !important;
		border: none !important;
		border-top: 1px solid rgba(0, 0, 0, 0.06) !important;
		border-radius: 0 !important;
		box-shadow: none !important;
		background: #f5f5f0 !important;
		min-width: 0 !important;
		padding: 4px 0 !important;
		opacity: 1 !important;
		visibility: visible !important;
		pointer-events: auto !important;
		display: none !important;
	}

	.tmh-item[data-open="true"] .tmh-dropdown {
		display: block !important;
	}

	/* Force list items and links to be visible */
	.tmh-dropdown li {
		display: block !important;
		list-style: none !important;
		margin: 0 !important;
		padding: 0 !important;
	}

	.tmh-dropdown li a {
		display: block !important;
		padding: 13px 24px 13px 36px !important;
		font-size: 15px !important;
		font-family: var(--tmh-font-body) !important;
		font-weight: 400 !important;
		color: #333333 !important;
		text-decoration: none !important;
		background: transparent !important;
		line-height: 1.4 !important;
	}

	.tmh-dropdown li a:hover {
		background: rgba(128, 128, 0, 0.08) !important;
		color: var(--tmh-olive) !important;
	}

	/* Mobile CTA */
	.tmh-mobile-cta-item {
		display: block !important;
		padding: 24px;
		border: none !important;
	}

	.tmh-mobile-cta-item .tmh-cta-btn {
		width: 100%;
		height: 48px;
		font-size: 16px;
	}
}

/* ════════════════════════════════════════════════════════
   SECONDARY SCROLL MENU (research pages)
   ════════════════════════════════════════════════════════ */
.tmh-secondary-wrap {
	position: sticky;
	top: var(--tmh-height);
	z-index: 9980;
	background: var(--tmh-white);
	border-bottom: 1px solid rgba(0, 0, 0, 0.08);
	display: none; /* shown only on matching pages — JS shows it on scroll */
	/* Must not clip horizontal scroll of child nav */
	overflow: visible;
	width: 100%;
}

.tmh-secondary-nav {
	max-width: 1280px;
	margin: 0 auto;
	padding: 0 24px;
	overflow-x: auto;
	overflow-y: visible;
	-webkit-overflow-scrolling: touch;
	scrollbar-width: none;
	/* Prevent GP/theme from collapsing the scroll container */
	display: block;
	width: 100%;
}

.tmh-secondary-nav::-webkit-scrollbar {
	display: none;
}

.tmh-secondary-nav ul {
	display: flex;
	list-style: none;
	gap: 0;
	align-items: center;
	padding: 4px 0;
	white-space: nowrap;
	width: max-content;
	margin-bottom: 0px !important;
}

.tmh-secondary-nav ul li {
	flex-shrink: 0;
}

.tmh-secondary-nav ul li a {
	display: block;
	padding: 2px 14px;
	font-family: var(--tmh-font-body);
	font-size: 13px;
	font-weight: 500;
	color: var(--tmh-text);
	text-decoration: none;
	border-radius: 4px;
	transition: background var(--tmh-transition), color var(--tmh-transition);
}

.tmh-secondary-nav ul li a:hover,
.tmh-secondary-nav ul li a.is-active {
	background: rgba(128, 128, 0, 0.08);
	color: var(--tmh-olive);
}

.tmh-secondary-nav ul li strong {
	padding: 6px 14px 6px 0;
	font-size: 12px;
	font-weight: 700;
	letter-spacing: 0.5px;
	color: var(--tmh-text-muted);
	text-transform: uppercase;
}

.tmh-sec-btn {
	display: none; /* shown only on mobile via media query below */
	position: absolute;
	top: 50%;
	transform: translateY(-50%);
	align-items: center;
	justify-content: center;
	background: var(--tmh-white);
	border: 1px solid rgba(0, 0, 0, 0.10);
	box-shadow: 0 2px 8px rgba(0, 0, 0, 0.10);
	border-radius: 50%;
	width: 32px;
	height: 32px;
	font-size: 22px;
	line-height: 1;
	cursor: pointer;
	z-index: 2;
	color: var(--tmh-charcoal);
	padding: 0;
}

.tmh-sec-left  { left: 4px; }
.tmh-sec-right { right: 4px; }

@media (max-width: 1024px) {
	.tmh-secondary-wrap {
		top: var(--tmh-height-mob);
	}
	.tmh-sec-btn {
		display: flex;
	}
}

/* ════════════════════════════════════════════════════════
   BODY LOCK when mobile nav is open
   ════════════════════════════════════════════════════════ */
body.tmh-nav-open {
	overflow: hidden;
}
</style>

<script>
(function () {
	'use strict';

	/* ── Sticky scroll shadow ─────────────────────── */
	var wrap   = document.getElementById('tmh-wrap');
	var header = document.getElementById('tmh-header');
	var ticking = false;

	window.addEventListener('scroll', function () {
		if (!ticking) {
			window.requestAnimationFrame(function () {
				if (window.scrollY > 10) {
					wrap.classList.add('is-scrolled');
				} else {
					wrap.classList.remove('is-scrolled');
				}
				ticking = false;
			});
			ticking = true;
		}
	});

	/* ── Mobile toggle ────────────────────────────── */
	var toggle   = document.getElementById('tmh-toggle');
	var nav      = document.getElementById('tmh-nav');
	var closeBtn = document.getElementById('tmh-nav-close');

	function openNav() {
		toggle.setAttribute('aria-expanded', 'true');
		toggle.setAttribute('aria-label', 'Close navigation menu');
		nav.classList.add('is-open');
		document.body.classList.add('tmh-nav-open');
	}

	function closeNav() {
		toggle.setAttribute('aria-expanded', 'false');
		toggle.setAttribute('aria-label', 'Open navigation menu');
		nav.classList.remove('is-open');
		document.body.classList.remove('tmh-nav-open');
	}

	if (toggle && nav) {
		toggle.addEventListener('click', function () {
			if (toggle.getAttribute('aria-expanded') === 'true') {
				closeNav();
			} else {
				openNav();
			}
		});

		/* Close button inside the drawer */
		if (closeBtn) {
			closeBtn.addEventListener('click', function () {
				closeNav();
				toggle.focus();
			});
		}

		/* Close on Escape */
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && nav.classList.contains('is-open')) {
				closeNav();
				toggle.focus();
			}
		});
	}

	/* ── Dropdown toggle on mobile + keyboard ─────── */
	var dropdownParents = document.querySelectorAll('.tmh-has-dropdown');

	dropdownParents.forEach(function (item) {
		var link = item.querySelector('.tmh-link');

		/* Click handler — mobile: toggle; desktop: follow link if no touch */
		link.addEventListener('click', function (e) {
			/* Desktop: let hover CSS handle it; only intercept on narrow screens */
			if (window.innerWidth > 1024) return;

			e.preventDefault();
			var isOpen = item.getAttribute('data-open') === 'true';

			/* Close siblings */
			dropdownParents.forEach(function (sib) {
				if (sib !== item) {
					sib.setAttribute('data-open', 'false');
					var sibLink = sib.querySelector('.tmh-link');
					if (sibLink) sibLink.setAttribute('aria-expanded', 'false');
				}
			});

			item.setAttribute('data-open', String(!isOpen));
			link.setAttribute('aria-expanded', String(!isOpen));
		});

		/* Keyboard: Enter / Space on parent link */
		link.addEventListener('keydown', function (e) {
			if (e.key === 'Enter' || e.key === ' ') {
				if (window.innerWidth > 1024) return; /* desktop uses hover */
				e.preventDefault();
				link.click();
			}
		});
	});

	/* Close dropdowns on outside click */
	document.addEventListener('click', function (e) {
		if (!e.target.closest('.tmh-has-dropdown')) {
			dropdownParents.forEach(function (item) {
				item.setAttribute('data-open', 'false');
				var link = item.querySelector('.tmh-link');
				if (link) link.setAttribute('aria-expanded', 'false');
			});
		}
	});

	/* Reset on resize to desktop */
	window.addEventListener('resize', function () {
		if (window.innerWidth > 1024 && nav && nav.classList.contains('is-open')) {
			toggle.setAttribute('aria-expanded', 'false');
			nav.classList.remove('is-open');
			document.body.classList.remove('tmh-nav-open');
		}
	});

	/* ════════════════════════════════════════════════════════════
	   SECONDARY SCROLL MENU — v3
	   ─────────────────────────────────────────────────────────
	   Strategy: position-based interpolation, not delta-based.

	   For each section[i] we store:
	     • top / height  — vertical page bounds
	     • targetX       — the nav scrollLeft that centres link[i]

	   On every scroll tick (via RAF) we:
	     1. Find which section[i] the viewport trigger sits in
	     2. Interpolate nav.scrollLeft between targetX[i] and
	        targetX[i+1] using progress through that section
	        → nav ONLY moves as far as the current section demands
	     3. Set is-active on link[i], remove from all others

	   Result: horizontal position and active state are always
	   in perfect sync with vertical scroll, with zero overshoot.
	   ════════════════════════════════════════════════════════════ */

	var secWrap = document.getElementById('tmh-secondary-wrap');
	if (!secWrap) return;

	var mainHeader = document.getElementById('tmh-wrap');
	var secNav     = secWrap.querySelector('.tmh-secondary-nav');
	var secLinks   = secWrap.querySelectorAll('a[href^="#"]');
	var leftBtn    = secWrap.querySelector('.tmh-sec-left');
	var rightBtn   = secWrap.querySelector('.tmh-sec-right');

	var OFFSET    = 120;   /* px below viewport top used as the active-section trigger */
	var sections  = [];    /* { section, link, top, height, targetX }                  */
	var activeIdx = -1;    /* index of currently highlighted menu item                 */
	var rafId     = null;
	var mapReady  = false; /* true once DOM positions have been measured                */

	/* ── Build the sections array ────────────────────────────────────
	 * ROOT CAUSE FIX: this script tag sits inside <header>, which is
	 * output before the page body.  At script-parse time the section
	 * elements (#Key_Findings, #SERP_Overview_Analysis, …) do not yet
	 * exist in the DOM, so document.querySelector returns null for
	 * every href and sections[] stays empty — silently breaking all
	 * scroll logic.
	 *
	 * Fix: defer the querySelector calls to DOMContentLoaded, by which
	 * point the full HTML (including Divi section IDs) has been parsed.
	 * ────────────────────────────────────────────────────────────── */
	function buildSections() {
		if (sections.length) return; /* already built — no-op */
		secLinks.forEach(function (link) {
			var el = document.querySelector(link.getAttribute('href'));
			if (el) sections.push({ section: el, link: link, top: 0, height: 0, targetX: 0 });
		});
	}
	document.addEventListener('DOMContentLoaded', buildSections);

	function getHeaderHeight() {
		return mainHeader ? mainHeader.offsetHeight : 0;
	}

	/* ── Measure and cache positions ─────────────────────────────────
	 * Called once when the bar first becomes visible, and again on
	 * resize.  We read all layout values in one pass (no interleaving
	 * of reads and writes) to avoid layout thrashing.
	 * ─────────────────────────────────────────────────────────────── */
	function measurePositions() {
		/* Safety net: build sections now if DOMContentLoaded already fired
		 * (e.g. page loaded with a hash / mid-scroll position) */
		buildSections();
		/* Guard: nav must be rendered and have a non-zero width, sections must exist */
		if (!secNav || !secNav.offsetWidth || !sections.length) return;

		var navRect      = secNav.getBoundingClientRect();
		var navHalfW     = secNav.clientWidth / 2;
		var maxScrollLeft = secNav.scrollWidth - secNav.clientWidth;
		var scrollY      = window.scrollY;

		sections.forEach(function (s) {
			/* Vertical bounds of the section (absolute page Y) */
			var secRect = s.section.getBoundingClientRect();
			s.top    = secRect.top + scrollY;
			s.height = s.section.offsetHeight;

			/* Nav scrollLeft value that would centre this link in the nav.
			 * Formula: link's absolute X in scroll-space − half nav width + half link width.
			 * Using (secNav.scrollLeft + linkRect.left − navRect.left) gives the correct
			 * absolute position regardless of the current scrollLeft value. */
			var linkRect = s.link.getBoundingClientRect();
			var linkAbsX = secNav.scrollLeft + (linkRect.left - navRect.left);
			s.targetX    = Math.max(0, Math.min(
				linkAbsX - navHalfW + (s.link.offsetWidth / 2),
				maxScrollLeft
			));
		});

		mapReady = true;
	}

	/* ── Sticky top position ── */
	function updateSecTop() {
		secWrap.style.top = getHeaderHeight() + 'px';
	}
	updateSecTop();

	/* ── Show / hide the secondary bar ────────────────────────────
	 * First time we show it we also trigger measurePositions() so
	 * targetX values are calculated against live layout.
	 * ─────────────────────────────────────────────────────────── */
	function toggleSecMenu() {
		var shouldShow = window.scrollY > getHeaderHeight();
		if (shouldShow && secWrap.style.display === 'none') {
			secWrap.style.display = 'block';
			if (!mapReady) measurePositions();
		} else if (!shouldShow && secWrap.style.display !== 'none') {
			secWrap.style.display = 'none';
		}
	}

	/* ── Desired nav scrollLeft for the current page position ────────
	 *
	 * While inside section[i] the nav interpolates from
	 * targetX[i] toward targetX[i+1] proportionally to how far
	 * through section[i] the user has scrolled.
	 *
	 * This means the nav will NEVER move past targetX[i+1] while
	 * the user is still inside section[i] — scroll is restricted
	 * to only the relevant range.
	 * ─────────────────────────────────────────────────────────── */
	function getDesiredScrollLeft() {
		var n = sections.length;
		if (!n) return 0;

		var trigger = window.scrollY + OFFSET;

		/* Before first section: lock to first link */
		if (trigger < sections[0].top) return sections[0].targetX;

		/* Past last section: lock to last link */
		var last = sections[n - 1];
		if (trigger >= last.top + last.height) return last.targetX;

		/* Find the section the trigger sits inside */
		for (var i = 0; i < n; i++) {
			var s = sections[i];
			if (trigger >= s.top && trigger < s.top + s.height) {
				var next = sections[i + 1];
				if (!next) return s.targetX; /* last section, no interpolation needed */

				/* Progress ∈ [0, 1] through section[i] */
				var progress = (trigger - s.top) / s.height;
				progress = Math.max(0, Math.min(1, progress));

				/* Linear interpolation between this link and the next */
				return s.targetX + (next.targetX - s.targetX) * progress;
			}
		}

		return secNav ? secNav.scrollLeft : 0; /* fallback */
	}

	/* ── Which section index is currently active ─────────────────
	 * The active index is the highest section whose top is still
	 * above (or at) the trigger line.
	 * ─────────────────────────────────────────────────────────── */
	function getActiveIndex() {
		var trigger = window.scrollY + OFFSET;
		var idx     = -1;

		for (var i = 0; i < sections.length; i++) {
			if (trigger >= sections[i].top) {
				idx = i;
			} else {
				break;
			}
		}

		/* Near the very bottom of the page — force last item active */
		if (sections.length &&
			window.scrollY + window.innerHeight >= document.documentElement.scrollHeight - 60) {
			idx = sections.length - 1;
		}

		return idx;
	}

	/* ── Main update — runs inside requestAnimationFrame ─────────
	 * 1. Set nav scrollLeft to the interpolated desired position
	 * 2. Update is-active class (only when section changes)
	 * ─────────────────────────────────────────────────────────── */
	function update() {
		rafId = null;
		if (!mapReady) return;

		/* Drive horizontal scroll — position-based, no overshoot */
		if (secNav) {
			secNav.scrollLeft = getDesiredScrollLeft();
		}

		/* Update is-active — only one item active at a time */
		var idx = getActiveIndex();
		if (idx !== activeIdx) {
			activeIdx = idx;
			secLinks.forEach(function (l) { l.classList.remove('is-active'); });
			if (idx >= 0) sections[idx].link.classList.add('is-active');
		}
	}

	/* ── Throttled scroll handler ────────────────────────────────
	 * Passive listener queues a single RAF per paint frame.
	 * toggleSecMenu() runs synchronously (cheap display toggle);
	 * all layout-sensitive work happens inside update() via RAF.
	 * ─────────────────────────────────────────────────────────── */
	window.addEventListener('scroll', function () {
		toggleSecMenu();
		if (rafId) return;
		rafId = requestAnimationFrame(update);
	}, { passive: true });

	/* ── Resize: remeasure layout ── */
	window.addEventListener('resize', function () {
		updateSecTop();
		mapReady = false;
		if (secWrap.style.display !== 'none') measurePositions();
	});

	/* ── Click: smooth scroll to section ── */
	secLinks.forEach(function (link) {
		link.addEventListener('click', function (e) {
			var target = document.querySelector(this.getAttribute('href'));
			if (!target) return;
			e.preventDefault();
			window.scrollTo({
				top: target.getBoundingClientRect().top + window.pageYOffset - OFFSET,
				behavior: 'smooth'
			});
		});
	});

	/* ── Manual scroll buttons (mobile only) ── */
	if (secNav && leftBtn && rightBtn) {
		var SCROLL_AMOUNT = 200;

		function updateScrollBtns() {
			var max = secNav.scrollWidth - secNav.clientWidth;
			leftBtn.style.display  = secNav.scrollLeft <= 0       ? 'none' : 'flex';
			rightBtn.style.display = secNav.scrollLeft >= max - 1 ? 'none' : 'flex';
		}

		leftBtn.addEventListener('click',  function () { secNav.scrollBy({ left: -SCROLL_AMOUNT, behavior: 'smooth' }); });
		rightBtn.addEventListener('click', function () { secNav.scrollBy({ left:  SCROLL_AMOUNT, behavior: 'smooth' }); });
		secNav.addEventListener('scroll', updateScrollBtns);
		window.addEventListener('resize', updateScrollBtns);
		updateScrollBtns();
	}

	/* ── Initial state ─────────────────────────────────────────────
	 * Run inside DOMContentLoaded so the initial toggleSecMenu() call
	 * happens after sections are built — handles pages that are loaded
	 * with a pre-existing scroll position (e.g. hash links, refresh).
	 * ────────────────────────────────────────────────────────────── */
	document.addEventListener('DOMContentLoaded', function () {
		toggleSecMenu();
		/* If bar is already visible on load, measure immediately */
		if (secWrap.style.display !== 'none' && !mapReady) {
			measurePositions();
		}
	});

})();
</script>
