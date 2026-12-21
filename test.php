<?php
require __DIR__.'/totals.php';
use function PoyeshSoftware\TabularTotals\totals;
$rows = (function () {
    foreach ([['01','x','008'],['1','x',2],['01','x','-3'],['01','y','0']] as [$id,$zone,$units]) {
        yield compact('id','zone','units');
    }
})();
$out = totals($rows,['id','zone'],'units');
if (count($out)!==3 || $out[0] !== ['group'=>['id'=>'01','zone'=>'x'],'count'=>2,'sum'=>5,'min'=>-3,'max'=>8]) exit(1);
if (totals([],['id'],'n')!==[]) exit(2);
foreach (['2.3','1e3',null,true,1.5,''] as $bad) {
    try { totals([['id'=>0,'n'=>$bad]],['id'],'n'); exit(3); }
    catch (UnexpectedValueException $e) {}
}
foreach ([[PHP_INT_MAX,1],[PHP_INT_MIN,-1],[(string)PHP_INT_MAX.'0']] as $ns) {
    try { totals(array_map(fn($n)=>['id'=>0,'n'=>$n],$ns),['id'],'n'); exit(4); }
    catch (OverflowException $e) {}
}
echo "All checks passed\n";
