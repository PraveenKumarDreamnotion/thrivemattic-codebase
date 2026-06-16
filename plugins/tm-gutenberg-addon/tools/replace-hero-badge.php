<?php
/**
 * One-time script: replace the wp:html hero badge block on the AI Content Engine
 * page (ID 4324) with the native tm/hero-badge Gutenberg block.
 *
 * Run via: wp --allow-root --skip-plugins eval-file /tmp/replace-hero-badge.php
 */

$post_id = 4324;
$post    = get_post( $post_id );

if ( ! $post ) {
	echo "ERROR: post $post_id not found.\n";
	exit( 1 );
}

$content = $post->post_content;

// Locate the existing custom HTML block — match both CRLF and LF line endings.
$old_pattern = '<!-- wp:html -->'
	. "\n"
	. '<div class="tm-hero-badge_outer" style="text-align:center;">'
	. "\n"
	. '<div class="tm-hero-badge"><span class="tm-hero-badge-dot"></span><span class="tm-hero-badge-text">Delivered in 48h &middot; You Own Everything</span></div>'
	. "\n"
	. '</div>'
	. "\n"
	. '<!-- /wp:html -->';

// Also try the literal · character (UTF-8 U+00B7)
$old_literal = '<!-- wp:html -->'
	. "\n"
	. '<div class="tm-hero-badge_outer" style="text-align:center;">'
	. "\n"
	. '<div class="tm-hero-badge"><span class="tm-hero-badge-dot"></span><span class="tm-hero-badge-text">Delivered in 48h · You Own Everything</span></div>'
	. "\n"
	. '</div>'
	. "\n"
	. '<!-- /wp:html -->';

// The new native block. The save() output must match exactly what the JS
// save() function produces. Style uses React camelCase → kebab-case conversion
// (textAlign → text-align) and no spaces around colon.
$new_block = '<!-- wp:tm/hero-badge {"text":"Delivered in 48h · You Own Everything","textAlign":"center"} -->'
	. "\n"
	. '<div class="tm-hero-badge_outer" style="text-align:center;"><div class="tm-hero-badge"><span class="tm-hero-badge-dot"></span><span class="tm-hero-badge-text">Delivered in 48h · You Own Everything</span></div></div>'
	. "\n"
	. '<!-- /wp:tm/hero-badge -->';

// Try entity-encoded version first
if ( strpos( $content, $old_pattern ) !== false ) {
	$new_content = str_replace( $old_pattern, $new_block, $content );
	echo "Matched entity-encoded version.\n";
} elseif ( strpos( $content, $old_literal ) !== false ) {
	$new_content = str_replace( $old_literal, $new_block, $content );
	echo "Matched literal · version.\n";
} else {
	// Fallback: regex match ignoring exact whitespace and entity encoding
	$pattern = '#<!-- wp:html -->\s*<div class="tm-hero-badge_outer"[^>]*>[^<]*<div class="tm-hero-badge">.*?</div>\s*</div>\s*<!-- /wp:html -->#s';
	if ( preg_match( $pattern, $content, $matches ) ) {
		echo "Regex matched: " . substr( $matches[0], 0, 100 ) . "...\n";
		$new_content = preg_replace( $pattern, $new_block, $content );
	} else {
		echo "ERROR: Could not find the HTML block in post content.\n";
		echo "First 500 chars of content:\n";
		echo substr( $content, 0, 500 ) . "\n";
		exit( 1 );
	}
}

if ( ! isset( $new_content ) || $new_content === $content ) {
	echo "ERROR: Replacement produced no change.\n";
	exit( 1 );
}

$result = wp_update_post( [
	'ID'           => $post_id,
	'post_content' => $new_content,
] );

if ( is_wp_error( $result ) ) {
	echo "ERROR updating post: " . $result->get_error_message() . "\n";
	exit( 1 );
}

echo "SUCCESS: Post $post_id updated. HTML block replaced with tm/hero-badge.\n";

// Verify
$verify = get_post_field( 'post_content', $post_id );
if ( strpos( $verify, '<!-- wp:tm/hero-badge' ) !== false ) {
	echo "VERIFIED: tm/hero-badge block is now in the post content.\n";
} else {
	echo "WARNING: Block marker not found after update — check manually.\n";
}
