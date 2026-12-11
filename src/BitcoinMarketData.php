<?php

namespace Elionai\AnaliseBitcoin;

use Exception;

class BitcoinMarketData
{
    public function request(): array
    {
        $url = 'https://www.bitstamp.net/api/v2/ohlc/btcusd/?step=86400&limit=5&exclude_current_candle=true';

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => ['Accept: application/json']
        ]);

        $response = curl_exec($ch);

        $erroConexao = curl_error($ch);
        $codigoHttp = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        if ($response === false) {
            throw new Exception("Falha de conexão: " . $erroConexao, 502);
        }

        if ($codigoHttp < 200 || $codigoHttp >= 300) {
            throw new Exception("Erro na API (HTTP " . $codigoHttp . ")", $codigoHttp);
        }

        $dados = json_decode($response, true);

        if (!is_array($dados) || !isset($dados['data']['ohlc']) || !is_array($dados['data']['ohlc'])) {
            throw new Exception("Resposta JSON inválida ou estrutura inesperada.", 502);
        }

        return $dados['data']['ohlc'];
    }
}