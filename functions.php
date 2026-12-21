<?php
/** Theme setup and asset loading. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/inc/content.php';
require_once __DIR__ . '/inc/publications.php';
require_once __DIR__ . '/inc/setup.php';
require_once __DIR__ . '/inc/legacy.php';
require_once __DIR__ . '/inc/migration.php';
require_once __DIR__ . '/inc/editor.php';

function agarwal_theme_setup() {
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'editor-styles' );
	add_editor_style( array( 'style.css', 'editor.css' ) );
	add_theme_support( 'responsive-embeds' );
	register_block_pattern_category( 'agarwal', array( 'label' => __( 'Agarwal Group', 'agarwal-group' ) ) );
}
add_action( 'after_setup_theme', 'agarwal_theme_setup' );

function agarwal_asset_version( $file ) {
	return (string) filemtime( get_theme_file_path( $file ) );
}

function agarwal_enqueue_assets() {
	wp_enqueue_style( 'agarwal-theme', get_stylesheet_uri(), array(), agarwal_asset_version( 'style.css' ) );
	wp_enqueue_script( 'agarwal-site', get_theme_file_uri( 'script.js' ), array(), agarwal_asset_version( 'script.js' ), true );
}
add_action( 'wp_enqueue_scripts', 'agarwal_enqueue_assets' );

/** Keep saved menu links, but replace the native modal with a frontend disclosure. */
function agarwal_prepare_header_navigation( $block ) {
	if ( 'core/navigation' !== $block['blockName'] || empty( $block['attrs']['className'] ) ) {
		return $block;
	}
	$classes = preg_split( '/\s+/', trim( $block['attrs']['className'] ) );
	if ( ! in_array( 'main-nav', $classes, true ) ) {
		return $block;
	}
	$block['attrs']['overlayMenu']  = 'never';
	$block['attrs']['isResponsive'] = false;
	return $block;
}
add_filter( 'render_block_data', 'agarwal_prepare_header_navigation' );

/** Suppress obsolete editorial notes in saved layouts without rewriting page content. */
add_filter( 'render_block_core/paragraph', function ( $content, $block ) {
	$classes = preg_split( '/\s+/', $block['attrs']['className'] ?? '' );
	if ( in_array( 'people-note', $classes, true ) && preg_match( '/\b(?:portraits?|biographies|photos?)\b.*\bplaceholders?\b|^\s*Placeholder entries pending the approved alumni list\.?\s*$/i', wp_strip_all_tags( $content ) ) ) { return ''; }
	return $content;
}, 10, 2 );

/** Apply approved header wording even when WordPress has a saved header/navigation override. */
add_filter( 'render_block_data', function ( $block ) {
	if ( 'core/navigation-link' === $block['blockName'] && 'HOME' === ( $block['attrs']['label'] ?? '' ) ) {
		$block['attrs']['label'] = 'Home';
	}
	return $block;
} );
add_filter( 'render_block_core/site-title', function ( $content, $block ) {
	if ( ! in_array( 'site-name', preg_split( '/\s+/', $block['attrs']['className'] ?? '' ), true ) ) { return $content; }
	return '<p class="wp-block-site-title site-name"><a href="' . esc_url( home_url( '/' ) ) . '">Agarwal Lab</a></p>';
}, 10, 2 );

/** Includes saved footer/contact/PI blocks; never changes the site's login or admin email. */
add_filter( 'render_block', function ( $content ) {
	return str_replace( 'riteshag@seas.upenn.edu', 'riteshag@engineering.upenn.edu', $content );
} );

/** Keep already-saved generic News queries usable until their reviewed Pods conversion is applied. */
add_filter( 'render_block_core/post-title', function ( $content, $block, $instance ) {
	$id = $instance->context['postId'] ?? 0;
	if ( ! $id || 'post' !== get_post_type( $id ) || empty( $block['attrs']['isLink'] ) ) { return $content; }
	$url = esc_url( agarwal_record_text( $id, 'agarwal_news_url' ), array( 'http', 'https' ) );
	if ( ! $url ) { return $content; }
	$tag = new WP_HTML_Tag_Processor( $content );
	if ( ! $tag->next_tag( 'a' ) ) { return $content; }
	$tag->set_attribute( 'href', $url ); $tag->set_attribute( 'target', '_blank' ); $tag->set_attribute( 'rel', 'noopener' );
	return $tag->get_updated_html();
}, 10, 3 );

function agarwal_register_blocks() {
	wp_register_script(
		'agarwal-editor',
		get_theme_file_uri( 'blocks/editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-server-side-render', 'wp-i18n', 'wp-api-fetch' ),
		agarwal_asset_version( 'blocks/editor.js' ),
		true
	);

	register_block_type( __DIR__ . '/blocks/paper', array( 'render_callback' => 'agarwal_render_paper_block' ) );
	register_block_type( __DIR__ . '/blocks/publications', array( 'render_callback' => 'agarwal_render_publications_block' ) );
	foreach ( array( 'media' => 'media', 'slideshow' => 'slideshow', 'person' => 'person', 'phd-grid' => 'phd_grid', 'alumni' => 'alumni', 'news' => 'news', 'paper-list' => 'paper_list' ) as $name => $callback ) {
		register_block_type( __DIR__ . '/blocks/' . $name, array( 'render_callback' => 'agarwal_render_' . $callback . '_block' ) );
	}
	register_block_style( 'core/gallery', array( 'name' => 'agarwal-slideshow', 'label' => __( 'Research slideshow', 'agarwal-group' ) ) );
}
add_action( 'init', 'agarwal_register_blocks', 20 );

function agarwal_page_url( $slug ) {
	$page = get_page_by_path( $slug, OBJECT, 'page' );
	if ( $page && 'publish' === $page->post_status ) {
		return get_permalink( $page );
	}
	if ( ! get_option( 'permalink_structure' ) ) {
		return add_query_arg( 'pagename', $slug, home_url( '/' ) );
	}
	return home_url( '/' . $slug . '/' );
}
