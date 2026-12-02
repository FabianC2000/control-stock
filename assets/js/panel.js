/* =========================================================
   panel.js — Gráficos del panel (Chart.js) y contadores
   Los datos vienen de PHP en <script id="datosPanel">.
   Una sola serie por gráfico: color de acento, sin leyenda
   (el título de la tarjeta dice qué se mide).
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

/* Degradé violeta para las barras (de arriba hacia abajo) */
const degradado = (ctx, area) => {
  const g = ctx.createLinearGradient(0, area.top, 0, area.bottom);
  g.addColorStop(0, '#8E72FF');
  g.addColorStop(1, 'rgba(124,92,255,.35)');
  return g;
};

/* 1. Ventas por mes, con cambio entre pesos y cantidad */
const m = datosPanel.meses;
let serie = 'totales';
const graficoMeses = new Chart(document.getElementById('graficoMeses'), {
  type: 'bar',
  data: {
    labels: m.etiquetas,
    datasets: [{
      data: m.totales,
      backgroundColor: (c) => (c.chart.chartArea ? degradado(c.chart.ctx, c.chart.chartArea) : '#7C5CFF'),
      hoverBackgroundColor: '#A48FFF',
      borderRadius: { topLeft: 6, topRight: 6 }, borderSkipped: 'bottom', maxBarThickness: 44,
    }],
  },
  options: {
    maintainAspectRatio: false,
    interaction: { mode: 'index', intersect: false },
    plugins: {
      legend: { display: false },
      tooltip: { ...tooltip, callbacks: { label: (c) => (serie === 'totales' ? fmtPesos(c.parsed.y) : `${c.parsed.y} ventas`) } },
    },
    scales: {
      x: { grid: { display: false }, border: { display: false } },
      y: { beginAtZero: true, border: { display: false }, ticks: { maxTicksLimit: 5, callback: (v) => (serie === 'totales' ? fmtCorto(v) : v) } },
    },
  },
});
document.querySelectorAll('[data-serie]').forEach((b) => b.addEventListener('click', () => {
  serie = b.dataset.serie;
  document.querySelectorAll('[data-serie]').forEach((x) => { x.classList.toggle('activo', x === b); x.setAttribute('aria-pressed', x === b); });
  graficoMeses.data.datasets[0].data = m[serie];
  graficoMeses.update();
}));

/* 2. Ventas por categoría: barras horizontales ordenadas de mayor a menor */
const cat = datosPanel.categorias;
new Chart(document.getElementById('graficoCategorias'), {
  type: 'bar',
  data: { labels: cat.etiquetas, datasets: [{ data: cat.totales, backgroundColor: '#7C5CFF', hoverBackgroundColor: '#A48FFF', borderRadius: 6, borderSkipped: false, maxBarThickness: 22 }] },
  options: {
    indexAxis: 'y',
    maintainAspectRatio: false,
    plugins: { legend: { display: false }, tooltip: { ...tooltip, callbacks: { label: (c) => fmtPesos(c.parsed.x) } } },
    scales: {
      x: { beginAtZero: true, border: { display: false }, ticks: { maxTicksLimit: 4, callback: (v) => fmtCorto(v) } },
      y: { grid: { display: false }, border: { display: false }, ticks: { color: '#A9AFCF' } },
    },
  },
});