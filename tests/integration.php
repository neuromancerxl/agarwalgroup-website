<?php
/** Run only against a disposable local WordPress installation; see README. */
$site = getenv( 'AGARWAL_TEST_WP' );
if ( ! $site || ! is_file( $site . '/wp-load.php' ) ) { fwrite( STDERR, "Set AGARWAL_TEST_WP to the disposable WordPress directory.\n" ); exit( 1 ); }
require $site . '/wp-load.php';
$test_database = ( defined( 'DB_ENGINE' ) && 'sqlite' === DB_ENGINE ) || ( '127.0.0.1:3307' === DB_HOST && 0 === strpos( DB_NAME, 'agarwal_audit_' ) );
if ( ! defined( 'AGARWAL_DISPOSABLE_TEST_SITE' ) || true !== AGARWAL_DISPOSABLE_TEST_SITE || '127.0.0.1' !== wp_parse_url( home_url(), PHP_URL_HOST ) || ! $test_database ) { fwrite( STDERR, "Refusing to seed an unmarked/non-local/non-disposable database.\n" ); exit( 1 ); }
wp_set_current_user( 1 );
/** Recreate old saved Image markup for regression inputs, not production assets. */
function agarwal_starter_image( $filename, $alt, $caption = '', $class_name = '', $href = '' ) {
 $url = get_theme_file_uri( 'images/' . $filename );
 $attrs = array( 'sizeSlug' => 'full', 'linkDestination' => $href ? 'custom' : 'none', 'className' => $class_name );
 $img = '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '"/>';
 if ( $href ) { $attrs['href'] = $href; $attrs['linkTarget'] = '_blank'; $attrs['rel'] = 'noopener'; $img = '<a href="' . esc_url( $href ) . '" target="_blank" rel="noopener">' . $img . '</a>'; }
 $html = '<figure class="wp-block-image size-full' . ( $class_name ? ' ' . esc_attr( $class_name ) : '' ) . '">' . $img . ( $caption ? '<figcaption class="wp-element-caption">' . wp_kses_post( $caption ) . '</figcaption>' : '' ) . '</figure>';
 return serialize_block( array( 'blockName' => 'core/image', 'attrs' => $attrs, 'innerBlocks' => array(), 'innerHTML' => $html, 'innerContent' => array( $html ) ) );
}

// Fixtures are replaceable only after the localhost + SQLite guard above.
foreach ( get_posts( array( 'post_type' => array( 'publication', 'media_card', 'person', 'lab_news', 'page', 'post', 'attachment' ), 'post_status' => array( 'publish', 'draft', 'private', 'pending', 'future', 'inherit', 'trash' ), 'posts_per_page' => -1 ) ) as $fixture ) { wp_delete_post( $fixture->ID, true ); }
$checks = 0;
function ag_check( $condition, $message ) { global $checks; if ( ! $condition ) { throw new RuntimeException( $message ); } ++$checks; echo "PASS: $message\n"; }
function ag_add( $type, $fields ) { $id = pods( $type )->add( $fields ); if ( ! $id || is_wp_error( $id ) ) { throw new RuntimeException( 'Fixture failed: ' . $type ); } return $id; }
function ag_html( $block ) { return render_block( $block ); }

ag_check( agarwal_upgrade_schema_ready(), 'All four exported Pods register successfully.' );
$legacy_file = getenv( 'AGARWAL_TEST_FIXTURES' );
ag_check( is_file( $legacy_file . '/legacy-publications.json' ), 'Legacy fixtures stay outside the theme.' );
$legacy = json_decode( file_get_contents( $legacy_file . '/legacy-publications.json' ), true );
$papers = array();
foreach ( $legacy['papers'] as $index => $paper ) {
	$id = ag_add( 'publication', array( 'post_title' => 'Internal ID ' . $paper['id'], 'post_status' => 'publish', 'ag_paper_name' => $paper['title'], 'ag_authors' => implode( '; ', $paper['authors'] ), 'ag_journal' => $paper['journal'], 'ag_publication_year' => $paper['year'], 'ag_publication_date' => '', 'ag_publication_state' => $paper['status'], 'ag_article_url' => $paper['url'] ?? 'https://doi.org/' . ( $paper['doi'] ?? '' ), 'ag_research_topics' => $paper['topics'] ) );
	$papers[ $paper['id'] ] = $id;
	ag_check( agarwal_resolve_paper_id( $paper['id'] ) === $id, 'Legacy paper resolves uniquely: ' . $paper['id'] );
}
$formula = ag_add( 'publication', array( 'post_title' => 'Never display this identifier', 'post_status' => 'publish', 'ag_paper_name' => 'In<sub>2</sub>Se<sub>3</sub> and E<sup>2</sup>', 'ag_authors' => 'One Alpha; Two Beta; Three Gamma; Ritesh Agarwal;', 'ag_journal' => 'Test Journal', 'ag_publication_year' => 2020, 'ag_publication_date' => '2026-12-18', 'ag_publication_state' => 'published', 'ag_article_url' => 'https://doi.org/10.0000/test', 'ag_research_topics' => array( 'phase-change', 'quantum-materials' ) ) );
ag_check( strpos( get_post_meta( $formula, 'ag_paper_name', true ), '<sub>2</sub>' ) !== false, 'Pods retains explicitly entered subscript markup after saving.' );
$catalog = agarwal_publication_catalog(); $by_id = array_column( $catalog['papers'], null, 'id' );
ag_check( 2026 === $by_id[ $formula ]['year'], 'Full date supplies displayed year without changing old Year.' );
ag_check( '2020' === (string) get_post_meta( $formula, 'ag_publication_year', true ), 'Existing Year data is preserved.' );
ag_check( in_array( 'phase-change', $by_id[ $formula ]['topics'], true ), 'Pods multi-select topics are read correctly.' );
ag_check( 4 === count( $by_id[ $formula ]['authors'] ), 'Semicolon parsing ignores the trailing empty author.' );
$row = agarwal_paper_markup( $by_id[ $formula ] );
ag_check( strpos( $row, 'In<sub>2</sub>Se<sub>3</sub>' ) !== false && strpos( $row, 'Never display' ) === false, 'Public title uses formatted Name, never the internal Title.' );
ag_check( strpos( $row, 'O. Alpha, T. Beta, T. Gamma, R. Agarwal' ) !== false && strpos( $row, 'et al.' ) === false, 'Exactly three other authors retain all names, followed by comma and Ritesh.' );
ag_check( 'O. Alpha, T. Beta, T. Gamma et al., R. Agarwal' === agarwal_paper_authors( array( 'authors' => array( 'One Alpha', 'Two Beta', 'Three Gamma', 'Four Delta', 'Ritesh Agarwal' ) ) ), 'More than three other authors retain the first three, then et al., Ritesh; no middle dot.' );
ag_check( false === strpos( agarwal_paper_authors( array( 'authors' => array( 'One Alpha' ) ) ), 'Agarwal' ), 'Absent authors are never invented.' );
ag_check( 'Collective authors' === agarwal_paper_authors( array( 'authors' => array(), 'authorNote' => 'Collective authors' ) ), 'Collective author fallback remains supported.' );
ag_check( 'O. Alpha' === agarwal_paper_authors( array( 'authors' => array( 'One Alpha' ), 'authorsIncomplete' => true ) ), 'Legacy flags cannot override the explicit more-than-three-author threshold.' );
foreach ( array( 'Ritesh Agarwal', 'R. Agarwal', 'R Agarwal', 'Agarwal, Ritesh', 'Agarwal, R.' ) as $alias ) {
	ag_check( 'O. Alpha, T. Beta, T. Gamma, R. Agarwal' === agarwal_paper_authors( array( 'authors' => array( 'One Alpha', 'Two Beta', $alias, 'Three Gamma' ) ) ), 'Three-author formatting recognizes entered group-author variant: ' . $alias );
}
ag_check( 'O. Alpha, T. Beta, R. Agarwal' === agarwal_paper_authors( array( 'authors' => array( 'One Alpha', 'R. Agarwal', 'Two Beta' ) ) ), 'Two other authors retain both names before comma and Ritesh.' );
ag_check( 'O. Alpha, T. Beta, T. Gamma' === agarwal_paper_authors( array( 'authors' => array( 'One Alpha', 'Two Beta', 'Three Gamma' ) ) ), 'Three authors without Ritesh retain all names without inventing his credit.' );
ag_check( 'R. Agarwal, O. Alpha' === agarwal_paper_authors( array( 'authors' => array( 'Rohit Agarwal', 'One Alpha' ) ) ), 'A different full first name is treated as an ordinary author without moving it to the end.' );
ag_check( $catalog['papers'][0]['id'] === (string) $formula, 'Dated papers precede year-only papers within the same year.' );
ag_check( '' === agarwal_record_date( '2026-02-30' ) && '' === agarwal_record_date( '' ), 'Invalid and empty dates never become today.' );
$draft = ag_add( 'publication', array( 'post_title' => 'Draft', 'post_status' => 'draft', 'ag_paper_name' => 'Do not leak me' ) );
ag_check( ! in_array( (string) $draft, array_column( agarwal_publication_catalog()['papers'], 'id' ), true ), 'Draft records are excluded from public output.' );
$ids = array_values( $papers );
$selected = ag_html( agarwal_dynamic_block( 'paper-list', array( 'paperIds' => array_merge( array( $formula ), $ids ), 'compact' => false ) ) );
ag_check( count( $ids ) + 1 === substr_count( $selected, 'class="paper-row"' ), 'Home selection retains every selected paper without a seven-paper maximum.' );
$selected = ag_html( agarwal_dynamic_block( 'paper-list', array( 'paperIds' => $ids, 'compact' => true ) ) );
ag_check( count( $ids ) === substr_count( $selected, 'class="paper-link"' ), 'Compact Research selection retains every selected paper without a three-paper maximum.' );
$_GET = array( 'ag_search' => 'Test Journal' );
$html = ag_html( agarwal_dynamic_block( 'publications' ) );
ag_check( 1 === substr_count( $html, 'class="paper-row"' ) && strpos( $html, '<sub>2</sub>' ) !== false, 'Server-rendered search works with formatted titles without JavaScript.' );
$_GET = array( 'ag_topic' => 'phase-change', 'ag_year' => '2026' );
$html = ag_html( agarwal_dynamic_block( 'publications' ) );
ag_check( strpos( $html, 'In<sub>2</sub>Se<sub>3</sub>' ) !== false, 'Server-rendered topic/year filters read Pods data.' );
$_GET = array();

$chemical = ag_add( 'publication', array( 'post_title' => 'Ge–Sb–Te NWs', 'post_status' => 'publish', 'ag_paper_name' => 'Reversible switching in Ge<sub>2</sub>Sb<sub>2</sub>Te<sub>5</sub>', 'ag_authors' => 'One Alpha; Two Beta; Three Gamma; R. Agarwal', 'ag_journal' => 'Chemical fixture', 'ag_publication_year' => 2025 ) );
foreach ( array( 'Ge-Sb', 'Ge–Sb', 'Ge - Sb', 'Ge₂Sb₂Te₅', 'Ge2Sb2Te5' ) as $query ) {
	$_GET = array( 'ag_search' => $query );
	$html = ag_html( agarwal_dynamic_block( 'publications' ) );
	ag_check( substr_count( $html, 'class="paper-row"' ) >= 1 && strpos( $html, 'data-paper-id="' . $chemical . '"' ) !== false, 'Server search finds chemical fixture using: ' . $query );
}
$_GET = array();
$note = array( 'blockName' => 'core/paragraph', 'attrs' => array( 'className' => 'people-note' ), 'innerBlocks' => array(), 'innerHTML' => '<p class="people-note">Six portraits and biographies remain placeholders.</p>', 'innerContent' => array( '<p class="people-note">Six portraits and biographies remain placeholders.</p>' ) );
ag_check( '' === render_block( $note ), 'Old visitor-facing placeholder explanation is suppressed while rendering.' );
$note['innerHTML'] = '<p class="people-note">Meet our students.</p>'; $note['innerContent'] = array( $note['innerHTML'] );
ag_check( strpos( render_block( $note ), 'Meet our students.' ) !== false, 'Ordinary People notes remain visible.' );

require_once ABSPATH . 'wp-admin/includes/file.php'; require_once ABSPATH . 'wp-admin/includes/media.php'; require_once ABSPATH . 'wp-admin/includes/image.php';
$attachments = array();
$test_media = array( 'home' => array(), 'research' => array() );
foreach ( array( 'quantum.webp', 'structured-light.webp', 'phase.webp', 'saidutt.jpg' ) as $filename ) {
	// Generate synthetic fixture pixels locally; no content image is bundled in the theme.
 $pixel = imagecreatetruecolor( 32, 24 );
 imagefill( $pixel, 0, 0, imagecolorallocate( $pixel, 140, 170, 200 ) );
 ob_start();
 if ( 'jpg' === pathinfo( $filename, PATHINFO_EXTENSION ) ) { imagejpeg( $pixel ); } else { imagewebp( $pixel ); }
 $bytes = ob_get_clean(); imagedestroy( $pixel );
 $upload = wp_upload_bits( $filename, null, $bytes );
	$type = wp_check_filetype( $filename );
	$id = wp_insert_attachment( array( 'post_title' => $filename, 'post_mime_type' => $type['type'], 'post_status' => 'inherit' ), $upload['file'] );
	update_post_meta( $id, '_wp_attachment_image_alt', 'Accessible figure description' );
	$attachments[ $filename ] = $id;
	foreach ( array( 'home', 'research' ) as $placement ) {
		if ( 'saidutt.jpg' === $filename ) { continue; }
		$card = ag_add( 'media_card', array( 'post_title' => 'Identifier ' . $placement . $filename, 'post_status' => 'publish', 'ag_image' => $id, 'ag_caption_bold' => 'home' === $placement ? 'In<sub>2</sub>Se<sub>3</sub>.' : '', 'ag_caption_text' => 'Explanation.', 'ag_caption_link_text' => 'Paper.', 'ag_caption_link_url' => 'https://example.test/paper', 'ag_background_color' => '#191416' ) );
		$test_media[ $placement ][] = $card;
		ag_check( agarwal_media_attachment( $card ) === $id, 'Pods image relationship resolves: ' . $placement . $filename );
		$html = ag_html( agarwal_dynamic_block( 'media', array( 'mediaId' => (string) $card, 'placement' => $placement ) ) );
		ag_check( strpos( $html, 'Explanation. <a ' ) !== false && strpos( $html, '--slide-background:#191416' ) !== false, 'Caption spacing and HEX background render: ' . $placement . $filename );
		if ( 'home' === $placement ) { ag_check( strpos( $html, '</strong> Explanation.' ) !== false, 'Bold caption has exactly one separating space.' ); }
	}
}
$names = array( 'Yicong Chen', 'Jia-Chen Shi', 'Vivek Sah', 'Dun Wang', 'Himanshu Tongale', 'Senin AA Paramban', 'Sai Dutt Kotrakona' );

foreach ( $names as $name ) { $person = ag_add( 'person', array( 'post_title' => $name, 'post_status' => 'publish', 'ag_person_type' => 'phd', 'ag_joining_year' => 2024, 'ag_biography' => 'Full biography retained.' ) ); }
$html = ag_html( agarwal_dynamic_block( 'person', array( 'personId' => (string) $person ) ) );
ag_check( strpos( $html, '<details class="member-bio-details">' ) !== false && strpos( $html, 'Full biography retained.' ) !== false, 'PhD bios start collapsed and retain their full text.' );
update_post_meta( $person, 'ag_biography', '' );
ag_check( false === strpos( ag_html( agarwal_dynamic_block( 'person', array( 'personId' => (string) $person ) ) ), '<details' ), 'Empty bios have no disclosure control.' );
$alumnus = ag_add( 'person', array( 'post_title' => 'Example Alumnus', 'post_status' => 'publish', 'ag_person_type' => 'alumni', 'ag_graduation_year' => 2025, 'ag_current_position' => 'Research scientist' ) );
ag_check( strpos( ag_html( agarwal_dynamic_block( 'alumni' ) ), 'Research scientist' ) !== false, 'Alumni reads the actual ag_current_position field.' );

$news_ids = array();
$news = array( array( 'Ritesh Agarwal elected an APS Fellow', '2025-10-21' ), array( 'Electrically driven amorphization in In₂Se₃', '2024-11-14' ), array( 'Srinivasa Ramanujan Distinguished Scholar', '2022-12-06' ) );
$category = wp_insert_term( 'News', 'category', array( 'slug' => 'news' ) );
$category_id = is_wp_error( $category ) ? get_category_by_slug( 'news' )->term_id : $category['term_id'];
foreach ( $news as $item ) {
	$news_ids[] = ag_add( 'lab_news', array( 'post_title' => 'Internal News ID', 'post_status' => 'publish', 'ag_news_name' => $item[0], 'ag_news_date' => $item[1], 'ag_news_content' => 'Description with In<sub>2</sub>Se<sub>3</sub>.', 'ag_news_url' => 'https://example.test/story' ) );
	wp_insert_post( array( 'post_type' => 'post', 'post_title' => $item[0], 'post_status' => 'publish', 'post_date' => $item[1] . ' 12:00:00', 'post_category' => array( $category_id ) ) );
}
$html = ag_html( agarwal_dynamic_block( 'news', array( 'mode' => 'selected', 'newsIds' => array_reverse( $news_ids ) ) ) );
ag_check( count( $news_ids ) === substr_count( $html, '<article>' ) && strpos( $html, $news[2][0] ) < strpos( $html, $news[1][0] ), 'Selected news retains every chosen story in manual order without a two-story cap.' );
$html = ag_html( agarwal_dynamic_block( 'news', array( 'mode' => 'catalog' ) ) );
ag_check( strpos( $html, $news[0][0] ) < strpos( $html, $news[2][0] ) && strpos( $html, '<sub>2</sub>' ) !== false, 'News catalog sorts by News date and preserves formatted content.' );
ag_check( false === strpos( $html, 'Internal News ID' ) && strpos( $html, '<h2><a ' ) !== false, 'News uses the custom Name as linked headline.' );

foreach ( array( 'home', 'research', 'people', 'news', 'contact' ) as $slug ) {
	ob_start(); include $legacy_file . '/old-' . $slug . '.php'; $old = trim( ob_get_clean() );
	$requests = array(); $converted = agarwal_placeholder_theme_images( agarwal_migrate_content( $old, array(), $requests ) );
	$missing = array_filter( $requests, function ( $request ) { return 0 === $request['value']; } );
	ag_check( ! $missing, 'Legacy ' . $slug . ' matches existing records without ambiguity.' );
	ag_check( serialize_blocks( parse_blocks( $converted ) ) === $converted, 'Converted ' . $slug . ' block serialization round-trips.' );
	ag_check( false === strpos( $converted, 'riteshag@seas' ), 'Saved email updated in ' . $slug . '.' );
	$again = array(); ag_check( agarwal_placeholder_theme_images( agarwal_migrate_content( $converted, array(), $again ) ) === $converted, 'Repeated conversion is idempotent: ' . $slug );

 // Simulate the editor's explicit choices only in this disposable fixture page.
 $index = 0;
 $select_test_cards = function ( $blocks ) use ( &$select_test_cards, &$index, $test_media ) {
  foreach ( $blocks as &$block ) {
   if ( 'agarwal/media' === $block['blockName'] ) {
    ag_check( empty( $block['attrs']['mediaId'] ), 'Converted image placement starts empty.' );
    $placement = $block['attrs']['placement'];
    $block['attrs']['mediaId'] = (string) $test_media[ $placement ][ $index++ ];
   }
   $block['innerBlocks'] = $select_test_cards( $block['innerBlocks'] );
  }
  return $blocks;
 };
 $converted = serialize_blocks( $select_test_cards( parse_blocks( $converted ) ) );
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => ucfirst( $slug ), 'post_name' => $slug, 'post_content' => wp_slash( $converted ) ) );
	if ( 'home' === $slug ) { update_option( 'show_on_front', 'page' ); update_option( 'page_on_front', $id ); }
}
foreach ( agarwal_starter_pages() as $slug => $title ) {
	$requests = array(); $fresh = agarwal_pattern_content( $slug );
	$converted = agarwal_migrate_content( $fresh, array(), $requests );
	ag_check( ! $requests && $fresh === $converted, 'Fresh Pods layouts need no legacy conversion: ' . $slug );
}
ag_check( false === strpos( agarwal_formula( '<sub onclick="bad()">2</sub><script>alert(1)</script>' ), 'onclick' ), 'Formula renderer strips attributes and executable tags.' );
$request = new WP_REST_Request( 'GET', '/agarwal/v1/choices' );
wp_set_current_user( 0 ); $response = rest_do_request( $request );
ag_check( $response->get_status() >= 400, 'Editor record endpoint denies anonymous access.' );
wp_set_current_user( 1 ); $response = rest_do_request( $request );
ag_check( 200 === $response->get_status(), 'Editor record endpoint accepts an authorized editor.' );

// A reviewed draft must never overwrite edits made after it was prepared.
$source = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Migration guard fixture', 'post_content' => '<p>Original text.</p>' ) );
$preview = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'Reviewed fixture', 'post_content' => '<p>Reviewed replacement.</p>' ) );
update_post_meta( $source, '_agarwal_preview_id', $preview );
update_post_meta( $preview, '_agarwal_source_id', $source );
update_post_meta( $preview, '_agarwal_source_hash', hash( 'sha256', get_post( $source )->post_content ) );
$url = get_permalink( $source );
ag_check( true === agarwal_apply_reviewed_preview( $source ), 'Reviewed draft applies through the guarded update function.' );
ag_check( $url === get_permalink( $source ) && 'publish' === get_post_status( $source ), 'Applying keeps the original URL and publication status.' );
ag_check( '<p>Original text.</p>' === get_post_meta( $source, '_agarwal_before_pods', true ), 'An original-content rollback snapshot is retained.' );
wp_update_post( array( 'ID' => $source, 'post_content' => '<p>Newer user edit.</p>' ) );
ag_check( is_wp_error( agarwal_apply_reviewed_preview( $source ) ), 'Stale preview is refused after a newer page edit.' );
ag_check( is_wp_error( agarwal_apply_reviewed_preview( $source, true ) ), 'Rollback is refused when it would overwrite a newer edit.' );
wp_update_post( array( 'ID' => $source, 'post_content' => '<p>Reviewed replacement.</p>' ) );
ag_check( true === agarwal_apply_reviewed_preview( $source, true ) && '<p>Original text.</p>' === get_post( $source )->post_content, 'Untouched applied content can be restored exactly.' );
wp_delete_post( $source, true ); wp_delete_post( $preview, true );
echo "Completed $checks integration checks.\n";
