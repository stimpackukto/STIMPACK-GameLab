<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, private');
header('Vary: Cookie');
header('X-Content-Type-Options: nosniff');
require_once __DIR__.'/../../includes/quiz2048.php';
function qr(int $status,array $body): never {http_response_code($status);echo json_encode($body,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);exit;}
function puzzle_id($v): int {if(!is_int($v)||$v<1)throw new InvalidArgumentException('invalid_id');return $v;}
try {
 $method=$_SERVER['REQUEST_METHOD']??'';
 if(!in_array($method,['GET','POST'],true))qr(405,['ok'=>false,'error'=>'method']);
 session_start();$u=$_SESSION['google_user']??[];$sub=is_array($u)?(string)($u['sub']??''):'';
 $logged=preg_match('/^[0-9]{8,32}$/D',$sub)===1;
 if($logged&&!isset($_SESSION['quiz2048_csrf']))$_SESSION['quiz2048_csrf']=bin2hex(random_bytes(32));
 $csrf=$logged?$_SESSION['quiz2048_csrf']:null;
 $name=$logged?mb_substr(trim((string)($u['name']??'')),0,100):'';if($name==='')$name='플레이어';
 session_write_close();
 require_once __DIR__.'/../../includes/db.php';$db=gamelab_db();
 if($method==='GET'){
  $action=$_GET['action']??'list';
  if($action==='list'){
   $before=filter_var($_GET['before']??PHP_INT_MAX,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
   if($before===false)throw new InvalidArgumentException('invalid_cursor');
   $s=$db->prepare('SELECT id,source,author,puzzle_json FROM quiz2048_puzzles WHERE id < ? ORDER BY id DESC LIMIT 51');$s->execute([$before]);$rows=$s->fetchAll();$more=count($rows)>50;$rows=array_slice($rows,0,50);
   $items=array_map(fn($x)=>['id'=>(int)$x['id'],'source'=>$x['source'],'author'=>$x['author'],'quiz'=>json_decode($x['puzzle_json'],true,32,JSON_THROW_ON_ERROR)],$rows);
   qr(200,['ok'=>true,'loggedIn'=>$logged,'csrf'=>$csrf,'items'=>$items,'next'=>$more?(int)end($rows)['id']:null]);
  }
  if($action==='ranking'){
   $id=filter_var($_GET['id']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if($id===false)throw new InvalidArgumentException('invalid_id');
   $s=$db->prepare('SELECT player_name,turns FROM quiz2048_records WHERE puzzle_id=? ORDER BY turns,updated_at,google_sub LIMIT 50');$s->execute([$id]);$rows=$s->fetchAll();$rank=0;$prev=null;foreach($rows as $i=>&$row){$row['turns']=(int)$row['turns'];if($row['turns']!==$prev)$rank=$i+1;$prev=$row['turns'];$row['rank']=$rank;}unset($row);
   $mine=null;if($logged){$s=$db->prepare('SELECT turns FROM quiz2048_records WHERE puzzle_id=? AND google_sub=?');$s->execute([$id,$sub]);$v=$s->fetchColumn();if($v!==false)$mine=(int)$v;}
   qr(200,['ok'=>true,'ranking'=>$rows,'mine'=>$mine]);
  }
  qr(400,['ok'=>false,'error'=>'action']);
 }
 if(!$logged)qr(401,['ok'=>false,'error'=>'login_required']);
 if(($_SERVER['HTTP_ORIGIN']??'')!=='https://stimpack.pe.kr'||!hash_equals($csrf,(string)($_SERVER['HTTP_X_QUIZ_CSRF']??'')))qr(403,['ok'=>false,'error'=>'csrf']);
 if(!str_starts_with(strtolower($_SERVER['CONTENT_TYPE']??''),'application/json'))qr(415,['ok'=>false,'error'=>'content_type']);
 $raw=file_get_contents('php://input',false,null,0,262145);if($raw===false||strlen($raw)>262144)qr(413,['ok'=>false,'error'=>'size']);
 $in=json_decode($raw,true,32,JSON_THROW_ON_ERROR);if(!is_array($in)||!is_array($in['moves']??null))throw new InvalidArgumentException('invalid_request');
 $action=$in['action']??'';
 if($action==='publish'){
  if(!is_array($in['quiz']??null))throw new InvalidArgumentException('invalid_quiz');$q=quiz_validate($in['quiz']);$turns=quiz_replay($q,$in['moves']);
  $db->beginTransaction();$s=$db->prepare('SELECT COUNT(*) FROM quiz2048_puzzles WHERE owner_sub=? AND created_at>=CURRENT_TIMESTAMP - INTERVAL 1 DAY');$s->execute([$sub]);if((int)$s->fetchColumn()>=20){$db->rollBack();qr(429,['ok'=>false,'error'=>'daily_limit']);}
  $s=$db->prepare("INSERT INTO quiz2048_puzzles(signature,source,owner_sub,author,puzzle_json) VALUES (?,'user',?,?,?)");$s->execute([quiz_signature($q),$sub,$name,json_encode($q,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);$id=(int)$db->lastInsertId();
 }elseif($action==='record'){
  $id=puzzle_id($in['id']??null);$s=$db->prepare('SELECT puzzle_json FROM quiz2048_puzzles WHERE id=?');$s->execute([$id]);$json=$s->fetchColumn();if($json===false)qr(404,['ok'=>false,'error'=>'not_found']);$q=quiz_validate(json_decode($json,true,32,JSON_THROW_ON_ERROR));$turns=quiz_replay($q,$in['moves']);$db->beginTransaction();
 }else qr(400,['ok'=>false,'error'=>'action']);
 $s=$db->prepare('INSERT INTO quiz2048_records(puzzle_id,google_sub,player_name,turns) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE player_name=VALUES(player_name),updated_at=IF(VALUES(turns)<turns,CURRENT_TIMESTAMP,updated_at),turns=LEAST(turns,VALUES(turns))');$s->execute([$id,$sub,$name,$turns]);$db->commit();qr(200,['ok'=>true,'id'=>$id,'turns'=>$turns]);
} catch(InvalidArgumentException|JsonException $e){if(isset($db)&&$db->inTransaction())$db->rollBack();qr(400,['ok'=>false,'error'=>$e instanceof JsonException?'invalid_json':$e->getMessage()]);}
catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();if($e instanceof PDOException&&($e->errorInfo[1]??0)===1062)qr(409,['ok'=>false,'error'=>'duplicate']);error_log('quiz2048: '.$e->getMessage());qr(503,['ok'=>false,'error'=>'storage_unavailable']);}
