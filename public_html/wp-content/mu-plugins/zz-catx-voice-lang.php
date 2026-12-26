<?php
/**
 * Plugin Name: CatalystX Voice Search + Language Detect
 * Description: Free on-device voice search (Web Speech API), hreflang-based language suggestion banner + switcher, and a hand-made multilingual search glossary. Undo: delete this file and catx-voice-lang.js.
 */
if (!defined('ABSPATH')) exit;

function catx_vl_glossary() {
	// foreign term => English term. Hand-written; lowercase.
	return array(
	// Spanish
	'restaurantes'=>'restaurant','restaurante'=>'restaurant','comida'=>'food','café'=>'cafe','cafetería'=>'cafe','panadería'=>'bakery','parques'=>'park','parque'=>'park','playa'=>'beach','dentista'=>'dentist','médico'=>'doctor','medico'=>'doctor','doctor'=>'doctor','hospital'=>'hospital','farmacia'=>'pharmacy','supermercado'=>'supermarket','mercado'=>'market','biblioteca'=>'library','escuela'=>'school','iglesia'=>'church','hotel'=>'hotel','gasolinera'=>'gas station','banco'=>'bank','gimnasio'=>'gym','peluquería'=>'hair salon','abogado'=>'lawyer','mecánico'=>'mechanic','plomero'=>'plumber','fontanero'=>'plumber','electricista'=>'electrician','museo'=>'museum','veterinario'=>'vet','baño'=>'toilet','baños'=>'toilet','masaje'=>'massage','belleza'=>'beauty','eventos'=>'events','evento'=>'event','festival'=>'festival','policía'=>'police',
	// Chinese (Simplified + common Traditional)
	'餐厅'=>'restaurant','餐廳'=>'restaurant','饭店'=>'restaurant','美食'=>'food','咖啡馆'=>'cafe','咖啡'=>'cafe','面包店'=>'bakery','公园'=>'park','公園'=>'park','海滩'=>'beach','海灘'=>'beach','牙医'=>'dentist','牙醫'=>'dentist','医生'=>'doctor','醫生'=>'doctor','医院'=>'hospital','醫院'=>'hospital','药店'=>'pharmacy','藥房'=>'pharmacy','超市'=>'supermarket','市场'=>'market','市集'=>'market','图书馆'=>'library','圖書館'=>'library','学校'=>'school','教堂'=>'church','酒店'=>'hotel','银行'=>'bank','健身房'=>'gym','理发'=>'hairdresser','律师'=>'lawyer','水管工'=>'plumber','电工'=>'electrician','博物馆'=>'museum','兽医'=>'vet','厕所'=>'toilet','洗手间'=>'toilet','按摩'=>'massage','美容'=>'beauty','活动'=>'event','节日'=>'festival','瀑布'=>'waterfall','露营'=>'camping','警察'=>'police',
	// Vietnamese
	'nhà hàng'=>'restaurant','quán ăn'=>'restaurant','cà phê'=>'cafe','tiệm bánh'=>'bakery','công viên'=>'park','bãi biển'=>'beach','nha sĩ'=>'dentist','bác sĩ'=>'doctor','bệnh viện'=>'hospital','nhà thuốc'=>'pharmacy','siêu thị'=>'supermarket','chợ'=>'market','thư viện'=>'library','trường học'=>'school','nhà thờ'=>'church','khách sạn'=>'hotel','ngân hàng'=>'bank','luật sư'=>'lawyer','thợ sửa ống nước'=>'plumber','thợ điện'=>'electrician','bảo tàng'=>'museum','nhà vệ sinh'=>'toilet','mát xa'=>'massage','sự kiện'=>'event',
	// Arabic
	'مطعم'=>'restaurant','مطاعم'=>'restaurant','مقهى'=>'cafe','مخبز'=>'bakery','حديقة'=>'park','شاطئ'=>'beach','طبيب أسنان'=>'dentist','طبيب'=>'doctor','مستشفى'=>'hospital','صيدلية'=>'pharmacy','سوبر ماركت'=>'supermarket','سوق'=>'market','مكتبة'=>'library','مدرسة'=>'school','مسجد'=>'mosque','كنيسة'=>'church','فندق'=>'hotel','بنك'=>'bank','محامي'=>'lawyer','سباك'=>'plumber','كهربائي'=>'electrician','متحف'=>'museum','حمام'=>'toilet','مرحاض'=>'toilet','تدليك'=>'massage','فعالية'=>'event','مهرجان'=>'festival','حلال'=>'halal',
	// Korean
	'식당'=>'restaurant','레스토랑'=>'restaurant','카페'=>'cafe','빵집'=>'bakery','공원'=>'park','해변'=>'beach','치과'=>'dentist','의사'=>'doctor','병원'=>'hospital','약국'=>'pharmacy','슈퍼마켓'=>'supermarket','시장'=>'market','도서관'=>'library','학교'=>'school','교회'=>'church','호텔'=>'hotel','은행'=>'bank','변호사'=>'lawyer','배관공'=>'plumber','전기기사'=>'electrician','박물관'=>'museum','화장실'=>'toilet','마사지'=>'massage','행사'=>'event','축제'=>'festival',
	// Hindi
	'रेस्टोरेंट'=>'restaurant','रेस्तरां'=>'restaurant','भोजनालय'=>'restaurant','कैफ़े'=>'cafe','कैफे'=>'cafe','बेकरी'=>'bakery','पार्क'=>'park','उद्यान'=>'park','समुद्र तट'=>'beach','दंत चिकित्सक'=>'dentist','डॉक्टर'=>'doctor','अस्पताल'=>'hospital','दवाखाना'=>'pharmacy','फार्मेसी'=>'pharmacy','बाज़ार'=>'market','बाजार'=>'market','पुस्तकालय'=>'library','स्कूल'=>'school','मंदिर'=>'temple','होटल'=>'hotel','बैंक'=>'bank','वकील'=>'lawyer','प्लंबर'=>'plumber','बिजली मिस्त्री'=>'electrician','संग्रहालय'=>'museum','शौचालय'=>'toilet','मालिश'=>'massage','कार्यक्रम'=>'event','त्योहार'=>'festival',
	// Punjabi (Gurmukhi)
	'ਰੈਸਟੋਰੈਂਟ'=>'restaurant','ਪਾਰਕ'=>'park','ਡਾਕਟਰ'=>'doctor','ਹਸਪਤਾਲ'=>'hospital','ਗੁਰਦੁਆਰਾ'=>'gurdwara','ਸਕੂਲ'=>'school','ਬਾਜ਼ਾਰ'=>'market',
	// Italian
	'ristorante'=>'restaurant','ristoranti'=>'restaurant','panetteria'=>'bakery','parco'=>'park','spiaggia'=>'beach','dentista '=>'dentist','medico '=>'doctor','ospedale'=>'hospital','supermercato'=>'supermarket','mercato'=>'market','scuola'=>'school','chiesa'=>'church','albergo'=>'hotel','idraulico'=>'plumber','elettricista'=>'electrician','bagno'=>'toilet','gabinetto'=>'toilet',
	// Greek
	'εστιατόριο'=>'restaurant','καφετέρια'=>'cafe','πάρκο'=>'park','παραλία'=>'beach','οδοντίατρος'=>'dentist','γιατρός'=>'doctor','νοσοκομείο'=>'hospital','φαρμακείο'=>'pharmacy','σούπερ μάρκετ'=>'supermarket','αγορά'=>'market','σχολείο'=>'school','εκκλησία'=>'church','ξενοδοχείο'=>'hotel','υδραυλικός'=>'plumber','ηλεκτρολόγος'=>'electrician','μουσείο'=>'museum','τουαλέτα'=>'toilet',
	);
}

/** Translate known foreign category words in a query to English. Returns [newQuery, englishTerms]. */
function catx_vl_translate_query($q) {
	$q = trim((string)$q);
	if ($q === '' || !preg_match('/[^\x00-\x7F]|[a-z]/iu', $q)) return array($q, array());
	$low = function_exists('mb_strtolower') ? mb_strtolower($q, 'UTF-8') : strtolower($q);
	$g = catx_vl_glossary();
	uksort($g, function($a,$b){ return mb_strlen($b) - mb_strlen($a); }); // longest first
	$hits = array(); $out = $low;
	foreach ($g as $f => $en) {
		$f = trim($f);
		$isLatin = !preg_match('/[^\x00-\x7F\x{00C0}-\x{024F}]/u', $f) && preg_match('/^[\p{Latin}\s]+$/u', $f);
		if ($isLatin || preg_match('/^[\p{Greek}\p{Cyrillic}\s]+$/u', $f)) {
			$re = '/(?<![\p{L}])' . preg_quote($f, '/') . '(?![\p{L}])/u';
		} else {
			$re = '/' . preg_quote($f, '/') . '/u';
		}
		if (preg_match($re, $out)) {
			if ($f === $en) continue; // same word in English
			$out = preg_replace($re, ' ' . $en . ' ', $out);
			$hits[] = $en;
		}
	}
	if (!$hits) return array($q, array());
	$out = trim(preg_replace('/\s+/u', ' ', $out));
	return array($out, array_values(array_unique($hits)));
}

// Rewrite search params before WordPress / Directorist read them.
$GLOBALS['catx_vl_orig'] = null;
$GLOBALS['catx_vl_hits'] = array();
if (!is_admin() && empty($_POST)) {
	foreach (array('q','s','keyword') as $k) {
		if (isset($_GET[$k]) && is_string($_GET[$k]) && $_GET[$k] !== '') {
			$raw = wp_unslash($_GET[$k]);
			list($nq, $hits) = catx_vl_translate_query($raw);
			if ($hits) {
				$GLOBALS['catx_vl_orig'] = $raw;
				$GLOBALS['catx_vl_hits'] = $hits;
				$_GET[$k] = $_REQUEST[$k] = wp_slash($nq);
			}
		}
	}
}

add_action('wp_enqueue_scripts', function () {
	$f = __DIR__ . '/catx-voice-lang.js';
	if (!file_exists($f)) return;
	$data = array('orig' => $GLOBALS['catx_vl_orig'], 'hits' => $GLOBALS['catx_vl_hits']);
	// Hosts whose nginx blocks /wp-content/mu-plugins/ files: inline the script instead.
	if (in_array(parse_url(home_url(), PHP_URL_HOST), array('aussieplatform.app'), true)) {
		wp_register_script('catx-voice-lang', false, array(), filemtime($f), true);
		wp_enqueue_script('catx-voice-lang');
		wp_add_inline_script('catx-voice-lang', 'var CATX_VL=' . wp_json_encode($data) . ";\n" . file_get_contents($f));
		return;
	}
	wp_enqueue_script('catx-voice-lang', content_url('mu-plugins/catx-voice-lang.js'), array(), filemtime($f), array('in_footer' => true, 'strategy' => 'defer'));
	wp_localize_script('catx-voice-lang', 'CATX_VL', array(
		'orig' => $GLOBALS['catx_vl_orig'],
		'hits' => $GLOBALS['catx_vl_hits'],
	));
}, 99);

function catx_vl_css_str() { return <<<'CSS'
<style id="catx-vl-css">
.catx-vl-wrap{position:relative;display:block}
.catx-vl-wrap>input{padding-right:46px!important;width:100%;box-sizing:border-box}
.catx-mic{position:absolute;right:6px;top:50%;transform:translateY(-50%);width:36px;height:36px;min-width:36px;border:0;border-radius:50%;background:transparent;font-size:18px;line-height:36px;padding:0;margin:0;cursor:pointer;z-index:5;color:inherit;display:flex;align-items:center;justify-content:center}
.catx-mic:hover,.catx-mic:focus-visible{background:rgba(0,0,0,.07);outline:2px solid #2563eb33}
.catx-mic.on{background:#ef4444;color:#fff;animation:catxpulse 1.1s infinite}
@keyframes catxpulse{0%{box-shadow:0 0 0 0 rgba(239,68,68,.6)}70%{box-shadow:0 0 0 12px rgba(239,68,68,0)}100%{box-shadow:0 0 0 0 rgba(239,68,68,0)}}
[dir=rtl] .catx-vl-wrap>input{padding-left:46px!important;padding-right:12px!important}[dir=rtl] .catx-mic{right:auto;left:6px}
#catx-vl-banner{position:fixed;left:12px;right:12px;bottom:calc(76px + env(safe-area-inset-bottom));z-index:99998;max-width:460px;margin:0 auto;background:#111827;color:#fff;border-radius:14px;padding:12px 14px;display:flex;gap:10px;align-items:center;font:15px/1.35 system-ui,sans-serif;box-shadow:0 8px 30px rgba(0,0,0,.3)}
#catx-vl-banner a{background:#fff;color:#111827;border-radius:999px;padding:6px 12px;text-decoration:none;font-weight:600;white-space:nowrap}
#catx-vl-banner button{background:transparent;border:0;color:#fff;font-size:20px;cursor:pointer;padding:0 4px}
#catx-vl-banner span{flex:1}
#catx-vl-switch{position:fixed;left:10px;bottom:calc(76px + env(safe-area-inset-bottom));z-index:99990;font:13px system-ui,sans-serif}
#catx-vl-switch select{border-radius:999px;padding:5px 8px;border:1px solid #ccc;background:#fff;color:#111;max-width:130px}
#catx-vl-hello{display:flex;align-items:center;gap:8px;justify-content:center;background:#ecfdf5;color:#065f46;font:600 16px/1.3 system-ui,sans-serif;padding:8px 12px;position:relative;z-index:99997}
html.catx-vl-greet body::before{content:"";display:block;height:60px}
html.catx-vl-greet #catx-vl-hello{position:fixed;left:0;right:0;top:0;height:60px;box-sizing:border-box;box-shadow:0 2px 10px rgba(0,0,0,.08)}
#catx-vl-hello button{background:transparent;border:0;font-size:20px;cursor:pointer;color:inherit}
#catx-vl-speak{position:fixed;right:12px;bottom:calc(140px + env(safe-area-inset-bottom));z-index:99989;width:44px;height:44px;border-radius:50%;border:0;background:#111827;color:#fff;font-size:20px;box-shadow:0 4px 14px rgba(0,0,0,.25);cursor:pointer}
#catx-vl-speak.on{background:#ef4444}
#catx-vl-hello button,#catx-vl-banner button{background:transparent!important;border:0!important;box-shadow:none!important;width:auto!important;height:auto!important;min-width:0!important;padding:0 6px!important;margin:0!important;color:inherit!important;font-size:20px!important;line-height:1!important;border-radius:0!important}
#catx-vl-speak{background:#111827!important;color:#fff!important;padding:0!important;min-width:0!important;line-height:44px!important;border:0!important}#catx-vl-speak.on{background:#ef4444!important}
.catx-mic{background:transparent!important;box-shadow:none!important;border:0!important;color:inherit!important}.catx-mic.on{background:#ef4444!important;color:#fff!important}
.catx-vl-note{margin:8px 0;padding:8px 12px;border-radius:10px;background:#eff6ff;color:#1e3a8a;font:14px system-ui,sans-serif}
</style>
CSS;
}
function catx_vl_css() { echo catx_vl_css_str(); echo '<script>(function(){try{if(/^\\/([a-z]{2}(-[a-z]+)?\\/)?$/i.test(location.pathname)&&!localStorage.getItem("catx_vl_greeted"))document.documentElement.classList.add("catx-vl-greet")}catch(e){}})();</script>'; }
add_action('wp_head', 'catx_vl_css', 5);

// Fallback for custom page shells that skip wp_head/wp_footer.
add_action('template_redirect', function () {
	if (is_admin() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST)) return;
	ob_start(function ($html) {
		if (stripos($html, '</body>') === false || strpos($html, 'catx-voice-lang') !== false) return $html;
		$css = catx_vl_css_str();
		$f = __DIR__ . '/catx-voice-lang.js';
		$js = '<script>var CATX_VL=' . wp_json_encode(array('orig' => $GLOBALS['catx_vl_orig'], 'hits' => $GLOBALS['catx_vl_hits'])) . ';</script><script defer id="catx-voice-lang-js" src="' . esc_url(content_url('mu-plugins/catx-voice-lang.js')) . '?ver=' . (file_exists($f) ? filemtime($f) : 1) . '"></script>';
		if (in_array(parse_url(home_url(), PHP_URL_HOST), array('aussieplatform.app'), true) && file_exists($f)) $js = '<script>var CATX_VL=' . wp_json_encode(array('orig' => $GLOBALS['catx_vl_orig'], 'hits' => $GLOBALS['catx_vl_hits'])) . ";\n" . str_replace('</script', '<\\/script', file_get_contents($f)) . '</script>';
		return preg_replace('~</body>~i', $css . str_replace(array('\\', '$'), array('\\\\', '\\$'), $js) . '</body>', $html, 1);
	});
}, 0);
