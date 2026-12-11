<?php

declare(strict_types=1);

use App\Domain\ConsultaPessoas;
use App\Domain\Cpf;
use App\Domain\Pessoa;
use App\Exception\ValidationException;
use App\Http\PlanilhaCsv;
use App\Repository\PdoPessoaRepository;
use App\Repository\PessoaRepository;

function povoar(PessoaRepository $repositorio): void
{
    $cadastros = [
        ['Carlos Souza', '52998224725', 'carlos@exemplo.com', '62998765432'],
        ['ana Clara', '11144477735', null, null],
        ['Bruno Lima', '12345678909', 'bruno@exemplo.com', '6232123456'],
    ];

    foreach ($cadastros as [$nome, $cpf, $email, $telefone]) {
        $repositorio->criar(new Pessoa(null, $nome, new Cpf($cpf), 'RG-0001', 'Mãe Teste', null, $email, $telefone));
    }
}

function nomes(array $pessoas): array
{
    return array_map(static fn (Pessoa $pessoa): string => $pessoa->nome(), $pessoas);
}

function testeConsulta(): int
{
    $casos = 0;

    $padrao = ConsultaPessoas::deParametros([]);
    afirmarIgual(['', 'nome', 'asc', 1, 10], [$padrao->busca, $padrao->ordem, $padrao->direcao, $padrao->pagina, $padrao->porPagina], 'valores padrão');
    $casos++;

    $erro = capturar(static fn () => ConsultaPessoas::deParametros([
        'ordem' => 'senha',
        'direcao' => 'lado',
        'pagina' => '0',
        'por_pagina' => '500',
    ]));
    afirmarIgual(
        ['ordem', 'direcao', 'pagina', 'por_pagina'],
        $erro instanceof ValidationException ? array_keys($erro->fields()) : [],
        'recusa ordenação fora da lista e paginação inválida',
    );
    $casos++;

    foreach (['sqlite' => new PdoPessoaRepository(bancoEmMemoria()), 'memória' => new PessoaRepositoryEmMemoria()] as $onde => $repositorio) {
        povoar($repositorio);

        afirmarIgual(
            ['ana Clara', 'Bruno Lima'],
            nomes($repositorio->pesquisar(new ConsultaPessoas('', 'nome', 'asc', 1, 2))),
            "[$onde] primeira página ordenada por nome sem diferenciar maiúsculas",
        );
        $casos++;
        afirmarIgual(
            ['Carlos Souza'],
            nomes($repositorio->pesquisar(new ConsultaPessoas('', 'nome', 'asc', 2, 2))),
            "[$onde] segunda página",
        );
        $casos++;
        afirmarIgual(
            ['Carlos Souza', 'Bruno Lima', 'ana Clara'],
            nomes($repositorio->pesquisar(new ConsultaPessoas('', 'nome', 'desc', 1, 10))),
            "[$onde] ordem decrescente",
        );
        $casos++;
        afirmarIgual(
            ['Bruno Lima'],
            nomes($repositorio->pesquisar(new ConsultaPessoas('lima', 'nome', 'asc', 1, 10))),
            "[$onde] busca por parte do nome",
        );
        $casos++;
        afirmarIgual(
            ['ana Clara'],
            nomes($repositorio->pesquisar(new ConsultaPessoas('111.444', 'nome', 'asc', 1, 10))),
            "[$onde] busca por CPF formatado",
        );
        $casos++;
        afirmarIgual(
            ['Carlos Souza'],
            nomes($repositorio->pesquisar(new ConsultaPessoas('carlos@', 'nome', 'asc', 1, 10))),
            "[$onde] busca por e-mail",
        );
        $casos++;
        afirmarIgual(1, $repositorio->contar('3212'), "[$onde] conta resultados da busca por telefone");
        $casos++;
        afirmarIgual(0, $repositorio->contar('100%'), "[$onde] curingas digitados são tratados como texto");
        $casos++;
    }

    $csv = PlanilhaCsv::gerar(['Nome', 'Obs'], [['Ana; "Bia"', '=SOMA(A1)'], [null, '-1']]);
    afirmarIgual(
        "\xEF\xBB\xBFNome;Obs\r\n\"Ana; \"\"Bia\"\"\";'=SOMA(A1)\r\n;'-1\r\n",
        $csv,
        'CSV com BOM, ponto e vírgula, aspas escapadas e proteção contra fórmulas',
    );
    $casos++;

    return $casos;
}
