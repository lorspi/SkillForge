/**
 * Express (Node 18+). El webhook necesita el cuerpo CRUDO: registra express.raw SOLO en esa ruta
 * y ANTES de cualquier express.json() global.
 * Implementa `OrderStore` con tu base de datos (Postgres, MySQL, SQLite, Prisma, Drizzle…); la forma
 * del contrato está en backend/bold-service.ts y el esquema en schema.sql.
 */
import express from 'express';
import { createCheckout, getOrderStatus, handleWebhook, HttpError, type BoldConfig, type OrderStore } from './backend/bold-service.ts';

declare const store: OrderStore; // ← tu implementación
const env = { BOLD_API_KEY: process.env.BOLD_API_KEY, BOLD_SECRET_KEY: process.env.BOLD_SECRET_KEY };
const cfg: BoldConfig = { orderPrefix: 'ORD' };
const app = express();

app.post('/api/payments/webhook', express.raw({ type: '*/*', limit: '1mb' }), async (req, res) => {
  const r = await handleWebhook(env, cfg, store, new Uint8Array(req.body as Buffer), req.header('x-bold-signature') ?? null);
  res.status(r.status).send(r.body);
});

app.use(express.json());

const wrap = (fn: express.RequestHandler): express.RequestHandler => async (req, res, next) => {
  try { await fn(req, res, next); }
  catch (e) { e instanceof HttpError ? res.status(e.status).json({ error: e.message }) : (console.error(e), res.status(500).json({ error: 'Error interno' })); }
};

app.post('/api/payments', wrap(async (req, res) => {
  res.json(await createCheckout(env, cfg, store, {
    amount: req.body.amount,
    description: String(req.body.description ?? 'Pago').slice(0, 100),
    redirectionUrl: `${process.env.PUBLIC_URL}/pago/resultado`,
  }));
}));

app.get('/api/payments/:orderId', wrap(async (req, res) => {
  res.json(await getOrderStatus(env, cfg, store, req.params.orderId));
}));
