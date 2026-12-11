import { elemento } from './dom.js';

const DURACAO_PADRAO = 5000;
const DURACAO_ERRO = 8000;

let temporizadorMensagem = null;

export function exibirMensagem(texto, tipo = 'info') {
  const area = elemento('#mensagem');

  window.clearTimeout(temporizadorMensagem);
  area.textContent = texto;
  area.className = `mensagem mensagem--${tipo}`;
  area.setAttribute('role', tipo === 'erro' ? 'alert' : 'status');
  area.hidden = false;

  temporizadorMensagem = window.setTimeout(() => {
    area.hidden = true;
  }, tipo === 'erro' ? DURACAO_ERRO : DURACAO_PADRAO);
}
