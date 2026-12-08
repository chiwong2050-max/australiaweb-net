<?php
/* Site mail sender: From and envelope sender use noreply@<this domain> so SPF/DKIM/DMARC align. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
function zz_mf_addr() { $h = preg_replace( '/^www\./', '', wp_parse_url( home_url(), PHP_URL_HOST ) ); return 'noreply@' . $h; }
add_filter( 'wp_mail_from', function ( $f ) { return zz_mf_addr(); }, 99 );
add_filter( 'wp_mail_from_name', function ( $n ) { return ( ! $n || 'WordPress' === $n ) ? get_bloginfo( 'name' ) : $n; }, 99 );
add_action( 'phpmailer_init', function ( $m ) { $m->Sender = zz_mf_addr(); }, 99 );
