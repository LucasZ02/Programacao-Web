import { pessoasApi } from '../api.js';
import { EVENTO_PESSOAS_ALTERADAS, emitir, escutar } from '../eventos.js';
import { validarCampoPessoa, validarPessoa } from '../validador.js';
import * as ui from '../ui.js';
import { naoEncontrado, tratarErro } from './erros.js';

const ATRASO_BUSCA = 300;

const estado = {
  busca: '',
  ordem: 'nome',
  direcao: 'asc',
  pagina: 1,
  porPagina: 10,
};

let enviando = false;
let temporizadorBusca = null;
let requisicaoAtual = 0;
let abrirEnderecos = () => {};

function parametros() {
  return {
    busca: estado.busca,
    ordem: estado.ordem,
    direcao: estado.direcao,
    pagina: estado.pagina,
    por_pagina: estado.porPagina,
  };
}

const acoesDaTabela = {
  aoEditar: (id) => iniciarEdicao(id),
  aoEnderecos: (id) => abrirEnderecos(id),
  aoRemover: (pessoa) => excluirPessoa(pessoa),
};

export async function carregarPessoas() {
  const requisicao = ++requisicaoAtual;
  ui.exibirCarregando();

  try {
    const { itens, meta } = await pessoasApi.pesquisar(parametros());

    if (requisicao !== requisicaoAtual) {
      return;
    }

    if (itens.length === 0 && meta.pagina > 1 && meta.total > 0) {
      estado.pagina = meta.total_paginas;
      await carregarPessoas();
      return;
    }

    ui.renderizarTabela(itens, acoesDaTabela, meta);
    ui.renderizarPaginacao(meta, irParaPagina);
    ui.marcarOrdenacao(estado.ordem, estado.direcao);
  } catch (erro) {
    if (requisicao !== requisicaoAtual) {
      return;
    }

    ui.renderizarTabela([], acoesDaTabela, { total: 0, busca: estado.busca });
    ui.renderizarPaginacao({ pagina: 1, total_paginas: 1, total: 0, por_pagina: estado.porPagina }, irParaPagina);
    tratarErro(erro, 'Não foi possível carregar os cadastros.');
  }
}

function irParaPagina(pagina) {
  estado.pagina = pagina;
  carregarPessoas();
}

function ordenarPor(coluna) {
  estado.direcao = estado.ordem === coluna && estado.direcao === 'asc' ? 'desc' : 'asc';
  estado.ordem = coluna;
  estado.pagina = 1;
  carregarPessoas();
}

function buscar(texto) {
  window.clearTimeout(temporizadorBusca);
  temporizadorBusca = window.setTimeout(() => {
    estado.busca = texto.trim();
    estado.pagina = 1;
    carregarPessoas();
  }, ATRASO_BUSCA);
}

async function iniciarEdicao(id) {
  try {
    const pessoa = await pessoasApi.buscar(id);
    ui.iniciarEdicao(pessoa);
    ui.exibirMensagem(`Editando o cadastro de ${pessoa.nome}.`, 'info');
  } catch (erro) {
    tratarErro(erro, 'Não foi possível carregar o cadastro.');

    if (naoEncontrado(erro)) {
      await carregarPessoas();
    }
  }
}

async function salvar(evento) {
  evento.preventDefault();

  if (enviando) {
    return;
  }

  const dados = ui.obterDadosFormulario();
  const erros = validarPessoa(dados);

  if (Object.keys(erros).length > 0) {
    ui.mostrarErros(erros);
    ui.exibirMensagem('Revise os campos destacados antes de enviar.', 'erro');
    return;
  }

  ui.limparErros();
  const id = ui.obterIdEmEdicao();

  enviando = true;
  ui.definirEnvioEmAndamento(true);

  try {
    if (id === null) {
      await pessoasApi.criar(dados);
      ui.exibirMensagem('Pessoa cadastrada com sucesso.', 'sucesso');
    } else {
      await pessoasApi.atualizar(id, dados);
      ui.exibirMensagem('Cadastro atualizado com sucesso.', 'sucesso');
    }

    ui.limparFormulario();
    emitir(EVENTO_PESSOAS_ALTERADAS);
  } catch (erro) {
    tratarErro(erro, 'Não foi possível salvar o cadastro.', ui.mostrarErros);

    if (naoEncontrado(erro) && id !== null) {
      ui.limparFormulario();
      emitir(EVENTO_PESSOAS_ALTERADAS);
    }
  } finally {
    enviando = false;
    ui.definirEnvioEmAndamento(false);
  }
}

async function excluirPessoa(pessoa) {
  const confirmado = await ui.confirmar(
    `Excluir o cadastro de "${pessoa.nome}"? Os endereços vinculados também serão excluídos. Esta ação não pode ser desfeita.`,
  );

  if (!confirmado) {
    return;
  }

  try {
    await pessoasApi.remover(pessoa.id);

    if (ui.obterIdEmEdicao() === pessoa.id) {
      ui.limparFormulario();
    }

    ui.exibirMensagem('Cadastro excluído com sucesso.', 'sucesso');
  } catch (erro) {
    tratarErro(erro, 'Não foi possível excluir o cadastro.');
  }

  emitir(EVENTO_PESSOAS_ALTERADAS, { removida: pessoa.id });
}

async function exportar() {
  const botao = document.querySelector('#botao-exportar');
  botao.disabled = true;

  try {
    const arquivo = await pessoasApi.exportar({ busca: estado.busca, ordem: estado.ordem, direcao: estado.direcao });
    const url = URL.createObjectURL(arquivo);
    const link = document.createElement('a');
    link.href = url;
    link.download = `pessoas-${new Date().toISOString().slice(0, 10)}.csv`;
    document.body.append(link);
    link.click();
    link.remove();
    window.setTimeout(() => URL.revokeObjectURL(url), 1000);
    ui.exibirMensagem('Planilha exportada com sucesso.', 'sucesso');
  } catch (erro) {
    tratarErro(erro, 'Não foi possível exportar a planilha.');
  } finally {
    botao.disabled = false;
  }
}

export function iniciarTelaPessoas({ aoAbrirEnderecos }) {
  abrirEnderecos = aoAbrirEnderecos;

  ui.aoSubmeter(salvar);
  ui.aoCancelarEdicao(() => {
    ui.limparFormulario();
    ui.exibirMensagem('Edição cancelada.', 'info');
  });
  ui.configurarEventosDeFormulario(validarCampoPessoa);
  ui.configurarOrdenacao(ordenarPor);

  document.querySelector('#busca').addEventListener('input', (evento) => buscar(evento.target.value));
  document.querySelector('#por-pagina').addEventListener('change', (evento) => {
    estado.porPagina = Number(evento.target.value);
    estado.pagina = 1;
    carregarPessoas();
  });
  document.querySelector('#botao-exportar').addEventListener('click', exportar);

  escutar(EVENTO_PESSOAS_ALTERADAS, carregarPessoas);

  return carregarPessoas();
}
