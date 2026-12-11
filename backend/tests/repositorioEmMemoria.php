<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/autoload.php';

use App\Domain\ConsultaPessoas;
use App\Domain\Pessoa;
use App\Domain\Texto;
use App\Repository\PessoaRepository;

final class PessoaRepositoryEmMemoria implements PessoaRepository
{
    private array $pessoas = [];

    private int $proximoId = 1;

    public function todos(): array
    {
        return $this->pesquisar((new ConsultaPessoas())->semPaginacao());
    }

    public function pesquisar(ConsultaPessoas $consulta): array
    {
        $pessoas = $this->filtrar($consulta->busca);
        $sinal = $consulta->direcao === 'desc' ? -1 : 1;

        usort($pessoas, static function (Pessoa $a, Pessoa $b) use ($consulta, $sinal): int {
            $comparacao = match ($consulta->ordem) {
                'cpf' => strcmp($a->cpf()->digitos(), $b->cpf()->digitos()),
                'data_nascimento' => strcmp((string) $a->dataNascimento(), (string) $b->dataNascimento()),
                'criado_em' => strcmp((string) $a->criadoEm(), (string) $b->criadoEm()),
                'atualizado_em' => strcmp((string) $a->atualizadoEm(), (string) $b->atualizadoEm()),
                default => strcasecmp($a->nome(), $b->nome()),
            };

            return $sinal * ($comparacao !== 0 ? $comparacao : (int) $a->id() <=> (int) $b->id());
        });

        return array_slice($pessoas, $consulta->deslocamento(), min($consulta->porPagina, PHP_INT_MAX));
    }

    public function contar(string $busca): int
    {
        return count($this->filtrar($busca));
    }

    public function buscarPorEmail(string $email): ?Pessoa
    {
        foreach ($this->pessoas as $pessoa) {
            if ($pessoa->email() === $email) {
                return $pessoa;
            }
        }

        return null;
    }

    private function filtrar(string $busca): array
    {
        if ($busca === '') {
            return array_values($this->pessoas);
        }

        $digitos = Texto::digitos($busca);
        $buscaNumerica = $digitos !== '' && preg_match('/^[\d.\-\s()]+$/', $busca) === 1;

        return array_values(array_filter(
            $this->pessoas,
            static fn (Pessoa $pessoa): bool => stripos($pessoa->nome(), $busca) !== false
                || ($pessoa->email() !== null && str_contains($pessoa->email(), mb_strtolower($busca)))
                || ($buscaNumerica && str_contains($pessoa->cpf()->digitos(), $digitos))
                || ($buscaNumerica && $pessoa->telefone() !== null && str_contains($pessoa->telefone(), $digitos)),
        ));
    }

    public function buscar(int $id): ?Pessoa
    {
        return $this->pessoas[$id] ?? null;
    }

    public function buscarPorCpf(string $cpf): ?Pessoa
    {
        foreach ($this->pessoas as $pessoa) {
            if ($pessoa->cpf()->digitos() === $cpf) {
                return $pessoa;
            }
        }

        return null;
    }

    public function criar(Pessoa $pessoa): Pessoa
    {
        $this->recusarCpfRepetido($pessoa->cpf()->digitos());

        $gravada = $pessoa->comId($this->proximoId++);
        $this->pessoas[(int) $gravada->id()] = $gravada;

        return $gravada;
    }

    public function atualizar(Pessoa $pessoa): bool
    {
        $id = (int) $pessoa->id();

        if (!isset($this->pessoas[$id])) {
            return false;
        }

        $this->recusarCpfRepetido($pessoa->cpf()->digitos(), $id);
        $this->pessoas[$id] = $pessoa;

        return true;
    }

    public function remover(int $id): bool
    {
        if (!isset($this->pessoas[$id])) {
            return false;
        }

        unset($this->pessoas[$id]);

        return true;
    }

    private function recusarCpfRepetido(string $cpf, int $ignorarId = 0): void
    {
        $existente = $this->buscarPorCpf($cpf);

        if ($existente !== null && (int) $existente->id() !== $ignorarId) {
            throw new PDOException('UNIQUE constraint failed: pessoas.cpf', 23000);
        }
    }
}
