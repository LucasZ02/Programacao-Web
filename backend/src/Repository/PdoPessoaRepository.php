<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\ConsultaPessoas;
use App\Domain\Cpf;
use App\Domain\Pessoa;
use App\Domain\Texto;
use PDO;

final class PdoPessoaRepository implements PessoaRepository
{
    private const COLUMNS = 'id, nome, cpf, rg, nome_genitora, data_nascimento, email, telefone, criado_em, atualizado_em';

    private const ORDENACAO = [
        'nome' => 'nome COLLATE NOCASE',
        'cpf' => 'cpf',
        'data_nascimento' => 'data_nascimento',
        'criado_em' => 'criado_em',
        'atualizado_em' => 'atualizado_em',
    ];

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function todos(): array
    {
        return $this->pesquisar((new ConsultaPessoas())->semPaginacao());
    }

    public function pesquisar(ConsultaPessoas $consulta): array
    {
        [$filtro, $parametros] = $this->filtro($consulta->busca);
        $direcao = $consulta->direcao === 'desc' ? 'DESC' : 'ASC';
        $ordem = self::ORDENACAO[$consulta->ordem] ?? self::ORDENACAO['nome'];

        $statement = $this->pdo->prepare(sprintf(
            'SELECT %s FROM pessoas %s ORDER BY %s %s, id %s LIMIT :limite OFFSET :deslocamento',
            self::COLUMNS,
            $filtro,
            $ordem,
            $direcao,
            $direcao,
        ));

        foreach ($parametros as $nome => $valor) {
            $statement->bindValue($nome, $valor);
        }

        $statement->bindValue('limite', min($consulta->porPagina, PHP_INT_MAX), PDO::PARAM_INT);
        $statement->bindValue('deslocamento', $consulta->deslocamento(), PDO::PARAM_INT);
        $statement->execute();

        return array_map([$this, 'hydrate'], $statement->fetchAll());
    }

    public function contar(string $busca): int
    {
        [$filtro, $parametros] = $this->filtro($busca);
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM pessoas ' . $filtro);
        $statement->execute($parametros);

        return (int) $statement->fetchColumn();
    }

    public function buscar(int $id): ?Pessoa
    {
        return $this->buscarPor('id', $id);
    }

    public function buscarPorCpf(string $cpf): ?Pessoa
    {
        return $this->buscarPor('cpf', $cpf);
    }

    public function buscarPorEmail(string $email): ?Pessoa
    {
        return $this->buscarPor('email', $email);
    }

    public function criar(Pessoa $pessoa): Pessoa
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO pessoas (nome, cpf, rg, nome_genitora, data_nascimento, email, telefone)
             VALUES (:nome, :cpf, :rg, :nome_genitora, :data_nascimento, :email, :telefone)',
        );

        $statement->execute($this->toParameters($pessoa));

        return $this->buscar((int) $this->pdo->lastInsertId()) ?? $pessoa->comId((int) $this->pdo->lastInsertId());
    }

    public function atualizar(Pessoa $pessoa): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE pessoas
                SET nome = :nome,
                    cpf = :cpf,
                    rg = :rg,
                    nome_genitora = :nome_genitora,
                    data_nascimento = :data_nascimento,
                    email = :email,
                    telefone = :telefone,
                    atualizado_em = strftime(\'%Y-%m-%dT%H:%M:%SZ\', \'now\')
              WHERE id = :id',
        );

        $statement->execute($this->toParameters($pessoa) + ['id' => $pessoa->id()]);

        return $statement->rowCount() > 0;
    }

    public function remover(int $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM pessoas WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    private function buscarPor(string $coluna, int|string $valor): ?Pessoa
    {
        $statement = $this->pdo->prepare(sprintf('SELECT %s FROM pessoas WHERE %s = :valor', self::COLUMNS, $coluna));
        $statement->execute(['valor' => $valor]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    private function filtro(string $busca): array
    {
        if ($busca === '') {
            return ['', []];
        }

        $condicoes = ['nome LIKE :busca_nome ESCAPE \'\\\'', 'email LIKE :busca_email ESCAPE \'\\\''];
        $parametros = [
            'busca_nome' => '%' . $this->escaparLike($busca) . '%',
            'busca_email' => '%' . $this->escaparLike(mb_strtolower($busca)) . '%',
        ];
        $digitos = Texto::digitos($busca);

        if ($digitos !== '' && preg_match('/^[\d.\-\s()]+$/', $busca) === 1) {
            $condicoes[] = 'cpf LIKE :busca_cpf';
            $condicoes[] = 'telefone LIKE :busca_telefone';
            $parametros['busca_cpf'] = '%' . $digitos . '%';
            $parametros['busca_telefone'] = '%' . $digitos . '%';
        }

        return ['WHERE ' . implode(' OR ', $condicoes), $parametros];
    }

    private function escaparLike(string $valor): string
    {
        return strtr($valor, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']);
    }

    private function toParameters(Pessoa $pessoa): array
    {
        return [
            'nome' => $pessoa->nome(),
            'cpf' => $pessoa->cpf()->digitos(),
            'rg' => $pessoa->rg(),
            'nome_genitora' => $pessoa->nomeGenitora(),
            'data_nascimento' => $pessoa->dataNascimento(),
            'email' => $pessoa->email(),
            'telefone' => $pessoa->telefone(),
        ];
    }

    private function hydrate(array $row): Pessoa
    {
        return new Pessoa(
            (int) $row['id'],
            (string) $row['nome'],
            new Cpf((string) $row['cpf']),
            (string) $row['rg'],
            (string) $row['nome_genitora'],
            $row['data_nascimento'] === null ? null : (string) $row['data_nascimento'],
            $row['email'] === null ? null : (string) $row['email'],
            $row['telefone'] === null ? null : (string) $row['telefone'],
            $row['criado_em'] === null ? null : (string) $row['criado_em'],
            $row['atualizado_em'] === null ? null : (string) $row['atualizado_em'],
        );
    }
}
