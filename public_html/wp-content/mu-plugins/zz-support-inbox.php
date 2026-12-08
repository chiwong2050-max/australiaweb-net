<?php
/**
 * Plugin Name: Support Inbox (zz-support-inbox, shared file, 2026-11-10, t2450)
 * One admin inbox for this site's support messages: contact-form posts (lu_message, dof_message),
 * Contact Form 7 (stored here as si_message), the zz-feedback table, and this site's support@
 * mailbox (/home/ausweb/mail/<domain>/support).
 * A server cron (/usr/local/bin/support-inbox-cron.sh -> `wp support-inbox run`) labels new messages
 * spam / real / unsure / adult-risk and drafts a reply with OpenRouter (cheap model, capped),
 * except adult-risk listing enquiries, which get a canned decline and are sent automatically
 * through the normal send path (logged in SI_DIR/auto-decline.log). Every other category stays
 * draft-only: those replies go out ONLY when an admin presses "Send reply". After a run with new
 * real/unsure messages it emails one HTML+plain-text summary to support@<domain>
 * (From: noreply@<domain>) with the full message, the full draft reply, and a
 * Review and send link. Undo: /root/bk/si-adult-decline-20261127/zz-support-inbox.php
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
define( 'SI_VER', '1.0' );
define( 'SI_MODEL', 'openai/gpt-4o-mini' );
define( 'SI_DIR', '/home/ausweb/.support-inbox' );
define( 'SI_DAY_CAP', 0.50 );   // USD per day across all sites
define( 'SI_RUN_CAP', 25 );     // messages per site per run
define( 'SI_MAX_CHARS', 4000 );

function si_table() { global $wpdb; return $wpdb->prefix . 'support_inbox'; }
function si_host() { return preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ); }
function si_brand() { return html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ); }
function si_signoff_name() {
	$brand = trim( si_brand() );
	$host  = si_host();
	if ( $brand === '' ) { return $host; }
	$brand_c = strtolower( preg_replace( '/[^a-z0-9]/i', '', $brand ) );
	$host_c  = strtolower( preg_replace( '/[^a-z0-9]/i', '', $host ) );
	if ( $brand_c && false !== stripos( $brand, $host ) ) { return $brand; }
	if ( preg_match( '/\.[a-z0-9]+$/i', $brand ) && $brand_c && false !== strpos( $host_c, $brand_c ) ) { return $brand; }
	if ( preg_match( '/\.([a-z0-9]+)$/i', $host, $m ) ) {
		$tld = $m[1];
		$host_core_c = strtolower( preg_replace( '/[^a-z0-9]/i', '', preg_replace( '/\.[^.]+$/', '', $host ) ) );
		if ( $brand_c === $host_core_c ) {
			$visible = preg_replace( '/\s+/', '', $brand );
			if ( ! preg_match( '/\.[a-z0-9]+$/i', $visible ) ) { $visible .= '.' . $tld; }
			return $visible;
		}
	}
	return $brand . ' (' . $host . ')';
}
function si_support() { return apply_filters( 'si_support_email', 'support@' . si_host() ); }

function si_install() {
	if ( get_option( 'si_db_ver' ) === SI_VER ) { return; }
	global $wpdb; require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . si_table() . " (
 id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
 src varchar(12) NOT NULL,
 src_id bigint(20) unsigned NOT NULL,
 created datetime NOT NULL,
 name varchar(190) NOT NULL DEFAULT '',
 email varchar(190) NOT NULL DEFAULT '',
 topic varchar(190) NOT NULL DEFAULT '',
 lang varchar(8) NOT NULL DEFAULT '',
 url varchar(255) NOT NULL DEFAULT '',
 message mediumtext NOT NULL,
 label varchar(10) NOT NULL DEFAULT '',
 summary varchar(255) NOT NULL DEFAULT '',
 draft text NOT NULL,
 status varchar(10) NOT NULL DEFAULT 'new',
 cost decimal(10,6) NOT NULL DEFAULT 0,
 classified datetime DEFAULT NULL,
 notified tinyint(1) NOT NULL DEFAULT 0,
 log text NOT NULL,
 PRIMARY KEY  (id),
 UNIQUE KEY src (src,src_id),
 KEY status (status)
) " . $wpdb->get_charset_collate() . ';' );
	update_option( 'si_db_ver', SI_VER, false );
}
add_action( 'admin_init', 'si_install' );

/* ---------- Contact Form 7 store (only where CF7 is active) ---------- */
add_action( 'init', function () {
	register_post_type( 'si_message', array( 'label' => 'CF7 messages', 'public' => false, 'show_ui' => false, 'supports' => array( 'title', 'editor' ) ) );
} );
add_action( 'wpcf7_before_send_mail', function ( $cf ) {
	if ( ! class_exists( 'WPCF7_Submission' ) ) { return; }
	$s = WPCF7_Submission::get_instance(); if ( ! $s ) { return; }
	$d = (array) $s->get_posted_data(); $name = $email = $subj = $msg = '';
	foreach ( $d as $k => $v ) {
		if ( is_array( $v ) ) { $v = implode( ', ', $v ); } $v = trim( (string) $v ); if ( '' === $v || 0 === strpos( $k, '_' ) ) { continue; }
		if ( ! $email && false !== stripos( $k, 'email' ) && is_email( $v ) ) { $email = $v; }
		elseif ( ! $name && false !== stripos( $k, 'name' ) ) { $name = $v; }
		elseif ( ! $subj && false !== stripos( $k, 'subject' ) ) { $subj = $v; }
		elseif ( strlen( $v ) > strlen( $msg ) ) { $msg = $v; }
	}
	if ( '' === $msg && '' === $email ) { return; }
	$id = wp_insert_post( array( 'post_type' => 'si_message', 'post_status' => 'private', 'post_title' => '[' . ( $subj ? $subj : $cf->title() ) . '] ' . $name . ' <' . $email . '>', 'post_content' => $msg ) );
	if ( $id && ! is_wp_error( $id ) ) { update_post_meta( $id, '_si_email', $email ); update_post_meta( $id, '_si_name', $name ); update_post_meta( $id, '_si_topic', $subj ? $subj : $cf->title() ); }
} );

/* ---------- Sources -> inbox table ---------- */
function si_parse_title( $t ) {
	$t = html_entity_decode( (string) $t, ENT_QUOTES, 'UTF-8' );
	if ( preg_match( '/^\[([^\]]*)\]\s*(.*?)\s*(?:<([^>]*)>)?\s*$/u', $t, $m ) ) { return array( $m[1], $m[2], $m[3] ?? '' ); }
	return array( '', $t, '' );
}
function si_ingest() {
	global $wpdb; si_install(); $n = 0; $T = si_table();
	foreach ( array( 'lu' => 'lu_message', 'dof' => 'dof_message', 'cf7' => 'si_message' ) as $src => $pt ) {
		if ( ! post_type_exists( $pt ) ) { continue; }
		$last = (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(src_id) FROM $T WHERE src=%s", $src ) );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT ID,post_title,post_content,post_date_gmt FROM {$wpdb->posts} WHERE post_type=%s AND post_status IN ('private','publish','pending','draft') AND ID>%d ORDER BY ID LIMIT 500", $pt, $last ) );
		foreach ( $rows as $r ) {
			list( $topic, $name, $email ) = si_parse_title( $r->post_title );
			$email = get_post_meta( $r->ID, 'lu' === $src ? '_luc_email' : '_si_email', true ) ?: $email;
			$topic = get_post_meta( $r->ID, 'lu' === $src ? '_luc_topic' : '_si_topic', true ) ?: $topic;
			$lang  = 'lu' === $src ? (string) get_post_meta( $r->ID, '_luc_lang', true ) : '';
			$n += (int) $wpdb->insert( $T, array( 'src' => $src, 'src_id' => $r->ID, 'created' => $r->post_date_gmt, 'name' => mb_substr( $name, 0, 190 ), 'email' => mb_substr( (string) $email, 0, 190 ), 'topic' => mb_substr( (string) $topic, 0, 190 ), 'lang' => $lang, 'message' => html_entity_decode( wp_strip_all_tags( $r->post_content ), ENT_QUOTES, 'UTF-8' ), 'draft' => '', 'log' => '' ) );
		}
	}
	$fb = $wpdb->base_prefix . 'site_feedback';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $fb ) ) === $fb ) {
		$last = (int) $wpdb->get_var( "SELECT MAX(src_id) FROM $T WHERE src='fb'" );
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $fb WHERE id>%d ORDER BY id LIMIT 500", $last ) ) as $r ) {
			$n += (int) $wpdb->insert( $T, array( 'src' => 'fb', 'src_id' => $r->id, 'created' => $r->created, 'name' => '', 'email' => (string) $r->email, 'topic' => 'feedback: ' . $r->type, 'lang' => (string) $r->lang, 'url' => mb_substr( (string) $r->url, 0, 255 ), 'message' => (string) $r->message, 'status' => ( 'new' === $r->status ? 'new' : 'done' ), 'draft' => '', 'log' => ( 'new' === $r->status ? '' : 'feedback status was ' . $r->status . ' before the inbox existed' ) ) );
		}
	}
	$n += si_ingest_mail();
	return $n;
}

/* ---------- support@ Maildir (2026-12-06) ---------- */
function si_mail_src_id( $key ) {
	return (int) hexdec( substr( hash( 'sha256', (string) $key ), 0, 15 ) );
}
function si_decode_hdr( $s ) {
	$s = preg_replace( '/\s+/', ' ', str_replace( array( "\r", "\n", "\t" ), array( '', ' ', ' ' ), (string) $s ) );
	if ( function_exists( 'iconv_mime_decode' ) ) {
		$d = @iconv_mime_decode( $s, 2, 'UTF-8' );
		if ( is_string( $d ) && $d !== '' ) { return $d; }
	}
	if ( function_exists( 'mb_decode_mimeheader' ) ) {
		$d = @mb_decode_mimeheader( $s );
		if ( is_string( $d ) && $d !== '' ) { return $d; }
	}
	return $s;
}
function si_split_headers( $raw ) {
	$raw = str_replace( "\r\n", "\n", (string) $raw );
	$p = preg_split( "/\n\n/", $raw, 2 );
	return array( $p[0], $p[1] ?? '' );
}
function si_hdr( $headers, $name ) {
	if ( preg_match( '/^' . preg_quote( $name, '/' ) . ':\s*(.*(?:\n[ \t].*)*)/im', (string) $headers, $m ) ) {
		return si_decode_hdr( $m[1] );
	}
	return '';
}
function si_parse_from( $from ) {
	$name = $email = '';
	if ( preg_match( '/([^<]*)<([^>]+)>/', (string) $from, $m ) ) {
		$name  = trim( $m[1], " \t\"'" );
		$email = trim( $m[2] );
	} elseif ( preg_match( '/[^\s]+@[^\s]+/', (string) $from, $m ) ) {
		$email = trim( $m[0], '<>' );
	}
	return array( $name, $email );
}
function si_decode_part( $body, $cte, $charset ) {
	$cte = strtolower( trim( (string) $cte ) );
	if ( 'base64' === $cte ) {
		$d = base64_decode( $body, true );
		if ( false !== $d ) { $body = $d; }
	} elseif ( 'quoted-printable' === $cte ) {
		$body = quoted_printable_decode( $body );
	}
	$charset = $charset ? $charset : 'UTF-8';
	if ( 0 !== strcasecmp( $charset, 'UTF-8' ) ) {
		$conv = function_exists( 'iconv' ) ? @iconv( $charset, 'UTF-8//IGNORE', $body ) : false;
		if ( is_string( $conv ) ) { $body = $conv; }
	}
	return $body;
}
function si_extract_body( $headers, $body ) {
	$ct = si_hdr( $headers, 'Content-Type' );
	$cte = si_hdr( $headers, 'Content-Transfer-Encoding' );
	$charset = '';
	if ( preg_match( '/charset="?([^";\s]+)/i', $ct, $m ) ) { $charset = $m[1]; }
	if ( preg_match( '/multipart\//i', $ct ) && preg_match( '/boundary="?([^";\r\n]+)"?/i', $ct, $m ) ) {
		$plain = $html = '';
		foreach ( explode( '--' . $m[1], $body ) as $part ) {
			if ( '' === $part || '--' === trim( $part ) ) { continue; }
			list( $ph, $pb ) = si_split_headers( ltrim( $part, "\n" ) );
			$pct = si_hdr( $ph, 'Content-Type' );
			if ( preg_match( '/multipart\//i', $pct ) ) {
				$sub = si_extract_body( $ph, $pb );
				if ( $sub ) { return $sub; }
				continue;
			}
			$pcte = si_hdr( $ph, 'Content-Transfer-Encoding' );
			$pcs = '';
			if ( preg_match( '/charset="?([^";\s]+)/i', $pct, $mm ) ) { $pcs = $mm[1]; }
			if ( false !== stripos( $pct, 'text/plain' ) ) { $plain = si_decode_part( $pb, $pcte, $pcs ); }
			elseif ( false !== stripos( $pct, 'text/html' ) && '' === $plain ) { $html = si_decode_part( $pb, $pcte, $pcs ); }
		}
		$body = ( '' !== $plain ) ? $plain : $html;
	} else {
		$body = si_decode_part( $body, $cte, $charset );
	}
	$body = html_entity_decode( wp_strip_all_tags( $body ), ENT_QUOTES, 'UTF-8' );
	$body = preg_replace( '/[ \t]+/', ' ', $body );
	$body = preg_replace( '/\n{3,}/', "\n\n", $body );
	if ( mb_strlen( $body ) > 20000 ) { $body = mb_substr( $body, 0, 20000 ) . "\n…"; }
	return trim( $body );
}
function si_signup_trouble_text( $text ) {
	return (bool) preg_match( '/very quick|too quick|wait a few seconds|can.?t sign ?up|cannot sign ?up|won\'?t let me|sign-?up (form|error|issue|problem|failed|would not)|couldn\'?t (register|sign|submit|create an account)|add (my|a|our) (business|listing|stay|company)|please add a (free )?listing|form check failed|add-listing|add listing trouble|would not let me create/i', (string) $text );
}
function si_mail_skip( $from, $email, $subj, $headers ) {
	$blob = $from . ' ' . $email;
	if ( preg_match( '/mailer-daemon|postmaster|no-?reply@|support-watch@/i', $blob ) ) { return true; }
	if ( preg_match( '/^noreply@/i', $email ) ) { return true; }
	if ( preg_match( '/message needs your reply|messages need your reply|Someone can.?t sign up on /i', $subj ) ) { return true; }
	if ( preg_match( '/^Auto-Submitted:\s*(?!no)/im', $headers ) ) { return true; }
	$host = si_host();
	$el = strtolower( $email );
	if ( $el === 'support@' . $host || $el === 'noreply@' . $host ) { return true; }
	return false;
}
function si_ingest_mail() {
	$dir = '/home/ausweb/mail/' . si_host() . '/support';
	if ( ! is_dir( $dir ) ) { return 0; }
	global $wpdb;
	$T = si_table();
	$n = 0;
	$cutoff = time() - ( 21 * 86400 );
	foreach ( array( 'new', 'cur' ) as $sub ) {
		$d = $dir . '/' . $sub;
		if ( ! is_dir( $d ) ) { continue; }
		$dh = @opendir( $d );
		if ( ! $dh ) { continue; }
		while ( false !== ( $f = readdir( $dh ) ) ) {
			if ( '.' === $f[0] ) { continue; }
			$path = $d . '/' . $f;
			if ( ! is_file( $path ) ) { continue; }
			$sz = filesize( $path );
			if ( $sz < 20 || $sz > 900000 ) { continue; }
			$raw = @file_get_contents( $path );
			if ( ! is_string( $raw ) ) { continue; }
			list( $headers, $body ) = si_split_headers( $raw );
			$from = si_hdr( $headers, 'From' );
			list( $name, $email ) = si_parse_from( $from );
			$subj = si_hdr( $headers, 'Subject' );
			if ( si_mail_skip( $from, $email, $subj, $headers ) ) { continue; }
			$date = si_hdr( $headers, 'Date' );
			$ts = $date ? strtotime( $date ) : false;
			if ( ! $ts ) { $ts = @filemtime( $path ) ?: time(); }
			if ( $ts < $cutoff ) { continue; }
			$mid = si_hdr( $headers, 'Message-ID' );
			$key = si_host() . '|' . ( $mid ? $mid : $path );
			$sid = si_mail_src_id( $key );
			if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $T WHERE src='mail' AND src_id=%d", $sid ) ) ) { continue; }
			$msg = si_extract_body( $headers, $body );
			if ( '' === $msg && '' === $email && '' === $subj ) { continue; }
			$topic = $subj;
			if ( si_signup_trouble_text( $subj . ' ' . $msg ) && 0 !== stripos( $topic, "Can't sign up" ) ) {
				$topic = "Can't sign up: " . $topic;
			}
			$ok = $wpdb->insert( $T, array(
				'src'     => 'mail',
				'src_id'  => $sid,
				'created' => gmdate( 'Y-m-d H:i:s', $ts ),
				'name'    => mb_substr( $name, 0, 190 ),
				'email'   => mb_substr( $email, 0, 190 ),
				'topic'   => mb_substr( $topic, 0, 190 ),
				'lang'    => '',
				'message' => $msg,
				'draft'   => '',
				'log'     => '',
			) );
			if ( $ok ) { $n++; }
			if ( $n >= 40 ) { closedir( $dh ); return $n; }
		}
		closedir( $dh );
	}
	return $n;
}

/* ---------- OpenRouter ---------- */
function si_key() {
	$f = '/home/ausweb/web/aussiesearch.app/private/as-keys.php'; $t = @file_get_contents( $f );
	return ( $t && preg_match( "/OPENROUTER_API_KEY'\s*,\s*'([^']+)'/", $t, $m ) ) ? $m[1] : '';
}
function si_spend( $add = 0.0 ) {
	if ( ! is_dir( SI_DIR ) ) { @mkdir( SI_DIR, 0750, true ); }
	$f = SI_DIR . '/spend.json'; $fh = @fopen( $f, 'c+' ); if ( ! $fh ) { return 0; }
	flock( $fh, LOCK_EX ); $d = json_decode( stream_get_contents( $fh ), true ); if ( ! is_array( $d ) ) { $d = array(); }
	$day = gmdate( 'Y-m-d' ); $h = si_host();
	if ( $add > 0 ) { $d[ $day ][ $h ] = round( ( $d[ $day ][ $h ] ?? 0 ) + $add, 6 ); $d[ $day ]['_calls'] = ( $d[ $day ]['_calls'] ?? 0 ) + 1; ftruncate( $fh, 0 ); rewind( $fh ); fwrite( $fh, wp_json_encode( $d, JSON_PRETTY_PRINT ) ); }
	$tot = 0; foreach ( (array) ( $d[ $day ] ?? array() ) as $k => $v ) { if ( '_calls' !== $k ) { $tot += $v; } }
	flock( $fh, LOCK_UN ); fclose( $fh ); return $tot;
}
function si_links() {
	$l = array( 'home' => home_url( '/' ) );
	foreach ( array( 'sign-in' => 'sign_in', 'forgot-password' => 'reset_password', 'contact' => 'support_form', 'dashboard' => 'dashboard', 'add-listing' => 'add_listing', 'list-your-service' => 'add_listing', 'my-listing' => 'dashboard' ) as $slug => $k ) {
		if ( empty( $l[ $k ] ) && get_page_by_path( $slug ) ) { $l[ $k ] = home_url( '/' . $slug . '/' ); }
	}
	if ( empty( $l['sign_in'] ) ) { $l['sign_in'] = wp_login_url(); }
	return $l;
}
function si_find_listing( $name ) {
	global $wpdb; $name = trim( (string) $name ); if ( mb_strlen( $name ) < 3 ) { return ''; }
	$types = array_diff( get_post_types( array( 'public' => true ) ), array( 'post', 'page', 'attachment' ) ); if ( ! $types ) { return ''; }
	$in = "'" . implode( "','", array_map( 'esc_sql', $types ) ) . "'";
	$id = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_status='publish' AND post_type IN ($in) AND post_title=%s LIMIT 1", $name ) );
	if ( ! $id ) { $id = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_status='publish' AND post_type IN ($in) AND post_title LIKE %s ORDER BY CHAR_LENGTH(post_title) LIMIT 1", $wpdb->esc_like( $name ) . '%' ) ); }
	return $id ? get_permalink( $id ) : '';
}
function si_call( $key, $sys, $user ) {
	$res = wp_remote_post( 'https://openrouter.ai/api/v1/chat/completions', array(
		'timeout' => 45,
		'headers' => array( 'Authorization' => 'Bearer ' . $key, 'Content-Type' => 'application/json', 'HTTP-Referer' => home_url( '/' ), 'X-Title' => 'Support Inbox' ),
		'body'    => wp_json_encode( array( 'model' => SI_MODEL, 'temperature' => 0.3, 'max_tokens' => 450, 'response_format' => array( 'type' => 'json_object' ), 'usage' => array( 'include' => true ), 'messages' => array( array( 'role' => 'system', 'content' => $sys ), array( 'role' => 'user', 'content' => $user ) ) ) ),
	) );
	if ( is_wp_error( $res ) ) { return $res; }
	$code = wp_remote_retrieve_response_code( $res ); $j = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( 200 !== $code || empty( $j['choices'][0]['message']['content'] ) ) { return new WP_Error( 'api', 'OpenRouter HTTP ' . $code . ' ' . substr( (string) ( $j['error']['message'] ?? '' ), 0, 120 ) ); }
	$u = $j['usage'] ?? array(); $cost = (float) ( $u['cost'] ?? 0 ); if ( ! $cost ) { $cost = ( $u['prompt_tokens'] ?? 0 ) * 0.15e-6 + ( $u['completion_tokens'] ?? 0 ) * 0.6e-6; }
	si_spend( $cost );
	$o = json_decode( $j['choices'][0]['message']['content'], true );
	return array( is_array( $o ) ? $o : array(), $cost );
}

function si_first_name( $r ) {
	$name = trim( (string) ( $r->name ?? '' ) );
	if ( $name === '' ) { return ''; }
	$part = preg_split( '/\s+/', $name )[0];
	$part = preg_replace( "/[^\p{L}\p{N}'’-]+/u", '', $part );
	return $part;
}
function si_adult_risk_reason( $r ) {
	$hay = strtolower( trim( (string) ( $r->name ?? '' ) . "\n" . (string) ( $r->topic ?? '' ) . "\n" . (string) ( $r->message ?? '' ) . "\n" . (string) ( $r->url ?? '' ) ) );
	if ( $hay === '' ) { return ''; }
	$plain = array(
		'tantra' => 'tantra',
		'tantric' => 'tantric',
		'erotic' => 'erotic',
		'sensual' => 'sensual',
		'nuru' => 'nuru',
		'happy ending' => 'happy ending',
		'happy-ending' => 'happy ending',
		'body-to-body' => 'body-to-body',
		'body to body' => 'body-to-body',
		'body2body' => 'body-to-body',
	);
	foreach ( $plain as $needle => $label ) {
		if ( false !== strpos( $hay, $needle ) ) { return $label; }
	}
	if ( preg_match( '/\badults?\s*-?\s*massage|\badults?\s+services?\b|\badults?\s+entertainment\b|\badults?\s+content\b|\badults?\s*-?\s*only\s+massage/', $hay ) ) { return 'adult'; }
	$care_escort = (bool) preg_match( '/\b(medical|hospital|patient|community)\s+escorts?\b|\bescorts?\s+to\b.{0,60}\bappointments?\b|\bescorts?\s+(clients?|patients?|residents?|participants?)\b/', $hay );
	if ( ! $care_escort && preg_match( '/\bescorts?\s+services?\b|\bescorts?.{0,40}\b(massag\w*|agenc(?:y|ies)|girls?|companionship)\b|\b(massag\w*|agenc(?:y|ies)|girls?|companionship)\b.{0,40}\bescorts?\b/', $hay ) ) { return 'escort'; }
	$has_massage = (bool) preg_match( '/\bmassag/', $hay );
	if ( $has_massage && preg_match( '/male\s*-?\s*to\s*-?\s*male/', $hay ) ) { return 'male-to-male + massage'; }
	if ( $has_massage && preg_match( '/\bmen\s*-?\s*only\b/', $hay ) ) { return 'men only + massage'; }
	return '';
}
function si_adult_decline_draft( $r ) {
	$brand = si_brand();
	$first = si_first_name( $r );
	$hi = $first ? ( 'Hi ' . $first . ',' ) : 'Hello,';
	return $hi . "\n\nThanks for getting in touch and for taking the time to write to us. " . $brand . " only lists mainstream therapeutic and family-friendly services, so we're not able to list this one, and we're sorry we can't help this time.\n\nWe wish you all the best.\n\nKind regards,\n" . $brand;
}
function si_log_auto_decline( $r, $reason, $result ) {
	$line = gmdate( 'c' ) . ' ' . si_host() . ' #' . (int) $r->id . ' to=' . ( $r->email ? $r->email : '(no email)' ) . ' reason=' . $reason . ' result=' . $result . "\n";
	@file_put_contents( SI_DIR . '/auto-decline.log', $line, FILE_APPEND );
	si_log( $r->id, 'Declined: adult risk (matched: ' . $reason . '); ' . $result );
}
function si_send_reply( $r, $who ) {
	global $wpdb;
	if ( 'sent' === $r->status ) { return 'Already sent, nothing sent.'; }
	if ( ! is_email( $r->email ) ) { return 'No valid sender email, nothing sent.'; }
	if ( '' === trim( (string) $r->draft ) ) { return 'Draft is empty, nothing sent.'; }
	$subj = 'Re: your message to ' . si_brand();
	$GLOBALS['si_sending'] = true;
	$ok = wp_mail( $r->email, $subj, $r->draft, array( 'Reply-To: ' . si_brand() . ' <' . si_support() . '>' ) );
	$GLOBALS['si_sending'] = false;
	@file_put_contents( SI_DIR . '/sent.log', gmdate( 'c' ) . ' ' . si_host() . ' #' . $r->id . ' to=' . $r->email . ' by=' . $who . ' ok=' . ( $ok ? 1 : 0 ) . "\n", FILE_APPEND );
	if ( ! $ok ) { si_log( $r->id, "send FAILED by $who" ); return 'Sending failed.'; }
	$wpdb->update( si_table(), array( 'status' => 'sent' ), array( 'id' => $r->id ) );
	si_log( $r->id, "reply sent to {$r->email} by $who" );
	return 'Reply sent.';
}

function si_classify_row( $r ) {
	$key = si_key(); if ( ! $key ) { return new WP_Error( 'nokey', 'OpenRouter key not found' ); }
	$brand = si_brand(); $sign = si_signoff_name(); $links = si_links();
	$sys = "You triage messages sent through the support or feedback form of the website {$brand} (" . home_url( '/' ) . '). '
		. 'Site tagline: ' . wp_strip_all_tags( get_bloginfo( 'description' ) ) . "\n"
		. "Return ONLY JSON: {\"label\":\"spam|real|unsure\",\"summary\":\"one plain line, max 20 words\",\"business_name\":\"business named in the message or empty\",\"reply\":\"draft reply or empty\"}.\n"
		. "spam = SEO or 'search index' offers, marketing, link or guest-post selling, crypto, scams, phishing, adult content, gibberish, sales pitches not about using this site. real = a genuine person asking about the site, a listing, an account, a correction or a problem. unsure = cannot tell.\n"
		. "Reply rules (for real or unsure only; empty for spam): short (50-120 words), warm, plain text, family-safe, in the voice of a small friendly team; reply in the sender's language; address them by first name if known; never promise money back, rankings, deadlines or anything you cannot know; never ask for passwords; do not claim an action was already done. If they ask you to add their business or say they cannot add it themselves: do not only tell them to sign in. Offer to add an allowed listing for them once the needed details are complete — business name, full address, website or phone, and the services they offer — and ask for anything that is missing. If the business appears to break this site's public rules (for example adult services, or medical or injectable treatments on a site that only lists non-medical beauty or wellness services), politely explain that it cannot be listed and do not offer to add it; they may list other allowed services if they offer them. "
		. "Only use these links when helpful: " . wp_json_encode( $links ) . ". If the message is about a specific business listing, put the exact placeholder {LISTING_URL} where its link goes. Sign off as: The {$sign} team.";
	$user = 'Topic: ' . $r->topic . "\nSender name: " . $r->name . "\nSender email: " . ( $r->email ? 'given' : 'none' ) . ( $r->url ? "\nPage: " . $r->url : '' ) . "\nMessage:\n" . $r->message;
	$c1 = si_call( $key, $sys, $user ); if ( is_wp_error( $c1 ) ) { return $c1; }
	list( $o, $cost ) = $c1;
	$label = in_array( $o['label'] ?? '', array( 'spam', 'real', 'unsure' ), true ) ? $o['label'] : 'unsure';
	$found = 'spam' === $label ? '' : si_find_listing( $o['business_name'] ?? '' );
	if ( $found && false === strpos( (string) ( $o['reply'] ?? '' ), '{LISTING_URL}' ) ) {
		$c2 = si_call( $key, $sys, $user . "\n\n(Note for you: this business already has a live listing on our site at {LISTING_URL}. Include that placeholder in the reply.)" );
		if ( ! is_wp_error( $c2 ) ) { $o['reply'] = $c2[0]['reply'] ?? $o['reply'] ?? ''; $cost += $c2[1]; }
	}
	$draft = 'spam' === $label ? '' : trim( (string) ( $o['reply'] ?? '' ) );
	if ( false !== strpos( $draft, '{LISTING_URL}' ) ) {
		$u2 = $found ? $found : home_url( '/?s=' . rawurlencode( (string) ( $o['business_name'] ?? '' ) ) );
		$draft = str_replace( '{LISTING_URL}', $u2, $draft );
	}
	return array( 'label' => $label, 'summary' => mb_substr( trim( (string) ( $o['summary'] ?? '' ) ), 0, 250 ), 'draft' => $draft, 'cost' => $cost );
}
function si_run( $notify = true, $limit = SI_RUN_CAP ) {
	global $wpdb; $T = si_table(); $out = array( 'ingested' => si_ingest(), 'classified' => 0, 'errors' => 0, 'auto_declined' => 0, 'skipped' => '' );
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $T WHERE classified IS NULL AND status='new' ORDER BY id LIMIT %d", $limit ) );
	foreach ( $rows as $r ) {
		if ( ( isset( $r->topic ) && false !== stripos( (string) $r->topic, '[app-tester]' ) )
			|| ( isset( $r->message ) && false !== stripos( (string) $r->message, '[app-tester]' ) )
			|| ( isset( $r->email ) && false !== stripos( (string) $r->email, '+apptest@' ) && false !== stripos( (string) $r->email, 'mail.grokbot.com' ) ) ) {
			$wpdb->update( $T, array(
				'label' => 'ignored',
				'summary' => 'Automated app-tester message, not sent to OpenRouter',
				'draft' => '',
				'classified' => current_time( 'mysql', 1 ),
				'status' => 'done',
				'notified' => 1,
			), array( 'id' => $r->id ) );
			continue;
		}

		$adult = si_adult_risk_reason( $r );
		if ( $adult ) {
			$draft = si_adult_decline_draft( $r );
			$wpdb->update( $T, array(
				'label' => 'adult-risk',
				'summary' => 'Declined: adult risk',
				'draft' => $draft,
				'classified' => current_time( 'mysql', 1 ),
			), array( 'id' => $r->id ) );
			$out['classified']++;
			$r->draft = $draft;
			$r->label = 'adult-risk';
			$result = si_send_reply( $r, 'auto-decline' );
			si_log_auto_decline( $r, $adult, $result );
			if ( 'Reply sent.' === $result ) {
				$wpdb->update( $T, array( 'notified' => 1 ), array( 'id' => $r->id ) );
				$out['auto_declined']++;
			}
			continue;
		}

		if ( si_spend() >= SI_DAY_CAP ) { $out['skipped'] = 'daily cap reached'; break; }
		if ( mb_strlen( $r->message ) > SI_MAX_CHARS ) {
			$wpdb->update( $T, array( 'label' => 'unsure', 'summary' => 'Long message (' . mb_strlen( $r->message ) . ' characters), not auto-checked', 'classified' => current_time( 'mysql', 1 ) ), array( 'id' => $r->id ) ); $out['classified']++; continue;
		}
		$c = si_classify_row( $r );
		if ( is_wp_error( $c ) ) { $out['errors']++; @file_put_contents( SI_DIR . '/errors.log', gmdate( 'c' ) . ' ' . si_host() . ' #' . $r->id . ' ' . $c->get_error_message() . "\n", FILE_APPEND ); break; }
		$wpdb->update( $T, array( 'label' => $c['label'], 'summary' => $c['summary'], 'draft' => $c['draft'], 'cost' => $c['cost'], 'classified' => current_time( 'mysql', 1 ) ), array( 'id' => $r->id ) );
		$out['classified']++;
	}
	if ( $notify ) { $out['notified'] = si_notify(); }
	return $out;
}
function si_entry_url( $id ) { return admin_url( 'admin.php?page=support-inbox&view=all#si-' . (int) $id ); }
function si_noreply() { return 'noreply@' . si_host(); }
function si_clip( $s, $n = 1500 ) {
	$s = trim( (string) $s );
	if ( mb_strlen( $s ) <= $n ) { return $s; }
	return rtrim( mb_substr( $s, 0, $n ) ) . "\n…";
}
function si_summary_parts( $need, $spam ) {
	$brand = si_brand(); $n = count( $need );
	$subj = sprintf( '[%s] %d %s your reply%s', $brand, $n, 1 === $n ? 'message needs' : 'messages need', $spam ? sprintf( ' (%d spam hidden)', $spam ) : '' );
	foreach ( $need as $r ) {
		if ( si_signup_trouble_text( ( $r->topic ?? '' ) . ' ' . ( $r->message ?? '' ) ) ) {
			$subj = "Can't sign up: " . $subj;
			break;
		}
	}
	$text = 'New support ' . ( 1 === $n ? 'message' : 'messages' ) . " on {$brand}. Nothing has been sent to anyone; a reply goes out only when you press Review and send.\n\n";
	$items = '';
	foreach ( $need as $r ) {
		$who = $r->name ? $r->name : '(no name)';
		$em  = $r->email ? $r->email : '';
		$top = $r->topic ? $r->topic : 'no topic';
		$lab = ( 'adult-risk' === $r->label ) ? 'Declined: adult risk' : strtoupper( $r->label ? $r->label : 'unsure' );
		$msg = si_clip( $r->message, 1500 );
		$draft = trim( (string) $r->draft );
		$url = si_entry_url( $r->id );
		$text .= "From: {$who}" . ( $em ? " <{$em}>" : ' (no email)' ) . "\nTopic: {$top}\nLabel: {$lab}\n\n";
		if ( $r->summary ) { $text .= $r->summary . "\n\n"; }
		$text .= "Message:\n{$msg}\n\n";
		if ( $draft ) { $text .= "Suggested reply:\n{$draft}\n\n"; }
		$text .= "Review and send:\n{$url}\n\n----\n\n";
		$items .= '<div style="border:1px solid #e5e7eb;border-radius:8px;padding:16px 18px;margin:0 0 18px;background:#fff">';
		$items .= '<p style="margin:0 0 8px;font-size:15px"><strong>' . esc_html( $who ) . '</strong>';
		$items .= $em ? ' &lt;<a href="mailto:' . esc_attr( $em ) . '" style="color:#1a5f4a">' . esc_html( $em ) . '</a>&gt;' : ' <em>(no email)</em>';
		$items .= '</p>';
		$items .= '<p style="margin:0 0 12px;color:#555;font-size:13px">Topic: ' . esc_html( $top ) . ' · <strong>' . esc_html( $lab ) . '</strong></p>';
		if ( $r->summary ) { $items .= '<p style="margin:0 0 12px;color:#555;font-style:italic">' . esc_html( $r->summary ) . '</p>'; }
		$items .= '<p style="margin:0 0 6px;font-size:12px;font-weight:bold;color:#374151;text-transform:uppercase;letter-spacing:.04em">Message</p>';
		$items .= '<div style="white-space:pre-wrap;background:#f6f7f7;border-radius:6px;padding:12px;margin:0 0 14px;font-size:14px;line-height:1.5;color:#111">' . esc_html( $msg ) . '</div>';
		if ( $draft ) {
			$items .= '<p style="margin:0 0 6px;font-size:12px;font-weight:bold;color:#374151;text-transform:uppercase;letter-spacing:.04em">Suggested reply</p>';
			$items .= '<div style="white-space:pre-wrap;background:#f0f7f4;border-radius:6px;padding:12px;margin:0 0 16px;font-size:14px;line-height:1.5;color:#111">' . esc_html( $draft ) . '</div>';
		}
		$items .= '<p style="margin:0"><a href="' . esc_url( $url ) . '" style="display:inline-block;background:#1a5f4a;color:#ffffff;padding:10px 18px;border-radius:6px;text-decoration:none;font-weight:bold;font-size:14px">Review and send</a></p></div>';
	}
	if ( $spam ) { $text .= (int) $spam . " spam message(s) were hidden. They stay in the inbox under Spam.\n\n"; }
	$text .= 'Inbox: ' . admin_url( 'admin.php?page=support-inbox' ) . "\n";
	$html  = '<!DOCTYPE html><html><body style="margin:0;padding:0;background:#f3f4f6;font-family:Georgia,Times,serif">';
	$html .= '<div style="max-width:640px;margin:0 auto;padding:24px 12px">';
	$html .= '<div style="background:#1a5f4a;color:#fff;border-radius:8px 8px 0 0;padding:16px 20px"><div style="font-size:20px;font-weight:bold">' . esc_html( $brand ) . '</div>';
	$html .= '<div style="font-size:13px;opacity:.9;margin-top:4px">' . esc_html( 1 === $n ? 'A new support message needs your reply' : $n . ' new support messages need your reply' ) . '</div></div>';
	$html .= '<div style="background:#f9fafb;border:1px solid #e5e7eb;border-top:0;border-radius:0 0 8px 8px;padding:20px">';
	$html .= '<p style="margin:0 0 18px;font-size:14px;color:#374151">Nothing has been sent to anyone. A reply goes out only when you press <strong>Review and send</strong> and then Send reply. You can edit the draft first. Sign in if asked.</p>';
	$html .= $items;
	if ( $spam ) { $html .= '<p style="margin:0 0 12px;font-size:13px;color:#6b7280">' . (int) $spam . ' spam message(s) were hidden. They stay in the inbox under Spam.</p>'; }
	$html .= '<p style="margin:16px 0 0;font-size:12px;color:#6b7280">This is an automatic summary from ' . esc_html( $brand ) . '. <a href="' . esc_url( admin_url( 'admin.php?page=support-inbox' ) ) . '" style="color:#1a5f4a">Open the support inbox</a></p>';
	$html .= '</div></div></body></html>';
	return array( $subj, $text, $html );
}
function si_send_summary( $to, $need, $spam ) {
	if ( ! $need || ! is_email( $to ) ) { return 0; }
	list( $subj, $text, $html ) = si_summary_parts( $need, $spam );
	$GLOBALS['si_notify_mail'] = array( 'html' => $html, 'text' => $text, 'from' => si_noreply(), 'name' => si_brand() );
	$ok = wp_mail( $to, $subj, $html, array( 'Content-Type: text/html; charset=UTF-8', 'From: ' . si_brand() . ' <' . si_noreply() . '>' ) );
	$GLOBALS['si_notify_mail'] = null;
	return $ok ? 1 : 0;
}
function si_notify() {
	global $wpdb; $T = si_table();
	$rows = $wpdb->get_results( "SELECT * FROM $T WHERE notified=0 AND classified IS NOT NULL ORDER BY id" ); if ( ! $rows ) { return 0; }
	$need = array(); $spam = 0; foreach ( $rows as $r ) { if ( 'spam' === $r->label ) { $spam++; } elseif ( 'new' === $r->status && in_array( $r->label, array( 'real', 'unsure', 'adult-risk' ), true ) ) { $need[] = $r; } }
	$ids = wp_list_pluck( $rows, 'id' ); $wpdb->query( "UPDATE $T SET notified=1 WHERE id IN (" . implode( ',', array_map( 'intval', $ids ) ) . ')' );
	if ( ! $need ) { return 0; }
	return si_send_summary( si_support(), $need, $spam );
}

/* ---------- Actions (admin only) ---------- */
$GLOBALS['si_sending'] = false;
add_filter( 'wp_mail_from', function ( $f ) { return $GLOBALS['si_sending'] ? si_support() : $f; }, 1000 );
add_action( 'phpmailer_init', function ( $m ) {
	if ( ! empty( $GLOBALS['si_notify_mail'] ) ) {
		$n = $GLOBALS['si_notify_mail'];
		$m->isHTML( true );
		$m->Body    = $n['html'];
		$m->AltBody = $n['text'];
		$m->setFrom( $n['from'], $n['name'], false );
		$m->Sender  = $n['from'];
		$m->XMailer = ' ';
	} elseif ( $GLOBALS['si_sending'] ) {
		$m->Sender = si_support();
	}
}, 1000 );
function si_log( $id, $msg ) { global $wpdb; $wpdb->query( $wpdb->prepare( 'UPDATE ' . si_table() . " SET log=CONCAT(log,%s) WHERE id=%d", gmdate( 'Y-m-d H:i' ) . ' UTC ' . $msg . "\n", $id ) ); }
function si_do( $id, $do, $draft = null ) {
	global $wpdb; $T = si_table(); $r = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $T WHERE id=%d", $id ) );
	if ( ! $r ) { return 'Not found'; }
	if ( ! current_user_can( 'manage_options' ) ) { return 'Not allowed'; }
	$who = wp_get_current_user()->user_login;
	if ( null !== $draft ) { $wpdb->update( $T, array( 'draft' => $draft ), array( 'id' => $id ) ); $r->draft = $draft; }
	switch ( $do ) {
		case 'save': si_log( $id, "draft saved by $who" ); return 'Draft saved.';
		case 'spam': $wpdb->update( $T, array( 'status' => 'spam', 'label' => 'spam' ), array( 'id' => $id ) ); si_log( $id, "marked spam by $who" ); return 'Marked as spam.';
		case 'done': $wpdb->update( $T, array( 'status' => 'done' ), array( 'id' => $id ) ); si_log( $id, "marked done by $who" ); return 'Marked done.';
		case 'reopen': $wpdb->update( $T, array( 'status' => 'new' ), array( 'id' => $id ) ); si_log( $id, "reopened by $who" ); return 'Reopened.';
		case 'delete':
			if ( in_array( $r->src, array( 'lu', 'dof', 'cf7' ), true ) ) { wp_trash_post( (int) $r->src_id ); }
			$wpdb->update( $T, array( 'status' => 'deleted' ), array( 'id' => $id ) ); si_log( $id, "deleted by $who" ); return 'Deleted (source message moved to Trash).';
		case 'send':
			return si_send_reply( $r, $who );
	}
	return 'Unknown action';
}
add_action( 'admin_post_si_act', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Not allowed', 403 ); }
	$id = (int) ( $_POST['id'] ?? 0 ); check_admin_referer( 'si_act_' . $id );
	$draft = isset( $_POST['draft'] ) ? sanitize_textarea_field( wp_unslash( $_POST['draft'] ) ) : null;
	$msg = si_do( $id, sanitize_key( $_POST['do'] ?? '' ), $draft );
	wp_safe_redirect( add_query_arg( array( 'page' => 'support-inbox', 'view' => sanitize_key( $_POST['view'] ?? 'open' ), 'si_msg' => rawurlencode( $msg ) ), admin_url( 'admin.php' ) ) . '#si-' . $id ); exit;
} );

/* ---------- Admin page ---------- */
add_action( 'admin_menu', function () {
	global $wpdb; $c = 0;
	if ( get_option( 'si_db_ver' ) ) { $c = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . si_table() . " WHERE status='new' AND label<>'spam'" ); }
	add_menu_page( 'Support Inbox', 'Support Inbox' . ( $c ? ' <span class="awaiting-mod">' . $c . '</span>' : '' ), 'manage_options', 'support-inbox', 'si_page', 'dashicons-email-alt2', 3 );
} );
function si_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	global $wpdb; si_install(); $T = si_table();
	$views = array( 'open' => "status='new' AND label<>'spam'", 'spam' => "(status='spam' OR (status='new' AND label='spam'))", 'done' => "status='done'", 'sent' => "status='sent'", 'all' => "status<>'deleted'" );
	$v = sanitize_key( $_GET['view'] ?? 'open' ); if ( ! isset( $views[ $v ] ) ) { $v = 'open'; }
	echo '<div class="wrap"><h1>Support Inbox</h1><p>Messages from this site\'s contact and feedback forms. Drafts are written automatically; <strong>nothing is sent unless you press Send reply</strong>, except enquiries flagged <strong>Declined: adult risk</strong>, which are declined automatically and logged. Replies come from ' . esc_html( si_support() ) . '.</p>';
	if ( ! empty( $_GET['si_msg'] ) ) { echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( wp_unslash( $_GET['si_msg'] ) ) . '</p></div>'; }
	echo '<ul class="subsubsub">'; $i = 0;
	foreach ( $views as $k => $w ) { $n = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $T WHERE $w" ); echo ( $i++ ? ' | ' : '' ) . '<li><a href="' . esc_url( admin_url( 'admin.php?page=support-inbox&view=' . $k ) ) . '"' . ( $k === $v ? ' class="current"' : '' ) . '>' . esc_html( ucfirst( $k ) ) . ' <span class="count">(' . $n . ')</span></a></li>'; }
	echo '</ul><div style="clear:both"></div>';
	$rows = $wpdb->get_results( "SELECT * FROM $T WHERE {$views[$v]} ORDER BY created DESC LIMIT 200" );
	if ( ! $rows ) { echo '<p><em>No messages here.</em></p>'; }
	$col = array( 'spam' => '#b32d2e', 'real' => '#00a32a', 'unsure' => '#dba617', 'adult-risk' => '#9f1239', '' => '#888' );
	foreach ( $rows as $r ) {
		echo '<div id="si-' . (int) $r->id . '" style="background:#fff;border:1px solid #ccd0d4;border-left:4px solid ' . esc_attr( $col[ $r->label ] ?? '#888' ) . ';padding:12px 16px;margin:12px 0;max-width:1000px">';
		$lab_show = ( 'adult-risk' === $r->label ) ? 'Declined: adult risk' : ( $r->label ? strtoupper( $r->label ) : 'NOT CHECKED YET' );
		echo '<p style="margin:0 0 6px"><strong>' . esc_html( $r->name ? $r->name : '(no name)' ) . '</strong> ' . ( $r->email ? '&lt;' . esc_html( $r->email ) . '&gt;' : '<em>no email</em>' ) . ' · ' . esc_html( get_date_from_gmt( $r->created, 'j M Y g:ia' ) ) . ' · topic: ' . esc_html( $r->topic ? $r->topic : '-' ) . ' · <strong style="color:' . esc_attr( $col[ $r->label ] ?? '#888' ) . '">' . esc_html( $lab_show ) . '</strong> · status: ' . esc_html( $r->status ) . '</p>';
		if ( $r->summary ) { echo '<p style="margin:0 0 6px;color:#555"><em>' . esc_html( $r->summary ) . '</em></p>'; }
		if ( $r->url ) { echo '<p style="margin:0 0 6px">Page: <a href="' . esc_url( $r->url ) . '" target="_blank" rel="noopener">' . esc_html( $r->url ) . '</a></p>'; }
		echo '<div style="white-space:pre-wrap;background:#f6f7f7;padding:8px;max-height:220px;overflow:auto">' . esc_html( $r->message ) . '</div>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:8px">';
		wp_nonce_field( 'si_act_' . $r->id );
		echo '<input type="hidden" name="action" value="si_act"><input type="hidden" name="id" value="' . (int) $r->id . '"><input type="hidden" name="view" value="' . esc_attr( $v ) . '">';
		echo '<label><strong>Draft reply</strong> (edit before sending)<br><textarea name="draft" rows="7" style="width:100%">' . esc_textarea( $r->draft ) . '</textarea></label><p>';
		if ( is_email( $r->email ) && ! in_array( $r->status, array( 'sent', 'done', 'deleted' ), true ) ) { echo '<button class="button button-primary" name="do" value="send" onclick="return confirm(\'Send this reply to ' . esc_js( $r->email ) . '?\')">Send reply</button> '; }
		echo '<button class="button" name="do" value="save">Save draft</button> ';
		if ( 'new' === $r->status ) { echo '<button class="button" name="do" value="done">Mark done</button> <button class="button" name="do" value="spam">Mark spam</button> '; }
		else { echo '<button class="button" name="do" value="reopen">Reopen</button> '; }
		echo '<button class="button-link-delete" style="margin-left:12px" name="do" value="delete" onclick="return confirm(\'Delete this message?\')">Delete</button></p></form>';
		if ( $r->log ) { echo '<details><summary>Log</summary><pre style="white-space:pre-wrap">' . esc_html( $r->log ) . '</pre></details>'; }
		echo '</div>';
	}
	echo '</div>';
}

/* ---------- WP-CLI ---------- */
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'support-inbox', new class {
		/** Ingest + classify new messages. [--no-notify] [--limit=<n>] */
		public function run( $a, $o ) { $r = si_run( ! isset( $o['notify'] ) || $o['notify'], (int) ( $o['limit'] ?? SI_RUN_CAP ) ); WP_CLI::line( si_host() . ' ' . wp_json_encode( $r ) ); }
		/** Admin action: <id> <send|save|done|spam|reopen|delete>. Needs --user=<admin>. */
		public function act( $a ) { WP_CLI::line( si_do( (int) $a[0], $a[1] ) ); }
		/** Email a summary. [--to=<email>] [--ids=<1,2>] (ids send even if already notified; does not email the original sender). */
		public function notify( $a, $o ) {
			$to = isset( $o['to'] ) ? $o['to'] : si_support();
			if ( ! is_email( $to ) ) { WP_CLI::error( 'Invalid --to' ); }
			if ( empty( $o['ids'] ) ) { WP_CLI::line( si_host() . ' notified=' . si_notify() ); return; }
			global $wpdb; $T = si_table();
			$ids = array_filter( array_map( 'intval', explode( ',', $o['ids'] ) ) );
			if ( ! $ids ) { WP_CLI::error( 'No ids' ); }
			$rows = $wpdb->get_results( 'SELECT * FROM ' . $T . ' WHERE id IN (' . implode( ',', $ids ) . ') ORDER BY id' );
			$need = array(); $spam = 0;
			foreach ( $rows as $r ) {
				if ( 'spam' === $r->label ) { $spam++; }
				elseif ( in_array( $r->label, array( 'real', 'unsure', 'adult-risk' ), true ) ) { $need[] = $r; }
			}
			if ( ! $need ) { WP_CLI::line( si_host() . ' notify=0 nothing to send' ); return; }
			$ok = si_send_summary( $to, $need, $spam );
			WP_CLI::line( si_host() . ' notify=' . $ok . ' to=' . $to . ' n=' . count( $need ) );
		}
	}, array( 'shortdesc' => 'Support Inbox' ) );
	WP_CLI::add_command( 'support-inbox list', function () { global $wpdb; si_install(); WP_CLI\Utils\format_items( 'table', $wpdb->get_results( 'SELECT id,src,src_id,created,name,topic,label,status,cost,summary FROM ' . si_table() . ' ORDER BY id', ARRAY_A ), array( 'id', 'src', 'src_id', 'created', 'name', 'topic', 'label', 'status', 'cost', 'summary' ) ); } );
}
