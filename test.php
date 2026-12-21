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
use function PoyeshSoftware\TabularTotals\summarize;
function shipments(): Generator {
    foreach ([['A','x',2,500], ['A','y',3,700], ['B','x',-1,-250]] as [$site,$sku,$units,$cents]) {
        yield compact('site','sku','units','cents');
    }
}
$summary = summarize(shipments(), ['site','sku'], ['units','cents'], true);
if (count($summary) !== 6 || $summary[1]['group'] !== ['site'=>'A'] ||
    $summary[1]['metrics']['units']['sum'] !== 5 || $summary[2]['group'] !== [] ||
    $summary[2]['count'] !== 3 || $summary[2]['metrics']['cents'] !== ['sum'=>950,'min'=>-250,'max'=>700]) exit(5);
if (count(summarize(shipments(),['site','sku'],['units'])) !== 3) exit(6);
try { summarize(shipments(),['site'],[]); exit(7); } catch (InvalidArgumentException $e) {}
try { summarize([['site'=>'A','n'=>PHP_INT_MAX],['site'=>'B','n'=>1]],['site'],['n'],true); exit(8); }
catch (OverflowException $e) {}
echo "Multiple measures, subtotals and overflow passed\n";
