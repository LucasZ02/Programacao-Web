<?php

declare(strict_types=1);

use App\Domain\PessoaValidator;

function testeContato(): int
{
    $casos = 0;
    $validador = new PessoaValidator(new DateTimeImmutable('2026-12-11'));

    $completo = $validador->validar(dadosValidos([
        'data_nascimento' => '1990-05-20',
        'email' => '  Maria.Silva@Exemplo.com.br ',
        'telefone' => '(62) 99876-5432',
    ]));
    afirmarIgual([], $completo->erros(), 'aceita nascimento, e-mail e telefone válidos');
    $casos++;
    afirmarIgual(
        ['1990-05-20', 'maria.silva@exemplo.com.br', '62998765432'],
        [$completo->dados()['data_nascimento'], $completo->dados()['email'], $completo->dados()['telefone']],
        'normaliza e-mail em minúsculas e telefone só com dígitos',
    );
    $casos++;

    $vazios = $validador->validar(dadosValidos(['data_nascimento' => '', 'email' => ' ', 'telefone' => '']));
    afirmarIgual(
        [[], null, null, null],
        [$vazios->erros(), $vazios->dados()['data_nascimento'], $vazios->dados()['email'], $vazios->dados()['telefone']],
        'os três campos são opcionais e vazios viram nulo',
    );
    $casos++;

    $recusas = [
        ['data_nascimento', '2026-12-12', 'A data de nascimento não pode estar no futuro.'],
        ['data_nascimento', '1899-12-31', 'A data de nascimento deve ser posterior a 01/01/1900.'],
        ['data_nascimento', '2023-02-30', 'Informe uma data de nascimento válida.'],
        ['data_nascimento', '20/05/1990', 'Informe uma data de nascimento válida.'],
        ['email', 'maria@', 'Informe um e-mail válido.'],
        ['email', 'maria..silva@exemplo.com', 'Informe um e-mail válido.'],
        ['email', 'maria silva@exemplo.com', 'Informe um e-mail válido.'],
        ['email', str_repeat('a', 115) . '@ex.com', 'O e-mail deve ter no máximo 120 caracteres.'],
        ['telefone', '9988', 'O telefone deve ter DDD e 8 ou 9 dígitos.'],
        ['telefone', 'abc', 'O telefone deve ter DDD e 8 ou 9 dígitos.'],
        ['telefone', '(01) 3333-4444', 'Informe um DDD válido.'],
        ['telefone', '(62) 88765-4321', 'O celular deve começar com 9 após o DDD.'],
    ];

    foreach ($recusas as [$campo, $valor, $mensagem]) {
        $erros = $validador->validar(dadosValidos([$campo => $valor]))->erros();
        afirmarIgual([$campo => $mensagem], $erros, sprintf('recusa %s = "%s"', $campo, $valor));
        $casos++;
    }

    afirmarIgual(
        [],
        $validador->validar(dadosValidos(['telefone' => '(62) 3212-3456']))->erros(),
        'aceita telefone fixo com 10 dígitos',
    );
    $casos++;

    return $casos;
}
