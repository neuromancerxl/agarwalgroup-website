<?php
/** Private CLI state reader for the localhost HTTP audit. Never a public endpoint. */
$site = getenv( 'AGARWAL_TEST_WP' ); $fixtures = getenv( 'AGARWAL_BROWSER_FIXTURES' );
if ( PHP_SAPI !== 'cli' || ! $site || ! $fixtures || ! is_file( $site . '/wp-load.php' ) ) { exit( 1 ); }
$_SERVER['REQUEST_METHOD'] = 'GET';
foreach ( json_decode( file_get_contents( $fixtures . '/cookies.json' ), true ) as $cookie ) { $_COOKIE[ $cookie['name'] ] = $cookie['value']; }
require $site . '/wp-load.php';
$test_database = ( defined( 'DB_ENGINE' ) && 'sqlite' === DB_ENGINE ) || ( '127.0.0.1:3307' === DB_HOST && 0 === strpos( DB_NAME, 'agarwal_audit_' ) );
if ( ! defined( 'AGARWAL_DISPOSABLE_TEST_SITE' ) || true !== AGARWAL_DISPOSABLE_TEST_SITE || '127.0.0.1' !== wp_parse_url( home_url(), PHP_URL_HOST ) || ! $test_database ) { exit( 1 ); }
wp_set_current_user( 1 );
$action = $argv[1] ?? ''; $id = absint( $argv[2] ?? 0 );
if ( 'source' === $action ) {
	$post = get_post( $id );
	echo wp_json_encode( array( 'id' => $id, 'content' => $post->post_content, 'hash' => hash( 'sha256', $post->post_content ), 'status' => $post->post_status, 'title' => $post->post_title, 'url' => get_permalink( $id ), 'draft' => absint( get_post_meta( $id, '_agarwal_preview_id', true ) ) ) );
} elseif ( 'nonce' === $action ) { echo wp_json_encode( wp_create_nonce( 'wp_rest' ) ); }
elseif ( 'records' === $action ) {
	global $wpdb;
	$rows = $wpdb->get_results( "SELECT * FROM {$wpdb->posts} WHERE post_type IN ('publication','person','lab_news','media_card','attachment') ORDER BY ID", ARRAY_A );
	$data = array(); foreach ( $rows as $row ) { $data[] = array( $row, get_post_meta( $row['ID'] ) ); }
	echo wp_json_encode( array( 'count' => count( $rows ), 'hash' => hash( 'sha256', serialize( $data ) ) ) );
} else { exit( 1 ); }
