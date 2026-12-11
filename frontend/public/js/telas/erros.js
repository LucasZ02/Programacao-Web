import { ApiError } from '../api.js';
import * as ui from '../ui.js';

export function tratarErro(erro, mensagemPadrao, mostrarErros = () => {}) {
  if (erro instanceof ApiError) {
    mostrarErros(erro.fields);
    ui.exibirMensagem(erro.message, 'erro');
    return;
  }

  console.error(erro);
  ui.exibirMensagem(mensagemPadrao, 'erro');
}

export function naoEncontrado(erro) {
  return erro instanceof ApiError && erro.status === 404;
}
