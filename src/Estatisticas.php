<?php

namespace Elionai\AnaliseBitcoin;

class Estatisticas
{
    /**
     * Recebe velas em ordem de data (open, high, low, close, volume) e devolve cálculos do período.
     * Retorna null quando não há dados.
     */
    public static function calcular(array $velas): ?array
    {
        if ($velas === []) {
            return null;
        }

        $primeira = $velas[0];
        $ultima = $velas[count($velas) - 1];
        $abertura = (float) $primeira['open'];
        $fechamento = (float) $ultima['close'];
        $fechamentos = array_map('floatval', array_column($velas, 'close'));

        return [
            'variacao'        => $abertura > 0 ? ($fechamento / $abertura - 1) * 100 : null,
            'maxima'          => max(array_map('floatval', array_column($velas, 'high'))),
            'minima'          => min(array_map('floatval', array_column($velas, 'low'))),
            'mediaFechamento' => array_sum($fechamentos) / count($fechamentos),
            'volume'          => array_sum(array_map('floatval', array_column($velas, 'volume'))),
            'dias'            => count($velas),
        ];
    }
}
