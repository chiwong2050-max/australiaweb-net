<?php
/**
 * Plugin Name: ZZ Wise affiliate box (AUD Partnerize)
 * Description: Visible in-content Wise affiliate card on travel/stay/visitor sites. Allowlisted hosts. Undo: delete this file.
 * Added: 2026-11-06. Updated: 2026-11-06 (in-content placement). Backup: /root/bk/wise-aff-fix-20261106/
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Partnerize AUD campaign tracking link (Tezza). */
const ZZ_WISE_AFF_URL = 'https://wise.prf.hn/click/camref:1101l6vQ7g';

/**
 * Host allowlist — travel / stay / overseas-visitor sites only.
 * Do NOT add health, children, faith, or music sites.
 */
function zz_wise_aff_hosts() {
	return array(
		'australiaweb.net',
		'ausstay.app',
		'groopza.com',
		'localusa.app',
		'localaus.xyz',
	);
}

function zz_wise_aff_host() {
	$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	return preg_replace( '/^www\./', '', $host );
}

function zz_wise_aff_allowed() {
	return in_array( zz_wise_aff_host(), zz_wise_aff_hosts(), true );
}

function zz_wise_aff_request_path() {
	$path = (string) ( wp_parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH ) ?: '/' );
	return trim( $path, '/' );
}

/**
 * Groopza uses a custom HTML shell (gzp_page) that exits without wp_footer.
 * Show on public outing pages only.
 */
function zz_wise_aff_groopza_path_ok() {
	$p = zz_wise_aff_request_path();
	if ( $p === '' || $p === 'home' ) {
		return true;
	}
	return (bool) preg_match( '#^(find|place)(/|$)#', $p );
}

/**
 * Context: home | singular | list (search/archive/directory results)
 */
function zz_wise_aff_context() {
	if ( ! zz_wise_aff_allowed() ) {
		return '';
	}
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return '';
	}
	if ( is_feed() || is_embed() || is_preview() ) {
		return '';
	}

	$host = zz_wise_aff_host();
	if ( 'groopza.com' === $host ) {
		return zz_wise_aff_groopza_path_ok() ? 'home' : '';
	}

	if ( is_front_page() || is_home() ) {
		return 'home';
	}

	$map = array(
		'australiaweb.net' => array( 'aw_place', 'gem', 'tbiz', 'at_biz_dir', 'page' ),
		'ausstay.app'      => array( 'ast_listing', 'ast_feature', 'page' ),
		'localusa.app'     => array( 'at_biz_dir', 'lu_event', 'page' ),
		'localaus.xyz'     => array( 'at_biz_dir', 'page' ),
	);
	$types = $map[ $host ] ?? array();
	if ( $types && is_singular( $types ) ) {
		return 'singular';
	}

	// Search / archives / Directorist result pages.
	if ( is_search() || is_home() || is_category() || is_tag() || is_tax() || is_post_type_archive() ) {
		return 'list';
	}

	$path = zz_wise_aff_request_path();
	if ( preg_match( '#^(search-result|all-listings|listings|directory|biz|places|stay|find)(/|$)#', $path ) ) {
		return 'list';
	}

	return '';
}

function zz_wise_aff_should_show() {
	return (bool) zz_wise_aff_context();
}

/**
 * Copy follows Wise public partner guidelines:
 * - Disclose affiliate relationship
 * - No invented fees, rates, savings %, or coupons
 * - Soft product description only
 * See: https://wise.com/partner/guidelines
 */
function zz_wise_aff_html() {
	$url  = ZZ_WISE_AFF_URL;
	$host = zz_wise_aff_host();

	$leads = array(
		'australiaweb.net' => 'Sending money while you travel in Australia?',
		'ausstay.app'      => 'Paying for a stay from overseas?',
		'groopza.com'      => 'Splitting a trip bill across currencies?',
		'localusa.app'     => 'Visiting the US and need to send or spend abroad?',
		'localaus.xyz'     => 'Visiting Australia and need to send or spend abroad?',
	);
	$lead = $leads[ $host ] ?? 'Sending money overseas?';

	$css = '.zz-wise-aff{display:block;max-width:720px;margin:1.1em auto;padding:14px 16px;border:1px solid #e2e8f0;border-radius:12px;background:#f8fafc;font:15px/1.45 system-ui,-apple-system,Segoe UI,Roboto,sans-serif;color:#0f172a;box-sizing:border-box}'
		. '.zz-wise-aff .zz-wise-aff__label{display:inline-block;font-size:11px;letter-spacing:.04em;text-transform:uppercase;color:#64748b;margin:0 0 6px}'
		. '.zz-wise-aff p{margin:0 0 .55em}'
		. '.zz-wise-aff a.zz-wise-aff__cta{display:inline-block;margin-top:2px;padding:8px 14px;border-radius:8px;background:#9fe870;color:#163300;font-weight:700;text-decoration:none}'
		. '.zz-wise-aff a.zz-wise-aff__cta:hover{filter:brightness(.97)}'
		. '.zz-wise-aff .zz-wise-aff__note{font-size:12px;color:#64748b;margin:.55em 0 0}';

	ob_start();
	?>
<style id="zz-wise-aff-css"><?php echo $css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></style>
<aside class="zz-wise-aff" role="complementary" aria-label="Affiliate offer">
	<span class="zz-wise-aff__label">Ad / affiliate link</span>
	<p><strong><?php echo esc_html( $lead ); ?></strong> Wise lets you send and spend in many currencies with the real exchange rate. Fees are shown up front before you transfer.</p>
	<p><a class="zz-wise-aff__cta" href="<?php echo esc_url( $url ); ?>" rel="sponsored nofollow noopener" target="_blank">Try Wise</a></p>
	<p class="zz-wise-aff__note">We may earn a commission if you sign up via this link, at no extra cost to you. Product details and fees are set by Wise.</p>
</aside>
	<?php
	return (string) ob_get_clean();
}

function zz_wise_aff_wrap() {
	return '<div class="zz-wise-aff-wrap" style="padding:0 15px;box-sizing:border-box">' . zz_wise_aff_html() . '</div>';
}

/** Claim once so multiple hooks never double-print. */
function zz_wise_aff_claim() {
	static $done = false;
	if ( $done ) {
		return false;
	}
	$done = true;
	return true;
}

/**
 * Insert compact card just below hero / first section on homepages.
 */
function zz_wise_aff_inject_home( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	$box = zz_wise_aff_wrap();

	// Known hero markers per site.
	$patterns = array(
		'#(<section[^>]*class="[^"]*\b(?:awh-hero|lu-hero|as-hero|gzp-hero)\b[^"]*"[^>]*>.*?</section>)#si',
		'#(</form>)#si', // after primary search form
		'#(</section>)#si', // first section
	);
	foreach ( $patterns as $i => $re ) {
		if ( preg_match( $re, $html, $m, PREG_OFFSET_CAPTURE ) ) {
			// For </form> / </section> generic, only use first match.
			$pos = $m[0][1] + strlen( $m[0][0] );
			// Skip tiny credit paragraphs right after hero: prefer after credit+form if hero matched.
			if ( 0 === $i ) {
				$after = substr( $html, $pos, 500 );
				if ( preg_match( '#^(\s*<p[^>]*class="[^"]*credit[^"]*"[^>]*>.*?</p>)#si', $after, $cm ) ) {
					$pos += strlen( $cm[1] );
				}
				// Prefer right after the following search form when present nearby.
				$near = substr( $html, $pos, 2500 );
				if ( preg_match( '#^(.*?</form>)#si', $near, $fm ) && strlen( $fm[1] ) < 2400 ) {
					$pos += strlen( $fm[1] );
				}
			}
			return substr( $html, 0, $pos ) . $box . substr( $html, $pos );
		}
	}
	return $box . $html;
}

/**
 * the_content: home (below hero) + singular listing/place body.
 */
function zz_wise_aff_the_content( $html ) {
	if ( doing_filter( 'get_the_excerpt' ) || ! in_the_loop() || ! is_main_query() ) {
		return $html;
	}
	$ctx = zz_wise_aff_context();
	if ( 'home' === $ctx ) {
		if ( ! zz_wise_aff_claim() ) {
			return $html;
		}
		return zz_wise_aff_inject_home( $html );
	}
	if ( 'singular' === $ctx ) {
		if ( ! zz_wise_aff_claim() ) {
			return $html;
		}
		return $html . zz_wise_aff_wrap();
	}
	return $html;
}
add_filter( 'the_content', 'zz_wise_aff_the_content', 35 );

/**
 * Search / archive: after ~5 results, else above pagination / after loop.
 */
function zz_wise_aff_list_in_loop() {
	if ( 'list' !== zz_wise_aff_context() ) {
		return;
	}
	static $n = 0;
	$n++;
	if ( 5 !== $n ) {
		return;
	}
	if ( ! zz_wise_aff_claim() ) {
		return;
	}
	echo zz_wise_aff_wrap(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'the_post', 'zz_wise_aff_list_in_loop', 20 );

function zz_wise_aff_list_after_loop() {
	if ( 'list' !== zz_wise_aff_context() ) {
		return;
	}
	if ( ! zz_wise_aff_claim() ) {
		return;
	}
	echo zz_wise_aff_wrap(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'loop_end', 'zz_wise_aff_list_after_loop', 5 );
add_action( 'generate_after_loop', 'zz_wise_aff_list_after_loop', 5 );
add_action( 'generate_after_main_content', 'zz_wise_aff_list_after_loop', 5 );
add_action( 'directorist_before_listings_pagination', 'zz_wise_aff_list_after_loop', 5 );
add_action( 'directorist_after_grid_listings_loop', 'zz_wise_aff_list_after_loop', 5 );
add_action( 'directorist_after_list_listings_loop', 'zz_wise_aff_list_after_loop', 5 );

/**
 * Directorist single listings often skip the_content — print before footer / after title area.
 */
function zz_wise_aff_directorist_singular() {
	if ( 'singular' !== zz_wise_aff_context() ) {
		return;
	}
	if ( ! is_singular( 'at_biz_dir' ) ) {
		return;
	}
	if ( ! zz_wise_aff_claim() ) {
		return;
	}
	echo zz_wise_aff_wrap(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'directorist_single_listing_after_title', 'zz_wise_aff_directorist_singular', 8 );
add_action( 'directorist_after_listing_details_section', 'zz_wise_aff_directorist_singular', 8 );
add_action( 'get_footer', 'zz_wise_aff_directorist_singular', 4 );

/**
 * Last-resort footer fallback (classic themes) if nothing claimed yet.
 * Still used for edge templates; prefer in-content hooks above.
 */
function zz_wise_aff_footer_fallback() {
	if ( ! zz_wise_aff_should_show() ) {
		return;
	}
	if ( ! zz_wise_aff_claim() ) {
		return;
	}
	echo zz_wise_aff_wrap(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'get_footer', 'zz_wise_aff_footer_fallback', 20 );
add_action( 'wp_footer', 'zz_wise_aff_footer_fallback', 20 );
