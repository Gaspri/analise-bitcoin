<?php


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

try {
    $bitcoin = new BitcoinMarketData();
    $bitcoinDados = $bitcoin->request();
} catch (Exception $e) {
    $erroBitcoin = $e->getMessage();
}

try {
    $dolar = new DolarExchangeRate();
    $cotacaoDolar = $dolar->cotacaoVenda();
    $valorDolar = $cotacaoDolar['cotacaoVenda'];
    $dataHoraDolar = new DateTimeImmutable($cotacaoDolar['dataHoraCotacao']);
} catch (Exception $e) {
    $erroDolar = $e->getMessage();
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

        <span> <?= htmlspecialchars($erroDolar ?? '', ENT_QUOTES, 'UTF-8')  ?></span>

        <div class="container">
            <form action="" method="get" id="form">
                <span class="currency">BRL</span>
                <input type="checkbox" name="currency" value="USD" id="currency-toggle" <?= $moeda === 'USD' ? 'checked' : '' ?>>
                <span class="currency">USD</span>
            </form>
        </div>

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
                    <?php
                    foreach ($bitcoinDados as $bitcoin) { ?>
                        <tr>
                            <td> <?= date("d/m/Y", $bitcoin['timestamp']) ?> </td>

                            <td> <?php $openBrl = $bitcoin['open'] * $valorDolar; ?>
                                <?php
                                $openSelecionado = $moeda === 'USD' ? $bitcoin['open'] : $openBrl;
                                ?>
                                <?= number_format($openSelecionado, 2, ",", ".") ?> </td>

                            <td> <?php $highBrl = $bitcoin['high'] * $valorDolar; ?>
                                <?php
                                $highSelecionado = $moeda === 'USD' ? $bitcoin['high'] : $highBrl;
                                ?>
                                <?= number_format($highSelecionado, 2, ",", ".") ?> </td>

                            <td> <?php $lowBrl = $bitcoin['low'] * $valorDolar; ?>
                                <?php
                                $lowSelecionado = $moeda === 'USD' ? $bitcoin['low'] : $lowBrl;
                                ?>
                                <?= number_format($lowSelecionado, 2, ",", ".") ?> </td>

                            <td> <?php $closeBrl = $bitcoin['close'] * $valorDolar; ?>
                                <?php
                                $closeSelecionado = $moeda === 'USD' ? $bitcoin['close'] : $closeBrl;
                                ?>
                                <?= number_format($closeSelecionado, 2, ",", ".") ?> </td>


                            <td> <?= number_format($bitcoin['volume'], 8, ",", ".") ?> </td>

                        </tr>
                    <?php }

                    ?>
                </tbody>
            </table>

        </div>

    </main>
    <script src="app.js" defer></script>
</body>

</html>