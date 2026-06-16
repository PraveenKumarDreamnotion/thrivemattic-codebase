<?php
/**
 * Migrate glossary page: wp:group.tm-glossary-divider → tm/accent-line
 *
 * Replaces every:
 *   <!-- wp:group {"className":"tm-glossary-divider"} -->
 *   <div class="wp-block-group tm-glossary-divider"></div>
 *   <!-- /wp:group -->
 *
 * With the tm/accent-line block at matching visual specs:
 *   height: 2px, background: var(--olive-dim),
 *   full-width (100%), margin-top: 48px, margin-bottom: 36px
 *
 * CSS reference (tm-blocks.css):
 *   .tm-blocks-page .tm-glossary-divider {
 *     height: 2px !important;
 *     background: var(--olive-dim) !important;
 *     margin: 48px 0 36px !important;
 *   }
 *
 * Run:
 *   docker exec devkinsta_fpm bash -c "php /tmp/glossary-divider-to-accent-line.php"
 */

$m = new mysqli( 'devkinsta_db', 'root', 's7O72gIBZsd7bBjP', 'thrivemattic' );
if ( $m->connect_error ) {
	die( "Connect error: {$m->connect_error}\n" );
}
$m->set_charset( 'utf8mb4' );

/* ── Fetch post ── */
$r   = $m->query( "SELECT ID, post_content FROM wp_posts WHERE ID = 4591" );
$row = $r->fetch_assoc();
if ( ! $row ) { die( "Post 4591 not found\n" ); }

$post_id = (int) $row['ID'];
$content = $row['post_content'];

$before = substr_count( $content, 'tm-glossary-divider' );
echo "Post ID            : {$post_id}\n";
echo "Divider occurrences: {$before}\n\n";

/* ── Build the replacement block ──
   tm/accent-line attributes that reproduce the .tm-glossary-divider style:
     width: 100, widthUnit: '%'        → width: 100%
     height: 2                         → height: 2px  (thickness)
     background: 'var(--olive-dim)'    → matches .tm-glossary-divider bg
     borderRadius: 0                   → sharp edge (no border-radius)
     marginTop: 48                     → 48px top margin
     marginBottom: 36                  → 36px bottom margin
     (align, marginLeft, marginRight, customBackground, orientation omitted — defaults)

   Saved HTML is the static output of save() as React would serialize it.
   Style property order MUST match buildStyle() insertion order in editor.js:
     width → height → borderRadius → background → marginLeft → marginRight
     → marginTop (appended when >0) → marginBottom (appended when >0)
*/
$ACCENT = implode( "\n", [
	'<!-- wp:tm/accent-line {"width":100,"widthUnit":"%","height":2,"background":"var(--olive-dim)","borderRadius":0,"marginTop":48,"marginBottom":36} -->',
	'<div class="wp-block-tm-accent-line" style="width:100%;height:2px;border-radius:0px;background:var(--olive-dim);margin-left:auto;margin-right:auto;margin-top:48px;margin-bottom:36px"></div>',
	'<!-- /wp:tm/accent-line -->',
] );

/* ── Match the exact group block pattern (whitespace-tolerant) ── */
$PATTERN = '/<!-- wp:group \{"className":"tm-glossary-divider"\} -->\s*'
         . '<div class="wp-block-group tm-glossary-divider"><\/div>\s*'
         . '<!-- \/wp:group -->/';

$converted   = 0;
$new_content = preg_replace_callback(
	$PATTERN,
	function ( $m2 ) use ( $ACCENT, &$converted ) {
		$converted++;
		return $ACCENT;
	},
	$content
);

if ( $new_content === null ) {
	die( "preg_replace_callback error: " . preg_last_error() . "\n" );
}

$after = substr_count( $new_content, 'tm-glossary-divider' );

echo "wp:group dividers replaced : {$converted}\n";
echo "tm/accent-line blocks added : " . substr_count( $new_content, 'wp:tm/accent-line' ) . "\n";
echo "Remaining tm-glossary-divider: {$after}\n\n";

/* ── Update DB ── */
$stmt = $m->prepare( 'UPDATE wp_posts SET post_content = ?, post_modified = NOW(), post_modified_gmt = UTC_TIMESTAMP() WHERE ID = ?' );
$stmt->bind_param( 'si', $new_content, $post_id );
$stmt->execute();

echo ( $stmt->affected_rows > 0 )
	? "Database updated ✓\n"
	: "No rows changed (may already be up to date)\n";

$stmt->close();
$m->close();
