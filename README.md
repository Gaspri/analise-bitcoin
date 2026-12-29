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

## Tendência
Sobre os últimos 200 fechamentos diários em USD, cada critério vale +1, 0 ou -1:
preço x média de 200 dias; média de 50 x média de 200 dias; variação em 90 dias (limite de 10%).
Soma de +2 ou mais favorece alta; -2 ou menos favorece queda; o resto é indefinido.
Halvings e a aprovação dos ETFs aparecem só como contexto, escritos à mão no código.

## Pendências
- Testar os critérios contra o histórico.
