<?php

namespace Elionai\AnaliseBitcoin;

use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class BitcoinTicker
{
    private Client $client;

    public function __construct(?Client $client = null)
    {
        $this->client = $client ?? new Client(['timeout' => 10.0]);
    }

    /** Último preço negociado em USD e o horário (timestamp Unix) informado pela Bitstamp. */
    public function precoAtual(): array
    {
        try {
            $response = $this->client->get('https://www.bitstamp.net/api/v2/ticker/btcusd/');
        } catch (GuzzleException $e) {
            throw new Exception("Falha na requisição: " . $e->getMessage(), 502, $e);
        }

        $json = json_decode($response->getBody()->getContents(), true);

        if (!is_array($json) || !is_numeric($json['last'] ?? null) || !is_numeric($json['timestamp'] ?? null)) {
            throw new Exception("Resposta JSON inválida ou estrutura inesperada.", 502);
        }

        return ['preco' => (float) $json['last'], 'timestamp' => (int) $json['timestamp']];
    }
}
