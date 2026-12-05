<?php
declare(strict_types=1);
function score2048_random(int &$seed): float {$seed=($seed*1664525+1013904223)&0xffffffff;return $seed/4294967296;}
function score2048_spawn(array &$b,int &$seed,bool $special=false): void {
 $empty=[];foreach($b as $r=>$row)foreach($row as $c=>$v)if(!$v)$empty[]=[$r,$c];
 if(!$empty)return;[$r,$c]=$empty[(int)floor(score2048_random($seed)*count($empty))];$p=score2048_random($seed);
 $b[$r][$c]=$special&&$p<0.12?['double','wild','destroy','lock3','half','bomb'][(int)floor($p/0.02)%6]:(score2048_random($seed)<0.9?2:4);
}
function score2048_locked($v): bool {return is_string($v)&&str_starts_with($v,'lock');}
function score2048_merge($a,$b): ?array {
 if(is_int($a)&&$a>0&&$a===$b)return [$a*2,$a*2,1];
 $numA=is_int($a)&&$a>0;$numB=is_int($b)&&$b>0;$t=$numA?$b:($numB?$a:null);$x=$numA?$a:$b;
 return match($t){'double','wild'=>[$x*2,$x*2,1],'destroy'=>[0,0,0],'half'=>[max(2,intdiv($x,2)),0,0],default=>null};
}
function score2048_slide(array $b,string $d): array {
 $n=count($b);$out=$b;$score=0;$count=0;
 for($i=0;$i<$n;$i++){
  $seg=[];$flush=function()use(&$seg,&$out,$b,&$score,&$count){$a=[];$v=[];foreach($seg as [$r,$c])if($b[$r][$c])$a[]=$b[$r][$c];for($j=0;$j<count($a);$j++){$m=isset($a[$j+1])?score2048_merge($a[$j],$a[$j+1]):null;if($m!==null){if($m[0])$v[]=$m[0];$score+=$m[1];$count+=$m[2];$j++;}else $v[]=$a[$j];}foreach($seg as $j=>[$r,$c])$out[$r][$c]=$v[$j]??0;$seg=[];};
  for($j=0;$j<$n;$j++){[$r,$c]=match($d){'left'=>[$i,$j],'right'=>[$i,$n-1-$j],'up'=>[$j,$i],'down'=>[$n-1-$j,$i]};if(score2048_locked($b[$r][$c]))$flush();else $seg[]=[$r,$c];}$flush();
 }
 $changed=$out!==$b;if($changed)foreach($out as $r=>$row)foreach($row as $c=>$v)if(score2048_locked($v))$out[$r][$c]=$v==='lock1'?2:'lock'.((int)substr($v,4)-1);
 return [$out,$score,$count,$changed];
}
function score2048_replay(int $n,string $mode,int $seed,array $moves): int {
 if(!array_is_list($moves)||count($moves)>20000)throw new InvalidArgumentException('invalid_moves');
 $b=array_fill(0,$n,array_fill(0,$n,0));score2048_spawn($b,$seed);score2048_spawn($b,$seed);$score=0;$best=0;$prev=null;
 foreach($moves as $d){
  if($d==='undo'){if($prev===null)throw new InvalidArgumentException('invalid_undo');[$b,$score]=$prev;$prev=null;continue;}
  if(is_int($d)&&$mode==='special'&&$d>=0&&$d<$n*$n){$r=intdiv($d,$n);$c=$d%$n;if($b[$r][$c]!=='bomb')throw new InvalidArgumentException('invalid_bomb');$prev=[$b,$score];foreach([[0,0],[1,0],[-1,0],[0,1],[0,-1]] as [$dr,$dc])if(isset($b[$r+$dr][$c+$dc]))$b[$r+$dr][$c+$dc]=0;continue;}
  if(!is_string($d)||!in_array($d,['left','right','up','down'],true))throw new InvalidArgumentException('invalid_direction');
  [$out,$gain,$count,$changed]=score2048_slide($b,$d);if(!$changed)throw new InvalidArgumentException('unchanged_move');$prev=[$b,$score];$b=$out;score2048_spawn($b,$seed,$mode==='special');
  $mult=$mode==='special'?($count>=5?3:($count===4?2:($count===3?1.5:($count===2?1.2:1)))):1;
  $score+=(int)round($gain*$mult);$best=max($best,$score);
  if($best>9007199254740991)throw new InvalidArgumentException('score_limit');
 }
 return $best;
}
