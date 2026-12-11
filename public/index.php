<?php

use Elionai\AnaliseBitcoin\BitcoinMarketData;

require dirname(__DIR__) . '/vendor/autoload.php';



try {
    $data = new BitcoinMarketData();
    $dataArray = $data->request();
} catch (\Throwable $th) {
    throw new Exception($th);
}

$json = json_encode($dataArray);


foreach ($dataArray as $data) {
    $data['timestamp']['timestamp'];
    $data['open'];
    $data['high'];
    $data['low'];
    $data['close'];
    $data['volume'];
}

echo " $json";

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

        <div class="container">
            <span class="currency">BRL</span>
            <input type="checkbox" id="currency-toggle">
            <span class="currency">USD</span>
        </div>

    </main>
</body>

</html>