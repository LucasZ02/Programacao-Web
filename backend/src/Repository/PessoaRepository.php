<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\ConsultaPessoas;
use App\Domain\Pessoa;

interface PessoaRepository
{
    public function todos(): array;

    public function pesquisar(ConsultaPessoas $consulta): array;

    public function contar(string $busca): int;

    public function buscar(int $id): ?Pessoa;

    public function buscarPorCpf(string $cpf): ?Pessoa;

    public function buscarPorEmail(string $email): ?Pessoa;

    public function criar(Pessoa $pessoa): Pessoa;

    public function atualizar(Pessoa $pessoa): bool;

    public function remover(int $id): bool;
}
