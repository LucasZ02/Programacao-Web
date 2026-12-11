
export class FalhaDeTeste extends Error {
  constructor(mensagem) {
    super(mensagem);
    this.name = 'FalhaDeTeste';
  }
}

export function afirmar(descricao, condicao, detalhe = '') {
  if (condicao) {
    return;
  }

  throw new FalhaDeTeste(detalhe === '' ? descricao : `${descricao}\n    ${detalhe}`);
}

export function afirmarIgual(esperado, recebido, descricao) {
  const detalhe = `esperado ${serializar(esperado)}, recebido ${serializar(recebido)}`;

  afirmar(descricao, iguais(esperado, recebido), detalhe);
}

export function afirmarContem(trecho, texto, descricao) {
  afirmar(descricao, String(texto).includes(trecho), `não achei: ${trecho}`);
}

export async function capturar(acao) {
  try {
    await acao();
  } catch (erro) {
    return erro;
  }

  throw new FalhaDeTeste('esperava uma exceção e nada foi lançado');
}

function iguais(esperado, recebido) {
  return serializar(esperado) === serializar(recebido);
}

function serializar(valor) {
  if (valor === undefined) {
    return 'undefined';
  }

  return JSON.stringify(valor, (chave, conteudo) => {
    if (conteudo === null || typeof conteudo !== 'object' || Array.isArray(conteudo)) {
      return conteudo;
    }

    return Object.fromEntries(
      Object.entries(conteudo).sort(([a], [b]) => a.localeCompare(b)),
    );
  });
}
