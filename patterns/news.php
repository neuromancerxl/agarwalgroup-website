<?php
/**
 * Title: News starting layout
 * Slug: agarwal/news
 * Categories: agarwal
 * Block Types: core/post-content
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<!-- wp:group {"className":"page wrap","layout":{"type":"default"}} -->
<div class="wp-block-group page wrap">
<!-- wp:group {"className":"page-heading","layout":{"type":"default"}} -->
<div class="wp-block-group page-heading">
<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">News</h1>
<!-- /wp:heading -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"news-list","layout":{"type":"default"}} -->
<div class="wp-block-group news-list">
<!-- wp:agarwal/news {"mode":"catalog"} /-->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
