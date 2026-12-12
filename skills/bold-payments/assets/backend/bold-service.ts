/**
 * bold-service.ts — Lógica de negocio de pagos con Bold, independiente del framework y de la base de datos.
 * Tú implementas `OrderStore` con tu DB; los adaptadores (Cloudflare, Express, Next…) solo llaman a estas funciones.
 */
import {
  type OrderStatus, type PaymentEvent, type Voucher,
  canTransition, fetchVoucher, integritySignature, isValidOrderId, mapVoucherStatus,
  newOrderId, parseAmount, parseWebhookEvent, verifyWebhookSignature,
} from './bold-core.ts';

export interface Order {
  orderId: string;
  amount: number;
  currency: string;
  status: OrderStatus;
  description: string;
}

export interface OrderStore {
  insert(order: { orderId: string; amount: number; currency: string; description: string; meta?: Record<string, unknown> }): Promise<void>;
  get(orderId: string): Promise<Order | null>;
  /**
   * Cambia el estado SOLO si la orden sigue en `from` (UPDATE … WHERE status = ?).
   * Devuelve true si cambió una fila. Así dos eventos simultáneos no se pisan.
   */
  transition(orderId: string, from: OrderStatus, to: OrderStatus, patch: { paymentId?: string | null; payerEmail?: string | null; paymentMethod?: string | null }): Promise<boolean>;
}

export interface BoldEnv {
  /** Llave de identidad (pública). */
  BOLD_API_KEY?: string;
  /** Llave secreta (solo servidor). */
  BOLD_SECRET_KEY?: string;
}

export interface BoldConfig {
  /** Prefijo de tus órdenes, p. ej. "ORD". Sirve para ignorar ventas ajenas que lleguen al mismo webhook. */
  orderPrefix: string;
  currency?: string;
  minAmount?: number;
  maxAmount?: number;
}

export class HttpError extends Error {
  status: number;
  constructor(status: number, message: string) { super(message); this.status = status; }
}

function requireKeys(env: BoldEnv): { apiKey: string; secretKey: string } {
  if (!env.BOLD_API_KEY || !env.BOLD_SECRET_KEY) throw new HttpError(503, 'Pagos no configurados');
  return { apiKey: env.BOLD_API_KEY, secretKey: env.BOLD_SECRET_KEY };
}

/** Aplica un cambio de estado de forma idempotente y segura ante eventos repetidos o fuera de orden. */
export async function applyPayment(store: OrderStore, ev: Pick<PaymentEvent, 'orderId' | 'status' | 'paymentId' | 'payerEmail' | 'paymentMethod'>): Promise<boolean> {
  const order = await store.get(ev.orderId);
  if (!order || !canTransition(order.status, ev.status)) return false;
  return store.transition(ev.orderId, order.status, ev.status, ev);
}

// ───────────── 1. Crear la orden y devolver la configuración del checkout ─────────────

export interface CreateCheckoutInput {
  amount: unknown;
  description: string;
  /** URL absoluta a la que Bold devuelve al cliente (tu página de resultado). */
  redirectionUrl: string;
  meta?: Record<string, unknown>;
}

export async function createCheckout(env: BoldEnv, cfg: BoldConfig, store: OrderStore, input: CreateCheckoutInput) {
  const { apiKey, secretKey } = requireKeys(env);
  const currency = cfg.currency ?? 'COP';
  const amount = parseAmount(input.amount, cfg.minAmount, cfg.maxAmount);
  if (amount === null) throw new HttpError(400, 'Monto no válido');

  const orderId = newOrderId(cfg.orderPrefix);
  await store.insert({ orderId, amount, currency, description: input.description, meta: input.meta });

  return {
    orderId,
    amount: String(amount), // texto: debe coincidir con lo que se firmó
    currency,
    apiKey,
    integritySignature: await integritySignature(orderId, String(amount), currency, secretKey),
    description: input.description,
    redirectionUrl: input.redirectionUrl,
  };
}

// ───────────── 2. Webhook ─────────────

/**
 * Procesa una petición de webhook. Devuelve el código HTTP que debes responder.
 * Responde 200 a todo lo que sea válido (incluso eventos ajenos o repetidos) para que Bold no reintente.
 * Bold exige respuesta en menos de ~2 s: si tu procesamiento es lento, responde 200 y procésalo en segundo plano.
 */
export async function handleWebhook(
  env: BoldEnv, cfg: BoldConfig, store: OrderStore,
  rawBody: Uint8Array | string, signatureHeader: string | null,
): Promise<{ status: number; body: string }> {
  if (!env.BOLD_SECRET_KEY) return { status: 503, body: 'Pagos no configurados' };
  if (!(await verifyWebhookSignature(rawBody, signatureHeader, env.BOLD_SECRET_KEY))) {
    return { status: 401, body: 'Firma no válida' };
  }
  let payload: unknown;
  try {
    payload = JSON.parse(typeof rawBody === 'string' ? rawBody : new TextDecoder().decode(rawBody));
  } catch {
    return { status: 400, body: 'JSON no válido' };
  }
  const ev = parseWebhookEvent(payload);
  // Ventas de otros canales de la misma cuenta Bold (datáfono, otros sitios…): se aceptan y se ignoran.
  if (!ev || !ev.orderId.startsWith(`${cfg.orderPrefix}-`)) return { status: 200, body: 'ignorado' };

  const order = await store.get(ev.orderId);
  // Defensa extra: el monto pagado debe coincidir con el de la orden.
  if (order && ev.status === 'approved' && ev.total !== null && ev.total !== order.amount) {
    console.error(`[bold] Monto distinto en ${ev.orderId}: orden ${order.amount}, Bold ${ev.total}`);
    return { status: 200, body: 'monto no coincide' };
  }
  await applyPayment(store, ev);
  return { status: 200, body: 'ok' };
}

// ───────────── 3. Estado de una orden (para la página de resultado) ─────────────

/**
 * Devuelve el estado de la orden. Si sigue pendiente, la sincroniza con Bold por si el webhook aún no llegó
 * (en pruebas el webhook no es automático, así que esto es lo que hace funcionar el flujo de sandbox).
 */
export async function getOrderStatus(env: BoldEnv, cfg: BoldConfig, store: OrderStore, orderId: string, fetchFn?: typeof fetch) {
  if (!isValidOrderId(orderId, cfg.orderPrefix)) throw new HttpError(400, 'Id no válido');
  let order = await store.get(orderId);
  if (!order) throw new HttpError(404, 'Orden no encontrada');

  if (order.status === 'pending' && env.BOLD_API_KEY) {
    try {
      const v: Voucher | null = await fetchVoucher(orderId, env.BOLD_API_KEY, fetchFn);
      const mapped = mapVoucherStatus(v?.payment_status);
      if (v && mapped) {
        await applyPayment(store, {
          orderId, status: mapped, paymentId: v.transaction_id ?? null,
          payerEmail: v.payer_email ?? null, paymentMethod: v.payment_method ?? null,
        });
        order = (await store.get(orderId)) ?? order;
      }
    } catch (e) {
      console.error('[bold] No se pudo sincronizar', e); // no romper la página: se reintentará en el próximo sondeo
    }
  }
  return { orderId: order.orderId, status: order.status, amount: order.amount, currency: order.currency };
}
