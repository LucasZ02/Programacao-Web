<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Endereco;

interface EnderecoRepository
{
    public function daPessoa(int $pessoaId): array;

    public function buscar(int $id): ?Endereco;

    public function duplicado(Endereco $endereco): bool;

    public function criar(Endereco $endereco): Endereco;

    public function atualizar(Endereco $endereco): bool;

    public function remover(int $id): bool;

    public function contarDaPessoa(int $pessoaId): int;
}
