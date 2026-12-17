/**
 * Nodo CLIENTE: traduce las URL de las pantallas a la API REST del SERVIDOR (ADR CS-002).
 */
const recursos: Record<string, string> = {
  member: 'miembros', class: 'clases', payment: 'pagos', instructor: 'instructores', lead: 'prospectos',
  service: 'servicios', locker: 'casilleros', routine: 'rutinas', diet: 'dietas', access: 'accesos', product: 'productos',
};

const paginas: Record<string, [string, string]> = {
  'home/index': ['GET', 'portada'],
  'home/trial': ['POST', 'clases-gratis'],
  'auth/index': ['GET', 'sesion'],
  'auth/login': ['POST', 'sesion'],
  'auth/logout': ['DELETE', 'sesion'],
  'dashboard/index': ['GET', 'panel'],
  'privacy/index': ['GET', 'privacidad'],
};

// acción => [verbo, subruta]; {id} se sustituye por el registro
const acciones: Record<string, [string, string]> = {
  index: ['GET', ''], store: ['POST', ''], create: ['GET', '/nuevo'],
  show: ['GET', '/{id}'], update: ['PUT', '/{id}'], delete: ['DELETE', '/{id}'],
  edit: ['GET', '/{id}/edicion'], export: ['GET', '/{id}/exportacion'],
  addItem: ['POST', '/{id}/elementos'], deleteItem: ['DELETE', '/{id}/elementos'],
  checkout: ['POST', '/{id}/salida'], release: ['POST', '/{id}/liberacion'], sell: ['POST', '/{id}/venta'],
};

export function rutaApi(method: string, search: URLSearchParams, form: URLSearchParams) {
  const controller = search.get('controller') ?? 'home';
  const action = search.get('action') ?? 'index';
  const page = paginas[`${controller}/${action}`];
  let route: [string, string] | undefined = page;
  if (!page && recursos[controller] && acciones[action]) {
    const id = String(Number.parseInt(form.get('id') ?? search.get('id') ?? '0', 10) || 0);
    const [verb, path] = acciones[action];
    route = [verb, recursos[controller] + path.replace('{id}', id)];
  }
  if (!route) return null;
  // El navegador solo conoce GET y POST: un cambio nunca puede llegar por GET
  const reading = method === 'GET' || method === 'HEAD';
  if (reading !== (route[0] === 'GET')) return null;

  const query = new URLSearchParams(search);
  ['controller', 'action', 'id'].forEach((name) => query.delete(name));
  const rest = query.toString();
  return { method: route[0], path: route[1] + (rest ? `?${rest}` : '') };
}
