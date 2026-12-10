<?php
/**
 * Plugin Name: Listing Claim Verification
 * Description: Verified "Claim this listing": 6-digit email code to the listing's own email or an address at its website domain, website meta-tag / .well-known check, or a manual review queue. One owner per listing, wrong-owner reports freeze edits, audit log, self-removal, rate limits. No ID uploads. Shared by localaus.xyz, localusa.app and australiaweb.net.
 * Version: 2.0.0
 * Author: australiaweb.net admin
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
define( 'LCV_VER', '2.0.0' );

/* ================= Config ================= */
function lcv_cfg() {
	static $c = null; if ( null !== $c ) { return $c; }
	$host = preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$dir = array( 'types' => array( 'at_biz_dir' => array( 'email' => '_email', 'web' => '_website', 'tax' => 'at_biz_dir-category' ) ) );
	$c = array( 'host' => $host, 'region' => 'AU' ) + $dir;
	if ( 'localusa.app' === $host ) {
		$c['region'] = 'US';
		$c['exclude'] = array( 'beaches', 'libraries', 'parks', 'playgrounds', 'public-restrooms', 'swimming-pools' );
	} elseif ( 'australiaweb.net' === $host ) {
		$c['types'] = array(
			'aw_place' => array( 'email' => '', 'web' => '_aw_website', 'tax' => 'aw_type' ),
			'tbiz'     => array( 'email' => 'aw_email', 'web' => 'aw_web', 'tax' => '', 'public_meta' => 'aw_public' ),
		);
		$c['exclude'] = array( 'beach', 'lookout', 'mountain-peak', 'national-park', 'nature-reserve', 'waterfall', 'historic-site', 'park', 'state-forest', 'botanic-garden', 'public-place' );
	} else {
		$c['exclude'] = array(); // localaus.xyz: uses la_cl_eligible() from localaus-claim
	}
	return $c = apply_filters( 'lcv_cfg', $c );
}
function lcv_tbl( $n ) { global $wpdb; return $wpdb->prefix . 'lcv_' . $n; }

/* ================= Install / cron ================= */
function lcv_install() {
	global $wpdb; require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$cs = $wpdb->get_charset_collate();
	dbDelta( 'CREATE TABLE ' . lcv_tbl( 'claims' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		listing_id bigint(20) unsigned NOT NULL,
		method varchar(10) NOT NULL DEFAULT 'manual',
		status varchar(20) NOT NULL DEFAULT 'started',
		name varchar(190) NOT NULL DEFAULT '',
		role varchar(190) NOT NULL DEFAULT '',
		email varchar(190) NOT NULL DEFAULT '',
		phone varchar(60) NOT NULL DEFAULT '',
		message text NULL,
		secret char(32) NOT NULL DEFAULT '',
		code_hash varchar(64) NOT NULL DEFAULT '',
		code_expires int(10) unsigned NOT NULL DEFAULT 0,
		attempts tinyint(3) unsigned NOT NULL DEFAULT 0,
		web_token varchar(40) NOT NULL DEFAULT '',
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		ip_hash char(64) NOT NULL DEFAULT '',
		notes text NULL,
		created datetime NOT NULL,
		decided datetime NULL,
		PRIMARY KEY  (id),
		KEY listing_id (listing_id),
		KEY status (status)
	) $cs;" );
	dbDelta( 'CREATE TABLE ' . lcv_tbl( 'reports' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		listing_id bigint(20) unsigned NOT NULL,
		name varchar(190) NOT NULL DEFAULT '',
		email varchar(190) NOT NULL DEFAULT '',
		reason text NULL,
		status varchar(20) NOT NULL DEFAULT 'open',
		ip_hash char(64) NOT NULL DEFAULT '',
		created datetime NOT NULL,
		decided datetime NULL,
		PRIMARY KEY  (id),
		KEY listing_id (listing_id),
		KEY status (status)
	) $cs;" );
	dbDelta( 'CREATE TABLE ' . lcv_tbl( 'log' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		listing_id bigint(20) unsigned NOT NULL DEFAULT 0,
		claim_id bigint(20) unsigned NOT NULL DEFAULT 0,
		event varchar(40) NOT NULL,
		detail varchar(255) NOT NULL DEFAULT '',
		actor varchar(80) NOT NULL DEFAULT '',
		created datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY listing_id (listing_id)
	) $cs;" );
	update_option( 'lcv_db', LCV_VER, false );
	if ( ! wp_next_scheduled( 'lcv_daily' ) ) { wp_schedule_event( time() + 3600, 'daily', 'lcv_daily' ); }
}
register_activation_hook( __FILE__, 'lcv_install' );
add_action( 'plugins_loaded', function () { if ( get_option( 'lcv_db' ) !== LCV_VER ) { lcv_install(); } } );
add_action( 'lcv_daily', function () {
	global $wpdb; $c = lcv_tbl( 'claims' ); $r = lcv_tbl( 'reports' );
	// Rejected / withdrawn / removed claims: deleted after 12 months. Unfinished attempts: after 30 days.
	$wpdb->query( "DELETE FROM $c WHERE status IN ('rejected','withdrawn','superseded','removed') AND COALESCE(decided,created) < DATE_SUB(NOW(), INTERVAL 12 MONTH)" );
	$wpdb->query( "DELETE FROM $c WHERE status IN ('started','code_sent','web_wait') AND created < DATE_SUB(NOW(), INTERVAL 30 DAY)" );
	$wpdb->query( "DELETE FROM $r WHERE status<>'open' AND COALESCE(decided,created) < DATE_SUB(NOW(), INTERVAL 12 MONTH)" );
} );

/* ================= Helpers ================= */
function lcv_ip() {
	foreach ( array( 'HTTP_CF_CONNECTING_IP', 'REMOTE_ADDR' ) as $k ) { if ( ! empty( $_SERVER[ $k ] ) && filter_var( $_SERVER[ $k ], FILTER_VALIDATE_IP ) ) { return $_SERVER[ $k ]; } }
	return '';
}
function lcv_iph() { return hash( 'sha256', lcv_ip() . wp_salt( 'auth' ) ); }
function lcv_log( $lid, $cid, $event, $detail = '' ) {
	global $wpdb; $u = get_current_user_id();
	$wpdb->insert( lcv_tbl( 'log' ), array( 'listing_id' => (int) $lid, 'claim_id' => (int) $cid, 'event' => $event, 'detail' => substr( (string) $detail, 0, 255 ), 'actor' => $u ? 'user:' . $u : 'ip:' . substr( lcv_iph(), 0, 12 ), 'created' => current_time( 'mysql' ) ) );
}
/** Rate limit: returns false when over the limit. */
function lcv_rl( $key, $max, $ttl ) {
	$k = 'lcv_rl_' . md5( $key ); $n = (int) get_transient( $k );
	if ( $n >= $max ) { return false; }
	set_transient( $k, $n + 1, $ttl ); return true;
}
function lcv_type_cfg( $id ) { $c = lcv_cfg(); $t = get_post_type( $id ); return isset( $c['types'][ $t ] ) ? $c['types'][ $t ] : null; }
function lcv_listing_email( $id ) { $t = lcv_type_cfg( $id ); return ( $t && $t['email'] ) ? strtolower( trim( (string) get_post_meta( $id, $t['email'], true ) ) ) : ''; }
function lcv_listing_web( $id ) { $t = lcv_type_cfg( $id ); return ( $t && $t['web'] ) ? trim( (string) get_post_meta( $id, $t['web'], true ) ) : ''; }
function lcv_base_domain( $host ) {
	$host = strtolower( trim( preg_replace( '/:\d+$/', '', (string) $host ), '.' ) ); $p = explode( '.', $host ); $n = count( $p );
	if ( $n >= 3 && in_array( $p[ $n - 2 ], array( 'com', 'net', 'org', 'gov', 'edu', 'asn', 'id', 'co' ), true ) && 2 === strlen( $p[ $n - 1 ] ) ) { return implode( '.', array_slice( $p, -3 ) ); }
	return implode( '.', array_slice( $p, -2 ) );
}
function lcv_web_domain( $id ) { $w = lcv_listing_web( $id ); if ( ! $w ) { return ''; } if ( ! preg_match( '#^https?://#i', $w ) ) { $w = 'https://' . $w; } $h = wp_parse_url( $w, PHP_URL_HOST ); return $h ? lcv_base_domain( $h ) : ''; }
function lcv_free_mail() { return array( 'gmail.com', 'googlemail.com', 'yahoo.com', 'yahoo.com.au', 'ymail.com', 'hotmail.com', 'hotmail.com.au', 'outlook.com', 'outlook.com.au', 'live.com', 'live.com.au', 'msn.com', 'aol.com', 'icloud.com', 'me.com', 'mac.com', 'bigpond.com', 'bigpond.net.au', 'optusnet.com.au', 'iinet.net.au', 'tpg.com.au', 'internode.on.net', 'westnet.com.au', 'dodo.com.au', 'protonmail.com', 'proton.me', 'gmx.com', 'gmx.net', 'mail.com', 'zoho.com', 'yandex.com', 'yandex.ru', 'qq.com', '163.com', '126.com', 'comcast.net', 'verizon.net', 'att.net', 'sbcglobal.net', 'bellsouth.net', 'cox.net', 'charter.net', 'earthlink.net', 'rocketmail.com', 'fastmail.com', 'hey.com', 'tutanota.com', 'mailinator.com', 'guerrillamail.com', 'tempmail.com', '10minutemail.com', 'sharklasers.com', 'yopmail.com' ); }
function lcv_social() { return array( 'facebook.com', 'fb.com', 'instagram.com', 'twitter.com', 'x.com', 'tiktok.com', 'youtube.com', 'linkedin.com', 'pinterest.com', 'yelp.com', 'google.com', 'goo.gl', 'g.page', 'business.site', 'wixsite.com', 'wix.com', 'squarespace.com', 'wordpress.com', 'blogspot.com', 'weebly.com', 'godaddysites.com', 'linktr.ee', 'tripadvisor.com', 'tripadvisor.com.au', 'opentable.com', 'doordash.com', 'ubereats.com', 'grubhub.com', 'menulog.com.au', 'singleplatform.com', 'square.site', 'shopify.com', 'myshopify.com', 'carrd.co', 'sites.google.com', 'yellowpages.com', 'yellowpages.com.au', 'truelocal.com.au', 'hotfrog.com.au', 'airbnb.com', 'booking.com', 'expedia.com' ); }
function lcv_chains() { static $c = null; if ( null === $c ) { $c = json_decode( (string) @file_get_contents( __DIR__ . '/chains.json' ), true ) ?: array(); } return $c; }
/** Why a website domain can't be used for automatic checks ('' = OK). */
function lcv_domain_block( $d ) {
	if ( ! $d ) { return 'no-website'; }
	if ( in_array( $d, lcv_free_mail(), true ) ) { return 'free-mail'; }
	if ( in_array( $d, lcv_social(), true ) ) { return 'social'; }
	if ( in_array( $d, lcv_chains(), true ) ) { return 'chain'; }
	if ( preg_match( '/\.(gov|gov\.au|edu|edu\.au|mil|gov\.us)$/', $d ) || preg_match( '/\.(gov|edu)\.[a-z]{2}$/', $d ) ) { return 'government'; }
	return '';
}
function lcv_is_claimed( $id ) { return (bool) get_post_meta( $id, '_lcv_owner', true ) || (bool) get_post_meta( $id, '_la_claimed', true ); }
function lcv_is_frozen( $id ) { return (bool) get_post_meta( $id, '_lcv_frozen', true ); }
function lcv_eligible( $id ) {
	$t = lcv_type_cfg( $id ); if ( ! $t ) { return false; }
	if ( function_exists( 'la_cl_eligible' ) && 'at_biz_dir' === get_post_type( $id ) && 'localaus.xyz' === lcv_cfg()['host'] ) { return la_cl_eligible( $id ); }
	if ( ! empty( $t['public_meta'] ) && get_post_meta( $id, $t['public_meta'], true ) ) { return false; }
	$ex = lcv_cfg()['exclude'];
	if ( $t['tax'] && $ex ) {
		$terms = get_the_terms( $id, $t['tax'] );
		if ( $terms && ! is_wp_error( $terms ) ) {
			$ok = false;
			foreach ( $terms as $tm ) {
				$bad = in_array( $tm->slug, $ex, true );
				if ( ! $bad && $tm->parent ) { foreach ( get_ancestors( $tm->term_id, $t['tax'] ) as $a ) { $at = get_term( $a ); if ( $at && ! is_wp_error( $at ) && in_array( $at->slug, $ex, true ) ) { $bad = true; break; } } }
				if ( ! $bad ) { $ok = true; }
			}
			if ( ! $ok ) { return false; }
		}
	}
	return (bool) apply_filters( 'lcv_eligible', true, $id );
}
function lcv_mail( $to, $subj, $body ) {
	if ( get_option( 'lcv_test_mode' ) ) { $l = (array) get_option( 'lcv_test_mail', array() ); $l[] = array( 'to' => $to, 'subj' => $subj, 'body' => $body, 't' => time() ); update_option( 'lcv_test_mail', array_slice( $l, -20 ), false ); return true; }
	return wp_mail( $to, $subj, $body );
}
function lcv_notify_admin( $subj, $body ) { lcv_mail( get_option( 'admin_email' ), '[' . lcv_cfg()['host'] . '] ' . $subj, $body . "\n\nReview: " . admin_url( 'tools.php?page=lcv-claims' ) ); }

/* Turnstile (Simple Cloudflare Turnstile keys) + honeypot + signed timing token */
function lcv_ts_keys() { $k = get_option( 'cfturnstile_key' ); $s = get_option( 'cfturnstile_secret' ); return ( $k && $s ) ? array( $k, $s ) : false; }
function lcv_guard_fields() {
	$t = time(); $sig = substr( hash_hmac( 'sha256', (string) $t, wp_salt( 'nonce' ) ), 0, 20 );
	$h = '<p style="position:absolute;left:-9999px" aria-hidden="true"><label>Leave empty<input type="text" name="lcv_hp" tabindex="-1" autocomplete="off"></label></p><input type="hidden" name="lcv_t" value="' . $t . '.' . $sig . '">';
	$k = lcv_ts_keys();
	if ( $k ) { $h .= '<div class="cf-turnstile" data-sitekey="' . esc_attr( $k[0] ) . '" style="min-height:65px"></div>'; }
	return $h;
}
/* 2026-12-10: the Cloudflare api.js is no longer printed with the form; it is fetched the first time the claim panel is
   opened (or a field is touched), and Send waits for the token instead of dead-ending. Uses the shared loader when present. */
function lcv_ts_js() {
	static $done = 0; if ( $done++ ) { return ''; }
	$k = lcv_ts_keys(); if ( ! $k ) { return ''; }
	$js = 'var SK=' . wp_json_encode( $k[0] ) . ',WAIT=15000;'
		. 'function load(done){if(window.turnstile&&window.turnstile.render){done();return}if(window.__awTsLoad){window.__awTsLoad(done);return}var q=window.__lcvQ=window.__lcvQ||[];q.push(done);if(window.__lcvBusy)return;window.__lcvBusy=1;window.__lcvOn=function(){var a=window.__lcvQ||[];window.__lcvQ=[];for(var i=0;i<a.length;i++)try{a[i]()}catch(e){}};'
		. 'var s=document.createElement("script");s.src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=__lcvOn";s.async=true;s.onerror=function(){window.__lcvOn()};document.head.appendChild(s);setTimeout(function(){if(!(window.turnstile&&window.turnstile.render))window.__lcvOn()},WAIT)}'
		. 'document.querySelectorAll("details.lcv-claim").forEach(function(det){var f=det.querySelector("form"),bx=det.querySelector(".cf-turnstile");if(!f||!bx)return;var wid=null,tok="",tsfail=0;'
		. 'function render(){if(wid!==null)return;if(!(window.turnstile&&window.turnstile.render)){tsfail=1;return}try{wid=turnstile.render(bx,{sitekey:SK,callback:function(t){tok=t},"expired-callback":function(){tok=""}})}catch(e){tsfail=1}}'
		. 'function warm(){load(function(){render();if(wid===null)tsfail=1})}'
		. 'det.addEventListener("toggle",function(){if(det.open)warm()});f.addEventListener("focusin",warm,{passive:true});f.addEventListener("pointerdown",warm,{passive:true});'
		. 'f.addEventListener("submit",function(e){if(tok)return;e.preventDefault();var b=f.querySelector("button[type=submit]");if(b)b.disabled=true;warm();var t0=Date.now();'
		. 'var iv=setInterval(function(){if(tok||tsfail||Date.now()-t0>WAIT){clearInterval(iv);if(b)b.disabled=false;if(!tok&&!f.querySelector("input[name=aw_ts_lazy]")){var i=document.createElement("input");i.type="hidden";i.name="aw_ts_lazy";i.value="1";f.appendChild(i)}f.submit()}},250)});});';
	return '<script>(function(){' . $js . '})();</script>';
}
function lcv_guard_ok() {
	if ( ! empty( $_POST['lcv_hp'] ) ) { return false; }
	$p = explode( '.', (string) ( $_POST['lcv_t'] ?? '' ) );
	if ( 2 !== count( $p ) || ! hash_equals( substr( hash_hmac( 'sha256', $p[0], wp_salt( 'nonce' ) ), 0, 20 ), $p[1] ) ) { return false; }
	$age = time() - (int) $p[0];
	$min = (int) apply_filters( 'lcv_min_seconds', 4 );
	if ( $age < $min || $age > 2 * DAY_IN_SECONDS ) { return false; }
	$k = lcv_ts_keys(); if ( ! $k ) { return true; }
	$tok = sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ?? '' ) );
	if ( ! $tok ) {
		// 2026-12-10: Turnstile loads only when the claim panel is opened, so a missing token is not proof of a bot and
		// must not dead-end a real visitor. The old lazy skip (aw_ts_lazy) returned true unconditionally, which let
		// anyone POST aw_ts_lazy=1 and bypass Turnstile entirely - it is removed. The honeypot and the fill-time token
		// were already checked above; a missing token now also has to pass a hard 3-per-IP-per-hour limit. Never unlimited.
		return lcv_rl( 'lazy' . lcv_iph(), 3, HOUR_IN_SECONDS );
	}
	$r = wp_remote_post( 'https://challenges.cloudflare.com/turnstile/v0/siteverify', array( 'timeout' => 10, 'body' => array( 'secret' => $k[1], 'response' => $tok, 'remoteip' => lcv_ip() ) ) );
	if ( is_wp_error( $r ) ) { return false; }
	$b = json_decode( wp_remote_retrieve_body( $r ), true ); return ! empty( $b['success'] );
}

/* ================= Listing block (no extra DB queries: post meta + term caches are already primed) ================= */
function lcv_url( $args ) { return add_query_arg( $args, admin_url( 'admin-post.php' ) ); }
function lcv_block( $id ) {
	if ( ! lcv_type_cfg( $id ) || ! lcv_eligible( $id ) ) { return ''; }
	$terms = esc_url( home_url( '/claim-terms/' ) );
	if ( lcv_is_claimed( $id ) ) {
		$h = '<p class="lcv-owned" style="font-size:.9em;color:#555;margin:1em 0">' . ( lcv_is_frozen( $id ) ? esc_html__( 'Ownership of this listing is under review.', 'lcv' ) : esc_html__( 'This listing is managed by its owner.', 'lcv' ) )
			. ' <a href="' . esc_url( lcv_url( array( 'action' => 'lcv_report', 'listing' => $id ) ) ) . '" rel="nofollow">' . esc_html__( 'Report a wrong owner', 'lcv' ) . '</a>'
			. ' · <a href="' . esc_url( lcv_url( array( 'action' => 'lcv_owner', 'listing' => $id ) ) ) . '" rel="nofollow">' . esc_html__( 'Owner tools', 'lcv' ) . '</a></p>';
		return $h;
	}
	ob_start(); ?>
	<details class="lcv-claim" id="claim" style="margin:1.5em 0">
		<summary style="display:inline-block;cursor:pointer;padding:.6em 1.1em;border-radius:6px;background:#0b6e4f;color:#fff;font-weight:600"><?php esc_html_e( 'Is this your business or organisation? Claim this listing (free)', 'lcv' ); ?></summary>
		<form method="post" data-no-ts="1" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="max-width:560px;margin-top:1em">
			<p><?php esc_html_e( 'Claiming is free. We check that you represent this business: usually by emailing a 6-digit code to an address at the business\'s own website, or by a small code you add to your website. We never ask for ID.', 'lcv' ); ?></p>
			<input type="hidden" name="action" value="lcv_start"><input type="hidden" name="listing_id" value="<?php echo (int) $id; ?>">
			<p><label><?php esc_html_e( 'Your name', 'lcv' ); ?> *<br><input type="text" name="name" required maxlength="190" style="width:100%"></label></p>
			<p><label><?php esc_html_e( 'Your role (e.g. owner, manager, secretary)', 'lcv' ); ?> *<br><input type="text" name="role" required maxlength="190" style="width:100%"></label></p>
			<p><label><?php esc_html_e( 'Work email (ideally at your business\'s website address)', 'lcv' ); ?> *<br><input type="email" name="email" required maxlength="190" style="width:100%"></label></p>
			<p><label><?php esc_html_e( 'Phone (optional)', 'lcv' ); ?><br><input type="tel" name="phone" maxlength="60" style="width:100%"></label></p>
			<p><label><input type="checkbox" name="consent" value="1" required> <?php printf( wp_kses_post( __( 'I am authorised to manage this listing and agree to the <a href="%1$s">claim terms</a> and <a href="%2$s">Privacy Policy</a>.', 'lcv' ) ), $terms, esc_url( get_privacy_policy_url() ?: home_url( '/privacy-policy/' ) ) ); ?></label></p>
			<?php echo lcv_guard_fields(); // phpcs:ignore ?>
			<p><button type="submit"><?php esc_html_e( 'Continue', 'lcv' ); ?></button></p>
		</form>
	</details>
	<?php echo lcv_ts_js(); // phpcs:ignore -- loads Turnstile only when the panel is opened
	echo "<script>(function(){var d=document.getElementById('claim');if(!d)return;var f=d.querySelector('form');if(!f)return;f.addEventListener('submit',function(){var t=f.querySelector('[name=\"cf-turnstile-response\"]');if(t&&t.value)return;if(!f.querySelector('input[name=\"aw_ts_lazy\"]')){var i=document.createElement('input');i.type='hidden';i.name='aw_ts_lazy';i.value='1';f.appendChild(i)}})})();</script>";
	return ob_get_clean();
}
/* Render once per listing: the_content (theme templates) or get_footer (Directorist template mode). Not used on localaus (localaus-claim calls lcv_block). */
function lcv_render_once( $id ) { static $done = array(); if ( isset( $done[ $id ] ) ) { return ''; } $done[ $id ] = 1; return lcv_block( $id ); }
add_action( 'wp', function () {
	if ( function_exists( 'la_cl_extras_html' ) ) { return; }
	$types = array_keys( lcv_cfg()['types'] );
	if ( ! is_singular( $types ) ) { return; }
	add_filter( 'the_content', function ( $c ) { if ( ! in_the_loop() || ! is_main_query() || get_the_ID() !== get_queried_object_id() ) { return $c; } return $c . lcv_render_once( get_the_ID() ); }, 999 );
	add_action( 'get_footer', function () { $h = lcv_render_once( get_queried_object_id() ); if ( $h ) { echo '<div class="lcv-wrap" style="max-width:1200px;margin:0 auto;padding:0 15px">' . $h . '</div>'; } }, 1 ); // phpcs:ignore
} );

/* ================= Simple standalone pages for the flow ================= */
function lcv_page( $title, $body, $code = 200 ) {
	nocache_headers(); status_header( $code ); header( 'Content-Type: text/html; charset=utf-8' ); header( 'X-Robots-Tag: noindex' );
	echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . esc_html( $title . ' – ' . get_bloginfo( 'name' ) ) . '</title><style>body{font:16px/1.5 system-ui,sans-serif;max-width:620px;margin:2em auto;padding:0 1em;color:#222}input,textarea{font:inherit;padding:.4em;width:100%;box-sizing:border-box}button{font:inherit;padding:.55em 1.1em;border:0;border-radius:6px;background:#0b6e4f;color:#fff;cursor:pointer}code{background:#f3f3f3;padding:.1em .3em;word-break:break-all}.n{background:#fff6dd;padding:.6em;border-radius:6px}</style></head><body><p><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html( get_bloginfo( 'name' ) ) . '</a></p><h1>' . esc_html( $title ) . '</h1>' . $body . '</body></html>'; // phpcs:ignore
	exit;
}
function lcv_back_link( $id ) { return '<p><a href="' . esc_url( get_permalink( $id ) ) . '">← ' . esc_html( get_the_title( $id ) ) . '</a></p>'; }
function lcv_err( $id, $msg ) { lcv_page( __( 'Sorry', 'lcv' ), '<p class="n">' . esc_html( $msg ) . '</p>' . ( $id ? lcv_back_link( $id ) : '' ), 400 ); }
function lcv_get_claim( $cid, $secret ) {
	global $wpdb; $c = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . lcv_tbl( 'claims' ) . ' WHERE id=%d', (int) $cid ) );
	return ( $c && $c->secret && hash_equals( $c->secret, (string) $secret ) ) ? $c : null;
}
function lcv_hidden( $c ) { return '<input type="hidden" name="cid" value="' . (int) $c->id . '"><input type="hidden" name="s" value="' . esc_attr( $c->secret ) . '">'; }
function lcv_choose_page( $c, $note = '' ) {
	$id = (int) $c->listing_id; $dom = lcv_web_domain( $id ); $blk = lcv_domain_block( $dom ); $lem = lcv_listing_email( $id );
	$b = $note ? '<p class="n">' . esc_html( $note ) . '</p>' : '';
	$b .= lcv_back_link( $id ) . '<p>' . esc_html__( 'Choose how to show you represent this business:', 'lcv' ) . '</p>';
	$form = function ( $act, $label, $extra = '' ) use ( $c ) { return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:1em 0"><input type="hidden" name="action" value="' . esc_attr( $act ) . '">' . lcv_hidden( $c ) . $extra . '<button type="submit">' . esc_html( $label ) . '</button></form>'; };
	if ( ( ! $blk && $dom ) || ( $lem && is_email( $lem ) ) ) {
		$who = array(); if ( $lem ) { $who[] = __( 'the email address published on this listing', 'lcv' ); } if ( $dom && ! $blk ) { $who[] = sprintf( __( 'any address ending in @%s', 'lcv' ), $dom ); }
		$b .= '<h2>1. ' . esc_html__( 'Email code (quickest)', 'lcv' ) . '</h2><p>' . esc_html( sprintf( __( 'We email a 6-digit code (valid 30 minutes) to %s.', 'lcv' ), implode( __( ' or ', 'lcv' ), $who ) ) ) . '</p>'
			. $form( 'lcv_send', __( 'Email me a code', 'lcv' ), '<p><label>' . esc_html__( 'Email address', 'lcv' ) . '<br><input type="email" name="email" required value="' . esc_attr( $c->email ) . '"></label></p>' );
	}
	if ( $dom && ! $blk ) {
		$b .= '<h2>2. ' . esc_html__( 'Website code', 'lcv' ) . '</h2>' . $form( 'lcv_webstart', __( 'Show me the website code', 'lcv' ) );
	}
	$b .= '<h2>' . ( ( $dom && ! $blk ) ? '3. ' : '' ) . esc_html__( 'Manual check', 'lcv' ) . '</h2><p>' . esc_html( 'US' === lcv_cfg()['region'] ? __( 'No business website or email? We check your details by hand against public business registers (such as your state\'s business search). This can take a few days.', 'lcv' ) : __( 'No business website or email? We check your details by hand against public records such as ABN Lookup. This can take a few days.', 'lcv' ) ) . '</p>'
		. $form( 'lcv_manual', __( 'Ask for a manual check', 'lcv' ), '<p><label>' . esc_html( 'US' === lcv_cfg()['region'] ? __( 'Registered business name and state (and anything else that helps us check)', 'lcv' ) : __( 'ABN or registered business name (and anything else that helps us check)', 'lcv' ) ) . '<br><textarea name="message" rows="4" maxlength="2000" required></textarea></label></p>' );
	lcv_page( sprintf( __( 'Claim %s', 'lcv' ), get_the_title( $id ) ), $b );
}

/* ================= Flow handlers ================= */
function lcv_h( $a, $cb ) { add_action( 'admin_post_' . $a, $cb ); add_action( 'admin_post_nopriv_' . $a, $cb ); }

lcv_h( 'lcv_start', function () {
	global $wpdb;
	$id = (int) ( $_POST['listing_id'] ?? 0 );
	if ( ! $id || ! lcv_type_cfg( $id ) || 'publish' !== get_post_status( $id ) ) { lcv_err( 0, __( 'That listing was not found.', 'lcv' ) ); }
	if ( ! lcv_eligible( $id ) ) { lcv_err( $id, __( 'This is a public place and cannot be claimed.', 'lcv' ) ); }
	if ( lcv_is_claimed( $id ) ) { lcv_err( $id, __( 'This listing already has an owner. If that is wrong, use "Report a wrong owner" on the listing.', 'lcv' ) ); }
	if ( ! lcv_guard_ok() || empty( $_POST['consent'] ) ) { lcv_err( $id, __( 'The spam check failed or the consent box was not ticked. Please go back and try again.', 'lcv' ) ); }
	$name = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ); $role = sanitize_text_field( wp_unslash( $_POST['role'] ?? '' ) );
	$email = strtolower( sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ) ); $phone = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
	if ( ! $name || ! $role || ! is_email( $email ) ) { lcv_err( $id, __( 'Please fill in your name, role and a valid email.', 'lcv' ) ); }
	if ( ! lcv_rl( 'start' . lcv_iph(), 5, HOUR_IN_SECONDS ) || ! lcv_rl( 'start_l' . $id, 10, DAY_IN_SECONDS ) ) { lcv_err( $id, __( 'Too many attempts. Please try again later.', 'lcv' ) ); }
	$wpdb->insert( lcv_tbl( 'claims' ), array( 'listing_id' => $id, 'status' => 'started', 'name' => $name, 'role' => $role, 'email' => $email, 'phone' => $phone, 'secret' => wp_generate_password( 32, false ), 'ip_hash' => lcv_iph(), 'created' => current_time( 'mysql' ) ) );
	$cid = (int) $wpdb->insert_id; lcv_log( $id, $cid, 'claim_started' );
	$c = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . lcv_tbl( 'claims' ) . ' WHERE id=%d', $cid ) );
	wp_safe_redirect( lcv_url( array( 'action' => 'lcv_choose', 'cid' => $cid, 's' => $c->secret ) ) ); exit;
} );
lcv_h( 'lcv_choose', function () { $c = lcv_get_claim( $_GET['cid'] ?? 0, $_GET['s'] ?? '' ); if ( ! $c || ! in_array( $c->status, array( 'started', 'code_sent', 'web_wait' ), true ) ) { lcv_err( 0, __( 'This claim link has expired. Please start again from the listing.', 'lcv' ) ); } lcv_choose_page( $c ); } );

/** Is $email allowed for the code route for listing $id? */
function lcv_email_allowed( $id, $email ) {
	$email = strtolower( $email ); $lem = lcv_listing_email( $id );
	if ( $lem && $email === $lem ) { return true; }
	$ed = lcv_base_domain( substr( strrchr( $email, '@' ), 1 ) ); $wd = lcv_web_domain( $id );
	return $wd && ! lcv_domain_block( $wd ) && ! lcv_domain_block( $ed ) && $ed === $wd;
}
lcv_h( 'lcv_send', function () {
	global $wpdb; $c = lcv_get_claim( $_POST['cid'] ?? 0, $_POST['s'] ?? '' );
	if ( ! $c || ! in_array( $c->status, array( 'started', 'code_sent', 'web_wait' ), true ) ) { lcv_err( 0, __( 'This claim link has expired. Please start again from the listing.', 'lcv' ) ); }
	$id = (int) $c->listing_id; $email = strtolower( sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ) );
	if ( lcv_is_claimed( $id ) ) { lcv_err( $id, __( 'This listing already has an owner.', 'lcv' ) ); }
	if ( ! is_email( $email ) || ! lcv_email_allowed( $id, $email ) ) { lcv_log( $id, $c->id, 'code_refused', 'domain' ); lcv_choose_page( $c, __( 'That email address is not the listing\'s own email or an address at its website, so we can\'t send a code to it. Please use the website code or a manual check.', 'lcv' ) ); }
	if ( ! lcv_rl( 'send' . $c->id, 3, HOUR_IN_SECONDS ) || ! lcv_rl( 'send_e' . $email, 4, DAY_IN_SECONDS ) || ! lcv_rl( 'send_ip' . lcv_iph(), 6, HOUR_IN_SECONDS ) ) { lcv_err( $id, __( 'Too many codes sent. Please wait an hour and try again.', 'lcv' ) ); }
	$code = str_pad( (string) random_int( 0, 999999 ), 6, '0', STR_PAD_LEFT );
	$wpdb->update( lcv_tbl( 'claims' ), array( 'method' => 'email', 'status' => 'code_sent', 'email' => $email, 'code_hash' => hash_hmac( 'sha256', $code, wp_salt( 'auth' ) . $c->secret ), 'code_expires' => time() + 30 * MINUTE_IN_SECONDS, 'attempts' => 0 ), array( 'id' => $c->id ) );
	$site = lcv_cfg()['host'];
	lcv_mail( $email, sprintf( '%s is your %s listing code', $code, $site ), sprintf( "Hello %s,\n\nYour code to claim \"%s\" on %s is:\n\n%s\n\nIt is valid for 30 minutes. If you didn't ask for this, you can ignore this email; nothing changes.\n\n%s", $c->name, get_the_title( $id ), $site, $code, home_url( '/' ) ) );
	lcv_log( $id, $c->id, 'code_sent', substr( strrchr( $email, '@' ), 1 ) );
	lcv_code_page( lcv_get_claim( $c->id, $c->secret ) );
} );
function lcv_code_page( $c, $note = '' ) {
	lcv_page( __( 'Enter your code', 'lcv' ), ( $note ? '<p class="n">' . esc_html( $note ) . '</p>' : '' ) . '<p>' . esc_html( sprintf( __( 'We sent a 6-digit code to %s. It is valid for 30 minutes. Check your spam folder if it hasn\'t arrived.', 'lcv' ), $c->email ) ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="lcv_code">' . lcv_hidden( $c ) . '<p><input name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code" style="font-size:1.5em;letter-spacing:.3em;max-width:9em"></p><p><button type="submit">' . esc_html__( 'Verify', 'lcv' ) . '</button></p></form>' . lcv_back_link( $c->listing_id ) );
}
lcv_h( 'lcv_code', function () {
	global $wpdb; $c = lcv_get_claim( $_POST['cid'] ?? 0, $_POST['s'] ?? '' );
	if ( ! $c || 'code_sent' !== $c->status ) { lcv_err( 0, __( 'This claim link has expired. Please start again from the listing.', 'lcv' ) ); }
	if ( $c->attempts >= 5 || ! lcv_rl( 'code_ip' . lcv_iph(), 15, HOUR_IN_SECONDS ) ) { lcv_err( $c->listing_id, __( 'Too many wrong codes. Please request a new code later.', 'lcv' ) ); }
	if ( time() > (int) $c->code_expires ) { lcv_choose_page( $c, __( 'That code has expired. Please request a new one.', 'lcv' ) ); }
	$code = preg_replace( '/\D/', '', (string) ( $_POST['code'] ?? '' ) );
	if ( ! hash_equals( $c->code_hash, hash_hmac( 'sha256', $code, wp_salt( 'auth' ) . $c->secret ) ) ) {
		$wpdb->update( lcv_tbl( 'claims' ), array( 'attempts' => $c->attempts + 1 ), array( 'id' => $c->id ) ); lcv_log( $c->listing_id, $c->id, 'code_wrong' );
		lcv_code_page( $c, __( 'That code is not right. Please try again.', 'lcv' ) );
	}
	lcv_grant( $c, 'email' );
} );
function lcv_web_token( $c ) { return 'lcv-' . substr( hash_hmac( 'sha256', $c->id . '|' . $c->listing_id, wp_salt( 'auth' ) . $c->secret ), 0, 28 ); }
function lcv_web_page( $c, $note = '' ) {
	$dom = lcv_web_domain( $c->listing_id ); $tok = $c->web_token; $site = lcv_cfg()['host'];
	$b = ( $note ? '<p class="n">' . esc_html( $note ) . '</p>' : '' ) . '<p>' . esc_html( sprintf( __( 'Add ONE of these to your website (%s), then press "Check my website". You can remove it once you are verified.', 'lcv' ), $dom ) ) . '</p>'
		. '<p><strong>' . esc_html__( 'Option A, a meta tag in your home page\'s <head>:', 'lcv' ) . '</strong><br><code>&lt;meta name="' . esc_html( 'claim-verify' ) . '" content="' . esc_html( $site . '=' . $tok ) . '"&gt;</code></p>'
		. '<p><strong>' . esc_html__( 'Option B, a text file:', 'lcv' ) . '</strong><br>' . esc_html__( 'Upload a file at', 'lcv' ) . ' <code>https://' . esc_html( $dom ) . '/.well-known/' . esc_html( $site ) . '-claim.txt</code> ' . esc_html__( 'containing', 'lcv' ) . ' <code>' . esc_html( $tok ) . '</code></p>'
		. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="lcv_webcheck">' . lcv_hidden( $c ) . '<button type="submit">' . esc_html__( 'Check my website', 'lcv' ) . '</button></form>'
		. '<p><small>' . esc_html__( 'Keep this page open, or bookmark it, to come back later.', 'lcv' ) . '</small></p>' . lcv_back_link( $c->listing_id );
	lcv_page( __( 'Website code', 'lcv' ), $b );
}
lcv_h( 'lcv_webstart', function () {
	global $wpdb; $c = lcv_get_claim( $_REQUEST['cid'] ?? 0, $_REQUEST['s'] ?? '' );
	if ( ! $c || ! in_array( $c->status, array( 'started', 'code_sent', 'web_wait' ), true ) ) { lcv_err( 0, __( 'This claim link has expired. Please start again from the listing.', 'lcv' ) ); }
	$dom = lcv_web_domain( $c->listing_id ); if ( ! $dom || lcv_domain_block( $dom ) ) { lcv_choose_page( $c, __( 'This listing\'s website can\'t be used for a website check. Please ask for a manual check.', 'lcv' ) ); }
	if ( ! $c->web_token ) { $wpdb->update( lcv_tbl( 'claims' ), array( 'method' => 'web', 'status' => 'web_wait', 'web_token' => lcv_web_token( $c ) ), array( 'id' => $c->id ) ); lcv_log( $c->listing_id, $c->id, 'web_token_issued' ); $c = lcv_get_claim( $c->id, $c->secret ); }
	lcv_web_page( $c );
} );
/** Fetch the listing's own website (only that domain) and look for the token. */
function lcv_web_found( $c ) {
	$w = lcv_listing_web( $c->listing_id ); if ( ! preg_match( '#^https?://#i', $w ) ) { $w = 'https://' . $w; }
	$host = wp_parse_url( $w, PHP_URL_HOST ); $dom = lcv_base_domain( $host ); $site = lcv_cfg()['host']; $tok = $c->web_token;
	$urls = array_unique( array( 'https://' . $host . '/.well-known/' . $site . '-claim.txt', 'https://' . $dom . '/.well-known/' . $site . '-claim.txt', 'https://' . $host . '/', 'https://' . $dom . '/' ) );
	$urls = apply_filters( 'lcv_web_urls', $urls, $c );
	foreach ( $urls as $u ) {
		$r = wp_safe_remote_get( $u, array( 'timeout' => 8, 'redirection' => 3, 'limit_response_size' => 512000, 'user-agent' => $site . ' listing-claim-check' ) );
		if ( is_wp_error( $r ) || 200 !== (int) wp_remote_retrieve_response_code( $r ) ) { continue; }
		$body = (string) wp_remote_retrieve_body( $r );
		if ( false !== strpos( $u, '/.well-known/' ) ) { if ( trim( $body ) === $tok ) { return $u; } continue; }
		if ( preg_match_all( '/<meta\s[^>]*name=["\']claim-verify["\'][^>]*>/i', $body, $m ) ) { foreach ( $m[0] as $tag ) { if ( false !== strpos( $tag, $site . '=' . $tok ) ) { return $u; } } }
	}
	return '';
}
lcv_h( 'lcv_webcheck', function () {
	$c = lcv_get_claim( $_POST['cid'] ?? 0, $_POST['s'] ?? '' );
	if ( ! $c || 'web_wait' !== $c->status ) { lcv_err( 0, __( 'This claim link has expired. Please start again from the listing.', 'lcv' ) ); }
	if ( ! lcv_rl( 'web' . $c->id, 10, HOUR_IN_SECONDS ) ) { lcv_err( $c->listing_id, __( 'Too many checks. Please try again in an hour.', 'lcv' ) ); }
	$u = lcv_web_found( $c ); lcv_log( $c->listing_id, $c->id, $u ? 'web_ok' : 'web_not_found' );
	if ( ! $u ) { lcv_web_page( $c, __( 'We could not find the code yet. Check it is published exactly as shown, then try again (caches can take a few minutes).', 'lcv' ) ); }
	lcv_grant( $c, 'web' );
} );
lcv_h( 'lcv_manual', function () {
	global $wpdb; $c = lcv_get_claim( $_POST['cid'] ?? 0, $_POST['s'] ?? '' );
	if ( ! $c || ! in_array( $c->status, array( 'started', 'code_sent', 'web_wait' ), true ) ) { lcv_err( 0, __( 'This claim link has expired. Please start again from the listing.', 'lcv' ) ); }
	$msg = sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) );
	$wpdb->update( lcv_tbl( 'claims' ), array( 'method' => 'manual', 'status' => 'pending', 'message' => $msg, 'code_hash' => '' ), array( 'id' => $c->id ) );
	lcv_log( $c->listing_id, $c->id, 'manual_requested' );
	lcv_notify_admin( 'Claim waiting for a manual check: ' . get_the_title( $c->listing_id ), 'Listing: ' . get_the_title( $c->listing_id ) . "\nClaimant: {$c->name} ({$c->role})" );
	lcv_page( __( 'Thanks, we\'ll check by hand', 'lcv' ), '<p>' . esc_html__( 'Your claim is in our review queue. We compare it with public business records and may contact you on the email you gave. This usually takes a few days.', 'lcv' ) . '</p>' . lcv_back_link( $c->listing_id ) );
} );

/** Make the claimant the single owner (email/web verified, or admin-approved). */
function lcv_assign( $c, $how ) {
	global $wpdb; $id = (int) $c->listing_id;
	if ( lcv_is_claimed( $id ) ) { return new WP_Error( 'claimed', 'already claimed' ); }
	$u = get_user_by( 'email', $c->email );
	if ( ! $u ) {
		$login = sanitize_user( strtolower( preg_replace( '/[^a-z0-9]+/i', '', $c->name ) ), true ) ?: 'owner'; $base = $login; $i = 1; while ( username_exists( $login ) ) { $login = $base . $i++; }
		$uid = wp_insert_user( array( 'user_login' => $login, 'user_email' => $c->email, 'user_pass' => wp_generate_password( 24 ), 'display_name' => $c->name, 'role' => 'subscriber' ) );
		if ( is_wp_error( $uid ) ) { return $uid; }
		update_user_meta( $uid, '_lcv_created_for', $id ); $u = get_user_by( 'id', $uid );
	}
	update_post_meta( $id, '_lcv_prev_author', (int) get_post_field( 'post_author', $id ) );
	$wpdb->update( $wpdb->posts, array( 'post_author' => $u->ID ), array( 'ID' => $id ) ); clean_post_cache( $id );
	update_post_meta( $id, '_lcv_owner', $u->ID ); update_post_meta( $id, '_lcv_claim_id', (int) $c->id );
	update_post_meta( $id, '_la_claimed', current_time( 'mysql' ) ); update_post_meta( $id, '_la_claimed_role', $c->role );
	$wpdb->update( lcv_tbl( 'claims' ), array( 'status' => 'approved', 'user_id' => $u->ID, 'decided' => current_time( 'mysql' ), 'code_hash' => '' ), array( 'id' => $c->id ) );
	$wpdb->query( $wpdb->prepare( 'UPDATE ' . lcv_tbl( 'claims' ) . " SET status='superseded', decided=%s WHERE listing_id=%d AND id<>%d AND status IN ('started','code_sent','web_wait','pending')", current_time( 'mysql' ), $id, $c->id ) );
	lcv_log( $id, $c->id, 'owner_set', $how );
	if ( function_exists( 'wp_cache_flush_group' ) ) { /* noop */ }
	do_action( 'lcv_owner_set', $id, $u->ID );
	return $u;
}
function lcv_grant( $c, $how ) {
	$u = lcv_assign( $c, $how );
	if ( is_wp_error( $u ) ) { lcv_err( $c->listing_id, __( 'This listing already has an owner.', 'lcv' ) ); }
	lcv_notify_admin( 'Listing claimed (' . $how . ' verified): ' . get_the_title( $c->listing_id ), 'Listing: ' . get_the_title( $c->listing_id ) . "\nOwner: {$c->name} ({$c->role})\nMethod: $how" );
	$key = get_password_reset_key( $u ); $link = is_wp_error( $key ) ? wp_lostpassword_url() : network_site_url( 'wp-login.php?action=rp&key=' . $key . '&login=' . rawurlencode( $u->user_login ), 'login' );
	lcv_page( __( 'Verified, you now manage this listing', 'lcv' ), '<p>' . esc_html__( 'Thanks! You are now the owner of this listing.', 'lcv' ) . '</p><p><a href="' . esc_url( $link ) . '"><strong>' . esc_html__( 'Set your password and sign in', 'lcv' ) . '</strong></a> ' . esc_html__( '(this link works once; you can also use "Lost password" with your email later).', 'lcv' ) . '</p>' . lcv_back_link( $c->listing_id ) );
}

/* Wrong-owner reports */
lcv_h( 'lcv_report', function () {
	global $wpdb; $id = (int) ( $_REQUEST['listing'] ?? $_POST['listing_id'] ?? 0 );
	if ( ! $id || ! lcv_type_cfg( $id ) || ! lcv_is_claimed( $id ) ) { lcv_err( $id, __( 'This listing has no owner to report.', 'lcv' ) ); }
	if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
		if ( ! lcv_guard_ok() ) { lcv_err( $id, __( 'The spam check failed. Please go back and try again.', 'lcv' ) ); }
		if ( ! lcv_rl( 'rep' . lcv_iph(), 3, DAY_IN_SECONDS ) ) { lcv_err( $id, __( 'Too many reports. Please try again later.', 'lcv' ) ); }
		$name = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ); $email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ); $reason = sanitize_textarea_field( wp_unslash( $_POST['reason'] ?? '' ) );
		if ( ! $name || ! is_email( $email ) || strlen( $reason ) < 10 ) { lcv_err( $id, __( 'Please give your name, email and a short reason.', 'lcv' ) ); }
		$wpdb->insert( lcv_tbl( 'reports' ), array( 'listing_id' => $id, 'name' => $name, 'email' => $email, 'reason' => $reason, 'ip_hash' => lcv_iph(), 'created' => current_time( 'mysql' ) ) );
		update_post_meta( $id, '_lcv_frozen', current_time( 'mysql' ) ); lcv_log( $id, 0, 'report_frozen', 'report:' . $wpdb->insert_id );
		lcv_notify_admin( 'Wrong-owner report (edits frozen): ' . get_the_title( $id ), 'Listing: ' . get_the_title( $id ) . "\nReported by: $name" );
		lcv_page( __( 'Thanks for your report', 'lcv' ), '<p>' . esc_html__( 'We have paused changes to this listing while we look into it, and may contact you by email.', 'lcv' ) . '</p>' . lcv_back_link( $id ) );
	}
	lcv_page( __( 'Report a wrong owner', 'lcv' ), lcv_back_link( $id ) . '<p>' . esc_html__( 'If the person managing this listing doesn\'t represent the business, tell us. Changes to the listing are paused while we check.', 'lcv' ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="lcv_report"><input type="hidden" name="listing_id" value="' . $id . '"><p><label>' . esc_html__( 'Your name', 'lcv' ) . '<br><input name="name" required maxlength="190"></label></p><p><label>' . esc_html__( 'Your email', 'lcv' ) . '<br><input type="email" name="email" required maxlength="190"></label></p><p><label>' . esc_html__( 'What is wrong?', 'lcv' ) . '<br><textarea name="reason" rows="5" required maxlength="2000"></textarea></label></p>' . lcv_guard_fields() . '<p><button type="submit">' . esc_html__( 'Send report', 'lcv' ) . '</button></p></form>' );
} );

/* Owner tools: self-removal */
function lcv_unassign( $id, $why ) {
	global $wpdb; $prev = (int) get_post_meta( $id, '_lcv_prev_author', true ); $cid = (int) get_post_meta( $id, '_lcv_claim_id', true );
	$admin = $prev ?: (int) ( get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0] ?? 1 );
	$wpdb->update( $wpdb->posts, array( 'post_author' => $admin ), array( 'ID' => $id ) ); clean_post_cache( $id );
	foreach ( array( '_lcv_owner', '_lcv_claim_id', '_lcv_prev_author', '_la_claimed', '_la_claimed_role', '_lcv_frozen' ) as $k ) { delete_post_meta( $id, $k ); }
	if ( $cid ) { $wpdb->update( lcv_tbl( 'claims' ), array( 'status' => 'removed', 'decided' => current_time( 'mysql' ) ), array( 'id' => $cid ) ); }
	lcv_log( $id, $cid, 'owner_removed', $why ); do_action( 'lcv_owner_removed', $id );
}
add_action( 'admin_post_nopriv_lcv_owner', function () { $id = (int) ( $_GET['listing'] ?? 0 ); wp_safe_redirect( wp_login_url( lcv_url( array( 'action' => 'lcv_owner', 'listing' => $id ) ) ) ); exit; } );
add_action( 'admin_post_lcv_owner', function () {
	$id = (int) ( $_REQUEST['listing'] ?? 0 ); $uid = get_current_user_id();
	if ( ! $id || (int) get_post_meta( $id, '_lcv_owner', true ) !== $uid ) { lcv_err( $id, __( 'Only the listing\'s owner can use owner tools. Please sign in with the account that claimed it.', 'lcv' ) ); }
	if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
		check_admin_referer( 'lcv_remove_' . $id );
		lcv_unassign( $id, 'self' );
		lcv_page( __( 'You are no longer the owner', 'lcv' ), '<p>' . esc_html__( 'You have been removed as owner of this listing. Your account stays open; you can delete it from your profile or ask us to.', 'lcv' ) . '</p>' . lcv_back_link( $id ) );
	}
	lcv_page( __( 'Owner tools', 'lcv' ), lcv_back_link( $id ) . ( lcv_is_frozen( $id ) ? '<p class="n">' . esc_html__( 'Changes are paused while we review a report about this listing.', 'lcv' ) . '</p>' : '' ) . '<p>' . esc_html__( 'Edit your listing details from your dashboard.', 'lcv' ) . ' <a href="' . esc_url( home_url( '/dashboard/' ) ) . '">' . esc_html__( 'Dashboard', 'lcv' ) . '</a></p><h2>' . esc_html__( 'Stop managing this listing', 'lcv' ) . '</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'Remove yourself as owner?\')"><input type="hidden" name="action" value="lcv_owner"><input type="hidden" name="listing" value="' . $id . '">' . wp_nonce_field( 'lcv_remove_' . $id, '_wpnonce', true, false ) . '<button type="submit" style="background:#a33">' . esc_html__( 'Remove me as owner', 'lcv' ) . '</button></form>' );
} );

/* Freeze: non-admins cannot edit a frozen listing. */
add_filter( 'map_meta_cap', function ( $caps, $cap, $uid, $args ) {
	if ( in_array( $cap, array( 'edit_post', 'delete_post' ), true ) && ! empty( $args[0] ) && lcv_type_cfg( (int) $args[0] ) && lcv_is_frozen( (int) $args[0] ) && ! user_can( $uid, 'manage_options' ) ) { $caps[] = 'do_not_allow'; }
	return $caps;
}, 10, 4 );
add_filter( 'wp_insert_post_empty_content', function ( $maybe, $arr ) {
	$id = (int) ( $arr['ID'] ?? 0 );
	if ( $id && is_user_logged_in() && ! current_user_can( 'manage_options' ) && lcv_type_cfg( $id ) && lcv_is_frozen( $id ) ) { return true; }
	return $maybe;
}, 10, 2 );
add_filter( 'update_post_metadata', function ( $chk, $id, $key ) {
	if ( null === $chk && is_user_logged_in() && ! current_user_can( 'manage_options' ) && 0 !== strpos( $key, '_lcv' ) && lcv_type_cfg( $id ) && lcv_is_frozen( $id ) ) { return false; }
	return $chk;
}, 10, 3 );
add_action( 'admin_post_la_offer_save', function () { $id = (int) ( $_POST['listing_id'] ?? 0 ); if ( $id && lcv_is_frozen( $id ) && ! current_user_can( 'manage_options' ) ) { wp_die( 'This listing is under review; changes are paused.', 403 ); } }, 1 );

/* ================= Admin ================= */
add_action( 'admin_menu', function () {
	global $wpdb;
	$n = (int) $wpdb->get_var( 'SELECT (SELECT COUNT(*) FROM ' . lcv_tbl( 'claims' ) . " WHERE status='pending') + (SELECT COUNT(*) FROM " . lcv_tbl( 'reports' ) . " WHERE status='open')" );
	add_management_page( 'Claim Verification', 'Claim Verification' . ( $n ? " <span class='awaiting-mod'>$n</span>" : '' ), 'manage_options', 'lcv-claims', 'lcv_admin' );
} );
add_action( 'admin_post_lcv_decide', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'lcv_decide' ) ) { wp_die( 'Not allowed', 403 ); }
	global $wpdb; $do = sanitize_key( $_POST['do'] ?? '' ); $id = (int) ( $_POST['id'] ?? 0 ); $notes = sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) );
	$res = lcv_decide( $do, $id, $notes );
	wp_safe_redirect( add_query_arg( array( 'page' => 'lcv-claims', 'done' => $do, 'res' => rawurlencode( (string) $res ) ), admin_url( 'tools.php' ) ) ); exit;
} );
/** Admin decisions (also used by tests). */
function lcv_decide( $do, $id, $notes = '' ) {
	global $wpdb; $ct = lcv_tbl( 'claims' ); $rt = lcv_tbl( 'reports' );
	if ( in_array( $do, array( 'approve', 'reject' ), true ) ) {
		$c = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $ct WHERE id=%d", $id ) ); if ( ! $c || 'pending' !== $c->status ) { return 'not pending'; }
		$wpdb->update( $ct, array( 'notes' => $notes ), array( 'id' => $id ) );
		if ( 'approve' === $do ) { $u = lcv_assign( $c, 'manual' ); return is_wp_error( $u ) ? $u->get_error_message() : 'approved'; }
		$wpdb->update( $ct, array( 'status' => 'rejected', 'decided' => current_time( 'mysql' ) ), array( 'id' => $id ) ); lcv_log( $c->listing_id, $id, 'claim_rejected' ); return 'rejected';
	}
	if ( in_array( $do, array( 'keep', 'remove', 'dismiss' ), true ) ) {
		$r = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $rt WHERE id=%d", $id ) ); if ( ! $r ) { return 'no report'; }
		if ( 'remove' === $do ) { lcv_unassign( (int) $r->listing_id, 'report' ); } else { delete_post_meta( $r->listing_id, '_lcv_frozen' ); }
		$wpdb->update( $rt, array( 'status' => $do, 'decided' => current_time( 'mysql' ) ), array( 'id' => $id ) );
		if ( ! $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $rt WHERE listing_id=%d AND status='open'", $r->listing_id ) ) ) { delete_post_meta( $r->listing_id, '_lcv_frozen' ); }
		lcv_log( $r->listing_id, 0, 'report_' . $do, 'report:' . $id ); return $do;
	}
	if ( 'delete' === $do ) { $wpdb->delete( $ct, array( 'id' => $id ) ); return 'deleted'; }
	return 'unknown';
}
function lcv_btns( $id, $acts ) {
	$h = '';
	foreach ( $acts as $do ) { $h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin:2px">' . wp_nonce_field( 'lcv_decide', '_wpnonce', true, false ) . '<input type="hidden" name="action" value="lcv_decide"><input type="hidden" name="id" value="' . (int) $id . '"><input type="hidden" name="do" value="' . esc_attr( $do ) . '">' . ( in_array( $do, array( 'approve', 'reject' ), true ) ? '<input name="notes" placeholder="notes" style="width:9em"> ' : '' ) . '<button class="button' . ( in_array( $do, array( 'approve', 'keep' ), true ) ? ' button-primary' : '' ) . '">' . esc_html( ucfirst( $do ) ) . '</button></form>'; }
	return $h;
}
function lcv_admin() {
	global $wpdb; $ct = lcv_tbl( 'claims' ); $rt = lcv_tbl( 'reports' ); $us = 'US' === lcv_cfg()['region'];
	echo '<div class="wrap"><h1>Claim Verification</h1>';
	if ( ! empty( $_GET['done'] ) ) { echo '<div class="notice notice-success"><p>' . esc_html( $_GET['done'] . ': ' . rawurldecode( $_GET['res'] ?? '' ) ) . '</p></div>'; }
	echo '<p>Email-code and website-code claims are approved automatically. Below are the ones that need a person. ' . ( $us ? 'For US businesses, search the business name on the state Secretary of State business search (OpenCorporates links below cover most states), and compare the address and the officer names with the claimant.' : 'Search the ABN or business name on ABN Lookup and check that the entity is active and its name/state match the listing; for charities, also check the ACNC register.' ) . ' If unsure, contact the business on its <em>published</em> phone or email. Never ask for ID documents. Rejected claims are deleted automatically after 12 months.</p>';
	echo '<h2>Manual review queue</h2><table class="widefat striped"><thead><tr><th>Date</th><th>Listing</th><th>Claimant</th><th>Details given</th><th>Check</th><th>Action</th></tr></thead><tbody>';
	$rows = $wpdb->get_results( "SELECT * FROM $ct WHERE status='pending' ORDER BY created LIMIT 200" );
	if ( ! $rows ) { echo '<tr><td colspan="6">Nothing waiting.</td></tr>'; }
	foreach ( (array) $rows as $r ) {
		$t = get_the_title( $r->listing_id ); $q = rawurlencode( $t );
		$chk = $us ? '<a target="_blank" href="https://opencorporates.com/companies?jurisdiction_code=&q=' . $q . '">OpenCorporates</a>' : '<a target="_blank" href="https://abr.business.gov.au/Search/ResultsActive?SearchText=' . $q . '">ABN Lookup</a> · <a target="_blank" href="https://www.acnc.gov.au/charity/charities?search=' . $q . '">ACNC</a>';
		echo '<tr><td>' . esc_html( $r->created ) . '</td><td><a target="_blank" href="' . esc_url( get_permalink( $r->listing_id ) ) . '">' . esc_html( $t ) . '</a><br><small>' . esc_html( lcv_listing_web( $r->listing_id ) ) . '</small></td><td>' . esc_html( $r->name ) . '<br><small>' . esc_html( $r->role ) . '</small><br>' . esc_html( $r->email ) . '<br>' . esc_html( $r->phone ) . '</td><td>' . esc_html( (string) $r->message ) . '</td><td>' . $chk . '</td><td>' . lcv_btns( $r->id, array( 'approve', 'reject' ) ) . '</td></tr>'; // phpcs:ignore
	}
	echo '</tbody></table><h2>Wrong-owner reports</h2><table class="widefat striped"><thead><tr><th>Date</th><th>Listing</th><th>Reporter</th><th>Reason</th><th>Action</th></tr></thead><tbody>';
	$rows = $wpdb->get_results( "SELECT * FROM $rt WHERE status='open' ORDER BY created LIMIT 200" );
	if ( ! $rows ) { echo '<tr><td colspan="5">No open reports.</td></tr>'; }
	foreach ( (array) $rows as $r ) { echo '<tr><td>' . esc_html( $r->created ) . '</td><td><a target="_blank" href="' . esc_url( get_permalink( $r->listing_id ) ) . '">' . esc_html( get_the_title( $r->listing_id ) ) . '</a> (edits frozen)</td><td>' . esc_html( $r->name . ' / ' . $r->email ) . '</td><td>' . esc_html( (string) $r->reason ) . '</td><td>' . lcv_btns( $r->id, array( 'keep', 'remove', 'dismiss' ) ) . '</td></tr>'; } // phpcs:ignore
	echo '</tbody></table><h2>Recent activity (audit log)</h2><table class="widefat striped"><thead><tr><th>When</th><th>Listing</th><th>Claim</th><th>Event</th><th>Detail</th><th>By</th></tr></thead><tbody>';
	foreach ( (array) $wpdb->get_results( 'SELECT * FROM ' . lcv_tbl( 'log' ) . ' ORDER BY id DESC LIMIT 50' ) as $l ) { echo '<tr><td>' . esc_html( $l->created ) . '</td><td>' . (int) $l->listing_id . '</td><td>' . (int) $l->claim_id . '</td><td>' . esc_html( $l->event ) . '</td><td>' . esc_html( $l->detail ) . '</td><td>' . esc_html( $l->actor ) . '</td></tr>'; }
	echo '</tbody></table></div>';
}
