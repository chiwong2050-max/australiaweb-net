<?php
/* Plugin Name: AW Events router + importer (pt273u). Rollback: delete this file, run aw_evi_purge via wp, flush rewrites. */
if(!defined('ABSPATH'))exit;
define('AW_EV_PAGE',16);
define('AW_EV_MON',['january','february','march','april','may','june','july','august','september','october','november','december']);
define('AW_EV_CATMAP',['festivals'=>'festival','festival'=>'festival','music-arts'=>'music-arts','food-wine'=>'food-wine','sport'=>'sport','family'=>'family','markets'=>'markets','outdoors'=>'outdoors','culture'=>'culture','business'=>'business','other'=>'other']);
define('AW_EV_STN',['nsw'=>'New South Wales','vic'=>'Victoria','qld'=>'Queensland','wa'=>'Western Australia','sa'=>'South Australia','tas'=>'Tasmania','act'=>'Australian Capital Territory','nt'=>'Northern Territory']);
define('AW_EV_FEAT',['white-night'=>['White Night Melbourne','VIC','varies by year, check the official site','white night'],'bleach-festival'=>['Bleach* Festival','QLD','varies by year, check the official site','bleach'],'cairns-festival'=>['Cairns Festival','QLD','late August to early September','cairns festival'],'strand-ephemera'=>['Strand Ephemera','QLD','varies by year, usually winter','strand ephemera|sculpture'],'sydney-festival'=>['Sydney Festival','NSW','January','sydney festival'],'sculpture-by-the-sea'=>['Sculpture by the Sea','NSW','late October to early November','sculpture by the sea|sculpture'],'vivid-sydney'=>['Vivid Sydney','NSW','late May to mid June','vivid'],'australian-open'=>['Australian Open','VIC','January','australian open|tennis'],'ekka'=>['The Ekka (Royal Queensland Show)','QLD','August','ekka|royal queensland show'],'adelaide-fringe'=>['Adelaide Fringe','SA','February to March','fringe'],'taste-of-tasmania'=>['The Taste of Tasmania','TAS','late December to early January','taste of tasmania'],'moomba'=>['Moomba Festival','VIC','the March long weekend','moomba'],'royal-easter-show'=>['Sydney Royal Easter Show','NSW','around Easter','royal easter show'],'fringe'=>['Adelaide Fringe','SA','February to March','fringe'],'riverside-festivals'=>['Brisbane riverside festivals','QLD','throughout the year, with Brisbane Festival and Riverfire in September','festival|riverfire|river'],'grand-prix'=>['Formula 1 Australian Grand Prix','VIC','March or April','grand prix'],'melbourne-cup'=>['Melbourne Cup Carnival','VIC','the first Tuesday in November','melbourne cup'],'riverfire'=>['Riverfire','QLD','September, as part of Brisbane Festival','riverfire'],'fringe-world'=>['Fringe World Festival','WA','January to February','fringe'],'perth-festival'=>['Perth Festival','WA','February to March','perth festival'],'womadelaide'=>['WOMADelaide','SA','the March long weekend','womad'],'dark-mofo'=>['Dark Mofo','TAS','June','dark mofo'],'darwin-festival'=>['Darwin Festival','NT','August','darwin festival'],'enlighten'=>['Enlighten Canberra','ACT','March','enlighten'],'floriade'=>['Floriade','ACT','mid September to mid October','floriade'],'brisbane-festival'=>['Brisbane Festival','QLD','September','brisbane festival|riverfire']]);

/* ---------- 1. Routes ---------- */
add_filter('query_vars',function($v){$v[]='aw_ef';$v[]='aw_ev2';$v[]='aw_ev3';return $v;});
add_action('init',function(){
 $t='index.php?page_id='.AW_EV_PAGE;
 add_rewrite_rule('^events/all/?$',$t.'&aw_ef=upcoming','top');
 add_rewrite_rule('^events/month/?$',$t.'&aw_ef=months','top');
 add_rewrite_rule('^events/month/([a-z]+)/?$',$t.'&aw_ef=month&aw_ev2=$matches[1]','top');
 add_rewrite_rule('^events/category/([a-z-]+)/?$',$t.'&aw_ef=cat&aw_ev2=$matches[1]','top');
 add_rewrite_rule('^events/locations/([a-z]+)/?$',$t.'&aw_ef=state&aw_ev2=$matches[1]','top');
 add_rewrite_rule('^events/locations/([a-z]+)/[a-z-]+/([a-z0-9-]+)/?$',$t.'&aw_ef=feat&aw_ev2=$matches[1]&aw_ev3=$matches[2]','top');
 if(get_option('aw_ev_rw')!=='4'){flush_rewrite_rules(false);update_option('aw_ev_rw','4');}
},20);
add_filter('redirect_canonical',function($r){return get_query_var('aw_ef')?false:$r;});

function aw_ef_ctx(){static $c=null;if($c!==null)return $c;$f=get_query_var('aw_ef');$a=sanitize_key(get_query_var('aw_ev2'));$b=sanitize_key(get_query_var('aw_ev3'));$c=false;if(!$f)return $c;
 $now=time();$mq=[['key'=>'aw_ev_end','value'=>$now,'compare'=>'>=','type'=>'NUMERIC']];$x=['f'=>$f,'mq'=>$mq,'kw'=>''];
 if($f==='upcoming'){$x+=['h'=>'All upcoming events in Australia','path'=>'/events/all/','intro'=>'Every upcoming event listed on AustraliaWeb, soonest first.'];}
 elseif($f==='months'){$x+=['h'=>'Australian events by month','path'=>'/events/month/','intro'=>'Pick a month to see what is on.'];}
 elseif($f==='month'){$i=array_search($a,AW_EV_MON,true);if($i===false)return $c=false;$m=$i+1;$y=(int)wp_date('Y');if($m<(int)wp_date('n'))$y++;
  $s=(new DateTime("$y-$m-01 00:00",wp_timezone()))->getTimestamp();$e=(new DateTime("$y-$m-01 00:00",wp_timezone()))->modify('+1 month')->getTimestamp()-1;
  $x['mq'][]=['key'=>'aw_ev_start','value'=>$e,'compare'=>'<=','type'=>'NUMERIC'];$x['mq'][]=['key'=>'aw_ev_end','value'=>$s,'compare'=>'>=','type'=>'NUMERIC'];
  $x+=['h'=>'Events in '.ucfirst($a).' '.$y,'path'=>"/events/month/$a/",'intro'=>'Festivals, markets, shows and community events on in '.ucfirst($a).' '.$y.'.'];}
 elseif($f==='cat'){if(!isset(AW_EV_CATMAP[$a]))return $c=false;$k=AW_EV_CATMAP[$a];$x['mq'][]=['key'=>'aw_ev_cat','value'=>$k];$x+=['h'=>AW_EC[$k].' events in Australia','path'=>"/events/category/$a/",'intro'=>'Upcoming '.strtolower(AW_EC[$k]).' events around Australia.'];}
 elseif($f==='state'){if(!isset(AW_EV_STN[$a]))return $c=false;$x['mq'][]=['key'=>'aw_ev_state','value'=>strtoupper($a)];$x+=['h'=>'Events in '.AW_EV_STN[$a],'path'=>"/events/locations/$a/",'intro'=>'Upcoming events across '.AW_EV_STN[$a].'.','st'=>$a];}
 elseif($f==='feat'){if(!isset(AW_EV_FEAT[$b]))return $c=false;$F=AW_EV_FEAT[$b];$st=strtolower($F[1]);$x['mq'][]=['key'=>'aw_ev_state','value'=>$F[1]];$x+=['h'=>$F[0],'path'=>'/events/locations/'.$st.'/','intro'=>$F[0].' is one of '.AW_EV_STN[$st].'’s best-known events and is usually held '.$F[2].'. Check the official website for this year’s dates and tickets. Below are other upcoming events in '.AW_EV_STN[$st].'.','kw'=>$F[3],'st'=>$st,'feat'=>1];}
 else return $c=false;
 $x['ids']=$f==='months'?[]:get_posts(['post_type'=>'aw_event','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids','meta_key'=>'aw_ev_start','orderby'=>'meta_value_num','order'=>'ASC','meta_query'=>$x['mq']]);
 return $c=$x;}
function aw_ef_on(){return is_page(AW_EV_PAGE)&&aw_ef_ctx();}
add_action('template_redirect',function(){if(get_query_var('aw_ef')&&is_page(AW_EV_PAGE)&&!aw_ef_ctx()){global $wp_query;$wp_query->set_404();status_header(404);nocache_headers();}});

/* ---------- 2. SEO ---------- */
add_filter('rank_math/frontend/title',function($t){$x=aw_ef_on()?aw_ef_ctx():0;return $x?$x['h'].' - Australia Web':$t;},99);
add_filter('rank_math/frontend/description',function($t){$x=aw_ef_on()?aw_ef_ctx():0;return $x?$x['intro']:$t;},99);
add_filter('rank_math/frontend/canonical',function($u){$x=aw_ef_on()?aw_ef_ctx():0;return $x?home_url($x['path']):$u;},99);
function aw_ef_thin(){$x=aw_ef_ctx();return !empty($x['feat'])||($x['f']!=='months'&&count($x['ids'])<3)||isset($_GET['pg']);}
add_filter('rank_math/frontend/robots',function($r){if(aw_ef_on()&&aw_ef_thin()){$r['index']='noindex';$r['follow']='follow';}return $r;},99);
add_filter('wp_robots',function($r){if(aw_ef_on()&&aw_ef_thin()){$r['noindex']=true;$r['follow']=true;unset($r['index']);}return $r;},999);
add_filter('rank_math/opengraph/url',function($u){$x=aw_ef_on()?aw_ef_ctx():0;return $x?home_url($x['path']):$u;},99);
add_filter('rank_math/json_ld',function($d){if(aw_ef_on())foreach($d as $k=>$v)if(isset($v['@type'])&&in_array($v['@type'],['WebPage','Article'],true))unset($d[$k]);return $d;},99);
add_filter('the_title',function($t,$id=0){return ($id==AW_EV_PAGE&&in_the_loop()&&aw_ef_on())?aw_ef_ctx()['h']:$t;},10,2);

/* ---------- 3. Output ---------- */
function aw_ev_card($id){$p=get_post($id);return '<a class="aw-evcard" href="'.get_permalink($p).'"><b>'.esc_html($p->post_title).'</b> '.aw_ev_badge($id).'<small>'.esc_html(aw_ev_when($id).' · '.trim(get_post_meta($id,'aw_ev_town',true).' '.get_post_meta($id,'aw_ev_state',true))).'</small></a>';}
function aw_ev_chips($cur=''){$o='<nav class="aw-chips" aria-label="Event filters"><a href="/events/all/">All events</a>';foreach(AW_EV_STN as $k=>$n)$o.='<a href="/events/locations/'.$k.'/"'.($cur==="/events/locations/$k/"?' aria-current="page"':'').'>'.strtoupper($k).'</a>';$o.='</nav><nav class="aw-chips" aria-label="Event categories">';foreach(['festivals'=>'Festivals','music-arts'=>'Music & arts','food-wine'=>'Food & drink','sport'=>'Sport','family'=>'Family','markets'=>'Markets','outdoors'=>'Outdoors','culture'=>'Culture'] as $k=>$n)$o.='<a href="/events/category/'.$k.'/"'.($cur==="/events/category/$k/"?' aria-current="page"':'').'>'.$n.'</a>';return $o.'<a href="/events/month/">By month</a></nav>';}
function aw_ev_empty($what){return '<div class="aw-evempty"><p><b>No upcoming events '.esc_html($what).' yet.</b> New events are added every day – check back soon, or browse everything that is on.</p><p><a class="aw-btn" href="/events/all/">See all upcoming events</a> <a class="aw-btn aw-btn2" href="/events/submit-an-event/">Post an event free</a></p></div>';}
add_filter('the_content',function($c){if(!in_the_loop()||!aw_ef_on())return $c;$x=aw_ef_ctx();
 $o='<p class="aw-crumb"><a href="/events/">Events</a> › '.esc_html($x['h']).'</p><p>'.esc_html($x['intro']).'</p>';
 if(!empty($x['feat']))$o.='<p><a class="aw-btn" href="/events/locations/'.$x['st'].'/">All '.strtoupper($x['st']).' events</a></p>';
 $o.=aw_ev_chips($x['path']);
 if($x['f']==='months'){$o.='<ul class="aw-months">';foreach(AW_EV_MON as $m)$o.='<li><a href="/events/month/'.$m.'/">'.ucfirst($m).'</a></li>';return $o.'</ul>';}
 $ids=$x['ids'];$n=count($ids);$pg=max(1,(int)($_GET['pg']??1));$per=24;
 if(!$n)return $o.aw_ev_empty($x['f']==='upcoming'?'':'for this filter');
 $o.='<p class="aw-evcount">'.$n.' upcoming event'.($n>1?'s':'').'</p><div class="aw-evlist">';foreach(array_slice($ids,($pg-1)*$per,$per) as $id)$o.=aw_ev_card($id);$o.='</div>';
 if($n>$pg*$per)$o.='<p><a class="aw-btn" href="'.esc_url(add_query_arg('pg',$pg+1,$x['path'])).'">More events</a></p>';
 return $o.'<p class="aw-evpost">Running an event? <a href="/events/submit-an-event/">Post an event free</a>.</p>';},5);
add_action('wp_head',function(){if(!(is_page(AW_EV_PAGE)||is_singular('aw_event')))return;echo '<style id="aw-ev-css">.aw-chips{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 10px}.aw-chips a{border:1px solid #CFE3D5;background:#EAF4EC;color:#004D24;border-radius:16px;padding:4px 11px!important;margin:0!important;line-height:1.3!important;font-size:.9em;text-decoration:none;min-height:34px;display:inline-flex;align-items:center}.aw-chips a[aria-current]{background:#00843D;color:#fff}.aw-evempty{background:#FAF7F0;border:1px solid #E4DED0;border-radius:10px;padding:16px;margin:12px 0}.aw-btn{display:inline-block;background:#00843D;color:#fff!important;padding:8px 14px;border-radius:8px;text-decoration:none;margin:4px 6px 4px 0}.aw-btn2{background:#FFCD00;color:#1C1C1A!important}.aw-evcard small{display:block;color:#4A4A45}.aw-evcard b{color:#004D24}.aw-months{columns:2;list-style:none;padding:0}.aw-months li{padding:6px 0}.aw-crumb{font-size:.9em;color:#4A4A45}.aw-evcredit{font-size:.85em;color:#4A4A45;border-top:1px solid #E4DED0;padding-top:8px}.aw-18{background:#B3261E;color:#fff}.aw-trade{background:#004D24;color:#fff}.aw-free{background:#EAF4EC;color:#004D24}</style>';});
/* Better empty state for the [aw_events] list on /events/ */
add_filter('do_shortcode_tag',function($o,$tag){return ($tag==='aw_events'&&strpos($o,'No upcoming community')!==false)?aw_ev_empty(''):$o;},10,2);
/* Credit line on imported events */
add_filter('the_content',function($c){if(!is_singular('aw_event')||!in_the_loop())return $c;$id=get_the_ID();$s=get_post_meta($id,'aw_ev_src_name',true);if(!$s)return $c;
 $c.='<p class="aw-evcredit">Source: '.esc_html($s).', licensed under <a href="'.esc_url(get_post_meta($id,'aw_ev_lic_url',true)).'" rel="license nofollow noopener" target="_blank">'.esc_html(get_post_meta($id,'aw_ev_lic',true)).'</a>. Details may change – please confirm with the organiser'.(($l=get_post_meta($id,'aw_ev_link',true))?' at <a href="'.esc_url($l).'" rel="nofollow noopener" target="_blank">the official listing</a>':'').'. <a href="/events/">More events</a></p>';return $c;},20);

/* ---------- 4. Importer (free/open-licensed feeds only) ---------- */
function aw_evi_sources(){return ['bcc'=>['name'=>'Brisbane City Council','url'=>'https://www.trumba.com/calendars/brisbane-city-council.json','lic'=>'CC BY 4.0','lic_url'=>'https://creativecommons.org/licenses/by/4.0/','state'=>'QLD','town'=>'Brisbane']];}
function aw_evi_bad($t){return preg_match('/\b(sex|sexy|xxx|porn|escort|strip(per|tease)?|nude|naked|erotic|fetish|brothel|gambl\w*|pokies|betting|crypto|bitcoin|forex|cannabis|vape|onlyfans|hookup)\b/i',$t)||preg_match_all('#https?://#i',$t)>6;}
function aw_evi_relig($t){return preg_match('/\b(church|worship|prayer|pray|bible|sermon|mass|mosque|temple|synagogue|gospel|ministry|faith|religio\w*|baptism|easter service|eid|ramadan|diwali|hanukkah|nativity|carols? by)\b/i',$t);}
function aw_evi_low($t){return preg_match('/\b(yoga|pilates|tai chi|qigong|parkrun|mobile library|toddler time|babies, books|rhyme ?time|story ?time|tech connect|tech help|fitness|line dancing|stretch|playgroup|50 plus|boot ?camp|aqua|zumba|walking group|aerobics|exercise|strength|balance|meditation|mindfulness|book club|homework|english conversation|conversation group|knit|crochet|jp interview|justice of the peace|tax help|seniors month|dementia|carers|support group|first 5 forever|library|chess club|lego club|coding club|bingo|trivia|craft group|workout|gentle movement|move,|walk and talk|ballet|gym|training|circuit|cardio|swim\w*|mobility|soccer for|run wild|breathe|bmx skills|healthy takeaway|air fryer|wheely fun|skills clinic|learn to|tennis|bike skills|cooking class)\b/i',$t);}
function aw_evi_cat($types,$title){$t=strtolower($types.' '.$title);foreach(['festival'=>'festival','market'=>'markets','music'=>'music-arts','performing'=>'music-arts','film'=>'music-arts','exhibition'=>'music-arts','art'=>'music-arts','creative'=>'music-arts','food'=>'food-wine','sport'=>'sport','active'=>'sport','aboriginal'=>'culture','heritage'=>'culture','history'=>'culture','cultur'=>'culture','green'=>'outdoors','nature'=>'outdoors','environment'=>'outdoors','garden'=>'outdoors','tour'=>'outdoors','family'=>'family','kids'=>'family','children'=>'family','business'=>'business'] as $k=>$v)if(strpos($t,$k)!==false)return $v;return 'other';}
function aw_evi_fetch($src){$f=WP_CONTENT_DIR.'/uploads/aw-evi-'.$src.'.json';if(file_exists($f)&&filemtime($f)>time()-6*HOUR_IN_SECONDS)return json_decode(file_get_contents($f),true);
 $r=wp_remote_get(aw_evi_sources()[$src]['url'],['timeout'=>60,'user-agent'=>'AustraliaWeb events importer (+https://australiaweb.net/events/)']);if(is_wp_error($r)||wp_remote_retrieve_response_code($r)!==200)return null;
 $raw=json_decode(wp_remote_retrieve_body($r),true);if(!is_array($raw))return null;$S=aw_evi_sources()[$src];$now=time();$max=$now+180*DAY_IN_SECONDS;$g=[];
 foreach($raw as $e){if(!empty($e['canceled'])||($e['locationType']??'')==='Online')continue;$cf=[];foreach($e['customFields']??[] as $x)$cf[$x['label']]=$x['value'];
  $tz=new DateTimeZone(preg_replace('/^([+-]\d\d)(\d\d)$/','$1:$2',$e['startTimeZoneOffset']??'+1000'));
  try{$s=(new DateTime($e['startDateTime'],$tz))->getTimestamp();$en=(new DateTime($e['endDateTime']??$e['startDateTime'],$tz))->getTimestamp();}catch(Exception $x){continue;}
  if($en<$now||$s>$max)continue;$types=$cf['Event type']??'';$prim=$cf['Primary event type']??'';
  if(preg_match('/^(Fitness & well-being|Business|Workshops|Talks & lectures)$/',$prim))continue;
  $title=trim(html_entity_decode($e['title'],ENT_QUOTES));$desc=$e['description']??'';$all=$title.' '.wp_strip_all_tags($desc).' '.$types;
  if(aw_evi_bad($all)||aw_evi_relig($all)||aw_evi_low($title.' '.$prim))continue;
  $venue=trim(wp_strip_all_tags($cf['Venue']??$e['location']??''));$key=sanitize_title($title.'-'.$venue);
  if(isset($g[$key])&&$g[$key]['start']<=$s){$g[$key]['n']++;continue;}$n=isset($g[$key])?$g[$key]['n']+1:1;
  $aud='all';$age=($cf['Age']??'').' '.$all;if(preg_match('/\b(18\+|18 years and over|adults only|over 18s?)\b/i',$age))$aud='18';if(preg_match('/\b(trade only|industry only|trade visitors)\b/i',$all))$aud='trade';
  $town=preg_match('/,\s*([^,]+)$/',$venue,$mm)?$mm[1]:$S['town'];$cost=wp_strip_all_tags($cf['Cost']??'');
  $g[$key]=['uid'=>$src.':'.$key,'title'=>$title,'desc'=>$desc,'start'=>$s,'end'=>$en,'venue'=>$venue,'town'=>$town,'cat'=>aw_evi_cat($prim.' '.$types,$title),'aud'=>$aud,'cost'=>mb_substr($cost,0,100),'free'=>(stripos($types,'Free')!==false||strcasecmp(trim($cost),'free')===0)?'1':'','link'=>$e['permaLinkUrl']??'','allday'=>empty($e['allDay'])?'':'1','n'=>$n];}
 $list=array_values(array_filter($g,fn($e)=>!($e['n']>=4&&$e['cat']==='other')));@file_put_contents($f,wp_json_encode($list));return $list;}
function aw_evi_run($src='bcc',$off=0,$lim=400){@set_time_limit(280);$list=aw_evi_fetch($src);if(!$list)return 'fetch-fail';$S=aw_evi_sources()[$src];$done=0;
 foreach(array_slice($list,$off,$lim) as $e){$ex=get_posts(['post_type'=>'aw_event','post_status'=>'any','numberposts'=>1,'fields'=>'ids','meta_key'=>'aw_ev_uid','meta_value'=>$e['uid']]);
  $body=wp_kses_post(preg_replace('#<(script|style|iframe)[^>]*>.*?</\1>#is','',$e['desc']));if($e['n']>1)$body.='<p><em>This event repeats – '.$e['n'].' sessions are scheduled in the coming months; the next is shown above.</em></p>';
  $arr=['post_type'=>'aw_event','post_status'=>'publish','post_title'=>$e['title'],'post_content'=>$body,'post_excerpt'=>wp_trim_words(wp_strip_all_tags($e['desc']),30)];
  if($ex){$arr['ID']=$ex[0];if(get_post_status($ex[0])==='trash')wp_untrash_post($ex[0]);$id=wp_update_post($arr);}else{$arr['post_name']=sanitize_title($e['title'].'-'.$S['town'].'-'.wp_date('Y',$e['start'],aw_ev_tz_s($S['state'])));$id=wp_insert_post($arr);}
  if(!$id||is_wp_error($id))continue;
  foreach(['start'=>$e['start'],'end'=>$e['end'],'day'=>wp_date('Y-m-d',$e['start'],aw_ev_tz_s($S['state'])),'allday'=>$e['allday']??'','org'=>$S['name'],'venue'=>$e['venue'],'town'=>$e['town'],'state'=>$S['state'],'cat'=>$e['cat'],'aud'=>$e['aud'],'cost'=>$e['cost'],'free'=>$e['free'],'link'=>$e['link'],'uid'=>$e['uid'],'src'=>$src,'src_name'=>$S['name'],'lic'=>$S['lic'],'lic_url'=>$S['lic_url']] as $k=>$v)update_post_meta($id,'aw_ev_'.$k,$v);
  if(function_exists('aw_thin')){if(aw_thin($id))update_post_meta($id,'rank_math_robots',['noindex']);else delete_post_meta($id,'rank_math_robots');}$done++;}
 return ['total'=>count($list),'done'=>$done];}
add_action('init',function(){if(!wp_next_scheduled('aw_ev_import')){$t=(new DateTime('tomorrow 03:30',wp_timezone()))->getTimestamp();wp_schedule_event($t,'daily','aw_ev_import');}});
add_action('aw_ev_import',function(){foreach(array_keys(aw_evi_sources()) as $s)aw_evi_run($s,0,1000);update_option('aw_ev_last_import',time());if(function_exists('ce_clear_site_cache'))do_action('cache_enabler_clear_site_cache');});
function aw_evi_purge(){$n=0;foreach(get_posts(['post_type'=>'aw_event','post_status'=>'any','numberposts'=>-1,'fields'=>'ids','meta_key'=>'aw_ev_src','meta_compare'=>'EXISTS']) as $id){wp_delete_post($id,true);$n++;}return $n;}

/* pt286: event timezone + all-day helpers. Site tz is UTC; events display in their state's zone. */
function aw_ev_tzname($st){$m=['QLD'=>'Australia/Brisbane','NSW'=>'Australia/Sydney','ACT'=>'Australia/Sydney','VIC'=>'Australia/Melbourne','TAS'=>'Australia/Hobart','SA'=>'Australia/Adelaide','NT'=>'Australia/Darwin','WA'=>'Australia/Perth'];return $m[strtoupper(trim((string)$st))]??'Australia/Sydney';}
function aw_ev_tz($id){return new DateTimeZone(aw_ev_tzname(get_post_meta($id,'aw_ev_state',true)));}
function aw_ev_allday($id){return get_post_meta($id,'aw_ev_allday',true)==='1';}
function aw_ev_tz_s($st){return new DateTimeZone(aw_ev_tzname($st));}
