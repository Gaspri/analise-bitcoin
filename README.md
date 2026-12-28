# Análise Bitcoin

Painel em PHP com dados diários do Bitcoin, em BRL ou USD.

## Como rodar
Requisitos: PHP 8.1 ou superior (com cURL e mbstring) e Composer.

```bash
composer install
php -S localhost:8000 -t public
```

Abra http://localhost:8000. Os erros detalhados ficam em `logs/app.log`.

## Dados
| Dado | Fonte | Moeda | Frequência |
|---|---|---|---|
| Histórico (abertura, máxima, mínima, fechamento, volume) | Bitstamp, `/api/v2/ohlc/btcusd/` | USD | diária (UTC) |
| Preço atual | Bitstamp, `/api/v2/ticker/btcusd/` | USD | a cada carregamento |
| Cotação do dólar | Banco Central, PTAX de venda | BRL por USD | dias úteis |

Não há chaves de API.

## Cálculos
- BRL: preço em USD multiplicado pela PTAX da data (ou a anterior, se não houver).
- Variação: fechamento do último dia sobre abertura do primeiro.
- Máxima, mínima, média dos fechamentos e soma do volume do período.

## Limitações
- O início dos registros da Bitstamp não é o início da rede Bitcoin.
- Período máximo de 1000 dias por consulta.
- Sem cache: cada carregamento consulta as APIs.

## Pendências
- Critérios de análise ainda não definidos.
