<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Endereco;
use PDO;

final class PdoEnderecoRepository implements EnderecoRepository
{
    private const COLUMNS = 'id, pessoa_id, tipo, cep, logradouro, numero, complemento, bairro, cidade, uf, criado_em, atualizado_em';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function daPessoa(int $pessoaId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . ' FROM enderecos WHERE pessoa_id = :pessoa_id ORDER BY tipo, id',
        );
        $statement->execute(['pessoa_id' => $pessoaId]);

        return array_map([$this, 'hydrate'], $statement->fetchAll());
    }

    public function buscar(int $id): ?Endereco
    {
        $statement = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM enderecos WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    public function duplicado(Endereco $endereco): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT 1 FROM enderecos
              WHERE pessoa_id = :pessoa_id
                AND cep = :cep
                AND numero = :numero
                AND COALESCE(complemento, \'\') = :complemento
                AND id <> :id
              LIMIT 1',
        );
        $statement->execute([
            'pessoa_id' => $endereco->pessoaId(),
            'cep' => $endereco->cep(),
            'numero' => $endereco->numero(),
            'complemento' => $endereco->complemento() ?? '',
            'id' => $endereco->id() ?? 0,
        ]);

        return $statement->fetchColumn() !== false;
    }

    public function criar(Endereco $endereco): Endereco
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO enderecos (pessoa_id, tipo, cep, logradouro, numero, complemento, bairro, cidade, uf)
             VALUES (:pessoa_id, :tipo, :cep, :logradouro, :numero, :complemento, :bairro, :cidade, :uf)',
        );
        $statement->execute($this->toParameters($endereco));

        return $this->buscar((int) $this->pdo->lastInsertId()) ?? $endereco;
    }

    public function atualizar(Endereco $endereco): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE enderecos
                SET tipo = :tipo,
                    cep = :cep,
                    logradouro = :logradouro,
                    numero = :numero,
                    complemento = :complemento,
                    bairro = :bairro,
                    cidade = :cidade,
                    uf = :uf,
                    atualizado_em = strftime(\'%Y-%m-%dT%H:%M:%SZ\', \'now\')
              WHERE id = :id AND pessoa_id = :pessoa_id',
        );
        $statement->execute($this->toParameters($endereco) + ['id' => $endereco->id()]);

        return $statement->rowCount() > 0;
    }

    public function remover(int $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM enderecos WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    public function contarDaPessoa(int $pessoaId): int
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM enderecos WHERE pessoa_id = :pessoa_id');
        $statement->execute(['pessoa_id' => $pessoaId]);

        return (int) $statement->fetchColumn();
    }

    private function toParameters(Endereco $endereco): array
    {
        return [
            'pessoa_id' => $endereco->pessoaId(),
            'tipo' => $endereco->tipo(),
            'cep' => $endereco->cep(),
            'logradouro' => $endereco->logradouro(),
            'numero' => $endereco->numero(),
            'complemento' => $endereco->complemento(),
            'bairro' => $endereco->bairro(),
            'cidade' => $endereco->cidade(),
            'uf' => $endereco->uf(),
        ];
    }

    private function hydrate(array $row): Endereco
    {
        return new Endereco(
            (int) $row['id'],
            (int) $row['pessoa_id'],
            (string) $row['tipo'],
            (string) $row['cep'],
            (string) $row['logradouro'],
            (string) $row['numero'],
            $row['complemento'] === null ? null : (string) $row['complemento'],
            (string) $row['bairro'],
            (string) $row['cidade'],
            (string) $row['uf'],
            (string) $row['criado_em'],
            (string) $row['atualizado_em'],
        );
    }
}
