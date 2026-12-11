<?php

declare(strict_types=1);

namespace App\Exception;

final class MethodNotAllowedException extends HttpException
{
    public function __construct(private readonly array $allowedMethods)
    {
        parent::__construct(405, 'method_not_allowed', 'Método HTTP não permitido para esta rota.');
    }

    public function allowedMethods(): array
    {
        return $this->allowedMethods;
    }
}
