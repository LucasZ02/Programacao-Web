<?php

declare(strict_types=1);

namespace App\Http;

final class PlanilhaCsv
{
    private const SEPARADOR = ';';
    private const BOM = "\xEF\xBB\xBF";

    public static function gerar(array $cabecalho, array $linhas): string
    {
        $saida = self::BOM . self::linha($cabecalho);

        foreach ($linhas as $linha) {
            $saida .= self::linha($linha);
        }

        return $saida;
    }

    private static function linha(array $valores): string
    {
        return implode(self::SEPARADOR, array_map([self::class, 'celula'], $valores)) . "\r\n";
    }

    private static function celula(mixed $valor): string
    {
        $texto = $valor === null ? '' : (string) $valor;

        if ($texto !== '' && in_array($texto[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            $texto = "'" . $texto;
        }

        if (preg_match('/[";\r\n]/', $texto) === 1) {
            return '"' . str_replace('"', '""', $texto) . '"';
        }

        return $texto;
    }
}
