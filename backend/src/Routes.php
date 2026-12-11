<?php

declare(strict_types=1);

namespace App;

use App\Controller\EnderecoController;
use App\Controller\EstatisticasController;
use App\Controller\PessoaController;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;

final class Routes
{
    public static function register(
        Router $router,
        callable $pessoas,
        ?callable $enderecos = null,
        ?callable $estatisticas = null,
    ): void {
        $router->get('/health', static fn (): Response => Response::json(['status' => 'ok']));

        $router->get('/pessoas', static fn (Request $request): Response => $pessoas()->index($request));
        $router->post('/pessoas', static fn (Request $request): Response => $pessoas()->store($request));
        $router->get(
            '/pessoas/exportar',
            static fn (Request $request): Response => $pessoas()->exportar($request),
        );
        $router->get(
            '/pessoas/{id:int}',
            static fn (Request $request, array $params): Response => $pessoas()->show((int) $params['id']),
        );
        $router->put(
            '/pessoas/{id:int}',
            static fn (Request $request, array $params): Response => $pessoas()->update($request, (int) $params['id']),
        );
        $router->delete(
            '/pessoas/{id:int}',
            static fn (Request $request, array $params): Response => $pessoas()->destroy((int) $params['id']),
        );

        if ($enderecos !== null) {
            self::registrarEnderecos($router, $enderecos);
        }

        if ($estatisticas !== null) {
            $router->get('/estatisticas', static fn (): Response => $estatisticas()->index());
        }
    }

    private static function registrarEnderecos(Router $router, callable $enderecos): void
    {
        $router->get(
            '/pessoas/{id:int}/enderecos',
            static fn (Request $request, array $params): Response => $enderecos()->index((int) $params['id']),
        );
        $router->post(
            '/pessoas/{id:int}/enderecos',
            static fn (Request $request, array $params): Response => $enderecos()->store($request, (int) $params['id']),
        );
        $router->get(
            '/enderecos/{id:int}',
            static fn (Request $request, array $params): Response => $enderecos()->show((int) $params['id']),
        );
        $router->put(
            '/enderecos/{id:int}',
            static fn (Request $request, array $params): Response => $enderecos()->update($request, (int) $params['id']),
        );
        $router->delete(
            '/enderecos/{id:int}',
            static fn (Request $request, array $params): Response => $enderecos()->destroy((int) $params['id']),
        );
    }
}
