<?php
/* Plugin Name: AW Modern UI (CSS layer) - delete this file + aw-modern-ui.css to undo */
add_action('wp_enqueue_scripts',function(){
  if(is_admin())return;
  $f=__DIR__.'/aw-modern-ui.css';
  wp_enqueue_style('aw-modern-ui',content_url('mu-plugins/aw-modern-ui.css'),[],filemtime($f));
  $a=defined('AW_ACCENT')?AW_ACCENT:'#00843d';
  wp_add_inline_style('aw-modern-ui',':root{--aw-accent:'.$a.'}');
},99);
