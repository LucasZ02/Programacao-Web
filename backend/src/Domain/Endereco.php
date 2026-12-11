<?php

declare(strict_types=1);

namespace App\Domain;

final class Endereco
{
    public function __construct(
        private readonly ?int $id,
        private readonly int $pessoaId,
        private readonly string $tipo,
        private readonly string $cep,
        private readonly string $logradouro,
        private readonly string $numero,
        private readonly ?string $complemento,
        private readonly string $bairro,
        private readonly string $cidade,
        private readonly string $uf,
        private readonly ?string $criadoEm = null,
        private readonly ?string $atualizadoEm = null,
    ) {
    }

    public static function deDados(?int $id, int $pessoaId, array $dados): self
    {
        return new self(
            $id,
            $pessoaId,
            $dados['tipo'],
            $dados['cep'],
            $dados['logradouro'],
            $dados['numero'],
            $dados['complemento'],
            $dados['bairro'],
            $dados['cidade'],
            $dados['uf'],
        );
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function pessoaId(): int
    {
        return $this->pessoaId;
    }

    public function tipo(): string
    {
        return $this->tipo;
    }

    public function cep(): string
    {
        return $this->cep;
    }

    public function logradouro(): string
    {
        return $this->logradouro;
    }

    public function numero(): string
    {
        return $this->numero;
    }

    public function complemento(): ?string
    {
        return $this->complemento;
    }

    public function bairro(): string
    {
        return $this->bairro;
    }

    public function cidade(): string
    {
        return $this->cidade;
    }

    public function uf(): string
    {
        return $this->uf;
    }

    public function criadoEm(): ?string
    {
        return $this->criadoEm;
    }

    public function atualizadoEm(): ?string
    {
        return $this->atualizadoEm;
    }
}
