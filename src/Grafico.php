<?php

namespace Elionai\AnaliseBitcoin;

class Grafico
{
    /**
     * Gera um gráfico de linha em SVG. Precisa de pelo menos dois valores.
     * $extras: classe CSS => valores na mesma ordem; null indica dia sem valor.
     * $dicas: um texto por dia, exibido ao passar o mouse.
     */
    public static function linha(array $valores, array $extras = [], array $dicas = [], int $largura = 800, int $altura = 240): string
    {
        $valores = array_values($valores);
        $total = count($valores);
        if ($total < 2) {
            return '';
        }

        $todos = $valores;
        foreach ($extras as $serie) {
            $todos = array_merge($todos, array_filter($serie, fn($v) => $v !== null));
        }
        $minimo = min($todos);
        $intervalo = (max($todos) - $minimo) ?: 1;
        $margem = 6;

        $svg = '';
        foreach (['preco' => $valores] + $extras as $classe => $serie) {
            $pontos = [];
            foreach (array_values($serie) as $i => $valor) {
                if ($valor === null) {
                    continue;
                }
                $x = $margem + $i * ($largura - 2 * $margem) / ($total - 1);
                // No SVG o eixo Y cresce para baixo, por isso a inversão.
                $y = $altura - $margem - ($valor - $minimo) / $intervalo * ($altura - 2 * $margem);
                $pontos[] = number_format($x, 2, '.', '') . ',' . number_format($y, 2, '.', '');
            }
            $svg .= '<polyline class="' . $classe . '" fill="none" stroke="currentColor" stroke-width="2" points="' . implode(' ', $pontos) . '"/>';
        }

        // Faixas invisíveis, uma por dia, com o texto que aparece ao passar o mouse.
        $faixa = ($largura - 2 * $margem) / ($total - 1);
        foreach (array_values($dicas) as $i => $dica) {
            $x = number_format($margem + ($i - 0.5) * $faixa, 2, '.', '');
            $svg .= '<rect class="dia" x="' . $x . '" y="0" width="' . number_format($faixa, 2, '.', '') . '" height="' . $altura . '">'
                . '<title>' . htmlspecialchars($dica) . '</title></rect>';
        }

        return '<svg class="grafico" viewBox="0 0 ' . $largura . ' ' . $altura . '" role="img" '
            . 'aria-label="Preço de fechamento e médias móveis">' . $svg . '</svg>';
    }
}
