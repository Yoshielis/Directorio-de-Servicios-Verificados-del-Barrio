import { buscarProfesionales } from './api.js';

const form  = document.querySelector('#form-buscar');
const lista = document.querySelector('#resultados');

async function pintar() {
  lista.innerHTML = '<li class="cargando">Cargando…</li>';
  try {
    const datos = await buscarProfesionales({
      q: form.q.value,
      categoria: form.categoria.value
    });
    lista.innerHTML = datos.length
      ? datos.map(p => `
          <li class="tarjeta">
            <h3><a href="app/perfiles/perfil_publico.php?id=${encodeURIComponent(p.id)}">${p.nombre}</a>
              <span class="nivel nivel-${p.nivel}">Nivel ${p.nivel}</span></h3>
            <p>${p.categoria} · ${p.zona}</p>
            <p>${(p.descripcion || '').slice(0, 120)}…</p>
            <p class="precio">Desde $${Number(p.tarifa_desde ?? 0).toFixed(2)}</p>
          </li>`).join('')
      : '<li class="vacio">No hay profesionales que coincidan.</li>';
  } catch (e) {
    lista.innerHTML = `<li class="error">${e.message}</li>`;
  }
}

form.addEventListener('submit', ev => { ev.preventDefault(); pintar(); });
pintar();
