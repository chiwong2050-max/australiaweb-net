<?php
/**
 * Plugin Name: Amazon helpful products (host-map)
 * Description: Tasteful "Helpful products" Amazon search-link block. Store/tag is chosen per visitor in JS (cached HTML stays the same). Does not change AdSense.
 * Added: 2026-11-15. Mid-content placement 2026-11-15. Undo: /root/bk/amazon-move2-20261115/UNDO.sh
 *
 * Reuse: add host => product labels in zz_amazon_products(), set au_tag in
 * zz_amazon_config() when the Amazon Australia ID is ready, copy this file
 * into that site's wp-content/mu-plugins/ (and the worker copy if it has one),
 * then purge that site's caches.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** US + AU store/tag. AU ID (freeappau-22) set 2026-11-15. */
function zz_amazon_config() {
	return array(
		'us_host' => 'www.amazon.com',
		'us_tag'  => 'freeapps2050-20',
		'au_host' => 'www.amazon.com.au',
		'au_tag'  => 'freeappau-22',
	);
}

/**
 * Host => list of [label, search term]. Search terms only; never ASINs or prices.
 * Only hosts in this map get a block.
 */
function zz_amazon_products() {
	$travel = array(
		array( 'Travel essentials', 'travel essentials' ),
		array( 'Portable charger', 'portable charger' ),
		array( 'Travel guide books', 'travel guide books' ),
		array( 'Packing cubes', 'packing cubes' ),
		array( 'Travel adapter', 'travel adapter' ),
	);
	$therapy = array(
		array( 'Massage oil', 'massage oil' ),
		array( 'Foam roller', 'foam roller' ),
		array( 'Massage gun', 'massage gun' ),
		array( 'Yoga mat', 'yoga mat' ),
		array( 'Meditation cushion', 'meditation cushion' ),
	);
	$audio = array(
		array( 'Headphones', 'headphones' ),
		array( 'Bluetooth speaker', 'bluetooth speaker' ),
		array( 'Wireless earbuds', 'wireless earbuds' ),
		array( 'Sleep headphones', 'sleep headphones' ),
		array( 'Headphone case', 'headphone case' ),
	);
	$stay = array(
		array( 'Travel essentials', 'travel essentials' ),
		array( 'Packing cubes', 'packing cubes' ),
		array( 'Travel pillow', 'travel pillow' ),
		array( 'Portable charger', 'portable charger' ),
		array( 'Toiletry bag', 'toiletry bag' ),
	);
	return array(
		'localusa.app'          => $travel,
		'therapies.place'       => $therapy,
		'listenaudio.app'       => $audio,
		'australiaweb.net'      => $travel,
		'ausstay.app'           => $stay,
		'localaus.xyz'          => $travel,
		'massagetherapy.place'  => $therapy,
		'reiki.cn'               => array(
			array( 'Meditation cushion', 'meditation cushion' ),
			array( 'Essential oils', 'essential oils' ),
			array( 'Yoga mat', 'yoga mat' ),
			array( 'Singing bowl', 'singing bowl' ),
			array( 'Eye pillow', 'eye pillow' ),
		),
		'beautytherapy.app'     => array(
			array( 'Facial cleanser', 'facial cleanser' ),
			array( 'Makeup brush set', 'makeup brush set' ),
			array( 'Silk pillowcase', 'silk pillowcase' ),
			array( 'Body lotion', 'body lotion' ),
			array( 'Headband', 'spa headband' ),
		),
		'openchildcare.org'     => array(
			array( 'White noise machine', 'white noise machine' ),
			array( 'Baby monitor', 'baby monitor' ),
			array( 'Blackout curtains', 'blackout curtains' ),
			array( 'Swaddle', 'baby swaddle' ),
			array( 'Muslin blankets', 'muslin baby blankets' ),
			array( 'Baby gate', 'baby gate' ),
		),
		'aussieplatform.app'    => array(
			array( 'Tool set', 'tool set' ),
			array( 'Cordless drill', 'cordless drill' ),
			array( 'Safety gear', 'safety gear' ),
			array( 'Work gloves', 'work gloves' ),
			array( 'Toolbox', 'toolbox' ),
		),
		'radios.place'          => $audio,
		'mentalhealthmusic.app' => $audio,
		'roadbreakmap.com'      => array(
			array( 'Road trip essentials', 'road trip essentials' ),
			array( 'Car phone mount', 'car phone mount' ),
			array( 'Portable charger', 'portable charger' ),
			array( 'Cooler bag', 'cooler bag' ),
			array( 'First aid kit', 'car first aid kit' ),
		),
		'aussiebbq.app'         => array(
			array( 'BBQ tools', 'BBQ tool set' ),
			array( 'Grill tongs', 'grill tongs' ),
			array( 'Meat thermometer', 'meat thermometer' ),
			array( 'Grill cover', 'grill cover' ),
			array( 'Charcoal chimney', 'charcoal chimney starter' ),
		),
		'meow.community'        => array(
			array( 'Cat toys', 'cat toys' ),
			array( 'Cat tree', 'cat tree' ),
			array( 'Litter box', 'litter box' ),
			array( 'Cat carrier', 'cat carrier' ),
			array( 'Scratching post', 'scratching post' ),
		),
		'educonnect.study'      => array(
			array( 'Desk lamp', 'desk lamp' ),
			array( 'Notebooks', 'notebooks' ),
			array( 'Backpack', 'backpack' ),
			array( 'Highlighters', 'highlighter pens' ),
			array( 'Study planner', 'study planner' ),
		),
		'groopza.com'           => array(
			array( 'Picnic blanket', 'picnic blanket' ),
			array( 'Cooler bag', 'cooler bag' ),
			array( 'Portable charger', 'portable charger' ),
			array( 'Reusable water bottle', 'reusable water bottle' ),
			array( 'Portable speaker', 'portable bluetooth speaker' ),
		),
		'volo.social'           => $travel,
		'web-sites.cn'          => $travel,
		'aussietv.app'          => array(
			array( 'HDMI cable', 'hdmi cable' ),
			array( 'Indoor TV antenna', 'indoor tv antenna' ),
			array( 'Soundbar', 'soundbar' ),
			array( 'Wireless headphones', 'wireless headphones' ),
			array( 'Streaming device', 'streaming media player' ),
		),
	);
}

function zz_amazon_host() {
	$host = strtolower( (string) ( $_SERVER['HTTP_HOST'] ?? '' ) );
	$host = preg_replace( '/:\d+$/', '', $host );
	$host = preg_replace( '/^www\./', '', $host );
	return $host;
}

function zz_amazon_items() {
	$map  = zz_amazon_products();
	$host = zz_amazon_host();
	$items = $map[ $host ] ?? null;
	return is_array( $items ) && $items ? $items : array();
}

/** CF-IPCountry when the request reaches origin; XX/T1 treated as unknown. */
function zz_amazon_country_header() {
	$cc = strtoupper( (string) ( $_SERVER['HTTP_CF_IPCOUNTRY'] ?? '' ) );
	if ( ! preg_match( '/^[A-Z]{2}$/', $cc ) || $cc === 'XX' || $cc === 'T1' ) {
		return '';
	}
	return $cc;
}

function zz_amazon_geoip_fallback( $ip ) {
	if ( ! is_string( $ip ) || $ip === '' ) {
		return '';
	}
	if ( function_exists( 'filter_var' ) && ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
		return '';
	}
	if ( function_exists( 'geoip_country_code_by_name' ) ) {
		$cc = @geoip_country_code_by_name( $ip );
		if ( is_string( $cc ) && preg_match( '/^[A-Z]{2}$/', strtoupper( $cc ) ) ) {
			return strtoupper( $cc );
		}
	}
	return '';
}

function zz_amazon_is_geo_request() {
	$uri  = (string) ( $_SERVER['REQUEST_URI'] ?? '' );
	$path = (string) parse_url( $uri, PHP_URL_PATH );
	$path = rtrim( $path, '/' );
	if ( $path === '/zz-amz-geo.json' ) {
		return true;
	}
	$qs = array();
	parse_str( (string) parse_url( $uri, PHP_URL_QUERY ), $qs );
	return ! empty( $qs['zz_amz_geo'] );
}

// Tiny uncached country endpoint (fallback when /cdn-cgi/trace is unavailable).
// Must run before page-cache mu-plugins, so this file is named 000-a-amazon.php.
if ( zz_amazon_is_geo_request() ) {
	header( 'Content-Type: application/json; charset=UTF-8' );
	header( 'Cache-Control: private, no-store, no-cache, must-revalidate' );
	header( 'CDN-Cache-Control: no-store' );
	header( 'Cloudflare-CDN-Cache-Control: no-store' );
	$cc = zz_amazon_country_header();
	if ( $cc === '' ) {
		$ip = (string) ( $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '' );
		$cc = zz_amazon_geoip_fallback( $ip );
	}
	echo wp_json_encode( array( 'c' => $cc ) );
	exit;
}

function zz_amazon_skip() {
	if ( ! zz_amazon_items() ) {
		return true;
	}
	if ( PHP_SAPI === 'cli' || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return true;
	}
	if ( defined( 'WP_ADMIN' ) && WP_ADMIN ) {
		return true;
	}
	$uri  = (string) ( $_SERVER['REQUEST_URI'] ?? '' );
	$path = (string) parse_url( $uri, PHP_URL_PATH );
	if ( preg_match( '#^/wp-admin(/|$)#', $path ) || preg_match( '#^/wp-login\.php#', $path ) ) {
		return true;
	}
	if ( false !== strpos( $uri, 'admin-ajax.php' ) || false !== strpos( $uri, '/wp-json/' ) || false !== strpos( $uri, '/wp-cron.php' ) ) {
		return true;
	}
	if ( ! empty( $_SERVER['HTTP_X_REQUESTED_WITH'] ) ) {
		return true;
	}
	return false;
}

function zz_amazon_ui_lang() {
	$path = zz_amazon_request_path();
	if ( preg_match( '#^/(zh|es|ru)(/|$)#i', $path, $m ) ) {
		return strtolower( $m[1] );
	}
	return 'en';
}

function zz_amazon_ui_strings() {
	$s = array(
		'title' => 'Helpful products',
		'note'  => 'As an Amazon Associate I earn from qualifying purchases.',
	);
	$map = array(
		'zh' => array(
			'title' => '推荐产品',
			'note'  => '作为亚马逊联盟（Amazon Associates）成员，我会从符合条件的购买中获得佣金。',
		),
		'es' => array(
			'title' => 'Productos útiles',
			'note'  => 'Como asociado de Amazon, obtengo comisiones por las compras que cumplen los requisitos.',
		),
		'ru' => array(
			'title' => 'Полезные товары',
			'note'  => 'Как участник Amazon Associates я получаю комиссию с соответствующих покупок.',
		),
	);
	$lang = zz_amazon_ui_lang();
	if ( isset( $map[ $lang ] ) ) {
		$s = array_merge( $s, $map[ $lang ] );
	}
	return $s;
}

function zz_amazon_block() {
	$items = zz_amazon_items();
	$cfg   = zz_amazon_config();
	if ( ! $items || empty( $cfg['us_tag'] ) ) {
		return '';
	}
	$payload = array(
		'us_host' => $cfg['us_host'],
		'us_tag'  => $cfg['us_tag'],
		'au_host' => $cfg['au_host'],
		'au_tag'  => $cfg['au_tag'],
		'items'   => $items,
	);
	$json = wp_json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	if ( ! is_string( $json ) || $json === '' ) {
		return '';
	}
	$ui  = zz_amazon_ui_strings();
	$css = '.zz-amz-help{display:block;max-width:720px;margin:1.25em auto 1.5em;padding:14px 16px 12px;border:1px solid #e5e7eb;border-radius:12px;background:#fafafa;color:#1f2937;font:15px/1.45 system-ui,-apple-system,Segoe UI,Roboto,sans-serif;box-sizing:border-box}'
		. '.zz-amz-help[hidden]{display:none!important}'
		. '.zz-amz-help-wrap,.zz-aff-slot{display:block;width:100%;max-width:100%!important;box-sizing:border-box;grid-column:1/-1;flex:0 0 100%!important;list-style:none;margin:0.75em 0;padding:0}'
		. '.zz-aff-pane[hidden]{display:none!important}'
		. '.zz-amz-help h2{margin:0 0 8px;font-size:1.05rem;font-weight:650}'
		. '.zz-amz-help ul{margin:0;padding:0 0 0 1.15em}'
		. '.zz-amz-help li{margin:.2em 0}'
		. '.zz-amz-help a{color:#1d4ed8;text-decoration:underline}'
		. '.zz-amz-help a:hover{color:#1e40af}'
		. '.zz-amz-help .zz-amz-help__note{margin:10px 0 0;font-size:12px;color:#6b7280}';
	$js = '(function(){var el=document.getElementById("zz-amz-help");if(!el)return;var cfg;try{cfg=JSON.parse(el.getAttribute("data-cfg")||"{}")}catch(e){el.hidden=false;return}'
		. 'function apply(cc){cc=(cc||"").toUpperCase();var host=cfg.us_host,tag=cfg.us_tag||"";'
		. 'if(cc==="AU"&&cfg.au_host&&cfg.au_tag){host=cfg.au_host;tag=cfg.au_tag}'
		. 'if(!host||!tag||!cfg.items||!cfg.items.length){el.hidden=false;return}'
		. 'var ul=el.querySelector("ul");if(!ul){el.hidden=false;return}'
		. 'ul.innerHTML="";'
		. 'for(var i=0;i<cfg.items.length;i++){var label=cfg.items[i][0],term=cfg.items[i][1];if(!label||!term)continue;'
		. 'var href="https://"+host+"/s?k="+encodeURIComponent(term).replace(/%20/g,"+")+"&tag="+encodeURIComponent(tag);'
		. 'var li=document.createElement("li"),a=document.createElement("a");a.href=href;a.rel="sponsored nofollow noopener";a.target="_blank";a.textContent=label;li.appendChild(a);ul.appendChild(li)}'
		. 'el.hidden=false}'
		. 'function fromTrace(t){var m=/(?:^|[\\n\\r])loc=([A-Za-z]{2})/.exec(t||"");return m?m[1].toUpperCase():""}'
		. 'function fromJson(j){return j&&j.c?String(j.c).toUpperCase():""}'
		. 'function fallback(){fetch("/zz-amz-geo.json",{credentials:"omit",cache:"no-store",headers:{Accept:"application/json"}}).then(function(r){return r.ok?r.json():Promise.reject()}).then(function(j){apply(fromJson(j)||"US")}).catch(function(){apply("US")})}'
		. 'fetch("/cdn-cgi/trace",{credentials:"omit",cache:"no-store"}).then(function(r){return r.ok?r.text():Promise.reject()}).then(function(t){var c=fromTrace(t);if(c)apply(c);else fallback()}).catch(fallback)})();';

	$lis = '';
	foreach ( $items as $it ) {
		if ( empty( $it[0] ) || empty( $it[1] ) ) {
			continue;
		}
		$href = 'https://' . $cfg['us_host'] . '/s?k=' . rawurlencode( $it[1] ) . '&tag=' . rawurlencode( $cfg['us_tag'] );
		$href = str_replace( '%20', '+', $href );
		$lis .= '<li><a href="' . esc_attr( $href ) . '" rel="sponsored nofollow noopener" target="_blank">' . esc_html( $it[0] ) . '</a></li>';
	}

	$html  = '<style id="zz-amz-help-css">' . $css . '</style>' . "\n";
	$html .= '<aside id="zz-amz-help" class="zz-amz-help" role="complementary" aria-label="' . esc_attr( $ui['title'] ) . '" data-cfg="' . esc_attr( $json ) . '">' . "\n";
	$html .= '<h2>' . esc_html( $ui['title'] ) . '</h2>' . "\n";
	$html .= '<ul>' . $lis . '</ul>' . "\n";
	$html .= '<p class="zz-amz-help__note">' . esc_html( $ui['note'] ) . '</p>' . "\n";
	$html .= '</aside>' . "\n";
	$html .= '<script id="zz-amz-help-js">' . $js . '</script>';
	return $html;
}

function zz_amazon_element_end( $html, $start ) {
	if ( $start < 0 || ! preg_match( '/<([a-zA-Z][a-zA-Z0-9]*)\b[^>]*>/', substr( $html, $start ), $m ) ) {
		return false;
	}
	$tag  = strtolower( $m[1] );
	$open = $m[0];
	$void = array( 'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr' );
	if ( in_array( $tag, $void, true ) || preg_match( '#/\s*>$#', $open ) ) {
		return $start + strlen( $open );
	}
	$pos   = $start + strlen( $open );
	$depth = 1;
	$len   = strlen( $html );
	while ( $pos < $len && $depth > 0 ) {
		$next_close = stripos( $html, '</' . $tag, $pos );
		if ( false === $next_close ) {
			return false;
		}
		$next_open = false;
		$search    = $pos;
		while ( true ) {
			$cand = stripos( $html, '<' . $tag, $search );
			if ( false === $cand || $cand >= $next_close ) {
				break;
			}
			$after = substr( $html, $cand + 1 + strlen( $tag ), 1 );
			if ( $after === '' || ctype_space( $after ) || $after === '>' || $after === '/' ) {
				$next_open = $cand;
				break;
			}
			$search = $cand + 1;
		}
		if ( false !== $next_open && $next_open < $next_close ) {
			$gt = strpos( $html, '>', $next_open );
			if ( false === $gt ) {
				return false;
			}
			$depth++;
			$pos = $gt + 1;
			continue;
		}
		$gt = strpos( $html, '>', $next_close );
		if ( false === $gt ) {
			return false;
		}
		$depth--;
		$pos = $gt + 1;
	}
	return 0 === $depth ? $pos : false;
}

function zz_amazon_near_ad( $html, $pos, $radius = 450 ) {
	$from = max( 0, $pos - $radius );
	$win  = substr( $html, $from, $radius * 2 );
	return (bool) preg_match( '/adsbygoogle|pagead2\.googlesyndication|data-ad-client|data-ad-slot|class="[^"]*adsbygoogle|class="[^"]*la-ad-slot|class="[^"]*ad-slot/i', $win );
}

function zz_amazon_request_path() {
	$path = (string) parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '/' ), PHP_URL_PATH );
	$path = '/' . trim( $path, '/' );
	if ( '/' !== $path ) {
		$path .= '/';
	}
	return $path;
}

/** Home, archive (grids/lists), or single. */
function zz_amazon_page_kind( $html ) {
	$path = zz_amazon_request_path();
	$bare = preg_replace( '#^/(?:[a-z]{2}(?:-[a-z]{2,8})?)/#i', '/', $path );
	if ( '/' === $bare || preg_match( '#^/(?:portada|zhuye|glavnaya)/$#i', $bare ) ) {
		return 'home';
	}
	if ( function_exists( 'is_front_page' ) && is_front_page() ) {
		return 'home';
	}
	// Single business listings (related-listing cards must not count as an archive grid).
	if ( preg_match( '/<div[^>]*class="[^"]*directorist-single-(?:wrapper|contents-area)[^"]*"/i', $html ) ) {
		return 'single';
	}
	if ( preg_match( '/class="[^"]*\bsingle-(?:tp|mt|bt|rk)_listing\b/i', $html )
		|| preg_match( '/<(?:div|section)[^>]*class="[^"]*(?:tp|mt|bt|rk)-about\b[^"]*"/i', $html ) ) {
		return 'single';
	}
	$cards = 0;
	if ( preg_match_all( '/<div[^>]*class="[^"]*directorist-col-(?:3|4|6)\b[^"]*"/i', $html, $m ) ) {
		$cards = max( $cards, count( $m[0] ) );
	}
	if ( preg_match_all( '/<li[^>]*class="[^"]*wp-block-post[^"]*"/i', $html, $m ) ) {
		$cards = max( $cards, count( $m[0] ) );
	}
	if ( preg_match_all( '/<li[^>]*class="[^"]*la-item[^"]*"/i', $html, $m ) ) {
		$cards = max( $cards, count( $m[0] ) );
	}
	if ( $cards >= 3 ) {
		return 'archive';
	}
	if ( function_exists( 'is_singular' ) && is_singular() && ! ( function_exists( 'is_front_page' ) && is_front_page() ) ) {
		return 'single';
	}
	if ( function_exists( 'is_archive' ) && ( is_archive() || is_search() || is_tax() ) ) {
		return 'archive';
	}
	return 'single';
}

/** Ranges to keep the block out of (Wise, ads, modals, chrome). */
function zz_amazon_ignored_ranges( $html ) {
	$ranges = array();
	// mhm-mood-20261128: never insert a <script> widget inside script/style/textarea/noscript.
	if ( preg_match_all( '/<(script|style|textarea|noscript)\b[^>]*>.*?<\/\1>/is', $html, $ms, PREG_OFFSET_CAPTURE ) ) {
		foreach ( $ms[0] as $m ) {
			$ranges[] = array( $m[1], $m[1] + strlen( $m[0] ) );
		}
	}
	$re = '/<(?:div|aside|section|nav|form)[^>]*class="[^"]*(?:zz-wise-aff|adsbygoogle|la-ad-slot|ad-slot|directorist-modal|site-header|site-footer|mc-nav)[^"]*"[^>]*>/i';
	
	if ( ! preg_match_all( $re, $html, $ms, PREG_OFFSET_CAPTURE ) ) {
		return $ranges;
	}
	foreach ( $ms[0] as $m ) {
		$end = zz_amazon_element_end( $html, $m[1] );
		if ( false !== $end ) {
			$ranges[] = array( $m[1], $end );
		}
	}
	return $ranges;
}

function zz_amazon_in_ranges( $ranges, $pos ) {
	foreach ( $ranges as $r ) {
		if ( $pos > $r[0] && $pos < $r[1] ) {
			return true;
		}
	}
	return false;
}

function zz_amazon_after_nth( $html, $parent_start, $child_re, $n ) {
	$parent_end = zz_amazon_element_end( $html, $parent_start );
	if ( false === $parent_end ) {
		return false;
	}
	$pos   = $parent_start;
	$found = 0;
	while ( $found < $n ) {
		if ( ! preg_match( $child_re, $html, $m, PREG_OFFSET_CAPTURE, $pos ) ) {
			return false;
		}
		$open = $m[0][1];
		if ( $open >= $parent_end ) {
			return false;
		}
		$end = zz_amazon_element_end( $html, $open );
		if ( false === $end ) {
			return false;
		}
		$found++;
		$pos = $end;
		if ( $found === $n ) {
			return $end;
		}
	}
	return false;
}

/**
 * After the first result row (3–6 cards depending on columns).
 * Returns array( pos, wrap_class, wrap_tag ) or false.
 */
function zz_amazon_place_archive( $html ) {
	// Directorist grid. Sites often override col-6 to 3-across with !important,
	// so a col-12 child still shrinks. Close/reopen the row and use 3 cards
	// (first desktop row; still in the 3–6 range on 1–2 column breakpoints).
	if ( preg_match( '/<div[^>]*class="[^"]*directorist-row[^"]*"[^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
		$row_open  = $m[0][0];
		$row_start = $m[0][1];
		$n         = 3;
		$break     = array( 'close' => '</div>', 'reopen' => $row_open );
		for ( $try = 0; $try < 3; $try++ ) {
			$pos = zz_amazon_after_nth( $html, $row_start, '/<div[^>]*class="[^"]*directorist-col-\d+[^"]*"[^>]*>/i', $n + ( $try * $n ) );
			if ( false === $pos ) {
				break;
			}
			if ( ! zz_amazon_near_ad( $html, $pos ) ) {
				return array( $pos, 'zz-amz-help-wrap', 'div', 'archive-row', $break );
			}
		}
	}

	// Block-theme query lists (therapies service archives, etc.).
	if ( preg_match( '/<ul[^>]*class="[^"]*wp-block-post-template[^"]*"[^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
		$n     = 3;
		$break = array( 'close' => '</ul>', 'reopen' => $m[0][0] );
		for ( $try = 0; $try < 3; $try++ ) {
			$pos = zz_amazon_after_nth( $html, $m[0][1], '/<li[^>]*class="[^"]*wp-block-post[^"]*"[^>]*>/i', $n + ( $try * 3 ) );
			if ( false === $pos ) {
				break;
			}
			if ( ! zz_amazon_near_ad( $html, $pos ) ) {
				return array( $pos, 'zz-amz-help-wrap', 'div', 'archive-row', $break );
			}
		}
	}

	// listenaudio and similar item lists.
	if ( preg_match( '/<ul[^>]*class="[^"]*la-list[^"]*"[^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
		$n     = 4;
		$break = array( 'close' => '</ul>', 'reopen' => $m[0][0] );
		for ( $try = 0; $try < 3; $try++ ) {
			$pos = zz_amazon_after_nth( $html, $m[0][1], '/<li[^>]*class="[^"]*la-item[^"]*"[^>]*>/i', $n + ( $try * 4 ) );
			if ( false === $pos ) {
				break;
			}
			if ( ! zz_amazon_near_ad( $html, $pos ) ) {
				return array( $pos, 'zz-amz-help-wrap', 'div', 'archive-row', $break );
			}
		}
	}

	return false;
}

/**
 * Pages that must not get an affiliate slot (legal, contact, claim/submit/forms).
 * Homepages do get one mid-page slot (below hero/search and the first content section).
 */
function zz_amazon_is_no_slot_page( $html ) {
	$bare = zz_amazon_request_path();
	$bare = preg_replace( '#^/(?:[a-z]{2}(?:-[a-z]{2,8})?)/#i', '/', $bare );
	return (bool) preg_match( '#^/(privacy(?:-policy)?|terms(?:-of-service|-of-use|-and-conditions)?|contact(?:-us)?|claim(?:-your-listing|-listing|-terms)?|submit|add-listing|list-your-(?:service|stay)|my-listing|dashboard|my-account|checkout|cart|login|log-in|register|sign-in|signin|sign-up|signup)(/|$)#i', $bare );
}


/**
 * Homepage slot: below the hero/search and the first main content section,
 * roughly 40–60% down <main>, never above the fold, not next to AdSense, not in forms.
 */
function zz_amazon_home_scope( $html ) {
	if ( preg_match( '/<main\b[^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
		$end = zz_amazon_element_end( $html, $m[0][1] );
		if ( false !== $end && ( $end - $m[0][1] ) > 400 ) {
			return array( $m[0][1], $end );
		}
	}
	if ( preg_match( '/<div[^>]*class="[^"]*entry-content[^"]*"[^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
		$end = zz_amazon_element_end( $html, $m[0][1] );
		if ( false !== $end && ( $end - $m[0][1] ) > 400 ) {
			return array( $m[0][1], $end );
		}
	}
	return array( 0, strlen( $html ) );
}

function zz_amazon_form_ranges( $html ) {
	$ranges = array();
	if ( ! preg_match_all( '/<form\b[^>]*>/i', $html, $ms, PREG_OFFSET_CAPTURE ) ) {
		return $ranges;
	}
	foreach ( $ms[0] as $m ) {
		$end = zz_amazon_element_end( $html, $m[1] );
		if ( false !== $end ) {
			$ranges[] = array( $m[1], $end );
		}
	}
	return $ranges;
}

function zz_amazon_home_score( $pct, $scope_len ) {
	if ( $scope_len < 8000 ) {
		if ( $pct < 0.18 ) {
			return 0;
		}
		return 80 - abs( $pct - 0.55 ) * 50;
	}
	if ( $pct < 0.30 ) {
		return 0;
	}
	if ( $pct >= 0.40 && $pct <= 0.60 ) {
		return 200 - abs( $pct - 0.50 ) * 200;
	}
	if ( $pct >= 0.35 && $pct <= 0.70 ) {
		return 80 - abs( $pct - 0.50 ) * 80;
	}
	if ( $pct > 0.70 && $pct <= 0.82 ) {
		return 15 - ( $pct - 0.70 ) * 40;
	}
	return 0;
}

function zz_amazon_place_home( $html ) {
	list( $ss, $se ) = zz_amazon_home_scope( $html );
	$sl     = max( 1, $se - $ss );
	$forms  = zz_amazon_form_ranges( $html );
	$ignore = array_merge( zz_amazon_ignored_ranges( $html ), $forms );

	$floor = $ss;
	$block_re = '/<(?:section|div|aside|form|header)[^>]*(?:class="[^"]*(?:hero|\b(?:tp|as|awh|awhw|lu|la|lus|occ)-?(?:search|form|hero)|directorist-search-contents|occ-form)[^"]*"|role="search")[^>]*>/i';
	if ( preg_match_all( $block_re, $html, $ms, PREG_OFFSET_CAPTURE ) ) {
		foreach ( $ms[0] as $m ) {
			if ( $m[1] < $ss || $m[1] >= $se ) {
				continue;
			}
			$start_pct = ( $m[1] - $ss ) / $sl;
			if ( $start_pct > 0.40 ) {
				continue;
			}
			$end = zz_amazon_element_end( $html, $m[1] );
			if ( false !== $end && $end > $floor ) {
				$floor = $end;
			}
		}
	}

	$candidates = array(); // pos => optional break
	$fp = ( $floor - $ss ) / $sl;
	// Only use the hero/search end itself when it already sits mid-page (long hero).
	if ( $floor > $ss && zz_amazon_home_score( $fp, $sl ) > 0 ) {
		$candidates[ $floor ] = null;
	}

	// Between sections: just before a mid-page heading.
	if ( preg_match_all( '/<h2\b[^>]*>/i', $html, $h2s, PREG_OFFSET_CAPTURE ) ) {
		foreach ( $h2s[0] as $h ) {
			if ( $h[1] > $floor && $h[1] < $se - 20 ) {
				$candidates[ $h[1] ] = null;
			}
		}
	}

	// Generic <section> ends (themes that do not use our host-specific classes).
	if ( preg_match_all( '/<section\b[^>]*>/i', $html, $secs, PREG_OFFSET_CAPTURE ) ) {
		foreach ( $secs[0] as $sm ) {
			if ( $sm[1] < $ss || $sm[1] >= $se ) {
				continue;
			}
			$send = zz_amazon_element_end( $html, $sm[1] );
			if ( false !== $send && $send >= $floor && $send < $se - 20 ) {
				$candidates[ $send ] = null;
			}
		}
	}

	$major_re = '/<(?:section|div|aside|ul)[^>]*class="[^"]*(?:hero|countries|tp-tags|as-tags|tp-how|as-how|as-guides|awh-two|awh-scroll|awh-grid|aw-grid|aww-grid|la-grid|lam-home|las-home|lu-grid|lu-state|occ-map|occ-list|occ-finder|listing-with-sidebar(?:__listing)?|directorist-archive-contents|directorist-search-contents|aw-home-intro|as-countries|tp-countries|\bgrid\b|ec-grid|ec-why|mc-wrap|vo-wrap|rk-latest|gzp-)[^"]*"[^>]*>/i';
	$majors = array();
	if ( preg_match_all( $major_re, $html, $ms, PREG_OFFSET_CAPTURE ) ) {
		foreach ( $ms[0] as $m ) {
			if ( $m[1] < $ss || $m[1] >= $se ) {
				continue;
			}
			$end = zz_amazon_element_end( $html, $m[1] );
			if ( false === $end ) {
				continue;
			}
			$majors[] = array( $m[1], $end, $m[0] );
			if ( $end >= $floor ) {
				$candidates[ $end ] = null;
			}
			// Long first-content lists (countries, world grids): mid-list breaks so we stay in the 40–60% window.
			$end_pct = ( $end - $ss ) / $sl;
			$start_pct = ( $m[1] - $ss ) / $sl;
			if ( $end_pct > 0.65 && $start_pct < 0.45 && ( $end - $m[1] ) > 2000 ) {
				$child_re = '/<(?:a|li|article|div)(?:\s[^>]*)?>/i';
				$pos      = $m[1] + strlen( $m[0] );
				$n        = 0;
				while ( preg_match( $child_re, $html, $cm, PREG_OFFSET_CAPTURE, $pos ) ) {
					$open = $cm[0][1];
					if ( $open >= $end ) {
						break;
					}
					$cend = zz_amazon_element_end( $html, $open );
					if ( false === $cend || $cend > $end ) {
						break;
					}
					$n++;
					$cpct = ( $cend - $ss ) / $sl;
					if ( $cend > $floor && $cpct >= 0.38 && $cpct <= 0.70 ) {
						$candidates[ $cend ] = array( 'close' => '</' . ( preg_match( '/^<([a-z0-9]+)/i', $m[0], $tm ) ? strtolower( $tm[1] ) : 'div' ) . '>', 'reopen' => $m[0] );
					}
					$pos = $cend;
					if ( $n > 400 ) {
						break;
					}
				}
			}
		}
	}

	$best = false;
	$best_score = 0;
	foreach ( $candidates as $pos => $break ) {
		if ( $pos <= $floor && $pos !== $floor ) {
			continue;
		}
		if ( $pos < $floor ) {
			continue;
		}
		if ( $pos <= $ss || $pos >= $se - 20 ) {
			continue;
		}
		if ( zz_amazon_in_ranges( $ignore, $pos ) ) {
			continue;
		}
		if ( zz_amazon_near_ad( $html, $pos ) ) {
			continue;
		}
		$pct   = ( $pos - $ss ) / $sl;
		$score = zz_amazon_home_score( $pct, $sl );
		if ( $score <= 0 ) {
			continue;
		}
		// Prefer a clean section boundary over splitting a list when scores are close.
		if ( null === $break ) {
			$score += 15;
		}
		if ( $score > $best_score ) {
			$best_score = $score;
			$best       = array( $pos, 'zz-amz-help-wrap', 'div', 'home-mid', $break );
		}
	}
	// Last resort so every homepage still gets one mid-content slot.
	if ( ! $best ) {
		$closest = false;
		$cdist   = 99;
		foreach ( $candidates as $pos => $break ) {
			if ( $pos < $floor || $pos <= $ss || $pos >= $se - 20 ) {
				continue;
			}
			if ( zz_amazon_in_ranges( $ignore, $pos ) || zz_amazon_near_ad( $html, $pos ) ) {
				continue;
			}
			$pct = ( $pos - $ss ) / $sl;
			if ( $pct < 0.22 ) {
				continue;
			}
			$d = abs( $pct - 0.50 );
			if ( $d < $cdist ) {
				$cdist   = $d;
				$closest = array( $pos, 'zz-amz-help-wrap', 'div', 'home-mid', $break );
			}
		}
		$best = $closest;
	}
	// Short/app-like homes (hero is most of <main>): one slot after that block.
	if ( ! $best && $floor > $ss && ( $se - $floor ) < 800 ) {
		if ( ! zz_amazon_in_ranges( $ignore, $floor ) && ! zz_amazon_near_ad( $html, $floor ) ) {
			$best = array( $floor, 'zz-amz-help-wrap', 'div', 'home-mid', null );
		}
	}
	return $best;
}

/** Travel/money sites vs product-type sites (rotator weights). */
function zz_amazon_aff_kind() {
	$travel = array( 'localusa.app', 'localaus.xyz', 'australiaweb.net', 'ausstay.app', 'groopza.com', 'volo.social', 'web-sites.cn' );
	return in_array( zz_amazon_host(), $travel, true ) ? 'travel' : 'product';
}

/**
 * After the Description section on a business listing.
 */
function zz_amazon_is_aw_place_html( $html ) {
	return (bool) (
		preg_match( '/class="[^"]*\btype-aw_place\b/i', $html )
		|| preg_match( '/<section[^>]*class="[^"]*\bawpe\b/i', $html )
		|| preg_match( '/class="[^"]*\bawp-facts\b/i', $html )
	);
}

/**
 * australiaweb place pages: keep the Wise/Amazon box below the place info
 * (facts, map, photo, enrichment) and the weather tip box area (#awwx-slot).
 * Do not use the .cxc contact-card fallback — that bar sits under the title
 * and pushed the affiliate box above the actual place content.
 * Added: 2026-11-27. Undo: /root/bk/aw-ads-tonedown-20261127/UNDO.sh
 */
function zz_amazon_place_aw_place_page( $html ) {
	if ( ! zz_amazon_is_aw_place_html( $html ) ) {
		return false;
	}
	$awpe_end = false;
	if ( preg_match( '/<section[^>]*class="[^"]*\bawpe\b[^"]*"[^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
		$awpe_end = zz_amazon_element_end( $html, $m[0][1] );
	}
	$content_end = false;
	if ( preg_match( '/<div[^>]*class="[^"]*\bentry-content\b[^"]*"[^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
		$content_end = zz_amazon_element_end( $html, $m[0][1] );
	}
	$anchor = false;
	if ( false !== $awpe_end ) {
		$anchor = $awpe_end;
	} elseif ( false !== $content_end ) {
		$anchor = $content_end;
	}
	// Only use #awwx-slot if it already sits in the article after the place info
	// (relocated there by zz-aw-weather-box.php). Ignore a copy still in the footer.
	if ( preg_match( '/<div[^>]*\bid=["\']awwx-slot["\'][^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
		$slot_end = zz_amazon_element_end( $html, $m[0][1] );
		$main_end = false;
		if ( preg_match( '/<main\b[^>]*>/i', $html, $mm, PREG_OFFSET_CAPTURE ) ) {
			$main_end = zz_amazon_element_end( $html, $mm[0][1] );
		}
		if ( false !== $slot_end && ( false === $main_end || $slot_end <= $main_end ) && ( false === $anchor || $m[0][1] >= $anchor - 8 ) ) {
			if ( ! zz_amazon_near_ad( $html, $slot_end ) ) {
				return array( $slot_end, 'zz-amz-help-wrap', 'div', 'aw-place-after-wx' );
			}
		}
	}
	if ( false !== $anchor && ! zz_amazon_near_ad( $html, $anchor ) ) {
		return array( $anchor, 'zz-amz-help-wrap', 'div', 'aw-place-after-info' );
	}
	return false;
}

function zz_amazon_place_listing_description( $html ) {
	if ( preg_match_all( '/<section[^>]*class="[^"]*directorist-card[^"]*"[^>]*>/i', $html, $ms, PREG_OFFSET_CAPTURE ) ) {
		foreach ( $ms[0] as $m ) {
			$end = zz_amazon_element_end( $html, $m[1] );
			if ( false === $end ) {
				continue;
			}
			$chunk = substr( $html, $m[1], $end - $m[1] );
			if ( ! preg_match( '/directorist-card__header-text["\']?[^>]*>\s*(Description|About|Overview)\s*</i', $chunk )
				&& ! preg_match( '/class="[^"]*directorist-listing-details__text[^"]*"/i', $chunk ) ) {
				continue;
			}
			if ( ! zz_amazon_near_ad( $html, $end ) ) {
				return array( $end, 'zz-amz-help-wrap', 'div', 'listing-desc' );
			}
			if ( preg_match( '/<section\b[^>]*>/i', $html, $nm, PREG_OFFSET_CAPTURE, $end ) ) {
				$nend = zz_amazon_element_end( $html, $nm[0][1] );
				if ( false !== $nend && ! zz_amazon_near_ad( $html, $nend ) ) {
					return array( $nend, 'zz-amz-help-wrap', 'div', 'listing-desc' );
				}
			}
		}
	}
	// Therapy-family singles (therapies.place, massagetherapy.place, reiki.cn, beautytherapy.app):
	// insert right after the first about/description block, not after the whole
	// two-column .*-cols row (that includes the tall contact column and pushes
	// the slot into the lower half of the page). The slot CSS is already
	// full-width (flex-basis 100% / grid-column 1/-1) so contact drops below.
	$pfx = 'tp|mt|bt|rk';
	if ( preg_match( '/<(?:div|section)[^>]*class="[^"]*(?:' . $pfx . ')-about\b[^"]*"[^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
		$end = zz_amazon_element_end( $html, $m[0][1] );
		if ( false !== $end && ! zz_amazon_near_ad( $html, $end ) ) {
			return array( $end, 'zz-amz-help-wrap', 'div', 'listing-desc' );
		}
	}
	// No about text: after the contact/details card.
	if ( preg_match( '/<section[^>]*class="[^"]*\bcxc\b[^"]*"[^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
		$end = zz_amazon_element_end( $html, $m[0][1] );
		if ( false !== $end && ! zz_amazon_near_ad( $html, $end ) ) {
			return array( $end, 'zz-amz-help-wrap', 'div', 'listing-desc' );
		}
	}
	if ( preg_match( '/<(?:aside|div)[^>]*class="[^"]*(?:' . $pfx . ')-contact\b[^"]*"[^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
		$end = zz_amazon_element_end( $html, $m[0][1] );
		if ( false !== $end && ! zz_amazon_near_ad( $html, $end ) ) {
			return array( $end, 'zz-amz-help-wrap', 'div', 'listing-desc' );
		}
	}
	// Last listing-specific fallback: after the whole columns row.
	if ( preg_match( '/<div[^>]*class="[^"]*(?:' . $pfx . ')-cols\b[^"]*"[^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
		$end = zz_amazon_element_end( $html, $m[0][1] );
		if ( false !== $end && ! zz_amazon_near_ad( $html, $end ) ) {
			return array( $end, 'zz-amz-help-wrap', 'div', 'listing-desc' );
		}
	}
	return false;
}

/**
 * After the 2nd substantial content paragraph, or the first content section.
 * Listings prefer the Description section.
 */
function zz_amazon_place_single( $html ) {
	$aw = zz_amazon_place_aw_place_page( $html );
	if ( $aw ) {
		return $aw;
	}
	$desc = zz_amazon_place_listing_description( $html );
	if ( $desc ) {
		return $desc;
	}
	$scope_start = 0;
	$scope_end   = strlen( $html );
	$scope_res   = array(
		'/<div[^>]*class="[^"]*entry-content[^"]*"[^>]*>/i',
		'/<main\b[^>]*>/i',
		'/<div[^>]*class="[^"]*directorist-single-wrapper[^"]*"[^>]*>/i',
		'/<div[^>]*id="content"[^>]*>/i',
		'/<div[^>]*class="[^"]*site-content[^"]*"[^>]*>/i',
	);
	foreach ( $scope_res as $re ) {
		if ( preg_match( $re, $html, $m, PREG_OFFSET_CAPTURE ) ) {
			$end = zz_amazon_element_end( $html, $m[0][1] );
			if ( false !== $end && ( $end - $m[0][1] ) > 200 ) {
				$scope_start = $m[0][1];
				$scope_end   = $end;
				break;
			}
		}
	}
	$scope   = substr( $html, $scope_start, $scope_end - $scope_start );
	$ignored = zz_amazon_ignored_ranges( $html );

	$ends = array();
	$pos  = 0;
	$len  = strlen( $scope );
	while ( $pos < $len && count( $ends ) < 8 ) {
		if ( ! preg_match( '/<p\b[^>]*>/i', $scope, $pm, PREG_OFFSET_CAPTURE, $pos ) ) {
			break;
		}
		$open = $pm[0][1];
		$end  = zz_amazon_element_end( $scope, $open );
		if ( false === $end ) {
			break;
		}
		$text = trim( strip_tags( substr( $scope, $open, $end - $open ) ) );
		$text = preg_replace( '/\s+/', ' ', $text );
		$abs  = $scope_start + $open;
		if ( strlen( $text ) >= 50 && ! zz_amazon_in_ranges( $ignored, $abs ) ) {
			$ends[] = $scope_start + $end;
		}
		$pos = $end;
	}
	if ( count( $ends ) >= 2 ) {
		$candidates = array( $ends[1], isset( $ends[2] ) ? $ends[2] : $ends[1] );
		foreach ( $candidates as $p ) {
			if ( ! zz_amazon_near_ad( $html, $p ) ) {
				return array( $p, 'zz-amz-help-wrap', 'div', 'single-p' );
			}
		}
	} elseif ( count( $ends ) === 1 && ! zz_amazon_near_ad( $html, $ends[0] ) ) {
		return array( $ends[0], 'zz-amz-help-wrap', 'div', 'single-p' );
	}

	if ( preg_match( '/<section\b[^>]*>/i', $scope, $sm, PREG_OFFSET_CAPTURE ) ) {
		$end = zz_amazon_element_end( $scope, $sm[0][1] );
		if ( false !== $end ) {
			$p = $scope_start + $end;
			if ( ! zz_amazon_near_ad( $html, $p ) ) {
				return array( $p, 'zz-amz-help-wrap', 'div', 'single-section' );
			}
		}
	}
	return false;
}

function zz_amazon_place_fallback( $html ) {
	$pos = strripos( $html, '</main>' );
	if ( false !== $pos ) {
		return array( $pos + 7, 'zz-amz-help-wrap', 'div', 'fallback-main' );
	}
	$markers = array(
		'class="site-footer',
		"class='site-footer",
		'<footer class="wp-block-template-part"',
		"<footer class='wp-block-template-part'",
		'<footer class="site-info"',
		"<footer class='site-info'",
	);
	$best = false;
	foreach ( $markers as $mk ) {
		$p = strripos( $html, $mk );
		if ( false === $p ) {
			continue;
		}
		$lt = strrpos( substr( $html, 0, $p ), '<' );
		if ( false !== $lt ) {
			$p = $lt;
		}
		if ( false === $best || $p > $best ) {
			$best = $p;
		}
	}
	if ( false !== $best ) {
		return array( $best, 'zz-amz-help-wrap', 'div', 'fallback-footer' );
	}
	$pos = strripos( $html, '</body>' );
	if ( false !== $pos ) {
		return array( $pos, 'zz-amz-help-wrap', 'div', 'fallback-body' );
	}
	return false;
}

function zz_amazon_strip_opens( $html, $re ) {
	$guard = 0;
	while ( $guard++ < 8 && preg_match( $re, $html, $m, PREG_OFFSET_CAPTURE ) ) {
		$end = zz_amazon_element_end( $html, $m[0][1] );
		if ( false === $end ) {
			break;
		}
		$html = substr( $html, 0, $m[0][1] ) . substr( $html, $end );
	}
	return is_string( $html ) ? $html : '';
}

function zz_amazon_strip_existing( $html ) {
	$html = zz_amazon_strip_opens( $html, '/<(?:div|li)[^>]*class="[^"]*zz-aff-slot[^"]*"[^>]*>/i' );
	$html = zz_amazon_strip_opens( $html, '/<(?:div|li)[^>]*class="[^"]*zz-amz-help-wrap[^"]*"[^>]*>/i' );
	$html = preg_replace( '/\s*<style id="zz-amz-help-css">.*?<\/style>/is', '', $html, 1 );
	$html = preg_replace( '/\s*<aside id="zz-amz-help"[^>]*>.*?<\/aside>/is', '', $html, 1 );
	$html = preg_replace( '/\s*<script id="zz-amz-help-js">.*?<\/script>/is', '', $html, 1 );
	$html = preg_replace( '/\s*<script id="zz-aff-slot-js">.*?<\/script>/is', '', $html, 1 );
	return is_string( $html ) ? $html : '';
}

function zz_amazon_strip_wise( $html ) {
	return zz_amazon_strip_opens( $html, '/<div[^>]*class="[^"]*zz-wise-aff-wrap[^"]*"[^>]*>/i' );
}

function zz_amazon_find_ranges( $html, $re ) {
	$out = array();
	if ( ! preg_match_all( $re, $html, $ms, PREG_OFFSET_CAPTURE ) ) {
		return $out;
	}
	foreach ( $ms[0] as $m ) {
		$end = zz_amazon_element_end( $html, $m[1] );
		if ( false !== $end ) {
			$out[] = array( $m[1], $end, substr( $html, $m[1], $end - $m[1] ) );
		}
	}
	return $out;
}

function zz_amazon_rotator_js() {
	return '(function(){var slot=document.querySelector("[data-zz-aff-slot]");if(!slot)return;'
		. 'var panes=[].slice.call(slot.querySelectorAll(".zz-aff-pane[data-partner]"));if(!panes.length)return;'
		. 'function show(name){var shown=false;panes.forEach(function(p){var on=p.getAttribute("data-partner")===name;p.hidden=!on;if(on){shown=true;var amz=p.querySelector("#zz-amz-help");if(amz)amz.hidden=false}});'
		. 'if(!shown){var fb=slot.querySelector(".zz-aff-pane[data-partner=\'amazon\']")||panes[0];if(fb){fb.hidden=false;var a=fb.querySelector("#zz-amz-help");if(a)a.hidden=false}}}'
		. 'show("amazon");'
		. 'if(panes.length<2)return;'
		. 'var cfg={};try{cfg=JSON.parse(slot.getAttribute("data-zz-aff-cfg")||"{}")}catch(e){cfg={}}'
		. 'function weights(cc){cc=(cc||"").toUpperCase();var kind=cfg.kind||"product";'
		. 'if(kind==="travel"&&cc&&cc!=="US"&&cc!=="AU")return cfg.traveller||{wise:0.7,amazon:0.3};'
		. 'if(kind==="travel")return cfg.def||{wise:0.45,amazon:0.55};'
		. 'return cfg.product||{wise:0.25,amazon:0.75}}'
		. 'function pick(w){var pairs=[],total=0;panes.forEach(function(p){var v=Number(w[p.getAttribute("data-partner")]||0);if(v>0){pairs.push([p,v]);total+=v}});'
		. 'if(!pairs.length){show("amazon");return}'
		. 'var r=Math.random()*total,acc=0,name=pairs[0][0].getAttribute("data-partner");'
		. 'for(var i=0;i<pairs.length;i++){acc+=pairs[i][1];if(r<=acc){name=pairs[i][0].getAttribute("data-partner");break}}'
		. 'show(name)}'
		. 'function fromTrace(t){var m=/(?:^|[\\n\\r])loc=([A-Za-z]{2})/.exec(t||"");return m?m[1].toUpperCase():""}'
		. 'function go(cc){try{pick(weights(cc))}catch(e){show("amazon")}}'
		. 'function fallback(){fetch("/zz-amz-geo.json",{credentials:"omit",cache:"no-store",headers:{Accept:"application/json"}}).then(function(r){return r.ok?r.json():Promise.reject()}).then(function(j){go((j&&j.c)?String(j.c):"US")}).catch(function(){show("amazon")})}'
		. 'fetch("/cdn-cgi/trace",{credentials:"omit",cache:"no-store"}).then(function(r){return r.ok?r.text():Promise.reject()}).then(function(t){var c=fromTrace(t);if(c)go(c);else fallback()}).catch(fallback)})();';
}

/**
 * One affiliate slot per page. Fold any Wise box into the same slot so only one
 * affiliate unit is visible. Extra partners (Stay22, etc.) can be added later
 * as .zz-aff-pane[data-partner] entries plus a weight key.
 * Amazon pane is visible by default so a box always renders if JS or geo fails.
 */
function zz_amazon_install_slot( $html ) {
	if ( ! preg_match( '/<(?:div|li)[^>]*class="[^"]*zz-amz-help-wrap[^"]*"[^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
		return $html;
	}
	$amz_start = $m[0][1];
	$amz_end   = zz_amazon_element_end( $html, $amz_start );
	if ( false === $amz_end ) {
		return $html;
	}
	if ( ! preg_match( '/^<(div|li)\b[^>]*class="([^"]*)"[^>]*data-zz-place="([^"]*)"/i', substr( $html, $amz_start, 400 ), $tm ) ) {
		return $html;
	}
	$tag   = strtolower( $tm[1] );
	$class = $tm[2] . ' zz-aff-slot';
	$place = $tm[3];
	$inner = substr( $html, $amz_start, $amz_end - $amz_start );
	if ( preg_match( '/^<' . $tag . '\b[^>]*>/i', $inner, $om ) ) {
		$inner = substr( $inner, strlen( $om[0] ) );
		if ( substr( $inner, -1 * ( strlen( $tag ) + 3 ) ) === '</' . $tag . '>' ) {
			$inner = substr( $inner, 0, -1 * ( strlen( $tag ) + 3 ) );
		}
	}
	$style = '';
	if ( preg_match( '/<style id="zz-amz-help-css">.*?<\/style>\s*/is', $inner, $sm ) ) {
		$style = $sm[0];
		$inner = str_replace( $sm[0], '', $inner );
	}
	$wise = zz_amazon_find_ranges( $html, '/<div[^>]*class="[^"]*zz-wise-aff-wrap[^"]*"[^>]*>/i' );

	$cfg = array(
		'kind'      => zz_amazon_aff_kind(),
		'def'       => array( 'wise' => 0.45, 'amazon' => 0.55 ),
		'traveller' => array( 'wise' => 0.7, 'amazon' => 0.3 ),
		'product'   => array( 'wise' => 0.25, 'amazon' => 0.75 ),
	);
	$cfg_attr = htmlspecialchars( wp_json_encode( $cfg, JSON_UNESCAPED_SLASHES ), ENT_QUOTES, 'UTF-8' );
	$multi    = ! empty( $wise );
	$slot     = '<' . $tag . ' class="' . preg_replace( '/[^a-zA-Z0-9 _-]/', '', $class ) . '" data-zz-aff-slot data-zz-place="' . preg_replace( '/[^a-zA-Z0-9_-]/', '', $place ) . '" data-zz-aff-cfg="' . $cfg_attr . '">';
	$slot    .= $style;
	if ( $multi ) {
		$slot .= '<div class="zz-aff-pane" data-partner="wise" hidden>' . $wise[0][2] . '</div>';
		$slot .= '<div class="zz-aff-pane" data-partner="amazon">' . $inner . '</div>';
		$slot .= '<script id="zz-aff-slot-js">' . zz_amazon_rotator_js() . '</script>';
	} else {
		$slot .= '<div class="zz-aff-pane" data-partner="amazon">' . $inner . '</div>';
	}
	$slot .= '</' . $tag . '>';

	$ops = array( array( $amz_start, $amz_end, $slot ) );
	foreach ( $wise as $w ) {
		$ops[] = array( $w[0], $w[1], '' );
	}
	usort(
		$ops,
		function( $a, $b ) {
			return $b[0] - $a[0];
		}
	);
	foreach ( $ops as $op ) {
		$html = substr( $html, 0, $op[0] ) . $op[2] . substr( $html, $op[1] );
	}
	return $html;
}

function zz_amazon_insert_at( $html, $pos, $wrap_class, $wrap_tag, $place, $break = null ) {
	$block = zz_amazon_block();
	if ( $block === '' || $pos < 0 ) {
		return $html;
	}
	$wrap_tag   = in_array( $wrap_tag, array( 'div', 'li' ), true ) ? $wrap_tag : 'div';
	$wrap_class = preg_replace( '/[^a-zA-Z0-9 _-]/', '', $wrap_class );
	$place      = preg_replace( '/[^a-zA-Z0-9_-]/', '', $place );
	$open       = '<' . $wrap_tag . ' class="' . $wrap_class . '" data-zz-place="' . $place . '">';
	$close      = '</' . $wrap_tag . '>';
	$chunk      = $open . $block . $close;
	if ( is_array( $break ) && ! empty( $break['close'] ) && ! empty( $break['reopen'] ) ) {
		$chunk = $break['close'] . "\n" . $chunk . "\n" . $break['reopen'];
	}
	$GLOBALS['zz_amazon_done'] = 1;
	return substr( $html, 0, $pos ) . "\n" . $chunk . "\n" . substr( $html, $pos );
}

function zz_amazon_inject( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	foreach ( headers_list() as $h ) {
		if ( 0 === stripos( $h, 'content-type:' ) && false === stripos( $h, 'text/html' ) ) {
			return $html;
		}
	}
	if ( false === stripos( $html, '<html' ) ) {
		return $html;
	}
	if ( false !== strpos( $html, 'id="zz-amz-help"' ) || false !== strpos( $html, 'zz-aff-slot' ) ) {
		$html = zz_amazon_strip_existing( $html );
	}

	if ( zz_amazon_is_no_slot_page( $html ) ) {
		return zz_amazon_strip_wise( $html );
	}

	if ( zz_amazon_block() === '' ) {
		return zz_amazon_strip_wise( $html );
	}

	$kind = zz_amazon_page_kind( $html );
	$spot = false;
	if ( 'home' === $kind ) {
		$spot = zz_amazon_place_home( $html );
	} elseif ( 'archive' === $kind ) {
		$spot = zz_amazon_place_archive( $html );
		if ( ! $spot ) {
			$spot = zz_amazon_place_single( $html );
		}
	} else {
		$spot = zz_amazon_place_single( $html );
		if ( ! $spot ) {
			$spot = zz_amazon_place_archive( $html );
		}
	}
	// Homes must stay mid-page; do not fall back to after </main> (visual bottom).
	if ( ! $spot && 'home' !== $kind ) {
		$spot = zz_amazon_place_fallback( $html );
	}
	if ( ! $spot ) {
		return zz_amazon_strip_wise( $html );
	}
	$break = ( isset( $spot[4] ) && is_array( $spot[4] ) ) ? $spot[4] : null;
	$html  = zz_amazon_insert_at( $html, $spot[0], $spot[1], $spot[2], $spot[3], $break );
	return zz_amazon_install_slot( $html );
}


if ( ! zz_amazon_skip() ) {
	ob_start( 'zz_amazon_inject' );
}

