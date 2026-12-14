// @ts-check
import { defineConfig } from 'astro/config';
import node from '@astrojs/node';

// Renderizado en el nodo CLIENTE; los datos vienen de la API PHP (nodo SERVIDOR).
export default defineConfig({
  output: 'server',
  adapter: node({ mode: 'standalone' }),
  devToolbar: { enabled: false },
  compressHTML: true,
  // La protección CSRF la aplica el SERVIDOR PHP con su token de sesión en cada POST
  security: { checkOrigin: false },
  vite: { define: { __BUILD__: JSON.stringify(String(Date.now())) } },
});
