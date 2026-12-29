<?php

use Elionai\AnaliseBitcoin\AppLogger;
use Elionai\AnaliseBitcoin\BitcoinMarketData;
use Elionai\AnaliseBitcoin\BitcoinTicker;
use Elionai\AnaliseBitcoin\Cache;
use Elionai\AnaliseBitcoin\DolarExchangeRate;
use Elionai\AnaliseBitcoin\Estatisticas;
use Elionai\AnaliseBitcoin\Grafico;
use Elionai\AnaliseBitcoin\Tendencia;

require dirname(__DIR__) . '/vendor/autoload.php';

date_default_timezone_set('America/Sao_Paulo');
$utc = new DateTimeZone('UTC');
$logger = (new AppLogger())->criarLogger();
$erros = [];

// Moeda: apenas BRL ou USD.
$moeda = ($_GET['currency'] ?? 'BRL') === 'USD' ? 'USD' : 'BRL';

// Período: por padrão, os últimos 30 dias já encerrados (dias em UTC).
$ontem = new DateTimeImmutable('yesterday', $utc);
$lerData = function (string $campo, DateTimeImmutable $padrao) use ($utc, &$erros): DateTimeImmutable {
    $texto = $_GET[$campo] ?? '';
    if ($texto === '') {
        return $padrao;
    }
    $data = is_string($texto) ? DateTimeImmutable::createFromFormat('!Y-m-d', $texto, $utc) : false;
    if ($data === false || $data->format('Y-m-d') !== $texto) {
        $erros[] = 'Data inválida: foi usado o período padrão.';
        return $padrao;
    }
    return $data;
};

$dataFinal = $lerData('fim', $ontem);
if ($dataFinal > $ontem) {
    $dataFinal = $ontem;
    $erros[] = 'A data final foi ajustada para o último dia encerrado.';
}
$dataInicial = $lerData('inicio', $dataFinal->modify('-29 days'));

if ($dataInicial > $dataFinal || $dataInicial->diff($dataFinal)->days >= 1000) {
    $dataInicial = $dataFinal->modify('-29 days');
    $erros[] = 'O período deve ter de 1 a 1000 dias: foram usados 30 dias.';
}
$dias = $dataInicial->diff($dataFinal)->days + 1;

// Histórico guardado por 1 hora.
$historico = fn(int $limite, DateTimeImmutable $fim, DateTimeImmutable $inicio): array => Cache::lembrar(
    "historico:$limite:{$fim->format('Y-m-d')}:{$inicio->format('Y-m-d')}",
    3600,
    fn() => (new BitcoinMarketData())->request($limite, $fim, $inicio)
);

$velas = [];
try {
    $velas = $historico($dias, $dataFinal, $dataInicial);
} catch (Exception $e) {
    $erros[] = 'Não foi possível consultar o histórico na Bitstamp.';
    $logger->error($e->getMessage());
}

$atual = null;
try {
    $atual = Cache::lembrar('ticker', 60, fn() => (new BitcoinTicker())->precoAtual());
} catch (Exception $e) {
    $erros[] = 'Não foi possível consultar o preço atual na Bitstamp.';
    $logger->error($e->getMessage());
}

// PTAX só é necessária para exibir em BRL.
$ptaxAtual = null;
$dataPtaxAtual = null;
$cotacoes = [];
if ($moeda === 'BRL') {
    $dolar = new DolarExchangeRate();
    try {
        $cotacao = $dolar->cotacaoVenda();
        $ptaxAtual = (float) $cotacao['cotacaoVenda'];
        $dataPtaxAtual = new DateTimeImmutable($cotacao['dataHoraCotacao']);
    } catch (Exception $e) {
        $erros[] = 'Não foi possível consultar a PTAX mais recente no Banco Central.';
        $logger->error($e->getMessage());
    }
    try {
        $cotacoes = $dolar->cotacoesPorPeriodo($dataInicial, $dataFinal);
    } catch (Exception $e) {
        $erros[] = 'Não foi possível consultar a PTAX do período; o histórico em BRL ficou indisponível.';
        $logger->error($e->getMessage());
    }
}

// Converte cada vela pela PTAX da própria data (ou a última anterior).
$linhas = [];
$semCotacao = 0;
foreach ($velas as $vela) {
    $taxa = 1.0;
    if ($moeda === 'BRL') {
        $taxa = DolarExchangeRate::cotacaoNaData($cotacoes, gmdate('Y-m-d', (int) $vela['timestamp']));
        if ($taxa === null) {
            $semCotacao++;
            continue;
        }
    }
    foreach (['open', 'high', 'low', 'close'] as $campo) {
        $vela[$campo] = (float) $vela[$campo] * $taxa;
    }
    $vela['taxa'] = $taxa;
    $linhas[] = $vela;
}

if ($semCotacao > 0 && $cotacoes !== []) {
    $erros[] = "$semCotacao dia(s) omitido(s) por falta de PTAX.";
}
if ($velas !== [] && count($velas) < $dias) {
    $erros[] = 'A fonte retornou menos dias (' . count($velas) . ") que o período pedido ($dias).";
}

if (($_GET['exportar'] ?? '') === 'csv' && $linhas !== []) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="bitcoin-' . $moeda . '-' . $dataInicial->format('Ymd') . '-' . $dataFinal->format('Ymd') . '.csv"');
    $saida = fopen('php://output', 'w');
    fwrite($saida, "\xEF\xBB\xBF"); // para o Excel reconhecer os acentos
    fputcsv($saida, ['Data (UTC)', "Abertura ($moeda)", "Máxima ($moeda)", "Mínima ($moeda)", "Fechamento ($moeda)", 'Volume (BTC)', 'PTAX usada'], ';', '"', '');
    foreach ($linhas as $l) {
        $n = fn($v, int $casas) => number_format((float) $v, $casas, ',', '');
        fputcsv($saida, [gmdate('d/m/Y', (int) $l['timestamp']), $n($l['open'], 2), $n($l['high'], 2), $n($l['low'], 2),
            $n($l['close'], 2), $n($l['volume'], 8), $moeda === 'BRL' ? $n($l['taxa'], 4) : ''], ';', '"', '');
    }
    exit;
}

$precoAtual = null;
if ($atual !== null) {
    $taxa = $moeda === 'USD' ? 1.0 : $ptaxAtual;
    $precoAtual = $taxa === null ? null : $atual['preco'] * $taxa;
}

$estatisticas = Estatisticas::calcular($linhas);
// Médias móveis: calculadas em USD, com 199 dias anteriores ao período, e convertidas pela PTAX do dia.
$medias = ['media50' => [], 'media200' => []];
if ($linhas !== []) {
    try {
        $anteriores = $historico(min($dias + 199, 1000), $dataFinal, $dataInicial->modify('-199 days'));
        $fechamentos = array_map('floatval', array_column($anteriores, 'close'));
        $posicao = array_flip(array_map('intval', array_column($anteriores, 'timestamp')));
        foreach ($linhas as $linha) {
            $i = $posicao[(int) $linha['timestamp']] ?? null;
            foreach ([50, 200] as $n) {
                $medias["media$n"][] = $i === null || $i < $n - 1
                    ? null
                    : array_sum(array_slice($fechamentos, $i - $n + 1, $n)) / $n * $linha['taxa'];
            }
        }
    } catch (Exception $e) {
        $medias = ['media50' => [], 'media200' => []];
        $erros[] = 'Não foi possível calcular as médias móveis.';
        $logger->error($e->getMessage());
    }
}
$dicas = array_map(fn($l) => gmdate('d/m/Y', (int) $l['timestamp']) . ': '
    . ($moeda === 'USD' ? 'US$ ' : 'R$ ') . number_format($l['close'], 2, ',', '.'), $linhas);
$grafico = Grafico::linha(array_column($linhas, 'close'), $medias, $dicas);

// Até 6 datas igualmente espaçadas para o eixo.
$marcas = [];
$quantas = min(6, count($linhas));
for ($i = 0; $quantas > 1 && $i < $quantas; $i++) {
    $posicao = (int) round($i * (count($linhas) - 1) / ($quantas - 1));
    $marcas[] = gmdate($dias > 365 ? 'm/Y' : 'd/m', (int) $linhas[$posicao]['timestamp']);
}
$simbolo = $moeda === 'USD' ? 'US$' : 'R$';
$dinheiro = fn(float $v): string => $simbolo . ' ' . number_format($v, 2, ',', '.');

// A tendência usa os últimos 200 dias encerrados, independentemente do período escolhido.
$tendencia = null;
try {
    $inicioTendencia = $ontem->modify('-' . (Tendencia::DIAS_NECESSARIOS - 1) . ' days');
    $base = $historico(Tendencia::DIAS_NECESSARIOS, $ontem, $inicioTendencia);
    $tendencia = Tendencia::analisar(array_column($base, 'close'));
} catch (Exception $e) {
    $logger->error($e->getMessage());
}

require dirname(__DIR__) . '/views/painel.php';
