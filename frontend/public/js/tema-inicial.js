(function aplicarTemaSalvo() {
  try {
    var tema = window.localStorage.getItem('crud-pessoas:tema');

    if (tema === 'claro' || tema === 'escuro') {
      document.documentElement.dataset.tema = tema;
    }
  } catch (erro) {}
}());
