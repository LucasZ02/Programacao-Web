<?php

declare(strict_types=1);

namespace App\Domain;

final class ValidationResult
{
    public function __construct(
        private readonly array $dados,
        private readonly array $erros = [],
    ) {
    }

    public function dados(): array
    {
        return $this->dados;
    }

    public function erros(): array
    {
        return $this->erros;
    }

    public function valido(): bool
    {
        return $this->erros === [];
    }

    public function comErro(string $campo, string $mensagem): self
    {
        return new self($this->dados, $this->erros + [$campo => $mensagem]);
    }
}
