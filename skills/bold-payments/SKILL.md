---
name: bold-payments
description: Integra Bold (pasarela de pagos colombiana, "Botón de pagos" con integración personalizada) en cualquier proyecto web — llaves de identidad y secreta, orden pendiente, firma de integridad SHA-256, script BoldCheckout, webhook con firma HMAC (x-bold-signature), consulta de estado por API, estados idempotentes, página de resultado, pruebas en sandbox y paso a producción. Funciona con Cloudflare, Node/Express, Next.js u otro backend. Úsala cuando pidan "integrar Bold", "pagos con Bold", "botón de pagos Bold", "cobrar en COP con Bold", "webhook de Bold" o "checkout Bold".
version: 1.0.0
---

# Bold Payments — Botón de pagos con integración personalizada

[Bold](https://bold.co) es una pasarela colombiana (tarjetas, PSE, Nequi, Botón Bancolombia, QR). Esta skill deja
funcionando el cobro completo: el servidor crea una orden y la firma, el navegador abre el checkout de Bold y el
estado final llega por **webhook** (con consulta a la API como respaldo). Es independiente del framework y de la base de datos.

## Principios (no negociables)

1. **La llave secreta nunca sale del servidor.** Solo la *llave de identidad* viaja al navegador. Nunca en el repo, el frontend ni los logs.
2. **El monto lo decide el servidor.** El navegador solo pide "cobrar"; el servidor valida el monto, crea la orden y firma. Nunca firmes lo que el cliente mande sin validar.
3. **El estado real viene del webhook o de la API, no de la URL de retorno.** Los parámetros `bold-tx-status` de la redirección se pueden falsificar.
4. **Todo es idempotente.** Bold puede repetir eventos; un evento tardío no debe deshacer un pago aprobado.
5. **Pruebas y producción no se mezclan.** Las dos llaves deben ser del mismo ambiente.

## Antes de empezar: pregunta al usuario

- ¿Qué se cobra (producto, carrito, aporte libre, suscripción puntual) y en qué rango de montos? (mínimo/máximo, moneda: COP)
- ¿Backend y base de datos del proyecto? (si no hay backend, hay que crear uno: las llaves no pueden vivir en el frontend)
- ¿Prefijo para los ids de orden? (ej. `ORD`, `PED`; sirve para distinguir tus ventas de otras de la misma cuenta Bold)
- ¿Ya tiene las llaves de **pruebas**? Si no, guíalo con [references/flujo-y-llaves.md](references/flujo-y-llaves.md). Nunca le pidas que pegue las llaves en el chat: que las guarde él en el gestor de secretos / `.env` local.
- ¿Debe hacer algo al aprobar (entregar, activar, enviar correo)? Eso va en un único punto: tras `applyPayment`.

## Flujo

```
Navegador                    Tu servidor                         Bold
   │ 1. POST /payments {monto} ─►│ valida monto, crea orden "pending"
   │                             │ firma SHA-256(orderId+monto+moneda+secreta)
   │◄── config del checkout ─────┘
   │ 2. new BoldCheckout(config).open() ───────────────────────────►│ el cliente paga
   │◄──────────── redirige a redirectionUrl?bold-order-id=…&bold-tx-status=… ──┤
   │                             │◄── 3. POST webhook (x-bold-signature) ──────┤
   │                             │ verifica HMAC → approved/rejected/voided
   │ 4. GET /payments/:orderId ─►│ si sigue pending, consulta la API de Bold
   │◄── { status } ──────────────┘ (sondea cada 5 s en la página de resultado)
```

## Pasos de implementación

1. **Esquema**: aplica [assets/schema.sql](assets/schema.sql) (tabla `payment_orders`; adapta tipos si es Postgres/MySQL).
2. **Backend**: copia `assets/backend/` a la carpeta del servidor. `bold-core.ts` (cripto, validación, estados) y `bold-service.ts` (crear orden, webhook, estado) no dependen de nada; solo implementa `OrderStore` con la base de datos del proyecto. Los adaptadores listos están en `assets/adapters/` (Cloudflare Pages + D1, Express, Next.js). Detalles: [references/backend.md](references/backend.md).
3. **Secretos**: `BOLD_API_KEY` (identidad) y `BOLD_SECRET_KEY` (secreta) como variables de entorno; plantilla en [assets/env.example](assets/env.example). Verifica que `.env`/`.dev.vars` estén en `.gitignore`.
4. **Webhook**: expón `POST …/payments/webhook`, **lee el cuerpo crudo** y registra la URL en el panel de Bold. Ver [references/webhook.md](references/webhook.md).
5. **Frontend**: copia `assets/frontend/bold-checkout.ts` y úsalo desde el botón de pago y la página de resultado (que sondea el estado). Ver [references/frontend.md](references/frontend.md).
6. **Prueba en sandbox** con llaves de pruebas y las tarjetas de prueba; luego producción. Ver [references/pruebas-y-produccion.md](references/pruebas-y-produccion.md).

## Detalles que suelen romper la integración

- La firma se calcula con el **mismo texto** de monto que recibe el navegador (`"50000"`, no `50000.0` ni con separadores).
- El webhook se verifica sobre el **cuerpo crudo**; si el framework ya lo parseó y lo re-serializó, la firma no coincide.
- La firma del webhook es **HMAC-SHA256 hex con la llave secreta sobre el Base64 del cuerpo** (no sobre el JSON directo).
- Responder **200 rápido** (Bold espera menos de ~2 s); si no, reintenta hasta 5 veces (15 min, 1 h, 4 h, 8 h, 24 h).
- `metadata.reference` del webhook = el `orderId` que enviaste. Las ventas de otros canales (datáfono, otros sitios) llegan al mismo webhook: ignóralas por prefijo, pero responde 200.
- En pruebas **no hay webhooks automáticos**: por eso la consulta a la API al abrir la página de resultado es parte del diseño, no un extra.
- La consulta de estado usa la llave de **identidad** (`Authorization: x-api-key …`), no la secreta, y solo sirve para Botón de pagos.
- Un bloqueador de anuncios puede impedir cargar `checkout.bold.co`; muestra un mensaje claro.

## Checklist de entrega

- [ ] Llaves en variables de entorno/secretos; ninguna en el repositorio ni en el bundle del frontend (busca la llave secreta con grep).
- [ ] Monto validado y fijado en el servidor; `orderId` aleatorio con prefijo.
- [ ] Webhook: firma verificada con comparación en tiempo constante, cuerpo crudo, responde 200, ignora referencias ajenas, compara monto.
- [ ] Transiciones de estado idempotentes y atómicas (`UPDATE … WHERE status = ?`).
- [ ] Página de resultado: sondea el servidor, maneja `pending`, `approved`, `rejected`/`failed` y tiempo agotado.
- [ ] Flujo probado en sandbox: aprobada, rechazada, fallida, PSE, y "Probar el webhook".
- [ ] Limpieza de órdenes pendientes antiguas (opcional, `cleanupPending`).
- [ ] Documentado para el usuario: dónde crear llaves, qué secretos poner, URL del webhook, cómo pasar a producción.

## Referencias

- [references/flujo-y-llaves.md](references/flujo-y-llaves.md) — panel de Bold, llaves, ambientes, parámetros del checkout.
- [references/backend.md](references/backend.md) — `OrderStore`, adaptadores, endpoints, seguridad.
- [references/webhook.md](references/webhook.md) — payload, eventos, firma, reintentos, idempotencia.
- [references/frontend.md](references/frontend.md) — script, opciones, página de resultado.
- [references/pruebas-y-produccion.md](references/pruebas-y-produccion.md) — sandbox, tarjetas, producción, errores frecuentes.

Documentación oficial: https://developers.bold.co (puede cambiar; ante dudas de un campo, contrástalo allí).
