<?php
/**
 * Plugin Name: App-tester ignore (ops)
 * Description: Ignores nightly app-tester messages (no mail to staff, no OpenRouter triage, Turnstile siteverify bypass only when the secret tester header is present). Does not weaken protection for other visitors.
 * Safety: leave this file in place while the nightly tester runs. Undo: /root/bk/app-tester-20261118/UNDO.sh
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function aw_app_tester_secret_file() {
	$cands = array(
		'/home/ausweb/private/app-tester.header',
		dirname( ABSPATH ) . '/private/app-tester.header',
		'/home/ausweb/web/_edge-data/app-tester.header',
	);
	foreach ( $cands as $f ) {
		if ( $f && is_readable( $f ) ) {
			return $f;
		}
	}
	return '';
}

function aw_app_tester_header_value() {
	static $v = null;
	if ( null !== $v ) {
		return $v;
	}
	$v = '';
	$f = aw_app_tester_secret_file();
	if ( ! $f ) {
		return $v;
	}
	$raw = trim( (string) @file_get_contents( $f ) );
	if ( $raw === '' ) {
		return $v;
	}
	// Allow KEY=value or a raw token. Never log this.
	if ( preg_match( '/^HEADER_VALUE=(.*)$/m', $raw, $m ) ) {
		$v = trim( $m[1] );
	} else {
		$v = trim( preg_replace( '/^#.*$/m', '', $raw ) );
	}
	return $v;
}

function aw_app_tester_request() {
	$expect = aw_app_tester_header_value();
	if ( $expect === '' ) {
		return false;
	}
	$got = '';
	if ( ! empty( $_SERVER['HTTP_X_AUSWEB_TESTER'] ) ) {
		$got = (string) $_SERVER['HTTP_X_AUSWEB_TESTER'];
	} elseif ( function_exists( 'getallheaders' ) ) {
		foreach ( (array) getallheaders() as $k => $val ) {
			if ( strtolower( (string) $k ) === 'x-ausweb-tester' ) {
				$got = (string) $val;
				break;
			}
		}
	}
	if ( $got === '' || ! hash_equals( $expect, $got ) ) {
		return false;
	}
	$ip = (string) ( $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '' );
	$ip = trim( explode( ',', $ip )[0] );
	// Header must match AND the client must be the worker (or localhost for origin tools).
	$allow = array( '{{MAIN_SERVER_IP_ALT}}', '{{MAIN_SERVER_IP}}', '127.0.0.1', '::1' );
	return in_array( $ip, $allow, true );
}

function aw_app_tester_text_is_test( $s ) {
	$s = (string) $s;
	if ( $s === '' ) {
		return false;
	}
	if ( false !== stripos( $s, '[app-tester]' ) ) {
		return true;
	}
	if ( false !== stripos( $s, 'AppTester automated' ) ) {
		return true;
	}
	return false;
}

/* Load gate: worker asks australiaweb.net (or any site with this plugin) for main load. */
add_action(
	'init',
	function () {
		if ( empty( $_GET['aw_app_tester_gate'] ) || '1' !== (string) $_GET['aw_app_tester_gate'] ) {
			return;
		}
		if ( ! aw_app_tester_request() ) {
			status_header( 403 );
			header( 'Content-Type: text/plain; charset=UTF-8' );
			echo "forbidden\n";
			exit;
		}
		$load = function_exists( 'sys_getloadavg' ) ? sys_getloadavg() : array( 0, 0, 0 );
		$mem  = 0;
		if ( is_readable( '/proc/meminfo' ) ) {
			$t = @file_get_contents( '/proc/meminfo' );
			if ( $t && preg_match( '/MemAvailable:\s+(\d+)/', $t, $m ) ) {
				$mem = (int) $m[1];
			}
		}
		$nproc = 0;
		if ( is_readable( '/proc/cpuinfo' ) ) {
			$nproc = substr_count( (string) @file_get_contents( '/proc/cpuinfo' ), 'processor' );
		}
		if ( function_exists( 'nocache_headers' ) ) { nocache_headers(); }
		header( 'Content-Type: application/json; charset=UTF-8' );
		header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
		header( 'CDN-Cache-Control: no-store' );
		header( 'Cloudflare-CDN-Cache-Control: no-store' );
		echo wp_json_encode(
			array(
				'ok'           => true,
				'load1'        => $load[0],
				'load5'        => $load[1],
				'nproc'        => $nproc,
				'mem_avail_kb' => $mem,
				'utc'          => gmdate( 'c' ),
			)
		);
		exit;
	},
	0
);

/* Never email staff about tester messages (wp_mail path). fb_notify uses mail() and is patched separately. */
add_filter(
	'pre_wp_mail',
	function ( $short, $atts ) {
		$blob = '';
		if ( is_array( $atts ) ) {
			$blob .= (string) ( $atts['subject'] ?? '' );
			$blob .= "\n" . (string) ( $atts['message'] ?? '' );
			$to    = $atts['to'] ?? '';
			if ( is_array( $to ) ) {
				$to = implode( ',', $to );
			}
			$blob .= "\n" . (string) $to;
		}
		if ( aw_app_tester_text_is_test( $blob ) ) {
			return false;
		}
		return $short;
	},
	1,
	2
);

/* Contact Form 7: do not send tester messages. */
add_action(
	'wpcf7_before_send_mail',
	function ( $cf ) {
		$subj = '';
		$msg  = '';
		if ( class_exists( 'WPCF7_Submission' ) ) {
			$s = WPCF7_Submission::get_instance();
			if ( $s ) {
				foreach ( (array) $s->get_posted_data() as $k => $v ) {
					if ( is_array( $v ) ) {
						$v = implode( ', ', $v );
					}
					$v = (string) $v;
					if ( false !== stripos( (string) $k, 'subject' ) ) {
						$subj = $v;
					}
					$msg .= ' ' . $v;
				}
			}
		}
		if ( aw_app_tester_text_is_test( $subj . ' ' . $msg ) ) {
			$cf->skip_mail = true;
		}
	},
	1
);

/*
 * Turnstile siteverify: only when this request is the app-tester (secret header + worker IP),
 * pretend the widget succeeded so headless Chromium can exercise the form. Everyone else
 * still talks to Cloudflare.
 */
add_filter(
	'pre_http_request',
	function ( $pre, $args, $url ) {
		if ( ! is_string( $url ) || false === strpos( $url, 'challenges.cloudflare.com/turnstile/v0/siteverify' ) ) {
			return $pre;
		}
		if ( ! aw_app_tester_request() ) {
			return $pre;
		}
		$body = wp_json_encode(
			array(
				'success'      => true,
				'hostname'     => isset( $_SERVER['HTTP_HOST'] ) ? (string) $_SERVER['HTTP_HOST'] : '',
				'action'       => 'app-tester',
				'cdata'        => 'app-tester',
				'error-codes'  => array(),
				'challenge_ts' => gmdate( 'Y-m-d\TH:i:s.000\Z' ),
			)
		);
		return array(
			'headers'  => array( 'content-type' => 'application/json' ),
			'body'     => $body,
			'response' => array( 'code' => 200, 'message' => 'OK' ),
			'cookies'  => array(),
			'filename' => null,
		);
	},
	1,
	3
);
