<?php

declare(strict_types=1);

function endereco(array $troca = []): array
{
    return $troca + [
        'tipo' => 'residencial',
        'cep' => '74000-000',
        'logradouro' => 'Rua 10',
        'numero' => '123',
        'complemento' => '',
        'bairro' => 'Setor Central',
        'cidade' => 'Goiânia',
        'uf' => 'GO',
    ];
}

function testeContatoHttp(): int
{
    $email = 'teste' . bin2hex(random_bytes(4)) . '@exemplo.com';
    $id = cadastrar(pessoa(['email' => strtoupper($email), 'telefone' => '(62) 99876-5432', 'data_nascimento' => '1990-05-20']));
    $lida = corpo(api('GET', '/pessoas/' . $id))['data'] ?? [];

    afirmarIgual(
        [$email, '62998765432', '1990-05-20'],
        [$lida['email'] ?? null, $lida['telefone'] ?? null, $lida['data_nascimento'] ?? null],
        'grava e-mail, telefone e nascimento normalizados',
    );
    afirmar('devolve as datas de cadastro e alteração', ($lida['criado_em'] ?? '') !== '' && ($lida['atualizado_em'] ?? '') !== '');

    $repetido = api('POST', '/pessoas', pessoa(['email' => $email]));
    afirmarIgual(
        [422, 'Já existe uma pessoa cadastrada com este e-mail.'],
        [$repetido['status'], corpo($repetido)['error']['fields']['email'] ?? ''],
        'e-mail repetido é recusado no campo',
    );

    apagar($id);

    return 3;
}

function testeConsultaHttp(): int
{
    $marca = 'Zuleica ' . ucfirst(substr(str_shuffle('abcdefghij'), 0, 6));
    $ids = [cadastrar(pessoa(['nome' => $marca . ' Alfa'])), cadastrar(pessoa(['nome' => $marca . ' Beta']))];

    $pagina = corpo(api('GET', '/pessoas?busca=' . rawurlencode($marca) . '&por_pagina=1&pagina=2&ordem=nome&direcao=desc'));
    afirmarIgual(
        [[$marca . ' Alfa'], 2, 2, 2],
        [
            array_column($pagina['data'] ?? [], 'nome'),
            $pagina['meta']['total'] ?? null,
            $pagina['meta']['pagina'] ?? null,
            $pagina['meta']['total_paginas'] ?? null,
        ],
        'busca, ordena e pagina no servidor',
    );

    $invalida = api('GET', '/pessoas?ordem=senha');
    afirmarIgual(
        [422, 'Ordenação inválida.'],
        [$invalida['status'], corpo($invalida)['error']['fields']['ordem'] ?? ''],
        'ordenação fora da lista responde 422',
    );

    $csv = api('GET', '/pessoas/exportar?busca=' . rawurlencode($marca));
    afirmar(
        'exporta CSV filtrado para o Excel',
        $csv['status'] === 200
            && str_starts_with($csv['cabecalhos']['content-type'] ?? '', 'text/csv')
            && str_starts_with($csv['corpo'], "\xEF\xBB\xBFID;Nome;CPF")
            && substr_count($csv['corpo'], "\r\n") === 3,
        substr($csv['corpo'], 0, 80),
    );

    array_map('apagar', $ids);

    return 3;
}

function testeEnderecosHttp(): int
{
    $pessoaId = cadastrar(pessoa());

    $criado = api('POST', '/pessoas/' . $pessoaId . '/enderecos', endereco(['uf' => 'go', 'numero' => 's/n']));
    $dados = corpo($criado)['data'] ?? [];
    afirmarIgual(
        [201, '74000000', 'S/N', 'GO', null],
        [$criado['status'], $dados['cep'] ?? null, $dados['numero'] ?? null, $dados['uf'] ?? null, array_key_exists('complemento', $dados) ? $dados['complemento'] : 'x'],
        'cria endereço normalizado',
    );
    $enderecoId = (int) ($dados['id'] ?? 0);

    $invalido = api('POST', '/pessoas/' . $pessoaId . '/enderecos', endereco(['cep' => '123', 'uf' => 'ZZ']));
    afirmarIgual(
        [422, ['cep', 'uf']],
        [$invalido['status'], array_keys(corpo($invalido)['error']['fields'] ?? [])],
        'endereço inválido responde 422 por campo',
    );

    $repetido = api('POST', '/pessoas/' . $pessoaId . '/enderecos', endereco(['numero' => 'S/N']));
    afirmarIgual(422, $repetido['status'], 'endereço repetido é recusado');

    $editado = api('PUT', '/enderecos/' . $enderecoId, endereco(['tipo' => 'comercial', 'numero' => '45']));
    afirmarIgual(
        [200, 'comercial'],
        [$editado['status'], corpo($editado)['data']['tipo'] ?? null],
        'edita o endereço',
    );

    $lista = corpo(api('GET', '/pessoas/' . $pessoaId . '/enderecos'));
    afirmarIgual(1, $lista['meta']['total'] ?? 0, 'lista os endereços da pessoa');

    afirmarIgual(404, api('GET', '/pessoas/999999999/enderecos')['status'], 'pessoa inexistente responde 404');

    $painel = corpo(api('GET', '/estatisticas'))['data'] ?? [];
    afirmar(
        'o painel devolve os quatro indicadores',
        array_keys($painel) === ['total_pessoas', 'cadastros_mes', 'total_enderecos', 'pessoas_sem_endereco'],
        json_encode($painel),
    );

    afirmarIgual(204, api('DELETE', '/enderecos/' . $enderecoId)['status'], 'exclui o endereço');
    afirmarIgual(404, api('GET', '/enderecos/' . $enderecoId)['status'], 'e ele some');

    api('POST', '/pessoas/' . $pessoaId . '/enderecos', endereco());
    apagar($pessoaId);
    afirmarIgual(404, api('GET', '/pessoas/' . $pessoaId . '/enderecos')['status'], 'excluir a pessoa leva junto os endereços');

    return 10;
}
