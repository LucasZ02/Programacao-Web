<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

final class EstatisticasRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function resumo(string $inicioDoMes): array
    {
        $statement = $this->pdo->prepare(
            'SELECT
                (SELECT COUNT(*) FROM pessoas) AS total_pessoas,
                (SELECT COUNT(*) FROM pessoas WHERE criado_em >= :inicio_mes) AS cadastros_mes,
                (SELECT COUNT(*) FROM enderecos) AS total_enderecos,
                (SELECT COUNT(*) FROM pessoas p WHERE NOT EXISTS (
                    SELECT 1 FROM enderecos e WHERE e.pessoa_id = p.id
                )) AS pessoas_sem_endereco',
        );
        $statement->execute(['inicio_mes' => $inicioDoMes]);
        $linha = $statement->fetch() ?: [];

        return array_map('intval', $linha);
    }
}
