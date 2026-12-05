<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store, private');header('Vary: Cookie');header('X-Content-Type-Options: nosniff');
require_once __DIR__.'/../../includes/score2048.php';
function sr(int $status,array $body): never {http_response_code($status);echo json_encode($body,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);exit;}
try{
 $method=$_SERVER['REQUEST_METHOD']??'';if(!in_array($method,['GET','POST'],true))sr(405,['ok'=>false]);
 $mode=$_GET['mode']??'';$size=filter_var($_GET['size']??0,FILTER_VALIDATE_INT);
 if(!in_array($mode,['classic','special'],true)||!in_array($size,[3,4,5,6,8],true))throw new InvalidArgumentException('invalid_mode');
 session_start();$u=$_SESSION['google_user']??[];$sub=is_array($u)?(string)($u['sub']??''):'';
 $logged=preg_match('/^[0-9]{8,32}$/D',$sub)===1;$name=$logged?mb_substr(trim((string)($u['name']??'')),0,100):'';if($name==='')$name='플레이어';
 if($logged&&!isset($_SESSION['score2048_csrf']))$_SESSION['score2048_csrf']=bin2hex(random_bytes(32));
 $csrf=$logged?$_SESSION['score2048_csrf']:null;
 $action=$_GET['action']??'top';$run=null;$moves=null;
 if($method==='POST'){
  if(!$logged)sr(401,['ok'=>false,'error'=>'login_required']);
  if(($_SERVER['HTTP_ORIGIN']??'')!=='https://stimpack.pe.kr'||!hash_equals($csrf,(string)($_SERVER['HTTP_X_SCORE_CSRF']??'')))sr(403,['ok'=>false,'error'=>'csrf']);
  if(!str_starts_with(strtolower($_SERVER['CONTENT_TYPE']??''),'application/json'))sr(415,['ok'=>false]);
  if($action==='start'){
   $token=bin2hex(random_bytes(16));$seed=random_int(0,4294967295);
   $runs=$_SESSION['score2048_runs']??[];$runs=array_slice($runs,-19,null,true);$runs[$token]=['seed'=>$seed,'mode'=>$mode,'size'=>$size,'sub'=>$sub];$_SESSION['score2048_runs']=$runs;session_write_close();sr(200,['ok'=>true,'token'=>$token,'seed'=>$seed]);
  }
  if($action!=='submit')throw new InvalidArgumentException('invalid_action');
  $raw=file_get_contents('php://input',false,null,0,524289);if($raw===false||strlen($raw)>524288)sr(413,['ok'=>false]);
  $in=json_decode($raw,true,16,JSON_THROW_ON_ERROR);$token=$in['token']??null;$moves=$in['moves']??null;
  if(!is_string($token)||!is_array($moves))throw new InvalidArgumentException('invalid_request');
  $run=$_SESSION['score2048_runs'][$token]??null;if(!$run||$run['sub']!==$sub||$run['size']!==$size||$run['mode']!==$mode)sr(409,['ok'=>false,'error'=>'run_expired']);
  // Limit repeated replay requests per session.
  $now=microtime(true);if($now-($_SESSION['score2048_last_submit']??0)<2)sr(429,['ok'=>false,'error'=>'rate_limit']);$_SESSION['score2048_last_submit']=$now;
 }
 session_write_close();require_once __DIR__.'/../../includes/db.php';$db=gamelab_db();
 if($method==='POST'){
  $score=score2048_replay($size,$mode,$run['seed'],$moves);
  if($score>0){$s=$db->prepare('INSERT INTO game2048_scores(mode,board_size,google_sub,player_name,score) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE player_name=VALUES(player_name),updated_at=IF(VALUES(score)>score,CURRENT_TIMESTAMP,updated_at),score=GREATEST(score,VALUES(score))');$s->execute([$mode,$size,$sub,$name,$score]);}
 }elseif($action!=='top')throw new InvalidArgumentException('invalid_action');
 $s=$db->prepare('SELECT player_name,score FROM game2048_scores WHERE mode=? AND board_size=? ORDER BY score DESC,updated_at,google_sub LIMIT 1');$s->execute([$mode,$size]);$top=$s->fetch();if($top)$top['score']=(int)$top['score'];
 sr(200,['ok'=>true,'loggedIn'=>$logged,'csrf'=>$csrf,'top'=>$top?:null]);
}catch(InvalidArgumentException|JsonException $e){sr(400,['ok'=>false,'error'=>'invalid_record']);}catch(Throwable $e){error_log('score2048: '.$e->getMessage());sr(503,['ok'=>false,'error'=>'storage_unavailable']);}
