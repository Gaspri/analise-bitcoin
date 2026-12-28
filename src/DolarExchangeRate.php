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

    /**
     * Cotações PTAX de venda do período, indexadas pela data (Y-m-d).
     * Começa 10 dias antes para que fins de semana e feriados no início tenham uma cotação anterior.
     */
    public function cotacoesPorPeriodo(DateTimeImmutable $inicio, DateTimeImmutable $fim): array
    {
        $url = 'https://olinda.bcb.gov.br/olinda/servico/PTAX/versao/v1/odata/'
            . 'CotacaoDolarPeriodo(dataInicial=@dataInicial,dataFinalCotacao=@dataFinalCotacao)';

        try {
            $response = $this->client->get($url, [
                'query' => [
                    '@dataInicial'      => "'" . $inicio->modify('-10 days')->format('m-d-Y') . "'",
                    '@dataFinalCotacao' => "'" . $fim->format('m-d-Y') . "'",
                    '$format'           => 'json',
                ],
            ]);
        } catch (GuzzleException $e) {
            throw new Exception("Falha na requisição: " . $e->getMessage(), 502, $e);
        }

        $json = json_decode($response->getBody()->getContents(), true);

        if (!is_array($json) || !isset($json['value']) || !is_array($json['value'])) {
            throw new Exception("Resposta JSON inválida ou estrutura inesperada.", 502);
        }

        $cotacoes = [];
        foreach ($json['value'] as $item) {
            if (!isset($item['cotacaoVenda'], $item['dataHoraCotacao'])) {
                throw new Exception("Cotação sem valor ou data.", 502);
            }
            $cotacoes[substr($item['dataHoraCotacao'], 0, 10)] = (float) $item['cotacaoVenda'];
        }

        if ($cotacoes === []) {
            throw new Exception("Nenhuma cotação PTAX no período.", 502);
        }

        ksort($cotacoes);

        return $cotacoes;
    }

    /** Cotação do dia ou, se não houver, a última anterior. Null se não existir nenhuma. */
    public static function cotacaoNaData(array $cotacoes, string $data): ?float
    {
        $valor = null;
        foreach ($cotacoes as $dia => $cotacao) {
            if ($dia > $data) {
                break;
            }
            $valor = $cotacao;
        }

        return $valor;
    }
}
