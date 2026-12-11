import { elemento } from './dom.js';

const INDICADORES = {
  total_pessoas: '#indicador-pessoas',
  cadastros_mes: '#indicador-mes',
  total_enderecos: '#indicador-enderecos',
  pessoas_sem_endereco: '#indicador-sem-endereco',
};

export function renderizarPainel(resumo) {
  Object.entries(INDICADORES).forEach(([chave, seletor]) => {
    elemento(seletor).textContent = resumo ? String(resumo[chave] ?? 0) : '—';
  });
}
