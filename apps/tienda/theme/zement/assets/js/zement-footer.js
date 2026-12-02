/**
 * Desplegables del pie («Tu cuenta» y «Zement», <details class="zm-foot__col">): se abre uno cada
 * vez y se cierran al pulsar fuera o con Escape (el foco vuelve al título). Sin JavaScript se abren
 * y se cierran con su título.
 */
(() => {
  const columns = [...document.querySelectorAll('.zm-foot__col')];

  if (!columns.length) {
    return;
  }

  for (const column of columns) {
    column.addEventListener('toggle', () => {
      if (column.open) {
        for (const other of columns) {
          if (other !== column) {
            other.open = false;
          }
        }
      }
    });
    column.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && column.open) {
        column.open = false;
        column.querySelector('summary')?.focus();
      }
    });
  }

  document.addEventListener('click', (event) => {
    for (const column of columns) {
      if (column.open && !column.contains(event.target)) {
        column.open = false;
      }
    }
  });
})();
