<?php
/** Publications come exclusively from the existing Pods-managed WordPress records. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Search plain text consistently, including pasted chemical subscripts and dash variants. */
function agarwal_publication_search_text( $value ) {
	$text = html_entity_decode( wp_strip_all_tags( (string) $value ), ENT_QUOTES, 'UTF-8' );
	$text = strtr( $text, array( '‐' => '-', '‑' => '-', '‒' => '-', '–' => '-', '—' => '-', '−' => '-', '₀' => '0', '₁' => '1', '₂' => '2', '₃' => '3', '₄' => '4', '₅' => '5', '₆' => '6', '₇' => '7', '₈' => '8', '₉' => '9', '⁰' => '0', '¹' => '1', '²' => '2', '³' => '3', '⁴' => '4', '⁵' => '5', '⁶' => '6', '⁷' => '7', '⁸' => '8', '⁹' => '9' ) );
	$text = preg_replace( '/\s*-\s*/u', '-', $text );
	$text = trim( preg_replace( '/\s+/u', ' ', $text ) );
	return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
}

/** Full dates sort within a year; undated historical papers follow dated papers in that year. */
function agarwal_publication_catalog() {
 $topics = array(
  array( 'id' => 'quantum-materials', 'label' => 'Quantum materials' ),
  array( 'id' => 'nanophotonics', 'label' => 'Nanophotonics' ),
  array( 'id' => 'phase-change', 'label' => 'Phase-change materials' ),
 );
 $papers = array();
 foreach ( agarwal_records( 'publication' ) as $post ) {
  $id = $post->ID;
  $name = agarwal_record_text( $id, 'ag_paper_name' );
  if ( '' === wp_strip_all_tags( $name ) ) { continue; }
  $date = agarwal_record_date( agarwal_record_text( $id, 'ag_publication_date' ) );
  $old_year = agarwal_record_text( $id, 'ag_publication_year' );
  $year = $date ? (int) substr( $date, 0, 4 ) : ( preg_match( '/^\d{4}$/D', $old_year ) ? (int) $old_year : 0 );
  $authors = array_values( array_filter( array_map( 'trim', explode( ';', agarwal_record_text( $id, 'ag_authors' ) ) ), 'strlen' ) );
  $selected = get_post_meta( $id, 'ag_research_topics', true );
  $selected = is_array( $selected ) ? $selected : array( $selected );
  $state = agarwal_record_text( $id, 'ag_publication_state' );
  $papers[] = array(
   'id' => (string) $id, 'title' => $name, 'titleHtml' => agarwal_formula( $name ),
   'titleText' => html_entity_decode( wp_strip_all_tags( $name ), ENT_QUOTES, 'UTF-8' ),
   'authors' => $authors, 'journal' => agarwal_record_text( $id, 'ag_journal' ),
   'year' => $year, 'date' => $date,
   'status' => 'preprint' === $state ? 'preprint' : 'published',
   'topics' => array_values( array_intersect( array_column( $topics, 'id' ), $selected ) ),
   'url' => esc_url_raw( agarwal_record_text( $id, 'ag_article_url' ), array( 'http', 'https' ) ),
  );
 }
 usort( $papers, function ( $a, $b ) {
  return ( $b['year'] <=> $a['year'] ) ?: strcmp( $b['date'], $a['date'] ) ?: ( (int) $b['id'] <=> (int) $a['id'] );
 } );
 foreach ( $papers as &$paper ) {
  $paper['authorText'] = agarwal_paper_authors( $paper );
  $paper['searchText'] = agarwal_publication_search_text( implode( ' ', array_merge( array( get_the_title( (int) $paper['id'] ), $paper['titleText'], $paper['journal'], $paper['year'], $paper['status'], $paper['authorText'] ), $paper['authors'] ) ) );
 }
 unset( $paper );
 return array( 'schemaVersion' => 1, 'papers' => $papers, 'topics' => $topics );
}

function agarwal_author_initials( $name ) {
	$parts = preg_split( '/\s+/u', trim( $name ) );
	$surname = array_pop( $parts );
	$particles = array( 'van', 'von', 'de', 'der', 'den', 'del', 'da', 'di', 'dos', 'la', 'le' );
	while ( count( $parts ) > 1 && in_array( strtolower( end( $parts ) ), $particles, true ) ) {
		$surname = array_pop( $parts ) . ' ' . $surname;
	}
	$initials = array();
	foreach ( $parts as $part ) {
		$hyphenated = array();
		foreach ( explode( '-', $part ) as $piece ) {
			preg_match( '/^./u', $piece, $first );
			$hyphenated[] = ( $first[0] ?? '' ) . '.';
		}
		$initials[] = implode( '-', $hyphenated );
	}
	return $initials ? implode( ' ', $initials ) . ' ' . $surname : $surname;
}

function agarwal_is_group_author( $name ) {
	$key = strtolower( preg_replace( '/[\s.,]+/u', '', trim( $name ) ) );
	return in_array( $key, array( 'riteshagarwal', 'ragarwal', 'agarwalritesh', 'agarwalr' ), true );
}

function agarwal_paper_authors( $paper ) {
	if ( empty( $paper['authors'] ) ) {
		return $paper['authorNote'] ?? '';
	}
	$others = array_values( array_filter( $paper['authors'], function ( $name ) { return ! agarwal_is_group_author( $name ); } ) );
	$abbreviate = count( $others ) >= 3 || ! empty( $paper['authorsIncomplete'] );
	$names = implode( ', ', array_map( 'agarwal_author_initials', $abbreviate ? array_slice( $others, 0, 1 ) : $others ) );
	if ( $names && $abbreviate ) {
		$names .= ' et al.';
	}
	if ( count( $others ) !== count( $paper['authors'] ) ) {
		$names .= ( $names ? ' · ' : '' ) . 'R. Agarwal';
	}
	return $names;
}

function agarwal_paper_markup( $paper, $compact = false ) {
	$url = $paper['url'] ?? ( empty( $paper['doi'] ) ? '' : 'https://doi.org/' . $paper['doi'] );
	$link = agarwal_formula( $paper['title'] );
	if ( $url ) { $link = '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . $link . '</a>'; }
	$preprint = 'preprint' === $paper['status'];
	if ( $compact ) {
		$details = array_filter( array( $paper['journal'], $paper['year'] ?: '', $preprint ? 'Preprint' : '' ), 'strlen' );
		return '<div class="paper-link">' . $link . '<span>' . esc_html( implode( ' · ', $details ) ) . '</span></div>';
	}
	return '<article class="paper-row" data-paper-id="' . esc_attr( $paper['id'] ) . '">' .
		'<span class="paper-year">' . esc_html( $paper['year'] ?: '' ) . '</span>' .
		'<div><h3>' . $link . '</h3><p>' . esc_html( agarwal_paper_authors( $paper ) ) . '</p></div>' .
		'<div class="paper-journal">' . esc_html( $paper['journal'] ) . ( $preprint ? '<span>Preprint</span>' : '' ) . '</div></article>';
}

function agarwal_render_paper_block( $attributes ) {
	$attributes['paperId'] = (string) agarwal_resolve_paper_id( $attributes['paperId'] ?? '' );
	$catalog = agarwal_publication_catalog();
	if ( is_wp_error( $catalog ) ) {
		return '<p class="publication-message">' . esc_html( $catalog->get_error_message() ) . '</p>';
	}
	foreach ( $catalog['papers'] as $paper ) {
		if ( $paper['id'] === ( $attributes['paperId'] ?? '' ) ) {
			return '<div ' . get_block_wrapper_attributes() . '>' . agarwal_paper_markup( $paper, ! empty( $attributes['compact'] ) ) . '</div>';
		}
	}
	return agarwal_editor_message( 'Choose a publication in the block settings.' );
}

function agarwal_publication_query( $key, $fallback = '' ) {
	return isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : $fallback;
}

function agarwal_publication_page_numbers( $current, $total ) {
	if ( $total <= 7 ) {
		return range( 1, max( 1, $total ) );
	}
	$numbers = array( 1, $total, $current );
	for ( $page = max( 1, $current - 1 ); $page <= min( $total, $current + 1 ); $page++ ) {
		$numbers[] = $page;
	}
	if ( $current <= 3 ) { $numbers = array_merge( $numbers, array( 2, 3 ) ); }
	if ( $current >= $total - 2 ) { $numbers = array_merge( $numbers, array( $total - 2, $total - 1 ) ); }
	$numbers = array_unique( $numbers );
	sort( $numbers );
	$result = array();
	$previous = 0;
	foreach ( $numbers as $number ) {
		if ( $previous && 2 === $number - $previous ) { $result[] = $previous + 1; }
		elseif ( $previous && $number - $previous > 2 ) { $result[] = '…'; }
		$result[] = $number;
		$previous = $number;
	}
	return $result;
}

function agarwal_render_publications_block() {
	$catalog = agarwal_publication_catalog();
	if ( is_wp_error( $catalog ) ) {
		return '<p class="publication-message">' . esc_html( $catalog->get_error_message() ) . '</p>';
	}
	$search = agarwal_publication_query( 'ag_search' );
	$topic = agarwal_publication_query( 'ag_topic', 'all' );
	$year = agarwal_publication_query( 'ag_year', 'all' );
	$topic_ids = array_column( $catalog['topics'], 'id' );
	if ( ! in_array( $topic, $topic_ids, true ) ) { $topic = 'all'; }
	$papers = array_values( array_filter( $catalog['papers'], function ( $paper ) use ( $search, $topic, $year ) {
		$haystack = $paper['searchText'];
		return ( 'all' === $topic || in_array( $topic, $paper['topics'], true ) ) &&
			( 'all' === $year || (string) $paper['year'] === $year ) &&
			( '' === $search || false !== strpos( $haystack, agarwal_publication_search_text( $search ) ) );
	} ) );
	$order = array_flip( array_column( $catalog['papers'], 'id' ) );
	usort( $papers, function ( $a, $b ) use ( $order ) {
		return $order[ $a['id'] ] <=> $order[ $b['id'] ];
	} );
	$total_pages = (int) ceil( count( $papers ) / 10 );
	$current = max( 1, min( max( 1, $total_pages ), absint( agarwal_publication_query( 'ag_page', '1' ) ) ) );
	$visible = array_slice( $papers, ( $current - 1 ) * 10, 10 );
	$years = array_filter( array_unique( array_column( $catalog['papers'], 'year' ) ) );
	rsort( $years );
	$base = get_permalink();
	$params = array( 'ag_search' => $search, 'ag_topic' => $topic, 'ag_year' => $year );
	wp_enqueue_script( 'agarwal-publications', get_theme_file_uri( 'publications.js' ), array(), agarwal_asset_version( 'publications.js' ), true );
	wp_add_inline_script( 'agarwal-publications', 'window.agarwalPublications = ' . wp_json_encode( array(
		'catalog' => $catalog, 'topic' => $topic, 'page' => $current,
	), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';', 'before' );

	ob_start();
	?>
	<div <?php echo get_block_wrapper_attributes(); ?>>
		<div class="publication-topics" role="group" aria-label="<?php esc_attr_e( 'Filter publications by research topic', 'agarwal-group' ); ?>">
			<?php foreach ( array_merge( array( array( 'id' => 'all', 'label' => __( 'All', 'agarwal-group' ) ) ), $catalog['topics'] ) as $item ) : ?>
				<a class="<?php echo $topic === $item['id'] ? 'active' : ''; ?>" href="<?php echo esc_url( add_query_arg( array_merge( $params, array( 'ag_topic' => $item['id'] ) ), $base ) ); ?>"><?php echo esc_html( $item['label'] ); ?></a>
			<?php endforeach; ?>
		</div>
		<form class="publication-tools" method="get" action="<?php echo esc_url( $base ); ?>">
			<?php if ( ! get_option( 'permalink_structure' ) ) : ?><input type="hidden" name="page_id" value="<?php echo absint( get_the_ID() ); ?>"><?php endif; ?>
			<input type="hidden" name="ag_topic" value="<?php echo esc_attr( $topic ); ?>">
			<label for="paper-search"><?php esc_html_e( 'Search papers', 'agarwal-group' ); ?><input id="paper-search" name="ag_search" type="search" placeholder="Title, author, or journal" value="<?php echo esc_attr( $search ); ?>"></label>
			<label for="year-filter"><?php esc_html_e( 'Filter by year', 'agarwal-group' ); ?><select id="year-filter" name="ag_year"><option value="all">All years</option><?php foreach ( $years as $item ) : ?><option value="<?php echo absint( $item ); ?>" <?php selected( $year, (string) $item ); ?>><?php echo esc_html( $item ); ?></option><?php endforeach; ?></select></label>
			<button type="submit" class="publication-submit"><?php esc_html_e( 'Apply filters', 'agarwal-group' ); ?></button>
		</form>
		<div id="publication-list" role="region" aria-label="<?php esc_attr_e( 'Publication results', 'agarwal-group' ); ?>" tabindex="-1" aria-busy="false">
			<?php foreach ( $visible as $paper ) { echo agarwal_paper_markup( $paper ); } ?>
		</div>
		<p id="no-publications" class="publication-empty" role="status" <?php echo $papers ? 'hidden' : ''; ?>><?php esc_html_e( 'No papers match these filters.', 'agarwal-group' ); ?></p>
		<nav id="publication-pagination" class="publication-pagination" aria-label="<?php esc_attr_e( 'Publication pages', 'agarwal-group' ); ?>" <?php echo $total_pages <= 1 ? 'hidden' : ''; ?>>
			<?php
			$links = agarwal_publication_page_numbers( $current, $total_pages );
			if ( $current > 1 ) { array_unshift( $links, array( $current - 1, '← Previous' ) ); }
			if ( $current < $total_pages ) { $links[] = array( $current + 1, 'Next →' ); }
			foreach ( $links as $link ) {
				if ( '…' === $link ) { echo '<span aria-hidden="true">…</span>'; continue; }
				$number = is_array( $link ) ? $link[0] : $link;
				$label = is_array( $link ) ? $link[1] : $link;
				echo '<a href="' . esc_url( add_query_arg( array_merge( $params, array( 'ag_page' => $number ) ), $base ) ) . '"' . ( $current === $number ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>';
			}
			?>
		</nav>
		<p id="publication-status" class="screen-reader-text" role="status"><?php echo esc_html( sprintf( __( '%d matching publications.', 'agarwal-group' ), count( $papers ) ) ); ?></p>
	</div>
	<?php
	return ob_get_clean();
}
