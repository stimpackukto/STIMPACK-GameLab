<?php
declare(strict_types=1);
// OAuth broker only. Game data is transferred directly between browser and Google Drive.
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
const ACARS_DRIVE_SCOPE = 'https://www.googleapis.com/auth/drive.appdata';
const ACARS_DRIVE_CALLBACK = 'https://stimpack.pe.kr/games/acars/api/drive.php';
function drive_json(int $status, array $data): never {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}
function drive_back(string $status): never {
    $attempt=(string)($GLOBALS['acarsDriveAttempt']??'');
    if ($attempt!=='') $_SESSION['acars_drive_result']=['attempt'=>$attempt,'status'=>$status,'expires'=>time()+600];
    session_write_close();
    header('Content-Type: text/html; charset=utf-8');
    $json=json_encode($status, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
    echo '<!doctype html><html lang="ko"><meta charset="utf-8"><title>ACARS Drive</title><p id="result"></p><script>const status='.$json.';document.getElementById("result").textContent=status==="connected"?"인증 완료. 게임 창으로 돌아가세요.":"인증 실패: "+status+" · 게임 창으로 돌아가세요.";if(window.opener){window.opener.postMessage({type:"acars-drive-auth",status},location.origin);if(status==="connected")window.close();}</script></html>';
    exit;
}
function drive_google(string $url, ?array $form = null, ?string $bearer = null): array {
    $ch = curl_init($url);
    if ($ch === false) throw new RuntimeException('curl');
    $headers = ['Accept: application/json'];
    if ($bearer !== null) $headers[] = 'Authorization: Bearer ' . $bearer;
    if ($form !== null) $headers[] = 'Content-Type: application/x-www-form-urlencoded';
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_HTTPHEADER=>$headers,CURLOPT_FOLLOWLOCATION=>false]);
    if ($form !== null) curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($form,'','&',PHP_QUERY_RFC3986)]);
    $raw=curl_exec($ch);
    $status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);
    curl_close($ch);
    $data=is_string($raw)?json_decode($raw,true):null;
    if ($status!==200 || !is_array($data)) {
        if (is_array($data) && ($data['error']??'')==='invalid_grant') throw new DomainException('expired-grant');
        throw new RuntimeException('google-request');
    }
    return $data;
}
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
session_start();
$sub=(string)($_SESSION['google_user']['sub']??'');

$account=$sub===''?'guest':hash('sha256','acars:'.$sub);
function drive_valid_account(string $value): bool {return $value==='guest'||preg_match('/^[a-f0-9]{64}$/D',$value)===1;}
function drive_subject_account(string $subject): string {return hash('sha256','acars:'.$subject);}
$method=$_SERVER['REQUEST_METHOD']??'';
if ($sub === '') drive_json(401, ['error'=>'login-required']);
$action=(string)($_POST['action']??'');
$callback=$method==='GET' && (isset($_GET['code']) || isset($_GET['error']) || isset($_GET['state']));
try {
    $config=require '/etc/stimpack/google_oauth.php';
    $client=(string)($config['client_id']??'');
    $secret=(string)($config['client_secret']??'');
    if ($client===''||$secret==='') throw new RuntimeException('configuration');
    // A stale game page may retain its original account after the PHP session expires.
    // Issue a fresh CSRF only to a same-origin request using the custom account header.
    $expected=(string)($_SERVER['HTTP_X_ACARS_ACCOUNT']??'');
    if ($method==='GET' && !$callback && isset($_GET['prepare'])) {
        if (!drive_valid_account($expected)) drive_json(400,['error'=>'invalid-account']);
        if ($sub!=='' && $expected!==$account) drive_json(403,['error'=>'account-changed']);
        if (empty($_SESSION['acars_drive_csrf'])) $_SESSION['acars_drive_csrf']=bin2hex(random_bytes(32));
        drive_json(200,['csrf'=>$_SESSION['acars_drive_csrf']]);
    }
    if ($method==='POST' && $action==='connect') {
        $attempt=(string)($_POST['attempt']??'');
        if (!preg_match('/^[a-f0-9]{32}$/D',$attempt)) drive_json(400,['error'=>'invalid-attempt']);
        $GLOBALS['acarsDriveAttempt']=$attempt;
        $csrf=(string)($_SESSION['acars_drive_csrf']??'');
        if ($csrf===''||!hash_equals($csrf,(string)($_POST['csrf']??''))) drive_back('csrf');
        $expected=(string)($_POST['account']??'');
        if (!drive_valid_account($expected)||($sub!==''&&$expected!==$account)) drive_back('wrong-account');
        $state=bin2hex(random_bytes(32));
        $verifier=bin2hex(random_bytes(48));
        $_SESSION['acars_drive_pending']=['state'=>$state,'sub'=>$sub,'account'=>$expected,'verifier'=>$verifier,'attempt'=>$attempt,'expires'=>time()+600];
        $params=['client_id'=>$client,'redirect_uri'=>ACARS_DRIVE_CALLBACK,'response_type'=>'code',
            'scope'=>'openid '.ACARS_DRIVE_SCOPE,'state'=>$state,'access_type'=>'offline','prompt'=>$sub===''&&$expected!=='guest'?'select_account consent':'consent',
            'login_hint'=>(string)($_SESSION['google_user']['email']??''),
            'code_challenge'=>rtrim(strtr(base64_encode(hash('sha256',$verifier,true)),'+/','-_'),'='),
            'code_challenge_method'=>'S256'];
        header('Location: https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query($params,'','&',PHP_QUERY_RFC3986),true,303);
        exit;
    }
    if ($callback) {
        $pending=$_SESSION['acars_drive_pending']??null;
        if (!is_array($pending)||($pending['sub']??'')!==$sub||($pending['expires']??0)<time()||
            !hash_equals((string)$pending['state'],(string)($_GET['state']??''))) drive_back('invalid');
        $GLOBALS['acarsDriveAttempt']=(string)($pending['attempt']??'');
        unset($_SESSION['acars_drive_pending']);
        if (isset($_GET['error'])||empty($_GET['code'])) drive_back('denied');
        $token=drive_google('https://oauth2.googleapis.com/token',[
            'code'=>(string)$_GET['code'],'client_id'=>$client,'client_secret'=>$secret,
            'redirect_uri'=>ACARS_DRIVE_CALLBACK,'grant_type'=>'authorization_code','code_verifier'=>$pending['verifier']]);
        $access=(string)($token['access_token']??'');
        if ($access===''||!in_array(ACARS_DRIVE_SCOPE,explode(' ',(string)($token['scope']??'')),true)) drive_back('denied');
        $user=drive_google('https://openidconnect.googleapis.com/v1/userinfo',null,$access);
        $expected=(string)($pending['account']??'');
        if (!drive_valid_account($expected)||empty($user['sub'])||($sub!==''&&$user['sub']!==$sub)||
            ($expected!=='guest'&&!hash_equals($expected,drive_subject_account((string)$user['sub'])))) drive_back('wrong-account');
        $previous=$_SESSION['acars_drive_grant']??[];
        $refresh=(string)($token['refresh_token']??(($previous['account']??(($previous['sub']??'')===''?'guest':drive_subject_account((string)$previous['sub'])))===$expected&&($previous['driveSub']??'')===($user['sub']??'')?($previous['refresh']??''):''));
        $_SESSION['acars_drive_grant']=['driveSub'=>(string)$user['sub'],'sub'=>$sub,'account'=>$expected,'access'=>$access,'refresh'=>$refresh,'expires'=>time()+max(0,(int)($token['expires_in']??3600)-60)];
        drive_back('connected');
    }
    // Same-origin AJAX only, bound to the account of the embedding page.
    if ($method!=='GET'||!drive_valid_account($expected)||($sub!==''&&$expected!==$account)) drive_json(403,['error'=>'account-changed']);
    if (isset($_GET['attempt'])) {
        $result=$_SESSION['acars_drive_result']??null;
        $attempt=(string)$_GET['attempt'];
        if (is_array($result)&&($result['expires']??0)>=time()&&hash_equals((string)$result['attempt'],$attempt)) drive_json(200,['status'=>$result['status']]);
        drive_json(200,['status'=>'pending']);
    }
    $grant=$_SESSION['acars_drive_grant']??null;
    if (!is_array($grant)) drive_json(428,['error'=>$sub===''&&$expected!=='guest'?'session-expired':'drive-consent-required']);
    $grantAccount=(string)($grant['account']??(($grant['sub']??'')===''?'guest':drive_subject_account((string)$grant['sub'])));
    if ($grantAccount!==$expected||($expected!=='guest'&&!hash_equals($expected,drive_subject_account((string)($grant['driveSub']??''))))||($sub!==''&&($grant['driveSub']??'')!==$sub)) drive_json(428,['error'=>'drive-consent-required']);
    if (($grant['expires']??0)<=time()) {
        if (empty($grant['refresh'])) drive_json(428,['error'=>'drive-consent-required']);
        try {
            $token=drive_google('https://oauth2.googleapis.com/token',['client_id'=>$client,'client_secret'=>$secret,'refresh_token'=>$grant['refresh'],'grant_type'=>'refresh_token']);
        } catch (DomainException $e) {
            unset($_SESSION['acars_drive_grant']);
            drive_json(428,['error'=>'drive-consent-required']);
        }
        if (empty($token['access_token'])) throw new RuntimeException('refresh');
        if (isset($token['scope'])&&!in_array(ACARS_DRIVE_SCOPE,explode(' ',(string)$token['scope']),true)) {
            unset($_SESSION['acars_drive_grant']);
            drive_json(428,['error'=>'drive-consent-required']);
        }
        $grant['access']=(string)$token['access_token'];
        $grant['expires']=time()+max(0,(int)($token['expires_in']??3600)-60);
        if (!empty($token['refresh_token'])) $grant['refresh']=(string)$token['refresh_token'];
        $_SESSION['acars_drive_grant']=$grant;
    }
    drive_json(200,['account'=>$expected,'accessToken'=>$grant['access']]);
} catch (Throwable $e) {
    error_log('ACARS Drive OAuth request failed');
    if ($callback||($method==='POST'&&$action==='connect')) drive_back('failed');
    drive_json(503,['error'=>'drive-auth-unavailable']);
}
