// @ts-check
import { readdirSync } from 'node:fs';
import { defineConfig } from 'astro/config';
import node from '@astrojs/node';
import vercel from '@astrojs/vercel';

// Vercel define VERCEL=1 al compilar; en Docker se usa el servidor Node.
const onVercel = process.env.VERCEL === '1';

// Lista de recursos disponible sin leer el disco en ejecución (en Vercel no está)
const root = new URL('./public/', import.meta.url);
const files = ['img', 'video', 'audio'].flatMap((dir) => {
  try {
    return readdirSync(new URL(`assets/${dir}/`, root)).map((name) => `/assets/${dir}/${name}`);
  } catch {
    return [];
  }
});

// Renderizado en el nodo CLIENTE; los datos vienen de la API PHP (nodo SERVIDOR).
export default defineConfig({
  output: 'server',
  adapter: onVercel ? vercel({ maxDuration: 60 }) : node({ mode: 'standalone' }),
  devToolbar: { enabled: false },
  compressHTML: true,
  // La protección CSRF la aplica el SERVIDOR PHP con su token de sesión en cada POST
  security: { checkOrigin: false },
  vite: {
    define: {
      __BUILD__: JSON.stringify(String(Date.now())),
      __ASSETS__: JSON.stringify(files),
    },
  },
});
