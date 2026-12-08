<?php
// catx-weather v2: server-side cached proxy for MET Norway Locationforecast 2.0 (CC BY 4.0).
// Rounds to 0.1 deg, caches >=1h (respects Expires), sends identifying UA + If-Modified-Since.
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex');
$lat=isset($_GET['lat'])?(float)$_GET['lat']:999; $lon=isset($_GET['lon'])?(float)$_GET['lon']:999;
if(!is_finite($lat)||!is_finite($lon)||abs($lat)>90||abs($lon)>180){ http_response_code(400); echo '{"err":"bad"}'; exit; }
$lat=round($lat,1); $lon=round($lon,1);
function cx_cc($la,$lo){ static $g=null; if($g===null){ $g=@json_decode(@file_get_contents('/home/ausweb/tmp/cc-grid.json'),true)?:[]; }
  $a=(int)floor(($la+90)*2); $b=(int)floor(($lo+180)*2); for($r=0;$r<=4;$r++){ $cnt=[]; for($i=-$r;$i<=$r;$i++) for($j=-$r;$j<=$r;$j++){ if(max(abs($i),abs($j))!=$r) continue; $k=($a+$i).'_'.((($b+$j)%720+720)%720); if(isset($g[$k])) $cnt[$g[$k]]=($cnt[$g[$k]]??0)+1; } if($cnt){ arsort($cnt); return key($cnt);} } return ''; }
$cc=cx_cc($lat,$lon);
if(isset($_GET['cc'])){ header('Cache-Control: public, max-age=86400'); echo json_encode(['cc'=>$cc]); exit; }
$host=preg_replace('/[^a-z0-9.\-]/','',strtolower($_SERVER['HTTP_HOST']??'roadbreakmap.com'));
$dir='/home/ausweb/tmp/wxcache'; if(!is_dir($dir)) @mkdir($dir,0750,true);
$f=$dir.'/'.sprintf('%.1f_%.1f',$lat,$lon).'.json';
$now=time(); $c=is_file($f)?json_decode(@file_get_contents($f),true):null;
if(!$c||($c['exp']??0)<$now){
  $lk=@fopen($f.'.lock','c'); if($lk) flock($lk,LOCK_EX);
  clearstatcache(); $c2=is_file($f)?json_decode(@file_get_contents($f),true):null;
  if($c2&&($c2['exp']??0)>=$now){ $c=$c2; }
  else {
    $h=['User-Agent: CatxWeather/1.0 '.$host.' support@roadbreakmap.com','Accept: application/json'];
    if($c&&!empty($c['lm'])) $h[]='If-Modified-Since: '.$c['lm'];
    $ch=curl_init('https://api.met.no/weatherapi/locationforecast/2.0/compact?lat='.$lat.'&lon='.$lon);
    $rh=[]; curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>1,CURLOPT_TIMEOUT=>8,CURLOPT_HTTPHEADER=>$h,CURLOPT_ENCODING=>'',
      CURLOPT_HEADERFUNCTION=>function($ch,$l)use(&$rh){ $p=explode(':',$l,2); if(count($p)==2) $rh[strtolower(trim($p[0]))]=trim($p[1]); return strlen($l); }]);
    $body=curl_exec($ch); $code=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
    $exp=isset($rh['expires'])?strtotime($rh['expires']):0; $exp=max($exp,$now+3600);
    if($code==200&&$body){ $j=json_decode($body,true); $ts=[];
      foreach(($j['properties']['timeseries']??[]) as $t){ $d=$t['data']; $s=$d['next_1_hours']['summary']['symbol_code']??($d['next_6_hours']['summary']['symbol_code']??null);
        $ts[]=[$t['time'],round($d['instant']['details']['air_temperature']??0,1),$s,$d['next_6_hours']['details']['precipitation_amount']??($d['next_1_hours']['details']['precipitation_amount']??null),round($d['instant']['details']['wind_speed']??0,1)]; }
      $c=['exp'=>$exp,'lm'=>$rh['last-modified']??'','ts'=>$ts];
    } elseif($code==304&&$c){ $c['exp']=$exp; }
    elseif($c){ $c['exp']=$now+900; } // serve stale, retry in 15 min
    else { if($lk){flock($lk,LOCK_UN);fclose($lk);} http_response_code(503); header('Cache-Control: no-store'); echo '{"err":"unavailable"}'; exit; }
    @file_put_contents($f.'.tmp',json_encode($c)); @rename($f.'.tmp',$f);
  }
  if($lk){flock($lk,LOCK_UN);fclose($lk);}
}
$ma=max(300,min(3600,($c['exp']??$now)-$now));
header('Cache-Control: public, max-age='.$ma);
echo json_encode(['cc'=>$cc,'lat'=>$lat,'lon'=>$lon,'ts'=>$c['ts'],'src'=>'MET Norway','lic'=>'CC BY 4.0']);
