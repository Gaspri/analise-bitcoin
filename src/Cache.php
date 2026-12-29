<?php

namespace Elionai\AnaliseBitcoin;

class Cache
{
    /** Devolve o valor guardado se ainda for recente; senão executa a consulta e guarda o resultado. */
    public static function lembrar(string $chave, int $segundos, callable $consulta): array
    {
        $pasta = dirname(__DIR__) . '/cache';
        $arquivo = $pasta . '/' . md5($chave) . '.json';

        if (is_file($arquivo) && time() - filemtime($arquivo) < $segundos) {
            $valor = json_decode((string) file_get_contents($arquivo), true);
            if (is_array($valor)) {
                return $valor;
            }
        }

        // Se a consulta falhar, a exceção segue adiante e nada é guardado.
        $valor = $consulta();

        if (is_dir($pasta) || @mkdir($pasta, 0775, true)) {
            @file_put_contents($arquivo, json_encode($valor), LOCK_EX);
        }

        return $valor;
    }
}
