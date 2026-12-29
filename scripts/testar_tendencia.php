<?php
// Baixe antes: https://raw.githubusercontent.com/coinmetrics/data/master/csv/btc.csv
// Uso: php scripts/testar_tendencia.php caminho/btc.csv
require dirname(__DIR__) . '/src/Tendencia.php';
use Elionai\AnaliseBitcoin\Tendencia;
$h = fopen($argv[1] ?? 'btc.csv','r'); $c = fgetcsv($h); $it = array_search('time',$c); $ip = array_search('PriceUSD',$c);
$d=[];$p=[]; while (($l=fgetcsv($h))!==false) if ($l[$ip]!=='' && $l[$it] >= '2012-01-01') { $d[]=$l[$it]; $p[]=(float)$l[$ip]; }
echo "dados {$d[0]} a ".end($d)." (".count($p).")\n";
foreach (['2012-01-01','2020-01-01'] as $desde) foreach ([30,90] as $hz) {
  $r=[];
  for ($i=199; $i+$hz<count($p); $i++) { if ($d[$i]<$desde) continue;
    $a=Tendencia::analisar(array_slice($p,$i-199,200)); $v=($p[$i+$hz]/$p[$i]-1)*100;
    foreach ([$a['direcao'],'todos'] as $k) { $r[$k][0]=($r[$k][0]??0)+1; $r[$k][1]=($r[$k][1]??0)+($v>0); $r[$k][2][]=$v; } }
  echo "desde $desde, $hz dias depois\n";
  foreach ($r as $k=>[$n,$s,$vs]) { sort($vs); printf("  %-10s dias=%4d subiu=%.0f%% mediana=%+.1f%%\n",$k,$n,100*$s/$n,$vs[intdiv($n,2)]); }
}
