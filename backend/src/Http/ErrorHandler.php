<?php

declare(strict_types=1);

namespace App\Http;

use App\Exception\HttpException;
use App\Exception\MethodNotAllowedException;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Service\EnderecoService;
use App\Service\PessoaService;
use PDOException;
use Throwable;

final class ErrorHandler
{
    private const RESTRICOES_UNICAS = [
        'pessoas.cpf' => ['cpf_conflict', 'cpf', PessoaService::MENSAGEM_CPF_DUPLICADO],
        'pessoas.email' => ['email_conflict', 'email', PessoaService::MENSAGEM_EMAIL_DUPLICADO],
        'idx_pessoas_email' => ['email_conflict', 'email', PessoaService::MENSAGEM_EMAIL_DUPLICADO],
        'idx_enderecos_unico' => ['endereco_conflict', 'numero', EnderecoService::MENSAGEM_DUPLICADO],
    ];

    public function toResponse(Throwable $exception): Response
    {
        if ($exception instanceof ValidationException) {
            return $this->validationResponse($exception);
        }

        if ($exception instanceof NotFoundException) {
            return $this->notFoundResponse($exception);
        }

        if ($exception instanceof PDOException && $this->isIntegrityViolation($exception)) {
            return $this->integrityResponse($exception);
        }

        if (!$exception instanceof HttpException) {
            error_log(sprintf('[api] %s: %s', $exception::class, $exception->getMessage()));

            return Response::json([
                'error' => [
                    'code' => 'internal_error',
                    'message' => 'Erro interno do servidor.',
                ],
            ], 500);
        }

        return Response::json(
            ['error' => $this->payload($exception)],
            $exception->status(),
            $this->headersFor($exception),
        );
    }

    private function validationResponse(ValidationException $exception): Response
    {
        return Response::json([
            'error' => [
                'code' => 'validation_error',
                'message' => $exception->getMessage(),
                'fields' => $exception->fields(),
            ],
        ], 422);
    }

    private function notFoundResponse(NotFoundException $exception): Response
    {
        return Response::json([
            'error' => [
                'code' => 'not_found',
                'message' => $exception->getMessage(),
            ],
        ], 404);
    }

    private function payload(HttpException $exception): array
    {
        return [
            'code' => $exception->errorCode(),
            'message' => $exception->getMessage(),
        ];
    }

    private function isIntegrityViolation(PDOException $exception): bool
    {
        return (string) $exception->getCode() === '23000';
    }

    private function integrityResponse(PDOException $exception): Response
    {
        $mensagem = strtolower($exception->getMessage());

        foreach (self::RESTRICOES_UNICAS as $trecho => [$codigo, $campo, $texto]) {
            if (str_contains($mensagem, $trecho) && (str_contains($mensagem, 'unique') || str_contains($mensagem, 'duplicate'))) {
                return Response::json([
                    'error' => [
                        'code' => $codigo,
                        'message' => $texto,
                        'fields' => [$campo => $texto],
                    ],
                ], 409);
            }
        }

        error_log(sprintf('[api] integridade: %s', $exception->getMessage()));

        return Response::json([
            'error' => [
                'code' => 'integrity_conflict',
                'message' => 'A operação viola uma restrição de integridade do banco de dados.',
            ],
        ], 409);
    }

    private function headersFor(HttpException $exception): array
    {
        if ($exception instanceof MethodNotAllowedException) {
            return ['Allow' => implode(', ', $exception->allowedMethods())];
        }

        return [];
    }
}
