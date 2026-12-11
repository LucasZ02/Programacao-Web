<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\EnderecoPresenter;
use App\Http\Request;
use App\Http\Response;
use App\Service\EnderecoService;

final class EnderecoController
{
    public function __construct(private readonly EnderecoService $service)
    {
    }

    public function index(int $pessoaId): Response
    {
        $enderecos = EnderecoPresenter::colecao($this->service->daPessoa($pessoaId));

        return Response::json(['data' => $enderecos, 'meta' => ['total' => count($enderecos)]]);
    }

    public function show(int $id): Response
    {
        return Response::json(['data' => EnderecoPresenter::toArray($this->service->buscar($id))]);
    }

    public function store(Request $request, int $pessoaId): Response
    {
        $endereco = $this->service->criar($pessoaId, $request->json());

        return Response::json(
            ['data' => EnderecoPresenter::toArray($endereco)],
            201,
            ['Location' => '/enderecos/' . $endereco->id()],
        );
    }

    public function update(Request $request, int $id): Response
    {
        return Response::json(['data' => EnderecoPresenter::toArray($this->service->atualizar($id, $request->json()))]);
    }

    public function destroy(int $id): Response
    {
        $this->service->remover($id);

        return Response::noContent();
    }
}
