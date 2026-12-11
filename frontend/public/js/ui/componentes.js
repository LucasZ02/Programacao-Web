export function criarCelula(conteudo, rotulo, classe = '') {
  const celula = document.createElement('td');

  if (conteudo instanceof Node) {
    celula.append(conteudo);
  } else {
    celula.textContent = conteudo === null || conteudo === undefined || conteudo === '' ? '—' : String(conteudo);
  }

  if (rotulo) {
    celula.dataset.rotulo = rotulo;
  }

  if (classe !== '') {
    celula.className = classe;
  }

  return celula;
}

export function criarBotao(texto, rotuloAcessivel, classe, aoClicar) {
  const botao = document.createElement('button');
  botao.type = 'button';
  botao.className = classe;
  botao.textContent = texto;
  botao.setAttribute('aria-label', rotuloAcessivel);
  botao.addEventListener('click', aoClicar);

  return botao;
}

export function criarCelulaAcoes(botoes) {
  const celula = document.createElement('td');
  const grupo = document.createElement('div');
  grupo.className = 'grupo-acoes';
  grupo.append(...botoes);
  celula.append(grupo);

  return celula;
}

export function linhaDeAviso(corpo, colunas, texto) {
  const linha = document.createElement('tr');
  const celula = document.createElement('td');
  celula.colSpan = colunas;
  celula.className = 'tabela-carregando';
  celula.textContent = texto;
  linha.append(celula);
  corpo.replaceChildren(linha);
}
