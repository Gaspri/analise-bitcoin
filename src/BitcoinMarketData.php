<?php

namespace Elionai\AnaliseBitcoin;

use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class BitcoinMarketData
{
    private Client $client;

    public function __construct(?Client $client = null)
    {
        $this->client = $client ?? new Client([
            'timeout' => 10.0,

        ]);
    }

    public function request(): array
    {
        $url = 'https://www.bitstamp.net/api/v2/ohlc/btcusd/?step=86400&limit=5&exclude_current_candle=true';

        try {
            $response = $this->client->get($url);
        } catch (GuzzleException $e) {
            $codigo = $e->getCode() ?: 502;
            throw new Exception("Falha na requisição: " . $e->getMessage(), $codigo, $e);
        }

        $codigoHttp = $response->getStatusCode();

        if ($codigoHttp < 200 || $codigoHttp >= 300) {
            throw new Exception("Erro na API (HTTP " . $codigoHttp . ")", $codigoHttp);
        }

        $body = $response->getBody()->getContents();
        $dados = json_decode($body, true);


        if (!is_array($dados) || !isset($dados['data']['ohlc']) || !is_array($dados['data']['ohlc'])) {
            throw new Exception("Resposta JSON inválida ou estrutura inesperada.", 502);
        }

        return $dados['data']['ohlc'];
    }
}
