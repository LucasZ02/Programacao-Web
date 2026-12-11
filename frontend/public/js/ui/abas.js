export function configurarAbas(aoTrocar) {
  const abas = [...document.querySelectorAll('[role="tab"]')];

  function ativar(aba, focar = false) {
    abas.forEach((item) => {
      const ativa = item === aba;
      item.setAttribute('aria-selected', String(ativa));
      item.tabIndex = ativa ? 0 : -1;
      document.getElementById(item.getAttribute('aria-controls')).hidden = !ativa;
    });

    if (focar) {
      aba.focus();
    }

    aoTrocar?.(aba.dataset.aba);
  }

  abas.forEach((aba, indice) => {
    aba.addEventListener('click', () => ativar(aba));
    aba.addEventListener('keydown', (evento) => {
      const passos = { ArrowRight: 1, ArrowLeft: -1 };

      if (passos[evento.key]) {
        evento.preventDefault();
        ativar(abas[(indice + passos[evento.key] + abas.length) % abas.length], true);
      }
    });
  });

  return {
    abrir: (nome) => {
      const aba = abas.find((item) => item.dataset.aba === nome);

      if (aba) {
        ativar(aba);
      }
    },
  };
}
