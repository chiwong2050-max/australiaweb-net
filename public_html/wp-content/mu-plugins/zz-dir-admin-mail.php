<?php
/**
 * Plugin Name: Directorist — no admin mail on auto-approve
 * Description: Suppress the admin "listing published" email when dir-approve / Quick Publish sets $GLOBALS['directorist_quick_publishing']. Owner "listing is live" mail is unchanged. The 8:00am Melbourne daily digest still lists approvals. Manual Publish from the listing edit screen still emails the admin. Registration emails are untouched.
 * Author: australiaweb.net ops
 * Reversible: delete this file, or run /root/bk/dir-mail-turnstile-20261125/UNDO.sh
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter(
	'directorist_notify_admin_listing_published',
	function ( $notify, $listing_id ) {
		if ( ! empty( $GLOBALS['directorist_quick_publishing'] ) ) {
			return false;
		}
		return $notify;
	},
	10,
	2
);
