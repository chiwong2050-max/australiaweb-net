<?php
/* Plugin Name: Any-language input (t2678u, 13 Nov 2026)
 * Lets visitors write submissions in any language/script: dir=auto on fields and user text, "You can write in your own
 * language" note in the visitor's language, CJK-aware minimum lengths, language tag (_aw_input_lang) on new front-end posts
 * and comments, language-first ordering on translated pages, multilingual family-safe hold (pending, never publish),
 * nicer transliterated slugs for new non-Latin titles, and form fixes on static translated (/xx/) pages.
 * Shared copy on every multilingual site. Undo: /root/bk/multilang-input-20261113/UNDO.sh (or delete this file). */
if (!defined('ABSPATH')) exit;
define('AW_MLI_VER', '1.0');

/* ---------- helpers usable by site plugins ---------- */
/* Weighted length: CJK/Kana/Hangul characters carry ~3x the meaning of a Latin letter, so count them as 3. */
function aw_mli_len($s) {
  $s = (string) $s; $n = mb_strlen($s);
  $c = preg_match_all('/[\p{Han}\p{Hiragana}\p{Katakana}\p{Hangul}]/u', $s);
  return $n + 2 * (int) $c;
}
/* Page/UI language hint for this request (POSTed aw_lang from our JS, catx_lang cookie, referer /xx/ path). */
function aw_mli_hint() {
  $v = isset($_POST['aw_lang']) ? (string) wp_unslash($_POST['aw_lang']) : '';
  if ($v === '' && !empty($_COOKIE['catx_lang'])) $v = (string) $_COOKIE['catx_lang'];
  if ($v === '' && !empty($_SERVER['HTTP_REFERER'])) { $p = (string) parse_url($_SERVER['HTTP_REFERER'], PHP_URL_PATH); if (preg_match('#^/([a-z]{2,3}(?:-han[st])?)/#i', $p, $m)) $v = $m[1]; }
  $v = strtolower(str_replace('_', '-', substr(preg_replace('/[^A-Za-z_-]/', '', $v), 0, 12)));
  if ($v === 'zh-hans' || $v === 'zh-cn') $v = 'zh'; if (in_array($v, ['zh-tw', 'zh-hk'], true)) $v = 'zh-hant';
  return $v;
}
/* Detect the language of free text by script (+ hint for shared scripts, + small stopword check for Latin). '' when empty. */
function aw_mli_detect($s, $hint = null) {
  $s = trim(wp_strip_all_tags(html_entity_decode((string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
  if ($s === '' || !preg_match('/\p{L}/u', $s)) return '';
  if ($hint === null) $hint = aw_mli_hint();
  $h2 = substr($hint, 0, 2);
  $S = ['Han'=>2,'Hiragana'=>2,'Katakana'=>2,'Hangul'=>2,'Arabic'=>1,'Devanagari'=>1,'Cyrillic'=>1,'Greek'=>1,'Thai'=>1,'Hebrew'=>1,'Gurmukhi'=>1,'Tamil'=>1,'Bengali'=>1,'Sinhala'=>1,'Khmer'=>1,'Lao'=>1,'Myanmar'=>1,'Gujarati'=>1,'Telugu'=>1,'Malayalam'=>1,'Kannada'=>1,'Ethiopic'=>1,'Armenian'=>1,'Georgian'=>1,'Latin'=>1];
  $cnt = [];
  foreach ($S as $sc => $w) { $n = preg_match_all('/\p{' . $sc . '}/u', $s); if ($n) $cnt[$sc] = $n * $w; }
  if (!$cnt) return '';
  if (isset($cnt['Hiragana']) || isset($cnt['Katakana'])) { $cnt['Han'] = ($cnt['Han'] ?? 0) + ($cnt['Hiragana'] ?? 0) + ($cnt['Katakana'] ?? 0); $ja = true; unset($cnt['Hiragana'], $cnt['Katakana']); }
  arsort($cnt); $top = key($cnt);
  $fix = ['Hangul'=>'ko','Thai'=>'th','Hebrew'=>'he','Greek'=>'el','Gurmukhi'=>'pa','Tamil'=>'ta','Bengali'=>'bn','Sinhala'=>'si','Khmer'=>'km','Lao'=>'lo','Myanmar'=>'my','Gujarati'=>'gu','Telugu'=>'te','Malayalam'=>'ml','Kannada'=>'kn','Ethiopic'=>'am','Armenian'=>'hy','Georgian'=>'ka'];
  if (isset($fix[$top])) return $fix[$top];
  if ($top === 'Han') { if (!empty($ja)) return 'ja'; if ($hint === 'zh-hant' || $h2 === 'yu') return 'zh-hant';
    $t = preg_match_all('/[們這個說時們國學會來對過還點發後為與東車門開關書長問題歡麼準難幫實]/u', $s); $p = preg_match_all('/[们这个说时国学会来对过还点发后为与东车门开关书长问题欢么准难帮实]/u', $s);
    return $t > $p ? 'zh-hant' : 'zh'; }
  if ($top === 'Arabic') { if (in_array($h2, ['fa','ur','ps','ku'], true)) return $h2; if (preg_match('/[ٹڈڑںےھ]/u', $s)) return 'ur'; if (preg_match('/[پچژگکی]/u', $s) && !preg_match('/[ةى]/u', $s)) return 'fa'; return 'ar'; }
  if ($top === 'Devanagari') return in_array($h2, ['ne','mr'], true) ? $h2 : 'hi';
  if ($top === 'Cyrillic') { if (in_array($h2, ['uk','sr','mk','bg','kk'], true)) return $h2; return preg_match('/[ієїґІЄЇҐ]/u', $s) ? 'uk' : 'ru'; }
  /* Latin */
  if (preg_match('/[ăđơưạảấầẩẫậắằẳẵặẹẻẽếềểễệỉịọỏốồổỗộớờởỡợụủứừửữựỳỵỷỹ]/iu', $s)) return 'vi';
  $w = ' ' . mb_strtolower(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $s)) . ' ';
  $SW = ['en'=>'the and is are to of for with you my in it this that have can how what i do does find a an be or on at not your our we where who when please','es'=>'el la los las de que y en un una por para con es mi como qué','fr'=>'le la les des et est une un pour avec dans je vous mon que qui','de'=>'der die das und ist nicht ich mit für ein eine wie was zu','it'=>'il lo la gli di che e per con è una un sono come','pt'=>'o os as de que e em um uma para com não é meu como','nl'=>'de het een en van ik is niet met voor dat zijn','id'=>'dan yang di ini itu untuk dengan saya tidak ada apa bagaimana','ms'=>'dan yang di ini itu untuk dengan saya tidak ada boleh bagaimana','tl'=>'ang ng mga sa na ay ako at po ko ba paano','tr'=>'ve bir bu için ile ben nasıl değil çok','pl'=>'nie się że jest jak czy dla przez','sw'=>'na ya wa kwa ni la za katika hii'];
  $best = 'en'; $bs = 0;
  foreach ($SW as $l => $list) { $n = 0; foreach (explode(' ', $list) as $x) $n += substr_count($w, ' ' . $x . ' '); if ($n > $bs + ($l === 'en' ? 0 : ($best === 'en' ? 0 : 0))) { if ($l !== 'en' && $best === 'en' && $n <= $bs) continue; $bs = $n; $best = $l; } }
  if ($best === 'en' && $h2 && $h2 !== 'en' && isset($SW[$h2]) && $bs < 2) return $h2;
  if (in_array($best, ['id','ms'], true) && in_array($h2, ['id','ms'], true)) return $h2;
  return $best;
}
/* Multilingual family-safe / gambling / adult / abuse check. Used to HOLD (pending) a submission, never to auto-publish. */
function aw_mli_unsafe($s) {
  $t = mb_strtolower(wp_strip_all_tags(html_entity_decode((string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
  if ($t === '') return false;
  static $re = null;
  if ($re === null) {
    $nonlatin = ['赌博','赌场','博彩','娱乐城','百家乐','六合彩','时时彩','色情','成人视频','裸聊','约炮','援交','黄色网站','冰毒','賭博','賭場','成人影片','約炮','操你妈','傻逼','他妈的','肏',
      'カジノ','ギャンブル','アダルト動画','エロ動画','出会い系','風俗店','死ね',
      '카지노','토토사이트','바카라','야동','조건만남','도박','씨발','병신','개새끼',
      'كازينو','قمار','مراهنات','إباحي','اباحية','سكس','شرموطة','كس امك',
      'کازینو','پورن','سکس','جنده',
      'जुआ','कसीनो','कैसीनो','सट्टा','अश्लील','पोर्न','सेक्स वीडियो','मादरचोद','भेनचोद','चूतिया',
      'ਸੱਟਾ','ਜੂਆ','சூதாட்ட','ஆபாச','जुवा',
      'καζίνο','τζόγο','πορνό','τσόντα','γαμώ','μαλάκα',
      'казино','ставки на спорт','порно','проститутк','секс знакомств','эскорт','блять','хуй','пизд',
      'หนังโป๊','เว็บโป๊','เย็ดแม่','ไอ้สัตว์'];
    $latin = ['phim sex','gái gọi','khiêu dâm','lô đề','xóc đĩa','địt','đụ má','bokep','ngentot','kontol','bangsat','putang ina','sugal online','kumar sitesi','bahis sitesi','orospu','siktir',
      'casino en línea','apuestas deportivas','pornografía','hijo de puta','puta madre','cassino online','apostas esportivas','caralho','filho da puta','jeux d\'argent en ligne','pornographie','putain','connard','salope',
      'glücksspiel','hurensohn','fotze','gioco d\'azzardo','scommesse online','vaffanculo','stronzo','porno'];
    $a = implode('|', array_map(function ($x) { return preg_quote($x, '~'); }, $nonlatin));
    $b = implode('|', array_map(function ($x) { return preg_quote($x, '~'); }, $latin));
    $re = '~(?:' . $a . ')|(?<![\p{L}\p{N}])(?:' . $b . ')(?![\p{L}\p{N}])~u';
  }
  return (bool) preg_match($re, $t);
}
function aw_mli_frontend() {
  if ((defined('WP_CLI') && WP_CLI) || wp_doing_cron() || (defined('DOING_CRON') && DOING_CRON)) return false;
  if (is_admin() && !wp_doing_ajax()) { $s = basename($_SERVER['SCRIPT_NAME'] ?? ''); if ($s !== 'admin-post.php') return false; }
  return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}
function aw_mli_trusted() { return current_user_can('edit_others_posts') || current_user_can('moderate_comments'); }

/* ---------- 1. Hold multilingual unsafe front-end posts; nicer slugs for non-Latin titles ---------- */
add_filter('wp_insert_post_data', function ($d, $raw) {
  if (!aw_mli_frontend() || aw_mli_trusted()) return $d;
  if (in_array($d['post_type'] ?? '', ['revision','nav_menu_item','attachment','customize_changeset','wp_global_styles'], true)) return $d;
  if (in_array($d['post_status'] ?? '', ['publish','future'], true) && aw_mli_unsafe(($d['post_title'] ?? '') . ' ' . ($d['post_content'] ?? '') . ' ' . ($d['post_excerpt'] ?? ''))) $d['post_status'] = 'pending';
  /* New post whose title is non-Latin: readable transliterated slug (e.g. "bei-jing-cai-guan") instead of a long %e4%b8... slug. */
  if (empty($raw['ID']) && class_exists('Transliterator') && ($d['post_title'] ?? '') !== '' && preg_match('/[^\x00-\x7F]/', $d['post_title'])) {
    $cur = (string) ($d['post_name'] ?? '');
    if ($cur === '' || strpos($cur, '%') !== false) {
      static $tr = null; if ($tr === null) $tr = Transliterator::create('Any-Latin; Latin-ASCII; Lower()');
      $x = $tr ? $tr->transliterate(mb_substr($d['post_title'], 0, 80)) : '';
      $x = sanitize_title($x); if (strlen($x) > 70) $x = rtrim(substr($x, 0, 70), '-');
      if ($x !== '' && strpos($x, '%') === false) $d['post_name'] = wp_unique_post_slug($x, 0, ($d['post_status'] ?? '') === 'pending' ? 'publish' : ($d['post_status'] ?? 'publish'), $d['post_type'] ?? 'post', (int) ($d['post_parent'] ?? 0));
    }
  }
  return $d;
}, 100, 2);
/* Tag new front-end posts with the language they were written in. */
add_action('wp_insert_post', function ($id, $post, $update) {
  if ($update || !aw_mli_frontend() || wp_is_post_revision($id)) return;
  if (in_array($post->post_type, ['revision','nav_menu_item','attachment','customize_changeset'], true)) return;
  $l = aw_mli_detect($post->post_title . ' ' . $post->post_content);
  if ($l) update_post_meta($id, '_aw_input_lang', $l);
}, 20, 3);
/* Comments (reviews, prayer replies, community comments): hold unsafe, tag language. */
add_filter('pre_comment_approved', function ($ok, $c) {
  if ($ok === 'spam' || $ok === 'trash' || aw_mli_trusted()) return $ok;
  if (aw_mli_unsafe(($c['comment_content'] ?? '') . ' ' . ($c['comment_author'] ?? ''))) return 0;
  return $ok;
}, 100, 2);
add_action('comment_post', function ($cid, $ok, $c) {
  $l = aw_mli_detect($c['comment_content'] ?? ''); if ($l) add_comment_meta($cid, '_aw_input_lang', $l, true);
}, 20, 3);

/* ---------- 2. Language marks on output (for language-first ordering + correct direction) ---------- */
add_filter('comment_class', function ($cl, $class, $cid) { $l = get_comment_meta($cid, '_aw_input_lang', true); if ($l) $cl[] = 'aw-ul-' . sanitize_html_class($l); return $cl; }, 10, 3);
add_filter('post_class', function ($cl, $class, $pid) { $l = get_post_meta($pid, '_aw_input_lang', true); if ($l) $cl[] = 'aw-ul-' . sanitize_html_class($l); return $cl; }, 10, 3);
/* On real language pages (Polylang etc.) show matching-language comments first; others stay underneath. */
add_filter('comments_array', function ($cs) {
  $l = substr(determine_locale(), 0, 2); if (!$cs || $l === 'en' || count($cs) < 2) return $cs;
  $a = []; $b = []; foreach ($cs as $c) { (substr((string) get_comment_meta($c->comment_ID, '_aw_input_lang', true), 0, 2) === $l ? $a[] = $c : $b[] = $c); }
  return $a ? array_merge($a, $b) : $cs;
}, 50);

/* ---------- 4. Short SEO intro on submit/ask pages (option aw_mli_intro = [page_id => html]); translated pages pick it up ---------- */
add_filter('the_content', function ($c) {
  if (!is_singular('page') || !in_the_loop() || !is_main_query()) return $c;
  $id = get_queried_object_id(); if (get_the_ID() !== $id) return $c;
  $o = get_option('aw_mli_intro'); if (!is_array($o) || empty($o[$id])) return $c;
  return '<div class="aw-mli-intro">' . wp_kses_post($o[$id]) . '</div>' . $c;
}, 5);

/* ---------- 3. Front-end script ---------- */
add_action('wp_footer', function () {
  if (is_admin()) return;
  $N = ['en'=>'You can write in your own language.','zh'=>'您可以用自己的语言填写。','zh-hant'=>'您可以用自己的語言填寫。','ja'=>'ご自分の言語で書いていただけます。','ko'=>'모국어로 작성하셔도 됩니다.','de'=>'Sie können in Ihrer eigenen Sprache schreiben.','fr'=>'Vous pouvez écrire dans votre propre langue.','es'=>'Puedes escribir en tu propio idioma.','id'=>'Anda bisa menulis dalam bahasa Anda sendiri.','vi'=>'Bạn có thể viết bằng ngôn ngữ của mình.','hi'=>'आप अपनी भाषा में लिख सकते हैं।','th'=>'คุณเขียนเป็นภาษาของคุณเองได้','ms'=>'Anda boleh menulis dalam bahasa anda sendiri.','it'=>'Puoi scrivere nella tua lingua.','nl'=>'Je kunt in je eigen taal schrijven.','pt'=>'Você pode escrever no seu próprio idioma.','ar'=>'يمكنك الكتابة بلغتك.','tl'=>'Maaari kang sumulat sa sarili mong wika.','el'=>'Μπορείτε να γράψετε στη δική σας γλώσσα.','pa'=>'ਤੁਸੀਂ ਆਪਣੀ ਭਾਸ਼ਾ ਵਿੱਚ ਲਿਖ ਸਕਦੇ ਹੋ।','ne'=>'तपाईं आफ्नै भाषामा लेख्न सक्नुहुन्छ।','ur'=>'آپ اپنی زبان میں لکھ سکتے ہیں۔','fa'=>'می‌توانید به زبان خودتان بنویسید.','tr'=>'Kendi dilinizde yazabilirsiniz.','ta'=>'நீங்கள் உங்கள் சொந்த மொழியில் எழுதலாம்.','pl'=>'Możesz pisać w swoim języku.','ru'=>'Вы можете писать на своём языке.','uk'=>'Ви можете писати своєю мовою.','sw'=>'Unaweza kuandika kwa lugha yako mwenyewe.','bn'=>'আপনি নিজের ভাষায় লিখতে পারেন।','he'=>'אפשר לכתוב בשפה שלך.','km'=>'អ្នកអាចសរសេរជាភាសារបស់អ្នក។','si'=>'ඔබට ඔබේම භාෂාවෙන් ලිවිය හැක.','gu'=>'તમે તમારી પોતાની ભાષામાં લખી શકો છો.','te'=>'మీరు మీ సొంత భాషలో రాయవచ్చు.','ml'=>'നിങ്ങൾക്ക് സ്വന്തം ഭാഷയിൽ എഴുതാം.','mr'=>'तुम्ही तुमच्या भाषेत लिहू शकता.','so'=>'Waxaad ku qori kartaa luqaddaada.','yue'=>'您可以用自己的語言填寫。','ro'=>'Poți scrie în limba ta.','ha'=>'Zaka iya rubuta a cikin harshenka.','am'=>'በእርስዎ የሚኖር ቋንቋ መጻፍ ይችላሉ።','yo'=>'O le kọ ni ede tirẹ.','my'=>'သင်သည် သင့်ဘာသာစကားဖြင့် ရေးနိုင်သည်။','az'=>'Öz dilinizdə yaza bilərsiniz.','uz'=>'Siz o\'z tilingizda yozishingiz mumkin.','zu'=>'Ungabhala ngolimi lwakho.','hu'=>'A saját nyelveden is írhatsz.','cs'=>'Můžete psát ve svém vlastním jazyce.','sv'=>'Du kan skriva på ditt eget språk.','sr'=>'Можете писати на свом језику.','kk'=>'Сіз өз тіліңізде жаза аласыз.','hy'=>'Դուք կարող եք գրել ձեր սեփական լեզվով:','bg'=>'Можете да пишете на собствения си език.','da'=>'Du kan skrive på dit eget sprog.','fi'=>'Voit kirjoittaa omalla kielelläsi.','no'=>'Du kan skrive på ditt eget språk.','sk'=>'Môžete písať vo svojom jazyku.','hr'=>'Možete pisati na svom jeziku.','ka'=>'თქვენ შეგიძლიათ დაწეროთ თქვენს ენაზე.','lt'=>'Galite rašyti savo kalba.','lv'=>'Tu vari rakstīt savā valodā.'];
  ?>
<style id="aw-mli-css">input:not([type=email]):not([type=url]):not([type=tel]):not([type=number]):not([type=password]),textarea{unicode-bidi:plaintext}.comment-content,.bbp-reply-content,.bbp-topic-content,[class*="aw-ul-"] .entry-content{unicode-bidi:plaintext}.aw-mli-note{display:block;font-size:.85em;opacity:.8;margin:.25em 0 .4em}</style>
<script id="aw-mli-js">(function(){var D=document,N=<?php echo wp_json_encode($N, JSON_UNESCAPED_UNICODE); ?>;
function norm(l){l=(l||'').toLowerCase().replace('_','-');if(!l)return'';if(/^zh-(hant|tw|hk|mo)/.test(l))return'zh-hant';if(/^(fil)/.test(l))return'tl';var b=l.split('-')[0];return b==='zh'?'zh':b;}
var bar=D.querySelector('.awi18n-bar'),hl=norm(D.documentElement.getAttribute('lang')),ck=(D.cookie.match(/(?:^|;\s*)catx_lang=([A-Za-z_-]+)/)||[])[1],nav=norm((navigator.languages&&navigator.languages[0])||navigator.language);
var L=(hl&&hl!=='en')?hl:(ck&&norm(ck)!=='en'?norm(ck):(nav&&nav!=='en'?nav:'en'));
var cjk=/[\u3040-\u30ff\u3400-\u9fff\uf900-\ufaff\uac00-\ud7af]/;
function fieldOk(e){var t=(e.getAttribute('type')||'text').toLowerCase();return e.tagName==='TEXTAREA'||['text','search',''].indexOf(t)>=0;}
function prep(root){
 [].forEach.call(root.querySelectorAll('input,textarea'),function(e){if(!fieldOk(e)||e.hasAttribute('data-aw-mli'))return;e.setAttribute('data-aw-mli','1');if(!e.hasAttribute('dir'))e.setAttribute('dir','auto');
  var m=parseInt(e.getAttribute('minlength')||'0',10);if(m>3){e.setAttribute('data-aw-min',m);e.addEventListener('input',function(){var v=e.value||'',c=(v.match(/[\u3040-\u30ff\u3400-\u9fff\uf900-\ufaff\uac00-\ud7af]/g)||[]).length;e.minLength=Math.max(1,m-2*c);});}});
 [].forEach.call(root.querySelectorAll('.comment-content,.bbp-reply-content,.bbp-topic-content,[class*="aw-ul-"]'),function(e){if(!e.hasAttribute('dir'))e.setAttribute('dir','auto');});
 [].forEach.call(root.querySelectorAll('form'),function(f){if((f.getAttribute('method')||'get').toLowerCase()!=='post')return;
  if(!f.querySelector('input[name=aw_lang]')){var h=D.createElement('input');h.type='hidden';h.name='aw_lang';h.value=L;f.appendChild(h);}
  var ta=f.querySelector('textarea')||f.querySelector('input[name=title],input[name=post_title],input[name=listing_title],input[name=awqa_q]');
  if(ta&&!f.querySelector('.aw-mli-note')&&L!=='en'&&N[L]){var s=D.createElement('small');s.className='aw-mli-note';s.lang=L;s.dir='auto';s.setAttribute('translate','no');s.textContent='🌐 '+N[L];ta.insertAdjacentElement('afterend',s);}
 });}
/* Static translated copies (/xx/...): post to the live English address and refresh one-time form tokens on first use. */
var lp=bar&&location.pathname.match(/^\/(zh-hant|zh|ja|ko|de|fr|es|id|vi|hi|th|ms|it|nl|pt|ar|tl|el|pa|ne|ur|fa|tr|ta|pl|ru|uk|sw|bn|mr|te|he|ro|ha|am|yo|my|az|uz|zu|so|km|si|hu|cs|sv|sr|kk|hy|bg|da|fi|no|sk|hr|ka|lt|lv)(\/.*)$/);
function fixStatic(){if(!lp)return;var en=lp[2],forms=[].filter.call(D.querySelectorAll('form'),function(f){return (f.getAttribute('method')||'get').toLowerCase()==='post';});if(!forms.length)return;
 forms.forEach(function(f){var a=f.getAttribute('action');if(a===null||a===''||a==='#'||a.indexOf(location.pathname)===0||a.indexOf(location.origin+'/'+lp[1]+'/')===0){f.setAttribute('action',en+(a&&a.indexOf('#')>=0?a.slice(a.indexOf('#')):''));}});
 var done=0;function refresh(){if(done)return;done=1;fetch(en,{credentials:'same-origin'}).then(function(r){return r.text();}).then(function(t){var d=new DOMParser().parseFromString(t,'text/html'),ef=[].filter.call(d.querySelectorAll('form'),function(f){return (f.getAttribute('method')||'get').toLowerCase()==='post';});
  forms.forEach(function(f,i){var g=(f.id&&d.getElementById(f.id))||ef[i];if(!g)return;[].forEach.call(g.querySelectorAll('input[type=hidden][name]'),function(x){var n=x.getAttribute('name');if(/^(catx_hp|catx_ts|aw_lang|lang|url)$/.test(n))return;var y=f.querySelector('input[type=hidden][name="'+n.replace(/"/g,'')+'"]');if(y)y.value=x.value;});});}).catch(function(){});}
 forms.forEach(function(f){f.addEventListener('focusin',refresh,{once:true});});}
/* Language-first: on a language page, lift items written in that language to the top of their own list. */
function langFirst(){if(!L||L==='en')return;var c='aw-ul-'+L;var seen=[];[].forEach.call(D.querySelectorAll('.'+c),function(e){var p=e.parentNode;if(!p||seen.indexOf(p)>=0)return;seen.push(p);var first=null;[].forEach.call(p.children,function(k){if(!first&&!k.classList.contains(c)&&/aw-ul-/.test(k.className))first=k;});if(!first)return;[].slice.call(p.children).forEach(function(k){if(k.classList.contains(c))p.insertBefore(k,first);});});}
function go(){prep(D);fixStatic();langFirst();}
if(D.readyState==='loading')D.addEventListener('DOMContentLoaded',go);else go();
var tm=0;if(window.MutationObserver)new MutationObserver(function(){if(tm)return;tm=setTimeout(function(){tm=0;prep(D);},400);}).observe(D.body||D.documentElement,{childList:true,subtree:true});
})();</script>
<?php
}, 98);
