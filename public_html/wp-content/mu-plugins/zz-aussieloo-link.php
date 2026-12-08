<?php
// Aussie Loo footer link (t973). Undo: delete this file.
add_action("wp_footer",function(){ if(is_admin()) return; echo "<script src=\"/aloo.js?v=2\" defer></script>"; },99);
