<?php
/**
 * Title: Article With Rail
 * Slug: medlaw/article-with-rail
 * Categories: medlaw
 * Description: Article-first knowledge layout with sticky guidance rail.
 */
?>

<!-- wp:columns {"verticalAlignment":"top","className":"medlaw-knowledge-layout","lock":{"move":true,"remove":true}} -->
<div class="wp-block-columns are-vertically-aligned-top medlaw-knowledge-layout">
  <!-- wp:column {"verticalAlignment":"top","width":"68%","className":"medlaw-knowledge-main"} -->
  <div class="wp-block-column is-vertically-aligned-top medlaw-knowledge-main" style="flex-basis:68%">
    <!-- wp:post-content {"layout":{"type":"constrained"}} /-->
  </div>
  <!-- /wp:column -->

  <!-- wp:column {"verticalAlignment":"top","width":"32%","className":"medlaw-rail"} -->
  <div class="wp-block-column is-vertically-aligned-top medlaw-rail" style="flex-basis:32%">
    <!-- wp:shortcode -->
    [medlaw_knowledge_sidebar context="single"]
    <!-- /wp:shortcode -->
  </div>
  <!-- /wp:column -->
</div>
<!-- /wp:columns -->
