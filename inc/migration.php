<?php
/** Explicit, preview-first conversion of saved blocks. No activation-time writes. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function agarwal_match_key( $text ) {
	$text = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' );
	$text = strtr( $text, array_combine( preg_split( '//u', '₀₁₂₃₄₅₆₇₈₉', -1, PREG_SPLIT_NO_EMPTY ), str_split( '0123456789' ) ) );
	return preg_replace( '/[^a-z0-9]/', '', strtolower( $text ) );
}

function agarwal_resolve_paper_id( $value ) {
	if ( ctype_digit( (string) $value ) ) { return agarwal_published_record( $value, 'publication' ) ? absint( $value ) : 0; }
	$legacy = agarwal_legacy_papers();
	if ( ! isset( $legacy[ $value ] ) ) { return 0; }
	$matches = array();
	foreach ( agarwal_records( 'publication' ) as $post ) {
		if ( hash( 'sha256', agarwal_match_key( agarwal_record_text( $post->ID, 'ag_paper_name' ) ) ) === $legacy[ $value ] ) { $matches[] = $post->ID; }
	}
	return 1 === count( $matches ) ? $matches[0] : 0;
}

function agarwal_dynamic_block( $name, $attrs = array(), $children = array() ) {
	return array( 'blockName' => 'agarwal/' . $name, 'attrs' => $attrs, 'innerBlocks' => $children, 'innerHTML' => '', 'innerContent' => array_fill( 0, count( $children ), null ) );
}

function agarwal_migration_choose( $type, $key, $label, $suggested, $overrides, &$requests ) {
	$person_type = 'person' === $type ? ( 0 === strpos( $key, 'alumni:' ) ? 'alumni' : 'phd' ) : '';
	$key = hash( 'sha256', $type . ':' . $key );
	$value = isset( $overrides[ $key ] ) ? (int) $overrides[ $key ] : (int) $suggested;
	if ( -1 !== $value && ! agarwal_published_record( $value, $type ) ) { $value = 0; }
	if ( $value > 0 && $person_type && $person_type !== agarwal_record_text( $value, 'ag_person_type' ) ) { $value = 0; }
	$requests[ $key ] = array( 'type' => $type, 'person_type' => $person_type, 'label' => $label, 'value' => $value );
	return $value;
}

function agarwal_find_name( $type, $name, $field = '' ) {
	$found = array();
	foreach ( agarwal_records( $type ) as $post ) {
		$actual = $field ? agarwal_record_text( $post->ID, $field ) : $post->post_title;
		if ( agarwal_match_key( $name ) === agarwal_match_key( $actual ) ) { $found[] = $post->ID; }
	}
	return 1 === count( $found ) ? $found[0] : 0;
}

function agarwal_find_image_block( $block ) {
	if ( 'core/image' === $block['blockName'] ) { return $block; }
	foreach ( $block['innerBlocks'] as $child ) { $found = agarwal_find_image_block( $child ); if ( $found ) { return $found; } }
	return null;
}

/** Legacy figure placements start empty; the editor selects the correct existing Media Card. */
function agarwal_migrate_image( $block, $placement, $topic, $overrides, &$requests ) {
 return agarwal_dynamic_block( 'media', array( 'mediaId' => '', 'placement' => $placement, 'topic' => $topic ) );
}

function agarwal_migrate_blocks( $blocks, $overrides, &$requests ) {
	$result = array();
	foreach ( $blocks as $block ) {
		$classes = preg_split( '/\s+/', $block['attrs']['className'] ?? '' );
		$has_new_list = array_filter( $block['innerBlocks'], function ( $child ) { return 'agarwal/paper-list' === $child['blockName']; } );
		if ( ! $has_new_list && 'core/group' === $block['blockName'] && ( in_array( 'home-papers', $classes, true ) || in_array( 'research-papers', $classes, true ) ) ) {
			$compact = in_array( 'research-papers', $classes, true );
			$ids = array();
			foreach ( $block['innerBlocks'] as $child ) {
				if ( 'agarwal/paper' !== $child['blockName'] ) { continue; }
				$old = $child['attrs']['paperId'] ?? '';
				$id = agarwal_migration_choose( 'publication', $old, 'Paper: ' . $old, agarwal_resolve_paper_id( $old ), $overrides, $requests );
				if ( $id > 0 ) { $ids[] = $id; }
			}
			// Do not silently discard extra references or custom blocks inside a selection.
			$other = array_filter( $block['innerBlocks'], function ( $child ) { return $child['blockName'] && 'agarwal/paper' !== $child['blockName']; } );
			if ( $other || count( $ids ) > ( $compact ? 3 : 7 ) ) {
				$requests[ 'manual-' . hash( 'sha256', serialize_block( $block ) ) ] = array( 'type' => '', 'label' => 'This paper group contains custom blocks or more references than the agreed limit. Review it manually in the page editor.', 'value' => 0 );
			} else {
				$result[] = agarwal_dynamic_block( 'paper-list', array( 'paperIds' => $ids, 'compact' => $compact, 'className' => $compact ? 'research-papers' : 'home-papers' ) ); continue;
			}
		}
		if ( 'agarwal/paper' === $block['blockName'] ) {
			$old = $block['attrs']['paperId'] ?? '';
			$id = agarwal_migration_choose( 'publication', $old, 'Paper: ' . $old, agarwal_resolve_paper_id( $old ), $overrides, $requests );
			if ( $id < 0 ) { continue; }
			if ( $id ) { $block['attrs']['paperId'] = (string) $id; }
		}
		if ( 'core/gallery' === $block['blockName'] && in_array( 'is-style-agarwal-slideshow', $classes, true ) ) {
			$custom_children = array_filter( $block['innerBlocks'], function ( $child ) { return $child['blockName'] && 'core/image' !== $child['blockName']; } );
			if ( $custom_children || '' !== trim( wp_strip_all_tags( $block['innerHTML'] ) ) ) {
				$requests[ 'gallery-' . hash( 'sha256', serialize_block( $block ) ) ] = array( 'type' => '', 'label' => 'This gallery has a shared caption or custom content. Review it manually so that content is preserved.', 'value' => 0 );
				$result[] = $block; continue;
			}
			$slides = array();
			foreach ( $block['innerBlocks'] as $child ) {
				if ( 'core/image' !== $child['blockName'] ) { continue; }
				$old_classes = $child['attrs']['className'] ?? '';
				$topic = false !== strpos( $old_classes, 'quantum-slide' ) ? 'quantum' : ( false !== strpos( $old_classes, 'photonics-slide' ) ? 'photonics' : ( false !== strpos( $old_classes, 'phase-slide' ) ? 'phase' : '' ) );
				$slide = agarwal_migrate_image( $child, 'home', $topic, $overrides, $requests );
				if ( $slide ) { $slides[] = $slide; }
			}
			$result[] = agarwal_dynamic_block( 'slideshow', array(), $slides ); continue;
		}
		if ( 'core/image' === $block['blockName'] && in_array( 'research-figure', $classes, true ) ) {
			$topic = in_array( 'phase-research-image', $classes, true ) ? 'phase' : '';
			$image = agarwal_migrate_image( $block, 'research', $topic, $overrides, $requests );
			if ( $image ) { $result[] = $image; } continue;
		}
		if ( 'core/group' === $block['blockName'] && in_array( 'member-card', $classes, true ) ) {
			preg_match( '~<h3\b[^>]*>(.*?)</h3>~s', serialize_block( $block ), $match );
			$name = wp_strip_all_tags( $match[1] ?? '' );
			$id = agarwal_migration_choose( 'person', $name, 'PhD card: ' . $name, agarwal_find_name( 'person', $name ), $overrides, $requests );
			if ( $id > 0 ) {
				$image = agarwal_find_image_block( $block );
				$result[] = agarwal_dynamic_block( 'person', array( 'personId' => (string) $id ), $image ? array( $image ) : array() );
			} continue;
		}
		if ( 'core/table' === $block['blockName'] && in_array( 'alumni-table-wrap', $classes, true ) ) {
			preg_match( '~<tbody\b[^>]*>(.*?)</tbody>~s', $block['innerHTML'], $body );
			preg_match_all( '~<tr\b[^>]*>\s*<(?:td|th)[^>]*>(.*?)</(?:td|th)>~s', $body[1] ?? '', $matches );
			foreach ( $matches[1] as $name ) {
				$name = wp_strip_all_tags( $name );
				if ( false === stripos( $name, 'Alumni name' ) ) { agarwal_migration_choose( 'person', 'alumni:' . $name, 'Alumni record: ' . $name, agarwal_find_name( 'person', $name ), $overrides, $requests ); }
			}
			$result[] = agarwal_dynamic_block( 'alumni' ); continue;
		}
		if ( 'core/paragraph' === $block['blockName'] && in_array( 'people-note', $classes, true ) && preg_match( '/placeholder/i', $block['innerHTML'] ) ) { continue; }
		if ( 'core/query' === $block['blockName'] && in_array( 'agarwal-news-query', $classes, true ) ) {
			$home = 2 === (int) ( $block['attrs']['query']['perPage'] ?? 0 );
			$ids = array();
			if ( $home ) {
				$category = get_category_by_slug( 'news' );
				$old_posts = $category ? get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 2, 'category' => $category->term_id, 'orderby' => 'date', 'order' => 'DESC', 'has_password' => false ) ) : array();
				foreach ( $old_posts as $post ) {
					$id = agarwal_migration_choose( 'lab_news', 'news:' . $post->ID, 'Home news: ' . $post->post_title, agarwal_find_name( 'lab_news', $post->post_title, 'ag_news_name' ), $overrides, $requests );
					if ( $id > 0 ) { $ids[] = $id; }
				}
			}
			$result[] = agarwal_dynamic_block( 'news', array( 'mode' => $home ? 'selected' : 'catalog', 'newsIds' => $ids ) ); continue;
		}
		$result[] = $block;
	}
	return $result;
}

/** Rebuild null placeholders when a child is removed, preserving the surrounding native markup. */
function agarwal_migrate_content( $content, $overrides, &$requests ) {
	// Keep the count of child placeholders stable by migrating each child independently.
	$blocks = parse_blocks( str_replace( 'riteshag@seas.upenn.edu', 'riteshag@engineering.upenn.edu', $content ) );
	$fix_children = function ( $items ) use ( &$fix_children, $overrides, &$requests ) {
		$result = array();
		foreach ( $items as $block ) {
			// Transform this node separately. Its children are visited by the main transformer.
			$before = $block['innerBlocks'];
			$converted = agarwal_migrate_blocks( array( $block ), $overrides, $requests );
			if ( ! $converted ) { continue; }
			$node = $converted[0];
			// Core groups can lose placeholders/notes. Reconstruct the child slots in their original order.
			if ( $node['blockName'] === $block['blockName'] && $before ) {
				$children = array(); $parts = array(); $index = 0;
				foreach ( $block['innerContent'] as $part ) {
					if ( null !== $part ) { $parts[] = $part; continue; }
					$child = $fix_children( array( $before[ $index++ ] ) );
					foreach ( $child as $new_child ) { $children[] = $new_child; $parts[] = null; }
				}
				$node['innerBlocks'] = $children; $node['innerContent'] = $parts;
			}
			$result[] = $node;
		}
		return $result;
	};
	return serialize_blocks( $fix_children( $blocks ) );
}

function agarwal_upgrade_schema_ready() {
	foreach ( array( 'publication', 'person', 'lab_news', 'media_card' ) as $type ) { if ( ! post_type_exists( $type ) ) { return false; } }
	return true;
}

/** Replace removed theme-file references in a reviewed draft, without writing any media records. */
function agarwal_placeholder_theme_images( $content ) {
 $walk = function ( $blocks, $parent = '' ) use ( &$walk ) {
  foreach ( $blocks as &$block ) {
   if ( 'core/image' === $block['blockName'] ) {
    $tag = new WP_HTML_Tag_Processor( $block['innerHTML'] );
    $src = $tag->next_tag( 'img' ) ? (string) $tag->get_attribute( 'src' ) : '';
    if ( agarwal_is_removed_theme_image( $src ) ) {
     $classes = $block['attrs']['className'] ?? '';
     $html = '<figure class="wp-block-image size-full' . ( $classes ? ' ' . esc_attr( $classes ) : '' ) . '"><img alt=""/></figure>';
     $image = array( 'blockName' => 'core/image', 'attrs' => array( 'className' => $classes, 'sizeSlug' => 'full', 'linkDestination' => 'none' ), 'innerBlocks' => array(), 'innerHTML' => $html, 'innerContent' => array( $html ) );
     if ( 'agarwal/person' === $parent ) { $block = $image; }
     else {
      $block = array( 'blockName' => 'core/group', 'attrs' => array( 'className' => 'pi-image-slot', 'layout' => array( 'type' => 'default' ) ), 'innerBlocks' => array( $image ), 'innerHTML' => '<div class="wp-block-group pi-image-slot"></div>', 'innerContent' => array( '<div class="wp-block-group pi-image-slot">', null, '</div>' ) );
     }
    }
   }
   $block['innerBlocks'] = $walk( $block['innerBlocks'], $block['blockName'] );
  }
  return $blocks;
 };
 return serialize_blocks( $walk( parse_blocks( $content ) ) );
}

function agarwal_apply_reviewed_preview( $id, $restore = false ) {
	$source = get_post( $id );
	if ( ! current_user_can( 'manage_options' ) || ! $source || 'page' !== $source->post_type || ! current_user_can( 'edit_post', $id ) ) { return new WP_Error( 'agarwal_permissions', 'You cannot update this page.' ); }
	$draft = get_post( absint( get_post_meta( $id, '_agarwal_preview_id', true ) ) );
	$hash = hash( 'sha256', $source->post_content );
	if ( ! $restore && ( ! $draft || 'page' !== $draft->post_type || 'draft' !== $draft->post_status || (int) get_post_meta( $draft->ID, '_agarwal_source_id', true ) !== (int) $id || get_post_meta( $draft->ID, '_agarwal_source_hash', true ) !== $hash ) ) { return new WP_Error( 'agarwal_changed', 'The original page changed or its Page draft is unavailable. Prepare a fresh preview so newer edits are preserved.' ); }
	if ( $restore && ( ! metadata_exists( 'post', $id, '_agarwal_before_pods' ) || get_post_meta( $id, '_agarwal_applied_hash', true ) !== $hash ) ) { return new WP_Error( 'agarwal_changed', 'The page changed after the update, or no snapshot is available. Use WordPress revisions to reconcile newer edits.' ); }
	$content = $restore ? get_post_meta( $id, '_agarwal_before_pods', true ) : $draft->post_content;
	wp_save_post_revision( $id );
	if ( ! $restore && $source->post_content !== $content ) {
		// Retain the first pre-Pods copy and the immediately previous reviewed state.
		add_post_meta( $id, '_agarwal_original_before_pods', wp_slash( $source->post_content ), true );
		update_post_meta( $id, '_agarwal_before_pods', wp_slash( $source->post_content ) );
	}
	$saved = wp_update_post( array( 'ID' => $id, 'post_content' => wp_slash( $content ) ), true );
	if ( is_wp_error( $saved ) ) { return $saved; }
	update_post_meta( $id, '_agarwal_applied_hash', hash( 'sha256', $content ) );
	if ( $restore ) { delete_post_meta( $id, '_agarwal_preview_id' ); delete_post_meta( $id, '_agarwal_applied_hash' ); }
	return true;
}

function agarwal_content_update_screen() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$message = ''; $error = '';
	if ( isset( $_POST['agarwal_content_action'] ) ) {
		check_admin_referer( 'agarwal_content_update' );
		$id = absint( $_POST['source_id'] ?? 0 ); $source = get_post( $id );
		$action = sanitize_key( wp_unslash( $_POST['agarwal_content_action'] ) );
		if ( ! $source || 'page' !== $source->post_type || ! current_user_can( 'edit_post', $id ) ) { $error = 'The source page is unavailable or you cannot edit it.'; }
		elseif ( ! agarwal_upgrade_schema_ready() ) { $error = 'Activate Pods and confirm all four content types exist before preparing an update.'; }
		elseif ( 'preview' === $action ) {
			$overrides = array_map( 'intval', (array) ( $_POST['matches'] ?? array() ) );
			$requests = array(); $content = agarwal_migrate_content( $source->post_content, $overrides, $requests );
			$missing = array_filter( $requests, function ( $request ) { return 0 === $request['value']; } );
			if ( $missing ) { $error = 'Choose a replacement for each unresolved item below, or explicitly remove that old placement. The original page has not changed.'; }
			else {
				$content = agarwal_placeholder_theme_images( $content );
				if ( is_wp_error( $content ) ) { $error = $content->get_error_message(); }
				else {
				$draft = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => $source->post_title . ' — Pods preview', 'post_content' => wp_slash( $content ) ), true );
				if ( is_wp_error( $draft ) ) { $error = $draft->get_error_message(); }
				else {
					update_post_meta( $draft, '_agarwal_source_id', $id );
					update_post_meta( $draft, '_agarwal_source_hash', hash( 'sha256', $source->post_content ) );
					update_post_meta( $id, '_agarwal_preview_id', $draft );
					$message = 'Draft preview created. Review its appearance and selections before applying it to the original page.';
				}
				}
			}
		}
		elseif ( in_array( $action, array( 'apply', 'restore' ), true ) ) {
			if ( empty( $_POST['reviewed'] ) ) { $error = 'Confirm that you reviewed the preview and have a database/uploads backup.'; }
			else {
				$saved = agarwal_apply_reviewed_preview( $id, 'restore' === $action );
				if ( is_wp_error( $saved ) ) { $error = $saved->get_error_message(); }
				else { $message = 'apply' === $action ? 'Reviewed content applied. Page status, URL, Pods records, and uploads are preserved.' : 'Previous page content restored.'; }
			}
		}
	}
	?>
	<div class="wrap"><h1>Agarwal content update</h1>
	<p>Theme updates do not overwrite saved pages. Prepare a draft for each existing page, review it, then apply it. Records come from your existing Pods; this tool never imports duplicate records or changes their fields.</p>
	<?php if ( $message ) : ?><div class="notice notice-success"><p><?php echo esc_html( $message ); ?></p></div><?php endif; ?>
	<?php if ( $error ) : ?><div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div><?php endif; ?>
	<?php if ( ! agarwal_upgrade_schema_ready() ) : ?><p><strong>Pods or one of the four content types is unavailable. Preview/apply is disabled.</strong></p><?php endif; ?>
	<?php foreach ( agarwal_starter_pages() as $slug => $title ) :
		$page = get_page_by_path( $slug, OBJECT, 'page' ); if ( ! $page ) { continue; }
		$matches = isset( $source ) && $source && $source->ID === $page->ID ? (array) ( $_POST['matches'] ?? array() ) : array();
		$requests = array(); $converted = agarwal_migrate_content( $page->post_content, $matches, $requests );
		$draft = get_post( absint( get_post_meta( $page->ID, '_agarwal_preview_id', true ) ) );
		?>
		<form method="post" style="background:white;border:1px solid #ccd0d4;padding:20px;margin:20px 0;max-width:1050px">
		<h2><?php echo esc_html( $title ); ?></h2><?php wp_nonce_field( 'agarwal_content_update' ); ?><input type="hidden" name="source_id" value="<?php echo absint( $page->ID ); ?>">
		<?php foreach ( $requests as $key => $request ) : ?>
		<p><label><?php echo esc_html( $request['label'] ); ?><br>
		<?php if ( $request['type'] ) : ?><select name="matches[<?php echo esc_attr( $key ); ?>]" style="max-width:100%"><option value="0">Choose a published record…</option><option value="-1" <?php selected( $request['value'], -1 ); ?>>Remove this old placement</option>
		<?php foreach ( agarwal_records( $request['type'] ) as $record ) :
			if ( ! empty( $request['person_type'] ) && $request['person_type'] !== agarwal_record_text( $record->ID, 'ag_person_type' ) ) { continue; }
			$field = 'publication' === $request['type'] ? 'ag_paper_name' : ( 'lab_news' === $request['type'] ? 'ag_news_name' : '' );
			$label = $field ? agarwal_record_text( $record->ID, $field ) : $record->post_title;
			?><option value="<?php echo absint( $record->ID ); ?>" <?php selected( $request['value'], $record->ID ); ?>><?php echo esc_html( wp_strip_all_tags( $label ?: $record->post_title ) ); ?></option><?php endforeach; ?></select><?php endif; ?></label></p>
		<?php endforeach; ?>
		<details><summary>Inspect proposed block markup</summary><pre style="max-height:250px;overflow:auto;white-space:pre-wrap"><?php echo esc_html( $converted ); ?></pre></details>
		<p><button class="button" name="agarwal_content_action" value="preview" <?php disabled( ! agarwal_upgrade_schema_ready() ); ?>>Prepare draft preview</button>
		<?php if ( $draft && 'draft' === $draft->post_status ) : ?><a class="button" target="_blank" rel="noopener" href="<?php echo esc_url( get_preview_post_link( $draft ) ); ?>">View draft</a> <a class="button" href="<?php echo esc_url( get_edit_post_link( $draft->ID ) ); ?>">Edit draft selections</a><?php endif; ?></p>
		<p><label><input type="checkbox" name="reviewed" value="1"> I reviewed this draft and have a database/uploads backup.</label></p>
		<button class="button button-primary" name="agarwal_content_action" value="apply" <?php disabled( ! $draft || ! agarwal_upgrade_schema_ready() ); ?>>Apply reviewed draft to original page</button>
		<?php if ( metadata_exists( 'post', $page->ID, '_agarwal_before_pods' ) ) : ?><button class="button" name="agarwal_content_action" value="restore">Restore previous page content</button><?php endif; ?>
		</form>
	<?php endforeach; ?></div>
	<?php
}

add_action( 'admin_menu', function () {
	add_theme_page( 'Agarwal content update', 'Agarwal content update', 'manage_options', 'agarwal-content-update', 'agarwal_content_update_screen' );
} );
