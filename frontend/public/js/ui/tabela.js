import { formatarCpf } from '../cpf.js';
import { formatarData, formatarDataHora, formatarTelefone } from '../formatos.js';
import { criarBotao, criarCelula, criarCelulaAcoes, linhaDeAviso } from './componentes.js';
import { elemento } from './dom.js';

const TOTAL_COLUNAS = 9;

export function exibirCarregando() {
  linhaDeAviso(elemento('#corpo-tabela'), TOTAL_COLUNAS, 'Carregando cadastros...');
  elemento('#estado-vazio').hidden = true;
}

export function renderizarTabela(pessoas, acoes, meta = { total: pessoas.length, busca: '' }) {
  elemento('#corpo-tabela').replaceChildren(...pessoas.map((pessoa) => criarLinha(pessoa, acoes)));

  const vazio = elemento('#estado-vazio');
  vazio.hidden = pessoas.length > 0;
  vazio.textContent = meta.busca
    ? `Nenhum cadastro encontrado para "${meta.busca}".`
    : 'Nenhuma pessoa cadastrada ainda. Use o formulário acima para começar.';

  elemento('#contador').textContent = meta.total === 1 ? '1 pessoa' : `${meta.total} pessoas`;
}

export function renderizarPaginacao(meta, aoMudarPagina) {
  const area = elemento('#paginacao');
  const { pagina, total_paginas: totalPaginas, total, por_pagina: porPagina } = meta;

  area.hidden = total === 0;
  elemento('#paginacao-info').textContent = total === 0
    ? ''
    : `Exibindo ${(pagina - 1) * porPagina + 1}–${Math.min(pagina * porPagina, total)} de ${total} · Página ${pagina} de ${totalPaginas}`;

  const anterior = elemento('#pagina-anterior');
  const proxima = elemento('#pagina-proxima');
  anterior.disabled = pagina <= 1;
  proxima.disabled = pagina >= totalPaginas;
  anterior.onclick = () => aoMudarPagina(pagina - 1);
  proxima.onclick = () => aoMudarPagina(pagina + 1);
}

export function configurarOrdenacao(aoOrdenar) {
  document.querySelectorAll('[data-ordem]').forEach((botao) => {
    botao.addEventListener('click', () => aoOrdenar(botao.dataset.ordem));
  });
}

export function marcarOrdenacao(ordem, direcao) {
  document.querySelectorAll('[data-ordem]').forEach((botao) => {
    const ativo = botao.dataset.ordem === ordem;
    const cabecalho = botao.closest('th');

    botao.classList.toggle('ordenacao--ativa', ativo);
    botao.dataset.direcao = ativo ? direcao : '';
    cabecalho?.setAttribute('aria-sort', ativo ? (direcao === 'asc' ? 'ascending' : 'descending') : 'none');
  });
}

function criarCelulaNome(pessoa) {
  const bloco = document.createElement('div');
  const nome = document.createElement('span');
  nome.className = 'celula-destaque';
  nome.textContent = pessoa.nome;
  bloco.append(nome);

  if (pessoa.email) {
    const email = document.createElement('span');
    email.className = 'celula-secundaria';
    email.textContent = pessoa.email;
    bloco.append(email);
  }

  return criarCelula(bloco, 'Nome');
}

function criarLinha(pessoa, { aoEditar, aoEnderecos, aoRemover }) {
  const linha = document.createElement('tr');

  linha.append(
    criarCelulaNome(pessoa),
    criarCelula(formatarCpf(pessoa.cpf), 'CPF', 'celula-mono'),
    criarCelula(pessoa.rg, 'RG', 'celula-mono'),
    criarCelula(pessoa.nome_genitora, 'Nome da genitora'),
    criarCelula(formatarData(pessoa.data_nascimento), 'Nascimento', 'celula-mono'),
    criarCelula(pessoa.telefone ? formatarTelefone(pessoa.telefone) : '', 'Telefone', 'celula-mono'),
    criarCelula(formatarDataHora(pessoa.criado_em), 'Cadastro', 'celula-mono celula-data'),
    criarCelula(formatarDataHora(pessoa.atualizado_em), 'Atualização', 'celula-mono celula-data'),
    criarCelulaAcoes([
      criarBotao('Editar', `Editar ${pessoa.nome}`, 'botao-acao', () => aoEditar(pessoa.id)),
      criarBotao('Endereços', `Endereços de ${pessoa.nome}`, 'botao-acao', () => aoEnderecos(pessoa.id)),
      criarBotao('Excluir', `Excluir ${pessoa.nome}`, 'botao-acao botao-acao--perigo', () => aoRemover(pessoa)),
    ]),
  );

  return linha;
}
