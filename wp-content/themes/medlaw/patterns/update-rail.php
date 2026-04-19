<?php
/**
 * Title: Update Rail
 * Slug: medlaw/update-rail
 * Categories: medlaw
 * Description: Query loop rail for recent updates.
 */
?>

<!-- wp:group {"className":"medlaw-home-updates","lock":{"move":true,"remove":true},"layout":{"type":"constrained"}} -->
<div id="knowledge-updates" class="wp-block-group medlaw-home-updates">
  <!-- wp:heading {"level":2} -->
  <h2 class="wp-block-heading">Recent Updates</h2>
  <!-- /wp:heading -->
  <!-- wp:paragraph -->
  <p>Latest entries from ongoing product research and litigation monitoring.</p>
  <!-- /wp:paragraph -->
  <div class="medlaw-api-update-rail" data-medlaw-api-list="1" data-endpoint="updates" data-limit="6">
    <!-- wp:query {"queryId":10,"query":{"perPage":6,"postType":"med_update","order":"desc","orderBy":"date"}} -->
    <div class="wp-block-query">
      <!-- wp:post-template {"layout":{"type":"grid","columnCount":2}} -->
      <!-- wp:group {"className":"medlaw-surface","style":{"spacing":{"padding":{"top":"16px","right":"16px","bottom":"16px","left":"16px"}}}} -->
      <div class="wp-block-group medlaw-surface" style="padding-top:16px;padding-right:16px;padding-bottom:16px;padding-left:16px">
        <!-- wp:post-title {"isLink":true,"level":3} /-->
        <!-- wp:post-date /-->
        <!-- wp:post-excerpt {"moreText":"Read update"} /-->
      </div>
      <!-- /wp:group -->
      <!-- /wp:post-template -->
    </div>
    <!-- /wp:query -->
  </div>
</div>
<!-- /wp:group -->
