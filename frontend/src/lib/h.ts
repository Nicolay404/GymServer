/** Utilidades de presentación (nodo CLIENTE). Sin reglas de negocio. */
import { existsSync } from 'node:fs';
import { join } from 'node:path';

const ASSETS_ROOT = process.env.ASSETS_DIR ?? join(process.cwd(), 'public');

/** Recurso estático con versión para evitar caché antigua. */
export const asset = (path: string) => `${path}?v=${__BUILD__}`;

/** Devuelve la URL del recurso solo si existe. */
export const optional = (path: string) => (existsSync(join(ASSETS_ROOT, path)) ? asset(path) : '');

export const photo = (...names: string[]) => {
  for (const name of names) {
    if (/^[a-z0-9-]+$/i.test(name)) {
      const src = optional(`/assets/img/${name}.jpg`);
      if (src) return src;
    }
  }
  return '';
};

export const url = (controller: string, action = 'index', params: Record<string, unknown> = {}) => {
  const query = new URLSearchParams({ controller, action });
  for (const [k, v] of Object.entries(params)) query.set(k, String(v));
  return `/index.php?${query}`;
};

export const money = (v: unknown) =>
  '$' + Number(v ?? 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

export const fmtDate = (v: unknown) => {
  const m = String(v ?? '').match(/^(\d{4})-(\d{2})-(\d{2})/);
  return m ? `${m[3]}/${m[2]}/${m[1]}` : String(v || '—');
};

export const fmtDateTime = (v: unknown) => {
  const m = String(v ?? '').match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/);
  return m ? `${m[3]}/${m[2]}/${m[1]} ${m[4]}:${m[5]}` : fmtDate(v);
};

export const isoDate = (d = new Date()) =>
  `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

export const addDays = (iso: string, days: number) => {
  const [y, m, d] = iso.split('-').map(Number);
  return isoDate(new Date(y, m - 1, d + days));
};

/** Día ISO de hoy: 1 = lunes … 7 = domingo. */
export const todayNum = () => ((new Date().getDay() + 6) % 7) + 1;

export const weekDays: [number, string][] = [
  [1, 'Lunes'], [2, 'Martes'], [3, 'Miércoles'], [4, 'Jueves'], [5, 'Viernes'], [6, 'Sábado'], [7, 'Domingo'],
];

const STATUS: Record<string, [string, string]> = {
  active: ['Activo', 'ok'], inactive: ['Inactivo', 'muted'], suspended: ['Suspendido', 'bad'],
  available: ['Libre', 'ok'], occupied: ['Ocupado', 'info'], maintenance: ['Mantenimiento', 'warn'],
  completed: ['Completada', 'info'], cancelled: ['Cancelada', 'muted'], granted: ['Permitido', 'ok'],
  denied: ['Denegado', 'bad'], inside: ['En el gym', 'info'],
};
export const statusMeta = (v: unknown): [string, string] => {
  const s = String(v ?? '');
  return STATUS[s] ?? [s.charAt(0).toUpperCase() + s.slice(1), 'muted'];
};

export const methods: Record<string, string> = { cash: 'Efectivo', card: 'Tarjeta', transfer: 'Transferencia' };

export const initials = (name: unknown) => Array.from(String(name ?? '')).slice(0, 2).join('').toUpperCase();
