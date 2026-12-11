<?php

declare(strict_types=1);

use App\Database\Connection;
use App\Database\SchemaMigrator;

function testeMigracao(): int
{
    $casos = 0;
    $pasta = sys_get_temp_dir() . '/crud-pessoas-migracao-' . bin2hex(random_bytes(4));
    mkdir($pasta);
    $arquivo = $pasta . '/pessoas.sqlite';

    $legado = Connection::create($arquivo);
    $legado->exec(
        'CREATE TABLE pessoas (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nome TEXT NOT NULL,
            cpf TEXT NOT NULL UNIQUE,
            rg TEXT NOT NULL,
            nome_genitora TEXT NOT NULL,
            criado_em TEXT NOT NULL DEFAULT (strftime(\'%Y-%m-%dT%H:%M:%SZ\', \'now\')),
            atualizado_em TEXT NOT NULL DEFAULT (strftime(\'%Y-%m-%dT%H:%M:%SZ\', \'now\'))
        );
        CREATE INDEX idx_pessoas_nome ON pessoas (nome);
        INSERT INTO pessoas (nome, cpf, rg, nome_genitora) VALUES (\'Maria da Silva\', \'11144477735\', \'MG-1234\', \'Ana Lima\');',
    );
    $legado = null;

    $pdo = Connection::create($arquivo);
    $migrator = new SchemaMigrator($pdo, dirname(__DIR__, 2) . '/database/migrations');

    afirmarIgual(true, $migrator->precisaMigrar(), 'banco legado precisa de migração');
    $casos++;
    afirmarIgual(true, $migrator->possuiTabelas(), 'e já possui tabelas, então exige backup');
    $casos++;

    $backup = $migrator->backup($pasta . '/backups');
    afirmar('o backup é gravado em arquivo', is_file($backup), $backup);
    $casos++;

    $copia = Connection::create($backup);
    afirmarIgual(1, (int) $copia->query('SELECT COUNT(*) FROM pessoas')->fetchColumn(), 'o backup contém os dados existentes');
    $casos++;
    $copia = null;

    $migrator->aplicar();
    afirmarIgual(3, $migrator->versaoAtual(), 'a versão do esquema é registrada');
    $casos++;
    afirmarIgual(false, $migrator->precisaMigrar(), 'e a segunda execução não migra de novo');
    $casos++;
    afirmarIgual(
        'Maria da Silva',
        (string) $pdo->query('SELECT nome FROM pessoas WHERE cpf = \'11144477735\'')->fetchColumn(),
        'nenhum dado existente é perdido',
    );
    $casos++;

    $indices = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'index' AND tbl_name = 'pessoas'")
        ->fetchAll(PDO::FETCH_COLUMN);
    afirmar('o índice NOCASE substitui o antigo', in_array('idx_pessoas_nome_nocase', $indices, true)
        && !in_array('idx_pessoas_nome', $indices, true), implode(', ', $indices));
    $casos++;

    $plano = implode(' ', $pdo->query('EXPLAIN QUERY PLAN SELECT id FROM pessoas ORDER BY nome COLLATE NOCASE, id')
        ->fetchAll(PDO::FETCH_COLUMN, 3));
    afirmar('a listagem ordenada usa o índice em vez de ordenar em memória', !str_contains($plano, 'TEMP B-TREE'), $plano);
    $casos++;

    $pdo = null;

    $arquivoV2 = $pasta . '/entrega-anterior.sqlite';
    $anterior = Connection::create($arquivoV2);
    $migracoes = dirname(__DIR__, 2) . '/database/migrations';
    $anterior->exec((string) file_get_contents($migracoes . '/001_pessoas.sql'));
    $anterior->exec((string) file_get_contents($migracoes . '/002_indice_nome_nocase.sql'));
    $anterior->exec('PRAGMA user_version = 2');
    $anterior->exec("INSERT INTO pessoas (nome, cpf, rg, nome_genitora) VALUES ('Ana Clara', '52998224725', 'SP-1', 'Bia Souza')");

    $migradorV2 = new SchemaMigrator($anterior, $migracoes);
    afirmarIgual([3], array_keys($migradorV2->pendentes()), 'banco da versão 2 aplica só a migração 3');
    $casos++;

    $backupV2 = $migradorV2->backup($pasta . '/backups');
    afirmarContem('pessoas-v2-', $backupV2, 'o nome do backup registra a versão de origem');
    $casos++;

    $migradorV2->aplicar();
    $linha = $anterior->query("SELECT nome, email, telefone, data_nascimento FROM pessoas")->fetch();
    afirmarIgual(
        ['nome' => 'Ana Clara', 'email' => null, 'telefone' => null, 'data_nascimento' => null],
        $linha,
        'as novas colunas entram vazias sem alterar os dados existentes',
    );
    $casos++;
    afirmarIgual(
        'enderecos',
        (string) $anterior->query("SELECT name FROM sqlite_master WHERE name = 'enderecos'")->fetchColumn(),
        'a tabela de endereços é criada',
    );
    $casos++;
    $anterior = null;
    $migradorV2 = null;

    array_map('unlink', glob($pasta . '/backups/*') ?: []);
    @rmdir($pasta . '/backups');
    array_map('unlink', array_filter(glob($pasta . '/*') ?: [], 'is_file'));
    @rmdir($pasta);

    return $casos;
}
