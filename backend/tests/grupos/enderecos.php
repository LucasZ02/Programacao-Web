<?php

declare(strict_types=1);

use App\Domain\Cpf;
use App\Domain\EnderecoValidator;
use App\Domain\Pessoa;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Repository\EstatisticasRepository;
use App\Repository\PdoEnderecoRepository;
use App\Repository\PdoPessoaRepository;
use App\Service\EnderecoService;

function enderecoValido(array $troca = []): array
{
    return $troca + [
        'tipo' => 'residencial',
        'cep' => '74000-000',
        'logradouro' => 'Rua 10',
        'numero' => '123',
        'complemento' => 'Apto 101',
        'bairro' => 'Setor Central',
        'cidade' => 'Goiânia',
        'uf' => 'go',
    ];
}

function testeEnderecos(): int
{
    $casos = 0;
    $validador = new EnderecoValidator();

    $valido = $validador->validar(enderecoValido(['numero' => ' sn ', 'complemento' => '  ']));
    afirmarIgual([], $valido->erros(), 'aceita um endereço completo');
    $casos++;
    afirmarIgual(
        ['74000000', 'S/N', null, 'GO'],
        [$valido->dados()['cep'], $valido->dados()['numero'], $valido->dados()['complemento'], $valido->dados()['uf']],
        'normaliza CEP, S/N, complemento vazio e UF',
    );
    $casos++;

    $vazio = $validador->validar([]);
    afirmarIgual(
        ['tipo', 'cep', 'logradouro', 'numero', 'bairro', 'cidade', 'uf'],
        array_keys($vazio->erros()),
        'aponta todos os obrigatórios e deixa o complemento opcional',
    );
    $casos++;
    afirmarIgual('A cidade é obrigatória.', $vazio->erros()['cidade'], 'concorda o gênero da mensagem');
    $casos++;

    $recusas = [
        ['tipo', 'casa', 'Selecione um tipo de endereço válido.'],
        ['cep', '7400-000', 'O CEP deve ter 8 dígitos (00000-000).'],
        ['cep', '00000-000', 'O CEP informado é inválido.'],
        ['numero', '12-B', 'Informe apenas números (ex.: 123 ou 123A) ou S/N.'],
        ['uf', 'XX', 'Selecione uma UF válida.'],
        ['cidade', 'Goiânia 2', 'A cidade contém caracteres inválidos.'],
        ['logradouro', 'R', 'O logradouro deve ter no mínimo 3 caracteres.'],
    ];

    foreach ($recusas as [$campo, $valor, $mensagem]) {
        afirmarIgual(
            [$campo => $mensagem],
            $validador->validar(enderecoValido([$campo => $valor]))->erros(),
            sprintf('recusa %s = "%s"', $campo, $valor),
        );
        $casos++;
    }

    $pdo = bancoEmMemoria();
    $pessoas = new PdoPessoaRepository($pdo);
    $enderecos = new PdoEnderecoRepository($pdo);
    $servico = new EnderecoService($enderecos, $pessoas, $validador);
    $maria = $pessoas->criar(new Pessoa(null, 'Maria da Silva', new Cpf('11144477735'), 'MG-1234', 'Ana Lima'));

    $criado = $servico->criar((int) $maria->id(), enderecoValido());
    afirmar('cria o endereço vinculado à pessoa', $criado->id() !== null && $criado->pessoaId() === $maria->id());
    $casos++;
    afirmarIgual(1, count($servico->daPessoa((int) $maria->id())), 'lista os endereços da pessoa');
    $casos++;

    $duplicado = capturar(static fn () => $servico->criar((int) $maria->id(), enderecoValido()));
    afirmar(
        'recusa endereço repetido para a mesma pessoa',
        $duplicado instanceof ValidationException && isset($duplicado->fields()['numero']),
    );
    $casos++;

    $atualizado = $servico->atualizar((int) $criado->id(), enderecoValido(['tipo' => 'comercial', 'numero' => '45A']));
    afirmarIgual(['comercial', '45A'], [$atualizado->tipo(), $atualizado->numero()], 'edita o endereço');
    $casos++;

    $semPessoa = capturar(static fn () => $servico->criar(999, enderecoValido()));
    afirmar('pessoa inexistente gera 404', $semPessoa instanceof NotFoundException);
    $casos++;

    $resumo = (new EstatisticasRepository($pdo))->resumo('2000-01-01T00:00:00Z');
    afirmarIgual(
        ['total_pessoas' => 1, 'cadastros_mes' => 1, 'total_enderecos' => 1, 'pessoas_sem_endereco' => 0],
        $resumo,
        'o painel soma pessoas e endereços',
    );
    $casos++;

    $pessoas->remover((int) $maria->id());
    afirmarIgual(0, $enderecos->contarDaPessoa((int) $maria->id()), 'excluir a pessoa remove os endereços (chave estrangeira)');
    $casos++;

    $orfao = capturar(static fn () => $pdo->exec(
        "INSERT INTO enderecos (pessoa_id, tipo, cep, logradouro, numero, bairro, cidade, uf)
         VALUES (999, 'outro', '74000000', 'Rua A', '1', 'Centro', 'Goiânia', 'GO')",
    ));
    afirmar('o banco recusa endereço sem pessoa', $orfao instanceof PDOException);
    $casos++;

    $inexistente = capturar(static fn () => $servico->remover(9999));
    afirmar('remover endereço inexistente gera 404', $inexistente instanceof NotFoundException);
    $casos++;

    return $casos;
}
