<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\ConsultaPessoas;
use App\Domain\Cpf;
use App\Domain\Pessoa;
use App\Domain\PessoaValidatorInterface;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Repository\PessoaRepository;

final class PessoaService
{
    public const MENSAGEM_CPF_DUPLICADO = 'Já existe uma pessoa cadastrada com este CPF.';
    public const MENSAGEM_EMAIL_DUPLICADO = 'Já existe uma pessoa cadastrada com este e-mail.';

    public function __construct(
        private readonly PessoaRepository $repository,
        private readonly PessoaValidatorInterface $validator,
    ) {
    }

    public function listar(): array
    {
        return $this->repository->todos();
    }

    public function pesquisar(ConsultaPessoas $consulta): array
    {
        return [
            'itens' => $this->repository->pesquisar($consulta),
            'total' => $this->repository->contar($consulta->busca),
        ];
    }

    public function buscar(int $id): Pessoa
    {
        $pessoa = $this->repository->buscar($id);

        if ($pessoa === null) {
            throw new NotFoundException('Pessoa não encontrada.');
        }

        return $pessoa;
    }

    public function criar(array $dados): Pessoa
    {
        $validados = $this->validar($dados, null);

        return $this->repository->criar($this->montar(null, $validados));
    }

    public function atualizar(int $id, array $dados): Pessoa
    {
        $this->buscar($id);

        $pessoa = $this->montar($id, $this->validar($dados, $id));

        if (!$this->repository->atualizar($pessoa)) {
            throw new NotFoundException('Pessoa não encontrada.');
        }

        return $this->repository->buscar($id) ?? $pessoa;
    }

    public function remover(int $id): void
    {
        if (!$this->repository->remover($id)) {
            throw new NotFoundException('Pessoa não encontrada.');
        }
    }

    private function validar(array $dados, ?int $idIgnorado): array
    {
        $resultado = $this->validator->validar($dados);
        $normalizados = $resultado->dados();

        if (!isset($resultado->erros()['cpf']) && $this->pertenceAOutra(
            $this->repository->buscarPorCpf($normalizados['cpf']),
            $idIgnorado,
        )) {
            $resultado = $resultado->comErro('cpf', self::MENSAGEM_CPF_DUPLICADO);
        }

        if (
            !isset($resultado->erros()['email'])
            && ($normalizados['email'] ?? null) !== null
            && $this->pertenceAOutra($this->repository->buscarPorEmail($normalizados['email']), $idIgnorado)
        ) {
            $resultado = $resultado->comErro('email', self::MENSAGEM_EMAIL_DUPLICADO);
        }

        if (!$resultado->valido()) {
            throw new ValidationException($resultado->erros());
        }

        return $resultado->dados();
    }

    private function pertenceAOutra(?Pessoa $encontrada, ?int $idIgnorado): bool
    {
        return $encontrada !== null && $encontrada->id() !== $idIgnorado;
    }

    private function montar(?int $id, array $dados): Pessoa
    {
        return new Pessoa(
            $id,
            $dados['nome'],
            new Cpf($dados['cpf']),
            $dados['rg'],
            $dados['nome_genitora'],
            $dados['data_nascimento'] ?? null,
            $dados['email'] ?? null,
            $dados['telefone'] ?? null,
        );
    }
}
