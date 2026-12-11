<?php

declare(strict_types=1);

namespace App\Http;

use App\Domain\Endereco;

final class EnderecoPresenter
{
    public static function toArray(Endereco $endereco): array
    {
        return [
            'id' => $endereco->id(),
            'pessoa_id' => $endereco->pessoaId(),
            'tipo' => $endereco->tipo(),
            'cep' => $endereco->cep(),
            'logradouro' => $endereco->logradouro(),
            'numero' => $endereco->numero(),
            'complemento' => $endereco->complemento(),
            'bairro' => $endereco->bairro(),
            'cidade' => $endereco->cidade(),
            'uf' => $endereco->uf(),
            'criado_em' => $endereco->criadoEm(),
            'atualizado_em' => $endereco->atualizadoEm(),
        ];
    }

    public static function colecao(array $enderecos): array
    {
        return array_map(static fn (Endereco $endereco): array => self::toArray($endereco), $enderecos);
    }
}
