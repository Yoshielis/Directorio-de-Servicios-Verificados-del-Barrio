// Base portable: funciona en la raíz y en una subcarpeta servida por Apache.
const API = new URL('../../core/api/v1', import.meta.url).pathname.replace(/\/+$/, '');

export async function buscarProfesionales({ q = '', categoria = '' } = {}) {
  const params = new URLSearchParams({ q, categoria });
  const r = await fetch(`${API}/profesionales?${params}`);
  if (!r.ok) throw new Error('No se pudo cargar la lista de profesionales.');
  const cuerpo = await r.json();
  return Array.isArray(cuerpo.data) ? cuerpo.data : [];
}

export async function pedirServicio({ profesional_id, descripcion }, token) {
  const r = await fetch(`${API}/solicitudes`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', Authorization: `Bearer ${token}` },
    body: JSON.stringify({ profesional_id, descripcion })
  });
  const cuerpo = await r.json();
  if (!r.ok) throw new Error(cuerpo.error || 'Error al crear la solicitud.');
  return cuerpo.data;
}
