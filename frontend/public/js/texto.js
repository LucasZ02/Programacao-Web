export function aparar(valor) {
  return String(valor ?? '').replace(/^[\s\uFEFF]+|[\s\uFEFF]+$/gu, '');
}

export function normalizar(valor) {
  return aparar(valor).replace(/\s+/gu, ' ');
}

export function comprimento(valor) {
  return [...valor].length;
}

export function validarCampos(validadores, dados) {
  const erros = {};

  Object.keys(validadores).forEach((campo) => {
    const mensagem = validadores[campo](dados);

    if (mensagem !== null) {
      erros[campo] = mensagem;
    }
  });

  return erros;
}
