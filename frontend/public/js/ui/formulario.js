import { formatarCpf } from '../cpf.js';
import { formatarTelefone, hojeIso } from '../formatos.js';
import { aplicarMascara, criarControleDeCampos } from './campos.js';
import { elemento } from './dom.js';

const campos = criarControleDeCampos({
  nome: 'nome',
  cpf: 'cpf',
  rg: 'rg',
  nome_genitora: 'nome_genitora',
  data_nascimento: 'data_nascimento',
  email: 'email',
  telefone: 'telefone',
});

export function aplicarMascaraDeCpf(entrada) {
  aplicarMascara(entrada, formatarCpf);
}

export function obterDadosFormulario() {
  return campos.obter();
}

export function obterIdEmEdicao() {
  const valor = elemento('#pessoa-id').value;

  return valor === '' ? null : Number(valor);
}

export function limparFormulario() {
  elemento('#form-pessoa').reset();
  elemento('#pessoa-id').value = '';
  campos.limparErros();
  elemento('#titulo-formulario').textContent = 'Nova pessoa';
  elemento('#botao-salvar').textContent = 'Cadastrar';
  elemento('#botao-cancelar').hidden = true;
}

export function iniciarEdicao(pessoa) {
  elemento('#pessoa-id').value = String(pessoa.id);
  campos.preencher({
    ...pessoa,
    cpf: formatarCpf(pessoa.cpf),
    telefone: pessoa.telefone ? formatarTelefone(pessoa.telefone) : '',
  });
  campos.limparErros();

  elemento('#titulo-formulario').textContent = `Editar pessoa #${pessoa.id}`;
  elemento('#botao-salvar').textContent = 'Salvar alterações';
  elemento('#botao-cancelar').hidden = false;

  elemento('#form-pessoa').scrollIntoView({ behavior: 'smooth', block: 'start' });
  campos.entrada('nome').focus({ preventScroll: true });
}

export function mostrarErros(erros) {
  campos.mostrarErros(erros);
}

export function limparErros() {
  campos.limparErros();
}

export function aoSubmeter(handler) {
  elemento('#form-pessoa').addEventListener('submit', handler);
}

export function definirEnvioEmAndamento(emAndamento) {
  const botao = elemento('#botao-salvar');

  botao.disabled = emAndamento;
  botao.setAttribute('aria-busy', String(emAndamento));
}

export function aoCancelarEdicao(handler) {
  elemento('#botao-cancelar').addEventListener('click', handler);
}

export function configurarEventosDeFormulario(validarCampo) {
  elemento('#data_nascimento').max = hojeIso();
  campos.configurar({
    validarCampo,
    mascaras: { cpf: formatarCpf, telefone: formatarTelefone },
  });
}
