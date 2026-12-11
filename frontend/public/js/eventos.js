export const EVENTO_PESSOAS_ALTERADAS = 'crud:pessoas-alteradas';
export const EVENTO_ENDERECOS_ALTERADOS = 'crud:enderecos-alterados';

export function emitir(nome, detalhe = {}) {
  document.dispatchEvent(new CustomEvent(nome, { detail: detalhe }));
}

export function escutar(nome, handler) {
  document.addEventListener(nome, (evento) => handler(evento.detail));
}
