<?php

namespace Elionai\AnaliseBitcoin;

use DateTimeImmutable;
use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class DolarExchangeRate
{
    private Client $client;

    public function __construct(?Client $client = null)
    {
        $this->client = $client ?? new Client([
            'timeout' => 10.0,
        ]);
    }

    public function cotacaoVenda(): array
    {
        $dataObj = new DateTimeImmutable('today');
        $dolar = null;

        // Tenta até 7 dias para trás (cobre manhãs antes da divulgação, fins de semana e feriados)
        for ($i = 0; $i < 7; $i++) {
            $data = $dataObj->format('m-d-Y');

            try {
                $response = $this->client->get(
                    'https://olinda.bcb.gov.br/olinda/servico/PTAX/versao/v1/odata/CotacaoDolarDia(dataCotacao=@dataCotacao)',
                    [
                        'query' => [
                            '@dataCotacao' => "'{$data}'",
                            '$format'      => 'json',
                        ],
                    ]
                );
            } catch (GuzzleException $e) {
                $codigo = $e->getCode() ?: 502;
                throw new Exception("Falha na requisição: " . $e->getMessage(), $codigo, $e);
            }

            $codigoHttp = $response->getStatusCode();

            if ($codigoHttp < 200 || $codigoHttp >= 300) {
                throw new Exception("Erro na API (HTTP " . $codigoHttp . ")", $codigoHttp);
            }

            $body = $response->getBody()->getContents();
            $json = json_decode($body, true);

            if (is_array($json) && !empty($json['value'][0])) {
                $dolar = $json;
                break; // Encontrou a cotação mais recente, sai do loop
            }

            // Volta 1 dia (criando um novo objeto imutável)
            $dataObj = $dataObj->modify('-1 day');
        }

        if (!is_array($dolar) || empty($dolar['value'][0])) {
            throw new Exception("Resposta inválida ou nenhuma cotação disponível nos últimos 7 dias.", 502);
        }

        $cotacao = $dolar['value'][0];

        if (!isset($cotacao['cotacaoVenda'], $cotacao['dataHoraCotacao'])) {
            throw new Exception("Resposta JSON inválida ou estrutura inesperada.", 502);
        }

        return [
            'cotacaoVenda'    => $cotacao['cotacaoVenda'],
            'dataHoraCotacao' => $cotacao['dataHoraCotacao'],
        ];
    }
}