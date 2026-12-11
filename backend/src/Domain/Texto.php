<?php

declare(strict_types=1);

namespace App\Domain;

final class Texto
{
    public static function de(array $dados, string $campo): string
    {
        $valor = $dados[$campo] ?? '';

        if (!is_scalar($valor)) {
            return '';
        }

        return self::aparar((string) $valor);
    }

    public static function aparar(string $valor): string
    {
        return preg_replace('/^[\s\x{FEFF}]+|[\s\x{FEFF}]+$/u', '', $valor) ?? '';
    }

    public static function normalizarEspacos(string $valor): string
    {
        return preg_replace('/\s+/u', ' ', $valor) ?? $valor;
    }

    public static function digitos(string $valor): string
    {
        return preg_replace('/\D+/', '', $valor) ?? '';
    }

    public static function ouNulo(string $valor): ?string
    {
        return $valor === '' ? null : $valor;
    }
}
