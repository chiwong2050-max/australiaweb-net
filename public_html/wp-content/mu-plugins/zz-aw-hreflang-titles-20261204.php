<?php
/**
 * Plugin Name: Australia Web hreflang + key title fixes 2026-12-04
 * Description: English queries should get the English page (hreflang en + en-AU, x-default=English, self-canonical). Stronger titles/meta on Stuart Highway, Hume Highway and toilet-finder.
 * Undo: /root/bk/traffic-fix-20261204/UNDO.sh
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function aw_gsc_title_map() {
	return array(
		'/travel-road-trips/routes-2/stuart-highway/' => array(
			'en'  => array(
				'title' => 'Stuart Highway road trip guide, Adelaide to Darwin – Australia Web',
				'desc'  => 'Plan a Stuart Highway road trip from Adelaide to Darwin: route, distance, outback stops, towns and travel tips along Australia’s north–south highway.',
			),
			'es'  => array(
				'title' => 'Carretera Stuart (Stuart Highway), de Adelaida a Darwin – Australia Web',
				'desc'  => 'Guía de la carretera Stuart de Adelaida a Darwin: ruta, distancia, paradas y consejos para viajar por el interior de Australia.',
			),
			'fr'  => array(
				'title' => 'Route Stuart (Stuart Highway), d’Adélaïde à Darwin – Australia Web',
				'desc'  => 'Guide de la Stuart Highway d’Adélaïde à Darwin : itinéraire, distance, étapes et conseils pour traverser l’outback australien.',
			),
		),
		'/travel-road-trips/routes-2/hume-highway/'   => array(
			'en' => array(
				'title' => 'Hume Highway road trip guide, Sydney to Melbourne – Australia Web',
				'desc'  => 'Plan a Hume Highway road trip between Sydney and Melbourne: route, distance, historic towns, river stops and travel tips.',
			),
			'es' => array(
				'title' => 'Carretera Hume (Hume Highway), de Sídney a Melbourne – Australia Web',
				'desc'  => 'Guía de la carretera Hume entre Sídney y Melbourne: ruta, distancia, pueblos históricos y consejos de viaje.',
			),
			'fr' => array(
				'title' => 'Route Hume (Hume Highway), de Sydney à Melbourne – Australia Web',
				'desc'  => 'Guide de la Hume Highway entre Sydney et Melbourne : itinéraire, distance, villes historiques et conseils de voyage.',
			),
		),
		'/travel-road-trips/routes-2/pacific-highway/'    => array(
			'en' => array(
				'title' => 'Pacific Highway road trip guide, Sydney to Brisbane – Australia Web',
				'desc'  => 'Plan a Pacific Highway road trip between Sydney and Brisbane: route, distance, coastal towns, rest stops and travel tips.',
			),
		),
		'/travel-road-trips/routes-2/great-ocean-road/'   => array(
			'en' => array(
				'title' => 'Great Ocean Road drive, Torquay to Warrnambool: route and stops – Australia Web',
				'desc'  => 'Plan a Great Ocean Road drive in Victoria from Torquay to Warrnambool: route, distance, towns, lookouts and travel tips.',
			),
		),
		'/travel-road-trips/routes-2/grand-pacific-drive/' => array(
			'en' => array(
				'title' => 'Grand Pacific Drive guide, Royal National Park to Wollongong – Australia Web',
				'desc'  => 'Plan a Grand Pacific Drive trip in NSW from the Royal National Park to Wollongong: route, distance, the Sea Cliff Bridge and travel tips.',
			),
		),
		'/toilet-finder/near-me/'                     => array(
			'en' => array(
				'title' => 'Public toilets near me in Australia – Australia Web',
				'desc'  => 'Find public toilets, accessible toilets, parent rooms and public showers near your location in Australia. Allow location access, then filter the map.',
			),
			'ja' => array(
				'title' => 'オーストラリアの近くの公衆トイレ – Australia Web',
				'desc'  => '現在地の近くにあるオーストラリアの公衆トイレ、多目的トイレ、授乳室、公衆シャワーを探せます。',
			),
			'es' => array(
				'title' => 'Aseos públicos cerca de mí en Australia – Australia Web',
				'desc'  => 'Encuentre aseos públicos, aseos accesibles, salas para padres y duchas públicas cerca de su ubicación en Australia.',
			),
			'fr' => array(
				'title' => 'Toilettes publiques près de moi en Australie – Australia Web',
				'desc'  => 'Trouvez des toilettes publiques, des toilettes accessibles, des salles pour parents et des douches publiques près de vous en Australie.',
			),
			'ar' => array(
				'title' => 'مراحيض عامة قريبة مني في أستراليا – Australia Web',
				'desc'  => 'اعثر على المراحيض العامة والمرافق المتاحة وغرف الوالدين والاستحمام العام بالقرب من موقعك في أستراليا.',
			),
		),
	);
}

function aw_gsc_current_path() {
	return (string) parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH );
}

function aw_gsc_en_entry() {
	$map = aw_gsc_title_map();
	$p   = aw_gsc_current_path();
	return $map[ $p ]['en'] ?? null;
}

add_filter(
	'pre_get_document_title',
	function ( $t ) {
		$e = aw_gsc_en_entry();
		return $e ? $e['title'] : $t;
	},
	99
);
add_filter(
	'rank_math/frontend/title',
	function ( $t ) {
		$e = aw_gsc_en_entry();
		return $e ? $e['title'] : $t;
	},
	99
);
add_filter(
	'rank_math/frontend/description',
	function ( $d ) {
		$e = aw_gsc_en_entry();
		return $e ? $e['desc'] : $d;
	},
	99
);
add_action(
	'wp_head',
	function () {
		$e = aw_gsc_en_entry();
		if ( ! $e ) {
			return;
		}
		/* Ensure a description exists even if Rank Math does not print one. */
		echo '<meta name="description" content="' . esc_attr( $e['desc'] ) . "\" />\n";
	},
	1
);

/**
 * Also add hreflang="en" (as well as en-AU) on English pages, both pointing at the English URL.
 * x-default already points at English via zz-awi18n.php.
 */
add_action(
	'wp_head',
	function () {
		if ( ! function_exists( 'awi18n_cur' ) ) {
			return;
		}
		$c = awi18n_cur();
		if ( ! $c || empty( $c[1]['index'] ) || is_paged() || ! empty( $_GET ) ) {
			return;
		}
		list( $p, $i ) = $c;
		printf( "<link rel=\"alternate\" hreflang=\"en\" href=\"%s\" />\n", esc_url( home_url( $p ) ) );
	},
	3
);

/**
 * Called from patched zz-awi18n.php when serving a /<lang>/... static page.
 * Rebuilds canonical + hreflang (en, en-AU, languages, x-default=English) and applies title/meta maps.
 */
function aw_gsc_fix_i18n_html( $h, $lang, $path, $host ) {
	if ( ! is_string( $h ) || $h === '' ) {
		return $h;
	}
	$self = $host . '/' . $lang . $path;
	$en   = $host . $path;

	/* Self-canonical (absolute). */
	$can = '<link rel="canonical" href="' . htmlspecialchars( $self, ENT_QUOTES ) . '"/>';
	if ( preg_match( '#<link[^>]+rel=["\']canonical["\'][^>]*>#i', $h ) ) {
		$h = preg_replace( '#<link[^>]+rel=["\']canonical["\'][^>]*>#i', $can, $h, 1 );
	} elseif ( preg_match( '#<link[^>]+href=["\'][^"\']+["\'][^>]+rel=["\']canonical["\'][^>]*>#i', $h ) ) {
		$h = preg_replace( '#<link[^>]+href=["\'][^"\']+["\'][^>]+rel=["\']canonical["\'][^>]*>#i', $can, $h, 1 );
	} elseif ( strpos( $h, '</head>' ) !== false ) {
		$h = preg_replace( '#</head>#', $can . "\n</head>", $h, 1 );
	}

	/* Collect language codes already advertised, then rebuild a consistent block. */
	$langs = array();
	if ( preg_match_all( '#hreflang=["\']([^"\']+)["\']#i', $h, $mm ) ) {
		foreach ( $mm[1] as $hl ) {
			$hl = strtolower( $hl );
			if ( in_array( $hl, array( 'en', 'en-au', 'x-default' ), true ) ) {
				continue;
			}
			$langs[ $hl ] = true;
		}
	}
	if ( function_exists( 'awi18n_man' ) ) {
		$m = awi18n_man();
		foreach ( (array) ( $m['pages'][ $path ]['langs'] ?? array() ) as $l ) {
			$hl            = function_exists( 'awi18n_hl' ) ? strtolower( awi18n_hl( $l ) ) : $l;
			$langs[ $hl ] = true;
		}
	}

	$block  = '<link rel="alternate" hreflang="en" href="' . htmlspecialchars( $en, ENT_QUOTES ) . '"/>' . "\n";
	$block .= '<link rel="alternate" hreflang="en-AU" href="' . htmlspecialchars( $en, ENT_QUOTES ) . '"/>' . "\n";
	foreach ( array_keys( $langs ) as $hl ) {
		$code = $hl;
		/* Map hreflang back to URL slug where they differ. */
		$slug = $hl;
		if ( $hl === 'zh-hans' ) {
			$slug = 'zh';
		} elseif ( $hl === 'zh-hant' ) {
			$slug = 'zh-hant';
		}
		$block .= '<link rel="alternate" hreflang="' . htmlspecialchars( $code, ENT_QUOTES ) . '" href="' . htmlspecialchars( $host . '/' . $slug . $path, ENT_QUOTES ) . '"/>' . "\n";
	}
	$block .= '<link rel="alternate" hreflang="x-default" href="' . htmlspecialchars( $en, ENT_QUOTES ) . '"/>';

	/* Drop existing alternate hreflang tags, then insert the block before </head>. */
	$h = preg_replace( '#<link[^>]+rel=["\']alternate["\'][^>]+hreflang=["\'][^"\']+["\'][^>]*/?>\n?#i', '', $h );
	$h = preg_replace( '#<link[^>]+hreflang=["\'][^"\']+["\'][^>]+rel=["\']alternate["\'][^>]*/?>\n?#i', '', $h );
	if ( strpos( $h, '</head>' ) !== false ) {
		$h = preg_replace( '#</head>#', $block . "\n</head>", $h, 1 );
	}

	$map = aw_gsc_title_map();
	$ent = $map[ $path ][ $lang ] ?? null;
	if ( $ent ) {
		$title = $ent['title'];
		$desc  = $ent['desc'];
		$h     = preg_replace( '#<title>[^<]*</title>#i', '<title>' . htmlspecialchars( $title ) . '</title>', $h, 1 );
		if ( preg_match( '#<meta[^>]+name=["\']description["\'][^>]*>#i', $h ) ) {
			$h = preg_replace(
				'#<meta[^>]+name=["\']description["\'][^>]*>#i',
				'<meta name="description" content="' . htmlspecialchars( $desc, ENT_QUOTES ) . '"/>',
				$h,
				1
			);
		} elseif ( strpos( $h, '</head>' ) !== false ) {
			$h = preg_replace( '#</head>#', '<meta name="description" content="' . htmlspecialchars( $desc, ENT_QUOTES ) . "\"/>\n</head>", $h, 1 );
		}
		$h = preg_replace( '#<meta content="[^"]*" property="og:title"/>#i', '<meta content="' . htmlspecialchars( $title, ENT_QUOTES ) . '" property="og:title"/>', $h, 1 );
		$h = preg_replace( '#<meta content="[^"]*" name="twitter:title"/>#i', '<meta content="' . htmlspecialchars( $title, ENT_QUOTES ) . '" name="twitter:title"/>', $h, 1 );
	}
	return $h;
}
