<?php
/* Share card for one page of this site: /og-card.php?p=/path/  Title/description come from that page's own og tags (fetched from this server). share-20261103 */
$p=(string)($_GET['p']??'/');
if(!preg_match('#^/[A-Za-z0-9/_.%-]*(\?[a-z0-9_]+=[A-Za-z0-9_-]{1,40})?$#',$p)||strpos($p,'..')!==false){http_response_code(400);exit;}
$host=preg_replace('/[^a-z0-9.-]/','',strtolower($_SERVER['HTTP_HOST']??''));
$cache=__DIR__.'/wp-content/uploads/og-cache/p-'.md5($host.$p).'.png';
require __DIR__.'/wp-content/mu-plugins/aw-og/ogcard.php';
if(is_file($cache)&&filemtime($cache)>time()-7*86400){ogc_out($cache);exit;}
/* aw-504-20261105: max 2 concurrent renders; otherwise serve home card or 503, so self-fetches can't fill the PHP pool */
$ogl=null; for($i=0;$i<2;$i++){$fh=fopen(sys_get_temp_dir().'/aw-ogc-'.$i.'.lock','c'); if($fh&&flock($fh,LOCK_EX|LOCK_NB)){$ogl=$fh;break;} if($fh)fclose($fh);}
if(!$ogl){$hc=__DIR__.'/wp-content/uploads/og-cache/p-'.md5($host.'/').'.png'; if(is_file($hc)){ogc_out($hc);exit;} http_response_code(503);header('Retry-After: 600');exit;}
$ch=curl_init('https://'.$host.$p); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>1,CURLOPT_TIMEOUT=>8,CURLOPT_RESOLVE=>[$host.':443:{{MAIN_SERVER_IP}}'],CURLOPT_SSL_VERIFYPEER=>0,CURLOPT_SSL_VERIFYHOST=>0,CURLOPT_USERAGENT=>'facebookexternalhit/1.1 (aw-og-card)',CURLOPT_RANGE=>'0-60000']);
$h=(string)curl_exec($ch); $code=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
if($code>=400||$h===''){http_response_code(404);exit;}
$g=function($k)use($h){return preg_match('#<meta (?:property|name)="'.$k.'" content="([^"]*)"#',$h,$m)?html_entity_decode($m[1],ENT_QUOTES,'UTF-8'):'';};
$t=$g('og:title'); $site=$g('og:site_name'); $d=$g('og:description'); if(mb_strlen($d)>140){$d=mb_substr($d,0,140); $d=preg_replace('/\s+\S*$/u','',$d).'…';}
if($t===''||stripos($t,'not found')!==false){http_response_code(404);exit;}
if($site!=='') $t=preg_replace('/\s+[–|\-]\s+'.preg_quote($site,'/').'$/u','',$t);
$hh=crc32($host); $rgb=[40+($hh&0x5f),40+(($hh>>8)&0x5f),70+(($hh>>16)&0x5f)];
@unlink($cache); ogc_render($cache,$t,$d,$host,null,$rgb);
