<?php
/**
 * Title: Topic Grid Three Up
 * Slug: medlaw/topic-grid-three-up
 * Categories: medlaw
 * Description: Three-column topic entry grid.
 */
?>

<!-- wp:group {"className":"medlaw-home-topics","lock":{"move":true,"remove":true},"style":{"spacing":{"padding":{"top":"20px","bottom":"20px"}}},"layout":{"type":"constrained"}} -->
<div id="knowledge-topics" class="wp-block-group medlaw-home-topics" style="padding-top:20px;padding-bottom:20px">
  <!-- wp:heading {"level":2} -->
  <h2 class="wp-block-heading">Core Topic Hubs</h2>
  <!-- /wp:heading -->
  <!-- wp:paragraph -->
  <p>Start with a topic hub to view related products, injury context, and linked litigation developments.</p>
  <!-- /wp:paragraph -->

  <div class="medlaw-api-topic-grid" data-medlaw-api-list="1" data-endpoint="topics" data-limit="3">
    <!-- wp:columns -->
    <div class="wp-block-columns">
      <!-- wp:column -->
      <div class="wp-block-column">
        <!-- wp:group {"className":"medlaw-surface","style":{"spacing":{"padding":{"top":"24px","right":"24px","bottom":"24px","left":"24px"}}}} -->
        <div class="wp-block-group medlaw-surface" style="padding-top:24px;padding-right:24px;padding-bottom:24px;padding-left:24px">
          <!-- wp:heading {"level":3} -->
          <h3 class="wp-block-heading">GLP-1</h3>
          <!-- /wp:heading -->
          <!-- wp:paragraph -->
          <p>Review related product, diagnosis, and litigation updates.</p>
          <!-- /wp:paragraph -->
        </div>
        <!-- /wp:group -->
      </div>
      <!-- /wp:column -->

      <!-- wp:column -->
      <div class="wp-block-column">
        <!-- wp:group {"className":"medlaw-surface","style":{"spacing":{"padding":{"top":"24px","right":"24px","bottom":"24px","left":"24px"}}}} -->
        <div class="wp-block-group medlaw-surface" style="padding-top:24px;padding-right:24px;padding-bottom:24px;padding-left:24px">
          <!-- wp:heading {"level":3} -->
          <h3 class="wp-block-heading">Dupixent</h3>
          <!-- /wp:heading -->
          <!-- wp:paragraph -->
          <p>Track current reports and active legal review pathways.</p>
          <!-- /wp:paragraph -->
        </div>
        <!-- /wp:group -->
      </div>
      <!-- /wp:column -->

      <!-- wp:column -->
      <div class="wp-block-column">
        <!-- wp:group {"className":"medlaw-surface","style":{"spacing":{"padding":{"top":"24px","right":"24px","bottom":"24px","left":"24px"}}}} -->
        <div class="wp-block-group medlaw-surface" style="padding-top:24px;padding-right:24px;padding-bottom:24px;padding-left:24px">
          <!-- wp:heading {"level":3} -->
          <h3 class="wp-block-heading">Depo-Provera</h3>
          <!-- /wp:heading -->
          <!-- wp:paragraph -->
          <p>Understand current litigation stage and related records guidance.</p>
          <!-- /wp:paragraph -->
        </div>
        <!-- /wp:group -->
      </div>
      <!-- /wp:column -->
    </div>
    <!-- /wp:columns -->
  </div>
</div>
<!-- /wp:group -->
