<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;
use DateTimeZone;

final class PessoaValidator implements PessoaValidatorInterface
{
    private const NOME_MINIMO = 3;
    private const NOME_MAXIMO = 120;
    private const RG_MINIMO = 4;
    private const RG_MAXIMO = 20;
    private const EMAIL_MAXIMO = 120;
    private const DATA_MINIMA = '1900-01-01';
    private const FUSO = 'America/Sao_Paulo';
    public const PADRAO_EMAIL = '/^[A-Za-z0-9._%+-]+@[A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?(?:\.[A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?)*\.[A-Za-z]{2,}$/';

    public function __construct(private readonly ?DateTimeImmutable $hoje = null)
    {
    }

    public function validar(array $dados): ValidationResult
    {
        $normalizados = [
            'nome' => Texto::normalizarEspacos(Texto::de($dados, 'nome')),
            'cpf' => Texto::digitos(Texto::de($dados, 'cpf')),
            'rg' => Texto::de($dados, 'rg'),
            'nome_genitora' => Texto::normalizarEspacos(Texto::de($dados, 'nome_genitora')),
            'data_nascimento' => Texto::ouNulo(Texto::de($dados, 'data_nascimento')),
            'email' => Texto::ouNulo(mb_strtolower(Texto::de($dados, 'email'))),
            'telefone' => Texto::ouNulo(Texto::digitos(Texto::de($dados, 'telefone'))),
        ];

        if ($normalizados['telefone'] === null && Texto::de($dados, 'telefone') !== '') {
            $normalizados['telefone'] = '';
        }

        $erros = array_filter(
            [
                'nome' => $this->validarNome($normalizados['nome'], 'nome'),
                'cpf' => $this->validarCpf(new Cpf($normalizados['cpf'])),
                'rg' => $this->validarRg($normalizados['rg']),
                'nome_genitora' => $this->validarNome($normalizados['nome_genitora'], 'nome da genitora'),
                'data_nascimento' => $this->validarDataNascimento($normalizados['data_nascimento']),
                'email' => $this->validarEmail($normalizados['email']),
                'telefone' => $this->validarTelefone($normalizados['telefone']),
            ],
            static fn (?string $erro): bool => $erro !== null,
        );

        return new ValidationResult($normalizados, $erros);
    }

    private function validarNome(string $nome, string $rotulo): ?string
    {
        if ($nome === '') {
            return sprintf('O %s é obrigatório.', $rotulo);
        }

        if (mb_strlen($nome) < self::NOME_MINIMO) {
            return sprintf('O %s deve ter no mínimo %d caracteres.', $rotulo, self::NOME_MINIMO);
        }

        if (mb_strlen($nome) > self::NOME_MAXIMO) {
            return sprintf('O %s deve ter no máximo %d caracteres.', $rotulo, self::NOME_MAXIMO);
        }

        if (preg_match("/^[\p{L}][\p{L} '.-]*$/u", $nome) !== 1) {
            return sprintf('O %s contém caracteres inválidos.', $rotulo);
        }

        return null;
    }

    private function validarCpf(Cpf $cpf): ?string
    {
        if ($cpf->digitos() === '') {
            return 'O CPF é obrigatório.';
        }

        if (strlen($cpf->digitos()) !== 11) {
            return 'O CPF deve conter 11 dígitos.';
        }

        if (!$cpf->valido()) {
            return 'O CPF informado é inválido.';
        }

        return null;
    }

    private function validarRg(string $rg): ?string
    {
        if ($rg === '') {
            return 'O RG é obrigatório.';
        }

        if (mb_strlen($rg) < self::RG_MINIMO || mb_strlen($rg) > self::RG_MAXIMO) {
            return sprintf('O RG deve ter entre %d e %d caracteres.', self::RG_MINIMO, self::RG_MAXIMO);
        }

        if (preg_match('#^[A-Za-z0-9./\- ]+$#', $rg) !== 1) {
            return 'O RG contém caracteres inválidos.';
        }

        return null;
    }

    private function validarDataNascimento(?string $data): ?string
    {
        if ($data === null) {
            return null;
        }

        $convertida = DateTimeImmutable::createFromFormat('!Y-m-d', $data, new DateTimeZone(self::FUSO));

        if ($convertida === false || $convertida->format('Y-m-d') !== $data) {
            return 'Informe uma data de nascimento válida.';
        }

        $hoje = ($this->hoje ?? new DateTimeImmutable('now', new DateTimeZone(self::FUSO)))->format('Y-m-d');

        if ($data > $hoje) {
            return 'A data de nascimento não pode estar no futuro.';
        }

        if ($data < self::DATA_MINIMA) {
            return 'A data de nascimento deve ser posterior a 01/01/1900.';
        }

        return null;
    }

    private function validarEmail(?string $email): ?string
    {
        if ($email === null) {
            return null;
        }

        if (mb_strlen($email) > self::EMAIL_MAXIMO) {
            return sprintf('O e-mail deve ter no máximo %d caracteres.', self::EMAIL_MAXIMO);
        }

        if (preg_match(self::PADRAO_EMAIL, $email) !== 1 || str_contains($email, '..')) {
            return 'Informe um e-mail válido.';
        }

        return null;
    }

    private function validarTelefone(?string $telefone): ?string
    {
        if ($telefone === null) {
            return null;
        }

        if (strlen($telefone) !== 10 && strlen($telefone) !== 11) {
            return 'O telefone deve ter DDD e 8 ou 9 dígitos.';
        }

        if (preg_match('/^[1-9][1-9]/', $telefone) !== 1) {
            return 'Informe um DDD válido.';
        }

        if (strlen($telefone) === 11 && $telefone[2] !== '9') {
            return 'O celular deve começar com 9 após o DDD.';
        }

        return null;
    }
}
