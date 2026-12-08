<?php
/**
 * Plugin Name: Hide WordPress branding (2026-11-10)
 * Description: Hides visible WordPress giveaways (generator, login logo, footer, default From name, email wording) and serves friendly /forgot-password/ (and /sign-in/ where that page already exists) in user-facing emails. Does not block wp-login.php, wp-admin, wp-content, wp-includes, wp-json, sitemaps or robots.txt. Undo: delete this file (and see /root/bk/hide-wp-branding-20261110/UNDO.sh).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function hwb_name() {
	return wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
}
function hwb_host() {
	return preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
}
function hwb_fp_url( $args = array() ) {
	$url = home_url( '/forgot-password/' );
	return $args ? add_query_arg( $args, $url ) : $url;
}
function hwb_sign_in_page() {
	$p = get_page_by_path( 'sign-in' );
	return ( $p && 'publish' === $p->post_status ) ? $p : null;
}
function hwb_fp_page() {
	$p = get_page_by_path( 'forgot-password' );
	return ( $p && 'publish' === $p->post_status ) ? $p : null;
}
function hwb_path() {
	$path = (string) parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH );
	return trim( rawurldecode( $path ), '/' );
}
function hwb_is_fp_request() {
	if ( function_exists( 'is_page' ) && is_page( 'forgot-password' ) ) {
		return true;
	}
	return 'forgot-password' === hwb_path();
}

/* ---------- 1) Generator, RSS version, cache-safe ?ver= hash ---------- */
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );
foreach ( array( 'rss2', 'atom', 'rdf', 'comment', 'export' ) as $t ) {
	add_filter( "get_the_generator_{$t}", '__return_empty_string' );
}

add_filter( 'style_loader_src', 'hwb_hash_ver', 998 );
add_filter( 'script_loader_src', 'hwb_hash_ver', 998 );
function hwb_hash_ver( $src ) {
	if ( ! is_string( $src ) || false === strpos( $src, 'ver=' ) ) {
		return $src;
	}
	$ver = get_bloginfo( 'version' );
	if ( $ver && false !== strpos( $src, 'ver=' . $ver ) ) {
		$hash = substr( md5( 'hwb-ver' . $ver ), 0, 10 );
		$src  = remove_query_arg( 'ver', $src );
		$src  = add_query_arg( 'ver', $hash, $src );
	}
	return $src;
}

/* ---------- 2) Login logo + link; footer “powered by” -> site name ---------- */
add_filter( 'login_headerurl', function () { return home_url( '/' ); } );
add_filter( 'login_headertext', function () { return hwb_name(); } );
add_action(
	'login_head',
	function () {
		$logo = '';
		$id   = get_theme_mod( 'custom_logo' );
		if ( $id ) {
			$u = wp_get_attachment_image_url( $id, 'medium' );
			if ( $u ) {
				$logo = $u;
			}
		}
		if ( ! $logo && function_exists( 'has_site_icon' ) && has_site_icon() ) {
			$logo = get_site_icon_url( 192 );
		}
		echo '<style id="hwb-login">';
		if ( $logo ) {
			echo 'body.login #login h1 a{background-image:url(' . esc_url( $logo ) . ')!important;background-size:contain!important;background-repeat:no-repeat!important;background-position:center!important;width:200px!important;height:84px!important;text-indent:-9999px}';
		} else {
			echo 'body.login #login h1 a{background:none!important;text-indent:0!important;overflow:visible!important;width:auto!important;height:auto!important;font-size:24px!important;font-weight:700;color:#222;display:block;text-align:center}';
		}
		echo '</style>';
	},
	5
);

add_filter(
	'gettext',
	function ( $t, $orig ) {
		if ( 'Proudly powered by %s' === $orig || 'Powered by %s' === $orig || 'Proudly powered by WordPress' === $orig || 'Powered by WordPress' === $orig ) {
			return hwb_name();
		}
		return $t;
	},
	10,
	2
);
add_filter( 'twentytwenty_credits', 'hwb_name', 99 );
add_filter( 'twentytwentyone_credits', 'hwb_name', 99 );

add_action(
	'template_redirect',
	function () {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_feed() ) {
			return;
		}
		ob_start( 'hwb_footer_replace' );
	},
	1
);
function hwb_footer_replace( $h ) {
	if ( ! is_string( $h ) || $h === '' ) {
		return $h;
	}
	$name = esc_html( hwb_name() );
	$h    = preg_replace( '#(?:Proudly\s+)?[Pp]owered\s+by\s*(?:<a[^>]*>)?\s*WordPress\s*(?:</a>)?\.?#i', $name, $h );
	$h    = preg_replace( '#<a[^>]*href=["\']https?://(?:[a-z]+\.)?wordpress\.org/?["\'][^>]*>\s*WordPress\.org\s*</a>#i', '', $h );
	$h    = preg_replace( '#<meta\s+name=["\']generator["\'][^>]*>#i', '', $h );
	return $h;
}

/* ---------- 3) Emails: From name + noreply, wording, Directorist title, friendly links ---------- */
add_filter(
	'wp_mail_from_name',
	function ( $n ) {
		return ( ! $n || 'WordPress' === $n ) ? hwb_name() : $n;
	},
	100
);
add_filter(
	'wp_mail_from',
	function ( $f ) {
		$noreply = 'noreply@' . hwb_host();
		if ( ! $f || 'wordpress@' . hwb_host() === strtolower( $f ) || 0 === stripos( $f, 'wordpress@' ) ) {
			return $noreply;
		}
		return $f;
	},
	100
);
add_action(
	'phpmailer_init',
	function ( $m ) {
		if ( empty( $m->Sender ) || 0 === stripos( (string) $m->Sender, 'wordpress@' ) ) {
			$m->Sender = 'noreply@' . hwb_host();
		}
	},
	100
);

add_filter( 'lostpassword_url', function () { return hwb_fp_url(); }, 99 );
add_filter(
	'retrieve_password_message',
	function ( $message, $key, $user_login ) {
		return hwb_rewrite_mail_text( $message, $key, $user_login );
	},
	99,
	3
);
add_filter(
	'retrieve_password_title',
	function ( $title ) {
		return hwb_brand_words( $title );
	},
	99
);
add_filter(
	'wp_new_user_notification_email',
	function ( $email ) {
		if ( isset( $email['subject'] ) ) {
			$email['subject'] = hwb_brand_words( $email['subject'] );
		}
		if ( isset( $email['message'] ) ) {
			$email['message'] = hwb_rewrite_mail_text( $email['message'] );
		}
		return $email;
	},
	99
);
add_filter( 'wp_mail', 'hwb_wp_mail', 99 );
function hwb_wp_mail( $atts ) {
	if ( isset( $atts['subject'] ) ) {
		$atts['subject'] = hwb_brand_words( $atts['subject'] );
	}
	if ( isset( $atts['message'] ) ) {
		$atts['message'] = hwb_rewrite_mail_text( $atts['message'] );
	}
	return $atts;
}

function hwb_rewrite_mail_text( $text, $key = '', $login = '' ) {
	if ( ! is_string( $text ) || $text === '' ) {
		return $text;
	}
	$text = preg_replace_callback(
		'#https?://[^\s"\'<>]*wp-login\.php[^\s"\'<>]*#i',
		function ( $m ) {
			return hwb_friendly_from_login_url( $m[0] );
		},
		$text
	);
	$text = preg_replace( '#<title>\s*Directorist\s*</title>#i', '<title>' . esc_html( hwb_name() ) . '</title>', $text );
	return hwb_brand_words( $text );
}
function hwb_friendly_from_login_url( $url ) {
	$q = array();
	$p = wp_parse_url( $url );
	if ( ! empty( $p['query'] ) ) {
		parse_str( html_entity_decode( $p['query'] ), $q );
	}
	$action = isset( $q['action'] ) ? $q['action'] : '';
	if ( in_array( $action, array( 'lostpassword', 'retrievepassword' ), true ) ) {
		return hwb_fp_url();
	}
	if ( in_array( $action, array( 'rp', 'resetpass' ), true ) || isset( $q['key'] ) ) {
		return hwb_fp_url( $q );
	}
	if ( hwb_sign_in_page() && ( $action === '' || $action === 'login' ) ) {
		unset( $q['action'] );
		return $q ? add_query_arg( $q, home_url( '/sign-in/' ) ) : home_url( '/sign-in/' );
	}
	return $url;
}
function hwb_brand_words( $text ) {
	$held = array();
	$text = preg_replace_callback(
		'#(?:https?://[^\s"\'<>]+|/wp-(?:login\.php|admin|content|includes|json|sitemap|cron)[^\s"\'<>]*)#i',
		function ( $m ) use ( &$held ) {
			$k          = "\x01HWB" . count( $held ) . "\x01";
			$held[ $k ] = $m[0];
			return $k;
		},
		$text
	);
	$text = preg_replace( '/\bWordPress\b/', hwb_name(), $text );
	if ( $held ) {
		$text = str_replace( array_keys( $held ), array_values( $held ), $text );
	}
	return $text;
}

/* ---------- 4) /forgot-password/ (use existing page if present; never block wp-login.php) ---------- */
add_action(
	'template_redirect',
	function () {
		if ( is_admin() || wp_doing_ajax() ) {
			return;
		}
		if ( ! hwb_is_fp_request() && ! ( is_404() && 'forgot-password' === hwb_path() ) ) {
			return;
		}
		nocache_headers();
		if ( ! headers_sent() ) {
			header( 'X-Robots-Tag: noindex, follow', true );
		}
		// Existing WP page: let the theme render; only take over a 404.
		if ( hwb_fp_page() && ! is_404() ) {
			return;
		}
		if ( is_404() || ! hwb_fp_page() ) {
			global $wp_query;
			$wp_query->is_404 = false;
			$wp_query->is_page = true;
			status_header( 200 );
			hwb_render_fp_standalone();
			exit;
		}
	},
	1
);
add_filter(
	'wp_robots',
	function ( $r ) {
		if ( hwb_is_fp_request() ) {
			$r['noindex'] = true;
			$r['follow']  = true;
			unset( $r['index'] );
		}
		return $r;
	},
	20
);
add_filter(
	'the_content',
	function ( $c ) {
		if ( ! hwb_is_fp_request() || ! in_the_loop() ) {
			return $c;
		}
		if ( hwb_reset_mode() ) {
			return hwb_render_reset_form();
		}
		// Leave an existing form (e.g. [dof_forgot]) alone.
		if ( is_string( $c ) && ( false !== stripos( $c, 'name="user_login"' ) || false !== stripos( $c, 'dof_forgot' ) || false !== stripos( $c, 'dof_fp' ) ) ) {
			return $c;
		}
		return hwb_render_request_form();
	},
	20
);
add_shortcode( 'hwb_forgot', function () {
	return hwb_reset_mode() ? hwb_render_reset_form() : hwb_render_request_form();
} );

function hwb_reset_mode() {
	$a = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	return in_array( $a, array( 'rp', 'resetpass' ), true ) || isset( $_GET['key'] ) || isset( $_POST['hwb_pass1'] ); // phpcs:ignore
}

function hwb_render_request_form() {
	if ( is_user_logged_in() ) {
		return '<p>You are signed in. <a href="' . esc_url( home_url( '/' ) ) . '">Go to the site</a>.</p>';
	}
	$out  = '';
	$done = false;
	if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['hwb_fp'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$ip = md5( (string) ( $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '' ) );
		$k  = 'hwb_fp_' . $ip;
		$n  = (int) get_transient( $k );
		$t  = (int) ( $_POST['hwb_t'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! empty( $_POST['hwb_hp'] ) || $t > time() - 3 ) { // phpcs:ignore
			$out .= '<p>Sorry, please try again.</p>';
		} elseif ( $n >= 5 ) {
			$out .= '<p>Too many requests. Please try again in an hour.</p>';
		} else {
			set_transient( $k, $n + 1, HOUR_IN_SECONDS );
			$login = sanitize_text_field( wp_unslash( $_POST['user_login'] ?? '' ) ); // phpcs:ignore
			if ( $login && function_exists( 'retrieve_password' ) ) {
				retrieve_password( $login );
			}
			$done = true;
			$out .= '<p>If that email address or username has an account here, we have emailed a link to set a new password. It can take a few minutes; please check your spam folder too.</p>';
		}
	}
	if ( ! $done ) {
		$out .= '<p>Enter the email address (or username) you signed up with. We will email you a link to set a new password.</p>'
			. '<form method="post" style="max-width:420px"><p><label for="hwb_login">Email or username</label><br><input type="text" id="hwb_login" name="user_login" required autocomplete="username" style="width:100%;padding:10px;font-size:16px"></p>'
			. '<p style="position:absolute;left:-9999px" aria-hidden="true"><label>Leave empty<input type="text" name="hwb_hp" tabindex="-1" autocomplete="off"></label></p>'
			. '<input type="hidden" name="hwb_t" value="' . esc_attr( (string) time() ) . '"><input type="hidden" name="hwb_fp" value="1">'
			. '<p><button type="submit" style="padding:10px 18px;font-size:16px">Email me a reset link</button></p></form>';
	}
	$back = hwb_sign_in_page() ? home_url( '/sign-in/' ) : home_url( '/' );
	$lab  = hwb_sign_in_page() ? 'Back to sign in' : 'Back to the site';
	return $out . '<p><a href="' . esc_url( $back ) . '">' . esc_html( $lab ) . '</a></p>';
}

function hwb_render_reset_form() {
	$login = isset( $_REQUEST['login'] ) ? sanitize_user( wp_unslash( $_REQUEST['login'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$key   = isset( $_REQUEST['key'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['key'] ) ) : ''; // phpcs:ignore
	$rp    = 'hwb-reset-' . COOKIEHASH;
	if ( ! $key && ! empty( $_COOKIE[ $rp ] ) ) {
		$c = explode( ':', wp_unslash( $_COOKIE[ $rp ] ), 2 ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$login = $login ?: ( $c[0] ?? '' );
		$key   = $key ? $key : ( $c[1] ?? '' );
	}
	$user = ( $login && $key ) ? check_password_reset_key( $key, $login ) : new WP_Error( 'invalid_key', 'This reset link is not valid.' );
	if ( is_wp_error( $user ) ) {
		return '<p>This password reset link is not valid, or it has expired. Please request a new one.</p>' . hwb_render_request_form();
	}
	if ( ! empty( $_GET['key'] ) && 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { // phpcs:ignore
		$val = $login . ':' . $key;
		setcookie( $rp, $val, 0, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
		wp_safe_redirect( hwb_fp_url( array( 'action' => 'resetpass', 'login' => $login ) ) );
		exit;
	}
	$err = '';
	if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['hwb_pass1'] ) ) { // phpcs:ignore
		if ( ! isset( $_POST['hwb_rp_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['hwb_rp_nonce'] ) ), 'hwb-reset-' . $user->ID ) ) {
			$err = 'Sorry, please try again.';
		} else {
			$p1 = $_POST['hwb_pass1'] ?? ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$p2 = $_POST['hwb_pass2'] ?? ''; // phpcs:ignore
			if ( $p1 === '' || $p1 !== $p2 ) {
				$err = 'Please enter the same password in both fields.';
			} elseif ( strlen( $p1 ) < 8 ) {
				$err = 'Please choose a password of at least 8 characters.';
			} else {
				reset_password( $user, $p1 );
				setcookie( $rp, ' ', time() - YEAR_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
				$in = hwb_sign_in_page() ? home_url( '/sign-in/' ) : wp_login_url();
				return '<p>Your password has been updated. You can now <a href="' . esc_url( $in ) . '">sign in</a>.</p>';
			}
		}
	}
	$o = $err ? '<p>' . esc_html( $err ) . '</p>' : '';
	$o .= '<p>Choose a new password for your ' . esc_html( hwb_name() ) . ' account.</p>'
		. '<form method="post" style="max-width:420px">'
		. wp_nonce_field( 'hwb-reset-' . $user->ID, 'hwb_rp_nonce', true, false )
		. '<input type="hidden" name="action" value="resetpass"><input type="hidden" name="login" value="' . esc_attr( $login ) . '">'
		. '<p><label for="hwb_pass1">New password</label><br><input type="password" id="hwb_pass1" name="hwb_pass1" required autocomplete="new-password" style="width:100%;padding:10px;font-size:16px"></p>'
		. '<p><label for="hwb_pass2">Confirm new password</label><br><input type="password" id="hwb_pass2" name="hwb_pass2" required autocomplete="new-password" style="width:100%;padding:10px;font-size:16px"></p>'
		. '<p><button type="submit" style="padding:10px 18px;font-size:16px">Save new password</button></p></form>';
	return $o;
}

function hwb_render_fp_standalone() {
	$title = 'Forgot Password';
	$html  = '<h1>' . esc_html( $title ) . '</h1>' . ( hwb_reset_mode() ? hwb_render_reset_form() : hwb_render_request_form() );
	if ( function_exists( 'get_header' ) && ! function_exists( 'oc_head' ) ) {
		add_filter( 'pre_get_document_title', function () use ( $title ) { return $title . ' – ' . hwb_name(); }, 99 );
		get_header();
		echo '<main id="hwb-forgot" class="site-main" style="max-width:720px;margin:2rem auto;padding:0 16px">' . $html . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		get_footer();
		hwb_print_ts();
		return;
	}
	echo '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,follow"><title>'
		. esc_html( $title . ' – ' . hwb_name() ) . '</title></head><body style="font-family:system-ui,sans-serif;max-width:720px;margin:2rem auto;padding:0 16px">'
		. '<p><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html( hwb_name() ) . '</a></p>'
		. $html;
	hwb_print_ts();
	echo '</body></html>'; // phpcs:ignore
}

function hwb_print_ts() {
	// Stub /forgot-password/index.php never runs template_redirect, so the Turnstile
	// output-buffer hook in zz-catx-antispam.php would not fire without this.
	if ( function_exists( 'catx_ts_on' ) && catx_ts_on() && function_exists( 'catx_ts_tag' ) ) {
		echo catx_ts_tag();
	}
}

/* ---------- 5) Default Meta widget “WordPress.org” link ---------- */
add_filter( 'widget_meta_poweredby', '__return_empty_string' );

/* Sites with plain permalinks (empty permalink_structure) may not pass /forgot-password/ to WordPress. A tiny stub file lets nginx find the path. */
add_action( 'init', 'hwb_maybe_fp_stub', 0 );
function hwb_maybe_fp_stub() {
	if ( get_option( 'permalink_structure' ) ) {
		return;
	}
	$dir  = trailingslashit( ABSPATH ) . 'forgot-password';
	$file = $dir . '/index.php';
	$mark = 'hwb_render_fp_standalone';
	if ( file_exists( $file ) && false !== strpos( (string) file_get_contents( $file ), $mark ) ) {
		return;
	}
	if ( file_exists( $file ) ) {
		return; // unknown file; do not overwrite
	}
	if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
		return;
	}
	$code  = "<?php\n/* hide-wp-branding stub; undo by deleting this folder */\n";
	$code .= "require dirname( __DIR__ ) . '/wp-load.php';\n";
	$code .= "status_header( 200 );\n";
	$code .= "if ( function_exists( 'nocache_headers' ) ) { nocache_headers(); }\n";
	$code .= "if ( ! headers_sent() ) { header( 'X-Robots-Tag: noindex, follow', true ); }\n";
	$code .= "if ( function_exists( 'hwb_render_fp_standalone' ) ) { hwb_render_fp_standalone(); exit; }\n";
	$code .= "wp_die( esc_html( get_bloginfo( 'name' ) ) );\n";
	if ( false !== file_put_contents( $file, $code ) ) {
		@chmod( $file, 0644 );
	}
}

