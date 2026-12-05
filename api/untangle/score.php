<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store, private');header('Vary: Cookie');header('X-Content-Type-Options: nosniff');
function ur(int $status,array $body): never {http_response_code($status);echo json_encode($body,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);exit;}
function uc(array $a,array $b,array $c): float {return ($b['x']-$a['x'])*($c['y']-$a['y'])-($b['y']-$a['y'])*($c['x']-$a['x']);}
function uon(array $a,array $b,array $p): bool {$e=1e-8;return abs(uc($a,$b,$p))<$e&&$p['x']>=min($a['x'],$b['x'])-$e&&$p['x']<=max($a['x'],$b['x'])+$e&&$p['y']>=min($a['y'],$b['y'])-$e&&$p['y']<=max($a['y'],$b['y'])+$e;}
function uints(array $a,array $b,array $c,array $d): bool {$e=1e-8;$x=uc($a,$b,$c);$y=uc($a,$b,$d);$z=uc($c,$d,$a);$w=uc($c,$d,$b);return ((($x>$e&&$y<-$e)||($x<-$e&&$y>$e))&&(($z>$e&&$w<-$e)||($z<-$e&&$w>$e)))||uon($a,$b,$c)||uon($a,$b,$d)||uon($c,$d,$a)||uon($c,$d,$b);}
function uclear(array $p,array $edges): bool {foreach($p as $i=>$a)for($j=$i+1;$j<count($p);$j++)if(hypot($a['x']-$p[$j]['x'],$a['y']-$p[$j]['y'])<1e-8)return false;foreach($edges as $i=>[$a,$b]){foreach($p as $k=>$v)if($k!==$a&&$k!==$b&&uon($p[$a],$p[$b],$v))return false;for($j=$i+1;$j<count($edges);$j++){[$c,$d]=$edges[$j];$shared=in_array($a,[$c,$d],true)?$a:(in_array($b,[$c,$d],true)?$b:null);if($shared!==null){$x=$a===$shared?$b:$a;$y=$c===$shared?$d:$c;if(uon($p[$shared],$p[$x],$p[$y])||uon($p[$shared],$p[$y],$p[$x]))return false;}elseif(uints($p[$a],$p[$b],$p[$c],$p[$d]))return false;}}return true;}
try{
 $stage=filter_var($_GET['stage']??0,FILTER_VALIDATE_INT);if(!$stage||$stage<1||$stage>100)ur(400,['ok'=>false]);
 $method=$_SERVER['REQUEST_METHOD']??'';if(!in_array($method,['GET','POST'],true))ur(405,['ok'=>false]);
 session_start();$sub=(string)($_SESSION['google_user']['sub']??'');$logged=preg_match('/^[0-9]{8,32}$/D',$sub)===1;
 if($logged&&!isset($_SESSION['untangle_csrf']))$_SESSION['untangle_csrf']=bin2hex(random_bytes(32));$csrf=$logged?$_SESSION['untangle_csrf']:null;
 if($method==='POST'){
  if(!$logged)ur(401,['ok'=>false]);if(($_SERVER['HTTP_ORIGIN']??'')!=='https://stimpack.pe.kr'||!hash_equals($csrf,(string)($_SERVER['HTTP_X_SCORE_CSRF']??'')))ur(403,['ok'=>false]);
  if(!str_starts_with(strtolower($_SERVER['CONTENT_TYPE']??''),'application/json'))ur(415,['ok'=>false]);
  $now=microtime(true);if($now-($_SESSION['untangle_last_submit']??0)<1)ur(429,['ok'=>false]);$_SESSION['untangle_last_submit']=$now;
 }
 session_write_close();require_once __DIR__.'/../../includes/db.php';$db=gamelab_db();
 if($method==='POST'){
  $raw=file_get_contents('php://input',false,null,0,524289);if($raw===false||strlen($raw)>524288)ur(413,['ok'=>false]);$in=json_decode($raw,true,16,JSON_THROW_ON_ERROR);
  $actions=$in['actions']??null;$seconds=$in['seconds']??null;if(!is_array($actions)||!array_is_list($actions)||count($actions)<1||count($actions)>10000||!is_int($seconds)||$seconds<0||$seconds>864000)ur(400,['ok'=>false]);
  $catalog=json_decode(file_get_contents(__DIR__.'/../../includes/untangle-stages.json'),true,32,JSON_THROW_ON_ERROR);$p=$catalog[$stage]['points'];$edges=$catalog[$stage]['edges'];
  foreach($actions as $a){if(!is_array($a)||!is_int($a['i']??null)||!isset($p[$a['i']]))ur(400,['ok'=>false]);$x=$a['x']??null;$y=$a['y']??null;if((!is_int($x)&&!is_float($x))||(!is_int($y)&&!is_float($y))||$x<.035||$x>.965||$y<.035||$y>.965)ur(400,['ok'=>false]);$p[$a['i']]=['x'=>$x,'y'=>$y];}
  if(!uclear($p,$edges))ur(400,['ok'=>false,'error'=>'not_solved']);
  $moves=count($actions);$s=$db->prepare('INSERT INTO untangle_stage_scores(stage,google_sub,moves,seconds) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE seconds=IF(VALUES(moves)<moves OR (VALUES(moves)=moves AND VALUES(seconds)<seconds),VALUES(seconds),seconds),moves=LEAST(moves,VALUES(moves))');$s->execute([$stage,$sub,$moves,$seconds]);
 }
 $s=$db->prepare('SELECT moves,seconds FROM untangle_stage_scores WHERE stage=? ORDER BY moves,seconds LIMIT 1');$s->execute([$stage]);$top=$s->fetch();ur(200,['ok'=>true,'csrf'=>$csrf,'top'=>$top?['moves'=>(int)$top['moves'],'seconds'=>(int)$top['seconds']]:null]);
}catch(InvalidArgumentException|JsonException $e){ur(400,['ok'=>false]);}catch(Throwable $e){error_log('untangle score: '.$e->getMessage());ur(503,['ok'=>false]);}
