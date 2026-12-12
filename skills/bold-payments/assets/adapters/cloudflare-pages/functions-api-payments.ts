/**
 * Cloudflare Pages Functions. Copia cada bloque a su archivo (nombres sugeridos en el comentario):
 *
 *   functions/api/payments/index.ts          → POST crear orden
 *   functions/api/payments/webhook.ts        → POST webhook de Bold
 *   functions/api/payments/[orderId].ts      → GET estado de la orden
 *
 * Secretos:  wrangler pages secret put BOLD_SECRET_KEY   (y BOLD_API_KEY)
 * Local:     .dev.vars con BOLD_API_KEY=… y BOLD_SECRET_KEY=… (NO se versiona)
 */
import { createCheckout, getOrderStatus, handleWebhook, HttpError, type BoldConfig } from '../../backend/bold-service.ts';
import { d1Store } from './d1-store.ts';

interface Env { DB: D1Database; BOLD_API_KEY?: string; BOLD_SECRET_KEY?: string }
const cfg: BoldConfig = { orderPrefix: 'ORD' }; // cambia el prefijo a uno propio de tu proyecto

const json = (data: unknown, status = 200) =>
  new Response(JSON.stringify(data), { status, headers: { 'Content-Type': 'application/json', 'Cache-Control': 'no-store' } });
const fail = (e: unknown) =>
  e instanceof HttpError ? json({ error: e.message }, e.status) : (console.error(e), json({ error: 'Error interno' }, 500));

// ── functions/api/payments/index.ts ──
export const onRequestPost: PagesFunction<Env> = async ({ request, env }) => {
  try {
    const body = (await request.json()) as { amount?: unknown; description?: string };
    const origin = new URL(request.url).origin;
    return json(await createCheckout(env, cfg, d1Store(env.DB), {
      amount: body.amount,
      description: (body.description ?? 'Pago').slice(0, 100),
      redirectionUrl: `${origin}/pago/resultado`, // tu página de resultado (ver frontend)
    }));
  } catch (e) { return fail(e); }
};

// ── functions/api/payments/webhook.ts ──
export const onRequestPostWebhook: PagesFunction<Env> = async ({ request, env }) => {
  const raw = new Uint8Array(await request.arrayBuffer()); // cuerpo CRUDO: no uses request.json() antes
  const r = await handleWebhook(env, cfg, d1Store(env.DB), raw, request.headers.get('x-bold-signature'));
  return new Response(r.body, { status: r.status });
};
// (en el archivo real expórtalo como: export const onRequestPost = …)

// ── functions/api/payments/[orderId].ts ──
export const onRequestGetStatus: PagesFunction<Env> = async ({ params, env }) => {
  try { return json(await getOrderStatus(env, cfg, d1Store(env.DB), String(params.orderId))); }
  catch (e) { return fail(e); }
};
// (en el archivo real expórtalo como: export const onRequestGet = …)
