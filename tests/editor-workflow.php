<?php
/** Seed and check the real Edit Page workflow, only in a marked disposable database. */
$site = getenv( 'AGARWAL_TEST_WP' ); $root = getenv( 'AGARWAL_TEST_FIXTURES' );
if ( ! $site || ! $root || ! is_file( $site . '/wp-load.php' ) ) { exit( 1 ); }
require $site . '/wp-load.php';
$db_ok = ( defined( 'DB_ENGINE' ) && 'sqlite' === DB_ENGINE ) || ( '127.0.0.1:3307' === DB_HOST && 0 === strpos( DB_NAME, 'agarwal_audit_' ) );
if ( ! defined( 'AGARWAL_DISPOSABLE_TEST_SITE' ) || true !== AGARWAL_DISPOSABLE_TEST_SITE || '127.0.0.1' !== wp_parse_url( home_url(), PHP_URL_HOST ) || ! $db_ok ) { exit( 1 ); }
wp_set_current_user( 1 ); $checks = 0;
function workflow_check( $ok, $label ) { global $checks; if ( ! $ok ) { throw new RuntimeException( $label ); } ++$checks; echo 'PASS: ' . $label . "\n"; }
function workflow_snapshot() {
	global $wpdb; $data = array();
	foreach ( $wpdb->get_results( "SELECT * FROM {$wpdb->posts} WHERE post_type IN ('publication','person','lab_news','media_card','attachment') ORDER BY ID", ARRAY_A ) as $post ) { $data[] = array( $post, get_post_meta( $post['ID'] ) ); }
	return hash( 'sha256', serialize( $data ) );
}
for ( $i = 1; $i <= 12; ++$i ) {
	if ( ! get_page_by_path( 'workflow-story-' . $i, OBJECT, 'lab_news' ) ) {
		wp_insert_post( array( 'post_type' => 'lab_news', 'post_status' => 'publish', 'post_title' => 'Workflow story ' . $i, 'post_name' => 'workflow-story-' . $i, 'meta_input' => array( 'ag_news_name' => 'Additional story ' . $i, 'ag_news_date' => sprintf( '2026-09-%02d', $i ), 'ag_news_content' => 'Published test story.', 'ag_news_url' => 'https://example.test/news/' . $i ) ) );
	}
}
$before = workflow_snapshot();
$sources = array(); $urls = array(); $patterns = array();
foreach ( array( 'home', 'people', 'research' ) as $slug ) {
	$source = get_page_by_path( 'patch-legacy-' . $slug );
	if ( ! $source ) { throw new RuntimeException( 'Run patch-fixtures.php first.' ); }
	$content = $source->post_content;
	if ( 'home' === $slug ) {
		$strip_classes = function ( $items ) use ( &$strip_classes ) {
			foreach ( $items as &$b ) {
				if ( 'core/image' === $b['blockName'] && false !== strpos( $b['attrs']['className'] ?? '', 'slide' ) ) {
					unset( $b['attrs']['className'] );
					$b['innerHTML'] = preg_replace( '/class="wp-block-image[^\"]*"/', 'class="wp-block-image size-full"', $b['innerHTML'] ); $b['innerContent'] = array( $b['innerHTML'] );
				}
				$b['innerBlocks'] = $strip_classes( $b['innerBlocks'] );
			} unset( $b ); return $items;
		};
		$content = serialize_blocks( $strip_classes( parse_blocks( $content ) ) );
	}
	if ( in_array( $slug, array( 'people', 'research' ), true ) ) {
		$existing_pattern = get_page_by_path( 'workflow-pattern-' . $slug, OBJECT, 'wp_block' );
		$pattern_id = wp_insert_post( array( 'ID' => $existing_pattern ? $existing_pattern->ID : 0, 'post_type' => 'wp_block', 'post_status' => 'publish', 'post_name' => 'workflow-pattern-' . $slug, 'post_title' => ucfirst( $slug ) . ' starting layout', 'post_content' => wp_slash( $content ) ) );
		$patterns[ $slug ] = array( 'id' => $pattern_id, 'content' => $content );
		$content = serialize_block( array( 'blockName' => 'core/block', 'attrs' => array( 'ref' => $pattern_id ), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ) );
	}
	$existing = get_page_by_path( 'workflow-' . $slug );
	$id = wp_insert_post( array( 'ID' => $existing ? $existing->ID : 0, 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'workflow-' . $slug, 'post_title' => 'Workflow ' . ucfirst( $slug ), 'post_content' => wp_slash( $content ) ) );
	$sources[ $slug ] = $content; $urls[ $slug ] = array( 'id' => $id, 'url' => get_permalink( $id ) );
	$prepared = agarwal_editor_prepare_content( $content );
	workflow_check( $prepared['changed'], $slug . ' prepares legacy blocks inside Edit Page.' );
	workflow_check( ! agarwal_editor_prepare_content( $prepared['content'] )['changed'], $slug . ' preparation is idempotent.' );
	workflow_check( get_post( $id )->post_content === $content, $slug . ' is not saved or published by preparation.' );
	workflow_check( serialize_blocks( parse_blocks( $prepared['content'] ) ) === $prepared['content'], $slug . ' prepared block serialization round-trips.' );
	if ( isset( $patterns[ $slug ] ) ) {
		workflow_check( false === strpos( $prepared['content'], 'wp:block ' ), $slug . ' synced pattern becomes individually editable page blocks.' );
		workflow_check( get_post( $patterns[ $slug ]['id'] )->post_content === $patterns[ $slug ]['content'], $slug . ' shared pattern is not rewritten by preparation.' );
	}
	if ( 'home' === $slug ) {
		$find_media = function ( $items ) use ( &$find_media ) { $found = array(); foreach ( $items as $b ) { if ( 'agarwal/media' === $b['blockName'] ) { $found[] = $b; } $found = array_merge( $found, $find_media( $b['innerBlocks'] ) ); } return $found; };
		$media_slots = $find_media( parse_blocks( $prepared['content'] ) );
		workflow_check( 3 === count( $media_slots ) && ! array_filter( $media_slots, function ( $slot ) { return 'home' !== $slot['attrs']['placement']; } ), 'All three bare Gallery images become Home media slots.' );
		workflow_check( false !== strpos( $prepared['content'], '"topic":"quantum"' ) && false !== strpos( $prepared['content'], '"topic":"photonics"' ) && false !== strpos( $prepared['content'], '"topic":"phase"' ), 'Home slot defaults restore all three hero topic associations.' );
	}
	if ( 'people' === $slug ) { workflow_check( substr_count( $prepared['content'], 'wp:agarwal/person' ) >= 7, 'Existing PhDs become generic record-driven cards without a separate name mapping form.' ); }
	$request = new WP_REST_Request( 'POST', '/agarwal/v1/editor-layout' ); $request->set_param( 'postId', $id ); $request->set_param( 'content', $content );
	workflow_check( 200 === rest_do_request( $request )->get_status(), 'Authorized editor preparation accepts ' . $slug . '.' );
	wp_set_current_user( 0 ); workflow_check( rest_do_request( $request )->get_status() >= 400, 'Anonymous preparation is denied.' ); wp_set_current_user( 1 );
}
$papers = array_map( 'intval', array_column( agarwal_publication_catalog()['papers'], 'id' ) );
workflow_check( substr_count( render_block( agarwal_dynamic_block( 'paper-list', array( 'paperIds' => $papers ) ) ), 'class="paper-row"' ) === count( $papers ) && count( $papers ) > 7, 'More than seven selected papers render completely.' );
workflow_check( substr_count( render_block( agarwal_dynamic_block( 'paper-list', array( 'paperIds' => $papers, 'compact' => true ) ) ), 'class="paper-link"' ) === count( $papers ), 'Research style does not truncate selected papers.' );
$news = array_map( 'intval', array_column( agarwal_news_records(), 'id' ) );
workflow_check( substr_count( render_block( agarwal_dynamic_block( 'news', array( 'mode' => 'selected', 'newsIds' => $news ) ) ), '<article>' ) === count( $news ) && count( $news ) > 10, 'Selected news is not truncated at two or ten stories.' );
$ids = range( 1, 150 ); workflow_check( count( agarwal_record_ids( $ids ) ) === 150, 'Selection normalization has no hidden 100-record cap.' );
$photos = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => 1, 'post_mime_type' => 'image' ) );
$person_id = 0; foreach ( agarwal_records( 'person' ) as $candidate ) { if ( 'phd' === agarwal_record_text( $candidate->ID, 'ag_person_type' ) ) { $person_id = $candidate->ID; break; } }
$with_photo = render_block( agarwal_dynamic_block( 'person', array( 'personId' => (string) $person_id, 'photoSelected' => true, 'photoId' => $photos[0]->ID ) ) );
$without_photo = render_block( agarwal_dynamic_block( 'person', array( 'personId' => (string) $person_id, 'photoSelected' => true, 'photoId' => 0 ) ) );
workflow_check( false !== strpos( $with_photo, esc_url( wp_get_attachment_url( $photos[0]->ID ) ) ) && false !== strpos( $without_photo, 'photo-placeholder' ) && false === strpos( $without_photo, '<img' ), 'Explicit photo selection and removal render independently of any old image child.' );
$custom = '<!-- wp:group {"className":"member-card"} --><div class="wp-block-group member-card"><!-- wp:paragraph --><p>Custom card content must survive.</p><!-- /wp:paragraph --></div><!-- /wp:group -->';
workflow_check( agarwal_editor_prepare_content( $custom )['content'] === $custom, 'Unknown custom People card content is preserved exactly.' );
$shared_caption = '<!-- wp:gallery {"className":"is-style-agarwal-slideshow"} --><figure class="wp-block-gallery is-style-agarwal-slideshow"><figcaption>A shared custom caption.</figcaption></figure><!-- /wp:gallery -->';
workflow_check( agarwal_editor_prepare_content( $shared_caption )['content'] === $shared_caption, 'A custom shared Gallery caption is preserved rather than dropped.' );
$request = new WP_REST_Request( 'POST', '/agarwal/v1/editor-layout' ); $request->set_param( 'postId', $person_id ); $request->set_param( 'content', $sources['people'] );
workflow_check( rest_do_request( $request )->get_status() >= 400, 'Editor preparation cannot operate on a People record instead of a Page.' );
$request = new WP_REST_Request( 'POST', '/agarwal/v1/editor-layout' ); $request->set_param( 'postId', $urls['home']['id'] ); $request->set_param( 'content', array( 'bad' ) );
workflow_check( 400 === rest_do_request( $request )->get_status(), 'Malformed editor content is rejected.' );
workflow_check( $before === workflow_snapshot(), 'Preparation and rendering preserve every Pods/attachment record.' );
$choices = agarwal_editor_choices()->get_data();
file_put_contents( $root . '/workflow-pages.json', wp_json_encode( array( 'pages' => $urls, 'choices' => $choices, 'snapshot' => $before, 'patterns' => $patterns ) ) );
echo "Completed $checks editor workflow server checks.\n";
