<?php

declare(strict_types=1);

namespace App\Domain;

interface PessoaValidatorInterface
{
    public function validar(array $dados): ValidationResult;
}
