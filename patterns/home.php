<?php
/**
 * Title: Home starting layout
 * Slug: agarwal/home
 * Categories: agarwal
 * Block Types: core/post-content
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<!-- wp:group {"className":"page","layout":{"type":"default"}} -->
<div class="wp-block-group page">
<!-- wp:group {"className":"home-top","layout":{"type":"default"}} -->
<div class="wp-block-group home-top">
<!-- wp:group {"tagName":"section","className":"home-intro wrap","layout":{"type":"default"}} -->
<section class="wp-block-group home-intro wrap">
<!-- wp:group {"className":"home-text","layout":{"type":"default"}} -->
<div class="wp-block-group home-text">
<!-- wp:paragraph {"className":"eyebrow"} -->
<p class="eyebrow">Research / Penn Materials Science</p>
<!-- /wp:paragraph -->
<!-- wp:heading {"level":1,"anchor":"home-title"} -->
<h1 id="home-title" class="wp-block-heading"><span class="hero-quantum">Quantum materials,</span><br>
              <span class="hero-photonics">photonics</span> and<br>
              <span class="hero-phase">phase change</span></h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"home-summary"} -->
<p class="home-summary">We study light–matter interactions and the structural and electronic properties of materials at the nanoscale.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"slideshow","layout":{"type":"default"}} -->
<div class="wp-block-group slideshow">
<!-- wp:agarwal/slideshow -->
<!-- wp:agarwal/media {"placement":"home","topic":"quantum"} /-->
<!-- wp:agarwal/media {"placement":"home","topic":"photonics"} /-->
<!-- wp:agarwal/media {"placement":"home","topic":"phase"} /-->
<!-- /wp:agarwal/slideshow -->
</div>
<!-- /wp:group -->
</section>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"wrap home-lower","layout":{"type":"default"}} -->
<div class="wp-block-group wrap home-lower">
<!-- wp:group {"tagName":"section","className":"home-section","layout":{"type":"default"}} -->
<section class="wp-block-group home-section">
<!-- wp:group {"className":"section-title","layout":{"type":"default"}} -->
<div class="wp-block-group section-title">
<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Recent papers</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><a href="<?php echo esc_url( agarwal_page_url( 'publications' ) ); ?>">Publications</a></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"home-papers","layout":{"type":"default"}} -->
<div class="wp-block-group home-papers">
<!-- wp:agarwal/paper-list {"paperIds":[],"compact":false} /-->
</div>
<!-- /wp:group -->
</section>
<!-- /wp:group -->
<!-- wp:group {"tagName":"section","className":"home-section home-news","layout":{"type":"default"}} -->
<section class="wp-block-group home-section home-news">
<!-- wp:group {"className":"section-title","layout":{"type":"default"}} -->
<div class="wp-block-group section-title">
<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">News</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><a href="<?php echo esc_url( agarwal_page_url( 'news' ) ); ?>">More</a></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:agarwal/news {"mode":"selected","newsIds":[]} /-->
</section>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
