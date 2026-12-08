<?php
/*
Plugin Name: Local Aus Footer
Description: Replaces the GeneratePress "Built with" credit with the site's own copyright line.
Version: 1.0.0
*/
if (!defined('ABSPATH')) exit;
add_filter('generate_copyright', function () {
    return '&copy; ' . date('Y') . ' ' . esc_html(get_bloginfo('name'));
}, 99);
