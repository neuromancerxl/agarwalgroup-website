<?php
/** Additional migration edge cases. Never run against a working content database. */
$site = getenv( 'AGARWAL_TEST_WP' );
if ( ! $site || ! is_file( $site . '/wp-load.php' ) ) { exit( 1 ); }
require $site . '/wp-load.php';
$test_database = ( defined( 'DB_ENGINE' ) && 'sqlite' === DB_ENGINE ) || ( '127.0.0.1:3307' === DB_HOST && 0 === strpos( DB_NAME, 'agarwal_audit_' ) );
if ( ! defined( 'AGARWAL_DISPOSABLE_TEST_SITE' ) || true !== AGARWAL_DISPOSABLE_TEST_SITE || '127.0.0.1' !== wp_parse_url( home_url(), PHP_URL_HOST ) || ! $test_database ) { exit( 1 ); }
wp_set_current_user( 1 );
$checks = 0;
function ag_safe( $condition, $label ) { global $checks; if ( ! $condition ) { throw new RuntimeException( $label ); } ++$checks; echo "PASS: $label\n"; }
function ag_old_image( $url ) {
 $html = '<figure class="wp-block-image size-full"><img src="' . esc_url( $url ) . '" alt="Original alt"/><figcaption class="wp-element-caption">Original caption.</figcaption></figure>';
 return serialize_block( array( 'blockName' => 'core/image', 'attrs' => array( 'sizeSlug' => 'full' ), 'innerBlocks' => array(), 'innerHTML' => $html, 'innerContent' => array( $html ) ) );
}
function ag_media_snapshot() {
 $data = array();
 foreach ( get_posts( array( 'post_type' => array( 'attachment', 'media_card', 'person', 'publication', 'lab_news' ), 'post_status' => array( 'publish', 'inherit', 'draft', 'private' ), 'posts_per_page' => -1 ) ) as $post ) { $data[ $post->ID ] = array( $post->to_array(), get_post_meta( $post->ID ) ); }
 return serialize( $data );
}
$before = ag_media_snapshot(); $old_option = get_option( 'agarwal_theme_images' );
$source = ag_old_image( get_theme_file_uri( 'images/ritesh.webp' ) );
$prepared = agarwal_placeholder_theme_images( $source );
ag_safe( strpos( $prepared, 'pi-image-slot' ) !== false && strpos( $prepared, 'src=' ) === false && strpos( do_blocks( $prepared ), 'Photo placeholder' ) !== false, 'Reviewed draft replaces a removed theme portrait with an editable empty Image block.' );
ag_safe( agarwal_placeholder_theme_images( $prepared ) === $prepared, 'Placeholder preparation is repeatable without further changes.' );
$rendered = do_blocks( $source );
ag_safe( strpos( $rendered, 'Photo placeholder' ) !== false && strpos( $rendered, '<img' ) === false, 'Old saved theme-file references render as placeholders without broken image URLs.' );
$logo = agarwal_theme_logo();
ag_safe( agarwal_placeholder_theme_images( $logo ) === $logo && strpos( do_blocks( $logo ), 'images/penn-engineering.png' ) !== false, 'Penn Engineering logo remains a normal bundled image.' );
$attachment = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => 1 ) )[0];
$uploaded = ag_old_image( wp_get_attachment_url( $attachment->ID ) );
ag_safe( agarwal_placeholder_theme_images( $uploaded ) === $uploaded && strpos( do_blocks( $uploaded ), '<img' ) !== false, 'Existing Media Library image selections are preserved.' );
$old_slide = parse_blocks( $uploaded )[0]; $old_slide['attrs']['className'] = 'slide quantum-slide';
ag_safe( strpos( render_block( $old_slide ), 'Photo placeholder' ) !== false && strpos( render_block( $old_slide ), '<img' ) === false, 'A legacy static slide shows a placeholder even if its old image is already in uploads.' );
$blank = render_block( agarwal_dynamic_block( 'media', array( 'mediaId' => '', 'placement' => 'home', 'topic' => 'quantum' ) ) );
ag_safe( strpos( $blank, 'Image placeholder' ) !== false && strpos( $blank, '<img' ) === false && strpos( $blank, 'quantum-slide' ) !== false, 'An unselected slide renders a framed placeholder with its topic association.' );
$cards = agarwal_records( 'media_card' );
$chosen = render_block( agarwal_dynamic_block( 'media', array( 'mediaId' => (string) $cards[0]->ID, 'placement' => 'research' ) ) );
ag_safe( strpos( $chosen, '/uploads/' ) !== false && strpos( $chosen, '<img' ) !== false, 'Explicitly choosing an existing Media Card displays its real uploaded image.' );
ag_safe( $before === ag_media_snapshot() && $old_option === get_option( 'agarwal_theme_images' ), 'Rendering and placeholder preparation do not modify Media Library, Pods records, or old image options.' );
ag_safe( ! function_exists( 'agarwal_import_starter_images' ), 'Theme image-import code is removed.' );
ag_safe( array( 'penn-engineering.png' ) === array_map( 'basename', glob( get_theme_file_path( 'images/*' ) ) ), 'The logo is the only file in the theme images directory.' );
$gallery = '<!-- wp:gallery {"className":"is-style-agarwal-slideshow"} --><figure class="wp-block-gallery is-style-agarwal-slideshow"><figcaption>Custom gallery caption</figcaption></figure><!-- /wp:gallery -->';
$requests = array(); $converted = agarwal_migrate_content( $gallery, array(), $requests );
ag_safe( strpos( $converted, 'Custom gallery caption' ) !== false && count( $requests ) > 0, 'Unrecognized gallery content is retained and blocks automatic conversion.' );
$catalog = agarwal_publication_catalog(); $paper = $catalog['papers'][0];
$duplicate = wp_insert_post( array( 'post_type' => 'publication', 'post_status' => 'publish', 'post_title' => 'Duplicate title safety fixture', 'meta_input' => array( 'ag_paper_name' => agarwal_record_text( agarwal_resolve_paper_id( 'chen2026photogalvanic' ), 'ag_paper_name' ) ) ) );
ag_safe( 0 === agarwal_resolve_paper_id( 'chen2026photogalvanic' ), 'Ambiguous legacy matches are refused instead of selecting the wrong record.' );
wp_delete_post( $duplicate, true );
echo "Completed $checks migration safety checks.\n";
