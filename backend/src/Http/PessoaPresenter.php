<?php

declare(strict_types=1);

namespace App\Http;

use App\Domain\Pessoa;

final class PessoaPresenter
{
    public static function toArray(Pessoa $pessoa): array
    {
        return [
            'id' => $pessoa->id(),
            'nome' => $pessoa->nome(),
            'cpf' => $pessoa->cpf()->digitos(),
            'rg' => $pessoa->rg(),
            'nome_genitora' => $pessoa->nomeGenitora(),
            'data_nascimento' => $pessoa->dataNascimento(),
            'email' => $pessoa->email(),
            'telefone' => $pessoa->telefone(),
            'criado_em' => $pessoa->criadoEm(),
            'atualizado_em' => $pessoa->atualizadoEm(),
        ];
    }

    public static function colecao(array $pessoas): array
    {
        return array_map(static fn (Pessoa $pessoa): array => self::toArray($pessoa), $pessoas);
    }
}
