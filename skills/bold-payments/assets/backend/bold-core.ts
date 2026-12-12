/**
 * bold-core.ts — Funciones puras de la integración con Bold (Botón de pagos).
 * Solo usa Web Crypto, TextEncoder y fetch: funciona en Cloudflare Workers/Pages, Node 18+,
 * Deno, Bun y Next.js (runtime node o edge). No depende de ninguna base de datos ni framework.
 */

export type OrderStatus = 'pending' | 'approved' | 'rejected' | 'failed' | 'voided';

// ───────────────────────── Criptografía ─────────────────────────

const enc = new TextEncoder();

const toHex = (buf: ArrayBuffer): string =>
  [...new Uint8Array(buf)].map((b) => b.toString(16).padStart(2, '0')).join('');

export async function sha256Hex(text: string): Promise<string> {
  return toHex(await crypto.subtle.digest('SHA-256', enc.encode(text)));
}

export async function hmacSha256Hex(key: string, message: string | Uint8Array): Promise<string> {
  const k = await crypto.subtle.importKey('raw', enc.encode(key), { name: 'HMAC', hash: 'SHA-256' }, false, ['sign']);
  const data = typeof message === 'string' ? enc.encode(message) : message;
  return toHex(await crypto.subtle.sign('HMAC', k, data));
}

/** Base64 estándar de unos bytes (sin Buffer, válido en cualquier runtime). */
export function base64OfBytes(bytes: Uint8Array): string {
  let bin = '';
  for (let i = 0; i < bytes.length; i += 0x8000) {
    bin += String.fromCharCode(...bytes.subarray(i, i + 0x8000));
  }
  return btoa(bin);
}

/** Comparación en tiempo constante de dos cadenas. */
export function safeEqual(a: string, b: string): boolean {
  if (a.length !== b.length) return false;
  let diff = 0;
  for (let i = 0; i < a.length; i++) diff |= a.charCodeAt(i) ^ b.charCodeAt(i);
  return diff === 0;
}

/**
 * Firma de integridad del checkout: SHA-256 hex de `{orderId}{amount}{currency}{secretKey}`.
 * `amount` debe ser EXACTAMENTE el mismo texto que luego recibe el navegador (ej. "50000").
 */
export const integritySignature = (orderId: string, amount: string | number, currency: string, secretKey: string) =>
  sha256Hex(`${orderId}${amount}${currency}${secretKey}`);

/**
 * Verifica el header `x-bold-signature` del webhook:
 * HMAC-SHA256 (hex) con la llave secreta sobre el BASE64 del cuerpo CRUDO.
 * Pasa el cuerpo sin parsear (bytes o texto tal como llegó).
 */
export async function verifyWebhookSignature(
  rawBody: Uint8Array | string,
  signatureHeader: string | null | undefined,
  secretKey: string,
): Promise<boolean> {
  if (!signatureHeader || !secretKey) return false;
  const bytes = typeof rawBody === 'string' ? enc.encode(rawBody) : rawBody;
  const expected = await hmacSha256Hex(secretKey, base64OfBytes(bytes));
  return safeEqual(expected, signatureHeader.trim().toLowerCase());
}

// ───────────────────────── Órdenes y validación ─────────────────────────

/** Id de orden único. Bold admite letras, números, `_` y `-`. Ej.: `ORD-3f9a…`. */
export function newOrderId(prefix: string): string {
  const bytes = crypto.getRandomValues(new Uint8Array(16));
  return `${prefix}-${[...bytes].map((b) => b.toString(16).padStart(2, '0')).join('')}`;
}

export function isValidOrderId(id: unknown, prefix: string): id is string {
  return typeof id === 'string' && id.startsWith(`${prefix}-`) && /^[A-Za-z0-9_-]{8,64}$/.test(id);
}

/** Valida un monto entero en la moneda (COP no usa decimales). Devuelve null si no es válido. */
export function parseAmount(value: unknown, min = 1000, max = 10_000_000): number | null {
  const n = typeof value === 'string' && value.trim() !== '' ? Number(value) : value;
  if (typeof n !== 'number' || !Number.isInteger(n) || n < min || n > max) return null;
  return n;
}

/** Limpia texto libre del usuario: sin caracteres de control, recortado y con largo máximo. */
export function cleanText(value: unknown, maxLength: number): string {
  if (typeof value !== 'string') return '';
  // eslint-disable-next-line no-control-regex
  return value.replace(/[\u0000-\u001f\u007f]/g, ' ').replace(/\s+/g, ' ').trim().slice(0, maxLength);
}

// ───────────────────────── Estados ─────────────────────────

/** Evento del webhook → estado interno. VOID_REJECTED no cambia el estado (la venta sigue aprobada). */
export const EVENT_STATUS: Record<string, OrderStatus | undefined> = {
  SALE_APPROVED: 'approved',
  SALE_REJECTED: 'rejected',
  VOID_APPROVED: 'voided',
};

/** `payment_status` de la API de consulta → estado interno. Los demás (PROCESSING, PENDING…) siguen pendientes. */
export function mapVoucherStatus(paymentStatus: unknown): OrderStatus | null {
  switch (paymentStatus) {
    case 'APPROVED': return 'approved';
    case 'REJECTED': return 'rejected';
    case 'FAILED': return 'failed';
    case 'VOIDED': return 'voided';
    default: return null;
  }
}

/**
 * Máquina de estados. Evita que un evento tardío o repetido deshaga un pago:
 * - mismo estado → no hacer nada (idempotencia)
 * - `voided` es terminal
 * - `approved` solo puede pasar a `voided`
 * - `pending`, `rejected` y `failed` pueden pasar a cualquiera (el cliente puede reintentar)
 */
export function canTransition(from: OrderStatus, to: OrderStatus): boolean {
  if (from === to) return false;
  if (from === 'voided') return false;
  if (from === 'approved') return to === 'voided';
  return true;
}

// ───────────────────────── Webhook y consulta ─────────────────────────

export interface PaymentEvent {
  orderId: string;
  status: OrderStatus;
  paymentId: string | null;
  payerEmail: string | null;
  paymentMethod: string | null;
  /** Total pagado según Bold (para comparar con el monto de tu orden). */
  total: number | null;
  currency: string | null;
}

/** Extrae lo útil del JSON del webhook. Devuelve null si el evento no aplica (tipo desconocido o sin referencia). */
export function parseWebhookEvent(payload: any): PaymentEvent | null {
  const status = EVENT_STATUS[String(payload?.type)];
  const orderId = payload?.data?.metadata?.reference;
  if (!status || typeof orderId !== 'string' || !orderId) return null;
  const d = payload.data ?? {};
  return {
    orderId,
    status,
    paymentId: String(d.payment_id ?? payload.subject ?? '') || null,
    payerEmail: typeof d.payer_email === 'string' ? d.payer_email : null,
    paymentMethod: typeof d.payment_method === 'string' ? d.payment_method : null,
    total: typeof d.amount?.total === 'number' ? d.amount.total : null,
    currency: typeof d.amount?.currency === 'string' ? d.amount.currency : null,
  };
}

export interface Voucher {
  payment_status?: string;
  transaction_id?: string;
  payer_email?: string;
  payment_method?: string;
  total?: number;
  reference_id?: string;
}

/**
 * Consulta el estado de una orden en Bold (solo Botón de pagos).
 * Usa la llave de IDENTIDAD (no la secreta). Responde null si Bold no la tiene aún (404/sin transacción).
 * Disponible ~10 min después del pago y durante 24 h; el webhook es el canal principal.
 */
export async function fetchVoucher(orderId: string, identityKey: string, fetchFn: typeof fetch = fetch): Promise<Voucher | null> {
  const res = await fetchFn(`https://payments.api.bold.co/v2/payment-voucher/${encodeURIComponent(orderId)}`, {
    headers: { Authorization: `x-api-key ${identityKey}` },
  });
  if (res.status === 404) return null;
  if (!res.ok) throw new Error(`Bold respondió ${res.status} al consultar la orden`);
  return (await res.json()) as Voucher;
}
