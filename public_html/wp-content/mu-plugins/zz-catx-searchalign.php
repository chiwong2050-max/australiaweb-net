<?php
/* t1436 search form alignment (keyword + location + mic + Use my location). Undo: /root/bk/searchalign-20261101/UNDO.sh */
if(!defined('ABSPATH'))exit;
add_action('wp_head',function(){if(is_admin())return;
 echo '<link rel="stylesheet" id="catx-searchalign-css" href="'.esc_url(content_url('mu-plugins/catx-searchalign.css')).'?v=20261101c" media="all">'."\n";},999);
add_action('wp_footer',function(){if(is_admin())return;?>
<script>(function(){function f(){document.querySelectorAll('form.directorist-search-form .directorist-search-field').forEach(function(d){var l=d.querySelector(':scope>.directorist-search-field__label'),i=d.querySelector('input.directorist-form-element');if(l&&i&&!i.getAttribute('placeholder')){var t=l.textContent.trim();if(t){i.setAttribute('placeholder',t);if(!i.getAttribute('aria-label'))i.setAttribute('aria-label',t);}}});}if(document.readyState!='loading')f();else document.addEventListener('DOMContentLoaded',f);setTimeout(f,1500);})();</script>
<?php },99);
