<?php
/**
 * Migrate glossary page: core/html → tm/content-html
 *
 * Converts every <!-- wp:html --> block on the glossary page to the
 * tm/content-html dynamic block, which renders its HTML directly in the
 * Gutenberg editor canvas (inheriting all injected tm-blocks.css styles)
 * instead of in a sandboxed iframe.
 *
 * Run inside the devkinsta_fpm container:
 *   docker exec devkinsta_fpm bash -c "php /tmp/glossary-html-to-content-html.php"
 *
 * Safe to re-run: the query targets post_name = 'glossary' only.
 */

$host = 'devkinsta_db';
$user = 'root';
$pass = 's7O72gIBZsd7bBjP';
$db   = 'thrivemattic';

$mysqli = new mysqli( $host, $user, $pass, $db );
if ( $mysqli->connect_error ) {
	die( "Connect error ({$mysqli->connect_errno}): {$mysqli->connect_error}\n" );
}
$mysqli->set_charset( 'utf8mb4' );

/* ── Find the glossary page ── */
$result = $mysqli->query(
	"SELECT ID, post_content
	 FROM wp_posts
	 WHERE post_name = 'glossary'
	   AND post_status = 'publish'
	   AND post_type = 'page'
	 LIMIT 1"
);
if ( ! $result || $result->num_rows === 0 ) {
	die( "Error: glossary page not found (post_name='glossary', status='publish', type='page').\n" );
}

$row     = $result->fetch_assoc();
$post_id = (int) $row['ID'];
$content = $row['post_content'];

$original_core_html = substr_count( $content, '<!-- wp:html -->' );

echo "Glossary page ID   : {$post_id}\n";
echo "Content length     : " . strlen( $content ) . " bytes\n";
echo "core/html blocks   : {$original_core_html}\n\n";

if ( $original_core_html === 0 ) {
	echo "Nothing to convert — no core/html blocks found.\n";
	$mysqli->close();
	exit( 0 );
}

/* ── Convert each <!-- wp:html --> block ──
   Pattern: <!-- wp:html --> (any content, non-greedy) <!-- /wp:html -->
   Replacement: tm/content-html self-closing block with HTML in JSON attribute.

   JSON flags:
   • JSON_UNESCAPED_UNICODE  — keep multibyte chars as-is (no \uXXXX bloat)
   • JSON_UNESCAPED_SLASHES  — keep / as / (e.g. </div> not <\/div>)
   • JSON_HEX_TAG            — encode < as < and > as >
     This prevents --> from appearing literally inside the block comment,
     which would confuse the WordPress block comment parser. PHP json_decode
     restores these back to < and > before passing to render_callback.
*/
$converted = 0;
$new_content = preg_replace_callback(
	'/<!-- wp:html -->([\s\S]*?)<!-- \/wp:html -->/',
	function ( $m ) use ( &$converted ) {
		$html     = trim( $m[1] );
		$json_val = json_encode(
			$html,
			JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG
		);
		$converted++;
		/* Self-closing block ( /-->) — save()=null, no inner HTML needed */
		return '<!-- wp:tm/content-html {"content":' . $json_val . '} /-->';
	},
	$content
);

if ( $new_content === null ) {
	die( "preg_replace_callback error code: " . preg_last_error() . "\n" );
}

echo "Blocks converted   : {$converted}\n";
echo "Remaining wp:html  : " . substr_count( $new_content, '<!-- wp:html -->' ) . "\n";
echo "tm/content-html    : " . substr_count( $new_content, '<!-- wp:tm/content-html' ) . "\n";
echo "New content length : " . strlen( $new_content ) . " bytes\n\n";

/* ── Update the database ── */
$stmt = $mysqli->prepare( 'UPDATE wp_posts SET post_content = ? WHERE ID = ?' );
if ( ! $stmt ) {
	die( "Prepare failed: " . $mysqli->error . "\n" );
}
$stmt->bind_param( 'si', $new_content, $post_id );
$stmt->execute();

if ( $stmt->error ) {
	echo "Update failed: {$stmt->error}\n";
} elseif ( $stmt->affected_rows > 0 ) {
	echo "Database updated successfully ✓\n";
} else {
	echo "No rows changed (content was already up to date).\n";
}

$stmt->close();

/* ── Clear the post cache so WordPress picks up the new content ── */
$mysqli->query( "DELETE FROM wp_postmeta WHERE post_id = {$post_id} AND meta_key = '_edit_lock'" );
$mysqli->query( "DELETE FROM wp_options WHERE option_name LIKE '%_transient_post_{$post_id}%'" );

echo "Post cache cleared ✓\n";

$mysqli->close();
