<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../includes/quiz2048.php';
require_once __DIR__.'/../includes/db.php';
if($argc!==2){fwrite(STDERR,"Usage: php scripts/quiz2048-import.php /path/to/quiz-official.json\n");exit(1);}
$rows=json_decode(file_get_contents($argv[1]),true,32,JSON_THROW_ON_ERROR);
if(!is_array($rows)||!array_is_list($rows))throw new RuntimeException('Invalid catalog');
// Trusted operator import only. Verify solvability beforehand with node quiz-test.js.
$db=gamelab_db();$db->beginTransaction();$count=0;
try{$s=$db->prepare("INSERT INTO quiz2048_puzzles(signature,source,author,puzzle_json) VALUES (?,'official','STIMPACK',?) ON DUPLICATE KEY UPDATE id=id");foreach($rows as $raw){$q=quiz_validate($raw);$s->execute([quiz_signature($q),json_encode($q,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);$count+=$s->rowCount()===1?1:0;}$db->commit();echo "Imported $count puzzles\n";}catch(Throwable $e){$db->rollBack();throw $e;}
