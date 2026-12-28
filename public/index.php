<?php

use Elionai\AnaliseBitcoin\AppLogger;
use Elionai\AnaliseBitcoin\BitcoinMarketData;
use Elionai\AnaliseBitcoin\DolarExchangeRate;

require dirname(__DIR__) . '/vendor/autoload.php';


$erroBitcoin = null;
$erroDolar = null;
$bitcoinDados = [];
$cotacaoDolar = null;
$valorDolar = null;
$dataHoraDolar = null;
date_default_timezone_set("America/Sao_Paulo");
$dataFinal = new DateTimeImmutable("2025-01-01", new DateTimeZone("UTC"));
$dataInicial = new DateTimeImmutable("2024-12-20", new DateTimeZone("UTC"));

$appLogger = new AppLogger();
$criaLogger = $appLogger->criarLogger();

try {
    $bitcoin = new BitcoinMarketData();
    $bitcoinDados = $bitcoin->request(5, $dataFinal, $dataInicial);
} catch (Exception $e) {
    $erroBitcoin = 'Não foi possível consultar o histórico na Bitstamp.';
    $criaLogger->error($e->getMessage());
}

try {
    $dolar = new DolarExchangeRate();
    $cotacaoDolar = $dolar->cotacaoVenda();
    $valorDolar = $cotacaoDolar['cotacaoVenda'];
    $dataHoraDolar = new DateTimeImmutable($cotacaoDolar['dataHoraCotacao']);
} catch (Exception $e) {
    $erroDolar = 'Não foi possível consultar a PTAX no Banco Central.';
    $criaLogger->error($e->getMessage());
}

$moeda = $_GET['currency'] ?? 'BRL';





?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Análise Bitcoin</title>
</head>

<body>
    <main>

        <h1>Análise Bitcoin</h1>
        <p>

            <?php if ($dataHoraDolar !== null): ?>
                Dólar de referência (PTAX): R$ <?= number_format($valorDolar, 5, ',', '.') ?>
                (<?= $dataHoraDolar->format('d/m/Y H:i') ?>)
            <?php else: ?>
                <?= htmlspecialchars($erroDolar ?? 'Erro ao carregar a cotação do dólar.') ?>
            <?php endif; ?>
        </p>

        <?= htmlspecialchars($erroBitcoin ?? '', ENT_QUOTES, 'UTF-8') ?>

        <div class="container">
            <form action="" method="get" id="form">
                <span class="currency">BRL</span>
                <input type="checkbox" name="currency" value="USD" id="currency-toggle" <?= $moeda === 'USD' ? 'checked' : '' ?>>
                <span class="currency">USD</span>
            </form>
        </div>

        <?php if ($moeda === 'USD' || $valorDolar !== null): ?>

            <div>
                <table border="1">
                    <thead>
                        <tr>
                            <th>TimeStamp</th>
                            <th>Open</th>
                            <th>High</th>
                            <th>Low</th>
                            <th>Close</th>
                            <th>Volume</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($bitcoinDados as $bitcoin): ?>

                            <tr>
                                <td><?= gmdate("d/m/Y", $bitcoin['timestamp']) ?></td>

                                <td><?= number_format($bitcoin['open'] * ($moeda === 'USD' ? 1 : $valorDolar), 2, ",", ".") ?></td>

                                <td><?= number_format($bitcoin['high'] * ($moeda === 'USD' ? 1 : $valorDolar), 2, ",", ".") ?></td>

                                <td><?= number_format($bitcoin['low'] * ($moeda === 'USD' ? 1 : $valorDolar), 2, ",", ".") ?></td>

                                <td><?= number_format($bitcoin['close'] * ($moeda === 'USD' ? 1 : $valorDolar), 2, ",", ".") ?></td>

                                <td><?= number_format($bitcoin['volume'], 8, ",", ".") ?></td>
                            </tr>

                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <p>Cotação do dólar indisponível.</p>

        <?php endif; ?>

    </main>
    <script src="app.js" defer></script>
</body>

</html>