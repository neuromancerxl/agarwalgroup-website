<?php
/**
 * Title: People starting layout
 * Slug: agarwal/people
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
<h1 class="wp-block-heading">People</h1>
<!-- /wp:heading -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"people-layout","layout":{"type":"default"}} -->
<div class="wp-block-group people-layout">
<!-- wp:group {"tagName":"nav","className":"people-nav","layout":{"type":"default"}} -->
<nav class="wp-block-group people-nav">
<!-- wp:paragraph -->
<p><a href="#principal-investigator" class="active" aria-current="location">PI</a></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><a href="#phd-students">PhDs</a></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><a href="#alumni">Alumni</a></p>
<!-- /wp:paragraph -->
</nav>
<!-- /wp:group -->
<!-- wp:group {"className":"people-content","layout":{"type":"default"}} -->
<div class="wp-block-group people-content">
<!-- wp:group {"tagName":"section","anchor":"principal-investigator","className":"people-section","layout":{"type":"default"}} -->
<section id="principal-investigator" class="wp-block-group people-section">
<!-- wp:heading {"level":2,"anchor":"pi-title"} -->
<h2 id="pi-title" class="wp-block-heading">Principal investigator</h2>
<!-- /wp:heading -->
<!-- wp:group {"className":"person","layout":{"type":"default"}} -->
<div class="wp-block-group person">
<!-- wp:group {"className":"pi-image-slot","layout":{"type":"default"}} -->
<div class="wp-block-group pi-image-slot">
<!-- wp:image {"className":"pi-photo","sizeSlug":"full","linkDestination":"none"} -->
<figure class="wp-block-image size-full pi-photo"><img alt=""/></figure>
<!-- /wp:image -->
</div>
<!-- /wp:group -->
<!-- wp:group {"layout":{"type":"default"}} -->
<div class="wp-block-group">
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Ritesh Agarwal</h3>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"position"} -->
<p class="position">Professor of Materials Science and Engineering<br>Srinivasa Ramanujan Distinguished Scholar</p>
<!-- /wp:paragraph -->
<!-- wp:group {"className":"pi-description","layout":{"type":"default"}} -->
<div class="wp-block-group pi-description">
<!-- wp:paragraph -->
<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Integer posuere erat a ante venenatis dapibus posuere velit aliquet. Donec sed odio dui, et commodo cursus magna. Maecenas faucibus mollis interdum. Vestibulum id ligula porta felis euismod semper. Praesent commodo cursus magna, vel scelerisque nisl consectetur et. Nullam quis risus eget urna mollis ornare vel eu leo. Aenean lacinia bibendum nulla sed consectetur. Sed posuere consectetur est at lobortis. Cras mattis consectetur purus sit amet fermentum. Curabitur blandit tempus porttitor. Aenean eu leo quam. Pellentesque ornare sem lacinia quam venenatis vestibulum. Etiam porta sem malesuada magna mollis euismod. Donec posuere consectetur.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>Vivamus sagittis lacus vel augue laoreet rutrum faucibus dolor auctor. Etiam porta sem malesuada mollis euismod. Fusce dapibus, tellus ac cursus commodo, tortor condimentum nibh, ut fermentum massa justo sit amet risus. Morbi leo risus, porta ac consectetur ac, vestibulum at eros. Nulla vitae elit libero, a pharetra augue. Duis mollis, est non commodo luctus, nisi erat porttitor ligula, eget lacinia odio sem nec elit. Donec id elit non mi porta gravida at eget metus. Curabitur blandit tempus porttitor. Aenean eu leo quam. Pellentesque ornare sem lacinia quam venenatis vestibulum. Etiam porta sem malesuada magna mollis euismod. Donec posuere consectetur.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"person-links","layout":{"type":"default"}} -->
<div class="wp-block-group person-links">
<!-- wp:paragraph -->
<p><a href="mailto:riteshag@engineering.upenn.edu">riteshag@engineering.upenn.edu</a></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><a href="https://viest.upenn.edu/people/ritesh-agarwal" target="_blank" rel="noopener">Penn profile</a></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><a href="https://scholar.google.com/citations?hl=en&user=qK4q4IUAAAAJ" target="_blank" rel="noopener">Publications</a></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
</section>
<!-- /wp:group -->
<!-- wp:group {"tagName":"section","anchor":"phd-students","className":"people-section","layout":{"type":"default"}} -->
<section id="phd-students" class="wp-block-group people-section">
<!-- wp:heading {"level":2,"anchor":"phd-title"} -->
<h2 id="phd-title" class="wp-block-heading">PhD students</h2>
<!-- /wp:heading -->
<!-- wp:group {"className":"phd-grid","layout":{"type":"default"}} -->
<div class="wp-block-group phd-grid">
<!-- wp:agarwal/person /-->
</div>
<!-- /wp:group -->
</section>
<!-- /wp:group -->
<!-- wp:group {"tagName":"section","anchor":"alumni","className":"people-section","layout":{"type":"default"}} -->
<section id="alumni" class="wp-block-group people-section">
<!-- wp:heading {"level":2,"anchor":"alumni-title"} -->
<h2 id="alumni-title" class="wp-block-heading">Alumni</h2>
<!-- /wp:heading -->
<!-- wp:agarwal/alumni /-->
</section>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
