<?php

declare(strict_types=1);

function api(string $metodo, string $caminho, ?array $dados = null, array $cabecalhos = []): array
{
    $corpo = $dados === null ? null : json_encode($dados, JSON_UNESCAPED_UNICODE);

    return requisitar(URL . $caminho, $metodo, $corpo, $cabecalhos + [
        'Content-Type' => 'application/json',
    ]);
}

function corpo(array $resposta): array
{
    $dados = json_decode($resposta['corpo'], true);

    return is_array($dados) ? $dados : [];
}

function digitoVerificador(string $base): int
{
    $soma = 0;
    $peso = strlen($base) + 1;

    for ($indice = 0; $indice < strlen($base); $indice++) {
        $soma += (int) $base[$indice] * ($peso - $indice);
    }

    $resto = $soma % 11;

    return $resto < 2 ? 0 : 11 - $resto;
}

function cpfNovo(): string
{
    do {
        $base = '';

        for ($indice = 0; $indice < 9; $indice++) {
            $base .= (string) random_int(0, 9);
        }
    } while (preg_match('/^(\d)\1{8}$/', $base) === 1);

    $primeiro = digitoVerificador($base);

    return $base . $primeiro . digitoVerificador($base . $primeiro);
}

function pessoa(array $troca = []): array
{
    return $troca + [
        'nome' => 'Maria da Silva',
        'cpf' => cpfNovo(),
        'rg' => 'MG-1234',
        'nome_genitora' => 'Ana Lima',
    ];
}

function cadastrar(array $dados): int
{
    return (int) (corpo(api('POST', '/pessoas', $dados))['data']['id'] ?? 0);
}

function apagar(int $id): void
{
    if ($id > 0) {
        api('DELETE', '/pessoas/' . $id);
    }
}
