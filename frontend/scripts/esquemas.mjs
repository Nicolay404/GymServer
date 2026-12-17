// Genera las reglas de validación del CLIENTE desde el contrato OpenAPI (ADR CS-005).
// Uso: node frontend/scripts/esquemas.mjs
import { readFileSync, writeFileSync } from 'node:fs';

const spec = JSON.parse(readFileSync(new URL('../../docs/openapi.json', import.meta.url), 'utf8'));
const out = {};
for (const schema of Object.values(spec.components.schemas)) {
  if (schema['x-forja-modulo']) {
    out[schema['x-forja-modulo']] = { required: schema.required ?? [], properties: schema.properties };
  }
}
writeFileSync(new URL('../src/lib/esquemas.json', import.meta.url), JSON.stringify(out, null, 2) + '\n');
console.log(`${Object.keys(out).length} esquemas generados`);
