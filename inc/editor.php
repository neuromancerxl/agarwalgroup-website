<?php
/** Prepare existing layouts in the page editor. This endpoint never saves a post. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function agarwal_editor_image_id( $block ) {
	$id = absint( $block['attrs']['id'] ?? 0 );
	if ( ! $id && preg_match( '/(?:wp-image-|data-id=["\'])(\d+)/', $block['innerHTML'] ?? '', $match ) ) { $id = absint( $match[1] ); }
	if ( ! $id ) {
		$tag = new WP_HTML_Tag_Processor( $block['innerHTML'] ?? '' );
		if ( $tag->next_tag( 'img' ) && $tag->get_attribute( 'src' ) ) { $id = attachment_url_to_postid( $tag->get_attribute( 'src' ) ); }
	}
	return $id && wp_attachment_is_image( $id ) ? $id : 0;
}

/** Match an attachment only when exactly one published card uses it; never guess captions. */
function agarwal_editor_media_match( $image ) {
	$id = agarwal_editor_image_id( $image );
	if ( ! $id ) { return ''; }
	$matches = array();
	foreach ( agarwal_records( 'media_card' ) as $card ) { if ( agarwal_media_attachment( $card->ID ) === $id ) { $matches[] = $card->ID; } }
	return 1 === count( $matches ) ? (string) $matches[0] : '';
}

function agarwal_editor_media( $image, $placement, $topic ) {
	return agarwal_dynamic_block( 'media', array( 'mediaId' => agarwal_editor_media_match( $image ), 'placement' => $placement, 'topic' => $topic, 'legacyContent' => serialize_block( $image ) ) );
}

/** Read a theme content layout for a page-local copy; never update its shared pattern. */
function agarwal_editor_pattern_layout( $attributes, $ancestors = array() ) {
	if ( ! empty( $attributes['content'] ) || ! empty( $attributes['overrides'] ) ) { return null; }
	$id = absint( $attributes['ref'] ?? 0 );
	$post = $id ? get_post( $id ) : null;
	if ( ! $post || 'wp_block' !== $post->post_type || 'publish' !== $post->post_status || $post->post_password || ! current_user_can( 'read_post', $id ) || isset( $ancestors[ $id ] ) || count( $ancestors ) >= 20 ) { return null; }
	$ancestors[ $id ] = true;
	$blocks = parse_blocks( $post->post_content );
	$inspect = function ( $items, $seen ) use ( &$inspect ) {
		$layout = false;
		foreach ( $items as $item ) {
			$classes = preg_split( '/\s+/', $item['attrs']['className'] ?? '' );
			if ( array_intersect( array( 'research-layout', 'people-layout' ), $classes ) ) { $layout = true; }
			$nested = $inspect( $item['innerBlocks'], $seen );
			if ( null === $nested ) { return null; }
			$layout = $layout || $nested;
			if ( 'core/block' !== $item['blockName'] || ! empty( $item['attrs']['content'] ) || ! empty( $item['attrs']['overrides'] ) ) { continue; }
			$ref = absint( $item['attrs']['ref'] ?? 0 );
			if ( isset( $seen[ $ref ] ) || count( $seen ) >= 20 ) { return null; }
			$pattern = $ref ? get_post( $ref ) : null;
			if ( ! $pattern || 'wp_block' !== $pattern->post_type || 'publish' !== $pattern->post_status || $pattern->post_password || ! current_user_can( 'read_post', $ref ) ) { continue; }
			$stack = $seen; $stack[ $ref ] = true;
			$nested = $inspect( parse_blocks( $pattern->post_content ), $stack );
			if ( null === $nested ) { return null; }
			$layout = $layout || $nested;
		}
		return $layout;
	};
	return true === $inspect( $blocks, $ancestors ) ? $blocks : null;
}

function agarwal_editor_prepare_content( $content ) {
	$changes = 0;
	$walk = function ( $items, $context = array() ) use ( &$walk, &$changes ) {
		$result = array();
		foreach ( $items as $block ) {
			if ( 'core/block' === $block['blockName'] ) {
				$copy = agarwal_editor_pattern_layout( $block['attrs'], $context['patternRefs'] ?? array() );
				if ( null !== $copy ) {
					$local = $context; $local['patternRefs'][ absint( $block['attrs']['ref'] ) ] = true;
					foreach ( $walk( $copy, $local ) as $child ) { $result[] = $child; }
					++$changes; continue;
				}
			}
			$classes = preg_split( '/\s+/', $block['attrs']['className'] ?? '' );
			$local = $context;
			if ( 'core/paragraph' === $block['blockName'] && in_array( 'people-note', $classes, true ) && preg_match( '/\b(?:portraits?|biographies|photos?)\b.*\bplaceholders?\b|^\s*Placeholder entries pending the approved alumni list\.?\s*$/i', wp_strip_all_tags( $block['innerHTML'] ) ) ) { ++$changes; continue; }
			if ( in_array( 'home-news', $classes, true ) ) { $local['homeNews'] = true; }
			$anchor = $block['attrs']['anchor'] ?? '';
			$topics = array( 'quantum-materials' => 'quantum', 'nanophotonics' => 'photonics', 'phase-change' => 'phase' );
			if ( isset( $topics[ $anchor ] ) ) { $local['topic'] = $topics[ $anchor ]; }
			if ( 'core/group' === $block['blockName'] && in_array( 'member-card', $classes, true ) ) {
				$custom = array_filter( $block['innerBlocks'], function ( $child ) {
					$c = preg_split( '/\s+/', $child['attrs']['className'] ?? '' );
					return ! ( ( 'core/group' === $child['blockName'] && in_array( 'member-heading', $c, true ) ) || ( 'core/paragraph' === $child['blockName'] && in_array( 'member-bio', $c, true ) ) );
				} );
				if ( $custom ) { $result[] = $block; continue; }
				$original = serialize_block( $block ); preg_match( '~<h3\b[^>]*>(.*?)</h3>~s', $original, $name );
				$id = agarwal_find_name( 'person', wp_strip_all_tags( $name[1] ?? '' ) );
				if ( $id && 'phd' !== agarwal_record_text( $id, 'ag_person_type' ) ) { $id = 0; }
				$photo = agarwal_find_image_block( $block );
				$result[] = agarwal_dynamic_block( 'person', array( 'personId' => $id ? (string) $id : '', 'photoSelected' => true, 'photoId' => $photo ? agarwal_editor_image_id( $photo ) : 0, 'legacyContent' => $original ), $photo ? array( $photo ) : array() ); ++$changes; continue;
			}
			if ( 'core/gallery' === $block['blockName'] && in_array( 'is-style-agarwal-slideshow', $classes, true ) ) {
				$unknown = array_filter( $block['innerBlocks'], function ( $child ) { return 'core/image' !== $child['blockName']; } );
				// Shared captions/custom content remain native and editable instead of being discarded.
				if ( ! $unknown && '' === trim( wp_strip_all_tags( $block['innerHTML'] ) ) ) {
					$slides = array(); $defaults = array( 'quantum', 'photonics', 'phase' );
					foreach ( $block['innerBlocks'] as $index => $image ) {
						$class = $image['attrs']['className'] ?? ''; $topic = '';
						foreach ( $defaults as $candidate ) { if ( false !== strpos( $class, $candidate . '-slide' ) ) { $topic = $candidate; } }
						// Restore the approved initial three-slot layout when old Image replacements lost their classes.
						if ( ! $topic && 3 === count( $block['innerBlocks'] ) ) { $topic = $defaults[ $index ]; }
						$slides[] = agarwal_editor_media( $image, 'home', $topic );
					}
					$result[] = agarwal_dynamic_block( 'slideshow', array( 'placement' => 'home' ), $slides ); ++$changes; continue;
				}
			}
			if ( 'core/image' === $block['blockName'] && in_array( 'research-figure', $classes, true ) ) {
				$result[] = agarwal_editor_media( $block, 'research', $local['topic'] ?? ( in_array( 'phase-research-image', $classes, true ) ? 'phase' : '' ) ); ++$changes; continue;
			}
			if ( 'core/table' === $block['blockName'] && in_array( 'alumni-table-wrap', $classes, true ) ) {
				$result[] = agarwal_dynamic_block( 'alumni', array( 'legacyContent' => serialize_block( $block ) ) ); ++$changes; continue;
			}
			if ( 'core/query' === $block['blockName'] && in_array( 'agarwal-news-query', $classes, true ) ) {
				$selected = ! empty( $local['homeNews'] ) || 2 === (int) ( $block['attrs']['query']['perPage'] ?? 0 ); $ids = array();
				if ( $selected ) {
					$category = get_category_by_slug( 'news' );
					$posts = $category ? get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => max( 1, (int) ( $block['attrs']['query']['perPage'] ?? 2 ) ), 'category' => $category->term_id, 'orderby' => 'date', 'order' => 'DESC', 'has_password' => false ) ) : array();
					foreach ( $posts as $post ) { $id = agarwal_find_name( 'lab_news', $post->post_title, 'ag_news_name' ); if ( $id ) { $ids[] = $id; } }
				}
				// Preserve an unmatched query until the user replaces it using the normal editor.
				if ( ! $selected || count( $ids ) === count( $posts ) ) { $result[] = agarwal_dynamic_block( 'news', array( 'mode' => $selected ? 'selected' : 'catalog', 'newsIds' => $ids ) ); ++$changes; continue; }
			}
			if ( 'agarwal/paper' === $block['blockName'] ) {
				$id = agarwal_resolve_paper_id( $block['attrs']['paperId'] ?? '' );
				if ( $id && (string) $id !== (string) ( $block['attrs']['paperId'] ?? '' ) ) { $block['attrs']['paperId'] = (string) $id; ++$changes; }
			}
			if ( 'agarwal/person' === $block['blockName'] && empty( $block['attrs']['photoSelected'] ) ) {
				$photo = agarwal_find_image_block( $block );
				$block['attrs']['photoSelected'] = true; $block['attrs']['photoId'] = $photo ? agarwal_editor_image_id( $photo ) : 0; ++$changes;
			}
			if ( $block['innerBlocks'] ) {
				$children = array(); $parts = array(); $index = 0;
				foreach ( $block['innerContent'] as $part ) {
					if ( null !== $part ) { $parts[] = $part; continue; }
					$prepared = $walk( array( $block['innerBlocks'][ $index++ ] ), $local );
					foreach ( $prepared as $child ) { $children[] = $child; $parts[] = null; }
				}
				$block['innerBlocks'] = $children; $block['innerContent'] = $parts;
			}
			if ( 'core/group' === $block['blockName'] && ( in_array( 'home-papers', $classes, true ) || in_array( 'research-papers', $classes, true ) ) && $block['innerBlocks'] ) {
				$ids = array(); $only_papers = true;
				foreach ( $block['innerBlocks'] as $child ) {
					$reference = $child['attrs']['paperId'] ?? '';
					if ( 'agarwal/paper' !== $child['blockName'] || ! is_scalar( $reference ) ) { $only_papers = false; break; }
					$ids[] = agarwal_resolve_paper_id( $reference ) ?: (string) $reference;
				}
				if ( $only_papers ) { $result[] = agarwal_dynamic_block( 'paper-list', array( 'paperIds' => $ids, 'compact' => in_array( 'research-papers', $classes, true ), 'className' => in_array( 'research-papers', $classes, true ) ? 'research-papers' : 'home-papers' ) ); ++$changes; continue; }
			}
			if ( 'core/group' === $block['blockName'] && in_array( 'phd-grid', $classes, true ) ) {
				$custom = array_filter( $block['innerBlocks'], function ( $child ) { return 'agarwal/person' !== $child['blockName']; } );
				$unsupported = array_diff( array_keys( $block['attrs'] ), array( 'className', 'layout', 'metadata', 'lock', 'templateLock' ) );
				if ( ! $custom && ! $unsupported && 'default' === ( $block['attrs']['layout']['type'] ?? 'default' ) ) {
					$attributes = array_intersect_key( $block['attrs'], array_flip( array( 'className', 'metadata', 'lock', 'templateLock' ) ) );
					$result[] = agarwal_dynamic_block( 'phd-grid', $attributes, $block['innerBlocks'] ); ++$changes; continue;
				}
			}
			$result[] = $block;
		}
		return $result;
	};
	$prepared = $walk( parse_blocks( $content ) );
	return array( 'content' => $changes ? serialize_blocks( $prepared ) : $content, 'changed' => $changes > 0 );
}

function agarwal_render_legacy_media( $attributes ) {
	$images = parse_blocks( $attributes['legacyContent'] ?? '' ); $image = $images[0] ?? null;
	$id = $image && 'core/image' === $image['blockName'] ? agarwal_editor_image_id( $image ) : 0;
	if ( ! $id ) { return agarwal_render_media_placeholder( $attributes, 'Choose a Media Card here to display its image, caption, and background.' ); }
	$home = 'home' === ( $attributes['placement'] ?? '' ); $class = $home ? 'slide' : 'research-figure';
	$topic = $attributes['topic'] ?? ''; if ( $home && in_array( $topic, array( 'quantum', 'photonics', 'phase' ), true ) ) { $class .= ' ' . $topic . '-slide'; }
	preg_match( '~<figcaption\b[^>]*>(.*?)</figcaption>~s', $image['innerHTML'], $caption );
	return '<figure ' . get_block_wrapper_attributes( array( 'class' => 'wp-block-image ' . $class ) ) . '>' . wp_get_attachment_image( $id, 'full' ) . ( empty( $caption[1] ) ? '' : '<figcaption>' . wp_kses_post( $caption[1] ) . '</figcaption>' ) . '</figure>';
}

function agarwal_render_legacy_person( $attributes ) {
	$source = $attributes['legacyContent'] ?? '';
	if ( ! $source ) { return agarwal_editor_message( 'Choose a published PhD record in this card.' ); }
	preg_match( '~<h3\b[^>]*>(.*?)</h3>~s', $source, $name );
	preg_match( '~<p\b[^>]*class="[^"]*member-years[^"]*"[^>]*>(.*?)</p>~s', $source, $year );
	preg_match( '~<p\b[^>]*class="[^"]*member-bio[^"]*"[^>]*>(.*?)</p>~s', $source, $bio );
	$photo_id = absint( $attributes['photoId'] ?? 0 );
	$photo = agarwal_person_photo( $photo_id );
	return '<article ' . get_block_wrapper_attributes( array( 'class' => 'member-card' ) ) . '><div class="member-heading">' . $photo . '<div><h3>' . esc_html( wp_strip_all_tags( $name[1] ?? '' ) ) . '</h3><p class="member-years">' . esc_html( wp_strip_all_tags( $year[1] ?? '' ) ) . '</p></div></div>' . ( empty( $bio[1] ) ? '' : '<details class="member-bio-details"><summary><span class="bio-closed">Read bio</span><span class="bio-open">Hide bio</span></summary><div class="member-bio">' . wp_kses_post( $bio[1] ) . '</div></details>' ) . '</article>';
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'agarwal/v1', '/editor-layout', array(
		'methods' => 'POST',
		'permission_callback' => function ( $request ) {
			$id = absint( $request->get_param( 'postId' ) ); if ( ! $id ) { return false; }
			$post = get_post( $id );
			return $post && 'page' === $post->post_type && current_user_can( 'edit_pages' ) && current_user_can( 'edit_post', $post->ID );
		},
		'callback' => function ( $request ) {
			$content = $request->get_param( 'content' );
			if ( ! is_string( $content ) ) { return new WP_Error( 'agarwal_editor_content', 'Page content must be text.', array( 'status' => 400 ) ); }
			if ( ! agarwal_upgrade_schema_ready() ) { return new WP_Error( 'agarwal_editor_pods', 'Publish your Pods records before connecting this page.', array( 'status' => 409 ) ); }
			return rest_ensure_response( agarwal_editor_prepare_content( $content ) );
		},
	) );
} );

/** Page-local patterns should expose their cards without entering pattern edit mode. */
function agarwal_page_editor_settings( $settings, $context ) {
	if ( isset( $context->post ) && 'page' === $context->post->post_type ) {
		$settings['disableContentOnlyForUnsyncedPatterns'] = true;
	}
	return $settings;
}
add_filter( 'block_editor_settings_all', 'agarwal_page_editor_settings', 10, 2 );

add_action( 'enqueue_block_editor_assets', function () {
	$screen = get_current_screen();
	if ( ! $screen || 'page' !== $screen->post_type ) { return; }
	wp_enqueue_media();
	wp_enqueue_script( 'agarwal-page-editor', get_theme_file_uri( 'blocks/page-editor.js' ), array( 'agarwal-editor', 'wp-data', 'wp-dom-ready', 'wp-notices' ), agarwal_asset_version( 'blocks/page-editor.js' ), true );
} );
