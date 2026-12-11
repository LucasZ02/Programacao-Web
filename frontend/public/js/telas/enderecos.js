import { enderecosApi, pessoasApi } from '../api.js';
import { EVENTO_ENDERECOS_ALTERADOS, EVENTO_PESSOAS_ALTERADAS, emitir, escutar } from '../eventos.js';
import { validarCampoEndereco, validarEndereco } from '../validadorEndereco.js';
import * as ui from '../ui.js';
import { naoEncontrado, tratarErro } from './erros.js';

const LIMITE_SELETOR = 100;

let enviando = false;
let requisicaoAtual = 0;

const acoesDaTabela = {
  aoEditar: (id) => iniciarEdicao(id),
  aoRemover: (endereco) => excluirEndereco(endereco),
};

export async function carregarSeletorDePessoas() {
  const selecionada = ui.pessoaSelecionada();

  try {
    const { itens } = await pessoasApi.pesquisar({ ordem: 'nome', por_pagina: LIMITE_SELETOR });
    ui.preencherSeletorDePessoas(itens, selecionada);
  } catch (erro) {
    ui.preencherSeletorDePessoas([], null);
    tratarErro(erro, 'Não foi possível carregar a lista de pessoas.');
  }

  if (ui.pessoaSelecionada() !== selecionada) {
    ui.limparFormularioEndereco();
  }

  await carregarEnderecos();
}

export async function carregarEnderecos() {
  const pessoaId = ui.pessoaSelecionada();
  const requisicao = ++requisicaoAtual;

  if (pessoaId === null) {
    ui.renderizarEnderecos([], null, acoesDaTabela);
    return;
  }

  ui.exibirCarregandoEnderecos();

  try {
    const enderecos = await enderecosApi.daPessoa(pessoaId);

    if (requisicao === requisicaoAtual) {
      ui.renderizarEnderecos(enderecos, pessoaId, acoesDaTabela);
    }
  } catch (erro) {
    if (requisicao !== requisicaoAtual) {
      return;
    }

    ui.renderizarEnderecos([], pessoaId, acoesDaTabela);
    tratarErro(erro, 'Não foi possível carregar os endereços.');

    if (naoEncontrado(erro)) {
      await carregarSeletorDePessoas();
    }
  }
}

export async function abrirDaPessoa(pessoaId) {
  await carregarSeletorDePessoas();
  ui.selecionarPessoa(pessoaId);

  if (ui.pessoaSelecionada() !== pessoaId) {
    try {
      ui.garantirOpcaoDePessoa(await pessoasApi.buscar(pessoaId));
    } catch (erro) {
      tratarErro(erro, 'Não foi possível carregar a pessoa.');
    }
  }

  ui.limparFormularioEndereco();
  await carregarEnderecos();
}

async function iniciarEdicao(id) {
  try {
    ui.iniciarEdicaoEndereco(await enderecosApi.buscar(id));
  } catch (erro) {
    tratarErro(erro, 'Não foi possível carregar o endereço.');

    if (naoEncontrado(erro)) {
      await carregarEnderecos();
    }
  }
}

async function salvar(evento) {
  evento.preventDefault();

  if (enviando) {
    return;
  }

  const pessoaId = ui.pessoaSelecionada();
  const dados = ui.formularioEndereco.obter();
  const erros = validarEndereco(dados);

  if (pessoaId === null) {
    ui.mostrarErroPessoa('Selecione a pessoa dona do endereço.');
  }

  if (Object.keys(erros).length > 0) {
    ui.formularioEndereco.mostrarErros(erros);
  }

  if (pessoaId === null || Object.keys(erros).length > 0) {
    ui.exibirMensagem('Revise os campos destacados antes de enviar.', 'erro');
    return;
  }

  ui.formularioEndereco.limparErros();
  const id = ui.obterIdEnderecoEmEdicao();

  enviando = true;
  ui.definirEnvioEnderecoEmAndamento(true);

  try {
    if (id === null) {
      await enderecosApi.criar(pessoaId, dados);
      ui.exibirMensagem('Endereço cadastrado com sucesso.', 'sucesso');
    } else {
      await enderecosApi.atualizar(id, dados);
      ui.exibirMensagem('Endereço atualizado com sucesso.', 'sucesso');
    }

    ui.limparFormularioEndereco();
    emitir(EVENTO_ENDERECOS_ALTERADOS);
    await carregarEnderecos();
  } catch (erro) {
    tratarErro(erro, 'Não foi possível salvar o endereço.', ui.formularioEndereco.mostrarErros);

    if (naoEncontrado(erro)) {
      ui.limparFormularioEndereco();
      await carregarSeletorDePessoas();
    }
  } finally {
    enviando = false;
    ui.definirEnvioEnderecoEmAndamento(false);
  }
}

async function excluirEndereco(endereco) {
  const confirmado = await ui.confirmar(
    `Excluir o endereço "${endereco.logradouro}, ${endereco.numero}"? Esta ação não pode ser desfeita.`,
  );

  if (!confirmado) {
    return;
  }

  try {
    await enderecosApi.remover(endereco.id);

    if (ui.obterIdEnderecoEmEdicao() === endereco.id) {
      ui.limparFormularioEndereco();
    }

    ui.exibirMensagem('Endereço excluído com sucesso.', 'sucesso');
  } catch (erro) {
    tratarErro(erro, 'Não foi possível excluir o endereço.');
  }

  emitir(EVENTO_ENDERECOS_ALTERADOS);
  await carregarEnderecos();
}

export function iniciarTelaEnderecos() {
  ui.aoSubmeterEndereco(salvar);
  ui.aoCancelarEdicaoEndereco(() => {
    ui.limparFormularioEndereco();
    ui.exibirMensagem('Edição cancelada.', 'info');
  });
  ui.aoTrocarPessoa(() => {
    ui.limparFormularioEndereco();
    carregarEnderecos();
  });
  ui.formularioEndereco.configurar(validarCampoEndereco);

  escutar(EVENTO_PESSOAS_ALTERADAS, carregarSeletorDePessoas);

  return carregarSeletorDePessoas();
}
