/* =========================================================
   ws.js — Conexión WebSocket en tiempo real (se carga en todas las páginas)
   - Se conecta con el token firmado que genera el sitio (meta ws-token).
   - Si se corta, reintenta solo con espera creciente (1, 2, 4, 8 y 15 s).
   - Muestra un aviso flotante por cada notificación nueva y actualiza la campana.
   - Reparte los eventos a otras partes de la página con "ws:evento" y "ws:estado".
   ========================================================= */
'use strict';

(() => {
  const url = document.querySelector('meta[name="ws-url"]')?.content;
  const token = document.querySelector('meta[name="ws-token"]')?.content;
  if (!url || !token || !('WebSocket' in window)) return;

  const campana = document.getElementById('campana');
  const contador = document.getElementById('campanaCont');
  let socket = null;
  let intentos = 0;
  let temporizador = null;
  let detenido = false;
  let conectado = false;

  const emitirEstado = (estado, texto) => document.dispatchEvent(new CustomEvent('ws:estado', { detail: { estado, texto } }));

  const actualizarCampana = (n) => {
    if (!contador) return;
    const cantidad = Math.max(0, Number(n) || 0);
    contador.textContent = cantidad > 99 ? '99+' : String(cantidad);
    contador.hidden = cantidad === 0;
    campana?.classList.toggle('con-avisos', cantidad > 0);
    contador.classList.remove('pop');
    void contador.offsetWidth;                  // reinicia la animación
    contador.classList.add('pop');
  };

  const manejar = (d) => {
    switch (d.evento) {
      case 'conectado':
        actualizarCampana(d.no_leidas);
        break;
      case 'notificacion': {
        actualizarCampana(d.no_leidas);
        const texto = `${d.datos.titulo}: ${d.datos.mensaje}`;
        window.avisar?.(texto.length > 140 ? `${texto.slice(0, 137)}…` : texto, 'ok');
        break;
      }
      case 'error':
        if (d.codigo === 'token') {
          detenido = true;
          emitirEstado('vencido', 'Sesión vencida. Recargá la página.');
        }
        break;
    }
    document.dispatchEvent(new CustomEvent('ws:evento', { detail: d }));
  };

  const programarReintento = () => {
    clearTimeout(temporizador);
    const espera = Math.min(15000, 1000 * 2 ** Math.min(intentos++, 4));
    temporizador = setTimeout(conectar, espera);
  };

  function conectar() {
    emitirEstado('conectando', 'Conectando…');
    try {
      socket = new WebSocket(`${url}?t=${encodeURIComponent(token)}`);
    } catch {
      programarReintento();
      return;
    }
    socket.addEventListener('open', () => {
      intentos = 0;
      conectado = true;
      emitirEstado('conectado', 'Conectado en tiempo real');
    });
    socket.addEventListener('message', (ev) => {
      let datos;
      try { datos = JSON.parse(ev.data); } catch { return; }
      manejar(datos);
    });
    socket.addEventListener('close', () => {
      conectado = false;
      if (detenido) return;
      emitirEstado('desconectado', 'Sin conexión. Reintentando…');
      programarReintento();
    });
    socket.addEventListener('error', () => socket.close());
  }

  window.TiempoReal = {
    enviar(objeto) {
      if (socket?.readyState !== WebSocket.OPEN) return false;
      socket.send(JSON.stringify(objeto));
      return true;
    },
    get conectado() { return conectado; },
    actualizarCampana,
  };

  window.addEventListener('beforeunload', () => { detenido = true; });
  conectar();
})();
