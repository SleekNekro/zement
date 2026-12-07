/**
 * «Pídenos presupuesto» (productos sin precio todavía): reescribe el enlace al formulario de
 * contacto con el formato elegido, para que el cliente no tenga que volver a escribirlo. Sin
 * JavaScript, el enlace ya lleva el producto.
 */
(() => {
  const box = document.querySelector('[data-zm-quote]');
  const link = box?.querySelector('[data-zm-quote-link]');

  if (!box || !link) {
    return;
  }

  let quote;
  try {
    quote = JSON.parse(box.getAttribute('data-zm-quote'));
  } catch {
    return;
  }

  const selectedFormat = () => {
    const input = document.querySelector(
      '.product__variants input:checked, .product-variants input:checked',
    );
    if (input) {
      // La etiqueta lleva oculto el nombre del grupo («Gebinde - …»): solo el valor visible.
      const label = document.querySelector(`label[for="${input.id}"]`)?.cloneNode(true);
      label?.querySelectorAll('.visually-hidden, .sr-only').forEach((hidden) => hidden.remove());
      return label?.textContent.replace(/\s+/g, ' ').trim() || null;
    }
    const select = document.querySelector('.product__variants select, .product-variants select');
    return select ? (select.options[select.selectedIndex]?.textContent.trim() ?? null) : null;
  };

  const message = () => {
    const lines = [...quote.base];
    const format = selectedFormat();
    if (format) {
      lines.push(`${quote.labels.format}: ${format}`);
    }
    // Una sola línea con « | »: la redirección canónica de PrestaShop descarta los saltos de línea.
    return [...lines, quote.delivery].join(' | ');
  };

  const refresh = () => {
    const params = new URLSearchParams({ id_product: String(quote.productId), message: message() });
    link.href = `${quote.url}?${params.toString()}`;
  };

  document.addEventListener('change', refresh);
  window.prestashop?.on?.('updatedProduct', refresh);
  refresh();
})();
