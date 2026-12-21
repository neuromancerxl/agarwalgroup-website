<?php
/** An explicit, repeatable setup action; theme activation never imports content. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function agarwal_setup_menu() {
	add_theme_page( __( 'Agarwal theme setup', 'agarwal-group' ), __( 'Agarwal setup', 'agarwal-group' ), 'manage_options', 'agarwal-setup', 'agarwal_setup_screen' );
}
add_action( 'admin_menu', 'agarwal_setup_menu' );

function agarwal_starter_pages() {
	return array( 'home' => 'Home', 'research' => 'Research', 'publications' => 'Publications', 'people' => 'People', 'news' => 'News', 'contact' => 'Contact' );
}

function agarwal_pattern_content( $name ) {
	$allowed = array_merge( array_keys( agarwal_starter_pages() ), array( 'header', 'footer' ) );
	if ( ! in_array( $name, $allowed, true ) ) {
		return '';
	}
	ob_start();
	include get_theme_file_path( 'patterns/' . $name . '.php' );
	return trim( ob_get_clean() );
}

/** The Penn Engineering logo is the only bundled image. Content images come from WordPress. */
function agarwal_theme_logo() {
 $url = get_theme_file_uri( 'images/penn-engineering.png' );
 $href = 'https://www.seas.upenn.edu/';
 $attrs = array( 'sizeSlug' => 'full', 'linkDestination' => 'custom', 'href' => $href, 'linkTarget' => '_blank', 'rel' => 'noopener' );
 $html = '<figure class="wp-block-image size-full"><a href="' . esc_url( $href ) . '" target="_blank" rel="noopener"><img src="' . esc_url( $url ) . '" alt="Penn Engineering"/></a></figure>';
 return serialize_block( array( 'blockName' => 'core/image', 'attrs' => $attrs, 'innerBlocks' => array(), 'innerHTML' => $html, 'innerContent' => array( $html ) ) );
}

/** Fresh installations get empty record selectors; existing pages are never overwritten. */
function agarwal_create_starter_content( $publish = false, $make_home = false ) {
 if ( ! current_user_can( 'manage_options' ) ) { return new WP_Error( 'agarwal_permissions', 'Administrator permissions are required.' ); }
 $pages = array();
 foreach ( agarwal_starter_pages() as $slug => $title ) {
  $existing = get_page_by_path( $slug, OBJECT, 'page' );
  if ( $existing ) { $pages[ $slug ] = $existing->ID; continue; }
  $id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => $publish ? 'publish' : 'draft', 'post_name' => $slug, 'post_title' => $title, 'post_content' => wp_slash( agarwal_pattern_content( $slug ) ), 'comment_status' => 'closed' ), true );
  if ( is_wp_error( $id ) ) { return $id; }
  $pages[ $slug ] = $id;
 }
 if ( $make_home && 'publish' === get_post_status( $pages['home'] ) ) { update_option( 'show_on_front', 'page' ); update_option( 'page_on_front', $pages['home'] ); }
 return $pages;
}

function agarwal_setup_screen() {
 if ( ! current_user_can( 'manage_options' ) ) { return; }
 $result = null;
 if ( isset( $_POST['agarwal_setup'] ) ) {
  check_admin_referer( 'agarwal_setup' );
  $result = agarwal_create_starter_content( ! empty( $_POST['publish_starters'] ), ! empty( $_POST['make_home'] ) );
 }
 echo '<div class="wrap"><h1>Agarwal setup</h1><p>Existing site? Use <a href="' . esc_url( admin_url( 'themes.php?page=agarwal-content-update' ) ) . '">Agarwal content update</a> to preview and convert saved page selections. Deploying the theme does not rewrite your pages.</p>';
 if ( is_wp_error( $result ) ) { echo '<div class="notice notice-error"><p>' . esc_html( $result->get_error_message() ) . '</p></div>'; }
 elseif ( is_array( $result ) ) { echo '<div class="notice notice-success"><p>Missing pages created. Existing pages and all Pods records were preserved.</p></div>'; }
 echo '<h2>New installation only</h2><p>Create missing page layouts with empty Pods selectors. No publication, people, news, or media records are seeded.</p><form method="post">';
 wp_nonce_field( 'agarwal_setup' );
 echo '<p><label><input type="checkbox" name="publish_starters" value="1"> Publish newly created pages</label></p><p><label><input type="checkbox" name="make_home" value="1"> Use the published Home page as front page</label></p>';
 submit_button( 'Create missing pages', 'secondary', 'agarwal_setup' );
 echo '</form></div>';
}
