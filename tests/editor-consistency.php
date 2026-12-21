<?php
/** Mixed research references, a non-square upload, and future PhDs. Disposable database only. */
$site = getenv( 'AGARWAL_TEST_WP' ); $root = getenv( 'AGARWAL_TEST_FIXTURES' );
if ( ! $site || ! $root || ! is_file( $site . '/wp-load.php' ) ) { exit( 1 ); }
require $site . '/wp-load.php';
$database_ok = ( defined( 'DB_ENGINE' ) && 'sqlite' === DB_ENGINE ) || ( '127.0.0.1:3307' === DB_HOST && 0 === strpos( DB_NAME, 'agarwal_audit_' ) );
if ( ! defined( 'AGARWAL_DISPOSABLE_TEST_SITE' ) || true !== AGARWAL_DISPOSABLE_TEST_SITE || '127.0.0.1' !== wp_parse_url( home_url(), PHP_URL_HOST ) || ! $database_ok ) { exit( 1 ); }
wp_set_current_user( 1 ); $checks = 0;
function consistency_check( $ok, $label ) { global $checks; if ( ! $ok ) { throw new RuntimeException( $label ); } ++$checks; echo "PASS: $label\n"; }
function consistency_find( $blocks, $name ) { $out = array(); foreach ( $blocks as $b ) { if ( $name === $b['blockName'] ) { $out[] = $b; } $out = array_merge( $out, consistency_find( $b['innerBlocks'], $name ) ); } return $out; }
$paper_ids = array_map( 'intval', array_column( agarwal_publication_catalog()['papers'], 'id' ) );
$future = get_page_by_path( 'consistency-future-phd', OBJECT, 'person' );
$future_id = $future ? $future->ID : pods( 'person' )->add( array( 'post_title' => 'Future PhD fixture', 'post_name' => 'consistency-future-phd', 'post_status' => 'publish', 'ag_person_type' => 'phd', 'ag_joining_year' => 2027, 'ag_biography' => 'A future student biography.' ) );
if ( ! $future_id || is_wp_error( $future_id ) ) { throw new RuntimeException( 'Future PhD fixture failed.' ); }
require_once ABSPATH . 'wp-admin/includes/image.php';
$portrait = get_page_by_path( 'consistency-portrait', OBJECT, 'attachment' );
if ( ! $portrait ) {
	$uploads = wp_upload_dir(); $file = $uploads['path'] . '/consistency-portrait.png';
	$image = imagecreatetruecolor( 240, 480 ); $color = imagecolorallocate( $image, 142, 169, 198 ); imagefill( $image, 0, 0, $color ); imagepng( $image, $file ); imagedestroy( $image );
	$portrait_id = wp_insert_attachment( array( 'post_title' => 'Consistency portrait', 'post_name' => 'consistency-portrait', 'post_mime_type' => 'image/png', 'post_status' => 'inherit' ), $file );
	wp_update_attachment_metadata( $portrait_id, wp_generate_attachment_metadata( $portrait_id, $file ) );
} else { $portrait_id = $portrait->ID; }
$photo_file = get_attached_file( $portrait_id ); $photo_hash = hash_file( 'sha256', $photo_file );
$fixture_pages = array(); $missing = array( 'unentered-nanophotonics-a', 'unentered-nanophotonics-b', 'unentered-pcm-paper' );
foreach ( array( 'research', 'people' ) as $slug ) {
	$source = get_page_by_path( 'patch-legacy-' . $slug ); if ( ! $source ) { throw new RuntimeException( 'Legacy local fixtures are required.' ); }
	$blocks = parse_blocks( $source->post_content );
	$blocks[0]['attrs']['metadata'] = array( 'categories' => array( 'agarwal' ), 'patternName' => 'agarwal/' . $slug, 'name' => ucfirst( $slug ) . ' starting layout' );
	$edit = function ( $items, $section = '' ) use ( &$edit, $paper_ids, $missing ) {
		foreach ( $items as &$b ) {
			$section_here = $b['attrs']['anchor'] ?? $section;
			if ( 'research-papers' === ( $b['attrs']['className'] ?? '' ) ) {
				$refs = 'quantum-materials' === $section_here ? array_slice( $paper_ids, 0, 3 ) : ( 'nanophotonics' === $section_here ? array( $paper_ids[0], $missing[0], $missing[1] ) : array( $paper_ids[0], $missing[2] ) );
				$b['innerBlocks'] = array(); foreach ( $refs as $ref ) { $b['innerBlocks'][] = agarwal_dynamic_block( 'paper', array( 'paperId' => (string) $ref, 'compact' => true ) ); }
				$b['innerContent'] = array_merge( array( '<div class="wp-block-group research-papers">' ), array_fill( 0, count( $refs ), null ), array( '</div>' ) );
			} else { $b['innerBlocks'] = $edit( $b['innerBlocks'], $section_here ); }
		} unset( $b ); return $items;
	};
	$original = serialize_blocks( $edit( $blocks ) ); $prepared = agarwal_editor_prepare_content( $original );
	consistency_check( $prepared['changed'], $slug . ' prepares the mixed existing layout.' );
	consistency_check( ! agarwal_editor_prepare_content( $prepared['content'] )['changed'], $slug . ' preparation is idempotent.' );
	$prepared_blocks = parse_blocks( $prepared['content'] );
	if ( 'research' === $slug ) {
		$lists = consistency_find( $prepared_blocks, 'agarwal/paper-list' );
		consistency_check( 3 === count( $lists ) && ! consistency_find( $prepared_blocks, 'agarwal/paper' ), 'All three Research sections use the same selected-publications list.' );
		consistency_check( 3 === count( $lists[1]['attrs']['paperIds'] ) && 2 === count( $lists[2]['attrs']['paperIds'] ), 'Mixed Nano/PCM lists retain every placement.' );
		consistency_check( $missing[0] === $lists[1]['attrs']['paperIds'][1] && $missing[1] === $lists[1]['attrs']['paperIds'][2] && $missing[2] === $lists[2]['attrs']['paperIds'][1], 'Unresolved references are retained exactly as replaceable selections.' );
	} else {
		$grids = consistency_find( $prepared_blocks, 'agarwal/phd-grid' );
		consistency_check( 1 === count( $grids ) && 7 === count( $grids[0]['innerBlocks'] ), 'The PhD grid gains an appender without losing any of seven existing cards.' );
		$first = true; $set_photo = function ( $items ) use ( &$set_photo, &$first, $portrait_id ) { foreach ( $items as &$b ) { if ( $first && 'agarwal/person' === $b['blockName'] ) { $b['attrs']['photoSelected'] = true; $b['attrs']['photoId'] = $portrait_id; $first = false; } $b['innerBlocks'] = $set_photo( $b['innerBlocks'] ); } unset( $b ); return $items; };
		$prepared['content'] = serialize_blocks( $set_photo( $prepared_blocks ) );
	}
	$existing = get_page_by_path( 'consistency-' . $slug );
	$id = wp_insert_post( array( 'ID' => $existing ? $existing->ID : 0, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Consistency ' . ucfirst( $slug ), 'post_name' => 'consistency-' . $slug, 'post_content' => wp_slash( $prepared['content'] ) ) );
	$fixture_pages[ $slug ] = array( 'id' => $id, 'url' => get_permalink( $id ) );
}
$request = new WP_REST_Request( 'POST', '/wp/v2/block-renderer/agarwal/paper-list' ); $request->set_param( 'context', 'edit' ); $request->set_param( 'post_id', $fixture_pages['research']['id'] ); $request->set_param( 'attributes', array( 'paperIds' => array( $paper_ids[0], $missing[0] ), 'compact' => true ) );
$response = rest_do_request( $request );
if ( 200 !== $response->get_status() ) { throw new RuntimeException( 'Block renderer response: ' . $response->get_status() . ' ' . wp_json_encode( $response->get_data() ) ); }
consistency_check( true, 'The real block-renderer REST schema accepts retained string references alongside numeric IDs.' );
consistency_check( false !== strpos( render_block( agarwal_dynamic_block( 'person', array( 'personId' => (string) $future_id, 'photoSelected' => true, 'photoId' => $portrait_id ) ) ), 'member-photo-frame' ), 'Uploaded PhD images use a dedicated square frame.' );
$fresh_people = parse_blocks( agarwal_pattern_content( 'people' ) );
consistency_check( 1 === count( consistency_find( $fresh_people, 'agarwal/phd-grid' ) ), 'New People layouts include the explicit PhD-card container.' );
$custom_grid = '<!-- wp:group {"className":"phd-grid","layout":{"type":"grid","columnCount":3}} --><div class="wp-block-group phd-grid"><!-- wp:agarwal/person /--></div><!-- /wp:group -->';
$custom_result = parse_blocks( agarwal_editor_prepare_content( $custom_grid )['content'] );
consistency_check( 'core/group' === $custom_result[0]['blockName'] && 'grid' === $custom_result[0]['attrs']['layout']['type'], 'An explicitly customized native grid is preserved.' );
file_put_contents( $root . '/consistency-pages.json', wp_json_encode( array( 'pages' => $fixture_pages, 'missing' => $missing, 'portraitId' => $portrait_id, 'portraitFile' => $photo_file, 'portraitHash' => $photo_hash, 'futureId' => $future_id ) ) );
echo "Completed $checks editor-consistency server checks.\n";
