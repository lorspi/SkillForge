/**
 * bold-checkout.ts — Cargador del script de Bold y helper para iniciar un pago desde el navegador.
 * Sin dependencias; funciona con React, Vue, Svelte, Astro o JS plano.
 */

export interface BoldCheckoutConfig {
  orderId: string;
  amount: string;
  currency: string;
  apiKey: string;
  integritySignature: string;
  description: string;
  redirectionUrl: string;
}

const SCRIPT_URL = 'https://checkout.bold.co/library/boldPaymentButton.js';
let loading: Promise<void> | null = null;

/** Carga el script oficial una sola vez. Falla con un mensaje útil si un bloqueador de anuncios lo impide. */
export function loadBold(): Promise<void> {
  if ((window as any).BoldCheckout) return Promise.resolve();
  if (loading) return loading;
  loading = new Promise<void>((resolve, reject) => {
    const s = document.createElement('script');
    s.src = SCRIPT_URL;
    s.async = true;
    s.onload = () => ((window as any).BoldCheckout ? resolve() : reject(new Error('Bold no se inicializó')));
    s.onerror = () => {
      loading = null; // permitir reintentar
      reject(new Error('No se pudo cargar el checkout de Bold. Desactiva el bloqueador de anuncios e inténtalo de nuevo.'));
    };
    document.head.appendChild(s);
  });
  return loading;
}

/**
 * 1) pide al servidor crear la orden, 2) abre el checkout de Bold (redirige a Bold o abre un modal).
 * `createUrl` es tu endpoint (POST) que devuelve `BoldCheckoutConfig`.
 */
export async function startPayment(createUrl: string, body: Record<string, unknown>): Promise<void> {
  const res = await fetch(createUrl, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(body),
  });
  if (!res.ok) throw new Error((await res.json().catch(() => null))?.error ?? 'No se pudo iniciar el pago');
  const cfg = (await res.json()) as BoldCheckoutConfig;

  await loadBold();
  const checkout = new (window as any).BoldCheckout({
    orderId: cfg.orderId,
    amount: cfg.amount,
    currency: cfg.currency,
    apiKey: cfg.apiKey,
    integritySignature: cfg.integritySignature,
    description: cfg.description,
    redirectionUrl: cfg.redirectionUrl,
    // Opcionales: tax: 'vat-19' | 'consumption', renderMode: 'embedded', originUrl, expirationDate (ms epoch),
    // customerData: JSON.stringify({ email, fullName, phone, dialCode, documentNumber, documentType }),
  });
  checkout.open();
}

/** Lee el resultado de la redirección. Úsalo solo para saber QUÉ orden consultar; el estado real viene del servidor. */
export function readReturn(search = window.location.search): { orderId: string | null; boldStatus: string | null } {
  const p = new URLSearchParams(search);
  return { orderId: p.get('bold-order-id'), boldStatus: p.get('bold-tx-status') };
}

/**
 * Sondea tu endpoint de estado hasta que la orden deje de estar pendiente (o se agoten los intentos).
 * Llama a `onUpdate` en cada respuesta. Devuelve una función para cancelar.
 */
export function pollOrderStatus(
  statusUrl: string,
  onUpdate: (r: { status: string; amount?: number; currency?: string }) => void,
  { everyMs = 5000, maxTries = 24 } = {},
): () => void {
  let stopped = false;
  let tries = 0;
  const tick = async () => {
    if (stopped) return;
    tries++;
    try {
      const r = await (await fetch(statusUrl)).json();
      onUpdate(r);
      if (r.status !== 'pending') return;
    } catch { /* red caída: reintentar */ }
    if (tries < maxTries) setTimeout(tick, everyMs);
  };
  tick();
  return () => { stopped = true; };
}
