import { estatisticasApi } from './api.js';
import { EVENTO_ENDERECOS_ALTERADOS, EVENTO_PESSOAS_ALTERADAS, escutar } from './eventos.js';
import { abrirDaPessoa, iniciarTelaEnderecos } from './telas/enderecos.js';
import { iniciarTelaPessoas } from './telas/pessoas.js';
import * as ui from './ui.js';

async function atualizarPainel() {
  try {
    ui.renderizarPainel(await estatisticasApi.resumo());
  } catch {
    ui.renderizarPainel(null);
  }
}

function iniciar() {
  ui.configurarTema();

  const abas = ui.configurarAbas();

  iniciarTelaPessoas({
    aoAbrirEnderecos: async (pessoaId) => {
      abas.abrir('enderecos');
      await abrirDaPessoa(pessoaId);
    },
  });
  iniciarTelaEnderecos();

  escutar(EVENTO_PESSOAS_ALTERADAS, atualizarPainel);
  escutar(EVENTO_ENDERECOS_ALTERADOS, atualizarPainel);
  atualizarPainel();
}

iniciar();
