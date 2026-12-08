<?php
/* Shared 1200x630 share-card renderer (GD). Cached PNG on disk. */
function ogc_wrap($t,$font,$size,$maxw){$w=explode(' ',$t);$lines=[];$cur='';foreach($w as $x){$try=trim($cur.' '.$x);$b=imagettfbbox($size,0,$font,$try);if($b[2]-$b[0]>$maxw&&$cur!==''){$lines[]=$cur;$cur=$x;}else $cur=$try;}if($cur!=='')$lines[]=$cur;return $lines;}
function ogc_render($cache,$title,$sub,$brand,$cover=null,$rgb=[40,60,120]){
  if(is_file($cache)&&filesize($cache)>1000){ogc_out($cache);return;}
  @mkdir(dirname($cache),0755,true);
  $W=1200;$H=630;$im=imagecreatetruecolor($W,$H);
  for($y=0;$y<$H;$y++){$f=$y/$H;$c=imagecolorallocate($im,(int)($rgb[0]*(1-$f*.5)),(int)($rgb[1]*(1-$f*.5)),(int)($rgb[2]*(1-$f*.5)));imageline($im,0,$y,$W,$y,$c);}
  $B='/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf';$R='/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf';
  $white=imagecolorallocate($im,255,255,255);$soft=imagecolorallocate($im,225,230,240);
  $x=70;$tw=1060;
  if($cover){$ci=@imagecreatefromstring($cover);if($ci){$s=490;$sw=imagesx($ci);$sh=imagesy($ci);$m=min($sw,$sh);imagecopyresampled($im,$ci,70,70,(int)(($sw-$m)/2),(int)(($sh-$m)/2),$s,$s,$m,$m);imagedestroy($ci);$x=610;$tw=530;}}
  $title=mb_substr(preg_replace('/\s+/',' ',trim($title)),0,90);
  $sz=52;do{$L=ogc_wrap($title,$B,$sz,$tw);$sz-=4;}while(count($L)>4&&$sz>26);$sz+=4;
  $y=150;foreach(array_slice($L,0,4) as $l){imagettftext($im,$sz,0,$x,$y,$white,$B,$l);$y+=(int)($sz*1.35);}
  if($sub){$y+=20;foreach(array_slice(ogc_wrap($sub,$R,26,$tw),0,3) as $l){imagettftext($im,26,0,$x,$y,$soft,$R,$l);$y+=40;}}
  imagettftext($im,30,0,$x,585,$white,$B,$brand);
  $tmp=$cache.'.'.getmypid();imagepng($im,$tmp,6);imagedestroy($im);rename($tmp,$cache);ogc_out($cache);
}
function ogc_out($f){header('Content-Type: image/png');header('Cache-Control: public, max-age=2592000');header('X-Robots-Tag: noindex');readfile($f);}
