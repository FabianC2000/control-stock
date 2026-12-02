/* =========================================================
   notificaciones.js — Pantalla de notificaciones
   Historial en vivo, filtro, marcar como leídas, mensajes directos
   y lista de personas conectadas. Todo texto que llega del servidor
   se inserta con textContent (nunca como HTML).
   ========================================================= */
'use strict';

(() => {
  const lista = document.getElementById('lista');
  if (!lista) return;

  const CSRF = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
  const ETIQUETAS = { mensaje: 'Mensaje', venta: 'Venta', stock: 'Stock', sistema: 'Sistema' };
  const plantilla = document.getElementById('plantillaNotif');
  const vacio = document.getElementById('vacioNotif');
  const resumen = document.getElementById('resumenNotif');
  const estadoWs = document.getElementById('estadoWs');
  const marcarTodas = document.getElementById('marcarTodas');
  const form = document.getElementById('formMensaje');
  const destino = document.getElementById('destinatario');
  const texto = document.getElementById('texto');
  const contador = document.getElementById('contador');
  const boton = document.getElementById('enviarMsg');
  const ayuda = document.getElementById('ayudaEnvio');
  const enLinea = document.getElementById('enLinea');
  let filtro = 'todas';

  const avisar = (m, tipo = 'ok') => window.avisar?.(m, tipo);

  /* ---------- Resumen y filtro ---------- */
  const refrescar = () => {
    const items = [...lista.children];
    const sinLeer = items.filter((li) => li.dataset.leida === '0').length;
    items.forEach((li) => { li.hidden = filtro === 'no_leidas' && li.dataset.leida === '1'; });
    const visibles = items.filter((li) => !li.hidden).length;
    resumen.textContent = `${items.length} ${items.length === 1 ? 'notificación' : 'notificaciones'} · ${sinLeer} sin leer`;
    vacio.hidden = visibles > 0;
    const t = vacio.querySelector('strong');
    if (t) t.textContent = filtro === 'no_leidas' ? 'No tenés notificaciones sin leer' : 'No hay notificaciones';
  };

  document.querySelectorAll('[data-filtro]').forEach((b) => b.addEventListener('click', () => {
    filtro = b.dataset.filtro;
    document.querySelectorAll('[data-filtro]').forEach((x) => { x.classList.toggle('activo', x === b); x.setAttribute('aria-pressed', x === b); });
    refrescar();
  }));

  /* ---------- Marcar como leídas (HTTP, queda guardado en la base) ---------- */
  const accion = async (datos) => {
    const f = new FormData();
    Object.entries({ ...datos, csrf: CSRF }).forEach(([k, v]) => f.append(k, v));
    const r = await fetch('notificaciones_accion.php', { method: 'POST', body: f, headers: { 'X-Requested-With': 'fetch', 'X-CSRF-Token': CSRF } });
    const d = await r.json().catch(() => ({}));
    if (r.status === 401) { window.location.href = 'login.php'; return null; }
    if (!r.ok) throw new Error(d.mensaje ?? 'No se pudo completar la acción.');
    return d;
  };

  lista.addEventListener('click', async (e) => {
    const ver = e.target.closest('.notif-ver');
    const leer = e.target.closest('[data-leer]');
    const li = (ver ?? leer)?.closest('.notif');
    if (!li) return;
    if (ver) {
      // Al ir a la página relacionada, se marca como leída sin esperar la respuesta
      if (li.dataset.leida === '0') {
        const f = new FormData();
        f.append('accion', 'leer'); f.append('id', li.dataset.id); f.append('csrf', CSRF);
        navigator.sendBeacon('notificaciones_accion.php', f);
      }
      return;
    }
    try {
      const d = await accion({ accion: 'leer', id: li.dataset.id });
      if (!d) return;
      li.dataset.leida = '1';
      window.TiempoReal?.actualizarCampana(d.no_leidas);
      refrescar();
    } catch (err) { avisar(err.message, 'error'); }
  });

  marcarTodas.addEventListener('click', async () => {
    try {
      const d = await accion({ accion: 'todas' });
      if (!d) return;
      [...lista.children].forEach((li) => { li.dataset.leida = '1'; });
      window.TiempoReal?.actualizarCampana(d.no_leidas);
      refrescar();
      avisar('Todas las notificaciones quedaron como leídas.');
    } catch (err) { avisar(err.message, 'error'); }
  });

  /* ---------- Notificaciones que llegan en vivo ---------- */
  const crearItem = (d) => {
    const li = plantilla.content.firstElementChild.cloneNode(true);
    li.dataset.id = d.id;
    li.dataset.tipo = d.tipo;
    li.dataset.leida = '0';
    li.querySelector('.notif-titulo').textContent = d.titulo;
    li.querySelector('.notif-texto').textContent = d.mensaje;
    li.querySelector('.notif-tipo').textContent = ETIQUETAS[d.tipo] ?? d.tipo;
    li.querySelector('.notif-fecha').textContent = d.fecha;
    li.querySelector('.notif-de').textContent = d.emisor ? ` · de ${d.emisor}` : '';
    const enlace = li.querySelector('.notif-ver');
    const seguro = d.url && !/^[a-z][a-z0-9+.-]*:/i.test(d.url) && !d.url.startsWith('//');   // solo páginas del propio sitio
    enlace.hidden = !seguro;
    if (seguro) enlace.setAttribute('href', d.url);
    li.classList.add('nueva');
    return li;
  };

  /* ---------- Personas conectadas ---------- */
  const pintarEnLinea = (usuarios) => {
    const yo = Number(enLinea.dataset.yo);
    enLinea.replaceChildren();
    if (!usuarios.length) {
      const s = document.createElement('span');
      s.className = 'texto-3';
      s.textContent = 'Nadie conectado.';
      enLinea.append(s);
      return;
    }
    usuarios.forEach((u) => {
      const chip = document.createElement('span');
      chip.className = 'chip notif-chip';
      const punto = document.createElement('i');
      chip.append(punto, document.createTextNode(u.id === yo ? `${u.nombre} (vos)` : u.nombre));
      enLinea.append(chip);
    });
  };

  /* ---------- Estado de la conexión ---------- */
  let conectado = false;
  const validarEnvio = () => {
    contador.textContent = texto.value.length;
    boton.disabled = !(conectado && destino.value && texto.value.trim());
  };
  const ponerEstado = (estado, txt) => {
    conectado = estado === 'conectado';
    estadoWs.dataset.estado = estado;
    estadoWs.querySelector('span').textContent = txt;
    ayuda.textContent = conectado ? 'Ctrl + Enter para enviar.'
      : (document.querySelector('meta[name="ws-url"]') ? 'Esperando conexión con el servidor de notificaciones…'
        : 'Los mensajes en vivo no están disponibles en este servidor. Tus avisos se siguen guardando en el historial.');
    if (!conectado) enLinea.replaceChildren(Object.assign(document.createElement('span'), { className: 'texto-3', textContent: 'Sin conexión.' }));
    validarEnvio();
  };

  document.addEventListener('ws:estado', (e) => ponerEstado(e.detail.estado, e.detail.texto));
  if (window.TiempoReal?.conectado) ponerEstado('conectado', 'Conectado en tiempo real');
  else if (!document.querySelector('meta[name="ws-url"]')) ponerEstado('desconectado', 'Tiempo real desactivado en este servidor');

  document.addEventListener('ws:evento', (e) => {
    const d = e.detail;
    if (d.evento === 'notificacion') {
      lista.prepend(crearItem(d.datos));
      refrescar();
    } else if (d.evento === 'en_linea') {
      pintarEnLinea(d.usuarios);
    } else if (d.evento === 'enviado') {
      texto.value = '';
      validarEnvio();
      avisar('Mensaje enviado.');
    } else if (d.evento === 'error' && d.codigo !== 'token') {
      avisar(d.mensaje, 'error');
    }
  });

  /* ---------- Enviar mensaje directo (por WebSocket) ---------- */
  texto.addEventListener('input', validarEnvio);
  destino.addEventListener('change', validarEnvio);
  texto.addEventListener('keydown', (e) => { if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) form.requestSubmit(); });

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const dest = Number(destino.value);
    const mensaje = texto.value.trim();
    if (!dest) { avisar('Elegí a quién querés escribirle.', 'error'); destino.focus(); return; }
    if (!mensaje) { avisar('Escribí un mensaje.', 'error'); texto.focus(); return; }
    if (!window.TiempoReal?.enviar({ evento: 'mensaje', destinatario_id: dest, mensaje })) {
      avisar('Sin conexión con el servidor de notificaciones.', 'error');
    }
  });

  refrescar();
  validarEnvio();
})();
