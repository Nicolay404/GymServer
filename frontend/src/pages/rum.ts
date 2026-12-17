/** Nodo CLIENTE: registra las métricas de usuarios reales (ADR CS-001). Sin datos personales. */
import type { APIRoute } from 'astro';

export const POST: APIRoute = async ({ request }) => {
  const text = (await request.text()).slice(0, 500);
  try {
    const { path, lcp, cls, inp } = JSON.parse(text);
    console.log(JSON.stringify({ rum: true, path: String(path).slice(0, 120), lcp: Number(lcp), cls: Number(cls), inp: Number(inp) }));
  } catch {
    return new Response(null, { status: 400 });
  }
  return new Response(null, { status: 204 });
};
