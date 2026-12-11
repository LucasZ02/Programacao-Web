import { somenteDigitos } from '../cpf.js';
import { elemento } from './dom.js';

export function aplicarMascara(entrada, formatador) {
  const posicaoAnterior = entrada.selectionStart ?? entrada.value.length;
  const digitosAntesDoCursor = somenteDigitos(entrada.value.slice(0, posicaoAnterior)).length;
  const formatado = formatador(entrada.value);

  if (formatado === entrada.value) {
    return;
  }

  entrada.value = formatado;

  const novaPosicao = posicaoAposDigitos(formatado, digitosAntesDoCursor);
  entrada.setSelectionRange(novaPosicao, novaPosicao);
}

function posicaoAposDigitos(texto, quantidade) {
  if (quantidade === 0) {
    return 0;
  }

  let contados = 0;

  for (let indice = 0; indice < texto.length; indice += 1) {
    if (/\d/.test(texto[indice])) {
      contados += 1;

      if (contados === quantidade) {
        return indice + 1;
      }
    }
  }

  return texto.length;
}

export function criarControleDeCampos(mapa) {
  const entrada = (campo) => elemento(`#${mapa[campo]}`);
  const textoDeErro = (campo) => document.querySelector(`[data-erro-de="${mapa[campo]}"]`);

  function marcarErro(campo, mensagem) {
    const alvo = entrada(campo);
    const texto = textoDeErro(campo);

    alvo?.classList.add('campo-invalido');
    alvo?.setAttribute('aria-invalid', 'true');

    if (texto) {
      texto.textContent = mensagem;
      texto.hidden = false;
    }
  }

  function limparErro(campo) {
    const alvo = entrada(campo);
    const texto = textoDeErro(campo);

    alvo?.classList.remove('campo-invalido');
    alvo?.removeAttribute('aria-invalid');

    if (texto) {
      texto.textContent = '';
      texto.hidden = true;
    }
  }

  function limparErros() {
    Object.keys(mapa).forEach(limparErro);
  }

  function obter() {
    return Object.fromEntries(Object.keys(mapa).map((campo) => [campo, entrada(campo)?.value ?? '']));
  }

  function preencher(dados) {
    Object.keys(mapa).forEach((campo) => {
      const alvo = entrada(campo);

      if (alvo) {
        alvo.value = dados[campo] ?? '';
      }
    });
  }

  function mostrarErros(erros) {
    limparErros();
    let primeiro = null;

    Object.entries(erros).forEach(([campo, mensagem]) => {
      if (!Object.hasOwn(mapa, campo)) {
        return;
      }

      marcarErro(campo, mensagem);
      primeiro ??= entrada(campo);
    });

    primeiro?.focus();
  }

  function configurar({ validarCampo, mascaras = {} } = {}) {
    Object.keys(mapa).forEach((campo) => {
      const alvo = entrada(campo);

      if (!alvo) {
        return;
      }

      if (mascaras[campo]) {
        alvo.addEventListener('input', () => aplicarMascara(alvo, mascaras[campo]));
      }

      alvo.addEventListener(alvo.tagName === 'SELECT' ? 'change' : 'input', () => limparErro(campo));

      if (typeof validarCampo === 'function') {
        alvo.addEventListener('blur', () => {
          if (alvo.value.trim() === '') {
            return;
          }

          const mensagem = validarCampo(campo, obter());

          if (mensagem) {
            marcarErro(campo, mensagem);
          }
        });
      }
    });
  }

  return { obter, preencher, mostrarErros, limparErros, configurar, entrada };
}
