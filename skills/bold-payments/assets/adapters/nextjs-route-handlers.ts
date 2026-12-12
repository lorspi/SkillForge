/**
 * Next.js (App Router). Tres archivos; los nombres van en el comentario de cada bloque.
 * Implementa `OrderStore` con tu base de datos (ver backend/bold-service.ts y schema.sql).
 */
import { createCheckout, getOrderStatus, handleWebhook, HttpError, type BoldConfig, type OrderStore } from '@/lib/bold/bold-service';

declare const store: OrderStore; // ← tu implementación
const env = { BOLD_API_KEY: process.env.BOLD_API_KEY, BOLD_SECRET_KEY: process.env.BOLD_SECRET_KEY };
const cfg: BoldConfig = { orderPrefix: 'ORD' };
const err = (e: unknown) =>
  e instanceof HttpError ? Response.json({ error: e.message }, { status: e.status }) : (console.error(e), Response.json({ error: 'Error interno' }, { status: 500 }));

// app/api/payments/route.ts
export async function POST(req: Request) {
  try {
    const b = await req.json();
    return Response.json(await createCheckout(env, cfg, store, {
      amount: b.amount, description: String(b.description ?? 'Pago').slice(0, 100),
      redirectionUrl: `${new URL(req.url).origin}/pago/resultado`,
    }));
  } catch (e) { return err(e); }
}

// app/api/payments/webhook/route.ts  (el cuerpo crudo se lee con arrayBuffer, no con req.json())
export async function POST_webhook(req: Request) {
  const raw = new Uint8Array(await req.arrayBuffer());
  const r = await handleWebhook(env, cfg, store, raw, req.headers.get('x-bold-signature'));
  return new Response(r.body, { status: r.status });
}

// app/api/payments/[orderId]/route.ts   (en Next 15+ `params` es una Promesa)
export async function GET(_: Request, { params }: { params: Promise<{ orderId: string }> }) {
  try { return Response.json(await getOrderStatus(env, cfg, store, (await params).orderId)); }
  catch (e) { return err(e); }
}
