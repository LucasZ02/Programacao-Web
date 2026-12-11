import { somenteDigitos } from './cpf.js';
import { aparar, comprimento, normalizar, validarCampos } from './texto.js';

export const TIPOS_ENDERECO = {
  residencial: 'Residencial',
  comercial: 'Comercial',
  outro: 'Outro',
};

export const UFS = [
  'AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA',
  'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO',
];

const PADRAO_TEXTO = /^[\p{L}\p{N}][\p{L}\p{N} ',.ºª°/()-]*$/u;
const PADRAO_LOCAL = /^[\p{L}][\p{L} '.-]*$/u;
const SEM_NUMERO = ['SN', 'S N', 'S/N', 'S-N'];

function validarTexto(valor, rotulo, minimo, maximo, padrao, feminino = false) {
  if (valor === '') {
    return `${rotulo} é ${feminino ? 'obrigatória' : 'obrigatório'}.`;
  }

  if (comprimento(valor) < minimo) {
    return `${rotulo} deve ter no mínimo ${minimo} caracteres.`;
  }

  if (comprimento(valor) > maximo) {
    return `${rotulo} deve ter no máximo ${maximo} caracteres.`;
  }

  if (!padrao.test(valor)) {
    return `${rotulo} contém caracteres inválidos.`;
  }

  return null;
}

function validarCep(valor) {
  const informado = aparar(valor);

  if (informado === '') {
    return 'O CEP é obrigatório.';
  }

  if (!/^\d{5}-?\d{3}$/.test(informado)) {
    return 'O CEP deve ter 8 dígitos (00000-000).';
  }

  if (somenteDigitos(informado) === '00000000') {
    return 'O CEP informado é inválido.';
  }

  return null;
}

function validarNumero(valor) {
  const numero = normalizar(valor).toUpperCase();

  if (numero === '') {
    return 'O número é obrigatório. Use S/N quando não houver.';
  }

  if (SEM_NUMERO.includes(numero)) {
    return null;
  }

  if (comprimento(numero) > 10 || !/^\d+[A-Z]?$/.test(numero)) {
    return 'Informe apenas números (ex.: 123 ou 123A) ou S/N.';
  }

  return null;
}

const VALIDADORES = {
  tipo: (dados) => {
    const tipo = aparar(dados.tipo).toLowerCase();

    if (tipo === '') {
      return 'O tipo de endereço é obrigatório.';
    }

    return Object.hasOwn(TIPOS_ENDERECO, tipo) ? null : 'Selecione um tipo de endereço válido.';
  },
  cep: (dados) => validarCep(dados.cep),
  logradouro: (dados) => validarTexto(normalizar(dados.logradouro), 'O logradouro', 3, 120, PADRAO_TEXTO),
  numero: (dados) => validarNumero(dados.numero),
  complemento: (dados) => {
    const complemento = normalizar(dados.complemento);

    return complemento === '' ? null : validarTexto(complemento, 'O complemento', 1, 60, PADRAO_TEXTO);
  },
  bairro: (dados) => validarTexto(normalizar(dados.bairro), 'O bairro', 2, 80, PADRAO_TEXTO),
  cidade: (dados) => validarTexto(normalizar(dados.cidade), 'A cidade', 2, 80, PADRAO_LOCAL, true),
  uf: (dados) => {
    const uf = aparar(dados.uf).toUpperCase();

    if (uf === '') {
      return 'A UF é obrigatória.';
    }

    return UFS.includes(uf) ? null : 'Selecione uma UF válida.';
  },
};

export function validarCampoEndereco(campo, dados) {
  return VALIDADORES[campo]?.(dados) ?? null;
}

export function validarEndereco(dados) {
  return validarCampos(VALIDADORES, dados);
}
