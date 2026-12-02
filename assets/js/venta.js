/* =========================================================
   venta.js — Carga de una venta nueva
   Calcula subtotales y total al instante, avisa si se pide más
   de lo que hay en stock y permite sumar o quitar renglones.
   El servidor vuelve a controlar todo al confirmar.
   ========================================================= */
'use strict';

const formVenta = document.getElementById('formVenta');
const contenedor = document.getElementById('renglones');
const pesos = (n) => `$ ${n.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

const recalcular = () => {
  let total = 0;
  let unidades = 0;
  let productos = 0;
  const pedidos = {};                                       // une renglones con el mismo producto para controlar stock
  contenedor.querySelectorAll('[data-renglon]').forEach((r) => {
    const opcion = r.querySelector('select').selectedOptions[0];
    const cant = Math.max(0, parseInt(r.querySelector('input').value, 10) || 0);
    const precio = Number(opcion?.dataset.precio ?? 0);
    r.querySelector('.subtotal').textContent = pesos(precio * cant);
    if (opcion?.value) {
      total += precio * cant;
      unidades += cant;
      productos += 1;
      pedidos[opcion.value] = (pedidos[opcion.value] ?? 0) + cant;
    }
  });
  contenedor.querySelectorAll('[data-renglon]').forEach((r) => {
    const opcion = r.querySelector('select').selectedOptions[0];
    const aviso = r.querySelector('.renglon-aviso');
    const stock = Number(opcion?.dataset.stock ?? 0);
    aviso.textContent = opcion?.value && pedidos[opcion.value] > stock ? `Solo hay ${stock} unidades de este producto.` : '';
  });
  document.getElementById('resTotal').textContent = pesos(total);
  document.getElementById('resUnidades').textContent = unidades;
  document.getElementById('resProductos').textContent = productos;
  const unico = contenedor.querySelectorAll('[data-renglon]').length === 1;
  contenedor.querySelectorAll('[data-quitar]').forEach((b) => { b.disabled = unico; });
};

contenedor.addEventListener('input', recalcular);
contenedor.addEventListener('change', recalcular);

contenedor.addEventListener('click', (e) => {
  const mas = e.target.closest('[data-cant]');
  if (mas) {
    const input = mas.parentElement.querySelector('input');
    input.value = Math.min(999, Math.max(1, (parseInt(input.value, 10) || 0) + Number(mas.dataset.cant)));
    recalcular();
    return;
  }
  const quitar = e.target.closest('[data-quitar]');
  if (quitar) {
    const r = quitar.closest('[data-renglon]');
    r.classList.add('saliendo');
    r.addEventListener('animationend', () => {
      const anterior = r.previousElementSibling?.querySelector('select') ?? r.nextElementSibling?.querySelector('select');
      r.remove();
      recalcular();
      anterior?.focus();
    }, { once: true });
  }
});

document.getElementById('agregarRenglon').addEventListener('click', () => {
  const nuevo = document.getElementById('plantillaRenglon').content.firstElementChild.cloneNode(true);
  contenedor.append(nuevo);
  recalcular();
  nuevo.querySelector('select').focus();
});

formVenta.addEventListener('submit', (e) => {
  const elegidos = [...contenedor.querySelectorAll('select')].filter((s) => s.value);
  const sinStock = contenedor.querySelector('.renglon-aviso:not(:empty)');
  if (!elegidos.length) {
    e.preventDefault();
    window.avisar('Agregá al menos un producto a la venta.', 'error');
    contenedor.querySelector('select').focus();
  } else if (sinStock) {
    e.preventDefault();
    window.avisar('Hay renglones que superan el stock disponible.', 'error');
    sinStock.closest('[data-renglon]').querySelector('input').focus();
  } else {
    window.enviando(formVenta);
  }
});

recalcular();