<?php

declare(strict_types=1);

namespace App\Domain;

final class Pessoa
{
    public function __construct(
        private readonly ?int $id,
        private readonly string $nome,
        private readonly Cpf $cpf,
        private readonly string $rg,
        private readonly string $nomeGenitora,
        private readonly ?string $dataNascimento = null,
        private readonly ?string $email = null,
        private readonly ?string $telefone = null,
        private readonly ?string $criadoEm = null,
        private readonly ?string $atualizadoEm = null,
    ) {
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function nome(): string
    {
        return $this->nome;
    }

    public function cpf(): Cpf
    {
        return $this->cpf;
    }

    public function rg(): string
    {
        return $this->rg;
    }

    public function nomeGenitora(): string
    {
        return $this->nomeGenitora;
    }

    public function dataNascimento(): ?string
    {
        return $this->dataNascimento;
    }

    public function email(): ?string
    {
        return $this->email;
    }

    public function telefone(): ?string
    {
        return $this->telefone;
    }

    public function criadoEm(): ?string
    {
        return $this->criadoEm;
    }

    public function atualizadoEm(): ?string
    {
        return $this->atualizadoEm;
    }

    public function comId(int $id): self
    {
        return new self(
            $id,
            $this->nome,
            $this->cpf,
            $this->rg,
            $this->nomeGenitora,
            $this->dataNascimento,
            $this->email,
            $this->telefone,
            $this->criadoEm,
            $this->atualizadoEm,
        );
    }
}
