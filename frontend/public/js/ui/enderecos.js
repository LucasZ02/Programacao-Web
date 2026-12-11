import { formatarCep } from '../formatos.js';
import { TIPOS_ENDERECO } from '../validadorEndereco.js';
import { criarControleDeCampos } from './campos.js';
import { criarBotao, criarCelula, criarCelulaAcoes, linhaDeAviso } from './componentes.js';
import { elemento } from './dom.js';

const TOTAL_COLUNAS = 5;

const campos = criarControleDeCampos({
  tipo: 'endereco-tipo',
  cep: 'endereco-cep',
  logradouro: 'endereco-logradouro',
  numero: 'endereco-numero',
  complemento: 'endereco-complemento',
  bairro: 'endereco-bairro',
  cidade: 'endereco-cidade',
  uf: 'endereco-uf',
});

const seletorPessoa = criarControleDeCampos({ pessoa: 'endereco-pessoa' });

export const formularioEndereco = {
  obter: () => campos.obter(),
  mostrarErros: (erros) => campos.mostrarErros(erros),
  limparErros: () => campos.limparErros(),
  configurar: (validarCampo) => campos.configurar({ validarCampo, mascaras: { cep: formatarCep } }),
};

export function pessoaSelecionada() {
  const valor = elemento('#endereco-pessoa').value;

  return valor === '' ? null : Number(valor);
}

export function mostrarErroPessoa(mensagem) {
  seletorPessoa.mostrarErros({ pessoa: mensagem });
}

export function preencherSeletorDePessoas(pessoas, selecionada) {
  const seletor = elemento('#endereco-pessoa');
  const opcaoVazia = new Option('Selecione uma pessoa', '');
  const opcoes = pessoas.map((pessoa) => new Option(`${pessoa.nome} — CPF final ${pessoa.cpf.slice(-4)}`, String(pessoa.id)));

  seletor.replaceChildren(opcaoVazia, ...opcoes);
  seletor.value = selecionada !== null && pessoas.some((pessoa) => pessoa.id === selecionada) ? String(selecionada) : '';
  seletorPessoa.limparErros();
}

export function garantirOpcaoDePessoa(pessoa) {
  const seletor = elemento('#endereco-pessoa');

  if (![...seletor.options].some((opcao) => opcao.value === String(pessoa.id))) {
    seletor.append(new Option(`${pessoa.nome} — CPF final ${pessoa.cpf.slice(-4)}`, String(pessoa.id)));
  }

  seletor.value = String(pessoa.id);
}

export function aoTrocarPessoa(handler) {
  elemento('#endereco-pessoa').addEventListener('change', () => {
    seletorPessoa.limparErros();
    handler(pessoaSelecionada());
  });
}

export function selecionarPessoa(id) {
  elemento('#endereco-pessoa').value = id === null ? '' : String(id);
}

export function obterIdEnderecoEmEdicao() {
  const valor = elemento('#endereco-id').value;

  return valor === '' ? null : Number(valor);
}

export function limparFormularioEndereco() {
  const pessoa = elemento('#endereco-pessoa').value;
  elemento('#form-endereco').reset();
  elemento('#endereco-pessoa').value = pessoa;
  elemento('#endereco-id').value = '';
  campos.limparErros();
  elemento('#titulo-endereco').textContent = 'Novo endereço';
  elemento('#botao-salvar-endereco').textContent = 'Cadastrar endereço';
  elemento('#botao-cancelar-endereco').hidden = true;
  elemento('#endereco-pessoa').disabled = false;
}

export function iniciarEdicaoEndereco(endereco) {
  limparFormularioEndereco();
  elemento('#endereco-id').value = String(endereco.id);
  campos.preencher({ ...endereco, cep: formatarCep(endereco.cep) });
  elemento('#titulo-endereco').textContent = `Editar endereço #${endereco.id}`;
  elemento('#botao-salvar-endereco').textContent = 'Salvar alterações';
  elemento('#botao-cancelar-endereco').hidden = false;
  elemento('#endereco-pessoa').disabled = true;
  elemento('#form-endereco').scrollIntoView({ behavior: 'smooth', block: 'start' });
  campos.entrada('cep').focus({ preventScroll: true });
}

export function definirEnvioEnderecoEmAndamento(emAndamento) {
  const botao = elemento('#botao-salvar-endereco');

  botao.disabled = emAndamento;
  botao.setAttribute('aria-busy', String(emAndamento));
}

export function aoSubmeterEndereco(handler) {
  elemento('#form-endereco').addEventListener('submit', handler);
}

export function aoCancelarEdicaoEndereco(handler) {
  elemento('#botao-cancelar-endereco').addEventListener('click', handler);
}

export function exibirCarregandoEnderecos() {
  linhaDeAviso(elemento('#corpo-enderecos'), TOTAL_COLUNAS, 'Carregando endereços...');
  elemento('#enderecos-vazio').hidden = true;
}

export function renderizarEnderecos(enderecos, pessoaId, acoes) {
  const corpo = elemento('#corpo-enderecos');
  const vazio = elemento('#enderecos-vazio');

  corpo.replaceChildren(...enderecos.map((endereco) => criarLinha(endereco, acoes)));
  vazio.hidden = enderecos.length > 0;
  vazio.textContent = pessoaId === null
    ? 'Selecione uma pessoa para ver e cadastrar endereços.'
    : 'Esta pessoa ainda não tem endereços cadastrados.';
  elemento('#contador-enderecos').textContent = pessoaId === null
    ? ''
    : `${enderecos.length} ${enderecos.length === 1 ? 'endereço' : 'endereços'}`;
}

function descreverLogradouro(endereco) {
  const partes = [`${endereco.logradouro}, ${endereco.numero}`];

  if (endereco.complemento) {
    partes.push(endereco.complemento);
  }

  return `${partes.join(' — ')} · ${endereco.bairro}`;
}

function criarLinha(endereco, { aoEditar, aoRemover }) {
  const linha = document.createElement('tr');
  const etiqueta = document.createElement('span');
  etiqueta.className = `etiqueta etiqueta--${endereco.tipo}`;
  etiqueta.textContent = TIPOS_ENDERECO[endereco.tipo] ?? endereco.tipo;

  linha.append(
    criarCelula(etiqueta, 'Tipo'),
    criarCelula(descreverLogradouro(endereco), 'Endereço'),
    criarCelula(`${endereco.cidade}/${endereco.uf}`, 'Cidade/UF'),
    criarCelula(formatarCep(endereco.cep), 'CEP', 'celula-mono'),
    criarCelulaAcoes([
      criarBotao('Editar', `Editar endereço ${endereco.logradouro}`, 'botao-acao', () => aoEditar(endereco.id)),
      criarBotao('Excluir', `Excluir endereço ${endereco.logradouro}`, 'botao-acao botao-acao--perigo', () => aoRemover(endereco)),
    ]),
  );

  return linha;
}
