<?php

namespace Elionai\AnaliseBitcoin;

use DateTimeImmutable;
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

    public function request(int $limit = 5, ?DateTimeImmutable $dataFinal = null, ?DateTimeImmutable $dataInicial = null): array
    {
        $url = "https://www.bitstamp.net/api/v2/ohlc/btcusd/";
        $query = [
            'step' => 86400,
            'limit' => $limit,
            'exclude_current_candle' => true,

        ];
        if (isset($dataInicial)) {
            $timeStampInicial = $dataInicial->getTimestamp();
            $query['start'] = $timeStampInicial;
        }

        if (isset($dataFinal)) {
            $timeStampFinal = $dataFinal->getTimestamp();
            $query['end'] = $timeStampFinal;
        }


        if ($limit < 1 || $limit > 1000) {
            throw new Exception("Limite deve estar entre 1 e 1000", 400);
        }

        if (isset($dataInicial) && isset($dataFinal) && $dataInicial > $dataFinal) {
            throw new Exception("A data inicial não poder ser posterior que à final.", 400);
        }


        try {
            $response = $this->client->get($url, ['query' => $query]);
        } catch (GuzzleException $e) {
            $codigo = $e->getCode() ?: 502;

            throw new Exception("Falha na requisição: " . $e->getMessage(), $codigo, $e);
        }

        $codigoHttp = $response->getStatusCode();

        if ($codigoHttp < 200 || $codigoHttp >= 300) {
            throw new Exception("Erro na API (HTTP " . $codigoHttp . ")", $codigoHttp);
        }

        $body = $response->getBody()->getContents();
        $bitcoin = json_decode($body, true);
        $verificaDatas = $bitcoin['data']['ohlc'];


        if (isset($dataInicial)) {
            $verificaDatas = array_filter($bitcoin['data']['ohlc'], function ($data) use ($dataInicial) {

                return $data['timestamp'] >= $dataInicial->getTimestamp();
            });
        }

        if (!is_array($bitcoin) || !isset($bitcoin['data']['ohlc']) || !is_array($bitcoin['data']['ohlc'])) {
            throw new Exception("Resposta JSON inválida ou estrutura inesperada.", 502);
        }

        return array_values($verificaDatas);
    }
}
