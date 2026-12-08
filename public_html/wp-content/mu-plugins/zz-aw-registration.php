<?php
/**
 * Plugin Name: AW public registration helpers (aw-registration-20261118)
 * Description: Keeps sign-up links pointing at /sign-in/, adds an account link on the tourism listing form, leaves new-user emails on for real users, and lets the nightly tester delete only +apptest-reg- throwaway subscribers.
 * Undo: /root/bk/aw-registration-20261118/UNDO.sh
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Keep WordPress new-user emails on for real registrations (standing rule). */
add_filter( 'wp_send_new_user_notification_to_admin', 'aw_reg_keep_new_user_email', 99, 2 );
add_filter( 'wp_send_new_user_notification_to_user', 'aw_reg_keep_new_user_email', 99, 2 );
function aw_reg_keep_new_user_email( $send, $user = null ) {
	if ( aw_reg_is_throwaway_user( $user ) ) {
		return false; /* nightly tester only: do not email staff or fill the inbox */
	}
	return true;
}

function aw_reg_is_throwaway_user( $user ) {
	if ( ! $user ) {
		return false;
	}
	if ( ! ( $user instanceof WP_User ) ) {
		$user = get_userdata( is_object( $user ) && isset( $user->ID ) ? $user->ID : $user );
	}
	if ( ! $user || ! $user->ID ) {
		return false;
	}
	if ( (int) $user->ID === 12 || strtolower( (string) $user->user_login ) === 'apptester' ) {
		return false;
	}
	$email = strtolower( (string) $user->user_email );
	$login = strtolower( (string) $user->user_login );
	if ( preg_match( '/\+apptest-reg-[0-9]{8}(?:-[0-9]{6})?@mail\.grokbot\.com$/', $email ) ) {
		return true;
	}
	if ( preg_match( '/^apptestreg[0-9]{8}[0-9]{6}$/', $login ) ) {
		return true;
	}
	return false;
}

/* Directorist "login/sign up Here" should go to the public sign-in page (Sign Up tab lives there). */
function aw_reg_signin_here_link( $html ) {
	$url = home_url( '/sign-in/' );
	return '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Here', 'directorist' ) . '</a>';
}
add_filter( 'atbdp_login_page_link', 'aw_reg_signin_here_link', 20 );
add_filter( 'atbdp_listing_form_login_link', 'aw_reg_signin_here_link', 20 );
add_filter(
	'atbdp_registration_page_url',
	function ( $link ) {
		return $link ? $link : home_url( '/sign-in/' );
	},
	20
);

/* Tourism form already has optional Google sign-in; add a create-account link for email sign-up. */
add_filter(
	'do_shortcode_tag',
	function ( $out, $tag ) {
		if ( $tag !== 'aw_listbiz' || is_user_logged_in() || ! is_string( $out ) ) {
			return $out;
		}
		if ( false !== stripos( $out, 'create a free account' ) ) {
			return $out;
		}
		$link = '<a href="' . esc_url( home_url( '/sign-in/' ) ) . '">create a free account</a>';
		$repl = ' or ' . $link . ' <span>(optional) to edit your listing later</span>';
		$new  = preg_replace( '/<span>\(optional\) to edit your listing later<\/span>/', $repl, $out, 1 );
		if ( $new && $new !== $out ) {
			return $new;
		}
		if ( preg_match( '/<p class="aw-own-line">/', $out ) ) {
			return preg_replace(
				'/(<p class="aw-own-line">)/',
				'$1<span class="aw-own-signup">Or ' . $link . ' (optional). </span>',
				$out,
				1
			);
		}
		return $out;
	},
	11,
	2
);

/*
 * Nightly tester: delete only a just-created +apptest-reg- subscriber.
 * Requires the secret tester header AND the worker (or local) IP, same as other tester gates.
 * Never touches apptester (ID 12) or any other account.
 */
add_action(
	'init',
	function () {
		$check = ! empty( $_REQUEST['aw_app_tester_usercheck'] );
		$del   = ! empty( $_REQUEST['aw_app_tester_deluser'] );
		if ( ! $check && ! $del ) {
			return;
		}
		if ( ! function_exists( 'aw_app_tester_request' ) || ! aw_app_tester_request() ) {
			status_header( 403 );
			header( 'Content-Type: application/json; charset=UTF-8' );
			echo wp_json_encode( array( 'ok' => false, 'error' => 'forbidden' ) );
			exit;
		}
		if ( function_exists( 'nocache_headers' ) ) {
			nocache_headers();
		}
		header( 'Content-Type: application/json; charset=UTF-8' );
		header( 'Cache-Control: no-store' );

		$email = sanitize_email( wp_unslash( $_REQUEST['email'] ?? '' ) );
		$login = sanitize_user( wp_unslash( $_REQUEST['user'] ?? '' ), true );
		$user  = null;
		if ( $email ) {
			$user = get_user_by( 'email', $email );
		}
		if ( ! $user && $login ) {
			$user = get_user_by( 'login', $login );
		}
		if ( ! $user ) {
			echo wp_json_encode( array( 'ok' => true, 'exists' => false ) );
			exit;
		}

		$roles = (array) $user->roles;
		$safe  = aw_reg_is_throwaway_user( $user )
			&& (int) $user->ID !== 12
			&& strtolower( (string) $user->user_login ) !== 'apptester'
			&& in_array( 'subscriber', $roles, true )
			&& ! array_intersect( $roles, array( 'administrator', 'editor', 'author', 'shop_manager' ) );

		if ( $check && ! $del ) {
			echo wp_json_encode(
				array(
					'ok'         => true,
					'exists'     => true,
					'safe'       => (bool) $safe,
					'id'         => (int) $user->ID,
					'roles'      => array_values( $roles ),
					'registered' => (string) $user->user_registered,
				)
			);
			exit;
		}

		if ( ! $safe ) {
			status_header( 403 );
			echo wp_json_encode( array( 'ok' => false, 'error' => 'not a throwaway subscriber' ) );
			exit;
		}
		/* Only delete very new test accounts (2 hours). */
		$reg_ts = strtotime( (string) $user->user_registered . ' UTC' );
		if ( $reg_ts && ( time() - $reg_ts ) > 2 * HOUR_IN_SECONDS ) {
			status_header( 403 );
			echo wp_json_encode( array( 'ok' => false, 'error' => 'too old' ) );
			exit;
		}
		$id = (int) $user->ID;
		if ( ! function_exists( 'wp_delete_user' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}
		if ( ! function_exists( 'wp_delete_user' ) ) {
			status_header( 500 );
			echo wp_json_encode( array( 'ok' => false, 'error' => 'wp_delete_user missing' ) );
			exit;
		}
		// No reassign: these accounts have no content, and reassigning to admin is too slow on this site.
		$result = wp_delete_user( $id );
		if ( function_exists( 'clean_user_cache' ) ) {
			clean_user_cache( $id );
		}
		wp_cache_delete( $id, 'users' );
		wp_cache_delete( $login, 'userlogins' );
		if ( $email ) {
			wp_cache_delete( $email, 'useremail' );
		}
		global $wpdb;
		$still = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->users} WHERE ID = %d", $id ) );
		if ( ! $result || $still ) {
			status_header( 500 );
			echo wp_json_encode( array( 'ok' => false, 'error' => 'delete failed', 'id' => $id ) );
			exit;
		}
		echo wp_json_encode(
			array(
				'ok'      => true,
				'deleted' => $id,
				'gone'    => true,
			)
		);
		exit;
	},
	0
);
