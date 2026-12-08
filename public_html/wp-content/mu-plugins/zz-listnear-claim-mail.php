<?php
/**
 * Plugin Name: ListNear line on owner/claim emails
 * Description: Appends the approved ListNear one-liner to claimant/owner confirmation emails only. Does not send mail by itself.
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'wp_mail',
	static function ( $atts ) {
		if ( ! is_array( $atts ) ) {
			return $atts;
		}

		$subj = isset( $atts['subject'] ) ? (string) $atts['subject'] : '';
		$body = isset( $atts['message'] ) ? (string) $atts['message'] : '';
		if ( $subj === '' && $body === '' ) {
			return $atts;
		}

		$hay = $subj . "\n" . $body;

		// Admin / review notices, contact forms, password mail: leave untouched.
		if ( preg_match( '/new listing claim|waiting for review|password reset|reset your password|password recovery|\bcontact form\b|lost password/i', $hay ) ) {
			return $atts;
		}
		if ( preg_match( '/A new claim is waiting for review/i', $body ) ) {
			return $atts;
		}

		$is_owner = false;
		if ( stripos( $body, 'Your code to claim' ) !== false || preg_match( '/is your .+ listing code/i', $subj ) ) {
			$is_owner = true;
		}
		if ( stripos( $body, 'Thanks for claiming' ) !== false && stripos( $subj, 'We received your claim for' ) !== false ) {
			$is_owner = true;
		}
		if ( stripos( $subj, 'Manage your Australia Web listing' ) !== false || stripos( $body, 'Want to edit it later or add more listings' ) !== false ) {
			$is_owner = true;
		}

		if ( ! $is_owner ) {
			return $atts;
		}

		// Idempotent if a previous filter or body already mentions ListNear.
		if ( stripos( $body, 'listnear.app' ) !== false ) {
			return $atts;
		}

		$host = '';
		if ( function_exists( 'home_url' ) ) {
			$host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
		}

		$us = ( $host === 'localusa.app' || $host === 'www.localusa.app' || substr( $host, -12 ) === 'localusa.app' );
		$line = $us
			? 'You can also post a free classified for your business on ListNear — buy, sell or post a free ad near you: https://listnear.app/post/?country=us'
			: 'You can also post a free classified for your business on ListNear — buy, sell or post a free ad near you: https://au.listnear.app/post/?country=au';

		$atts['message'] = rtrim( $body ) . "\n\n" . $line . "\n";
		return $atts;
	},
	20
);
