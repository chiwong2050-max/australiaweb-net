<?php
/*
 * Plugin Name: Directory owner fixes (t2440, 2026-11-10)
 * 1) Contact form messages (localusa-contact lu_message, localaus/australiaweb equivalents via dof_contact_mail()) are emailed to support@<site>, Reply-To = sender. Still saved.
 * 2) Owner edits of a LIVE listing stay live (post-moderation): previous version is snapshotted in _dof_prev, listing flagged _dof_edit_review
 *    for admin review (Listings > "Owner edits to review"; row links "Mark reviewed" / "Revert to previous"). Anti-spam auto-flags still send flagged edits to pending.
 * 3) Cloudflare: listing pages tell the edge to keep them max 5 min (Cloudflare-CDN-Cache-Control; browsers/Google never see it).
 *    URL purge on publish/edit/delete runs only if /home/ausweb/.cf-purge/<host>.json exists ({"zone":"..","token":".."}, token needs Zone > Cache Purge).
 * 5) [dof_forgot] shortcode = friendly /forgot-password/ page (noindex) that emails the normal WordPress reset link; rate-limited.
 * 4) Emails: HTML <title>Directorist</title> -> site name. Registration message no longer says "check your email for confirmation".
 * Undo: delete this file (and see /root/bk/localusa-fixes-20261110/UNDO.sh).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
function dof_host() { return preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) ); }
function dof_brand() { return wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ); }
function dof_types() { return function_exists( 'cxc_types' ) && cxc_types() ? cxc_types() : array( 'at_biz_dir' ); }
function dof_clean( $s ) { return trim( str_replace( array( "\r", "\n", '<', '>' ), ' ', (string) $s ) ); }

/* ---------- 1) contact -> email ---------- */
function dof_contact_mail( $name, $email, $topic, $msg, $extra = '' ) {
	$to = apply_filters( 'dof_support_email', 'support@' . dof_host() );
	$name = dof_clean( $name ); $email = sanitize_email( $email );
	$subj = '[' . dof_brand() . '] Contact form' . ( $topic ? ': ' . dof_clean( $topic ) : '' ) . ' – ' . $name;
	$body = "New message from the " . dof_brand() . " contact form.\n\nName: $name\nEmail: $email\nTopic: " . dof_clean( $topic ) . "\n\n" . $msg . "\n\n" . $extra . "\nReply to this email to answer the sender directly.\n";
	$h = array( 'Content-Type: text/plain; charset=UTF-8' );
	if ( is_email( $email ) ) { $rn = trim( str_replace( array( '"', ',', ';', ':' ), '', $name ) ); $h[] = 'Reply-To: ' . ( $rn ? $rn . ' ' : '' ) . '<' . $email . '>'; }
	$ok = wp_mail( $to, $subj, $body, $h );
	/* support@ already forwards to the site admin; do not send a second copy. */
	if ( is_email( $email ) ) {
		wp_mail( $email, 'We have received your message on ' . dof_brand(),
			"Thanks for contacting " . dof_brand() . ".\n\nWe have received your message and usually reply within 1–3 days.\n\nYou do not need to reply to this message.\n" );
	}
	return $ok;
}
add_action( 'wp_insert_post', function ( $id, $p, $update ) {
	if ( $update || 'lu_message' !== $p->post_type ) { return; }
	if ( ! doing_action( 'admin_post_luc_send' ) && ! doing_action( 'admin_post_nopriv_luc_send' ) ) { return; }
	$msg = sanitize_textarea_field( wp_unslash( $_POST['luc_msg'] ?? '' ) ); // phpcs:ignore
	dof_contact_mail( wp_unslash( $_POST['luc_name'] ?? '' ), wp_unslash( $_POST['luc_email'] ?? '' ), sanitize_key( $_POST['luc_topic'] ?? '' ), $msg, 'Saved in wp-admin > Messages: ' . admin_url( 'post.php?post=' . (int) $id . '&action=edit' ) . "\n" ); // phpcs:ignore
}, 20, 3 );

/* ---------- 2) owner edits stay live ---------- */
function dof_skip_meta( $k ) { return in_array( $k, array( '_edit_lock', '_edit_last', '_atbdp_post_views_count', '_lu_thin', '_dof_prev', '_dof_edit_review', '_laas_flags', '_laas_ip' ), true ) || 0 === strpos( $k, '_oembed' ); }
function dof_snapshot( $id ) {
	if ( get_post_meta( $id, '_dof_prev', true ) ) { return; } // keep the last REVIEWED version if several edits arrive
	$p = get_post( $id ); if ( ! $p ) { return; }
	$meta = array();
	foreach ( get_post_meta( $id ) as $k => $vals ) { if ( ! dof_skip_meta( $k ) ) { $meta[ $k ] = array_map( 'maybe_unserialize', $vals ); } }
	$terms = array();
	foreach ( get_object_taxonomies( $p->post_type ) as $tx ) { $t = wp_get_object_terms( $id, $tx, array( 'fields' => 'ids' ) ); if ( ! is_wp_error( $t ) ) { $terms[ $tx ] = $t; } }
	update_post_meta( $id, '_dof_prev', wp_slash( wp_json_encode( array( 't' => time(), 'title' => $p->post_title, 'content' => $p->post_content, 'excerpt' => $p->post_excerpt, 'thumb' => get_post_thumbnail_id( $id ), 'meta' => $meta, 'terms' => $terms ) ) ) );
}
add_filter( 'wp_insert_post_data', function ( $d, $a ) {
	if ( empty( $a['ID'] ) || ! is_user_logged_in() || current_user_can( 'edit_others_posts' ) ) { return $d; }
	if ( ! in_array( $d['post_type'], dof_types(), true ) ) { return $d; }
	$id = (int) $a['ID'];
	if ( 'publish' === get_post_status( $id ) && 'pending' === $d['post_status'] && 'publish' === ( $a['post_status'] ?? '' ) && ! dof_risky( $d ) ) {
		dof_snapshot( $id );
		update_post_meta( $id, '_dof_edit_review', time() );
		$d['post_status'] = 'publish'; // undo zz-catx-claimx "owner edits go to pending"
	}
	return $d;
}, 100, 2 );
/* Edits that look like junk keep going to review (pending), as before. */
function dof_risky( $d ) {
	$text = strtolower( wp_strip_all_tags( ( $d['post_title'] ?? '' ) . ' ' . ( $d['post_content'] ?? '' ) . ' ' . ( $d['post_excerpt'] ?? '' ) ) );
	$kw = function_exists( 'luas_banned_keywords' ) ? luas_banned_keywords() : array( 'casino', 'gambling', 'betting', 'pokies', 'crypto', 'bitcoin', 'forex', 'loan', 'payday', 'adult', 'xxx', 'escort', 'onlyfans', 'viagra', 'porn', 'sex', 'nude', 'dating', 'hookup', 'weight loss pills', 'make money', 'get rich' );
	foreach ( (array) apply_filters( 'dof_banned_keywords', $kw ) as $w ) { if ( $w && preg_match( '/\b' . preg_quote( strtolower( $w ), '/' ) . '\b/u', $text ) ) { return true; } }
	return preg_match_all( '#https?://|www\.#i', (string) ( $d['post_content'] ?? '' ) ) > 3;
}
/* Owner-facing wording */
add_filter( 'directorist_ajax_listing_submission_response', function ( $r ) {
	if ( ! empty( $r['edited_listing'] ) && ! empty( $r['id'] ) && 'publish' === get_post_status( $r['id'] ) && get_post_meta( $r['id'], '_dof_edit_review', true ) ) {
		$r['success_msg'] = __( 'Saved! Your changes are live now. Our team may check them later.', 'dof' );
	}
	return $r;
}, 99 );
add_filter( 'gettext_directorist', function ( $tr, $txt ) {
	if ( 'Congratulations! Your listing has been approved/published. Now it is publicly available.' === $txt ) {
		$id = get_the_ID();
		if ( $id && (int) get_post_meta( $id, '_dof_edit_review', true ) > time() - DAY_IN_SECONDS ) { return 'Thanks! Your changes are saved and your listing is live. Our team may check the changes later.'; }
	}
	if ( 'Registration completed. Please check your email for confirmation. You will be redirected...' === $txt ) { return 'Registration completed! You can sign in now. Redirecting...'; }
	return $tr;
}, 10, 2 );
/* Admin: review list + actions */
add_action( 'admin_init', function () {
	foreach ( dof_types() as $pt ) {
		add_filter( 'views_edit-' . $pt, function ( $v ) use ( $pt ) {
			global $wpdb; $n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID=m.post_id AND p.post_type=%s WHERE m.meta_key='_dof_edit_review'", $pt ) );
			$v['dof_review'] = '<a href="' . esc_url( admin_url( 'edit.php?post_type=' . $pt . '&dof_review=1' ) ) . '"' . ( ! empty( $_GET['dof_review'] ) ? ' class="current"' : '' ) . '>Owner edits to review <span class="count">(' . $n . ')</span></a>'; // phpcs:ignore
			return $v;
		} );
	}
} );
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && ! empty( $_GET['dof_review'] ) ) { $q->set( 'meta_key', '_dof_edit_review' ); $q->set( 'post_status', 'any' ); } // phpcs:ignore
} );
add_filter( 'post_row_actions', function ( $acts, $p ) {
	if ( ! current_user_can( 'edit_others_posts' ) || ! get_post_meta( $p->ID, '_dof_edit_review', true ) ) { return $acts; }
	$u = function ( $do ) use ( $p ) { return wp_nonce_url( admin_url( 'admin-post.php?action=dof_review&do=' . $do . '&id=' . $p->ID ), 'dof_review_' . $p->ID ); };
	$acts['dof_ok'] = '<a href="' . esc_url( $u( 'ok' ) ) . '">Owner edit OK</a>';
	if ( get_post_meta( $p->ID, '_dof_prev', true ) ) { $acts['dof_revert'] = '<a href="' . esc_url( $u( 'revert' ) ) . '" onclick="return confirm(\'Put back the version from before the owner edit?\')">Revert owner edit</a>'; }
	return $acts;
}, 10, 2 );
function dof_revert( $id ) {
	$s = json_decode( (string) get_post_meta( $id, '_dof_prev', true ), true ); if ( ! $s ) { return false; }
	wp_update_post( array( 'ID' => $id, 'post_title' => $s['title'], 'post_content' => $s['content'], 'post_excerpt' => $s['excerpt'] ) );
	foreach ( get_post_meta( $id ) as $k => $v ) { if ( ! dof_skip_meta( $k ) && ! isset( $s['meta'][ $k ] ) && 0 === strpos( $k, '_' ) ) { delete_post_meta( $id, $k ); } }
	foreach ( (array) $s['meta'] as $k => $vals ) { delete_post_meta( $id, $k ); foreach ( (array) $vals as $v ) { add_post_meta( $id, $k, wp_slash( $v ) ); } }
	foreach ( (array) $s['terms'] as $tx => $ids ) { wp_set_object_terms( $id, array_map( 'intval', $ids ), $tx ); }
	if ( ! empty( $s['thumb'] ) ) { set_post_thumbnail( $id, (int) $s['thumb'] ); }
	delete_post_meta( $id, '_dof_prev' ); delete_post_meta( $id, '_dof_edit_review' );
	return true;
}
add_action( 'admin_post_dof_review', function () {
	$id = (int) ( $_GET['id'] ?? 0 ); check_admin_referer( 'dof_review_' . $id ); // phpcs:ignore
	if ( ! current_user_can( 'edit_others_posts' ) ) { wp_die( 'Not allowed', 403 ); }
	if ( 'revert' === ( $_GET['do'] ?? '' ) ) { dof_revert( $id ); } else { delete_post_meta( $id, '_dof_prev' ); delete_post_meta( $id, '_dof_edit_review' ); } // phpcs:ignore
	wp_safe_redirect( wp_get_referer() ?: admin_url( 'edit.php?post_type=' . get_post_type( $id ) ) ); exit;
} );

/* ---------- 3) Cloudflare edge TTL + optional purge ---------- */
add_action( 'template_redirect', function () {
	if ( ! is_user_logged_in() && is_singular( dof_types() ) && ! headers_sent() ) { header( 'Cloudflare-CDN-Cache-Control: max-age=300' ); }
}, 1 );
$GLOBALS['dof_purge'] = array();
function dof_queue_purge( $id ) {
	$p = get_post( $id ); if ( ! $p || ! in_array( $p->post_type, dof_types(), true ) ) { return; }
	$l = get_permalink( $p ); if ( 'publish' !== $p->post_status ) { $c = clone $p; $c->post_status = 'publish'; $c->post_name = $c->post_name ? preg_replace( '/__trashed$/', '', $c->post_name ) : sanitize_title( $c->post_title ); $l = get_permalink( $c ); }
	if ( $l ) { $GLOBALS['dof_purge'][ $l ] = 1; }
}
add_action( 'transition_post_status', function ( $n, $o, $p ) { if ( $n !== $o || 'publish' === $n ) { dof_queue_purge( $p->ID ); } }, 10, 3 );
add_action( 'save_post', function ( $id ) { dof_queue_purge( $id ); } );
add_action( 'before_delete_post', function ( $id ) { dof_queue_purge( $id ); } );
add_action( 'shutdown', function () {
	if ( empty( $GLOBALS['dof_purge'] ) ) { return; }
	$f = '/home/ausweb/.cf-purge/' . dof_host() . '.json'; if ( ! is_readable( $f ) ) { return; }
	$c = json_decode( (string) file_get_contents( $f ), true ); if ( empty( $c['zone'] ) || empty( $c['token'] ) ) { return; }
	wp_remote_post( 'https://api.cloudflare.com/client/v4/zones/' . rawurlencode( $c['zone'] ) . '/purge_cache', array( 'timeout' => 5, 'blocking' => false, 'headers' => array( 'Authorization' => 'Bearer ' . $c['token'], 'Content-Type' => 'application/json' ), 'body' => wp_json_encode( array( 'files' => array_slice( array_keys( $GLOBALS['dof_purge'] ), 0, 30 ) ) ) ) );
} );

/* ---------- 4) email title ---------- */
add_filter( 'wp_mail', function ( $a ) {
	if ( isset( $a['message'] ) && is_string( $a['message'] ) && false !== strpos( $a['message'], '<title>Directorist</title>' ) ) { $a['message'] = str_replace( '<title>Directorist</title>', '<title>' . esc_html( dof_brand() ) . '</title>', $a['message'] ); }
	return $a;
} );

/* ---------- 5) friendly forgot-password page ---------- */
add_shortcode( 'dof_forgot', function () {
	if ( is_user_logged_in() ) { return '<p>You are signed in. <a href="' . esc_url( home_url( '/dashboard/' ) ) . '">Go to your dashboard</a>.</p>'; }
	$out = ''; $done = false;
	if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['dof_fp'] ) ) { // phpcs:ignore
		$ip = md5( (string) ( $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '' ) ); $k = 'dof_fp_' . $ip; $n = (int) get_transient( $k );
		$t = (int) ( $_POST['dof_t'] ?? 0 ); // phpcs:ignore
		if ( ! empty( $_POST['dof_hp'] ) || $t > time() - 3 ) { $out .= '<p class="dof-err" style="color:#a33">Sorry, please try again.</p>'; } // phpcs:ignore
		elseif ( $n >= 5 ) { $out .= '<p class="dof-err" style="color:#a33">Too many requests. Please try again in an hour.</p>'; }
		else {
			set_transient( $k, $n + 1, HOUR_IN_SECONDS );
			$login = sanitize_text_field( wp_unslash( $_POST['user_login'] ?? '' ) ); // phpcs:ignore
			if ( $login && function_exists( 'retrieve_password' ) ) { retrieve_password( $login ); }
			$done = true;
			$out .= '<p class="dof-ok" style="background:#e8f6ec;padding:12px;border-radius:8px">If that email address or username has an account here, we have emailed a link to set a new password. It can take a few minutes; please check your spam folder too.</p>';
		}
	}
	if ( ! $done ) {
		$out .= '<p>Enter the email address (or username) you signed up with. We will email you a link to set a new password.</p>'
			. '<form method="post" style="max-width:420px"><p><label for="dof_login">Email or username</label><br><input type="text" id="dof_login" name="user_login" required autocomplete="username" style="width:100%;padding:10px;font-size:16px"></p>'
			. '<p style="position:absolute;left:-9999px" aria-hidden="true"><label>Leave empty<input type="text" name="dof_hp" tabindex="-1" autocomplete="off"></label></p>'
			. '<input type="hidden" name="dof_t" value="' . time() . '">' . '<input type="hidden" name="dof_fp" value="1">'
			. '<p><button type="submit" style="padding:10px 18px;font-size:16px">Email me a reset link</button></p></form>';
	}
	return $out . '<p><a href="' . esc_url( home_url( '/sign-in/' ) ) . '">Back to sign in</a></p>';
} );
add_filter( 'wp_robots', function ( $r ) { if ( is_page( 'forgot-password' ) ) { $r['noindex'] = true; $r['follow'] = true; unset( $r['index'] ); } return $r; } );
add_action( 'template_redirect', function () { if ( is_page( 'forgot-password' ) ) { nocache_headers(); } }, 0 );

/* ---------- 6) Directorist builds a password-reset key for EVERY email it sends to a user (==CONFIRM_EMAIL_ADDRESS_URL== placeholders),
   which silently invalidates any reset link the user requested earlier. Keep a still-valid pending reset key in that case. ---------- */
add_filter( 'wp_pre_insert_user_data', function ( $data, $update, $user_id ) {
	if ( ! $update || ! $user_id || ! isset( $data['user_activation_key'] ) ) { return $data; }
	$in = false; foreach ( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 25 ) as $f ) { if ( isset( $f['function'] ) && 'replace_in_content' === $f['function'] ) { $in = true; break; } }
	if ( ! $in ) { return $data; }
	$old = (string) get_userdata( $user_id )->user_activation_key;
	if ( $old && false !== strpos( $old, ':' ) && (int) strtok( $old, ':' ) > time() - DAY_IN_SECONDS ) { $data['user_activation_key'] = $old; }
	return $data;
}, 10, 3 );

/* ---------- 7) [dof_contact] simple support form for sites without one: emails support@<site> (Reply-To sender) and keeps a copy in wp-admin > Support messages ---------- */
add_action( 'init', function () {
	if ( post_type_exists( 'lu_message' ) ) { return; } // LocalUSA has its own (localusa-contact)
	register_post_type( 'dof_message', array( 'label' => 'Support messages', 'public' => false, 'show_ui' => true, 'show_in_menu' => true, 'menu_icon' => 'dashicons-email-alt', 'supports' => array( 'title', 'editor' ), 'capability_type' => 'post', 'capabilities' => array( 'create_posts' => 'do_not_allow' ), 'map_meta_cap' => true ) );
} );
add_shortcode( 'dof_contact', function () {
	$topics = array( 'general' => 'General question', 'listing' => 'My listing', 'correction' => 'Wrong or missing information', 'other' => 'Something else' );
	if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['dof_c'] ) ) { // phpcs:ignore
		$ip = md5( (string) ( $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '' ) ); $k = 'dof_c_' . $ip; $n = (int) get_transient( $k );
		$name = sanitize_text_field( wp_unslash( $_POST['c_name'] ?? '' ) ); $email = sanitize_email( wp_unslash( $_POST['c_email'] ?? '' ) ); // phpcs:ignore
		$topic = sanitize_key( $_POST['c_topic'] ?? 'general' ); $topic = isset( $topics[ $topic ] ) ? $topic : 'general'; // phpcs:ignore
		$msg = sanitize_textarea_field( wp_unslash( $_POST['c_msg'] ?? '' ) ); $t = (int) ( $_POST['c_t'] ?? 0 ); // phpcs:ignore
		$bad = ! empty( $_POST['c_hp'] ) || $t > time() - 4 || ! $name || ! is_email( $email ) || mb_strlen( $msg ) < 5 || preg_match_all( '#https?://#i', $msg ) > 3; // phpcs:ignore
		if ( $bad || $n >= 5 ) { $err = $n >= 5 ? 'Too many messages from your connection. Please try again in an hour.' : 'Sorry, please check the form and try again.'; }
		else {
			set_transient( $k, $n + 1, HOUR_IN_SECONDS );
			$id = wp_insert_post( array( 'post_type' => 'dof_message', 'post_status' => 'private', 'post_title' => '[' . $topic . '] ' . $name . ' <' . $email . '>', 'post_content' => $msg ) );
			dof_contact_mail( $name, $email, $topics[ $topic ], $msg, $id ? 'Saved in wp-admin > Support messages: ' . admin_url( 'post.php?post=' . (int) $id . '&action=edit' ) . "\n" : '' );
			return '<p class="dof-ok" style="background:#e8f6ec;padding:12px;border-radius:8px">Thanks! Your message has been received. We usually reply within 1–3 days.</p>';
		}
	}
	$o = '';
	foreach ( $topics as $k2 => $v ) { $o .= '<option value="' . esc_attr( $k2 ) . '">' . esc_html( $v ) . '</option>'; }
	return ( isset( $err ) ? '<p style="color:#a33">' . esc_html( $err ) . '</p>' : '' )
		. '<form method="post" style="max-width:560px"><input type="hidden" name="dof_c" value="1"><input type="hidden" name="c_t" value="' . time() . '">'
		. '<p style="position:absolute;left:-9999px" aria-hidden="true"><label>Leave empty<input type="text" name="c_hp" tabindex="-1" autocomplete="off"></label></p>'
		. '<p><label>Your name *<br><input type="text" name="c_name" maxlength="100" required style="width:100%;padding:10px"></label></p>'
		. '<p><label>Email *<br><input type="email" name="c_email" maxlength="150" required style="width:100%;padding:10px"></label></p>'
		. '<p><label>Topic<br><select name="c_topic" style="width:100%;padding:10px">' . $o . '</select></label></p>'
		. '<p><label>Message *<br><textarea name="c_msg" rows="6" maxlength="3000" required style="width:100%;padding:10px"></textarea></label></p>'
		. '<p><button type="submit" style="padding:10px 18px;font-size:16px">Send message</button></p></form>';
} );
add_action( 'template_redirect', function () { if ( is_page( 'contact' ) && 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { nocache_headers(); } }, 0 ); // phpcs:ignore
