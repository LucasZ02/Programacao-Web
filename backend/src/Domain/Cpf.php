<?php

declare(strict_types=1);

namespace App\Domain;

final class Cpf
{
    private string $digitos;

    public function __construct(string $valor)
    {
        $this->digitos = preg_replace('/\D+/', '', $valor) ?? '';
    }

    public function digitos(): string
    {
        return $this->digitos;
    }

    public function valido(): bool
    {
        if (strlen($this->digitos) !== 11) {
            return false;
        }

        if (preg_match('/^(\d)\1{10}$/', $this->digitos) === 1) {
            return false;
        }

        return $this->digitoVerificador(9) === (int) $this->digitos[9]
            && $this->digitoVerificador(10) === (int) $this->digitos[10];
    }

    private function digitoVerificador(int $comprimento): int
    {
        $soma = 0;

        for ($indice = 0; $indice < $comprimento; $indice++) {
            $soma += (int) $this->digitos[$indice] * ($comprimento + 1 - $indice);
        }

        $resto = $soma % 11;

        return $resto < 2 ? 0 : 11 - $resto;
    }
}
