<?php
/** Simulate Pods being unavailable for one local request, without changing plugin activation. */
$site = getenv( 'AGARWAL_TEST_WP' );
if ( PHP_SAPI !== 'cli' || ! $site || ! is_file( $site . '/wp-load.php' ) ) { exit( 1 ); }
require_once $site . '/wp-includes/plugin.php';
add_filter( 'option_active_plugins', function ( $plugins ) { return array_values( array_diff( $plugins, array( 'pods/init.php' ) ) ); } );
require $site . '/wp-load.php';
$test_database = ( defined( 'DB_ENGINE' ) && 'sqlite' === DB_ENGINE ) || ( '127.0.0.1:3307' === DB_HOST && 0 === strpos( DB_NAME, 'agarwal_audit_' ) );
if ( ! defined( 'AGARWAL_DISPOSABLE_TEST_SITE' ) || true !== AGARWAL_DISPOSABLE_TEST_SITE || '127.0.0.1' !== wp_parse_url( home_url(), PHP_URL_HOST ) || ! $test_database ) { exit( 1 ); }
$checks = 0;
function absent_check( $ok, $label ) { global $checks; if ( ! $ok ) { throw new RuntimeException( $label ); } ++$checks; echo "PASS: $label\n"; }
absent_check( ! function_exists( 'pods' ), 'Pods is absent in this isolated request.' );
absent_check( ! agarwal_upgrade_schema_ready(), 'Page conversion is disabled when required content types are absent.' );
absent_check( array() === agarwal_publication_catalog()['papers'], 'Unavailable publication types produce an empty catalog without a fatal error.' );
absent_check( strpos( do_blocks( agarwal_pattern_content( 'home' ) ), 'Image placeholder' ) !== false, 'Home remains renderable with image placeholders.' );
absent_check( strpos( do_blocks( agarwal_pattern_content( 'people' ) ), 'Photo placeholder' ) !== false, 'People remains renderable with a photo placeholder.' );
global $wpdb;
$active = maybe_unserialize( $wpdb->get_var( "SELECT option_value FROM {$wpdb->options} WHERE option_name='active_plugins'" ) );
absent_check( in_array( 'pods/init.php', $active, true ), 'The simulation did not deactivate Pods in the database.' );
echo "Completed $checks missing-plugin checks.\n";
