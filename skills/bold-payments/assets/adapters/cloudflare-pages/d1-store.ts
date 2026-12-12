/** Implementación de OrderStore sobre Cloudflare D1 (SQLite). Usa la tabla de ../../schema.sql. */
import type { Order, OrderStore } from '../../backend/bold-service.ts';

export const d1Store = (db: D1Database): OrderStore => ({
  async insert(o) {
    await db
      .prepare('INSERT INTO payment_orders (order_id, amount, currency, description, meta) VALUES (?, ?, ?, ?, ?)')
      .bind(o.orderId, o.amount, o.currency, o.description, o.meta ? JSON.stringify(o.meta) : null)
      .run();
  },
  async get(orderId) {
    const r = await db
      .prepare('SELECT order_id, amount, currency, description, status FROM payment_orders WHERE order_id = ?')
      .bind(orderId)
      .first<{ order_id: string; amount: number; currency: string; description: string; status: Order['status'] }>();
    return r ? { orderId: r.order_id, amount: r.amount, currency: r.currency, description: r.description, status: r.status } : null;
  },
  async transition(orderId, from, to, p) {
    const r = await db
      .prepare(
        `UPDATE payment_orders
            SET status = ?, payment_id = COALESCE(?, payment_id), payer_email = COALESCE(?, payer_email),
                payment_method = COALESCE(?, payment_method), updated_at = datetime('now'),
                paid_at = CASE WHEN ? = 'approved' THEN datetime('now') ELSE paid_at END
          WHERE order_id = ? AND status = ?`,
      )
      .bind(to, p.paymentId ?? null, p.payerEmail ?? null, p.paymentMethod ?? null, to, orderId, from)
      .run();
    return (r.meta?.changes ?? 0) > 0;
  },
});

/** Opcional: borra órdenes que quedaron pendientes (cliente cerró el checkout). Llámalo de vez en cuando. */
export async function cleanupPending(db: D1Database, days = 3) {
  await db
    .prepare("DELETE FROM payment_orders WHERE status = 'pending' AND created_at < datetime('now', ?)")
    .bind(`-${days} days`)
    .run();
}
