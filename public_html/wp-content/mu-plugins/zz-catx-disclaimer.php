<?php
/* Plugin Name: CATX site disclaimer (footer line + /disclaimer page). Added 2026-11-01. */
if ( ! defined( 'ABSPATH' ) ) exit;
function catxd_cfg() {
	$h = strtolower( preg_replace( '/^www\./', '', parse_url( home_url(), PHP_URL_HOST ) ) );
	$T = array( // topic => [footer sentence about the info, extra page section]
	'travel'   => array( 'Places, prices, opening hours and travel details come from open data and the public and may be incomplete, out of date or wrong. Always check with the business or official source before you travel or book.', 'Opening hours, prices, roads and conditions change often. Check with the business, park or official source before you travel, and follow local safety advice.' ),
	'stay'     => array( 'Accommodation details, prices and availability come from open data, partners and the public and may be out of date or wrong. Always confirm with the property or booking site before you book.', 'Prices, availability and facilities are set by the property or booking site, not by us. Confirm everything with them before you pay. Bookings are made with the third party under their terms.' ),
	'local'    => array( 'Business and place listings come from open data and the public and may be incomplete, out of date or wrong. Always check with the business before you visit or rely on it.', 'A listing here is not a recommendation or endorsement. Check details such as hours, prices, licences and reviews directly with the business.' ),
	'food'     => array( 'Restaurant, menu, price and opening-hour details come from open data and the public and may be out of date or wrong. Check with the venue before you go, especially about allergies and dietary needs.', 'If you have an allergy or special diet, always ask the venue directly. We cannot confirm ingredients, hygiene or food safety.' ),
	'bbq'      => array( 'BBQ, park and facility details come from open data and the public and may be out of date or wrong. Facilities can be closed, broken or busy. Check local rules and fire bans before you cook.', 'Public facilities are run by councils and park authorities, not by us. Check fire bans, local rules and conditions before you go, and follow safety advice.' ),
	'childcare'=> array( 'Childcare service details come from open data and the public and may be incomplete or out of date. A listing is not a recommendation. Always check licensing, ratings and fees directly with the service.', 'A listing here is not a recommendation. Always check the service\'s approval, quality rating, staff checks, fees and vacancies directly with the provider and the official regulator before you enrol.' ),
	'carer'    => array( 'Carer and care service details come from the public and open data and are not checked by us. A listing is not a recommendation. Always check credentials, screening checks and references yourself.', 'We do not employ, vet or recommend any carer or service. Always check identity, qualifications, police and worker screening checks, insurance and references yourself before you arrange care.' ),
	'care'     => array( 'Care and support information comes from open data and the public and may be incomplete or out of date. It is not medical or professional advice. In an emergency call 000 (or your local emergency number).', 'This site is not medical, health or professional advice and is not a crisis service. In an emergency call 000 in Australia or your local emergency number. Talk to a qualified health professional about your own situation.' ),
	'health'   => array( 'Health and wellbeing information here is general only and may be incomplete or out of date. It is not medical advice. In an emergency call 000 (or your local emergency number).', 'Content here is general information only and is not medical, psychological or professional advice. It is not a crisis service. In an emergency call 000 in Australia or your local emergency number. Speak to a qualified health professional about your own situation.' ),
	'therapy'  => array( 'Practitioner and therapy listings come from open data and the public and are not checked by us. A listing is not a recommendation or medical advice. Check qualifications and registration directly with the practitioner.', 'We do not check, recommend or endorse any practitioner. Therapies listed are not a replacement for medical care. Check qualifications, registration and insurance directly, and see a doctor about any health concern. In an emergency call 000.' ),
	'deals'    => array( 'Deals, prices and stock come from retailers and the public and can change or end at any time. Always check the final price and terms on the retailer\'s site before you buy.', 'Prices, stock and offers are set by the retailer and can change without notice. Some links may be affiliate links, which means we may earn a small commission at no extra cost to you. Buying is between you and the retailer.' ),
	'faith'    => array( 'Church, event and faith content comes from open data and the public and may be out of date or wrong. Check service times and details directly with the church or group.', 'Listings are not an endorsement of any church, group or teaching. Check service times, safety practices and details directly with the group.' ),
	'music'    => array( 'Music and audio content is for general wellbeing and enjoyment only. It is not medical or professional advice or treatment. In an emergency call 000 (or your local emergency number).', 'Audio here is not a treatment for any condition and is not a crisis service. If you are struggling, speak to a health professional or call Lifeline on 13 11 14. In an emergency call 000.' ),
	'audio'    => array( 'Audio, stories and content come from many sources and may contain mistakes. Use at your own discretion.', 'Content is for general enjoyment and information. Some content may come from third parties or be created with AI and may contain mistakes.' ),
	'dating'   => array( 'Profiles and messages come from members and are not checked by us. Never send money to someone you have not met, meet in a public place and tell a friend. Use at your own risk.', 'We do not run background checks on members. Never send money or personal financial details, meet in a public place, tell someone where you are going, and report anything suspicious. If you feel unsafe, call 000.' ),
	'social'   => array( 'Posts and listings come from members and the public and are not checked by us. Be careful about meeting people or sharing personal details.', 'Members are responsible for what they post. Do not share personal or financial details with people you do not know, meet in public places, and report anything unsafe.' ),
	'education'=> array( 'Course, tutor and study information comes from open data, AI tools and the public and may be wrong or out of date. Check details with the school, tutor or official source before you enrol or pay.', 'We do not check or recommend any tutor or provider. Check qualifications, working-with-children checks and fees directly. AI answers can be wrong, so check important facts.' ),
	'tools'    => array( 'Tools, calculators and results are for general use only and may contain mistakes. Check important results yourself before you rely on them.', 'Results from calculators and tools are estimates only and are not financial, legal or professional advice. Check anything important with a qualified person.' ),
	'facts'    => array( 'Facts and content may contain mistakes or be out of date. Check important facts with a trusted source.', 'Some content may be created or summarised with AI and may contain mistakes. Check important facts with a trusted source.' ),
	'business' => array( 'Business information and tools are general only and may be incomplete or out of date. They are not financial, legal or tax advice.', 'Nothing here is financial, legal or tax advice. Check with a qualified adviser before you make business decisions.' ),
	'pets'     => array( 'Posts and pet information come from members and the public and are not checked by us. It is not veterinary advice. See a vet about your pet\'s health.', 'Nothing here is veterinary advice. If your pet is unwell, see a vet.' ),
	'tv'       => array( 'Channel, stream and schedule details come from public sources and may change or stop working at any time.', 'Streams and channels are provided by third parties. We do not host them and cannot guarantee they work or are available in your area.' ),
	'search'   => array( 'Search results come from open data and third parties and may be incomplete, out of date or wrong. Check with the source before you rely on them.', 'Results link to third-party sites we do not control.' ),
	);
	$D = array(
	'australiaweb.net'=>'travel','aroundoz.xyz'=>'travel','ausstay.app'=>'stay','aussieplatform.app'=>'local','localau.app'=>'local','localaus.xyz'=>'local','localusa.app'=>'local','findinaus.xyz'=>'local','web-sites.cn'=>'local','kumbivo.com'=>'local','aussiefinder.app'=>'local',
	'eatzap.app'=>'food','groopza.com'=>'food','aussiebbq.app'=>'bbq','openchildcare.org'=>'childcare','findacarer.app'=>'carer','opencare.help'=>'care',
	'beautytherapy.app'=>'therapy','massagetherapy.place'=>'therapy','therapies.place'=>'therapy','reiki.cn'=>'therapy','mentalhealthmusic.app'=>'music',
	'dealscout.bargains'=>'deals','ourfaith.app'=>'faith','pocketfaith.app'=>'faith','listenaudio.app'=>'audio','88flirt.com'=>'dating','volo.social'=>'social','mysidelink.com'=>'social',
	'educonnect.study'=>'education','everydaytools.fyi'=>'tools','funfacts.zone'=>'facts','smartbizgo.app'=>'business','meow.community'=>'pets','aussietv.app'=>'tv','aussiesearch.app'=>'search',
	);
	$t = $D[ $h ] ?? 'local';
	$mail = in_array( $h, array( 'groopza.com', 'kumbivo.com', 'openchildcare.org' ), true ) ? '' : 'support@' . $h;
	return array( 'host' => $h, 'topic' => $t, 'foot' => $T[ $t ][0], 'extra' => $T[ $t ][1], 'mail' => $mail );
}
function catxd_lang() {
	$p = trim( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH ), '/' );
	$s = strtolower( explode( '/', $p )[0] ?? '' );
	if ( preg_match( '/^(zh-hant|zh|ja|ko|es|vi|ar|hi|id|fr|de|it|pt|th|ms|tl|nl|el|bn|fa|tr|ru|pl)$/', $s ) ) return $s;
	if ( ! empty( $_GET['lang'] ) ) return strtolower( substr( preg_replace( '/[^a-zA-Z-]/', '', $_GET['lang'] ), 0, 7 ) );
	$l = strtolower( str_replace( '_', '-', determine_locale() ) );
	return 0 === strpos( $l, 'zh-tw' ) || 0 === strpos( $l, 'zh-hk' ) ? 'zh-hant' : substr( $l, 0, 2 );
}
function catxd_tr( $l ) {
	$x = array(
	'zh' => '信息来自公开数据和公众，可能不完整、过时或有误。依赖前请务必向提供者核实。风险自负。',
	'zh-hant' => '資訊來自公開資料和公眾，可能不完整、過時或有誤。依賴前請務必向提供者核實。風險自負。',
	'ja' => '情報はオープンデータや一般の方から提供されたもので、不完全・古い・誤っている場合があります。ご利用前に必ず提供者にご確認ください。ご利用は自己責任でお願いします。',
	'ko' => '정보는 공개 데이터와 일반인으로부터 제공되며 불완전하거나 오래되었거나 틀릴 수 있습니다. 이용 전 반드시 제공자에게 확인하세요. 이용에 따른 책임은 본인에게 있습니다.',
	'es' => 'La información proviene de datos abiertos y del público y puede estar incompleta, desactualizada o ser incorrecta. Verifica siempre con el proveedor antes de confiar en ella. Úsala bajo tu propia responsabilidad.',
	'vi' => 'Thông tin lấy từ dữ liệu mở và cộng đồng, có thể chưa đầy đủ, đã cũ hoặc sai. Hãy luôn kiểm tra với nhà cung cấp trước khi sử dụng. Bạn tự chịu rủi ro khi sử dụng.',
	'ar' => 'تأتي المعلومات من بيانات مفتوحة ومن الجمهور وقد تكون ناقصة أو قديمة أو خاطئة. تحقّق دائمًا مع مقدّم الخدمة قبل الاعتماد عليها. الاستخدام على مسؤوليتك الخاصة.',
	'hi' => 'जानकारी ओपन डेटा और लोगों से आती है और अधूरी, पुरानी या गलत हो सकती है। भरोसा करने से पहले हमेशा प्रदाता से जाँच करें। अपने जोखिम पर उपयोग करें।',
	'id' => 'Informasi berasal dari data terbuka dan publik, dan mungkin tidak lengkap, usang, atau salah. Selalu periksa dengan penyedia sebelum mengandalkannya. Gunakan dengan risiko Anda sendiri.',
	'ms' => 'Maklumat datang daripada data terbuka dan orang ramai dan mungkin tidak lengkap, lapuk atau salah. Sentiasa semak dengan penyedia sebelum bergantung padanya. Gunakan atas risiko sendiri.',
	'fr' => 'Les informations proviennent de données ouvertes et du public et peuvent être incomplètes, obsolètes ou erronées. Vérifiez toujours auprès du fournisseur avant de vous y fier. Utilisation à vos propres risques.',
	'de' => 'Die Informationen stammen aus offenen Daten und von der Öffentlichkeit und können unvollständig, veraltet oder falsch sein. Prüfen Sie sie immer beim Anbieter, bevor Sie sich darauf verlassen. Nutzung auf eigene Gefahr.',
	'it' => 'Le informazioni provengono da dati aperti e dal pubblico e possono essere incomplete, non aggiornate o errate. Verifica sempre con il fornitore prima di farvi affidamento. Uso a tuo rischio.',
	'pt' => 'As informações vêm de dados abertos e do público e podem estar incompletas, desatualizadas ou erradas. Confirme sempre com o fornecedor antes de confiar nelas. Use por sua conta e risco.',
	'nl' => 'Informatie komt uit open data en van het publiek en kan onvolledig, verouderd of onjuist zijn. Controleer altijd bij de aanbieder voordat je erop vertrouwt. Gebruik op eigen risico.',
	'th' => 'ข้อมูลมาจากข้อมูลเปิดและสาธารณะ อาจไม่ครบถ้วน ล้าสมัย หรือไม่ถูกต้อง โปรดตรวจสอบกับผู้ให้บริการก่อนใช้งานเสมอ ใช้งานโดยยอมรับความเสี่ยงเอง',
	'tl' => 'Ang impormasyon ay mula sa open data at sa publiko at maaaring kulang, luma o mali. Laging suriin sa provider bago umasa rito. Gamitin sa sarili mong panganib.',
	'el' => 'Οι πληροφορίες προέρχονται από ανοιχτά δεδομένα και το κοινό και μπορεί να είναι ελλιπείς, παλιές ή λανθασμένες. Ελέγχετε πάντα με τον πάροχο. Χρήση με δική σας ευθύνη.',
	'tr' => 'Bilgiler açık veriler ve kamudan gelir; eksik, güncel olmayan veya yanlış olabilir. Güvenmeden önce her zaman sağlayıcıyla kontrol edin. Kullanım riski size aittir.',
	'ru' => 'Информация взята из открытых данных и от пользователей и может быть неполной, устаревшей или неверной. Всегда уточняйте у поставщика. Используйте на свой риск.',
	);
	return $x[ $l ] ?? '';
}
function catxd_html() {
	$c = catxd_cfg(); $l = catxd_lang(); $tr = ( 'en' !== $l ) ? catxd_tr( $l ) : '';
	$txt = $tr ? $tr : $c['foot'] . ' Use at your own risk.';
	$lnk = array( 'zh'=>'免责声明','zh-hant'=>'免責聲明','ja'=>'免責事項','ko'=>'면책 조항','es'=>'Aviso legal','vi'=>'Miễn trừ trách nhiệm','fr'=>'Avertissement','de'=>'Haftungsausschluss' );
	return '<div class="catx-disclaimer" style="clear:both;max-width:960px;margin:12px auto 70px;padding:8px 14px;font:12px/1.5 system-ui,sans-serif;color:#64748b;text-align:center">' . esc_html( $txt ) . ' <a href="' . esc_url( home_url( '/disclaimer/' ) ) . '" style="color:inherit;text-decoration:underline">' . esc_html( $lnk[ $l ] ?? 'Disclaimer & terms' ) . '</a></div>';
}
add_action( 'wp_footer', function () { if ( ! is_admin() ) echo catxd_html(); }, 999 );
add_action( 'init', function () {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) || preg_match( '#^/(wp-json|wp-admin|xmlrpc|wp-login)#', $_SERVER['REQUEST_URI'] ?? '' ) ) return;
	$p = rtrim( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH ), '/' );
	if ( '/disclaimer' === $p && in_array( catxd_cfg()['host'], array( 'aussiebbq.app', 'opencare.help' ), true ) ) {
		$c = catxd_cfg(); $n = esc_html( get_bloginfo( 'name' ) ); status_header( 200 ); header( 'Content-Type: text/html; charset=utf-8' );
		echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Disclaimer &amp; terms of use | ' . $n . '</title><link rel="canonical" href="' . esc_url( home_url( '/disclaimer' ) ) . '"><style>body{font:16px/1.6 system-ui,sans-serif;max-width:760px;margin:0 auto;padding:20px;color:#1e293b}h2{font-size:1.15rem;margin-top:1.6em}a{color:#2563eb}</style></head><body><p><a href="/">&larr; ' . $n . '</a></p><h1>Disclaimer &amp; terms of use</h1>' . catxd_vd( catxd_content( $c ) ) . '</body></html>';
		exit;
	}
	ob_start( function ( $h ) {
		if ( 503 === http_response_code() || false !== strpos( $h, 'catx-disclaimer' ) || false === stripos( $h, '</body>' ) ) return $h;
		$i = strripos( $h, '</body>' ); return substr( $h, 0, $i ) . catxd_html() . substr( $h, $i );
	} );
}, -1000 );
function catxd_content( $c ) {
	$site = esc_html( get_bloginfo( 'name' ) ?: $c['host'] );
	$mail = $c['mail'] ? 'email <a href="mailto:' . $c['mail'] . '">' . $c['mail'] . '</a> or use the Feedback button on the site' : 'use the Feedback or contact option on the site';
	$extra = '';
	if ( 'roadbreakmap.com' === $c['host'] ) $extra = '';
	return "<!-- catx-disclaimer v1 -->\n<p><em>Last updated 1 November 2026.</em> This page explains, in plain English, how to use $site sensibly. It is general information, not legal advice.</p>
<h2>Information may be wrong or out of date</h2><p>" . esc_html( $c['foot'] ) . " We try to keep things accurate, but we cannot promise that anything on this site is complete, current or correct.</p>
<h2>Check before you rely on it</h2><p>" . esc_html( $c['extra'] ) . "</p>
<h2>Voice search and driving</h2><p>Voice search (🎤) and location features are for convenience only. Do not use this site while driving – pull over somewhere safe or ask a passenger. Always obey road rules and road signs.</p><h2>Use at your own risk</h2><p>You use this site and its information at your own risk. To the extent the law allows, we are not responsible for any loss, damage, cost or inconvenience that comes from using it or relying on it, including a place being closed, a service not being available, or details being wrong. Nothing here takes away rights you have under Australian Consumer Law.</p>
<h2>Other websites and businesses</h2><p>We link to other websites, apps and businesses. We do not control them and are not responsible for their content, products, prices or services. Some links may be affiliate or referral links, which means we may earn a small commission at no extra cost to you.</p>
<h2>Content from users</h2><p>Some listings, reviews and posts are added by members of the public. They are their own views, not ours. Please be kind, honest and family-friendly, and report anything wrong or unsafe.</p>
<h2>Data credits</h2><p>Some information comes from open data, such as OpenStreetMap contributors (ODbL), government open data and other public sources, used under their licences. Credits are shown on the pages that use them. All trademarks belong to their owners.</p>
<h2>Changes</h2><p>We may update this site and this page at any time.</p>
<h2>Contact us</h2><p>Spotted a mistake or want something removed? Please $mail and we will look at it.</p>";
}
add_action( 'init', function () {
	if ( get_option( 'catxd_v' ) === '1' ) return;
	update_option( 'catxd_v', '1', false );
	$c = catxd_cfg();
	$pg = get_page_by_path( 'disclaimer', OBJECT, 'page' );
	if ( $pg ) {
		if ( false === strpos( $pg->post_content, 'catx-disclaimer v1' ) ) { update_option( 'catxd_skip', $pg->ID, false ); return; } // leave someone else's page alone
		wp_update_post( array( 'ID' => $pg->ID, 'post_content' => catxd_content( $c ) ) ); return;
	}
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'disclaimer', 'post_title' => 'Disclaimer & terms of use', 'post_content' => catxd_content( $c ), 'comment_status' => 'closed' ) );
	if ( $id && ! is_wp_error( $id ) ) update_option( 'catxd_page', $id, false );
}, 20 );

/* catx-vd: translated "Voice search and driving" paragraph (added 2026-11-01) */
function catxd_vd( $html ) {
	$en = '<h2>Voice search and driving</h2><p>Voice search (🎤) and location features are for convenience only. Do not use this site while driving – pull over somewhere safe or ask a passenger. Always obey road rules and road signs.</p>';
	if ( strpos( $html, 'Voice search and driving' ) === false ) {
		if ( strpos( $html, 'catx-disclaimer v1' ) === false || strpos( $html, '<h2>Use at your own risk</h2>' ) === false ) return $html;
		$html = str_replace( '<h2>Use at your own risk</h2>', $en . "\n<h2>Use at your own risk</h2>", $html );
	}
	$l = function_exists( 'catxd_lang' ) ? catxd_lang() : 'en';
	$T = array(
	'zh' => array( '语音搜索与驾驶', '语音搜索（🎤）和定位功能仅为方便使用。驾驶时请勿使用本网站——请在安全的地方停车或请乘客帮忙。请始终遵守交通规则和道路标志。' ),
	'zh-hant' => array( '語音搜尋與駕駛', '語音搜尋（🎤）和定位功能僅為方便使用。駕駛時請勿使用本網站——請在安全的地方停車或請乘客幫忙。請始終遵守交通規則和道路標誌。' ),
	'ja' => array( '音声検索と運転', '音声検索（🎤）と位置情報機能は便利のためのものです。運転中は本サイトを使用しないでください。安全な場所に停車するか、同乗者に頼んでください。常に交通規則と道路標識に従ってください。' ),
	'ko' => array( '음성 검색과 운전', '음성 검색(🎤)과 위치 기능은 편의를 위한 것입니다. 운전 중에는 이 사이트를 사용하지 마세요. 안전한 곳에 정차하거나 동승자에게 부탁하세요. 항상 교통 법규와 도로 표지판을 지키세요.' ),
	'es' => array( 'Búsqueda por voz y conducción', 'La búsqueda por voz (🎤) y las funciones de ubicación son solo para tu comodidad. No uses este sitio mientras conduces: detente en un lugar seguro o pide ayuda a un pasajero. Respeta siempre las normas y señales de tráfico.' ),
	'vi' => array( 'Tìm kiếm bằng giọng nói và lái xe', 'Tìm kiếm bằng giọng nói (🎤) và tính năng vị trí chỉ để tiện lợi. Không sử dụng trang này khi đang lái xe – hãy dừng xe ở nơi an toàn hoặc nhờ hành khách. Luôn tuân thủ luật và biển báo giao thông.' ),
	'ar' => array( 'البحث الصوتي والقيادة', 'البحث الصوتي (🎤) وميزات الموقع للتسهيل فقط. لا تستخدم هذا الموقع أثناء القيادة – توقف في مكان آمن أو اطلب المساعدة من أحد الركاب. التزم دائمًا بقواعد المرور وإشاراته.' ),
	'hi' => array( 'वॉइस सर्च और ड्राइविंग', 'वॉइस सर्च (🎤) और लोकेशन सुविधाएँ केवल सुविधा के लिए हैं। गाड़ी चलाते समय इस साइट का उपयोग न करें – किसी सुरक्षित जगह रुकें या किसी यात्री से मदद लें। हमेशा यातायात नियमों और संकेतों का पालन करें।' ),
	'id' => array( 'Pencarian suara dan berkendara', 'Pencarian suara (🎤) dan fitur lokasi hanya untuk kemudahan. Jangan gunakan situs ini saat berkendara – menepilah di tempat yang aman atau minta bantuan penumpang. Selalu patuhi peraturan dan rambu lalu lintas.' ),
	'ms' => array( 'Carian suara dan memandu', 'Carian suara (🎤) dan ciri lokasi hanya untuk kemudahan. Jangan gunakan laman ini semasa memandu – berhenti di tempat selamat atau minta bantuan penumpang. Sentiasa patuhi peraturan dan papan tanda jalan raya.' ),
	'fr' => array( 'Recherche vocale et conduite', 'La recherche vocale (🎤) et les fonctions de localisation sont uniquement pratiques. N’utilisez pas ce site en conduisant : arrêtez-vous dans un endroit sûr ou demandez à un passager. Respectez toujours le code de la route et la signalisation.' ),
	'de' => array( 'Sprachsuche und Autofahren', 'Sprachsuche (🎤) und Standortfunktionen dienen nur der Bequemlichkeit. Nutzen Sie diese Website nicht während der Fahrt – halten Sie an einem sicheren Ort an oder bitten Sie einen Mitfahrer. Beachten Sie stets die Verkehrsregeln und Verkehrszeichen.' ),
	'it' => array( 'Ricerca vocale e guida', 'La ricerca vocale (🎤) e le funzioni di posizione servono solo per comodità. Non usare questo sito mentre guidi: fermati in un luogo sicuro o chiedi a un passeggero. Rispetta sempre il codice della strada e la segnaletica.' ),
	'pt' => array( 'Pesquisa por voz e condução', 'A pesquisa por voz (🎤) e os recursos de localização são apenas para conveniência. Não use este site enquanto dirige – pare em um local seguro ou peça ajuda a um passageiro. Respeite sempre as regras e a sinalização de trânsito.' ),
	'nl' => array( 'Spraakzoeken en autorijden', 'Spraakzoeken (🎤) en locatiefuncties zijn alleen voor het gemak. Gebruik deze site niet tijdens het rijden – stop op een veilige plek of vraag een passagier. Houd je altijd aan de verkeersregels en verkeersborden.' ),
	'th' => array( 'การค้นหาด้วยเสียงและการขับขี่', 'การค้นหาด้วยเสียง (🎤) และฟีเจอร์ตำแหน่งมีไว้เพื่อความสะดวกเท่านั้น ห้ามใช้เว็บไซต์นี้ขณะขับรถ – จอดรถในที่ปลอดภัยหรือขอให้ผู้โดยสารช่วย ปฏิบัติตามกฎจราจรและป้ายจราจรเสมอ' ),
	'tl' => array( 'Voice search at pagmamaneho', 'Ang voice search (🎤) at mga feature ng lokasyon ay para lamang sa kaginhawahan. Huwag gamitin ang site na ito habang nagmamaneho – huminto sa ligtas na lugar o magpatulong sa pasahero. Laging sundin ang mga patakaran at karatula sa kalsada.' ),
	'el' => array( 'Φωνητική αναζήτηση και οδήγηση', 'Η φωνητική αναζήτηση (🎤) και οι λειτουργίες τοποθεσίας υπάρχουν μόνο για διευκόλυνση. Μη χρησιμοποιείτε αυτόν τον ιστότοπο ενώ οδηγείτε – σταματήστε σε ασφαλές σημείο ή ζητήστε από έναν συνεπιβάτη. Τηρείτε πάντα τον ΚΟΚ και τις πινακίδες.' ),
	'tr' => array( 'Sesli arama ve araç kullanma', 'Sesli arama (🎤) ve konum özellikleri yalnızca kolaylık içindir. Araç kullanırken bu siteyi kullanmayın – güvenli bir yerde durun veya bir yolcudan yardım isteyin. Her zaman trafik kurallarına ve işaretlerine uyun.' ),
	'ru' => array( 'Голосовой поиск и вождение', 'Голосовой поиск (🎤) и функции геолокации предназначены только для удобства. Не пользуйтесь сайтом за рулём – остановитесь в безопасном месте или попросите пассажира. Всегда соблюдайте правила дорожного движения и дорожные знаки.' ),
	'bn' => array( 'ভয়েস সার্চ ও গাড়ি চালানো', 'ভয়েস সার্চ (🎤) ও লোকেশন সুবিধা শুধু সুবিধার জন্য। গাড়ি চালানোর সময় এই সাইট ব্যবহার করবেন না – নিরাপদ জায়গায় থামুন বা কোনো যাত্রীর সাহায্য নিন। সবসময় ট্রাফিক নিয়ম ও চিহ্ন মেনে চলুন।' ),
	'fa' => array( 'جستجوی صوتی و رانندگی', 'جستجوی صوتی (🎤) و امکانات مکان‌یابی فقط برای راحتی است. هنگام رانندگی از این سایت استفاده نکنید – در جای امنی توقف کنید یا از یک سرنشین کمک بخواهید. همیشه قوانین و تابلوهای راهنمایی و رانندگی را رعایت کنید.' ),
	'pl' => array( 'Wyszukiwanie głosowe a jazda', 'Wyszukiwanie głosowe (🎤) i funkcje lokalizacji służą wyłącznie wygodzie. Nie korzystaj z tej strony podczas jazdy – zatrzymaj się w bezpiecznym miejscu lub poproś pasażera. Zawsze przestrzegaj przepisów i znaków drogowych.' ),
	);
	if ( ! isset( $T[ $l ] ) ) return $html;
	$rtl = in_array( $l, array( 'ar', 'fa' ), true ) ? ' dir="rtl"' : '';
	$new = '<h2 lang="' . $l . '"' . $rtl . '>' . esc_html( $T[ $l ][0] ) . '</h2><p lang="' . $l . '"' . $rtl . '>' . esc_html( $T[ $l ][1] ) . '</p>';
	$out = str_replace( $en, $new, $html );
	if ( $out === $html ) $out = preg_replace( '#<h2>\s*Voice search and driving\s*</h2>\s*<p>.*?</p>#su', $new, $html, 1 );
	return $out;
}
add_filter( 'the_content', 'catxd_vd', 20 );
