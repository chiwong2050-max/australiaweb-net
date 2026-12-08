<?php
/* Hold prohibited promotional content in direct wpdb writes; no raw SQL is logged. */
add_filter('query',function($sql){
 if(function_exists('aw_spam_content') && preg_match('/^\s*(?:INSERT|REPLACE|UPDATE)\b/i',$sql) && aw_spam_content($sql)) return '';
 return $sql;
},PHP_INT_MAX);
