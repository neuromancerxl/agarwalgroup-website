<?php
/** Reproduce native unsynced-pattern editing using the metadata supplied from Penn. */
$site = getenv( 'AGARWAL_TEST_WP' ); $root = getenv( 'AGARWAL_TEST_FIXTURES' );
if ( ! $site || ! $root || ! is_file( $site . '/wp-load.php' ) ) { exit( 1 ); }
require $site . '/wp-load.php';
$database_ok = ( defined( 'DB_ENGINE' ) && 'sqlite' === DB_ENGINE ) || ( '127.0.0.1:3307' === DB_HOST && 0 === strpos( DB_NAME, 'agarwal_audit_' ) );
if ( ! defined( 'AGARWAL_DISPOSABLE_TEST_SITE' ) || true !== AGARWAL_DISPOSABLE_TEST_SITE || '127.0.0.1' !== wp_parse_url( home_url(), PHP_URL_HOST ) || ! $database_ok ) { exit( 1 ); }
wp_set_current_user( 1 );
$incoming = array( 'templateLock' => 'all', 'unchangedSetting' => 'preserve' );
$page_settings = agarwal_page_editor_settings( $incoming, new WP_Block_Editor_Context( array( 'post' => new WP_Post( (object) array( 'ID' => 0, 'post_type' => 'page' ) ) ) ) );
if ( true !== ( $page_settings['disableContentOnlyForUnsyncedPatterns'] ?? false ) || 'all' !== $page_settings['templateLock'] || 'preserve' !== $page_settings['unchangedSetting'] ) { throw new RuntimeException( 'Page settings must enable direct pattern editing without changing explicit locks or other settings.' ); }
foreach ( array( 'post', 'wp_block' ) as $type ) {
	$settings = agarwal_page_editor_settings( $incoming, new WP_Block_Editor_Context( array( 'post' => new WP_Post( (object) array( 'ID' => 0, 'post_type' => $type ) ) ) ) );
	if ( $settings !== $incoming ) { throw new RuntimeException( 'The Page opt-out must not change the ' . $type . ' editor.' ); }
}
$settings = agarwal_page_editor_settings( $incoming, new WP_Block_Editor_Context() );
if ( $settings !== $incoming ) { throw new RuntimeException( 'The Page opt-out must not change the Site Editor.' ); }
echo "PASS: Page-only pattern setting preserves explicit locks, other settings, and other editor contexts.\n";
$workflow = json_decode( file_get_contents( $root . '/workflow-pages.json' ), true ); $pages = array();
foreach ( array( 'research', 'people' ) as $slug ) {
	$source = get_post( $workflow['pages'][ $slug ]['id'] ); $blocks = parse_blocks( $source->post_content );
	if ( 'core/group' !== ( $blocks[0]['blockName'] ?? '' ) ) { throw new RuntimeException( 'Run the complete editor workflow first.' ); }
	$blocks[0]['attrs']['metadata'] = array( 'categories' => array( 'agarwal' ), 'patternName' => 'agarwal/' . $slug, 'name' => ucfirst( $slug ) . ' starting layout' );
	$existing = get_page_by_path( 'native-pattern-' . $slug );
	$id = wp_insert_post( array( 'ID' => $existing ? $existing->ID : 0, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Native pattern ' . ucfirst( $slug ), 'post_name' => 'native-pattern-' . $slug, 'post_content' => wp_slash( serialize_blocks( $blocks ) ) ) );
	$pages[ $slug ] = array( 'id' => $id, 'url' => get_permalink( $id ) );
}
file_put_contents( $root . '/native-pattern-pages.json', wp_json_encode( array( 'pages' => $pages ) ) );
echo "Created local Research/People pages with native patternName metadata.\n";
