/* =========================================================
   panel_stock.js — Contadores y gráfico del panel (Chart.js)
   Versión de panel.js adaptada al TP9: grafica el inventario por
   categoría (pesos o unidades). Los datos vienen de PHP en
   <script id="datosPanel">.
   ========================================================= */
'use strict';

const datosPanel = JSON.parse(document.getElementById('datosPanel').textContent);
const reducido = matchMedia('(prefers-reduced-motion: reduce)').matches;
const fmtPesos = (n) => `$ ${Math.round(n).toLocaleString('es-AR')}`;
const fmtCorto = (n) => (n >= 1e6 ? `$ ${(n / 1e6).toLocaleString('es-AR', { maximumFractionDigits: 1 })} M` : n >= 1e3 ? `$ ${Math.round(n / 1e3)} mil` : `$ ${n}`);

/* Contadores: los números suben hasta su valor al abrir el panel (600 ms, ease-out) */
document.querySelectorAll('[data-contar]').forEach((el) => {
  const fin = Number(el.dataset.contar);
  const formato = el.dataset.formato === 'pesos' ? fmtPesos : (n) => Math.round(n).toLocaleString('es-AR');
  if (reducido || fin === 0) return;
  const inicio = performance.now();
  const paso = (t) => {
    const p = Math.min(1, (t - inicio) / 600);
    el.textContent = formato(fin * (1 - (1 - p) ** 3));
    if (p < 1) requestAnimationFrame(paso);
  };
  requestAnimationFrame(paso);
});

/* Estilo común de Chart.js para el tema oscuro */
Chart.defaults.font.family = "'Inter', 'Segoe UI', system-ui, sans-serif";
Chart.defaults.font.size = 12;
Chart.defaults.color = '#8A90B4';
Chart.defaults.borderColor = 'rgba(255,255,255,.06)';
Chart.defaults.animation.duration = reducido ? 0 : 600;
const tooltip = {
  backgroundColor: 'rgba(28,33,56,.96)', borderColor: '#363D63', borderWidth: 1, padding: 10, cornerRadius: 10,
  titleColor: '#ECEEFA', bodyColor: '#A9AFCF', titleFont: { weight: '600' }, displayColors: false,
};

/* Inventario por categoría: barras horizontales, con cambio entre pesos y unidades */
const cat = datosPanel.categorias;
let serie = 'valor';
const lienzo = document.getElementById('graficoCategorias');
if (lienzo) {
  const grafico = new Chart(lienzo, {
    type: 'bar',
    data: { labels: cat.etiquetas, datasets: [{ data: cat.valor, backgroundColor: '#7C5CFF', hoverBackgroundColor: '#A48FFF', borderRadius: 6, borderSkipped: false, maxBarThickness: 22 }] },
    options: {
      indexAxis: 'y',
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: { ...tooltip, callbacks: { label: (c) => (serie === 'valor' ? fmtPesos(c.parsed.x) : `${c.parsed.x.toLocaleString('es-AR')} unidades`) } },
      },
      scales: {
        x: { beginAtZero: true, border: { display: false }, ticks: { maxTicksLimit: 4, callback: (v) => (serie === 'valor' ? fmtCorto(v) : v) } },
        y: { grid: { display: false }, border: { display: false }, ticks: { color: '#A9AFCF' } },
      },
    },
  });
  document.querySelectorAll('[data-serie]').forEach((b) => b.addEventListener('click', () => {
    serie = b.dataset.serie;
    document.querySelectorAll('[data-serie]').forEach((x) => { x.classList.toggle('activo', x === b); x.setAttribute('aria-pressed', x === b); });
    grafico.data.datasets[0].data = cat[serie];
    grafico.update();
  }));
}
