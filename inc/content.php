<?php
/** Read the existing Pods-owned WordPress records. This file never creates a Pod or an entry. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function agarwal_formula( $value ) {
	return wp_kses( is_scalar( $value ) ? (string) $value : '', array( 'sub' => array(), 'sup' => array() ) );
}

function agarwal_record_text( $id, $key ) {
	$value = get_post_meta( $id, $key, true );
	return is_scalar( $value ) ? trim( (string) $value ) : '';
}

function agarwal_record_ids( $values, $limit = null ) {
	$ids = array_values( array_unique( array_filter( array_map( 'absint', is_array( $values ) ? $values : array() ) ) ) );
	return null === $limit ? $ids : array_slice( $ids, 0, $limit );
}

function agarwal_published_record( $id, $type ) {
	$post = get_post( absint( $id ) );
	return $post && $type === $post->post_type && 'publish' === $post->post_status && '' === $post->post_password ? $post : null;
}

function agarwal_records( $type ) {
	if ( ! post_type_exists( $type ) ) { return array(); }
	return get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => array( 'title' => 'ASC', 'ID' => 'ASC' ), 'has_password' => false, 'no_found_rows' => true ) );
}

/** Validate real calendar dates without interpreting a missing date as today. */
function agarwal_record_date( $value ) {
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})(?: 00:00:00)?$/D', (string) $value, $parts ) || ! checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) ) { return ''; }
	return $parts[1] . '-' . $parts[2] . '-' . $parts[3];
}

/** File relationships may be stored in Pods relationship tables rather than postmeta. */
function agarwal_media_attachment( $id ) {
	$value = get_post_meta( $id, 'ag_image', true );
	if ( function_exists( 'pods' ) ) {
		$pod = pods( 'media_card', $id );
		if ( $pod && $pod->exists() ) {
			$value = $pod->field( array( 'name' => 'ag_image', 'output' => 'ids', 'single' => true ) );
		}
	}
	if ( is_array( $value ) ) { $value = $value['ID'] ?? $value['id'] ?? reset( $value ); }
	$id = is_scalar( $value ) ? absint( $value ) : 0;
	return $id && wp_attachment_is_image( $id ) ? $id : 0;
}

function agarwal_editor_message( $text ) {
	return ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST && current_user_can( 'edit_pages' ) ) ) ? '<p class="agarwal-editor-note">' . esc_html( $text ) . '</p>' : '';
}

/** Recognize references to content images removed from this theme, never WordPress uploads. */
function agarwal_is_removed_theme_image( $url ) {
	$path = (string) wp_parse_url( (string) $url, PHP_URL_PATH );
	$theme_path = trailingslashit( (string) wp_parse_url( get_theme_file_uri( 'images' ), PHP_URL_PATH ) );
	return 0 === strpos( $path, $theme_path ) && 'penn-engineering.png' !== basename( $path );
}

function agarwal_image_placeholder( $class = '', $square = false ) {
	return '<div class="image-placeholder' . ( $square ? ' image-placeholder-square' : '' ) . ( $class ? ' ' . esc_attr( $class ) : '' ) . '"><span>Photo placeholder</span></div>';
}

/** Saved image blocks keep their database content; only removed bundled sources display a placeholder. */
add_filter( 'render_block_core/image', function ( $content, $block ) {
	$tag = new WP_HTML_Tag_Processor( $content );
	if ( ! $tag->next_tag( 'img' ) ) { return $content; }
	$src = $tag->get_attribute( 'src' );
	if ( ! $src ) { return ''; }
	$classes = $block['attrs']['className'] ?? '';
	$tokens = preg_split( '/\s+/', $classes );
	$legacy_figure = in_array( 'slide', $tokens, true ) || in_array( 'research-figure', $tokens, true );
	if ( ! $legacy_figure && ! agarwal_is_removed_theme_image( $src ) ) { return $content; }
	$square = false === strpos( $classes, 'slide' ) && false === strpos( $classes, 'research-figure' );
	return '<figure class="wp-block-image ' . esc_attr( $classes ) . '">' . agarwal_image_placeholder( '', $square ) . '</figure>';
}, 10, 2 );

add_filter( 'render_block_core/group', function ( $content, $block ) {
	$classes = preg_split( '/\s+/', $block['attrs']['className'] ?? '' );
	if ( ! in_array( 'pi-image-slot', $classes, true ) || false !== strpos( $content, '<img' ) || false !== strpos( $content, 'image-placeholder' ) ) { return $content; }
	$end = strrpos( $content, '</div>' );
	return false === $end ? $content : substr_replace( $content, agarwal_image_placeholder( '', true ), $end, 0 );
}, 10, 2 );

function agarwal_render_media_placeholder( $attributes, $message ) {
	$home = 'home' === ( $attributes['placement'] ?? '' );
	$class = $home ? 'slide' : 'research-figure';
	$topics = array( 'quantum' => 'quantum-slide', 'photonics' => 'photonics-slide', 'phase' => 'phase-slide' );
	if ( $home && isset( $topics[ $attributes['topic'] ?? '' ] ) ) { $class .= ' ' . $topics[ $attributes['topic'] ]; }
	return '<figure ' . get_block_wrapper_attributes( array( 'class' => 'wp-block-image ' . $class ) ) . '>' .
		'<div class="image-placeholder"><span>Image placeholder</span></div>' . agarwal_editor_message( $message ) . '</figure>';
}

function agarwal_render_media_block( $attributes, $content = '', $block = null ) {
	if ( $block && isset( $block->context['agarwal/mediaPlacement'] ) ) { $attributes['placement'] = $block->context['agarwal/mediaPlacement']; }
	$id = absint( $attributes['mediaId'] ?? 0 );
	if ( ! agarwal_published_record( $id, 'media_card' ) ) { return agarwal_render_legacy_media( $attributes ); }
	$attachment = agarwal_media_attachment( $id );
	if ( ! $attachment ) { return agarwal_render_media_placeholder( $attributes, 'This Media Card needs an image from the Media Library.' ); }
	$segments = array();
	$bold = agarwal_formula( agarwal_record_text( $id, 'ag_caption_bold' ) );
	$text = agarwal_formula( agarwal_record_text( $id, 'ag_caption_text' ) );
	$link_text = agarwal_formula( agarwal_record_text( $id, 'ag_caption_link_text' ) );
	$url = esc_url( agarwal_record_text( $id, 'ag_caption_link_url' ), array( 'http', 'https' ) );
	if ( '' !== $bold ) { $segments[] = '<strong>' . $bold . '</strong>'; }
	if ( '' !== $text ) { $segments[] = $text; }
	if ( '' !== $link_text ) { $segments[] = $url ? '<a href="' . $url . '" target="_blank" rel="noopener">' . $link_text . '</a>' : $link_text; }
	$background = sanitize_hex_color( agarwal_record_text( $id, 'ag_background_color' ) );
	$placement = 'home' === ( $attributes['placement'] ?? '' ) ? 'home' : 'research';
	$topic = $attributes['topic'] ?? '';
	$topic_classes = array( 'quantum' => 'quantum-slide', 'photonics' => 'photonics-slide', 'phase' => 'phase-slide' );
	$class = 'home' === $placement ? 'slide' : 'research-figure';
	if ( 'home' === $placement && isset( $topic_classes[ $topic ] ) ) { $class .= ' ' . $topic_classes[ $topic ]; }
	if ( 'research' === $placement && 'phase' === $topic ) { $class .= ' phase-research-image'; }
	$style = $background ? '--slide-background:' . $background . ';--research-image-background:' . $background : '';
	$wrapper = get_block_wrapper_attributes( array( 'class' => 'wp-block-image ' . $class, 'style' => $style ) );
	return '<figure ' . $wrapper . '>' . wp_get_attachment_image( $attachment, 'full', false, array( 'loading' => 'home' === $placement ? 'eager' : 'lazy' ) ) .
		( $segments ? '<figcaption class="wp-element-caption">' . implode( ' ', $segments ) . '</figcaption>' : '' ) . '</figure>';
}

function agarwal_render_slideshow_block( $attributes, $content ) {
	return '<div ' . get_block_wrapper_attributes( array( 'class' => 'is-style-agarwal-slideshow agarwal-slides' ) ) . '>' . $content . '</div>';
}

function agarwal_person_photo( $id ) {
	if ( ! $id || ! wp_attachment_is_image( $id ) ) { return '<div class="member-photo photo-placeholder" aria-hidden="true">Photo</div>'; }
	return '<div class="member-photo member-photo-frame">' . wp_get_attachment_image( $id, 'full', false, array( 'class' => 'member-photo-image' ) ) . '</div>';
}

function agarwal_render_phd_grid_block( $attributes, $content ) {
	return '<div ' . get_block_wrapper_attributes( array( 'class' => 'phd-grid' ) ) . '>' . $content . '</div>';
}

function agarwal_render_person_block( $attributes, $content ) {
	$id = absint( $attributes['personId'] ?? 0 );
	$post = agarwal_published_record( $id, 'person' );
	if ( ! $post || 'phd' !== agarwal_record_text( $id, 'ag_person_type' ) ) { return agarwal_render_legacy_person( $attributes ); }
	$year = agarwal_record_text( $id, 'ag_joining_year' );
	$year = preg_match( '/^\d{4}$/D', $year ) ? $year : '';
	$bio = agarwal_record_text( $id, 'ag_biography' );
	$photo = false !== strpos( $content, '<img' ) ? '<div class="member-photo member-photo-frame">' . $content . '</div>' : agarwal_person_photo( 0 );
	if ( ! empty( $attributes['photoSelected'] ) ) {
		$photo_id = absint( $attributes['photoId'] ?? 0 );
		$photo = agarwal_person_photo( $photo_id );
	}
	return '<article ' . get_block_wrapper_attributes( array( 'class' => 'member-card' ) ) . '><div class="member-heading">' . $photo . '<div><h3>' . esc_html( $post->post_title ) . '</h3>' .
		( $year ? '<p class="member-years">' . esc_html( $year ) . '–present</p>' : '' ) . '</div></div>' .
		( '' !== $bio ? '<details class="member-bio-details"><summary><span class="bio-closed">Read bio</span><span class="bio-open">Hide bio</span><span class="screen-reader-text">: ' . esc_html( $post->post_title ) . '</span></summary><div class="member-bio">' . wpautop( esc_html( $bio ) ) . '</div></details>' : '' ) . '</article>';
}

function agarwal_render_alumni_block( $attributes = array() ) {
	$people = array_filter( agarwal_records( 'person' ), function ( $post ) { return 'alumni' === agarwal_record_text( $post->ID, 'ag_person_type' ); } );
	usort( $people, function ( $a, $b ) { return ( (int) agarwal_record_text( $b->ID, 'ag_graduation_year' ) <=> (int) agarwal_record_text( $a->ID, 'ag_graduation_year' ) ) ?: strcasecmp( $a->post_title, $b->post_title ); } );
	if ( 'selected' === ( $attributes['mode'] ?? '' ) ) {
		$by_id = array_column( $people, null, 'ID' ); $people = array();
		foreach ( agarwal_record_ids( $attributes['personIds'] ?? array() ) as $id ) { if ( isset( $by_id[ $id ] ) ) { $people[] = $by_id[ $id ]; } }
	}
	if ( ! $people ) { return ! empty( $attributes['legacyContent'] ) ? wp_kses_post( $attributes['legacyContent'] ) : agarwal_editor_message( 'Choose Alumni records in this block, or show all published alumni.' ); }
	$html = '<div ' . get_block_wrapper_attributes( array( 'class' => 'alumni-table-wrap', 'tabindex' => '0', 'role' => 'region', 'aria-label' => 'Alumni' ) ) . '><table class="alumni-table"><thead><tr><th scope="col">Name</th><th scope="col">Graduation year</th><th scope="col">Current position</th></tr></thead><tbody>';
	foreach ( $people as $post ) {
		$html .= '<tr><th scope="row">' . esc_html( $post->post_title ) . '</th><td>' . esc_html( agarwal_record_text( $post->ID, 'ag_graduation_year' ) ) . '</td><td>' . esc_html( agarwal_record_text( $post->ID, 'ag_current_position' ) ) . '</td></tr>';
	}
	return $html . '</tbody></table></div>';
}

function agarwal_news_records() {
	$items = array();
	foreach ( agarwal_records( 'lab_news' ) as $post ) {
		$name = agarwal_record_text( $post->ID, 'ag_news_name' );
		if ( '' === wp_strip_all_tags( $name ) ) { continue; }
		$items[] = array( 'id' => $post->ID, 'name' => $name, 'date' => agarwal_record_date( agarwal_record_text( $post->ID, 'ag_news_date' ) ), 'content' => agarwal_record_text( $post->ID, 'ag_news_content' ), 'url' => esc_url_raw( agarwal_record_text( $post->ID, 'ag_news_url' ), array( 'http', 'https' ) ) );
	}
	usort( $items, function ( $a, $b ) { return strcmp( $b['date'], $a['date'] ) ?: ( $b['id'] <=> $a['id'] ); } );
	return $items;
}

function agarwal_news_markup( $item, $home = false ) {
	$title = agarwal_formula( $item['name'] );
	if ( $item['url'] ) { $title = '<a href="' . esc_url( $item['url'] ) . '" target="_blank" rel="noopener">' . $title . '</a>'; }
	$date = $item['date'] ? '<time datetime="' . esc_attr( $item['date'] ) . '">' . esc_html( wp_date( 'd M Y', strtotime( $item['date'] . ' 12:00:00 UTC' ), new DateTimeZone( 'UTC' ) ) ) . '</time>' : '';
	$tag = $home ? 'h3' : 'h2';
	return '<article>' . $date . '<' . $tag . '>' . $title . '</' . $tag . '>' . ( ! $home && '' !== $item['content'] ? wpautop( agarwal_formula( $item['content'] ) ) : '' ) . '</article>';
}

function agarwal_render_news_block( $attributes ) {
	$home = 'selected' === ( $attributes['mode'] ?? '' );
	$items = agarwal_news_records();
	if ( $home ) {
		$by_id = array_column( $items, null, 'id' );
		$items = array();
		foreach ( agarwal_record_ids( $attributes['newsIds'] ?? array() ) as $id ) { if ( isset( $by_id[ $id ] ) ) { $items[] = $by_id[ $id ]; } }
		if ( ! $items ) { return agarwal_editor_message( 'Choose and arrange news stories in this block.' ); }
	}
	$total = max( 1, (int) ceil( count( $items ) / 10 ) );
	$page = $home ? 1 : max( 1, min( $total, absint( agarwal_publication_query( 'ag_news_page', '1' ) ) ) );
	$visible = $home ? $items : array_slice( $items, ( $page - 1 ) * 10, 10 );
	$html = '<div ' . get_block_wrapper_attributes( array( 'class' => $home ? 'selected-news' : 'news-list' ) ) . '>';
	foreach ( $visible as $item ) { $html .= agarwal_news_markup( $item, $home ); }
	if ( ! $visible ) { $html .= '<p>News updates will appear here.</p>'; }
	if ( ! $home && $total > 1 ) {
		$html .= '<nav class="publication-pagination" aria-label="News pages">';
		foreach ( agarwal_publication_page_numbers( $page, $total ) as $number ) {
			if ( ! is_int( $number ) ) { $html .= '<span aria-hidden="true">…</span>'; continue; }
			$html .= '<a href="' . esc_url( add_query_arg( 'ag_news_page', $number, get_permalink() ) ) . '"' . ( $number === $page ? ' aria-current="page"' : '' ) . '>' . $number . '</a>';
		}
		$html .= '</nav>';
	}
	return $html . '</div>';
}

function agarwal_render_paper_list_block( $attributes ) {
	$compact = ! empty( $attributes['compact'] );
	$catalog = agarwal_publication_catalog();
	$by_id = is_wp_error( $catalog ) ? array() : array_column( $catalog['papers'], null, 'id' );
	$html = '';
	$seen = array();
	foreach ( is_array( $attributes['paperIds'] ?? null ) ? $attributes['paperIds'] : array() as $reference ) {
		$id = is_scalar( $reference ) ? agarwal_resolve_paper_id( $reference ) : 0;
		if ( ! $id || isset( $seen[ $id ] ) ) { continue; } $seen[ $id ] = true;
		if ( isset( $by_id[ (string) $id ] ) ) { $html .= agarwal_paper_markup( $by_id[ (string) $id ], $compact ); }
	}
	return $html ? '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>' : agarwal_editor_message( 'Select this list to choose and arrange published papers.' );
}

/** Editor choices contain only published records and are available only to editors. */
function agarwal_editor_choices() {
	$choices = array( 'publication' => array(), 'media_card' => array(), 'person' => array(), 'lab_news' => array(), 'alumni' => array() );
	foreach ( $choices as $type => $unused ) {
		if ( 'alumni' === $type ) { continue; }
		foreach ( agarwal_records( $type ) as $post ) {
			if ( 'person' === $type && 'alumni' === agarwal_record_text( $post->ID, 'ag_person_type' ) ) {
				$choices['alumni'][] = array( 'value' => (string) $post->ID, 'label' => $post->post_title ); continue;
			}
			if ( 'person' === $type && 'phd' !== agarwal_record_text( $post->ID, 'ag_person_type' ) ) { continue; }
			$key = 'publication' === $type ? 'ag_paper_name' : ( 'lab_news' === $type ? 'ag_news_name' : '' );
			$name = $key ? agarwal_record_text( $post->ID, $key ) : $post->post_title;
			$choices[ $type ][] = array( 'value' => (string) $post->ID, 'label' => html_entity_decode( wp_strip_all_tags( $name ?: $post->post_title ), ENT_QUOTES, 'UTF-8' ) );
		}
	}
	return rest_ensure_response( $choices );
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'agarwal/v1', '/choices', array( 'methods' => 'GET', 'callback' => 'agarwal_editor_choices', 'permission_callback' => function () { return current_user_can( 'edit_pages' ); } ) );
} );
