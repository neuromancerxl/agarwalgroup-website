<?php
/** Add saved pre-conversion layouts only to the explicitly disposable local test site. */
$site = getenv( 'AGARWAL_TEST_WP' );
if ( ! $site || ! is_file( $site . '/wp-load.php' ) ) { exit( 1 ); }
require $site . '/wp-load.php';
$test_database = ( defined( 'DB_ENGINE' ) && 'sqlite' === DB_ENGINE ) || ( '127.0.0.1:3307' === DB_HOST && 0 === strpos( DB_NAME, 'agarwal_audit_' ) );
if ( ! defined( 'AGARWAL_DISPOSABLE_TEST_SITE' ) || true !== AGARWAL_DISPOSABLE_TEST_SITE || '127.0.0.1' !== wp_parse_url( home_url(), PHP_URL_HOST ) || ! $test_database ) { exit( 1 ); }
$root = getenv( 'AGARWAL_TEST_FIXTURES' );
if ( ! $root || ! is_file( $root . '/old-people.php' ) ) { exit( 1 ); }
wp_set_current_user( 1 );
function agarwal_starter_image( $filename, $alt, $caption = '', $class_name = '', $href = '' ) {
	$html = '<figure class="wp-block-image ' . esc_attr( $class_name ) . '"><img src="' . esc_url( get_theme_file_uri( 'images/' . $filename ) ) . '" alt="' . esc_attr( $alt ) . '"/>' . ( $caption ? '<figcaption class="wp-element-caption">' . wp_kses_post( $caption ) . '</figcaption>' : '' ) . '</figure>';
	return serialize_block( array( 'blockName' => 'core/image', 'attrs' => array( 'className' => $class_name ), 'innerBlocks' => array(), 'innerHTML' => $html, 'innerContent' => array( $html ) ) );
}
$pages = array();
foreach ( array( 'home', 'people', 'research', 'news' ) as $slug ) {
	ob_start(); include $root . '/old-' . $slug . '.php'; $content = trim( ob_get_clean() );
	$existing = get_page_by_path( 'patch-legacy-' . $slug );
	$id = wp_insert_post( array( 'ID' => $existing ? $existing->ID : 0, 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'patch-legacy-' . $slug, 'post_title' => 'Saved layout: ' . $slug, 'post_content' => wp_slash( $content ) ) );
	$pages[ $slug ] = array( 'id' => $id, 'url' => get_permalink( $id ) );
}
file_put_contents( $root . '/patch-pages.json', wp_json_encode( $pages ) );
echo "Saved-layout browser fixtures ready.\n";
