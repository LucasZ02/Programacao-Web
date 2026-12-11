<?php

declare(strict_types=1);

namespace App\Domain;

final class EnderecoValidator
{
    public const TIPOS = ['residencial', 'comercial', 'outro'];
    public const UFS = [
        'AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA',
        'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO',
    ];

    private const PADRAO_TEXTO = "/^[\p{L}\p{N}][\p{L}\p{N} ',.ºª°\/()-]*$/u";
    private const PADRAO_LOCAL = "/^[\p{L}][\p{L} '.-]*$/u";

    public function validar(array $dados): ValidationResult
    {
        $numero = mb_strtoupper(Texto::normalizarEspacos(Texto::de($dados, 'numero')));

        $normalizados = [
            'tipo' => mb_strtolower(Texto::de($dados, 'tipo')),
            'cep' => Texto::digitos(Texto::de($dados, 'cep')),
            'logradouro' => Texto::normalizarEspacos(Texto::de($dados, 'logradouro')),
            'numero' => in_array($numero, ['SN', 'S N', 'S/N', 'S-N'], true) ? 'S/N' : $numero,
            'complemento' => Texto::ouNulo(Texto::normalizarEspacos(Texto::de($dados, 'complemento'))),
            'bairro' => Texto::normalizarEspacos(Texto::de($dados, 'bairro')),
            'cidade' => Texto::normalizarEspacos(Texto::de($dados, 'cidade')),
            'uf' => mb_strtoupper(Texto::de($dados, 'uf')),
        ];

        $cepInformado = Texto::de($dados, 'cep');

        $erros = array_filter(
            [
                'tipo' => $this->validarTipo($normalizados['tipo']),
                'cep' => $this->validarCep($normalizados['cep'], $cepInformado),
                'logradouro' => $this->validarTexto($normalizados['logradouro'], 'O logradouro', 3, 120, self::PADRAO_TEXTO),
                'numero' => $this->validarNumero($normalizados['numero']),
                'complemento' => $normalizados['complemento'] === null
                    ? null
                    : $this->validarTexto($normalizados['complemento'], 'O complemento', 1, 60, self::PADRAO_TEXTO),
                'bairro' => $this->validarTexto($normalizados['bairro'], 'O bairro', 2, 80, self::PADRAO_TEXTO),
                'cidade' => $this->validarTexto($normalizados['cidade'], 'A cidade', 2, 80, self::PADRAO_LOCAL, true),
                'uf' => $this->validarUf($normalizados['uf']),
            ],
            static fn (?string $erro): bool => $erro !== null,
        );

        return new ValidationResult($normalizados, $erros);
    }

    private function validarTipo(string $tipo): ?string
    {
        if ($tipo === '') {
            return 'O tipo de endereço é obrigatório.';
        }

        return in_array($tipo, self::TIPOS, true) ? null : 'Selecione um tipo de endereço válido.';
    }

    private function validarCep(string $cep, string $informado): ?string
    {
        if ($informado === '') {
            return 'O CEP é obrigatório.';
        }

        if (preg_match('/^\d{5}-?\d{3}$/', $informado) !== 1 || strlen($cep) !== 8) {
            return 'O CEP deve ter 8 dígitos (00000-000).';
        }

        if ($cep === '00000000') {
            return 'O CEP informado é inválido.';
        }

        return null;
    }

    private function validarNumero(string $numero): ?string
    {
        if ($numero === '') {
            return 'O número é obrigatório. Use S/N quando não houver.';
        }

        if ($numero === 'S/N') {
            return null;
        }

        if (mb_strlen($numero) > 10 || preg_match('/^\d+[A-Z]?$/', $numero) !== 1) {
            return 'Informe apenas números (ex.: 123 ou 123A) ou S/N.';
        }

        return null;
    }

    private function validarUf(string $uf): ?string
    {
        if ($uf === '') {
            return 'A UF é obrigatória.';
        }

        return in_array($uf, self::UFS, true) ? null : 'Selecione uma UF válida.';
    }

    private function validarTexto(
        string $valor,
        string $rotulo,
        int $minimo,
        int $maximo,
        string $padrao,
        bool $feminino = false,
    ): ?string {
        if ($valor === '') {
            return sprintf('%s é %s.', $rotulo, $feminino ? 'obrigatória' : 'obrigatório');
        }

        if (mb_strlen($valor) < $minimo) {
            return sprintf('%s deve ter no mínimo %d caracteres.', $rotulo, $minimo);
        }

        if (mb_strlen($valor) > $maximo) {
            return sprintf('%s deve ter no máximo %d caracteres.', $rotulo, $maximo);
        }

        if (preg_match($padrao, $valor) !== 1) {
            return sprintf('%s contém caracteres inválidos.', $rotulo);
        }

        return null;
    }
}
