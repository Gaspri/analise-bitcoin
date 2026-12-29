<?php

namespace Elionai\AnaliseBitcoin;

class Tendencia
{
    public const DIAS_NECESSARIOS = 200;

    /**
     * Recebe fechamentos diários em USD, do mais antigo ao mais recente.
     * Retorna null se houver menos de 200 dias.
     */
    public static function analisar(array $fechamentos): ?array
    {
        $f = array_map('floatval', array_values($fechamentos));
        $total = count($f);
        if ($total < self::DIAS_NECESSARIOS) {
            return null;
        }

        $preco = $f[$total - 1];
        $media200 = array_sum(array_slice($f, -200)) / 200;
        $media50 = array_sum(array_slice($f, -50)) / 50;
        $variacao90 = ($preco / $f[$total - 91] - 1) * 100;

        $criterios = [
            ['nome' => 'Preço × média de 200 dias', 'pontos' => $preco <=> $media200,
             'detalhe' => sprintf('Fechamento %s, média %s (US$)', self::n($preco), self::n($media200))],
            ['nome' => 'Média de 50 × média de 200 dias', 'pontos' => $media50 <=> $media200,
             'detalhe' => sprintf('50 dias %s, 200 dias %s (US$)', self::n($media50), self::n($media200))],
            ['nome' => 'Variação em 90 dias', 'pontos' => $variacao90 > 10 ? 1 : ($variacao90 < -10 ? -1 : 0),
             'detalhe' => self::n($variacao90) . '% (limite: 10% para cima ou para baixo)'],
        ];

        $soma = array_sum(array_column($criterios, 'pontos'));

        return [
            'criterios' => $criterios,
            'soma'      => $soma,
            'direcao'   => $soma >= 2 ? 'alta' : ($soma <= -2 ? 'queda' : 'indefinida'),
            'distanciaMaxima' => ($preco / max(array_slice($f, -200)) - 1) * 100,
        ];
    }

    private static function n(float $v): string
    {
        return number_format($v, 2, ',', '.');
    }
}
