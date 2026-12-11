<?php

declare(strict_types=1);

namespace App\Controller;

use App\Domain\ConsultaPessoas;
use App\Domain\Pessoa;
use App\Http\PessoaPresenter;
use App\Http\PlanilhaCsv;
use App\Http\Request;
use App\Http\Response;
use App\Service\PessoaService;
use DateTimeZone;

final class PessoaController
{
    public function __construct(private readonly PessoaService $service)
    {
    }

    public function index(Request $request): Response
    {
        $consulta = ConsultaPessoas::deParametros($request->query());
        $resultado = $this->service->pesquisar($consulta);

        return Response::json([
            'data' => PessoaPresenter::colecao($resultado['itens']),
            'meta' => [
                'total' => $resultado['total'],
                'pagina' => $consulta->pagina,
                'por_pagina' => $consulta->porPagina,
                'total_paginas' => max(1, (int) ceil($resultado['total'] / $consulta->porPagina)),
                'busca' => $consulta->busca,
                'ordem' => $consulta->ordem,
                'direcao' => $consulta->direcao,
            ],
        ]);
    }

    public function exportar(Request $request): Response
    {
        $consulta = ConsultaPessoas::deParametros($request->query())->semPaginacao();
        $pessoas = $this->service->pesquisar($consulta)['itens'];

        $csv = PlanilhaCsv::gerar(
            ['ID', 'Nome', 'CPF', 'RG', 'Nome da genitora', 'Data de nascimento', 'E-mail', 'Telefone', 'Cadastrado em', 'Atualizado em'],
            array_map(static fn (Pessoa $pessoa): array => [
                $pessoa->id(),
                $pessoa->nome(),
                self::formatarCpf($pessoa->cpf()->digitos()),
                $pessoa->rg(),
                $pessoa->nomeGenitora(),
                self::formatarData($pessoa->dataNascimento()),
                $pessoa->email(),
                self::formatarTelefone($pessoa->telefone()),
                self::formatarDataHora($pessoa->criadoEm()),
                self::formatarDataHora($pessoa->atualizadoEm()),
            ], $pessoas),
        );

        return Response::texto($csv, 'text/csv; charset=utf-8', [
            'Content-Disposition' => 'attachment; filename="pessoas.csv"',
        ]);
    }

    public function show(int $id): Response
    {
        return Response::json(['data' => PessoaPresenter::toArray($this->service->buscar($id))]);
    }

    public function store(Request $request): Response
    {
        $pessoa = $this->service->criar($request->json());

        return Response::json(
            ['data' => PessoaPresenter::toArray($pessoa)],
            201,
            ['Location' => '/pessoas/' . $pessoa->id()],
        );
    }

    public function update(Request $request, int $id): Response
    {
        return Response::json(['data' => PessoaPresenter::toArray($this->service->atualizar($id, $request->json()))]);
    }

    public function destroy(int $id): Response
    {
        $this->service->remover($id);

        return Response::noContent();
    }

    private static function formatarCpf(string $cpf): string
    {
        return preg_replace('/^(\d{3})(\d{3})(\d{3})(\d{2})$/', '$1.$2.$3-$4', $cpf) ?? $cpf;
    }

    private static function formatarTelefone(?string $telefone): string
    {
        if ($telefone === null) {
            return '';
        }

        return preg_replace('/^(\d{2})(\d{4,5})(\d{4})$/', '($1) $2-$3', $telefone) ?? $telefone;
    }

    private static function formatarData(?string $data): string
    {
        return $data === null ? '' : implode('/', array_reverse(explode('-', $data)));
    }

    private static function formatarDataHora(?string $dataHora): string
    {
        if ($dataHora === null) {
            return '';
        }

        $instante = date_create_immutable($dataHora);

        return $instante === false
            ? $dataHora
            : $instante->setTimezone(new DateTimeZone('America/Sao_Paulo'))->format('d/m/Y H:i');
    }
}
