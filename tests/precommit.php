<?php
/** Boundary, privacy, and upgrade checks for an explicitly marked disposable site. */
$site = getenv( 'AGARWAL_TEST_WP' );
if ( ! $site || ! is_file( $site . '/wp-load.php' ) ) { exit( 1 ); }
require $site . '/wp-load.php';
$test_database = ( defined( 'DB_ENGINE' ) && 'sqlite' === DB_ENGINE ) || ( '127.0.0.1:3307' === DB_HOST && 0 === strpos( DB_NAME, 'agarwal_audit_' ) );
if ( ! defined( 'AGARWAL_DISPOSABLE_TEST_SITE' ) || true !== AGARWAL_DISPOSABLE_TEST_SITE || '127.0.0.1' !== wp_parse_url( home_url(), PHP_URL_HOST ) || ! $test_database ) { exit( 1 ); }
wp_set_current_user( 1 );
$checks = 0; $failed = array(); $temporary = array();
function audit_check( $condition, $label ) {
	global $checks, $failed; ++$checks;
	if ( ! $condition ) { $failed[] = $label; echo 'FAIL: ' . $label . "\n"; }
	else { echo 'PASS: ' . $label . "\n"; }
}
function audit_post( $type, $status, $meta = array(), $extra = array() ) {
	global $temporary;
	$id = wp_insert_post( array_merge( array( 'post_type' => $type, 'post_status' => $status, 'post_title' => 'Precommit fixture', 'meta_input' => $meta ), $extra ), true );
	if ( is_wp_error( $id ) ) { throw new RuntimeException( $id->get_error_message() ); }
	$temporary[] = $id; return $id;
}

$protected = audit_post( 'publication', 'publish', array( 'ag_paper_name' => 'Hidden protected paper', 'ag_publication_year' => 2026 ), array( 'post_password' => 'fixture-only' ) );
$future = audit_post( 'publication', 'future', array( 'ag_paper_name' => 'Hidden scheduled paper' ), array( 'post_date' => '2099-01-01 12:00:00' ) );
$blank = audit_post( 'publication', 'publish' );
$papers = array_column( agarwal_publication_catalog()['papers'], null, 'id' );
audit_check( ! isset( $papers[ $protected ], $papers[ $future ] ) && ! isset( $papers[ $protected ] ) && ! isset( $papers[ $future ] ), 'Protected and scheduled papers are excluded from the public catalog.' );
audit_check( ! isset( $papers[ $blank ] ), 'An incomplete record without its public Name is not exposed as an identifier.' );
audit_check( null === agarwal_published_record( $protected, 'publication' ), 'A direct selection cannot bypass password protection.' );
$choices = agarwal_editor_choices()->get_data();
audit_check( ! in_array( (string) $protected, array_column( $choices['publication'], 'value' ), true ), 'Protected records are not offered in editor choices.' );
audit_check( null === agarwal_published_record( array_key_first( $papers ), 'media_card' ), 'A publication ID cannot be used as a Media Card.' );

$hostile = audit_post( 'publication', 'publish', array( 'ag_paper_name' => 'In<sub onclick="bad()">2</sub><img src=x onerror=bad()><script>bad()</script>', 'ag_authors' => 'Test Person', 'ag_journal' => 'Boundary journal', 'ag_publication_year' => 2026, 'ag_article_url' => 'javascript:bad()' ) );
$by_id = array_column( agarwal_publication_catalog()['papers'], null, 'id' );
$html = agarwal_paper_markup( $by_id[ $hostile ] );
audit_check( false === strpos( $html, '<script' ) && false === strpos( $html, '<img' ) && false === strpos( $html, 'onclick=' ), 'Paper names cannot inject executable elements or attributes.' );
audit_check( false === strpos( $html, 'href="javascript:' ) && false === strpos( $html, '<a ' ), 'An unsafe paper URL becomes plain title text.' );
$bad_news = audit_post( 'lab_news', 'publish', array( 'ag_news_name' => 'News <sup onmouseover="bad()">2</sup>', 'ag_news_date' => '2026-12-19', 'ag_news_content' => '<script>bad()</script>Text', 'ag_news_url' => 'data:text/html,bad' ) );
$news = array_column( agarwal_news_records(), null, 'id' ); $html = agarwal_news_markup( $news[ $bad_news ] );
audit_check( false === strpos( $html, '<script' ) && false === strpos( $html, 'onmouseover' ) && false === strpos( $html, '<a ' ), 'News content and unsafe URLs are handled safely.' );

$cards = agarwal_records( 'media_card' ); $attachment = agarwal_media_attachment( $cards[0]->ID );
$empty_media = audit_post( 'media_card', 'publish', array( 'ag_caption_bold' => '', 'ag_caption_text' => '', 'ag_caption_link_text' => '', 'ag_background_color' => '#ffffff;bad()' ) );
pods( 'media_card', $empty_media )->save( 'ag_image', $attachment );
$html = render_block( agarwal_dynamic_block( 'media', array( 'mediaId' => (string) $empty_media, 'placement' => 'research' ) ) );
audit_check( strpos( $html, '<img' ) !== false && false === strpos( $html, '<figcaption' ), 'Image-only Media Cards need no caption fields.' );
audit_check( false === strpos( $html, 'bad()' ), 'Invalid background-color data cannot become CSS.' );
$empty_image = audit_post( 'media_card', 'publish', array( 'ag_caption_text' => 'No file yet' ) );
audit_check( strpos( render_block( agarwal_dynamic_block( 'media', array( 'mediaId' => (string) $empty_image ) ) ), 'Image placeholder' ) !== false, 'A published card without an image uses a placeholder.' );

$_GET = array( 'ag_search' => 'no-matching-fixture-xyz' );
$empty = render_block( agarwal_dynamic_block( 'publications' ) );
audit_check( substr_count( $empty, 'class="paper-row"' ) === 0 && strpos( $empty, 'No papers match' ) !== false, 'No-match publication search has an explicit empty state.' );
$_GET = array( 'ag_topic' => 'not-a-real-topic', 'ag_page' => '999999999' );
$page = render_block( agarwal_dynamic_block( 'publications' ) );
audit_check( substr_count( $page, 'class="paper-row"' ) > 0 && substr_count( $page, 'class="paper-row"' ) <= 10, 'Invalid topics and oversized pages clamp to a valid catalog page.' );
for ( $i = 1; $i <= 11; ++$i ) { audit_post( 'lab_news', 'publish', array( 'ag_news_name' => 'Pagination fixture ' . $i, 'ag_news_date' => sprintf( '2020-01-%02d', $i ) ) ); }
$_GET = array(); $page = render_block( agarwal_dynamic_block( 'news', array( 'mode' => 'catalog' ) ) );
audit_check( 10 === substr_count( $page, '<article>' ), 'News catalog enforces ten stories on the first page.' );
$_GET = array( 'ag_news_page' => '9999999' ); $page = render_block( agarwal_dynamic_block( 'news', array( 'mode' => 'catalog' ) ) );
audit_check( substr_count( $page, '<article>' ) > 0 && substr_count( $page, '<article>' ) < 10, 'News pagination clamps to the populated last page.' );
$_GET = array();

$source = audit_post( 'page', 'publish', array(), array( 'post_content' => '<p>Stable source.</p>' ) );
$wrong_draft = audit_post( 'post', 'draft', array(), array( 'post_content' => '<p>Wrong record type.</p>' ) );
update_post_meta( $source, '_agarwal_preview_id', $wrong_draft );
update_post_meta( $wrong_draft, '_agarwal_source_id', $source );
update_post_meta( $wrong_draft, '_agarwal_source_hash', hash( 'sha256', get_post( $source )->post_content ) );
audit_check( is_wp_error( agarwal_apply_reviewed_preview( $source ) ), 'Apply refuses a preview that is not a Page draft.' );

$legacy = audit_post( 'post', 'publish', array( 'agarwal_news_url' => array( 'unexpected' ) ) );
try {
	$legacy_html = apply_filters( 'render_block_core/post-title', '<h2><a href="https://example.test">Legacy title</a></h2>', array( 'attrs' => array( 'isLink' => true ) ), (object) array( 'context' => array( 'postId' => $legacy ) ) );
	audit_check( strpos( $legacy_html, 'Legacy title' ) !== false, 'Malformed legacy News metadata cannot crash a page.' );
} catch ( Throwable $error ) { audit_check( false, 'Malformed legacy News metadata cannot crash a page.' ); }

$users = array();
foreach ( array( 'subscriber' => false, 'author' => false, 'editor' => true ) as $role => $allowed ) {
	$username = 'audit_' . $role . '_' . wp_rand( 10000, 99999 );
	$id = wp_insert_user( array( 'user_login' => $username, 'user_pass' => wp_generate_password( 32 ), 'role' => $role ) );
	if ( is_wp_error( $id ) ) { throw new RuntimeException( $id->get_error_message() ); }
	$users[] = $id; wp_set_current_user( $id );
	$response = rest_do_request( new WP_REST_Request( 'GET', '/agarwal/v1/choices' ) );
	audit_check( $allowed ? 200 === $response->get_status() : $response->get_status() >= 400, 'Editor choices enforce the ' . $role . ' role.' );
	$request = new WP_REST_Request( 'POST', '/agarwal/v1/editor-layout' ); $request->set_param( 'postId', $source ); $request->set_param( 'content', get_post( $source )->post_content );
	$response = rest_do_request( $request );
	audit_check( $allowed ? 200 === $response->get_status() : $response->get_status() >= 400, 'Edit Page preparation enforces the ' . $role . ' role.' );
	if ( ! $allowed ) { audit_check( is_wp_error( agarwal_apply_reviewed_preview( $source ) ), 'Page conversion refuses the ' . $role . ' role.' ); }
}
wp_set_current_user( 1 );
$existing = array(); foreach ( agarwal_starter_pages() as $slug => $label ) { $post = get_page_by_path( $slug ); if ( $post ) { $existing[ $post->ID ] = $post->post_content; } }
agarwal_create_starter_content( false, false );
$same = true; foreach ( $existing as $id => $content ) { if ( get_post( $id )->post_content !== $content ) { $same = false; } }
audit_check( $same, 'Repeated fresh-install setup preserves every existing page.' );
require_once ABSPATH . 'wp-admin/includes/user.php';
foreach ( $users as $id ) { wp_delete_user( $id ); }
foreach ( $temporary as $id ) { wp_delete_post( $id, true ); }
echo 'Completed ' . $checks . ' boundary checks; ' . count( $failed ) . " failed.\n";
exit( $failed ? 1 : 0 );
