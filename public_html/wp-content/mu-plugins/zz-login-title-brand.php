<?php
/**
 * Plugin Name: Login title brand (login-title-20261112)
 * Description: Login page shows the site name instead of "WordPress" (title, logo text, logo link).
 * Undo: /root/bk/login-title-20261112/UNDO.sh
 */
defined( 'ABSPATH' ) || exit;
add_filter( 'login_title', function ( $login_title, $title ) {
	return sprintf( '%1$s &lsaquo; %2$s', $title, get_bloginfo( 'name', 'display' ) );
}, 99, 2 );
add_filter( 'login_headertext', function ( $t ) {
	return ( '' === (string) $t || false !== stripos( (string) $t, 'wordpress' ) ) ? get_bloginfo( 'name', 'display' ) : $t;
}, 99 );
add_filter( 'login_headerurl', function ( $u ) {
	return ( '' === (string) $u || false !== stripos( (string) $u, 'wordpress.org' ) ) ? home_url( '/' ) : $u;
}, 99 );
