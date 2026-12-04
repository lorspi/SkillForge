# Endpoint: contrato y adaptadores por plataforma

El núcleo está en `assets/suscripcion.ts` (estándar web, sin dependencias). Cópialo a una carpeta de
código de servidor del proyecto (p. ej. `src/server/suscripcion.ts`, `lib/suscripcion.ts`) y conéctalo
con el adaptador de la plataforma. Si el proyecto es JavaScript sin TypeScript, quita los tipos.

## Contrato (para portarlo a otro lenguaje)

**Entrada:** `POST` con `Content-Type: application/json`:

| Campo | Tipo | Obligatorio | Uso |
|---|---|---|---|
| `email` | string | sí | se pasa a minúsculas; máx. 254 |
| `consentimiento` | boolean `true` | sí | aceptó recibir correos y el tratamiento de datos; sin él → `invalid` |
| `formulario` | string | no | clave del formulario (`newsletter`, `espera`, `descarga`…); debe estar en `CONFIG.formularios`, si no se usa el primero |
| `website` | string | — | campo trampa; si trae algo → responde `ok` sin hacer nada |
| `t` | number (ms) | sí | tiempo desde que se mostró el formulario; menos de `tiempoMinimoMs` → bot, responde `ok` sin hacer nada |
| `token` | string | si hay Turnstile | token del widget |
| otros (`nombre`…) | según `CONFIG.campos` | según `obligatorio` | se limpian y mapean a atributos de Brevo; un vacío no pisa lo que Brevo ya tenga |

**Proceso, en este orden:**
1. Rechazar origen ajeno (`Origin` con host distinto al de la petición, salvo `ALLOWED_ORIGINS`) → 403 `forbidden`.
2. JSON inválido → 400 `invalid`.
3. Trampa o tiempo mínimo → 200 `{ ok: true }` **sin llamar a Brevo** (el bot no aprende nada).
4. Validar correo, `consentimiento === true` y campos obligatorios → 422 `invalid`.
5. Si existe `TURNSTILE_SECRET`: `siteverify` y exigir `success`, `action` esperada y `hostname` en `TURNSTILE_HOSTNAMES` → si no, 403 `challenge`. Si la verificación falla por red, se rechaza.
6. Resolver listas, plantilla y redirección: primero la regla del formulario en `BREVO_FORMS`, si no
   `BREVO_LIST_ID` / `BREVO_DOI_TEMPLATE_ID` / `BREVO_REDIRECT_URL`. Sin clave, listas o plantilla → 503 `unavailable`.
7. `POST https://api.brevo.com/v3/contacts/doubleOptinConfirmation` con cabecera `api-key` y cuerpo
   `{ email, attributes, includeListIds, templateId, redirectionUrl }`, tiempo límite 10 s.
   `attributes` incluye los campos, `FECHA_CONSENTIMIENTO` (AAAA-MM-DD), `FORMULARIO` y `ORIGEN`.
8. Brevo 2xx → 200 `{ ok: true }`. Brevo 400 con `code: "duplicate_parameter"` o mensaje "already exist" →
   200 `{ ok: true }` (no revelar quién está suscrito). Cualquier otro error → 502 `upstream`.

**Varios formularios, un endpoint.** Cada formulario del sitio manda su clave en `formulario`. Si todos van a
la misma lista y usan la misma plantilla, basta con las variables por defecto. Si no, `BREVO_FORMS` define
reglas: `newsletter:lists=3;espera:lists=4,7,template=5,redirect=https://midominio.com/gracias-espera/`.
El script `brevo.mjs` imprime esa línea ya armada. El atributo `FORMULARIO` permite segmentar y disparar
automatizaciones distintas en Brevo según el origen.

**Variante sin doble confirmación** (solo si el usuario lo pide y entiende el riesgo de spam y de
cumplimiento, p. ej. una casilla en el checkout de un cliente ya verificado): `POST /v3/contacts` con
`{ email, attributes, listIds, updateEnabled: true }`. Mantén el consentimiento explícito y los registros.

**Registros:** solo códigos y la clave del formulario (`bot_trap`, `invalid`, `brevo_ok`, `brevo_error` con
status/code/mensaje con los correos tapados). Nunca registrar el correo, el nombre, el teléfono ni la clave.

**Respuestas:** siempre JSON con `Cache-Control: no-store`.

## Adaptadores

La ruta por defecto es `/api/suscribir`; usa la convención del proyecto si ya tiene una (`/api/newsletter`, etc.)
y que el formulario apunte a la misma.

### Cloudflare Pages (Functions)
`functions/api/suscribir.ts`:
```ts
import { manejarSuscripcion, type Env } from '../../src/server/suscripcion';
export const onRequestPost = ({ request, env }: { request: Request; env: Env }) =>
  manejarSuscripcion(request, env, request.headers.get('CF-Connecting-IP'));
```
Variables: panel → Workers & Pages → proyecto → Settings → Variables and secrets (entorno Production).
Local: archivo `.dev.vars` (en `.gitignore`) y `npx wrangler pages dev <carpeta-build>`; el servidor de
desarrollo del framework normalmente **no** ejecuta las Functions.

### Cloudflare Workers
```ts
import { manejarSuscripcion, type Env } from './suscripcion';
export default {
  async fetch(request: Request, env: Env & { ASSETS?: Fetcher }) {
    const { pathname } = new URL(request.url);
    if (pathname === '/api/suscribir') return manejarSuscripcion(request, env, request.headers.get('CF-Connecting-IP'));
    return env.ASSETS ? env.ASSETS.fetch(request) : new Response('Not found', { status: 404 });
  },
};
```
Secretos: `npx wrangler secret put BREVO_API_KEY`. Valores no secretos en `vars` del `wrangler.jsonc`/`wrangler.toml`.

### Next.js (App Router)
`app/api/suscribir/route.ts`:
```ts
import { manejarSuscripcion } from '@/lib/suscripcion';
export async function POST(request: Request) {
  const ip = request.headers.get('x-forwarded-for')?.split(',')[0]?.trim() ?? null;
  return manejarSuscripcion(request, process.env, ip);
}
```
Variables: `.env.local` en desarrollo; en Vercel → Project → Settings → Environment Variables.
Con Pages Router, crea el endpoint en App Router igualmente (pueden convivir) en vez de reescribir el núcleo.

### Vercel (sin Next)
`api/suscribir.ts`:
```ts
import { manejarSuscripcion } from '../lib/suscripcion';
export function POST(request: Request) {
  const ip = request.headers.get('x-forwarded-for')?.split(',')[0]?.trim() ?? null;
  return manejarSuscripcion(request, process.env, ip);
}
```

### Netlify Functions
`netlify/functions/suscribir.mts`:
```ts
import type { Config, Context } from '@netlify/functions';
import { manejarSuscripcion } from '../../src/server/suscripcion';
export default (request: Request, context: Context) => manejarSuscripcion(request, process.env, context.ip);
export const config: Config = { path: '/api/suscribir' };
```
Variables: Site configuration → Environment variables. Local: `netlify dev` con `.env`.

### Astro (salida server o híbrida)
`src/pages/api/suscribir.ts`:
```ts
import type { APIRoute } from 'astro';
import { manejarSuscripcion } from '../../server/suscripcion';
export const prerender = false;
export const POST: APIRoute = ({ request, clientAddress, locals }) =>
  // Con el adaptador de Cloudflare el entorno está en locals.runtime.env; con Node/Vercel/Netlify, en process.env.
  manejarSuscripcion(request, (locals as any).runtime?.env ?? process.env, clientAddress ?? null);
```
Si el sitio Astro es 100 % estático y se publica en Cloudflare Pages, usa el adaptador de Pages Functions
(arriba) sin tocar la configuración de Astro: así está hecho el proyecto de referencia.

### SvelteKit
`src/routes/api/suscribir/+server.ts`:
```ts
import { env } from '$env/dynamic/private';
import { manejarSuscripcion } from '$lib/server/suscripcion';
export const POST = ({ request, getClientAddress }) => manejarSuscripcion(request, env, getClientAddress());
```

### Hono / Bun / Deno
```ts
app.post('/api/suscribir', (c) => manejarSuscripcion(c.req.raw, c.env ?? process.env, c.req.header('x-forwarded-for') ?? null));
```
Deno: `Deno.serve((req) => new URL(req.url).pathname === '/api/suscribir' ? manejarSuscripcion(req, Deno.env.toObject()) : …)`.

### Express (Node 18+)
```js
app.set('trust proxy', true); // si va detrás de un proxy, para que req.protocol y req.ip sean reales
app.post('/api/suscribir', express.json({ limit: '16kb' }), async (req, res) => {
  const headers = { 'content-type': 'application/json' };
  if (req.get('origin')) headers.origin = req.get('origin');
  const request = new Request(`${req.protocol}://${req.get('host')}${req.originalUrl}`, {
    method: 'POST', headers, body: JSON.stringify(req.body ?? {}),
  });
  const r = await manejarSuscripcion(request, process.env, req.ip ?? null);
  res.status(r.status).set('Cache-Control', 'no-store').type('application/json').send(await r.text());
});
```

### Otro lenguaje (PHP, Python, Ruby, Go…)
Porta el núcleo siguiendo el contrato de arriba al pie de la letra, incluido el orden de los pasos, el trato
a los duplicados y los registros sin datos personales. Usa el cliente HTTP estándar del lenguaje con tiempo
límite de 10 s.

### Sitio estático sin servidor (GitHub Pages, hosting plano)
**Nunca** llames a Brevo desde el navegador: la clave quedaría pública. Opciones, en orden:
1. Publicar el endpoint aparte (Cloudflare Worker, Netlify o Vercel) y poner el origen del sitio en
   `ALLOWED_ORIGINS` del endpoint; el formulario hace `fetch` a esa URL completa.
2. Mover el sitio a un hosting con funciones (Cloudflare Pages, Netlify, Vercel) — suele ser lo más simple.
3. Último recurso sin código de servidor: el formulario incrustado de Brevo (Formularios → con doble
   confirmación). Se pierde el diseño propio y la protección personalizada; díselo al usuario.
