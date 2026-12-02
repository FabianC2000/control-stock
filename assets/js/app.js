/* =========================================================
   app.js — Interacción común a todo el sistema (ES6 + fetch)
   El sistema funciona también sin JavaScript (formularios
   comunes); este archivo agrega:
   1. Avisos              5. Validación en tiempo real
   2. Mostrar contraseña  6. Búsqueda rápida (Ctrl K)
   3. Filtros sin recargar   7. Atajos e impresión
   4. Eliminar y ajustar stock sin recargar
   ========================================================= */
'use strict';

const CSRF = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
const plantilla = (id) => document.getElementById(id)?.innerHTML ?? '';

// Petición al backend: avisa que la hace JavaScript y espera JSON
const pedir = async (url, opciones = {}) => {
  const r = await fetch(url, {
    ...opciones,
    headers: { 'X-Requested-With': 'fetch', 'X-CSRF-Token': CSRF, Accept: 'application/json', ...(opciones.headers ?? {}) },
  });
  const datos = await r.json().catch(() => ({}));
  if (r.status === 401) { window.location.href = 'login.php'; }
  if (!r.ok) throw new Error(datos.mensaje ?? `Error ${r.status}`);
  return datos;
};
const conToken = (datos) => { const f = new FormData(); Object.entries({ ...datos, csrf: CSRF }).forEach(([k, v]) => f.append(k, v)); return f; };

/* ---------- 1. Avisos ---------- */
const programarCierre = (aviso) => {
  let timer;
  const cerrar = () => {
    aviso.classList.add('saliendo');
    aviso.addEventListener('animationend', () => aviso.remove(), { once: true });
  };
  const programar = () => { timer = setTimeout(cerrar, 5000); };
  aviso.querySelector('.toast-cerrar').addEventListener('click', cerrar);
  aviso.addEventListener('mouseenter', () => clearTimeout(timer));    // con el mouse encima no se cierra
  aviso.addEventListener('mouseleave', programar);
  programar();
};
document.querySelectorAll('[data-autocerrar]').forEach(programarCierre);

const avisar = (texto, tipo = 'ok') => {
  const aviso = document.createElement('div');
  aviso.className = `toast-msg toast-${tipo}`;
  aviso.setAttribute('role', 'status');
  aviso.innerHTML = `${plantilla(tipo === 'ok' ? 'iconoOk' : 'iconoError')}<span></span>
    <button type="button" class="toast-cerrar" aria-label="Cerrar mensaje">${plantilla('iconoCerrar')}</button>`;
  aviso.querySelector('span').textContent = texto;                     // texto, nunca HTML
  document.getElementById('zonaAvisos').append(aviso);
  programarCierre(aviso);
};
window.avisar = avisar;

/* ---------- 2. Mostrar / ocultar contraseña ---------- */
document.addEventListener('click', (e) => {
  const boton = e.target.closest('[data-ver-clave]');
  if (!boton) return;
  const campo = document.getElementById(boton.dataset.verClave);
  const ver = campo.type === 'password';
  campo.type = ver ? 'text' : 'password';
  boton.setAttribute('aria-pressed', ver);
  boton.setAttribute('aria-label', ver ? 'Ocultar contraseña' : 'Mostrar contraseña');
});

/* ---------- 3. Filtros sin recargar ---------- */
const formFiltros = document.querySelector('[data-filtros]');
let refrescarLista = async () => {};
if (formFiltros) {
  const cuerpo = document.querySelector('[data-cuerpo]');
  const envoltura = document.querySelector('[data-envoltura]');
  const conteo = document.querySelector('[data-conteo]');
  const vacio = document.querySelector('[data-vacio]');
  const sustantivo = conteo.textContent.trim().split(' ').pop();         // "productos", "clientes"…
  let controlador = null;
  let espera;

  refrescarLista = async () => {
    const params = new URLSearchParams(new FormData(formFiltros));
    [...params.keys()].forEach((k) => { if (params.get(k) === '') params.delete(k); });
    controlador?.abort();                                                // cancela la búsqueda anterior
    controlador = new AbortController();
    envoltura.classList.add('cargando');
    try {
      const datos = await pedir(`${formFiltros.getAttribute('action')}?${params}`, { signal: controlador.signal });
      cuerpo.innerHTML = datos.html;                                     // HTML armado y escapado por PHP
      conteo.textContent = datos.resumen ?? `${datos.cantidad} de ${datos.total} ${sustantivo}`;
      vacio.hidden = datos.cantidad > 0;
      envoltura.hidden = datos.cantidad === 0;
      history.replaceState(null, '', `${formFiltros.getAttribute('action')}${params.toString() ? `?${params}` : ''}`);
    } catch (error) {
      if (error.name !== 'AbortError') avisar('No se pudo actualizar la lista. Revisá la conexión.', 'error');
    } finally {
      envoltura.classList.remove('cargando');
    }
  };

  formFiltros.addEventListener('input', (e) => {
    if (e.target.type !== 'search') return;
    clearTimeout(espera);
    espera = setTimeout(refrescarLista, 250);                             // espera una pausa al escribir
  });
  formFiltros.addEventListener('change', (e) => { if (e.target.type !== 'search') refrescarLista(); });
  formFiltros.addEventListener('submit', (e) => { e.preventDefault(); clearTimeout(espera); refrescarLista(); });
}

/* ---------- 4a. Eliminar sin recargar ---------- */
const modalEliminar = document.getElementById('modalEliminar');
if (modalEliminar) {
  const formEliminar = document.getElementById('formEliminar');
  const modal = bootstrap.Modal.getOrCreateInstance(modalEliminar);
  let filaActual = null;

  document.addEventListener('click', (e) => {
    const boton = e.target.closest('[data-eliminar]');
    if (!boton) return;
    filaActual = boton.closest('tr');
    document.getElementById('eliminarTipo').value = boton.dataset.eliminar;
    document.getElementById('eliminarId').value = boton.dataset.id;
    document.getElementById('eliminarNombre').textContent = boton.dataset.nombre;
    modal.show(boton);
  });
  modalEliminar.addEventListener('shown.bs.modal', () => modalEliminar.querySelector('[data-bs-dismiss]').focus());  // foco en lo seguro

  formEliminar.addEventListener('submit', async (e) => {
    e.preventDefault();
    const boton = formEliminar.querySelector('[type="submit"]');
    boton.disabled = true;
    try {
      const datos = await pedir('eliminar.php', { method: 'POST', body: new FormData(formEliminar) });
      modal.hide();
      const terminar = () => refrescarLista().then(() => avisar(datos.mensaje));
      if (filaActual) {
        filaActual.classList.add('saliendo');                            // la fila sale en 150 ms
        filaActual.addEventListener('animationend', terminar, { once: true });
      } else terminar();
    } catch (error) {
      modal.hide();
      avisar(error.message, 'error');
    } finally {
      boton.disabled = false;
    }
  });
}

/* ---------- 4b. Ajuste rápido de stock (+1 / −1) ---------- */
document.addEventListener('click', async (e) => {
  const boton = e.target.closest('[data-ajuste]');
  if (!boton || boton.disabled) return;
  const fila = boton.closest('tr');
  const delta = boton.dataset.ajuste;
  fila.querySelectorAll('[data-ajuste]').forEach((b) => { b.disabled = true; });
  try {
    const datos = await pedir('stock.php', { method: 'POST', body: conToken({ id: fila.dataset.id, delta }) });
    const temp = document.createElement('tbody');
    temp.innerHTML = datos.html.trim();
    const nueva = temp.firstElementChild;
    fila.replaceWith(nueva);
    nueva.querySelector('[data-stock]').classList.add('cambio');
    const mismo = nueva.querySelector(`[data-ajuste="${delta}"]`);
    (mismo.disabled ? nueva.querySelector('[data-ajuste="1"]') : mismo).focus();   // el foco sigue en el mismo botón
  } catch (error) {
    avisar(error.message, 'error');
    fila.querySelectorAll('[data-ajuste]').forEach((b) => { b.disabled = false; });
  }
});

/* ---------- 5. Validación en tiempo real ---------- */
const form = document.getElementById('formEntidad');
if (form) {
  const LETRAS = /^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ' -]{2,60}$/;
  const REPETIDO = {
    'productos:codigo': 'Ya hay un producto con ese código.', 'clientes:dni': 'Ya hay un cliente con ese DNI.',
    'clientes:email': 'Ya hay un cliente con ese correo.', 'usuarios:email': 'Ya hay un empleado con ese correo.',
  };
  const repetidos = new Map();          // "tabla:campo" → valores que el servidor informó como usados
  const valor = (el) => el.value.trim();
  const edad = (texto) => {
    const f = new Date(`${texto}T00:00`);
    const hoy = new Date();
    let a = hoy.getFullYear() - f.getFullYear();
    if (hoy < new Date(hoy.getFullYear(), f.getMonth(), f.getDate())) a -= 1;
    return { f, a };
  };
  const fuerza = (p) => [p.length >= 8, /[A-ZÁÉÍÓÚÑ]/.test(p), /\d/.test(p), p.length >= 12 || /[^A-Za-z0-9]/.test(p)].filter(Boolean).length;
  const reglaClave = (p) => {
    const falta = [];
    if (p.length < 8) falta.push('8 caracteres');
    if (!/[A-ZÁÉÍÓÚÑ]/.test(p)) falta.push('una mayúscula');
    if (!/\d/.test(p)) falta.push('un número');
    if (/\s/.test(p)) return 'No uses espacios.';
    return falta.length ? `Le falta: ${falta.join(', ')}.` : '';
  };

  // Las mismas reglas que valida el servidor (includes/validar.php)
  const reglas = {
    requerido: (el) => (el.type === 'radio' ? (form.querySelector(`[name="${el.name}"]:checked`) ? '' : 'Elegí una opción.') : valor(el) ? '' : (el.tagName === 'SELECT' ? 'Elegí una opción de la lista.' : 'Completá este campo.')),
    marcado: (el) => (el.checked ? '' : 'Tenés que aceptar las normas de uso.'),
    letras: (el) => (!valor(el) ? 'Completá este campo.' : LETRAS.test(valor(el)) ? '' : 'Usá solo letras (entre 2 y 60).'),
    texto: (el) => (valor(el).length >= 2 && valor(el).length <= 80 ? '' : 'Escribí entre 2 y 80 caracteres.'),
    email: (el) => (!valor(el) ? 'Ingresá el correo.' : /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(valor(el)) ? '' : 'El correo no es válido. Ejemplo: nombre@mail.com'),
    dni: (el) => (/^\d{7,8}$/.test(el.value.replace(/\D/g, '')) ? '' : 'El DNI debe tener 7 u 8 números.'),
    telefono: (el) => {
      const d = el.value.replace(/\D/g, '');
      if (!d) return 'Ingresá el teléfono.';
      if (d.startsWith('0')) return 'Sin el 0 inicial. Ejemplo: 3884123456';
      if (d.length === 10) return '';
      const faltan = 10 - d.length;
      return `${faltan === 1 ? 'Falta 1 número' : `Faltan ${faltan} números`}: son 10 con característica.`;
    },
    codigo: (el) => (/^[A-Z]{3}-\d{3}$/.test(valor(el).toUpperCase()) ? '' : 'Usá 3 letras, guion y 3 números. Ejemplo: ALM-007'),
    precio: (el) => { const n = Number(valor(el).replace(',', '.')); return valor(el) && n > 0 && n <= 9999999 ? '' : 'Ingresá un precio mayor a 0.'; },
    entero: (el) => (/^\d{1,5}$/.test(valor(el)) ? '' : 'Ingresá un número entero entre 0 y 99.999.'),
    edad: (el) => {
      if (!el.value) return 'Ingresá la fecha de nacimiento.';
      const { f, a } = edad(el.value);
      if (f > new Date()) return 'La fecha no puede ser futura.';
      if (a < 18) return 'Tiene que ser mayor de 18 años.';
      return a > 80 ? 'Revisá la fecha: indica más de 80 años.' : '';
    },
    clave: (el) => (el.value ? reglaClave(el.value) : 'Ingresá una contraseña.'),
    'clave-opcional': (el) => (el.value ? reglaClave(el.value) : ''),
    confirmar: (el) => {
      const p = form.elements.password.value;
      if (!p && !el.value) return form.elements.password.dataset.regla === 'clave' ? 'Repetí la contraseña.' : '';
      return el.value === p ? '' : 'Las contraseñas no coinciden.';
    },
  };

  const campos = [...form.querySelectorAll('[data-regla]')];
  const nombres = [...new Set(campos.map((c) => c.name))];
  const tocados = new Set(nombres.filter((n) => document.getElementById(`error-${n}`)?.classList.contains('visible')));
  const ICONO_ERROR = plantilla('iconoError');

  const mostrar = (nombre, mensaje) => {
    const caja = document.getElementById(`error-${nombre}`);
    const els = form.querySelectorAll(`[name="${nombre}"]`);
    if (els[0].type === 'radio') {
      els[0].closest('.opciones-rol')?.classList.toggle('is-invalid', !!mensaje);
    } else {
      els[0].classList.toggle('is-invalid', !!mensaje);
      if (els[0].type !== 'checkbox') els[0].classList.toggle('is-valid', !mensaje && els[0].value !== '');
      els[0].setAttribute('aria-invalid', !!mensaje);
    }
    if (!caja) return;
    caja.innerHTML = mensaje ? `${ICONO_ERROR}<span></span>` : '';
    if (mensaje) caja.querySelector('span').textContent = mensaje;
    caja.classList.toggle('visible', !!mensaje);
  };
  const validar = (nombre) => {
    const el = form.querySelector(`[name="${nombre}"]`);
    let mensaje = reglas[el.dataset.regla]?.(el) ?? '';
    if (!mensaje && el.dataset.verificar && repetidos.get(el.dataset.verificar)?.has(normalizar(el))) {
      mensaje = REPETIDO[el.dataset.verificar] ?? 'Ese dato ya está registrado.';
    }
    mostrar(nombre, mensaje);
    return mensaje;
  };
  const normalizar = (el) => (el.dataset.regla === 'dni' ? el.value.replace(/\D/g, '') : el.dataset.regla === 'codigo' ? valor(el).toUpperCase() : valor(el).toLowerCase());

  // Pregunta al servidor si el código, DNI o correo ya está usado (solo si el formato es válido)
  const verificar = async (el) => {
    if (validar(el.name)) return;
    const [tabla, campo] = el.dataset.verificar.split(':');
    const v = normalizar(el);
    el.classList.add('verificando');
    try {
      const { disponible } = await pedir(`verificar.php?${new URLSearchParams({ tabla, campo, valor: v, id: form.dataset.id ?? 0 })}`);
      if (!disponible) {
        if (!repetidos.has(el.dataset.verificar)) repetidos.set(el.dataset.verificar, new Set());
        repetidos.get(el.dataset.verificar).add(v);
      }
      validar(el.name);
    } catch { /* sin respuesta no se bloquea: el servidor vuelve a controlarlo al guardar */ } finally {
      el.classList.remove('verificando');
    }
  };

  campos.forEach((el) => {
    if (el.type === 'radio' || el.type === 'checkbox' || el.tagName === 'SELECT') {
      el.addEventListener('change', () => { tocados.add(el.name); validar(el.name); });
      return;
    }
    el.addEventListener('blur', (e) => {
      if (e.relatedTarget?.type === 'submit') return;                     // el envío valida todo
      if (el.value === '' && !tocados.has(el.name)) return;              // no retar por solo pasar
      tocados.add(el.name);
      if (el.dataset.verificar) verificar(el); else validar(el.name);
    });
    el.addEventListener('input', () => {
      if (el.dataset.regla === 'dni' || el.dataset.regla === 'telefono') el.value = el.value.replace(/\D/g, '').slice(0, el.dataset.regla === 'dni' ? 8 : 10);
      if (el.dataset.regla === 'codigo') el.value = el.value.toUpperCase();
      if (tocados.has(el.name)) validar(el.name);
      if (el.name === 'password' && tocados.has('confirmar')) validar('confirmar');
    });
  });

  // Medidor de seguridad de la contraseña
  const medidor = document.getElementById('medidorClave');
  if (medidor && form.elements.password) {
    const textos = ['', 'Débil', 'Aceptable', 'Fuerte'];
    form.elements.password.addEventListener('input', (e) => {
      const p = e.target.value;
      medidor.hidden = p === '';
      const nivel = Math.max(1, Math.min(3, fuerza(p) - (reglaClave(p) ? 1 : 0)));
      medidor.dataset.nivel = nivel;
      medidor.querySelector('b').style.setProperty('--nivel', nivel / 3);
      medidor.querySelector('span').textContent = `Seguridad: ${textos[nivel]}`;
    });
  }

  form.addEventListener('submit', (e) => {
    const errores = nombres.filter((n) => { tocados.add(n); return validar(n) !== ''; });
    if (errores.length) {
      e.preventDefault();                                                // con errores no se envía
      form.querySelector(`[name="${errores[0]}"]`).focus();
      return;
    }
    enviando(form);
  });
}

// Evita el doble envío: deshabilita el botón y cambia su texto
const enviando = (f) => {
  const boton = f.querySelector('[type="submit"][data-texto-envio]');
  if (!boton) return;
  boton.disabled = true;
  boton.innerHTML = `<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> ${boton.dataset.textoEnvio}`;
};
window.enviando = enviando;
document.getElementById('formLogin')?.addEventListener('submit', (e) => {
  const b = e.target.querySelector('[type="submit"]');
  setTimeout(() => { b.disabled = true; b.textContent = 'Ingresando…'; });
});
document.getElementById('resumenErrores')?.focus();                     // errores del servidor: se anuncian

/* ---------- 6. Búsqueda rápida (Ctrl K) ---------- */
const paleta = document.getElementById('paleta');
if (paleta) {
  const modal = bootstrap.Modal.getOrCreateInstance(paleta);
  const entrada = document.getElementById('paletaTexto');
  const lista = document.getElementById('paletaResultados');
  const secciones = [...document.querySelectorAll('.lateral-nav a, .lateral-cta')].map((a) => ({ titulo: a.textContent.trim(), detalle: 'Ir a la sección', url: a.getAttribute('href') }));
  let elegido = 0;
  let espera;
  let controlador = null;

  const item = (r, icono) => {
    const a = document.createElement('a');
    a.className = 'paleta-item';
    a.href = r.url;
    a.setAttribute('role', 'option');
    a.innerHTML = `<span class="avatar">${plantilla(icono)}</span><span class="min-w-0"><span class="texto-cortado"></span><small class="texto-cortado"></small></span>${plantilla('iconoIr')}`;
    a.querySelector('.texto-cortado').textContent = r.titulo;
    a.querySelector('small').textContent = r.detalle;
    return a;
  };
  const marcar = (i) => {
    const items = [...lista.querySelectorAll('.paleta-item')];
    if (!items.length) return;
    elegido = (i + items.length) % items.length;
    items.forEach((it, n) => it.setAttribute('aria-selected', n === elegido));
    items[elegido].scrollIntoView({ block: 'nearest' });
  };
  const pintar = (grupos) => {
    lista.innerHTML = '';
    grupos.filter((g) => g.items.length).forEach((g) => {
      const t = document.createElement('div');
      t.className = 'paleta-grupo';
      t.textContent = g.titulo;
      lista.append(t, ...g.items.map((r) => item(r, g.icono)));
    });
    if (!lista.children.length) lista.innerHTML = '<p class="paleta-vacio">Sin resultados. Probá con otro nombre o código.</p>';
    marcar(0);
  };
  const buscar = async () => {
    const q = entrada.value.trim();
    const sec = secciones.filter((s) => s.titulo.toLowerCase().includes(q.toLowerCase()));
    if (q.length < 2) { pintar([{ titulo: 'Secciones', icono: 'iconoIr', items: sec }]); return; }
    controlador?.abort();
    controlador = new AbortController();
    try {
      const d = await pedir(`buscar.php?q=${encodeURIComponent(q)}`, { signal: controlador.signal });
      pintar([{ titulo: 'Productos', icono: 'iconoCaja', items: d.productos }, { titulo: 'Clientes', icono: 'iconoPersona', items: d.clientes }, { titulo: 'Secciones', icono: 'iconoIr', items: sec }]);
    } catch (err) { if (err.name !== 'AbortError') pintar([{ titulo: 'Secciones', icono: 'iconoIr', items: sec }]); }
  };

  const abrir = () => { entrada.value = ''; buscar(); modal.show(); };
  document.getElementById('abrirPaleta').addEventListener('click', abrir);
  paleta.addEventListener('shown.bs.modal', () => entrada.focus());
  entrada.addEventListener('input', () => { clearTimeout(espera); espera = setTimeout(buscar, 180); });
  entrada.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowDown') { e.preventDefault(); marcar(elegido + 1); }
    if (e.key === 'ArrowUp') { e.preventDefault(); marcar(elegido - 1); }
    if (e.key === 'Enter') { e.preventDefault(); lista.querySelectorAll('.paleta-item')[elegido]?.click(); }
  });
  lista.addEventListener('mousemove', (e) => {
    const it = e.target.closest('.paleta-item');
    if (it) marcar([...lista.querySelectorAll('.paleta-item')].indexOf(it));
  });

  /* ---------- 7. Atajos ---------- */
  document.addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); abrir(); }
    const escribiendo = ['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName);
    if (e.key === '/' && !escribiendo) {                                   // "/" va al buscador de la página
      const b = document.querySelector('[data-atajo]');
      if (b) { e.preventDefault(); b.focus(); }
    }
  });
}
document.querySelector('[data-imprimir]')?.addEventListener('click', () => window.print());