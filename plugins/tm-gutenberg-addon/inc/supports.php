<?php
/**
 * Theme supports, block supports, and editor CSS injection.
 *
 * ─── ARCHITECTURE ──────────────────────────────────────────────────────────
 * The Gutenberg editor is loaded in one of two modes:
 *
 *   • IFRAME mode  — editor canvas is in an <iframe> (apiVersion 3 blocks)
 *   • NON-IFRAME mode — editor canvas is a div in the admin document
 *     (any apiVersion < 3 block forces this, e.g. Divi blocks)
 *
 * In both modes, styles are injected via block_editor_settings_all['styles'].
 * In iframe mode these become <style> tags in the iframe <head>.
 * In non-iframe mode they become <style> tags in the editor canvas area.
 *
 * ─── CSS VARIABLE BOOTSTRAP ────────────────────────────────────────────────
 * tm-blocks.css declares all design tokens on .tm-blocks-page (the body
 * class). In the editor, body gets that class only after JS runs (~300 ms).
 * To make variables available immediately (frame 0), we extract them from
 * tm-blocks.css at request time and re-declare on :root — no hardcoding.
 *
 * ─── SELECTOR TRANSFORMATION ───────────────────────────────────────────────
 * tm-blocks.css uses GeneratePress-specific ancestors:
 *   body.tm-blocks-page main#main .CLASS
 *
 * main#main does not exist in the editor. Two str/regex transforms remap all
 * 224 affected selectors to use .editor-styles-wrapper instead:
 *
 *   Transform 1 — handles 182 selectors with main#main:
 *     body.tm-blocks-page main#main  →  body.tm-blocks-page .editor-styles-wrapper
 *
 *   Transform 2 — handles remaining 42 selectors without main#main:
 *     body.tm-blocks-page <X>  →  body.tm-blocks-page .editor-styles-wrapper <X>
 *     (negative lookahead prevents double-injection)
 *
 * ─── SCOPE ─────────────────────────────────────────────────────────────────
 * Applies to ALL block editor (Gutenberg) pages. Does not affect Divi pages
 * or other non-block editors (the hooks only fire for the block editor).
 * ──────────────────────────────────────────────────────────────────────────
 */


/* ── STEP 1: Basic theme supports ── */
add_action( 'after_setup_theme', function () {
	add_theme_support( 'editor-styles' );   // Required — enables editor style loading.
	add_theme_support( 'align-wide' );
	add_theme_support( 'custom-units', 'px', 'rem', '%', 'vw', 'vh' );

	/* add_editor_style() is intentionally omitted here.
	   In DevKinsta (Docker) it triggers a server-side wp_remote_get()
	   back to thrivemattic.local which fails silently (Docker DNS).
	   CSS is loaded via wp_enqueue_style() in enqueue.php instead,
	   which creates a browser-side <link> tag (no server HTTP needed). */
}, 11 );


/* ── STEP 2: Inject CSS + body classes into the editor iframe ── */
add_filter( 'block_editor_settings_all', function ( $settings, $context ) {

	/* ── 2a. Google Fonts ──
	   Must come FIRST so the @import resolves before any rule that uses the
	   font-family variables. Injected as a <style> tag in the iframe <head>. */
	$settings['styles'][] = [
		'css'            => "@import url('https://fonts.googleapis.com/css2?family=Oswald:wght@300;400;500;600&family=Lato:ital,wght@0,300;0,400;0,700;1,300&family=Josefin+Sans:wght@700&display=swap');",
		'__unstableType' => 'plugin',
		'isGlobalStyles' => false,
	];

	/* ── 2b. editor.css — canvas normalisation + custom block CSS ──
	   Contains ONLY:
	   • Gutenberg canvas normalisation (strip WP padding, max-width constraints)
	   • Container system editor overrides (.wp-block-columns.tm-container)
	   • WP block layout fixes (cover, columns, group)
	   • Block style variants (is-style-*)
	   • Background transparency fix
	   • Text-alignment classes
	   • tm/hero-badge block styles
	   All page-level component CSS has been removed — it comes from
	   tm-blocks.css (Step 2c below).                                          */
	$editor_css = TMGA_PATH . 'assets/editor.css';
	if ( file_exists( $editor_css ) ) {
		$settings['styles'][] = [
			'css'            => file_get_contents( $editor_css ),
			'__unstableType' => 'plugin',
			'isGlobalStyles' => false,
		];
	}

	/* ── 2c-2e. tm-blocks.css (transformed) — ALL block editor pages ─────────
	   Applies to every Gutenberg editor page. Does not fire for Divi or other
	   non-block editors because block_editor_settings_all only fires for the
	   block editor.
	   ─────────────────────────────────────────────────────────────────────── */
	$tm_blocks_css = WP_PLUGIN_DIR . '/tm-blocks/assets/css/tm-blocks.css';
	if ( file_exists( $tm_blocks_css ) ) {
		$raw_css = file_get_contents( $tm_blocks_css );

		/* ── 2c. CSS custom properties on :root ──────────────────────────────
		   tm-blocks.css declares design tokens on .tm-blocks-page (body class).
		   In non-iframe mode the body class is added by JS ~300 ms after load,
		   so variables would be undefined during the initial render.
		   FIX: extract the .tm-blocks-page { --var: value } block dynamically
		   and re-declare on :root so tokens are available from frame 0 —
		   no values are hardcoded here; they always reflect the source file. */
		if ( preg_match( '/\.tm-blocks-page\s*\{([\s\S]*?)\}/', $raw_css, $token_match ) ) {
			$settings['styles'][] = [
				'css'            => ":root {\n" . $token_match[1] . "}\n",
				'__unstableType' => 'plugin',
				'isGlobalStyles' => false,
			];
		}

		/* ── 2d. tm-blocks.css with selector transforms ──────────────────────
		   Transform 1 (184 selectors): body.tm-blocks-page main#main
		     → body.tm-blocks-page .editor-styles-wrapper
		   Transform 2 (41 selectors): body.tm-blocks-page <X> (no main#main)
		     → body.tm-blocks-page .editor-styles-wrapper <X>
		   Negative lookahead in Transform 2 prevents double-injection on
		   selectors already converted by Transform 1.

		   Transform 3 (standalone .tm-blocks-page selectors): adds specificity
		   by prefixing body so (.tm-blocks-page .X) → (body.tm-blocks-page .X),
		   raising specificity from (0,2,0) to (0,2,1). Negative lookbehind on
		   'body' prevents double-injection. The .tm-blocks-page variable block
		   at the top of the file becomes body.tm-blocks-page { } — in iframe
		   mode body has the class from PHP bodyClassName (frame 0); in
		   non-iframe mode JS adds it. Either way variables remain on :root too
		   (Step 2c), so there is no timing risk.                             */
		/* Transform 1 — drop the GeneratePress-only `main#main` ancestor.
		   In the editor the canvas body/div carries `tm-blocks-page` (iframe:
		   bodyClassName at frame 0; non-iframe: JS Section D), so
		   `body.tm-blocks-page` descendant scope both matches and carries
		   enough specificity to win inside the canvas. This restores the
		   behaviour documented in editor.css. The previous variant inserted
		   `.editor-styles-wrapper` as a *descendant* — but in iframe mode that
		   class is on the body itself, so the selector matched nothing and all
		   `main#main` typography silently failed in the editor. */
		$css = str_replace(
			'body.tm-blocks-page main#main ',
			'body.tm-blocks-page ',
			$raw_css
		);
		/* Transform 2 — standalone `.tm-blocks-page` → `body.tm-blocks-page`
		   (specificity bump so `.tm-blocks-page .X` layout rules beat
		   Gutenberg's own layout defaults). Negative lookbehind prevents
		   double-prefixing selectors that already begin with `body`. */
		$css = preg_replace(
			'/(?<![a-zA-Z0-9_-])\.tm-blocks-page(?=[\s.:#\[])/',
			'body.tm-blocks-page',
			$css
		);

		$settings['styles'][] = [
			'css'            => $css,
			'__unstableType' => 'plugin',
			'isGlobalStyles' => false,
		];
	}

	/* ── 2e. bodyClassName ───────────────────────────────────────────────────
	   PHP sets bodyClassName so Gutenberg adds tm-blocks-page to the iframe
	   body at load time (iframe mode). JS Section D handles non-iframe mode
	   and is also a fallback for async iframe insertion.                     */
	$post_id      = isset( $context->post->ID ) ? (int) $context->post->ID : 0;
	$body_classes = 'tm-blocks-page' . ( $post_id ? ' page-id-' . $post_id : '' );
	$existing     = isset( $settings['bodyClassName'] ) ? $settings['bodyClassName'] : '';
	$settings['bodyClassName'] = trim( $existing . ' ' . $body_classes );

	return $settings;

}, 999, 2 );  /* Priority 999 — runs after all other plugins/theme add their styles,
                so our entries sit at the END of $settings['styles'][]. WP renders
                that array as ordered <style> tags; last tag wins the cascade at equal
                specificity. The '2' (accepted_args, not the priority) is what allows
                the $context object to be received.                                    */


/* ── STEP 3: Extended block supports ── */
add_filter( 'block_type_metadata_settings', function ( $settings, $metadata ) {

	if ( isset( $settings['supports']['spacing'] ) ) {
		return $settings;
	}

	$container_blocks = [
		'core/group', 'core/columns', 'core/column',
		'core/cover', 'core/stack', 'core/row',
	];

	if ( isset( $metadata['name'] ) && in_array( $metadata['name'], $container_blocks, true ) ) {
		$settings['supports']['spacing'] = [
			'padding'  => true,
			'margin'   => true,
			'blockGap' => true,
		];
		$settings['supports']['color'] = [
			'background' => true,
			'text'       => true,
			'gradients'  => true,
		];
		$settings['supports']['dimensions'] = [
			'minHeight' => true,
		];
	}

	return $settings;

}, 10, 2 );
