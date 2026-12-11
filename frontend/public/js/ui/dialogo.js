import { elemento } from './dom.js';

export function confirmar(texto) {
  const dialogo = elemento('#dialogo-confirmacao');

  if (!dialogo || typeof dialogo.showModal !== 'function') {
    return Promise.resolve(window.confirm(texto));
  }

  elemento('#dialogo-texto').textContent = texto;
  dialogo.returnValue = '';

  return new Promise((resolver) => {
    dialogo.addEventListener('close', () => {
      resolver(dialogo.returnValue === 'confirmar');
    }, { once: true });

    dialogo.showModal();
    dialogo.querySelector('button[value="cancelar"]')?.focus();
  });
}
