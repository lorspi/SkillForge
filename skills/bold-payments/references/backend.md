# Backend

## Piezas

| Archivo | Rol |
|---|---|
| `assets/backend/bold-core.ts` | Funciones puras: firma de integridad, verificación del webhook, validación de monto/id, máquina de estados, consulta a la API |
| `assets/backend/bold-service.ts` | `createCheckout`, `handleWebhook`, `getOrderStatus`, `applyPayment` sobre un `OrderStore` |
| `assets/schema.sql` | Tabla `payment_orders` |
| `assets/adapters/cloudflare-pages/` | Store D1 + Pages Functions |
| `assets/adapters/express-node.ts` | Express (Node 18+) |
| `assets/adapters/nextjs-route-handlers.ts` | Next.js App Router |

Todo usa Web Crypto (`crypto.subtle`), `TextEncoder`, `btoa` y `fetch`: corre en Workers, Node 18+, Deno, Bun y edge. Si el proyecto compila TypeScript, copia los `.ts`; si es JS plano, quita los tipos (o compílalos). Los imports usan extensión `.ts`; ajústalos a la convención del proyecto.

## Qué debes hacer tú

1. Implementar `OrderStore` (3 métodos: `insert`, `get`, `transition`) con la base de datos real (Prisma, Drizzle, Supabase, Postgres, Convex, D1…). `transition` debe ser **atómica**: `UPDATE … SET status=? WHERE order_id=? AND status=?` y devolver si cambió una fila.
2. Elegir un `orderPrefix` propio.
3. Conectar tres endpoints: crear orden (`POST`), webhook (`POST`, cuerpo crudo) y estado (`GET`).
4. Poner la lógica de negocio post-pago (entregar, activar, correo) **después** de un `applyPayment` que devolvió `true` en `approved` — así no se ejecuta dos veces. Si el efecto es costoso, hazlo asíncrono (cola/`waitUntil`) para responder 200 a Bold en menos de 2 s.

## Variantes habituales

- **Convex / Supabase Edge / otra BaaS**: la lógica de `bold-core.ts` es igual; implementa el store con sus mutaciones y expón el webhook como HTTP endpoint que reciba el cuerpo crudo.
- **Sin base de datos**: no se recomienda; necesitas guardar la orden (monto esperado y estado) para validar el webhook y mostrar el resultado.
- **Carrito/producto**: guarda el contenido en `meta` (o tablas propias enlazadas por `order_id`) y calcula el total en el servidor desde precios de tu base, nunca desde el cliente. Pásalo como `amount` a `createCheckout`.
- **Varias monedas**: `cfg.currency`; Bold hoy opera en COP para este flujo.
- **Montos libres** (aportes, propinas): valida mínimo y máximo (`minAmount`/`maxAmount`); textos libres con `cleanText`.

## Seguridad

- `BOLD_SECRET_KEY` solo en variables de entorno del servidor; responde 503 si falta, nunca la imprimas en logs.
- Endpoint de estado: valida el formato del id (`isValidOrderId`) y no devuelvas datos personales (correo, nombre) a quien solo tenga el id.
- Limita la tasa del endpoint de creación (anti-abuso) con el mecanismo de tu plataforma.
- Limpia órdenes `pending` viejas (ej. 3 días): son intentos abandonados.
- Compara siempre el monto del webhook con el de la orden antes de entregar.
