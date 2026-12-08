<?php
add_filter('site_icon_meta_tags',function($t){$u=content_url('uploads/aw-pwa/');return [
'<link rel="icon" href="'.$u.'aw-icon-32.png" sizes="32x32" type="image/png" />',
'<link rel="icon" href="'.$u.'aw-icon-192.png" sizes="192x192" type="image/png" />',
'<link rel="apple-touch-icon" sizes="180x180" href="'.$u.'aw-apple-180.png" />',
'<meta name="msapplication-TileImage" content="'.$u.'aw-icon-512.png" />'];});
