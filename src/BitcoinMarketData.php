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


        $historico = [];
        $criarBusca = true;
        $maxPaginas = 20;
        $paginasBuscadas = 0;

        while ($criarBusca) {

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

            if (!is_array($bitcoin) || !isset($bitcoin['data']['ohlc']) || !is_array($bitcoin['data']['ohlc'])) {
                throw new Exception("Resposta JSON inválida ou estrutura inesperada.", 502);
            }

            $paginasBuscadas++;

            $verificaDatas = $bitcoin['data']['ohlc'];
            if (empty($verificaDatas)) {
                $criarBusca = false;
                break;
            }

            foreach ($bitcoin['data']['ohlc'] as $data) {
                if (!isset($data['timestamp'])) {
                    throw new Exception("Resposta veio sem timestamp.", 502);
                }
                $dataValidacao = filter_var($data['timestamp'], FILTER_VALIDATE_INT);
                if ($dataValidacao === false) {
                    throw new Exception("Resposta inválida.", 502);
                }
            }


            $historico = array_merge($historico, $bitcoin['data']['ohlc']);

            if ($dataInicial === null) {
                break;
            }


            $timeStamps = array_column($bitcoin['data']['ohlc'], 'timestamp');
            $timeStampMaisAntigo = !empty($timeStamps) ? min($timeStamps) : null;

            if ($timeStampMaisAntigo === null || $timeStampMaisAntigo <= $timeStampInicial) {
                break;
            }

            if ($paginasBuscadas >= $maxPaginas) {
                throw new Exception("Máximo de páginas alcançado.");
            }

            $proximoEnd = $timeStampMaisAntigo - 1;
            if (isset($query['end']) && $proximoEnd >= $query['end']) {
                break;
            }
            $query['end'] = $proximoEnd;
        }

        $verificaDatas = $historico;

        if (isset($dataInicial)) {
            $verificaDatas = array_filter($historico, function ($data) use ($dataInicial) {

                return $data['timestamp'] >= $dataInicial->getTimestamp();
            });
        }

        usort($verificaDatas, fn($a, $b) => $a['timestamp'] <=> $b['timestamp']);

        return array_values($verificaDatas);
    }
}
