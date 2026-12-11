<?php

declare(strict_types=1);

function requisitar(
    string $url,
    string $metodo = 'GET',
    ?string $corpo = null,
    array $cabecalhos = [],
): array {
    $resposta = @file_get_contents($url, false, stream_context_create([
        'http' => opcoesDoPedido($metodo, $corpo, $cabecalhos),
    ]));

    if ($resposta === false) {
        throw new RuntimeException("sem resposta de $url. O serviço backend está de pé?");
    }

    [$status, $recebidos] = analisar($http_response_header ?? []);

    return ['status' => $status, 'corpo' => $resposta, 'cabecalhos' => $recebidos];
}

function opcoesDoPedido(string $metodo, ?string $corpo, array $cabecalhos): array
{
    $http = [
        'method' => strtoupper($metodo),
        'follow_location' => 0,
        'ignore_errors' => true,
        'timeout' => 5,
    ];

    $linhas = '';

    foreach ($cabecalhos as $nome => $valor) {
        $linhas .= $nome . ': ' . $valor . "\r\n";
    }

    if ($linhas !== '') {
        $http['header'] = $linhas;
    }

    if ($corpo !== null) {
        $http['content'] = $corpo;
    }

    return $http;
}

function analisar(array $linhas): array
{
    $status = 0;
    $cabecalhos = [];

    foreach ($linhas as $linha) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $linha, $achado) === 1) {
            $status = (int) $achado[1];
            $cabecalhos = [];
        } elseif (str_contains($linha, ':')) {
            [$nome, $valor] = explode(':', $linha, 2);
            $cabecalhos[strtolower(trim($nome))] = trim($valor);
        }
    }

    return [$status, $cabecalhos];
}
