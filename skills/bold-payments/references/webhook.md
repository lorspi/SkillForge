# Webhook de Bold

## Registro

Panel de Bold → **Integraciones → Webhooks → Configurar webhook** → URL pública HTTPS (`https://tu-dominio/api/payments/webhook`) → **Crear webhook**. El ambiente de pruebas tiene su propia configuración de webhook. Las ventas por Botón de pagos pueden tardar hasta ~10 min en notificarse.

## Petición

`POST` con JSON (formato CloudEvents) y header `x-bold-signature`. Campos relevantes:

```json
{
  "id": "uuid-de-la-notificación",
  "type": "SALE_APPROVED",
  "subject": "ID-de-transacción-en-Bold",
  "data": {
    "payment_id": "ID-de-transacción-en-Bold",
    "amount": { "currency": "COP", "total": 50000, "taxes": [], "tip": 0 },
    "metadata": { "reference": "TU-ORDER-ID" },
    "payer_email": "cliente@correo.com",
    "payment_method": "CARD_WEB"
  }
}
```

`type`: `SALE_APPROVED`, `SALE_REJECTED`, `VOID_APPROVED`, `VOID_REJECTED`. `metadata.reference` es tu `orderId` (en Botón de pagos, el `orderId` del checkout). `payment_method` varía (`CARD_WEB`, `PSE`, `NEQUI`, `BOTON_BANCOLOMBIA`, `QR`…).

## Verificar la firma

1. Toma el **cuerpo crudo** (bytes tal cual llegaron).
2. Conviértelo a **Base64**.
3. HMAC-SHA256 de ese Base64 con la **llave secreta**, en hexadecimal.
4. Compáralo en tiempo constante con `x-bold-signature`.

`verifyWebhookSignature(rawBody, header, secretKey)` de `bold-core.ts` hace exactamente esto. Si falla con una firma que parece correcta, casi siempre es: cuerpo ya parseado y re-serializado, llave de otro ambiente (pruebas vs producción) o espacios/saltos agregados por un proxy.

Cómo leer el cuerpo crudo: Express `express.raw()` en esa ruta; Next `await req.arrayBuffer()`; Cloudflare `await request.arrayBuffer()`; Fastify/Nest con `rawBody` habilitado.

## Respuesta y reintentos

- Responde **200** de inmediato (máx. ~2 s). Cualquier otro código dispara reintentos: hasta 5 (a los 15 min, 1 h, 4 h, 8 h y 24 h del intento inicial).
- Responde 200 también a eventos válidos que no te interesan (otra referencia, evento ya aplicado). Responde 401 solo a firma inválida.

## Idempotencia

Bold puede enviar varias notificaciones del mismo pago. `applyPayment` ya cubre: mismo estado → sin efecto; `approved` solo puede pasar a `voided`; `voided` es terminal; la actualización es condicional. Ejecuta los efectos de negocio solo cuando el cambio de estado realmente ocurrió.

## Mapeo de eventos

| Evento | Estado interno |
|---|---|
| `SALE_APPROVED` | `approved` |
| `SALE_REJECTED` | `rejected` (el cliente puede reintentar y quedar `approved`) |
| `VOID_APPROVED` | `voided` (anulación/devolución) |
| `VOID_REJECTED` | sin cambio |

## Probar localmente

Expón tu servidor con un túnel (cloudflared, ngrok…) y registra esa URL en el webhook de **pruebas**, o usa el botón **Probar el webhook** del comprobante de una venta de prueba (ver [pruebas-y-produccion.md](pruebas-y-produccion.md)).
