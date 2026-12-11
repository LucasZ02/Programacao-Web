import { cpfValido, somenteDigitos } from './cpf.js';
import { hojeIso } from './formatos.js';
import { aparar, comprimento, normalizar, validarCampos } from './texto.js';

const NOME_MINIMO = 3;
const NOME_MAXIMO = 120;
const RG_MINIMO = 4;
const RG_MAXIMO = 20;
const EMAIL_MAXIMO = 120;
const DATA_MINIMA = '1900-01-01';
const PADRAO_NOME = /^[\p{L}][\p{L} '.-]*$/u;
const PADRAO_RG = /^[A-Za-z0-9./\- ]+$/;
const PADRAO_DATA = /^\d{4}-\d{2}-\d{2}$/;
export const PADRAO_EMAIL = /^[A-Za-z0-9._%+-]+@[A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?(?:\.[A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?)*\.[A-Za-z]{2,}$/;

function validarNome(valor, rotulo) {
  if (valor === '') {
    return `O ${rotulo} é obrigatório.`;
  }

  if (comprimento(valor) < NOME_MINIMO) {
    return `O ${rotulo} deve ter no mínimo ${NOME_MINIMO} caracteres.`;
  }

  if (comprimento(valor) > NOME_MAXIMO) {
    return `O ${rotulo} deve ter no máximo ${NOME_MAXIMO} caracteres.`;
  }

  if (!PADRAO_NOME.test(valor)) {
    return `O ${rotulo} contém caracteres inválidos.`;
  }

  return null;
}

function validarCpf(valor) {
  const digitos = somenteDigitos(valor);

  if (digitos === '') {
    return 'O CPF é obrigatório.';
  }

  if (digitos.length !== 11) {
    return 'O CPF deve conter 11 dígitos.';
  }

  if (!cpfValido(digitos)) {
    return 'O CPF informado é inválido.';
  }

  return null;
}

function validarRg(valor) {
  if (valor === '') {
    return 'O RG é obrigatório.';
  }

  if (comprimento(valor) < RG_MINIMO || comprimento(valor) > RG_MAXIMO) {
    return `O RG deve ter entre ${RG_MINIMO} e ${RG_MAXIMO} caracteres.`;
  }

  if (!PADRAO_RG.test(valor)) {
    return 'O RG contém caracteres inválidos.';
  }

  return null;
}

function dataExiste(valor) {
  const [ano, mes, dia] = valor.split('-').map(Number);
  const data = new Date(Date.UTC(ano, mes - 1, dia));

  return data.getUTCFullYear() === ano && data.getUTCMonth() === mes - 1 && data.getUTCDate() === dia;
}

export function validarDataNascimento(valor, hoje = hojeIso()) {
  if (valor === '') {
    return null;
  }

  if (!PADRAO_DATA.test(valor) || !dataExiste(valor)) {
    return 'Informe uma data de nascimento válida.';
  }

  if (valor > hoje) {
    return 'A data de nascimento não pode estar no futuro.';
  }

  if (valor < DATA_MINIMA) {
    return 'A data de nascimento deve ser posterior a 01/01/1900.';
  }

  return null;
}

function validarEmail(valor) {
  if (valor === '') {
    return null;
  }

  if (comprimento(valor) > EMAIL_MAXIMO) {
    return `O e-mail deve ter no máximo ${EMAIL_MAXIMO} caracteres.`;
  }

  if (!PADRAO_EMAIL.test(valor) || valor.includes('..')) {
    return 'Informe um e-mail válido.';
  }

  return null;
}

function validarTelefone(valor) {
  if (valor === '') {
    return null;
  }

  const digitos = somenteDigitos(valor);

  if (digitos.length !== 10 && digitos.length !== 11) {
    return 'O telefone deve ter DDD e 8 ou 9 dígitos.';
  }

  if (!/^[1-9][1-9]/.test(digitos)) {
    return 'Informe um DDD válido.';
  }

  if (digitos.length === 11 && digitos[2] !== '9') {
    return 'O celular deve começar com 9 após o DDD.';
  }

  return null;
}

const VALIDADORES = {
  nome: (dados) => validarNome(normalizar(dados.nome), 'nome'),
  cpf: (dados) => validarCpf(dados.cpf),
  rg: (dados) => validarRg(aparar(dados.rg)),
  nome_genitora: (dados) => validarNome(normalizar(dados.nome_genitora), 'nome da genitora'),
  data_nascimento: (dados) => validarDataNascimento(aparar(dados.data_nascimento)),
  email: (dados) => validarEmail(aparar(dados.email).toLowerCase()),
  telefone: (dados) => validarTelefone(aparar(dados.telefone)),
};

export function validarCampoPessoa(campo, dados) {
  return VALIDADORES[campo]?.(dados) ?? null;
}

export function validarPessoa(dados) {
  return validarCampos(VALIDADORES, dados);
}
