<?php
/* worker-five-20261112 (t2634u): the US world import had used Geofabrik extract filenames as country names.
 * Places now sit in United States; old region hub pages / region country archives 301 to the US ones.
 * Undo: delete this file (and run /root/bk/worker-five-20261112/aw-world-us-undo.sql). */
if(!defined('ABSPATH')) exit;
add_action('template_redirect',function(){
  $p=parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH);
  if(preg_match('#^/world/us-(midwest|northeast|pacific|south|west)-latest-osm/?$#',(string)$p)){ wp_redirect(home_url('/world/united-states/'),301); exit; }
  if(preg_match('#^/places/state/us-(midwest|northeast|pacific|south|west)-latest-osm(/page/\d+)?/?$#',(string)$p)){ wp_redirect(home_url('/places/state/united-states/'),301); exit; }
},1);
