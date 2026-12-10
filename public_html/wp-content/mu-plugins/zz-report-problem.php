<?php
/**
 * Plugin Name: Report a problem (listing pages)
 * Description: One-tap "Report a problem" on listing / place pages (wrong hours, wrong phone, wrong address, closed, other + optional note). Reports are stored in {prefix}rp_reports for admin review (Tools > Problem reports, and a daily count in the 8am moderation run). NOTHING is changed on the listing automatically: no edits, no deletes. Unclaimed listings get hidden review flags (_rp_review, _rp_possibly_closed) for the weekly refresh; claimed listings are never touched (owner's details win). Guards: Cloudflare Turnstile where this site has keys (fails open if Cloudflare is down), honeypot, browser-measured fill time (no clock comparisons, no expiring nonces, so cached pages and wrong phone clocks are fine), per-IP and per-listing rate limits.
 * Version: 1.0.0
 * Author: australiaweb.net admin
 * Undo: bash /root/bk/report-problem-20261203/UNDO.sh  (or just delete this file; the table and flags are harmless)
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
define( 'RP_VER', '1.0.0' );
define( 'RP_CATX_SITEKEY', '0x4AAAAAAFt4OtaypCFqy32V' );

function rp_host() { return preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ); }
function rp_types() {
	static $t = null; if ( null !== $t ) { return $t; }
	$map = array(
		'localusa.app' => array( 'at_biz_dir' ), 'localaus.xyz' => array( 'at_biz_dir' ),
		'australiaweb.net' => array( 'aw_place', 'tbiz' ),
		'ausstay.app' => array( 'ast_listing' ), 'beautytherapy.app' => array( 'bt_listing' ),
		'massagetherapy.place' => array( 'mt_listing' ), 'therapies.place' => array( 'tp_listing' ),
	);
	$t = apply_filters( 'rp_types', $map[ rp_host() ] ?? array( 'at_biz_dir' ) );
	return $t;
}
function rp_table() { global $wpdb; return $wpdb->prefix . 'rp_reports'; }
function rp_install() {
	global $wpdb; require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . rp_table() . " (
 id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
 post_id bigint(20) unsigned NOT NULL,
 post_type varchar(20) NOT NULL DEFAULT '',
 reason varchar(12) NOT NULL DEFAULT 'other',
 note varchar(500) NOT NULL DEFAULT '',
 lang varchar(5) NOT NULL DEFAULT '',
 claimed tinyint(1) NOT NULL DEFAULT 0,
 ip_hash char(64) NOT NULL DEFAULT '',
 created datetime NOT NULL,
 status varchar(12) NOT NULL DEFAULT 'new',
 handled datetime NULL,
 PRIMARY KEY  (id),
 KEY post_status (post_id,status),
 KEY status_created (status,created),
 KEY ip_created (ip_hash,created)
) " . $wpdb->get_charset_collate() . ';' );
	update_option( 'rp_db_ver', RP_VER, false );
}
/* Table is created by the deploy script (wp eval), or on the first wp-admin load. Never on a visitor request. */
add_action( 'admin_init', function () { if ( get_option( 'rp_db_ver' ) !== RP_VER && current_user_can( 'manage_options' ) ) { rp_install(); } } );

function rp_reasons() {
	return array( 'hours' => 'Wrong opening hours', 'phone' => 'Wrong phone number', 'address' => 'Wrong address or map pin', 'closed' => 'Closed or moved', 'other' => 'Something else' );
}
function rp_lang() {
	if ( function_exists( 'fb_lang' ) ) { $l = fb_lang(); } else { $l = substr( determine_locale(), 0, 2 ); }
	return in_array( $l, array( 'es', 'zh' ), true ) ? $l : 'en';
}
function rp_t( $s, $l = null ) {
	$l = $l ?: rp_lang(); if ( 'en' === $l ) { return $s; }
	static $T = array(
		'es' => array( 'Report a problem' => 'Informar un problema', 'What is wrong with this listing?' => '¿Qué está mal en este anuncio?', 'Wrong opening hours' => 'Horario incorrecto', 'Wrong phone number' => 'Teléfono incorrecto', 'Wrong address or map pin' => 'Dirección o mapa incorrectos', 'Closed or moved' => 'Cerrado o se mudó', 'Something else' => 'Otra cosa', 'Anything else we should know? (optional)' => '¿Algo más que debamos saber? (opcional)', 'Please don\'t include personal details.' => 'No incluyas datos personales.', 'Send' => 'Enviar', 'Cancel' => 'Cancelar', 'Sending…' => 'Enviando…', 'Please choose what is wrong.' => 'Elige qué está mal.', 'Thank you! We\'ll check this listing.' => '¡Gracias! Revisaremos este anuncio.', 'Nothing changes until we have checked it. If the business manages this listing, their own details come first.' => 'Nada cambia hasta que lo revisemos. Si el negocio gestiona este anuncio, sus propios datos tienen prioridad.', 'Please check details with the business before you go. Information is provided as-is; use at your own risk.' => 'Confirma los datos con el negocio antes de ir. La información se ofrece tal cual; úsala bajo tu propio riesgo.', 'Please complete the security check and tap Send again.' => 'Completa la verificación de seguridad y toca Enviar de nuevo.', 'Just a moment, then tap Send again.' => 'Un momento y toca Enviar de nuevo.', 'Thanks, you have sent a few reports already. Please try again later.' => 'Gracias, ya enviaste varios informes. Inténtalo más tarde.', 'Sorry, it didn\'t send. Please try again.' => 'Lo sentimos, no se envió. Inténtalo de nuevo.' ),
		'zh' => array( 'Report a problem' => '报告问题', 'What is wrong with this listing?' => '这个条目有什么问题？', 'Wrong opening hours' => '营业时间有误', 'Wrong phone number' => '电话号码有误', 'Wrong address or map pin' => '地址或地图位置有误', 'Closed or moved' => '已关闭或搬迁', 'Something else' => '其他问题', 'Anything else we should know? (optional)' => '还有什么需要告诉我们的吗？（可选）', 'Please don\'t include personal details.' => '请勿填写个人信息。', 'Send' => '发送', 'Cancel' => '取消', 'Sending…' => '正在发送…', 'Please choose what is wrong.' => '请选择问题类型。', 'Thank you! We\'ll check this listing.' => '谢谢！我们会核查这个条目。', 'Nothing changes until we have checked it. If the business manages this listing, their own details come first.' => '在我们核查之前不会做任何更改。如果商家自己管理这个条目，以商家提供的信息为准。', 'Please check details with the business before you go. Information is provided as-is; use at your own risk.' => '出发前请向商家确认信息。信息按现状提供，使用风险自负。', 'Please complete the security check and tap Send again.' => '请完成安全验证，然后再次点击发送。', 'Just a moment, then tap Send again.' => '请稍等，然后再次点击发送。', 'Thanks, you have sent a few reports already. Please try again later.' => '谢谢，您已经发送了几次报告。请稍后再试。', 'Sorry, it didn\'t send. Please try again.' => '抱歉，发送失败。请重试。' ),
	);
	return $T[ $l ][ $s ] ?? $s;
}

/* Turnstile keys for THIS site: Simple Cloudflare Turnstile options first, else the shared catx key (only on catx Turnstile sites). */
function rp_ts_keys() {
	static $k = null; if ( null !== $k ) { return $k; }
	$a = trim( (string) get_option( 'cfturnstile_key' ) ); $b = trim( (string) get_option( 'cfturnstile_secret' ) );
	if ( $a && $b ) { return $k = array( $a, $b ); }
	if ( function_exists( 'catx_ts_on' ) && catx_ts_on() && defined( 'CATX_TS_SECRET' ) ) { return $k = array( RP_CATX_SITEKEY, CATX_TS_SECRET ); }
	return $k = false;
}
function rp_ip() {
	if ( function_exists( 'luas_ip' ) ) { return luas_ip(); }
	foreach ( array( 'HTTP_CF_CONNECTING_IP', 'REMOTE_ADDR' ) as $h ) { if ( ! empty( $_SERVER[ $h ] ) && filter_var( $_SERVER[ $h ], FILTER_VALIDATE_IP ) ) { return $_SERVER[ $h ]; } }
	return '0.0.0.0';
}
function rp_iph() { return hash( 'sha256', rp_ip() . wp_salt( 'auth' ) ); }
function rp_rate( $key, $max, $ttl ) { $k = 'rp_rl_' . md5( $key ); $n = (int) get_transient( $k ); if ( $n >= $max ) { return false; } set_transient( $k, $n + 1, $ttl ); return true; }
function rp_log( $m ) { $l = get_option( 'rp_log', array() ); if ( ! is_array( $l ) ) { $l = array(); } array_unshift( $l, gmdate( 'Y-m-d H:i:s' ) . 'Z ' . $m ); update_option( 'rp_log', array_slice( $l, 0, 100 ), false ); }
function rp_is_claimed( $id ) {
	if ( function_exists( 'lcv_is_claimed' ) ) { return lcv_is_claimed( $id ); }
	return (bool) get_post_meta( $id, '_lcv_owner', true ) || (bool) get_post_meta( $id, '_la_claimed', true ) || '1' === (string) get_post_meta( $id, '_claimed_by_admin', true );
}
function rp_is_listing( $id ) { $p = get_post( $id ); return $p && 'publish' === $p->post_status && in_array( $p->post_type, rp_types(), true ); }

/* Turnstile verify: true / false / 'expired'. Fails OPEN when Cloudflare cannot be reached. */
function rp_ts_ok() {
	$k = rp_ts_keys(); if ( ! $k ) { return true; }
	if ( function_exists( 'aw_app_tester_request' ) && aw_app_tester_request() ) { return true; }
	$tok = sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ?? '' ) );
	if ( '' === $tok || strlen( $tok ) > 2048 ) {
		if ( ! empty( $_POST['rp_tsfail'] ) ) { // the Cloudflare script could not load in this browser: allow a couple, other guards still apply
			if ( ! rp_rate( 'tsf' . rp_iph(), 2, HOUR_IN_SECONDS ) ) { return false; }
			rp_log( 'Turnstile script did not load in browser; allowed via fallback' ); return true;
		}
		return false;
	}
	$r = wp_remote_post( 'https://challenges.cloudflare.com/turnstile/v0/siteverify', array( 'timeout' => 8, 'body' => array( 'secret' => $k[1], 'response' => $tok, 'remoteip' => rp_ip() ) ) );
	$c = is_wp_error( $r ) ? 0 : (int) wp_remote_retrieve_response_code( $r );
	if ( 0 === $c || $c >= 500 ) { rp_log( 'siteverify unreachable, allowed' ); return true; }
	$j = json_decode( wp_remote_retrieve_body( $r ), true );
	if ( ! empty( $j['success'] ) ) { return true; }
	$codes = (array) ( $j['error-codes'] ?? array() );
	if ( in_array( 'internal-error', $codes, true ) ) { rp_log( 'siteverify internal-error, allowed' ); return true; }
	rp_log( 'Turnstile failed: ' . implode( ',', $codes ) );
	return in_array( 'timeout-or-duplicate', $codes, true ) ? 'expired' : false;
}

/* Review flags for the weekly refresh: hidden post meta on UNCLAIMED listings only. Never changes what visitors see. */
function rp_refresh_flags( $id ) {
	global $wpdb; $id = (int) $id;
	if ( rp_is_claimed( $id ) ) { return; }
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT reason, COUNT(*) n, COUNT(DISTINCT ip_hash) u, MAX(created) last FROM ' . rp_table() . " WHERE post_id=%d AND status='new' GROUP BY reason", $id ) );
	if ( ! $rows ) { delete_post_meta( $id, '_rp_review' ); delete_post_meta( $id, '_rp_possibly_closed' ); return; }
	$by = array(); $last = ''; $closed_u = 0;
	foreach ( $rows as $r ) { $by[ $r->reason ] = (int) $r->n; $last = max( $last, $r->last ); if ( 'closed' === $r->reason ) { $closed_u = (int) $r->u; } }
	update_post_meta( $id, '_rp_review', wp_json_encode( array( 'n' => array_sum( $by ), 'by' => $by, 'last' => $last ) ) );
	if ( $closed_u >= 2 ) { update_post_meta( $id, '_rp_possibly_closed', $last ); } else { delete_post_meta( $id, '_rp_possibly_closed' ); }
}

/* ---------- submit (admin-ajax, works for guests and logged-in users) ---------- */
function rp_submit() {
	nocache_headers();
	$l = in_array( $_POST['rp_lang'] ?? '', array( 'es', 'zh' ), true ) ? $_POST['rp_lang'] : 'en';
	$fail = function ( $msg, $code = 'err', $st = 400 ) use ( $l ) { wp_send_json( array( 'ok' => false, 'code' => $code, 'msg' => rp_t( $msg, $l ) ), $st ); };
	$thanks = function () use ( $l ) { wp_send_json( array( 'ok' => true, 'msg' => rp_t( 'Thank you! We\'ll check this listing.', $l ), 'msg2' => rp_t( 'Nothing changes until we have checked it. If the business manages this listing, their own details come first.', $l ) ) ); };
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { $fail( 'Sorry, it didn\'t send. Please try again.' ); }
	$id = (int) ( $_POST['rp_id'] ?? 0 ); $reason = sanitize_key( $_POST['rp_reason'] ?? '' );
	if ( ! $id || ! rp_is_listing( $id ) ) { $fail( 'Sorry, it didn\'t send. Please try again.' ); }
	if ( ! isset( rp_reasons()[ $reason ] ) ) { $fail( 'Please choose what is wrong.', 'reason' ); }
	$admin = current_user_can( 'manage_options' );
	if ( ! empty( $_POST['rp_hp'] ) ) { rp_log( 'honeypot hit on #' . $id ); $thanks(); } // bots: pretend it worked, store nothing
	if ( ! $admin ) {
		$el = (int) ( $_POST['rp_el'] ?? 0 ); // milliseconds since the panel was opened, measured by the browser itself
		if ( $el < 1200 ) { $fail( 'Just a moment, then tap Send again.', 'fast' ); }
		$ts = rp_ts_ok();
		if ( true !== $ts ) { $fail( 'Please complete the security check and tap Send again.', 'expired' === $ts ? 'ts_expired' : 'ts', 403 ); }
		$iph = rp_iph();
		if ( ! rp_rate( 'h' . $iph, 6, HOUR_IN_SECONDS ) || ! rp_rate( 'd' . $iph, 20, DAY_IN_SECONDS ) ) { $fail( 'Thanks, you have sent a few reports already. Please try again later.', 'rate', 429 ); }
	} else { $iph = rp_iph(); }
	global $wpdb; $t = rp_table();
	if ( $wpdb->get_var( 'SHOW TABLES LIKE \'' . esc_sql( $t ) . '\'' ) !== $t ) { rp_log( 'table missing' ); $fail( 'Sorry, it didn\'t send. Please try again.', 'err', 500 ); }
	// same person, same listing, same problem within 7 days: thank them, store once
	if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE post_id=%d AND ip_hash=%s AND reason=%s AND created > UTC_TIMESTAMP() - INTERVAL 7 DAY LIMIT 1", $id, $iph, $reason ) ) ) { $thanks(); }
	if ( ! $admin && ! rp_rate( 'p' . $id, 25, DAY_IN_SECONDS ) ) { rp_log( 'per-listing cap #' . $id ); $thanks(); }
	$note = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( wp_unslash( (string) ( $_POST['rp_note'] ?? '' ) ) ) ) );
	$note = preg_replace( '/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', '[email removed]', $note );
	$note = mb_substr( $note, 0, 500 );
	$ok = $wpdb->insert( $t, array( 'post_id' => $id, 'post_type' => get_post_type( $id ), 'reason' => $reason, 'note' => $note, 'lang' => $l, 'claimed' => rp_is_claimed( $id ) ? 1 : 0, 'ip_hash' => $iph, 'created' => gmdate( 'Y-m-d H:i:s' ), 'status' => 'new' ) );
	if ( ! $ok ) { rp_log( 'insert failed' ); $fail( 'Sorry, it didn\'t send. Please try again.', 'err', 500 ); }
	rp_refresh_flags( $id );
	$thanks();
}
add_action( 'wp_ajax_rp_report', 'rp_submit' );
add_action( 'wp_ajax_nopriv_rp_report', 'rp_submit' );

/* ---------- front end: button + small panel, moved under the listing details by JS ---------- */
add_action( 'wp_footer', function () {
	if ( ! is_singular( rp_types() ) || is_preview() ) { return; }
	$id = (int) get_queried_object_id(); if ( ! $id || 'publish' !== get_post_status( $id ) ) { return; }
	$l = rp_lang(); $k = rp_ts_keys();
	$opts = ''; foreach ( rp_reasons() as $v => $lab ) { $opts .= '<button type="button" class="rp-r" data-v="' . esc_attr( $v ) . '" aria-pressed="false">' . esc_html( rp_t( $lab, $l ) ) . '</button>'; }
	?>
<div id="rp-box" class="rp" data-id="<?php echo $id; ?>" data-lang="<?php echo esc_attr( $l ); ?>" data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-sk="<?php echo $k ? esc_attr( $k[0] ) : ''; ?>">
<button type="button" class="rp-open" aria-expanded="false">&#9873; <?php echo esc_html( rp_t( 'Report a problem', $l ) ); ?></button>
<div class="rp-panel" hidden><form class="rp-f" data-no-ts="1" onsubmit="return false">
<p class="rp-q"><strong><?php echo esc_html( rp_t( 'What is wrong with this listing?', $l ) ); ?></strong></p>
<div class="rp-rs" role="group"><?php echo $opts; ?></div>
<label class="rp-nl"><?php echo esc_html( rp_t( 'Anything else we should know? (optional)', $l ) ); ?><textarea name="rp_note" rows="2" maxlength="500"></textarea></label>
<small class="rp-small"><?php echo esc_html( rp_t( 'Please don\'t include personal details.', $l ) ); ?></small>
<div style="position:absolute;left:-9999px" aria-hidden="true"><input type="text" name="rp_hp" tabindex="-1" autocomplete="off"></div>
<div class="rp-ts"></div>
<p class="rp-msg" role="status" aria-live="polite"></p>
<p class="rp-btns"><button type="button" class="rp-send"><?php echo esc_html( rp_t( 'Send', $l ) ); ?></button> <button type="button" class="rp-cancel"><?php echo esc_html( rp_t( 'Cancel', $l ) ); ?></button></p>
</form>
<div class="rp-done" hidden><p><strong class="rp-d1"></strong></p><p class="rp-d2"></p></div>
<small class="rp-small"><?php echo esc_html( rp_t( 'Please check details with the business before you go. Information is provided as-is; use at your own risk.', $l ) ); ?></small>
</div></div>
<style>.rp{margin:1.2em 0;clear:both;font-size:16px}.rp-open{background:none;border:1px solid #c9c9c9;border-radius:6px;padding:.5em .9em;cursor:pointer;color:#555;font-size:15px}.rp-open:hover{border-color:#888;color:#222}.rp-panel{border:1px solid #ddd;border-radius:8px;padding:.9em;margin-top:.6em;background:#fafafa;max-width:560px;position:relative}.rp-rs{display:flex;flex-wrap:wrap;gap:.4em;margin:.4em 0 .7em}.rp-r{border:1px solid #bbb;background:#fff;border-radius:20px;padding:.45em .85em;cursor:pointer;font-size:15px;color:#222;min-height:40px}.rp-r[aria-pressed=true]{background:#0b6e4f;border-color:#0b6e4f;color:#fff}.rp-nl{display:block;font-size:14px;color:#444}.rp-nl textarea{display:block;width:100%;box-sizing:border-box;margin-top:.3em;font-size:15px}.rp-small{display:block;color:#666;font-size:13px;margin:.3em 0}.rp-ts{margin:.5em 0;min-height:65px}.rp-msg{color:#b32d2e;margin:.3em 0;min-height:1em}.rp-send{background:#0b6e4f;color:#fff;border:0;border-radius:6px;padding:.55em 1.2em;cursor:pointer;font-size:15px;min-height:40px}.rp-send[disabled]{opacity:.6}.rp-cancel{background:none;border:0;color:#555;text-decoration:underline;cursor:pointer;font-size:15px}.rp-done{color:#0b6e4f}<?php if ( ! is_user_logged_in() ) { echo '.directorist-action-report-not-loggedin,.directorist-report-abuse-modal{display:none!important}'; } ?></style>
<script>(function(){var B=document.getElementById('rp-box');if(!B||B.__rp)return;B.__rp=1;
function place(){var sel=['.directorist-single-contents-area','.directorist-single-wrapper','.lcv-claim','.entry-content','article','main','#main'];for(var i=0;i<sel.length;i++){var e=document.querySelector(sel[i]);if(e&&!e.closest('#rp-box')){if(sel[i]==='.lcv-claim')e.parentNode.insertBefore(B,e);else e.appendChild(B);return}}}
try{place()}catch(e){}
var P=B.querySelector('.rp-panel'),O=B.querySelector('.rp-open'),F=B.querySelector('.rp-f'),M=B.querySelector('.rp-msg'),S=B.querySelector('.rp-send'),sk=B.getAttribute('data-sk'),t0=0,reason='',wid=null,tok='',tsfail=0,loading=0;
function msg(m){M.textContent=m||''}
function ts(){if(!sk||wid!==null)return;var d=B.querySelector('.rp-ts');function render(){try{wid=turnstile.render(d,{sitekey:sk,callback:function(t){tok=t;msg('')},'expired-callback':function(){tok='';try{turnstile.reset(wid)}catch(e){}},'error-callback':function(){tok=''},'refresh-expired':'auto'})}catch(e){tsfail=1}}
 if(window.turnstile&&window.turnstile.render){render();return}if(window.__awTsLoad){window.__awTsLoad(function(){render();if(wid===null)tsfail=1});return}if(loading)return;loading=1;window.__rpTsLoad=function(){render()};var s=document.createElement('script');s.src='https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=__rpTsLoad';s.async=true;s.onerror=function(){tsfail=1};document.head.appendChild(s);setTimeout(function(){if(!window.turnstile)tsfail=1},15000)}
O.addEventListener('click',function(){var open=P.hidden;P.hidden=!open;O.setAttribute('aria-expanded',open?'true':'false');if(open){if(!t0)t0=Date.now();ts()}});
B.querySelector('.rp-cancel').addEventListener('click',function(){P.hidden=true;O.setAttribute('aria-expanded','false')});
B.querySelectorAll('.rp-r').forEach(function(b){b.addEventListener('click',function(){reason=b.getAttribute('data-v');B.querySelectorAll('.rp-r').forEach(function(x){x.setAttribute('aria-pressed',x===b?'true':'false')});msg('')})});
S.addEventListener('click',function(){if(!reason){msg(<?php echo wp_json_encode( rp_t( 'Please choose what is wrong.', $l ) ); ?>);return}
 if(sk&&!tok){try{tok=turnstile.getResponse(wid)||''}catch(e){}}
 var fd=new FormData();fd.append('action','rp_report');fd.append('rp_id',B.getAttribute('data-id'));fd.append('rp_reason',reason);fd.append('rp_note',F.querySelector('[name=rp_note]').value);fd.append('rp_hp',F.querySelector('[name=rp_hp]').value);fd.append('rp_el',String(Date.now()-(t0||Date.now())));fd.append('rp_lang',B.getAttribute('data-lang'));if(tok)fd.append('cf-turnstile-response',tok);if(sk&&!tok&&tsfail)fd.append('rp_tsfail','1');
 S.disabled=true;var lab=S.textContent;S.textContent=<?php echo wp_json_encode( rp_t( 'Sending…', $l ) ); ?>;
 fetch(B.getAttribute('data-ajax'),{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json()}).then(function(j){S.disabled=false;S.textContent=lab;
  if(j&&j.ok){F.hidden=true;var D=B.querySelector('.rp-done');D.hidden=false;D.querySelector('.rp-d1').textContent=j.msg;D.querySelector('.rp-d2').textContent=j.msg2||'';return}
  msg(j&&j.msg?j.msg:'Sorry, it didn\'t send. Please try again.');if(j&&(j.code==='ts'||j.code==='ts_expired')&&wid!==null){tok='';try{turnstile.reset(wid)}catch(e){}}
 }).catch(function(){S.disabled=false;S.textContent=lab;msg(<?php echo wp_json_encode( rp_t( 'Sorry, it didn\'t send. Please try again.', $l ) ); ?>)})});
})();</script>
	<?php
}, 50 );

/* ---------- admin: Tools > Problem reports ---------- */
function rp_count_new() { global $wpdb; static $n = null; if ( null === $n ) { $t = rp_table(); $n = ( $wpdb->get_var( "SHOW TABLES LIKE '" . esc_sql( $t ) . "'" ) === $t ) ? (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE status='new'" ) : 0; } return $n; }
add_action( 'admin_menu', function () {
	$n = rp_count_new();
	add_management_page( 'Problem reports', 'Problem reports' . ( $n ? ' <span class="awaiting-mod">' . $n . '</span>' : '' ), 'edit_others_posts', 'rp-reports', 'rp_admin_page' );
} );
add_action( 'admin_post_rp_status', function () {
	if ( ! current_user_can( 'edit_others_posts' ) || ! check_admin_referer( 'rp_status' ) ) { wp_die( 'No', 403 ); }
	global $wpdb; $t = rp_table(); $st = sanitize_key( $_POST['st'] ?? '' ); $id = (int) ( $_POST['id'] ?? 0 );
	if ( $id && in_array( $st, array( 'new', 'checked', 'fixed', 'nochange' ), true ) ) {
		$pid = (int) $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM $t WHERE id=%d", $id ) );
		$where = ! empty( $_POST['all'] ) ? array( 'post_id' => $pid ) : array( 'id' => $id );
		$wpdb->update( $t, array( 'status' => $st, 'handled' => 'new' === $st ? null : gmdate( 'Y-m-d H:i:s' ) ), $where );
		if ( $pid ) { rp_refresh_flags( $pid ); }
	}
	wp_safe_redirect( wp_get_referer() ?: admin_url( 'tools.php?page=rp-reports' ) ); exit;
} );
function rp_admin_page() {
	global $wpdb; $t = rp_table();
	if ( $wpdb->get_var( "SHOW TABLES LIKE '" . esc_sql( $t ) . "'" ) !== $t ) { rp_install(); }
	$st = sanitize_key( $_GET['st'] ?? 'new' ); $reasons = rp_reasons();
	$w = in_array( $st, array( 'new', 'checked', 'fixed', 'nochange' ), true ) ? $wpdb->prepare( 'WHERE status=%s', $st ) : '';
	$rows = $wpdb->get_results( "SELECT * FROM $t $w ORDER BY id DESC LIMIT 300" );
	$tz = new DateTimeZone( 'Australia/Melbourne' );
	echo '<div class="wrap"><h1>Problem reports from visitors</h1><p>Visitors tap "Report a problem" on a listing. <strong>Nothing is changed automatically.</strong> Check the listing, fix it yourself if needed, then set the status. Claimed listings: the owner\'s details win, so only contact the owner. Unclaimed listings with open reports carry hidden flags for the weekly refresh (<code>_rp_review</code>; <code>_rp_possibly_closed</code> when 2+ different people say "closed"). Times are Melbourne (AEDT).</p><p>Show: ';
	foreach ( array( 'new' => 'New', 'checked' => 'Checked', 'fixed' => 'Fixed', 'nochange' => 'No change needed', 'all' => 'All' ) as $k => $v ) { echo '<a href="' . esc_url( add_query_arg( 'st', $k ) ) . '"' . ( $k === $st ? ' style="font-weight:700"' : '' ) . '>' . esc_html( $v ) . '</a> | '; }
	echo '</p><table class="widefat striped"><thead><tr><th>When</th><th>Listing</th><th>Problem</th><th>Note</th><th>Owner</th><th>Status</th></tr></thead><tbody>';
	if ( ! $rows ) { echo '<tr><td colspan="6">No reports here.</td></tr>'; }
	foreach ( $rows as $r ) {
		$d = new DateTime( $r->created, new DateTimeZone( 'UTC' ) ); $d->setTimezone( $tz );
		$p = get_post( $r->post_id ); $title = $p ? $p->post_title : '(listing #' . (int) $r->post_id . ' gone)';
		$pc = $p ? get_post_meta( $r->post_id, '_rp_possibly_closed', true ) : '';
		echo '<tr><td>' . esc_html( $d->format( 'j M Y g:ia' ) ) . '</td><td>' . ( $p ? '<a href="' . esc_url( get_permalink( $p ) ) . '" target="_blank">' . esc_html( $title ) . '</a> · <a href="' . esc_url( get_edit_post_link( $p->ID ) ) . '">edit</a>' : esc_html( $title ) ) . ( $pc ? ' <strong style="color:#b32d2e">possibly closed</strong>' : '' ) . '</td><td>' . esc_html( $reasons[ $r->reason ] ?? $r->reason ) . '</td><td style="max-width:360px">' . esc_html( $r->note ) . '</td><td>' . ( ( $p && rp_is_claimed( $p->ID ) ) ? '<strong>Claimed</strong> (owner\'s details win)' : 'Not claimed' ) . '</td><td><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'rp_status' );
		echo '<input type="hidden" name="action" value="rp_status"><input type="hidden" name="id" value="' . (int) $r->id . '"><select name="st">';
		foreach ( array( 'new' => 'New', 'checked' => 'Checked', 'fixed' => 'Fixed', 'nochange' => 'No change needed' ) as $k => $v ) { echo '<option value="' . esc_attr( $k ) . '"' . selected( $r->status, $k, false ) . '>' . esc_html( $v ) . '</option>'; }
		echo '</select> <label><input type="checkbox" name="all" value="1"> all for this listing</label> <button class="button button-small">Save</button></form></td></tr>';
	}
	echo '</tbody></table><h2>Log</h2><pre style="max-height:200px;overflow:auto;background:#fff;padding:6px">' . esc_html( implode( "\n", (array) get_option( 'rp_log', array() ) ) ) . '</pre></div>';
}
