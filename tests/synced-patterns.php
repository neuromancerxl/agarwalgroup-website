<?php
/** Exercise shared-layout preparation only on a marked disposable WordPress database. */
$site = getenv( 'AGARWAL_TEST_WP' );
if ( ! $site || ! is_file( $site . '/wp-load.php' ) ) { exit( 1 ); }
require $site . '/wp-load.php';
$database_ok = ( defined( 'DB_ENGINE' ) && 'sqlite' === DB_ENGINE ) || ( '127.0.0.1:3307' === DB_HOST && 0 === strpos( DB_NAME, 'agarwal_audit_' ) );
if ( ! defined( 'AGARWAL_DISPOSABLE_TEST_SITE' ) || true !== AGARWAL_DISPOSABLE_TEST_SITE || '127.0.0.1' !== wp_parse_url( home_url(), PHP_URL_HOST ) || ! $database_ok ) { exit( 1 ); }
wp_set_current_user( 1 ); $checks = 0; $temporary = array();
function synced_check( $ok, $label ) { global $checks; if ( ! $ok ) { throw new RuntimeException( $label ); } ++$checks; echo "PASS: $label\n"; }
function synced_fixture( $content, $extra = array() ) {
	global $temporary;
	$id = wp_insert_post( array_merge( array( 'post_type' => 'wp_block', 'post_status' => 'publish', 'post_title' => 'Disposable shared layout', 'post_content' => wp_slash( $content ) ), $extra ) );
	if ( ! $id || is_wp_error( $id ) ) { throw new RuntimeException( 'Could not create local pattern fixture.' ); }
	$temporary[] = $id; return $id;
}
function synced_reference( $id, $extra = array() ) { return serialize_block( array( 'blockName' => 'core/block', 'attrs' => array_merge( array( 'ref' => $id ), $extra ), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ) ); }
try {
	$layout = agarwal_pattern_content( 'research' );
	$pattern = synced_fixture( $layout ); $source = get_post( $pattern )->post_content;
	$prepared = agarwal_editor_prepare_content( synced_reference( $pattern ) );
	synced_check( $prepared['changed'] && false === strpos( $prepared['content'], 'wp:block ' ), 'A current Research pattern detaches even when its cards are already dynamic.' );
	synced_check( false !== strpos( $prepared['content'], 'wp:agarwal/media' ) && false !== strpos( $prepared['content'], 'wp:agarwal/paper-list' ), 'Media and selected-paper controls survive the page-local copy.' );
	synced_check( ! agarwal_editor_prepare_content( $prepared['content'] )['changed'], 'A detached current layout is stable on the next editor open.' );
	synced_check( get_post( $pattern )->post_content === $source, 'Preparing a page never changes the shared pattern.' );
	$other = '<!-- wp:paragraph --><p>A separate shared notice.</p><!-- /wp:paragraph -->';
	$notice = synced_fixture( $other ); $notice_ref = synced_reference( $notice );
	synced_check( agarwal_editor_prepare_content( $notice_ref )['content'] === $notice_ref, 'Unrelated shared patterns stay synced.' );
	$home = synced_fixture( agarwal_pattern_content( 'home' ) ); $home_ref = synced_reference( $home );
	synced_check( agarwal_editor_prepare_content( $home_ref )['content'] === $home_ref, 'The working Home layout is outside this Research/People detachment change.' );
	$wrapper = synced_fixture( synced_reference( $pattern ) );
	synced_check( false === strpos( agarwal_editor_prepare_content( synced_reference( $wrapper ) )['content'], 'wp:block ' ), 'A Research layout inside nested shared wrappers becomes editable too.' );
	$mixed = synced_fixture( $layout . $notice_ref ); $mixed_copy = agarwal_editor_prepare_content( synced_reference( $mixed ) );
	synced_check( false !== strpos( $mixed_copy['content'], $notice_ref ) && ! agarwal_editor_prepare_content( $mixed_copy['content'] )['changed'], 'An unrelated nested notice remains linked and preparation stays idempotent.' );
	foreach ( array( 'draft', 'private', 'trash' ) as $status ) {
		$id = synced_fixture( $layout, array( 'post_status' => $status ) ); $reference = synced_reference( $id );
		synced_check( agarwal_editor_prepare_content( $reference )['content'] === $reference, $status . ' pattern content is not copied into a page.' );
	}
	$id = synced_fixture( $layout, array( 'post_password' => 'disposable-protected-pattern' ) ); $reference = synced_reference( $id );
	synced_check( agarwal_editor_prepare_content( $reference )['content'] === $reference, 'Password-protected shared content is not expanded.' );
	$id = synced_fixture( $layout, array( 'post_type' => 'page' ) ); $reference = synced_reference( $id );
	synced_check( agarwal_editor_prepare_content( $reference )['content'] === $reference, 'A reference cannot read an ordinary Page as a shared pattern.' );
	foreach ( array( 'content', 'overrides' ) as $key ) {
		$reference = synced_reference( $pattern, array( $key => array( 'heading' => array( 'content' => 'An overridden title' ) ) ) );
		synced_check( agarwal_editor_prepare_content( $reference )['content'] === $reference, $key . ' values are preserved instead of silently replaced by shared defaults.' );
	}
	$self = synced_fixture( '' ); wp_update_post( array( 'ID' => $self, 'post_content' => wp_slash( $layout . synced_reference( $self ) ) ) ); $reference = synced_reference( $self );
	synced_check( agarwal_editor_prepare_content( $reference )['content'] === $reference, 'Self-referencing patterns remain intact without recursive expansion.' );
	$first = synced_fixture( '' ); $second = synced_fixture( $layout . synced_reference( $first ) );
	wp_update_post( array( 'ID' => $first, 'post_content' => wp_slash( synced_reference( $second ) ) ) ); $reference = synced_reference( $first );
	synced_check( agarwal_editor_prepare_content( $reference )['content'] === $reference, 'Indirect reference cycles cannot repeatedly dirty the page.' );
	echo "Completed $checks synced-pattern checks.\n";
} finally { foreach ( $temporary as $id ) { wp_delete_post( $id, true ); } }
