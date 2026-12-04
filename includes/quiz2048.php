<?php
declare(strict_types=1);
function quiz_power($v): bool {return is_int($v)&&$v>=2&&$v<=65536&&($v&($v-1))===0;}
function quiz_won(array $q,array $b): bool {$c=0;foreach($b as $row)foreach($row as $v)if($v===$q['goal']['value'])$c++;return $c >= $q['goal']['count'];}
function quiz_validate(array $q): array {
 $n=$q['size']??0;$title=$q['title']??null;$b=$q['board']??null;$g=$q['goal']??null;
 if(($q['version']??null)!==1||!in_array($n,[3,4,5,6,8],true)||!is_string($title)||trim($title)===''||mb_strlen($title)>80||!is_array($b)||!array_is_list($b)||count($b)!==$n||!is_array($g)||!quiz_power($g['value']??null)||!is_int($g['count']??null)||$g['count']<1||$g['count']>$n*$n||($q['terrain']??[])!==[])throw new InvalidArgumentException('invalid_quiz');
 $sum=0;foreach($b as $row){if(!is_array($row)||!array_is_list($row)||count($row)!==$n)throw new InvalidArgumentException('invalid_board');foreach($row as $v){if($v!==0&&!quiz_power($v))throw new InvalidArgumentException('invalid_tile');if($v<=$g['value'])$sum+=$v;}}
 $q=['version'=>1,'title'=>trim($title),'size'=>$n,'board'=>$b,'goal'=>['value'=>$g['value'],'count'=>$g['count']],'terrain'=>[]];
 if($sum<$g['value']*$g['count']||quiz_won($q,$b))throw new InvalidArgumentException('invalid_goal');return $q;
}
function quiz_slide(array $b,string $d): array {
 if(!in_array($d,['left','right','up','down'],true))throw new InvalidArgumentException('invalid_direction');
 $n=count($b);$out=$b;for($i=0;$i<$n;$i++){$coords=[];$a=[];$merged=[];for($j=0;$j<$n;$j++){[$r,$c]=match($d){'left'=>[$i,$j],'right'=>[$i,$n-1-$j],'up'=>[$j,$i],default=>[$n-1-$j,$i]};$coords[]=[$r,$c];if($b[$r][$c])$a[]=$b[$r][$c];}
 for($j=0;$j<count($a);$j++){if(isset($a[$j+1])&&$a[$j]===$a[$j+1]){$merged[]=$a[$j]*2;$j++;}else $merged[]=$a[$j];}foreach($coords as $j=>[$r,$c])$out[$r][$c]=$merged[$j]??0;}return $out;
}
function quiz_replay(array $q,array $moves): int {
 if(!array_is_list($moves)||count($moves)<1||count($moves)>10000)throw new InvalidArgumentException('invalid_moves');
 $b=$q['board'];foreach($moves as $d){if(!is_string($d)||quiz_won($q,$b))throw new InvalidArgumentException('invalid_moves');$next=quiz_slide($b,$d);if($next===$b)throw new InvalidArgumentException('unchanged_move');$b=$next;}if(!quiz_won($q,$b))throw new InvalidArgumentException('not_solved');return count($moves);
}
function quiz_signature(array $q): string {
 $n=$q['size'];$unit=$q['goal']['value'];foreach($q['board'] as $row)foreach($row as $v)if($v)$unit=min($unit,$v);
 $a=array_map(fn($row)=>array_map(fn($v)=>intdiv($v,$unit),$row),$q['board']);$variants=[];
 for($k=0;$k<4;$k++){$variants[]=json_encode($a);$variants[]=json_encode(array_map('array_reverse',$a));$rot=$a;for($i=0;$i<$n;$i++)for($j=0;$j<$n;$j++)$rot[$i][$j]=$a[$n-1-$j][$i];$a=$rot;}
 sort($variants,SORT_STRING);return hash('sha256',$n.'|'.intdiv($q['goal']['value'],$unit).'|'.$q['goal']['count'].'|'.$variants[0]);
}
