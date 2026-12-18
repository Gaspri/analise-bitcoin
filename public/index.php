<?php


use Elionai\AnaliseBitcoin\BitcoinMarketData;

require dirname(__DIR__) . '/vendor/autoload.php';


$erro = null;
$dataArray = [];

date_default_timezone_set("America/Sao_Paulo");

try {
    $data = new BitcoinMarketData();
    $dataArray = $data->request();
} catch (Exception $e) {
    $erro = $e->getMessage();
}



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

        <span> <?= htmlspecialchars($erro ?? '', ENT_QUOTES, 'UTF-8')  ?></span>

        <div class="container">
            <span class="currency">BRL</span>
            <input type="checkbox" id="currency-toggle">
            <span class="currency">USD</span>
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
                    foreach ($dataArray as $data) { ?>
                        <tr>
                            <td> <?= date("d/m/Y", $data['timestamp']) ?> </td>
                            <td> <?= number_format($data['open'], 2, ",", ".") ?> </td>
                            <td> <?= number_format($data['high'], 2, ",", ".") ?> </td>
                            <td> <?= number_format($data['low'], 2, ",", ".") ?> </td>
                            <td> <?= number_format($data['close'], 2, ",", ".") ?> </td>
                            <td> <?= number_format($data['volume'], 8, ",", ".") ?> </td>

                        </tr>
                    <?php }

                    ?>
                </tbody>
            </table>

        </div>

    </main>
</body>

</html>