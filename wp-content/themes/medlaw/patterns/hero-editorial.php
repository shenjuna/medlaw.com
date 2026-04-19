<?php
/**
 * Title: Hero Editorial
 * Slug: medlaw/hero-editorial
 * Categories: medlaw
 * Description: Editorial hero with two CTA actions.
 */

$hero_illustration = esc_url(content_url('/home-hero.jpeg'));
?>

<!-- wp:group {"className":"medlaw-hero-editorial","lock":{"move":true,"remove":true},"style":{"spacing":{"padding":{"top":"64px","bottom":"48px"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group medlaw-hero-editorial" style="padding-top:64px;padding-bottom:48px">
  <!-- wp:paragraph {"className":"medlaw-hero-eyebrow"} -->
  <p class="medlaw-hero-eyebrow">Medical-Legal Knowledge Center</p>
  <!-- /wp:paragraph -->

  <!-- wp:heading {"level":1,"fontSize":"h1","className":"medlaw-hero-title"} -->
  <h1 class="wp-block-heading medlaw-hero-title has-h-1-font-size">Medical-Legal Review for<br>Complex Product Injury Claims</h1>
  <!-- /wp:heading -->

  <!-- wp:columns {"verticalAlignment":"top","className":"medlaw-hero-content-row"} -->
  <div class="wp-block-columns are-vertically-aligned-top medlaw-hero-content-row">
    <!-- wp:column {"verticalAlignment":"top","width":"56%","className":"medlaw-hero-primary"} -->
    <div class="wp-block-column is-vertically-aligned-top medlaw-hero-primary" style="flex-basis:56%">
      <!-- wp:image {"sizeSlug":"full","linkDestination":"none","className":"medlaw-hero-media"} -->
      <figure class="wp-block-image size-full medlaw-hero-media"><img src="<?php echo $hero_illustration; ?>" alt="Medical-legal review process illustration."/></figure>
      <!-- /wp:image -->
    </div>
    <!-- /wp:column -->

    <!-- wp:column {"verticalAlignment":"top","width":"44%","className":"medlaw-hero-secondary"} -->
    <div class="wp-block-column is-vertically-aligned-top medlaw-hero-secondary" style="flex-basis:44%">

      <!-- wp:paragraph {"fontSize":"body-large"} -->
      <p class="has-body-large-font-size">Structured bilingual legal information, litigation updates, and confidential individualized case review.</p>
      <!-- /wp:paragraph -->

      <!-- wp:list {"className":"medlaw-hero-proof-list"} -->
      <ul class="medlaw-hero-proof-list">
        <li>Bilingual content flow for English and Chinese readers.</li>
        <li>Research updates organized by product, injury, and litigation stage.</li>
        <li>Secure intake path for individualized case evaluation.</li>
      </ul>
      <!-- /wp:list -->

      <!-- wp:buttons {"className":"medlaw-hero-actions"} -->
      <div class="wp-block-buttons medlaw-hero-actions">
        <!-- wp:button -->
        <div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/case-review/">Start Case Review</a></div>
        <!-- /wp:button -->

        <!-- wp:button {"className":"is-style-outline"} -->
        <div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="/topic/">Explore Topics</a></div>
        <!-- /wp:button -->
      </div>
      <!-- /wp:buttons -->
    </div>
    <!-- /wp:column -->
  </div>
  <!-- /wp:columns -->
</div>
<!-- /wp:group -->
