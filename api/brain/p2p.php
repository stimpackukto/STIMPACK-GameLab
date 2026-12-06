<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, private');
header('Vary: Cookie');
header('X-Content-Type-Options: nosniff');
require_once __DIR__.'/../../includes/db.php';
function bp_reply(int $status,array $data): never {
 http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);exit;
}
function bp_room(PDO $db,string $id,string $sub,bool $lock=false): array {
 $s=$db->prepare('SELECT * FROM brain_p2p_rooms WHERE id=? AND (host_sub=? OR guest_sub=?) AND expires_at>UTC_TIMESTAMP()'.($lock?' FOR UPDATE':''));
 $s->execute([$id,$sub,$sub]);$room=$s->fetch();
 if(!$room)throw new DomainException('room_missing');return $room;
}
function bp_view(array $r,string $sub): array {
 $host=$r['host_sub']===$sub;
 return ['id'=>$r['id'],'game'=>$r['game'],'mode'=>$r['mode'],'role'=>$host?'host':'guest','peer'=>$host?$r['guest_name']:$r['host_name'],'state'=>$r['state'],'seed'=>(int)$r['seed'],'offer'=>$host?null:$r['offer'],'answer'=>$host?$r['answer']:null];
}
try {
 $method=$_SERVER['REQUEST_METHOD']??'';
 if(!in_array($method,['GET','POST'],true))bp_reply(405,['ok'=>false,'error'=>'method']);
 session_start();$u=$_SESSION['google_user']??[];$sub=is_array($u)?(string)($u['sub']??''):'';
 $logged=preg_match('/^[0-9]{8,32}$/D',$sub)===1;
 if($logged&&!isset($_SESSION['brain_p2p_csrf']))$_SESSION['brain_p2p_csrf']=bin2hex(random_bytes(32));
 $csrf=$logged?$_SESSION['brain_p2p_csrf']:null;
 $name=$logged?mb_substr(trim((string)($u['name']??'')),0,100):'';if($name==='')$name='플레이어';
 session_write_close();
 if($method==='GET'&&($_GET['action']??'')==='session')bp_reply(200,['ok'=>true,'loggedIn'=>$logged,'csrf'=>$csrf]);
 if(!$logged)bp_reply(401,['ok'=>false,'error'=>'login_required']);
 $db=gamelab_db();
 if($method==='GET'){
  if(($_GET['action']??'')==='rooms'){
   $game=$_GET['game']??'';$mode=$_GET['mode']??'';
   foreach([$game,$mode] as $v)if(!is_string($v)||!preg_match('/^[a-z0-9_-]{1,48}$/D',$v))throw new InvalidArgumentException('scope');
   $s=$db->prepare("SELECT id,host_name,host_sub=? AS mine FROM brain_p2p_rooms WHERE game=? AND mode=? AND state='waiting' AND expires_at>UTC_TIMESTAMP() ORDER BY expires_at DESC LIMIT 50");$s->execute([$sub,$game,$mode]);
   $rooms=array_map(fn($x)=>['id'=>$x['id'],'host'=>$x['host_name'],'mine'=>(bool)$x['mine']],$s->fetchAll());bp_reply(200,['ok'=>true,'rooms'=>$rooms]);
  }
  if(($_GET['action']??'')!=='poll')throw new InvalidArgumentException('action');
  $id=(string)($_GET['id']??'');if(!preg_match('/^[a-f0-9]{32}$/D',$id))throw new InvalidArgumentException('room_id');
  $room=bp_room($db,$id,$sub);$side=$room['host_sub']===$sub?'guest':'host';
  if($room['state']==='waiting'&&$room['host_sub']===$sub&&($_GET['keep']??'')==='1'){
   $s=$db->prepare("UPDATE brain_p2p_rooms SET expires_at=UTC_TIMESTAMP()+INTERVAL 90 SECOND WHERE id=? AND host_sub=? AND state='waiting' AND expires_at>UTC_TIMESTAMP()");$s->execute([$id,$sub]);
  }
  $after=filter_var($_GET['after']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>128]]);
  if($after===false)throw new InvalidArgumentException('cursor');
  $s=$db->prepare('SELECT seq,candidate_json FROM brain_p2p_ice WHERE room_id=? AND side=? AND seq>? ORDER BY seq LIMIT 128');$s->execute([$id,$side,$after]);
  $ice=array_map(fn($row)=>['seq'=>(int)$row['seq'],'candidate'=>json_decode($row['candidate_json'],true,8,JSON_THROW_ON_ERROR)],$s->fetchAll());
  bp_reply(200,['ok'=>true,'room'=>bp_view($room,$sub),'ice'=>$ice]);
 }
 if(($_SERVER['HTTP_ORIGIN']??'')!=='https://stimpack.pe.kr'||!hash_equals($csrf,(string)($_SERVER['HTTP_X_BRAIN_CSRF']??'')))bp_reply(403,['ok'=>false,'error'=>'csrf']);
 if(!str_starts_with(strtolower($_SERVER['CONTENT_TYPE']??''),'application/json'))bp_reply(415,['ok'=>false,'error'=>'content_type']);
 $raw=file_get_contents('php://input',false,null,0,98305);if($raw===false||strlen($raw)>98304)bp_reply(413,['ok'=>false,'error'=>'size']);
 $in=json_decode($raw,true,16,JSON_THROW_ON_ERROR);if(!is_array($in))throw new InvalidArgumentException('body');
 $action=$in['action']??'';
 if(in_array($action,['join','create','enter'],true)){
  $game=$in['game']??null;$mode=$in['mode']??null;
  foreach([$game,$mode] as $v)if(!is_string($v)||!preg_match('/^[a-z0-9_-]{1,48}$/D',$v))throw new InvalidArgumentException('scope');
  $scope=$game.':'.$mode;$target=$in['id']??null;
  if($action==='enter'&&(!is_string($target)||!preg_match('/^[a-f0-9]{32}$/D',$target)))throw new InvalidArgumentException('room_id');
  // Serialize matching across all users of this game/mode, and joins by the same account.
  $db->beginTransaction();
  foreach(['account:'.$sub,'queue:'.$scope] as $lock){
   $s=$db->prepare('INSERT IGNORE INTO brain_p2p_locks(scope) VALUES (?)');$s->execute([$lock]);
   $s=$db->prepare('SELECT scope FROM brain_p2p_locks WHERE scope=? FOR UPDATE');$s->execute([$lock]);$s->fetch();
  }
  $s=$db->prepare("SELECT * FROM brain_p2p_rooms WHERE (host_sub=? OR guest_sub=?) AND state<>'closed' AND expires_at>UTC_TIMESTAMP() LIMIT 1 FOR UPDATE");$s->execute([$sub,$sub]);$existing=$s->fetch();
  if($existing){
   $db->commit();
   if($existing['game']!==$game||$existing['mode']!==$mode||($action!=='join'&&($action!=='create'||$existing['state']!=='waiting'||$existing['host_sub']!==$sub)&&($action!=='enter'||$existing['id']!==$target)))bp_reply(409,['ok'=>false,'error'=>'already_matched']);
   bp_reply(200,['ok'=>true,'room'=>bp_view($existing,$sub)]);
  }
  $r=false;
  if($action==='enter'){
   $s=$db->prepare("SELECT * FROM brain_p2p_rooms WHERE id=? AND game=? AND mode=? AND state='waiting' AND host_sub<>? AND expires_at>UTC_TIMESTAMP() FOR UPDATE");$s->execute([$target,$game,$mode,$sub]);$r=$s->fetch();
   if(!$r)throw new DomainException('room_unavailable');
  }elseif($action==='join'){
   $s=$db->prepare("SELECT * FROM brain_p2p_rooms WHERE game=? AND mode=? AND state='waiting' AND host_sub<>? AND expires_at>UTC_TIMESTAMP() ORDER BY expires_at LIMIT 1 FOR UPDATE");$s->execute([$game,$mode,$sub]);$r=$s->fetch();
  }
  if($r){
   $id=$r['id'];$s=$db->prepare("UPDATE brain_p2p_rooms SET guest_sub=?,guest_name=?,state='matched',expires_at=UTC_TIMESTAMP()+INTERVAL 3 MINUTE WHERE id=?");$s->execute([$sub,$name,$id]);
  }else{
   $id=bin2hex(random_bytes(16));$s=$db->prepare("INSERT INTO brain_p2p_rooms(id,game,mode,host_sub,host_name,seed,expires_at) VALUES (?,?,?,?,?,?,UTC_TIMESTAMP()+INTERVAL 90 SECOND)");$s->execute([$id,$game,$mode,$sub,$name,random_int(0,4294967295)]);
  }
  $r=bp_room($db,$id,$sub);$db->commit();bp_reply(200,['ok'=>true,'room'=>bp_view($r,$sub)]);
 }
 $id=$in['id']??null;if(!is_string($id)||!preg_match('/^[a-f0-9]{32}$/D',$id))throw new InvalidArgumentException('room_id');
 $db->beginTransaction();$r=bp_room($db,$id,$sub,true);
 if($action==='leave'){
  $s=$db->prepare("UPDATE brain_p2p_rooms SET state='closed',offer=NULL,answer=NULL,expires_at=UTC_TIMESTAMP()+INTERVAL 1 MINUTE WHERE id=?");$s->execute([$id]);
  $s=$db->prepare('DELETE FROM brain_p2p_ice WHERE room_id=?');$s->execute([$id]);
 }elseif($action==='ice'){
  if($r['state']!=='matched')throw new DomainException('invalid_state');
  $side=$r['host_sub']===$sub?'host':'guest';$seq=$in['seq']??null;$candidate=$in['candidate']??null;
  if(!is_int($seq)||$seq<1||$seq>128||!is_array($candidate)||!is_string($candidate['candidate']??null)||strlen($candidate['candidate'])>2048||!str_starts_with($candidate['candidate'],'candidate:'))throw new InvalidArgumentException('candidate');
  $mid=$candidate['sdpMid']??null;$idx=$candidate['sdpMLineIndex']??null;
  if(($mid!==null&&(!is_string($mid)||strlen($mid)>64))||($idx!==null&&(!is_int($idx)||$idx<0||$idx>8))||($mid===null&&$idx===null))throw new InvalidArgumentException('candidate');
  $json=json_encode(['candidate'=>$candidate['candidate'],'sdpMid'=>$mid,'sdpMLineIndex'=>$idx],JSON_THROW_ON_ERROR);
  $s=$db->prepare('INSERT IGNORE INTO brain_p2p_ice(room_id,side,seq,candidate_json) VALUES (?,?,?,?)');$s->execute([$id,$side,$seq,$json]);
 }elseif(in_array($action,['offer','answer'],true)){
  $host=$r['host_sub']===$sub;
  if($r['state']!=='matched'||($action==='offer')!==$host||($action==='answer'&&!$r['offer']))throw new DomainException('invalid_state');
  $sdp=$in['sdp']??null;
  if(!is_string($sdp)||strlen($sdp)>65536||!str_starts_with($sdp,'v=0'))throw new InvalidArgumentException('sdp');
  if($r[$action]!==null&&$r[$action]!==$sdp)throw new DomainException('signal_exists');
  $s=$db->prepare("UPDATE brain_p2p_rooms SET ".$action."=? WHERE id=?");$s->execute([$sdp,$id]);
 }else throw new InvalidArgumentException('action');
 $r=bp_room($db,$id,$sub);$db->commit();bp_reply(200,['ok'=>true,'room'=>bp_view($r,$sub)]);
}catch(DomainException $e){if(isset($db)&&$db->inTransaction())$db->rollBack();bp_reply(409,['ok'=>false,'error'=>$e->getMessage()]);}
catch(InvalidArgumentException|JsonException $e){if(isset($db)&&$db->inTransaction())$db->rollBack();bp_reply(400,['ok'=>false,'error'=>'invalid_request']);}
catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();error_log('brain p2p: '.$e->getMessage());bp_reply(503,['ok'=>false,'error'=>'storage_unavailable']);}
