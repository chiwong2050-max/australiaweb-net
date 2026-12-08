<?php
/**
 * Plugin Name: Already-listed check for the "list your business" form (australiaweb.net)
 * Description: Checks a new submission (phone, website domain, or similar name in the same town) against the imported and existing listings, published and draft. While the form is being filled in it shows a gentle note with a link to the existing listing and its emailed-code "Claim this listing" flow; on submit it asks once ("submit as a new business" to carry on). The submission is always saved as PENDING, linked to what it matches (_ldh_dupe_of / _ldh_submission_of) with the submitter kept as claim evidence. Nothing is blocked, deleted or overwritten; only published names + links are ever shown. Fails open.
 * Version: 1.0.0
 * Author: australiaweb.net admin
 * Undo: /root/bk/addlisting-claim-20261203/australiaweb.net/UNDO.sh
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/* ----- per-app adapter ----- */
function ldx_cfg() { static $c = null; if ( null === $c ) { $c = (function () {
return array(
	'site' => 'australiaweb.net',
	'phone' => array( 'tbiz' => 'aw_phone' ),
	'web'   => array( 'aw_place' => '_aw_website', 'tbiz' => 'aw_web' ),
	'town'  => array( 'aw_place' => array( 'tax' => 'aw_area' ), 'tbiz' => array( 'meta' => 'aw_town' ) ),
	'new'   => array( 'tbiz' => array( 'phone' => 'aw_phone', 'web' => 'aw_web', 'email' => 'aw_email', 'town' => 'aw_town' ) ),
	'forms' => array( 'aw_listbiz' ), 'shortcode' => 'aw_listbiz',
	'fields' => array( 'name' => 'b_name', 'town' => 'b_town', 'phone' => 'b_phone', 'web' => 'b_web' ),
);
})(); } return $c; }
/* ===================== shared core (identical on every app; only ldx_cfg() above differs) ===================== */
define( 'LDX_VER', '1.0.0' );

function ldx_status_sql() { return "'publish','pending','draft','private','future'"; }
function ldx_types() { return array_keys( ldx_cfg()['phone'] + ldx_cfg()['web'] + ldx_cfg()['town'] ); }
function ldx_tbl() { global $wpdb; return $wpdb->prefix . 'ldx_idx'; }
function ldx_ready() { return (bool) get_option( 'ldx_ready' ); }
function ldx_building() { return (bool) get_option( 'ldx_tbl' ); }
function ldx_ip() { return (string) ( $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '' ); }
function ldx_rl( $key, $max, $ttl ) { $n = (int) get_transient( $key ); if ( $n >= $max ) { return false; } set_transient( $key, $n + 1, $ttl ); return true; }

/* ---------- normalisers ---------- */
function ldx_tokens( $s ) {
	$s = strtolower( remove_accents( html_entity_decode( (string) $s, ENT_QUOTES, 'UTF-8' ) ) );
	$s = mb_strtolower( $s, 'UTF-8' );
	$s = str_replace( array( '&', "'", '’', '`' ), array( ' and ', '', '', '' ), $s );
	$stop = array( 'the', 'and', 'of', 'a', 'an', 'llc', 'inc', 'ltd', 'pty', 'co', 'corp', 'company', 'limited', 'incorporated', 'pllc', 'lp', 'llp' );
	$t = array();
	foreach ( (array) preg_split( '/[^\p{L}\p{N}]+/u', $s, -1, PREG_SPLIT_NO_EMPTY ) as $w ) { if ( ! in_array( $w, $stop, true ) ) { $t[] = $w; } }
	return array_values( array_unique( $t ) );
}
function ldx_sim( $a, $b ) {
	$A = ldx_tokens( $a ); $B = ldx_tokens( $b );
	if ( ! $A || ! $B ) { return 0; }
	$sa = $A; $sb = $B; sort( $sa ); sort( $sb );
	if ( $sa === $sb ) { return 1; }
	$i = array_intersect( $A, $B );
	if ( count( $A ) >= 2 && count( $B ) >= 2 && ( count( $i ) === count( $A ) || count( $i ) === count( $B ) ) ) { return 0.9; }
	$ja = implode( '', $sa ); $jb = implode( '', $sb ); $pct = 0;
	if ( mb_strlen( $ja ) >= 6 && mb_strlen( $jb ) >= 6 ) { similar_text( $ja, $jb, $pct ); }
	return $pct >= 88 ? $pct / 100 : 0;
}
function ldx_pkey( $s ) { // phone key: last 9 digits of the first number (index key); '' if too short to be useful
	$d = preg_replace( '/\D+/', '', explode( ';', (string) $s )[0] );
	return strlen( $d ) >= 9 && strlen( $d ) <= 15 ? substr( $d, -9 ) : '';
}
function ldx_phone_shared( $s ) { // toll-free / call-centre numbers: only a hint when the name also matches
	$d = preg_replace( '/\D+/', '', explode( ';', (string) $s )[0] );
	return (bool) preg_match( '/^(61)?(1[38]00|0?1[38]00)|^1?8(00|33|44|55|66|77|88)\d{7}$/', $d );
}
function ldx_host( $url ) {
	$u = trim( (string) $url ); if ( '' === $u ) { return ''; }
	if ( ! preg_match( '#^[a-z][a-z0-9+.-]*://#i', $u ) ) { $u = 'https://' . $u; }
	$h = strtolower( (string) wp_parse_url( $u, PHP_URL_HOST ) );
	$h = preg_replace( '/^www\./', '', trim( $h, '.' ) );
	return ( $h && false !== strpos( $h, '.' ) && strlen( $h ) <= 120 ) ? $h : '';
}
function ldx_townkey( $s ) {
	$s = preg_replace( '/\s*\([^)]*\)\s*$/u', '', (string) $s );
	$s = mb_strtolower( remove_accents( html_entity_decode( $s, ENT_QUOTES, 'UTF-8' ) ), 'UTF-8' );
	return mb_substr( preg_replace( '/[^\p{L}\p{N}]+/u', '', $s ), 0, 24 );
}
function ldx_name_keys( $title, $town ) { // up to 4 longest name tokens + town: the index keys a listing is stored under
	$tk = ldx_townkey( $town ); $t = ldx_tokens( $title ); if ( '' === $tk || ! $t ) { return array(); }
	usort( $t, function ( $a, $b ) { $d = mb_strlen( $b ) <=> mb_strlen( $a ); return $d ? $d : strcmp( $a, $b ); } );
	$out = array(); foreach ( array_slice( $t, 0, 4 ) as $w ) { $out[] = mb_substr( $w, 0, 24 ) . '|' . $tk; }
	return $out;
}

/* ---------- index table (post_id, kind p/w/n, k): maintained on save, so lookups are exact and tiny ---------- */
function ldx_idx_put( $pid, $kind, $keys ) {
	global $wpdb; if ( ! ldx_building() ) { return; }
	$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . ldx_tbl() . ' WHERE post_id=%d AND kind=%s', $pid, $kind ) );
	$keys = array_values( array_unique( array_filter( (array) $keys, 'strlen' ) ) ); if ( ! $keys ) { return; }
	$v = array(); foreach ( $keys as $k ) { $v[] = $wpdb->prepare( '(%d,%s,%s)', $pid, $kind, mb_substr( $k, 0, 60 ) ); }
	$wpdb->query( 'INSERT IGNORE INTO ' . ldx_tbl() . ' (post_id,kind,k) VALUES ' . implode( ',', $v ) );
}
function ldx_town_of( $pid, $type ) {
	$c = ldx_cfg()['town'][ $type ] ?? null; if ( ! $c ) { return ''; }
	if ( ! empty( $c['meta'] ) ) { return (string) get_post_meta( $pid, $c['meta'], true ); }
	$t = wp_get_object_terms( $pid, $c['tax'], array( 'fields' => 'names', 'number' => 1 ) );
	return ( $t && ! is_wp_error( $t ) ) ? (string) $t[0] : '';
}
function ldx_index_name( $pid ) {
	try { $p = get_post( $pid ); if ( ! $p || ! isset( ldx_cfg()['town'][ $p->post_type ] ) ) { return; } ldx_idx_put( $pid, 'n', ldx_name_keys( $p->post_title, ldx_town_of( $pid, $p->post_type ) ) ); } catch ( \Throwable $e ) { }
}
function ldx_keymap() { static $m = null; if ( null === $m ) { $m = array(); $c = ldx_cfg(); foreach ( $c['phone'] as $t => $k ) { $m[ $k ] = 'p'; } foreach ( $c['web'] as $t => $k ) { $m[ $k ] = 'w'; } foreach ( $c['town'] as $t => $x ) { if ( ! empty( $x['meta'] ) ) { $m[ $x['meta'] ] = 'n'; } } } return $m; }
function ldx_meta_hook( $mid, $pid, $key, $val = '' ) {
	try {
		$m = ldx_keymap(); if ( ! isset( $m[ $key ] ) || ! ldx_building() ) { return; }
		if ( 'n' === $m[ $key ] ) { ldx_index_name( $pid ); return; }
		$v = is_array( $val ) ? '' : (string) $val;
		ldx_idx_put( $pid, $m[ $key ], 'p' === $m[ $key ] ? array( ldx_pkey( $v ) ) : array( ldx_host( $v ) ) );
	} catch ( \Throwable $e ) { }
}
add_action( 'added_post_meta', 'ldx_meta_hook', 10, 4 );
add_action( 'updated_post_meta', 'ldx_meta_hook', 10, 4 );
add_action( 'deleted_post_meta', function ( $ids, $pid, $key ) { ldx_meta_hook( 0, $pid, $key, '' ); }, 10, 3 );
add_action( 'wp_insert_post', function ( $id, $post ) { if ( isset( ldx_cfg()['town'][ $post->post_type ] ) ) { ldx_index_name( $id ); } }, 20, 2 );
add_action( 'set_object_terms', function ( $oid, $terms, $tt, $tax ) { foreach ( ldx_cfg()['town'] as $t => $x ) { if ( ! empty( $x['tax'] ) && $x['tax'] === $tax ) { ldx_index_name( $oid ); return; } } }, 10, 4 );
add_action( 'deleted_post', function ( $id ) { global $wpdb; if ( ldx_building() ) { $wpdb->delete( ldx_tbl(), array( 'post_id' => (int) $id ) ); } } );

/* ---------- the lookup: three indexed point lookups, each capped ---------- */
function ldx_find( $in, $exclude = 0 ) {
	global $wpdb;
	if ( ! ldx_ready() ) { return array(); }
	$cfg = ldx_cfg(); $tp = implode( ',', array_map( function ( $t ) use ( $wpdb ) { return $wpdb->prepare( '%s', $t ); }, ldx_types() ) ); $st = ldx_status_sql(); $tb = ldx_tbl(); $out = array();
	$add = function ( $r, $why, $score ) use ( &$out, $exclude ) {
		$id = (int) $r->id; if ( ! $id || $id === (int) $exclude ) { return; }
		if ( ! isset( $out[ $id ] ) || $out[ $id ]['score'] < $score ) { $out[ $id ] = array( 'id' => $id, 'type' => $r->ty, 'status' => $r->s, 'why' => $why, 'score' => $score ); }
	};
	$sel = "SELECT p.ID id, p.post_title t, p.post_status s, p.post_type ty FROM $tb i JOIN {$wpdb->posts} p ON p.ID=i.post_id";
	$name = (string) ( $in['name'] ?? '' ); $has_name = (bool) ldx_tokens( $name );
	// 1. phone
	$k = ldx_pkey( $in['phone'] ?? '' );
	if ( $k ) {
		$rows = $wpdb->get_results( $wpdb->prepare( "$sel WHERE i.kind='p' AND i.k=%s AND p.post_type IN ($tp) AND p.post_status IN ($st) LIMIT 12", $k ) );
		foreach ( (array) $rows as $r ) {
			$sim = $has_name ? ldx_sim( $name, $r->t ) : 0;
			if ( ldx_phone_shared( $in['phone'] ) && $sim < 0.85 ) { continue; }
			$add( $r, 'phone', 0.95 + $sim * 0.05 );
		}
	}
	// 2. website domain (not social / free-mail / chain; a domain shared by many listings needs the name too)
	$h = ldx_host( $in['web'] ?? '' );
	if ( $h && function_exists( 'lcv_domain_block' ) && function_exists( 'lcv_base_domain' ) && '' === lcv_domain_block( lcv_base_domain( $h ) ) ) {
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "$sel WHERE i.kind='w' AND i.k=%s AND p.post_type IN ($tp) AND p.post_status IN ($st) LIMIT 12", $h ) );
		foreach ( $rows as $r ) {
			$sim = $has_name ? ldx_sim( $name, $r->t ) : 0;
			if ( count( $rows ) > 3 && $sim < 0.85 ) { continue; }
			$add( $r, 'website', 0.9 + $sim * 0.05 );
		}
	}
	// 3. similar name in the same town
	if ( $has_name && ldx_townkey( $in['town'] ?? '' ) ) {
		$keys = ldx_name_keys( $name, $in['town'] );
		if ( $keys ) {
			$ph = implode( ',', array_fill( 0, count( $keys ), '%s' ) );
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT DISTINCT p.ID id, p.post_title t, p.post_status s, p.post_type ty FROM $tb i JOIN {$wpdb->posts} p ON p.ID=i.post_id WHERE i.kind='n' AND i.k IN ($ph) AND p.post_type IN ($tp) AND p.post_status IN ($st) LIMIT 150", $keys ) );
			foreach ( (array) $rows as $r ) { $sim = ldx_sim( $name, $r->t ); if ( $sim >= 0.85 ) { $add( $r, 'name+town', 0.8 * $sim ); } }
		}
	}
	uasort( $out, function ( $a, $b ) { return $b['score'] <=> $a['score']; } );
	return array_slice( array_values( $out ), 0, 3 );
}

/** Public-safe view: ONLY published, non-password listings; name + links only. */
function ldx_public_items( $m, $max = 2 ) {
	$items = array(); $types = ldx_types();
	foreach ( (array) $m as $x ) {
		$p = get_post( $x['id'] );
		if ( ! $p || ! in_array( $p->post_type, $types, true ) || 'publish' !== $p->post_status || '' !== $p->post_password ) { continue; }
		$claimable = function_exists( 'lcv_eligible' ) && function_exists( 'lcv_is_claimed' ) && lcv_eligible( $p->ID ) && ! lcv_is_claimed( $p->ID );
		$owned = function_exists( 'lcv_is_claimed' ) && lcv_is_claimed( $p->ID );
		$link = get_permalink( $p->ID );
		$items[] = array( 't' => html_entity_decode( wp_strip_all_tags( get_the_title( $p ) ), ENT_QUOTES, 'UTF-8' ), 'u' => $link, 'c' => $claimable ? $link . '#claim' : '', 'o' => $owned ? 1 : 0 );
		if ( count( $items ) >= $max ) { break; }
	}
	return $items;
}

/* ---------- AJAX lookup (GET, public data only, rate-limited, cached; GET so it never uses the guest-POST budget) ---------- */
function ldx_ajax() {
	nocache_headers(); $resp = array( 'ok' => true, 'items' => array() );
	try {
		if ( ldx_ready() ) {
			$ip = md5( ldx_ip() );
			if ( ! ldx_rl( 'ldx_i' . $ip, 60, 10 * MINUTE_IN_SECONDS ) ) { $resp['limited'] = true; }
			else {
				$g = function ( $k, $n ) { return mb_substr( sanitize_text_field( wp_unslash( $_GET[ $k ] ?? '' ) ), 0, $n ); }; // phpcs:ignore
				$in = array( 'name' => $g( 'n', 150 ), 'town' => $g( 't', 100 ), 'phone' => $g( 'p', 40 ), 'web' => $g( 'w', 200 ) );
				$ok = mb_strlen( $in['name'] ) >= 3 && ( ldx_pkey( $in['phone'] ) || ldx_host( $in['web'] ) || ldx_townkey( $in['town'] ) );
				if ( $ok ) {
					$ck = 'ldx_c' . md5( wp_json_encode( array( ldx_tokens( $in['name'] ), ldx_townkey( $in['town'] ), ldx_pkey( $in['phone'] ), ldx_host( $in['web'] ) ) ) );
					$m = get_transient( $ck );
					if ( false === $m ) { $m = ldx_find( $in ); set_transient( $ck, $m, 10 * MINUTE_IN_SECONDS ); }
					$resp['items'] = ldx_public_items( (array) $m, 2 );
				}
			}
		}
	} catch ( \Throwable $e ) { $resp = array( 'ok' => true, 'items' => array() ); }
	wp_send_json( $resp ); // outside the try: nothing can swallow it
}
add_action( 'wp_ajax_ldx_check', 'ldx_ajax' );
add_action( 'wp_ajax_nopriv_ldx_check', 'ldx_ajax' );

/* ---------- front end: typing hint + submit-time check on the app's own list-your-business form ---------- */
add_action( 'wp_footer', function () {
	$cfg = ldx_cfg(); if ( ! ldx_ready() || ! is_singular() ) { return; }
	$p = get_queried_object(); if ( ! $p || empty( $p->post_content ) || ! has_shortcode( $p->post_content, $cfg['shortcode'] ) ) { return; }
	$j = wp_json_encode( array( 'ajax' => admin_url( 'admin-ajax.php' ), 'act' => $cfg['forms'][0], 'f' => $cfg['fields'], 's' => array(
		'lead' => 'Already listed? This looks like your business:', 'claim' => 'Claim it (free, verified with a code we email)', 'owned' => 'It is already listed and managed by its owner.', 'listed' => 'It is already listed.',
		'any' => 'Not the same business: submit as a new business', 'back' => 'Go back and edit', 'note' => 'Our team will review a new business before it goes live.', 'tail' => 'Not the same business? Just keep going. You can still add yours.', 'close' => 'Dismiss' ) ) );
	?>
<script id="ldx-hint">(function(){var C=<?php echo $j; // phpcs:ignore ?>;var F=null,last='',tm=0,sent=0,box=null,ctl=null,ok=0,N=C.f;
function find(){var l=document.querySelectorAll('form');for(var i=0;i<l.length;i++){var a=l[i].querySelector('input[name="action"]');if(a&&a.value===C.act)return l[i]}return null}
function g(n){var e=n&&F.elements[n];return e&&typeof e.value==='string'?e.value.trim():''}
function q(done,tmo){var d={n:g(N.name),t:g(N.town),p:g(N.phone).replace(/[^0-9+]/g,''),w:g(N.web)};if(d.n.length<3||(!d.t&&d.p.replace(/\D/g,'').length<9&&d.w.indexOf('.')<0)){done(null);return}
 var u=new URLSearchParams();u.set('action','ldx_check');for(var k in d)u.set(k,d[k]);var k2=u.toString();if(ctl&&ctl.abort)ctl.abort();ctl=window.AbortController?new AbortController():null;var to=setTimeout(function(){if(ctl)ctl.abort()},tmo||5000);
 fetch(C.ajax+'?'+k2,{credentials:'same-origin',signal:ctl?ctl.signal:undefined}).then(function(r){return r.json()}).then(function(j){clearTimeout(to);done(j&&j.ok?j:null)}).catch(function(){clearTimeout(to);done(null)})}
function ensure(){if(box&&document.body.contains(box))return box;var b=F.querySelector('button[type=submit],input[type=submit],button:not([type])');if(!b)return null;box=document.createElement('div');box.id='ldx-note';box.setAttribute('role','status');box.setAttribute('aria-live','polite');box.style.cssText='display:none;margin:12px 0;padding:10px 14px;border:1px solid #b7d9c8;border-left:4px solid #0b6e4f;border-radius:6px;background:#f2faf6;color:#1b3a2d;font-size:.95em;line-height:1.5;text-align:left';b.parentNode.insertBefore(box,b);return box}
function el(t,s,x){var e=document.createElement(t);if(s)e.style.cssText=s;if(x)e.textContent=x;return e}
function show(items,block){var b=ensure();if(!b)return;while(b.firstChild)b.removeChild(b.firstChild);if(!items||!items.length){b.style.display='none';return}var S=C.s;
 items.forEach(function(it,i){var p=el('p',i?'margin:8px 0 0':'margin:0');if(!it.o&&it.c)p.appendChild(el('strong','',S.lead+' '));var a=el('a','font-weight:600',it.t);a.href=it.u;a.target='_blank';a.rel='noopener';p.appendChild(a);
  if(it.o)p.appendChild(document.createTextNode(' \u2014 '+S.owned));else if(it.c){p.appendChild(document.createTextNode(' \u2014 '));var c=el('a','font-weight:600',S.claim);c.href=it.c;c.target='_blank';c.rel='noopener';p.appendChild(c)}else p.appendChild(document.createTextNode(' \u2014 '+S.listed));b.appendChild(p)});
 if(block){var r=el('p','margin:10px 0 0');var y=el('button','cursor:pointer;margin-right:8px',S.any);y.type='button';y.onclick=function(){ok=1;b.style.display='none';var bt=F.querySelector('button[type=submit],input[type=submit],button:not([type])');var h=F.querySelector('input[name="ldx_confirm"]');if(!h){h=document.createElement('input');h.type='hidden';h.name='ldx_confirm';F.appendChild(h)}h.value='1';if(bt)bt.click();else F.submit()};
  var n=el('button','cursor:pointer',S.back);n.type='button';n.onclick=function(){b.style.display='none'};r.appendChild(y);r.appendChild(n);b.appendChild(r);b.appendChild(el('p','margin:8px 0 0;color:#46614f;font-size:.9em',S.note))}
 else{b.appendChild(el('p','margin:8px 0 0;color:#46614f;font-size:.9em',S.tail))}b.style.display='block'}
function run(){var k=[g(N.name),g(N.town),g(N.phone),g(N.web)].join('|');if(k===last||sent>=6)return;last=k;sent++;q(function(j){if(j)show(j.items,false)},5000)}
function sched(e){var n=e.target&&e.target.name;if(!n||[N.name,N.town,N.phone,N.web].indexOf(n)<0)return;ok=0;var h=F.querySelector('input[name="ldx_confirm"]');if(h)h.parentNode.removeChild(h);clearTimeout(tm);tm=setTimeout(run,e.type==='input'?1600:800)}
function start(){F=find();if(!F)return;['input','change','blur'].forEach(function(ev){F.addEventListener(ev,sched,true)});
 F.addEventListener('submit',function(e){if(ok||F.querySelector('input[name="ldx_confirm"]'))return;e.preventDefault();e.stopImmediatePropagation();var done=0;q(function(j){if(done)return;done=1;if(j&&j.items&&j.items.length){show(j.items,true);var b=ensure();if(b&&b.scrollIntoView)b.scrollIntoView({block:'center',behavior:'smooth'})}else{ok=1;var bt=F.querySelector('button[type=submit],input[type=submit],button:not([type])');if(bt)bt.click();else F.submit()}},4500)},true)}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start()})();</script>
	<?php
}, 99 );

/* Open the "Claim this listing" box when someone arrives from the hint (link ends in #claim) */
add_action( 'wp_footer', function () {
	if ( ! is_singular( ldx_types() ) ) { return; }
	echo '<script>(function(){function o(){if(location.hash==="#claim"){var d=document.getElementById("claim");if(d&&d.tagName==="DETAILS"){d.open=true;d.scrollIntoView({block:"center"})}}}o();window.addEventListener("hashchange",o)})();</script>';
}, 99 );

/* ---------- on submit: link the new (always pending) submission to what it matches, keep the submitter as claim evidence ---------- */
function ldx_is_form_req() { return ! empty( $_POST['action'] ) && in_array( (string) $_POST['action'], ldx_cfg()['forms'], true ); } // phpcs:ignore
add_action( 'wp_insert_post', function ( $id, $post, $update ) {
	if ( $update || ! isset( ldx_cfg()['new'][ $post->post_type ] ) || ! ldx_is_form_req() ) { return; }
	$GLOBALS['ldx_new'][] = (int) $id;
}, 10, 3 );
function ldx_flag_new() {
	if ( empty( $GLOBALS['ldx_new'] ) ) { return; }
	foreach ( array_unique( $GLOBALS['ldx_new'] ) as $id ) {
		try {
			$p = get_post( $id ); $m = $p ? ( ldx_cfg()['new'][ $p->post_type ] ?? null ) : null; if ( ! $m ) { continue; }
			$town = (string) get_post_meta( $id, $m['town'], true ); $mail = (string) get_post_meta( $id, $m['email'], true );
			$hits = ldx_find( array( 'name' => $p->post_title, 'town' => $town, 'phone' => (string) get_post_meta( $id, $m['phone'], true ), 'web' => (string) get_post_meta( $id, $m['web'], true ) ), $id );
			$hits = array_values( array_filter( (array) $hits, function ( $x ) use ( $id ) { return (int) $x['id'] !== (int) $id; } ) );
			if ( ! $hits ) { continue; }
			update_post_meta( $id, '_ldh_dupe_of', implode( ',', wp_list_pluck( $hits, 'id' ) ) );
			update_post_meta( $id, '_ldh_dupe_why', implode( ',', array_unique( wp_list_pluck( $hits, 'why' ) ) ) );
			update_post_meta( $id, '_ldh_dupe_at', current_time( 'mysql' ) );
			update_post_meta( $id, '_ldh_submission_of', (int) $hits[0]['id'] );
			update_post_meta( $id, '_ldh_evidence', array( 'login' => '(web form)', 'confirmed' => ! empty( $_POST['ldx_confirm'] ) ? 1 : 0, 'when' => current_time( 'mysql' ), 'ip' => substr( md5( ldx_ip() . wp_salt() ), 0, 16 ) ) ); // phpcs:ignore
			if ( $mail ) { update_post_meta( $id, '_ldh_ev_email', $mail ); }
			if ( 'publish' === $p->post_status ) { wp_update_post( array( 'ID' => $id, 'post_status' => 'pending' ) ); } // a matched submission is never published automatically
		} catch ( \Throwable $e ) { /* never break a submission */ }
	}
}
add_action( 'shutdown', 'ldx_flag_new', 5 );

/* ---------- admin: Tools > Possible duplicates ---------- */
add_action( 'admin_menu', function () { add_management_page( 'Possible duplicate listings', 'Possible duplicates', 'manage_options', 'ldx-dupes', 'ldx_admin' ); } );
add_action( 'admin_post_ldx_dismiss', function () {
	if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'ldx_dismiss' ) ) { wp_die( 'Not allowed' ); }
	$id = (int) ( $_GET['id'] ?? 0 ); if ( $id ) { delete_post_meta( $id, '_ldh_dupe_of' ); delete_post_meta( $id, '_ldh_dupe_why' ); delete_post_meta( $id, '_ldh_dupe_at' ); }
	wp_safe_redirect( admin_url( 'tools.php?page=ldx-dupes' ) ); exit;
} );
function ldx_admin() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$q = new WP_Query( array( 'post_type' => array_keys( ldx_cfg()['new'] ), 'post_status' => 'any', 'posts_per_page' => 100, 'meta_key' => '_ldh_dupe_at', 'orderby' => 'meta_value', 'order' => 'DESC', 'no_found_rows' => true, 'meta_query' => array( array( 'key' => '_ldh_dupe_of', 'compare' => 'EXISTS' ) ) ) );
	echo '<div class="wrap"><h1>Possible duplicate listings</h1><p>New submissions that look like an existing or imported listing (same phone, website, or similar name in the same town). They are saved as pending, nothing was blocked. Review, then publish, merge or trash as usual; "Dismiss" just clears the flag.</p>';
	echo '<table class="widefat striped"><thead><tr><th>New submission</th><th>Status</th><th>Looks like</th><th>Why</th><th>Submitted by (claim evidence)</th><th>Flagged</th><th></th></tr></thead><tbody>';
	if ( ! $q->have_posts() ) { echo '<tr><td colspan="7">None flagged.</td></tr>'; }
	foreach ( $q->posts as $p ) {
		$ids = array_filter( array_map( 'intval', explode( ',', (string) get_post_meta( $p->ID, '_ldh_dupe_of', true ) ) ) ); $links = array();
		foreach ( $ids as $i ) { $o = get_post( $i ); if ( $o ) { $links[] = '<a href="' . esc_url( get_edit_post_link( $i ) ) . '">#' . $i . ' ' . esc_html( $o->post_title ) . '</a> (' . esc_html( $o->post_status ) . ( ( function_exists( 'lcv_is_claimed' ) && lcv_is_claimed( $i ) ) ? ', CLAIMED' : '' ) . ')'; } }
		$e = get_post_meta( $p->ID, '_ldh_evidence', true );
		$ev = is_array( $e ) ? esc_html( '<' . (string) get_post_meta( $p->ID, '_ldh_ev_email', true ) . '>' ) . ( ! empty( $e['confirmed'] ) ? '<br><em>chose "submit as a new business"</em>' : '<br><em>no prompt shown (unpublished match or form without JS)</em>' ) : '';
		echo '<tr><td><a href="' . esc_url( get_edit_post_link( $p->ID ) ) . '">#' . (int) $p->ID . ' ' . esc_html( $p->post_title ) . '</a></td><td>' . esc_html( $p->post_status ) . '</td><td>' . implode( '<br>', $links ) . '</td><td>' . esc_html( (string) get_post_meta( $p->ID, '_ldh_dupe_why', true ) ) . '</td><td>' . $ev . '</td><td>' . esc_html( (string) get_post_meta( $p->ID, '_ldh_dupe_at', true ) ) . '</td><td><a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ldx_dismiss&id=' . $p->ID ), 'ldx_dismiss' ) ) . '">Dismiss</a></td></tr>';
	}
	echo '</tbody></table></div>';
}
