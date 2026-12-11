<?php

declare(strict_types=1);

namespace App\Domain;

use App\Exception\ValidationException;

final class ConsultaPessoas
{
    public const ORDENS = ['nome', 'cpf', 'data_nascimento', 'criado_em', 'atualizado_em'];
    public const POR_PAGINA_PADRAO = 10;
    public const POR_PAGINA_MAXIMO = 100;
    private const BUSCA_MAXIMA = 120;

    public function __construct(
        public readonly string $busca = '',
        public readonly string $ordem = 'nome',
        public readonly string $direcao = 'asc',
        public readonly int $pagina = 1,
        public readonly int $porPagina = self::POR_PAGINA_PADRAO,
    ) {
    }

    public static function deParametros(array $parametros): self
    {
        $erros = [];
        $busca = Texto::normalizarEspacos(Texto::de($parametros, 'busca'));
        $ordem = Texto::de($parametros, 'ordem') ?: 'nome';
        $direcao = strtolower(Texto::de($parametros, 'direcao') ?: 'asc');
        $pagina = self::inteiro($parametros, 'pagina', 1);
        $porPagina = self::inteiro($parametros, 'por_pagina', self::POR_PAGINA_PADRAO);

        if (mb_strlen($busca) > self::BUSCA_MAXIMA) {
            $erros['busca'] = sprintf('A busca deve ter no máximo %d caracteres.', self::BUSCA_MAXIMA);
        }

        if (!in_array($ordem, self::ORDENS, true)) {
            $erros['ordem'] = 'Ordenação inválida.';
        }

        if (!in_array($direcao, ['asc', 'desc'], true)) {
            $erros['direcao'] = 'A direção deve ser asc ou desc.';
        }

        if ($pagina === null || $pagina < 1) {
            $erros['pagina'] = 'A página deve ser um número inteiro maior que zero.';
        }

        if ($porPagina === null || $porPagina < 1 || $porPagina > self::POR_PAGINA_MAXIMO) {
            $erros['por_pagina'] = sprintf('Itens por página deve estar entre 1 e %d.', self::POR_PAGINA_MAXIMO);
        }

        if ($erros !== []) {
            throw new ValidationException($erros);
        }

        return new self($busca, $ordem, $direcao, (int) $pagina, (int) $porPagina);
    }

    public function deslocamento(): int
    {
        return ($this->pagina - 1) * $this->porPagina;
    }

    public function semPaginacao(): self
    {
        return new self($this->busca, $this->ordem, $this->direcao, 1, PHP_INT_MAX);
    }

    private static function inteiro(array $parametros, string $campo, int $padrao): ?int
    {
        $valor = Texto::de($parametros, $campo);

        if ($valor === '') {
            return $padrao;
        }

        return preg_match('/^\d{1,6}$/', $valor) === 1 ? (int) $valor : null;
    }
}
