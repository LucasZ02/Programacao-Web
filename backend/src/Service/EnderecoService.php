<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Endereco;
use App\Domain\EnderecoValidator;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Repository\EnderecoRepository;
use App\Repository\PessoaRepository;

final class EnderecoService
{
    public const MENSAGEM_DUPLICADO = 'Esta pessoa já possui um endereço com o mesmo CEP, número e complemento.';

    public function __construct(
        private readonly EnderecoRepository $enderecos,
        private readonly PessoaRepository $pessoas,
        private readonly EnderecoValidator $validator,
    ) {
    }

    public function daPessoa(int $pessoaId): array
    {
        $this->exigirPessoa($pessoaId);

        return $this->enderecos->daPessoa($pessoaId);
    }

    public function buscar(int $id): Endereco
    {
        $endereco = $this->enderecos->buscar($id);

        if ($endereco === null) {
            throw new NotFoundException('Endereço não encontrado.');
        }

        return $endereco;
    }

    public function criar(int $pessoaId, array $dados): Endereco
    {
        $this->exigirPessoa($pessoaId);

        return $this->enderecos->criar($this->validar(null, $pessoaId, $dados));
    }

    public function atualizar(int $id, array $dados): Endereco
    {
        $atual = $this->buscar($id);
        $endereco = $this->validar($id, $atual->pessoaId(), $dados);

        if (!$this->enderecos->atualizar($endereco)) {
            throw new NotFoundException('Endereço não encontrado.');
        }

        return $this->enderecos->buscar($id) ?? $endereco;
    }

    public function remover(int $id): void
    {
        if (!$this->enderecos->remover($id)) {
            throw new NotFoundException('Endereço não encontrado.');
        }
    }

    private function validar(?int $id, int $pessoaId, array $dados): Endereco
    {
        $resultado = $this->validator->validar($dados);

        if (!$resultado->valido()) {
            throw new ValidationException($resultado->erros());
        }

        $endereco = Endereco::deDados($id, $pessoaId, $resultado->dados());

        if ($this->enderecos->duplicado($endereco)) {
            throw new ValidationException(['numero' => self::MENSAGEM_DUPLICADO]);
        }

        return $endereco;
    }

    private function exigirPessoa(int $pessoaId): void
    {
        if ($this->pessoas->buscar($pessoaId) === null) {
            throw new NotFoundException('Pessoa não encontrada.');
        }
    }
}
