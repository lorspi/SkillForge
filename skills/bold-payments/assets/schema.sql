-- Tabla de órdenes de pago (SQLite / Cloudflare D1). Para Postgres: INTEGER→BIGINT, TEXT fechas→TIMESTAMPTZ.
CREATE TABLE IF NOT EXISTS payment_orders (
  id             INTEGER PRIMARY KEY AUTOINCREMENT,
  order_id       TEXT    NOT NULL UNIQUE,          -- "<PREFIJO>-<hex>", es la referencia que ve Bold
  amount         INTEGER NOT NULL,                 -- entero en la moneda (COP no tiene decimales)
  currency       TEXT    NOT NULL DEFAULT 'COP',
  description    TEXT    NOT NULL DEFAULT '',
  meta           TEXT,                             -- JSON opcional: producto, carrito, usuario…
  status         TEXT    NOT NULL DEFAULT 'pending'
                 CHECK (status IN ('pending','approved','rejected','failed','voided')),
  payment_id     TEXT,                             -- id de la transacción en Bold
  payer_email    TEXT,
  payment_method TEXT,
  created_at     TEXT    NOT NULL DEFAULT (datetime('now')),
  updated_at     TEXT    NOT NULL DEFAULT (datetime('now')),
  paid_at        TEXT
);
CREATE INDEX IF NOT EXISTS idx_payment_orders_status ON payment_orders (status, created_at);
