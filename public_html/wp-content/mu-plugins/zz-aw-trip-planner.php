<?php
/* Plugin Name: AW Trip Planner
   Description: A free day-by-day road trip planner at /trip-planner/ with shareable plans at /trip/<code>/. Free data only: OpenStreetMap tiles, OSRM routing, Nominatim search, Overpass places. No keys, no AI. Ported from the old Anything build.
   Why: visitors asked for a trip planner; the real logic (ordering, day splitting, interest picking) is reused, not rebuilt.
   Undo: delete this file AND the awtrip/ folder (flushing rewrite rules once restores the site to normal). */
if (!defined('ABSPATH')) exit;

require_once __DIR__ . '/awtrip/awtrip-lib.php';   // pure logic (no WordPress, no network)
require_once __DIR__ . '/awtrip/awtrip-http.php';  // tables + cached OSRM/Nominatim/Overpass + trip storage
require_once __DIR__ . '/awtrip/awtrip-rest.php';  // REST routes (awtrip/v1)
require_once __DIR__ . '/awtrip/awtrip-pages.php'; // /trip-planner/ and /trip/<code>/ pages, sitemap, robots, llms.txt
