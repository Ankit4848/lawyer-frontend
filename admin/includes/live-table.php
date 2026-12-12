<?php
// "Here now" table. Filled by admin.js from the live feed (text only), refreshed every 15 seconds.
// Expects $live (live_payload()).
?>
<div class="table-wrap">
  <table class="table table--stack table--live" data-live-table>
    <thead>
      <tr>
        <th>Address</th>
        <th>Device</th>
        <th>Place</th>
        <th>Current page</th>
        <th>Came from</th>
        <th>Landing page</th>
        <th>Pages</th>
        <th>On this page</th>
        <th>On site</th>
      </tr>
    </thead>
    <tbody></tbody>
  </table>
  <p class="empty" data-live-empty<?php echo $live['rows'] ? ' hidden' : ''; ?>>Nobody is on the website right now.</p>
  <script type="application/json" data-live-rows><?php
    echo json_encode($live['rows'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?></script>
</div>
