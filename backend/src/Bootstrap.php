<?php

declare(strict_types=1);

namespace App;

use App\Config\Config;
use App\Controller\EnderecoController;
use App\Controller\EstatisticasController;
use App\Controller\PessoaController;
use App\Database\Connection;
use App\Domain\EnderecoValidator;
use App\Domain\PessoaValidator;
use App\Http\Cors;
use App\Http\ErrorHandler;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Repository\EstatisticasRepository;
use App\Repository\PdoEnderecoRepository;
use App\Repository\PdoPessoaRepository;
use App\Service\EnderecoService;
use App\Service\PessoaService;
use PDO;
use Throwable;

final class Bootstrap
{
    private ?PDO $pdo = null;

    public function __construct(private readonly ErrorHandler $errorHandler = new ErrorHandler())
    {
    }

    public function handle(): Response
    {
        $request = Request::fromGlobals();
        $corsHeaders = (new Cors(Config::corsAllowedOrigins()))->headersFor($request);

        try {
            $response = $request->method() === 'OPTIONS'
                ? Response::noContent()
                : $this->router()->dispatch($request);
        } catch (Throwable $exception) {
            $response = $this->errorHandler->toResponse($exception);
        }

        return $response->withHeaders($corsHeaders);
    }

    private function router(): Router
    {
        $router = new Router();

        Routes::register(
            $router,
            fn (): PessoaController => new PessoaController(
                new PessoaService(new PdoPessoaRepository($this->pdo()), new PessoaValidator()),
            ),
            fn (): EnderecoController => new EnderecoController(
                new EnderecoService(
                    new PdoEnderecoRepository($this->pdo()),
                    new PdoPessoaRepository($this->pdo()),
                    new EnderecoValidator(),
                ),
            ),
            fn (): EstatisticasController => new EstatisticasController(new EstatisticasRepository($this->pdo())),
        );

        return $router;
    }

    private function pdo(): PDO
    {
        return $this->pdo ??= Connection::create(Config::dbPath());
    }
}
