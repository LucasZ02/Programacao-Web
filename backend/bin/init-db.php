<?php

declare(strict_types=1);

use App\Config\Config;
use App\Database\Connection;
use App\Database\SchemaMigrator;

require dirname(__DIR__) . '/src/autoload.php';

$dbPath = Config::dbPath();
$dbDir = dirname($dbPath);

if (!is_dir($dbDir) && !mkdir($dbDir, 0775, true) && !is_dir($dbDir)) {
    fwrite(STDERR, sprintf('[init-db] Não foi possível criar o diretório: %s%s', $dbDir, PHP_EOL));
    exit(1);
}

$pdo = Connection::create($dbPath);
$migrator = new SchemaMigrator($pdo, dirname(__DIR__) . '/database/migrations');

if (!$migrator->precisaMigrar()) {
    fwrite(STDOUT, sprintf('[init-db] Banco já está na versão %d em %s%s', $migrator->versaoAlvo(), $dbPath, PHP_EOL));
    exit(0);
}

try {
    if ($migrator->possuiTabelas()) {
        $backup = $migrator->backup(Config::backupDir());
        fwrite(STDOUT, sprintf('[init-db] Backup criado em %s%s', $backup, PHP_EOL));
    }

    $migrator->aplicar();
    $pdo->query('PRAGMA journal_mode = WAL');
} catch (Throwable $erro) {
    fwrite(STDERR, sprintf('[init-db] Falha ao atualizar o banco: %s%s', $erro->getMessage(), PHP_EOL));
    exit(1);
}

fwrite(STDOUT, sprintf('[init-db] Banco pronto na versão %d em %s%s', $migrator->versaoAlvo(), $dbPath, PHP_EOL));
