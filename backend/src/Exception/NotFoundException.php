<?php

declare(strict_types=1);

namespace App\Exception;

use RuntimeException;

final class NotFoundException extends RuntimeException
{
    public function __construct(string $message = 'Recurso não encontrado.')
    {
        parent::__construct($message);
    }
}
