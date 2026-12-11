<?php

declare(strict_types=1);

namespace App\Exception;

use RuntimeException;

final class ValidationException extends RuntimeException
{
    public function __construct(private readonly array $fields)
    {
        parent::__construct('Existem campos inválidos na requisição.');
    }

    public function fields(): array
    {
        return $this->fields;
    }
}
