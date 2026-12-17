/**
 * Nodo CLIENTE: reenvía al navegador el flujo SSE del SERVIDOR (ADR CS-002).
 */
import type { APIRoute } from 'astro';

export const GET: APIRoute = async ({ request }) => {
  const api = process.env.API_URL ?? 'http://192.168.50.20';
  const headers: Record<string, string> = {};
  if (process.env.API_KEY) headers['x-api-key'] = process.env.API_KEY;
  if (process.env.NODE_IP) headers['x-node-ip'] = process.env.NODE_IP;
  for (const name of ['cookie', 'last-event-id', 'traceparent']) {
    const value = request.headers.get(name);
    if (value) headers[name] = value;
  }

  try {
    const upstream = await fetch(`${api}/index.php/api/v1/eventos/casilleros`, { headers, signal: request.signal });
    const out = new Headers({ 'cache-control': 'no-store' });
    out.set('content-type', upstream.headers.get('content-type') ?? 'text/plain');
    upstream.headers.getSetCookie().forEach((c) => out.append('set-cookie', c));
    return new Response(upstream.body, { status: upstream.status, headers: out });
  } catch {
    return new Response('Servidor no disponible', { status: 502 });
  }
};
