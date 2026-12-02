<?php
declare(strict_types=1);
// Trusted local game server only. Never accept a browser request.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/../../includes/db.php';
$db = null;
try {
    $raw = stream_get_contents(STDIN, 8193);
    if ($raw === false || strlen($raw)>8192) throw new RuntimeException('invalid_input');
    $in = json_decode($raw,true,32,JSON_THROW_ON_ERROR);
    $id = $in['matchId'] ?? '';
    $op = $in['action'] ?? '';
    if ($op !== 'recover' && (!is_string($id) || !preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/D',$id))) throw new RuntimeException('invalid_match');
    if (!in_array($op,['reserve','settle','refund','record_winner','recover'],true)) throw new RuntimeException('invalid_action');
    $db = gamelab_db();
    $db->beginTransaction();
    $query = function(string $sql,array $args=[]) use ($db): PDOStatement {
        $s=$db->prepare($sql); $s->execute($args); return $s;
    };
    $day=(new DateTimeImmutable('now',new DateTimeZone('Asia/Seoul')))->format('Y-m-d');
    $ledger=function(string $sub,string $key,string $type,int $delta,int $balance) use ($query): void {
        $query('INSERT INTO poker_mp_ledger (google_sub,event_key,event_type,delta,balance_after) VALUES (?,?,?,?,?)',[$sub,$key,$type,$delta,$balance]);
    };
    if ($op==='recover') {
        // Run only while the single game server is stopped or before accepting traffic.
        $matches=$query("SELECT match_id,buy_in,winner_sub FROM poker_mp_matches WHERE status='reserved' ORDER BY match_id LIMIT 20 FOR UPDATE")->fetchAll();
        foreach($matches as $m) {
            $mid=$m['match_id'];
            $players=$query('SELECT google_sub FROM poker_mp_match_players WHERE match_id=? ORDER BY google_sub',[$mid])->fetchAll(PDO::FETCH_COLUMN);
            $winner=$m['winner_sub'];
            if(count($players)<2 || ($winner!==null && !in_array($winner,$players,true))) throw new RuntimeException('match_conflict');
            $action=$winner===null?'refund':'settle';
            foreach($players as $sub) {
                $wallet=$query('SELECT chips FROM poker_mp_wallets WHERE google_sub=? FOR UPDATE',[$sub])->fetch();
                if(!$wallet) throw new RuntimeException('match_conflict');
                $delta=$winner===null?(int)$m['buy_in']:($sub===$winner?(int)$m['buy_in']*count($players):0);
                $balance=(int)$wallet['chips']+$delta;
                if($delta) $query('UPDATE poker_mp_wallets SET chips=? WHERE google_sub=?',[$balance,$sub]);
                $ledger($sub,$mid.':'.$action,$action,$delta,$balance);
            }
            $query('UPDATE poker_mp_matches SET status=? WHERE match_id=?',[$winner===null?'refunded':'settled',$mid]);
        }
        $db->commit();
        echo json_encode(['ok'=>true,'recovered'=>count($matches)],JSON_THROW_ON_ERROR)."\n";
        exit;
    }
    if ($op==='reserve') {
        $buy=$in['buyIn']??null; $players=$in['players']??null;
        if (!is_int($buy)||$buy<1||$buy>1000000||!is_array($players)||count($players)<2||count($players)>8) throw new RuntimeException('invalid_reservation');
        foreach($players as $sub) if(!is_string($sub)||!preg_match('/^[0-9]{8,32}$/D',$sub)) throw new RuntimeException('invalid_player');
        if(count(array_unique($players))!==count($players)) throw new RuntimeException('duplicate_player');
        sort($players,SORT_STRING);
        $query('INSERT INTO poker_mp_matches (match_id,buy_in) VALUES (?,?) ON DUPLICATE KEY UPDATE match_id=match_id',[$id,$buy]);
        $match=$query('SELECT * FROM poker_mp_matches WHERE match_id=? FOR UPDATE',[$id])->fetch();
        $existing=$query('SELECT google_sub FROM poker_mp_match_players WHERE match_id=? ORDER BY google_sub',[$id])->fetchAll(PDO::FETCH_COLUMN);
        if($existing) {
            if((int)$match['buy_in']!==$buy||$existing!==$players||$match['status']!=='reserved') throw new RuntimeException('match_conflict');
        } else {
            foreach($players as $sub) {
                $query('INSERT INTO poker_mp_wallets (google_sub,chips,refill_day) VALUES (?,200,?) ON DUPLICATE KEY UPDATE google_sub=google_sub',[$sub,$day]);
                $wallet=$query('SELECT chips FROM poker_mp_wallets WHERE google_sub=? FOR UPDATE',[$sub])->fetch();
                if(!$query("SELECT id FROM poker_mp_ledger WHERE google_sub=? AND event_key='initial'",[$sub])->fetch()) $ledger($sub,'initial','initial',200,200);
                if($query("SELECT p.match_id FROM poker_mp_match_players p JOIN poker_mp_matches m ON m.match_id=p.match_id WHERE p.google_sub=? AND m.status='reserved' LIMIT 1 FOR UPDATE",[$sub])->fetch()) throw new RuntimeException('already_reserved');
                $balance=(int)$wallet['chips'];
                if($balance<$buy) throw new RuntimeException('insufficient_chips');
                $query('UPDATE poker_mp_wallets SET chips=? WHERE google_sub=?',[$balance-$buy,$sub]);
                $query('INSERT INTO poker_mp_match_players (match_id,google_sub) VALUES (?,?)',[$id,$sub]);
                $ledger($sub,$id.':reserve','reserve',-$buy,$balance-$buy);
            }
        }
    } else {
        $match=$query('SELECT * FROM poker_mp_matches WHERE match_id=? FOR UPDATE',[$id])->fetch();
        if(!$match) throw new RuntimeException('unknown_match');
        $players=$query('SELECT google_sub FROM poker_mp_match_players WHERE match_id=? ORDER BY google_sub',[$id])->fetchAll(PDO::FETCH_COLUMN);
        $winner=in_array($op,['settle','record_winner'],true)?($in['winner']??null):null;
        if(in_array($op,['settle','record_winner'],true) && (!is_string($winner)||!in_array($winner,$players,true))) throw new RuntimeException('invalid_winner');
        if ($op==='record_winner') {
            if (!in_array($match['status'],['reserved','settled'],true) ||
                ($match['winner_sub']!==null && $match['winner_sub']!==$winner) ||
                ($match['status']==='settled' && $match['winner_sub']!==$winner)) throw new RuntimeException('match_conflict');
            if($match['status']==='reserved') $query('UPDATE poker_mp_matches SET winner_sub=? WHERE match_id=?',[$winner,$id]);
            $db->commit();
            echo json_encode(['ok'=>true],JSON_THROW_ON_ERROR)."\n";
            exit;
        }
        if ($match['winner_sub']!==null && ($op==='refund' || $match['winner_sub']!==$winner)) throw new RuntimeException('match_conflict');
        $status=$op==='settle'?'settled':'refunded';
        if($match['status']===$status) {
            if($op==='settle' && $match['winner_sub']!==$winner) throw new RuntimeException('match_conflict');
        } elseif($match['status']!=='reserved') throw new RuntimeException('match_conflict');
        else {
            $buy=(int)$match['buy_in'];
            foreach($players as $sub) {
                $wallet=$query('SELECT chips FROM poker_mp_wallets WHERE google_sub=? FOR UPDATE',[$sub])->fetch();
                $delta=$op==='refund'?$buy:($sub===$winner?$buy*count($players):0);
                $balance=(int)$wallet['chips']+$delta;
                if($delta) $query('UPDATE poker_mp_wallets SET chips=? WHERE google_sub=?',[$balance,$sub]);
                $ledger($sub,$id.':'.$op,$op,$delta,$balance);
            }
            $query('UPDATE poker_mp_matches SET status=?,winner_sub=? WHERE match_id=?',[$status,$winner,$id]);
        }
    }
    $db->commit();
    echo json_encode(['ok'=>true],JSON_THROW_ON_ERROR)."\n";
} catch(Throwable $e) {
    if($db instanceof PDO && $db->inTransaction()) $db->rollBack();
    $allowed=['invalid_input','invalid_match','invalid_action','invalid_reservation','invalid_player','duplicate_player','match_conflict','already_reserved','insufficient_chips','unknown_match','invalid_winner'];
    $error=in_array($e->getMessage(),$allowed,true)?$e->getMessage():'storage_unavailable';
    if($error==='storage_unavailable') error_log('Poker settlement: '.$e->getMessage());
    echo json_encode(['ok'=>false,'error'=>$error])."\n";
    exit(1);
}
