<?php

namespace Elionai\AnaliseBitcoin;

class Grafico
{
    /** Gera um gráfico de linha em SVG. Precisa de pelo menos dois valores. */
    public static function linha(array $valores, int $largura = 800, int $altura = 240): string
    {
        $valores = array_values($valores);
        $total = count($valores);
        if ($total < 2) {
            return '';
        }

        $minimo = min($valores);
        $intervalo = (max($valores) - $minimo) ?: 1;
        $margem = 6;
        $pontos = [];

        foreach ($valores as $i => $valor) {
            $x = $margem + $i * ($largura - 2 * $margem) / ($total - 1);
            // No SVG o eixo Y cresce para baixo, por isso a inversão.
            $y = $altura - $margem - ($valor - $minimo) / $intervalo * ($altura - 2 * $margem);
            $pontos[] = number_format($x, 2, '.', '') . ',' . number_format($y, 2, '.', '');
        }

        return '<svg class="grafico" viewBox="0 0 ' . $largura . ' ' . $altura . '" role="img" '
            . 'aria-label="Preço de fechamento no período">'
            . '<polyline fill="none" stroke="currentColor" stroke-width="2" points="' . implode(' ', $pontos) . '"/>'
            . '</svg>';
    }
}
