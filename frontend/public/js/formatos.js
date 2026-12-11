import { somenteDigitos } from './cpf.js';

export function formatarTelefone(valor) {
  const digitos = somenteDigitos(valor).slice(0, 11);

  if (digitos.length <= 2) {
    return digitos.length === 0 ? '' : `(${digitos}`;
  }

  const ddd = digitos.slice(0, 2);
  const numero = digitos.slice(2);
  const meio = numero.length > 8 ? 5 : 4;

  if (numero.length <= meio) {
    return `(${ddd}) ${numero}`;
  }

  return `(${ddd}) ${numero.slice(0, meio)}-${numero.slice(meio)}`;
}

export function formatarCep(valor) {
  const digitos = somenteDigitos(valor).slice(0, 8);

  return digitos.length > 5 ? `${digitos.slice(0, 5)}-${digitos.slice(5)}` : digitos;
}

export function formatarData(iso) {
  if (!iso) {
    return '';
  }

  const [ano, mes, dia] = String(iso).split('-');

  return dia && mes && ano ? `${dia}/${mes}/${ano}` : String(iso);
}

export function formatarDataHora(iso) {
  if (!iso) {
    return '';
  }

  const data = new Date(iso);

  if (Number.isNaN(data.getTime())) {
    return String(iso);
  }

  return data.toLocaleString('pt-BR', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
}

export function hojeIso(agora = new Date()) {
  const ano = agora.getFullYear();
  const mes = String(agora.getMonth() + 1).padStart(2, '0');
  const dia = String(agora.getDate()).padStart(2, '0');

  return `${ano}-${mes}-${dia}`;
}
