import { buscarProfesionales } from './api.js';

const form  = document.querySelector('#form-buscar');
const lista = document.querySelector('#resultados');

function escapar(texto) {
  return String(texto ?? '').replace(/[&<>"']/g, c => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  })[c]);
}

async function pintar() {
  if (!form || !lista) return;
  lista.innerHTML = '<li class="cargando">Cargando…</li>';
  try {
    const datos = await buscarProfesionales({
      q: form.elements.q.value,
      categoria: form.elements.categoria.value
    });
    lista.innerHTML = datos.length
      ? datos.map(p => `
          <li class="tarjeta">
            <h3><a href="perfil_publico.php?id=${encodeURIComponent(p.id)}">${escapar(p.nombre)}</a>
              <span class="nivel nivel-${Number(p.nivel)}">Nivel ${Number(p.nivel)}</span></h3>
            <p>${escapar(p.categoria)} · ${escapar(p.zona)}</p>
            <p>${escapar((p.descripcion || '').slice(0, 120))}…</p>
            <p class="precio">Desde $${Number(p.tarifa_desde ?? 0).toFixed(2)}</p>
          </li>`).join('')
      : '<li class="vacio">No hay profesionales que coincidan.</li>';
  } catch (e) {
    lista.innerHTML = `<li class="error">${escapar(e.message)}</li>`;
  }
}

form.addEventListener('submit', ev => { ev.preventDefault(); pintar(); });
pintar();
