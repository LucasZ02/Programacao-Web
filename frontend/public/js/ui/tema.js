import { elemento } from './dom.js';

const CHAVE = 'crud-pessoas:tema';

function temaAtual() {
  const definido = document.documentElement.dataset.tema;

  if (definido === 'claro' || definido === 'escuro') {
    return definido;
  }

  return window.matchMedia?.('(prefers-color-scheme: dark)').matches ? 'escuro' : 'claro';
}

function atualizarBotao(tema) {
  const botao = elemento('#botao-tema');
  const escuro = tema === 'escuro';

  botao.setAttribute('aria-pressed', String(escuro));
  botao.setAttribute('aria-label', escuro ? 'Ativar tema claro' : 'Ativar tema escuro');
  botao.querySelector('.botao-tema__texto').textContent = escuro ? 'Tema claro' : 'Tema escuro';
  botao.querySelector('.botao-tema__icone').textContent = escuro ? '☀' : '☾';
}

export function configurarTema() {
  atualizarBotao(temaAtual());

  elemento('#botao-tema').addEventListener('click', () => {
    const novo = temaAtual() === 'escuro' ? 'claro' : 'escuro';
    document.documentElement.dataset.tema = novo;
    atualizarBotao(novo);

    try {
      window.localStorage.setItem(CHAVE, novo);
    } catch {}
  });
}
