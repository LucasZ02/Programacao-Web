<?php

declare(strict_types=1);

namespace App\Database;

use PDO;
use RuntimeException;
use Throwable;

final class SchemaMigrator
{
    private const PADRAO_ARQUIVO = '/^(\d{3})_[a-z0-9_]+\.sql$/';

    private array $migracoes;

    public function __construct(
        private readonly PDO $pdo,
        string $diretorio,
    ) {
        $this->migracoes = self::carregar($diretorio);
    }

    public static function emMemoria(string $diretorio): PDO
    {
        $pdo = Connection::create(':memory:');
        (new self($pdo, $diretorio))->aplicar();

        return $pdo;
    }

    public function versaoAlvo(): int
    {
        return $this->migracoes === [] ? 0 : max(array_keys($this->migracoes));
    }

    public function versaoAtual(): int
    {
        return (int) $this->pdo->query('PRAGMA user_version')->fetchColumn();
    }

    public function precisaMigrar(): bool
    {
        return $this->versaoAtual() < $this->versaoAlvo();
    }

    public function pendentes(): array
    {
        $atual = $this->versaoAtual();

        return array_filter(
            $this->migracoes,
            static fn (int $versao): bool => $versao > $atual,
            ARRAY_FILTER_USE_KEY,
        );
    }

    public function possuiTabelas(): bool
    {
        $total = $this->pdo->query(
            "SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'",
        )->fetchColumn();

        return (int) $total > 0;
    }

    public function backup(string $diretorio): string
    {
        if (!is_dir($diretorio) && !mkdir($diretorio, 0775, true) && !is_dir($diretorio)) {
            throw new RuntimeException(sprintf('Não foi possível criar o diretório de backup: %s', $diretorio));
        }

        $base = sprintf('%s/pessoas-v%d-%s', rtrim($diretorio, '/'), $this->versaoAtual(), gmdate('Ymd-His'));
        $destino = $base . '.sqlite';
        $sufixo = 1;

        while (file_exists($destino)) {
            $destino = sprintf('%s-%d.sqlite', $base, $sufixo++);
        }

        $this->pdo->exec('VACUUM INTO ' . $this->pdo->quote($destino));

        return $destino;
    }

    public function aplicar(): void
    {
        foreach ($this->pendentes() as $versao => $sql) {
            $this->pdo->beginTransaction();

            try {
                $this->pdo->exec($sql);
                $this->pdo->exec('PRAGMA user_version = ' . $versao);
                $this->pdo->commit();
            } catch (Throwable $erro) {
                $this->pdo->rollBack();

                throw new RuntimeException(
                    sprintf('Falha na migração %03d: %s', $versao, $erro->getMessage()),
                    0,
                    $erro,
                );
            }
        }
    }

    private static function carregar(string $diretorio): array
    {
        $migracoes = [];

        foreach (glob(rtrim($diretorio, '/') . '/*.sql') ?: [] as $arquivo) {
            if (preg_match(self::PADRAO_ARQUIVO, basename($arquivo), $partes) !== 1) {
                continue;
            }

            $conteudo = file_get_contents($arquivo);

            if ($conteudo === false) {
                throw new RuntimeException(sprintf('Não foi possível ler a migração %s', $arquivo));
            }

            $migracoes[(int) $partes[1]] = $conteudo;
        }

        ksort($migracoes);

        return $migracoes;
    }
}
