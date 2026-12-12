# Panel de Bold, llaves y parámetros del checkout

## Llaves de integración

Panel de Bold → **Integraciones → Llaves de integración → Botón de pagos → Activar llaves**.

| Llave | Dónde vive | Para qué |
|---|---|---|
| **Llave de identidad** (API key) | Pública: va al navegador | Identifica el comercio en el checkout y autentica la consulta de estado |
| **Llave secreta** | **Solo servidor** | Firma de integridad y verificación del webhook |

- Cada una existe en versión **pruebas** y **producción**. Las dos deben ser del mismo ambiente o el pago falla.
- Producción requiere solicitar la activación y pasar el proceso de certificación de Bold.
- Si una llave se filtra, revócala en el panel (se genera un par nuevo) y actualiza los secretos. Soporte: soporte.online@bold.co.

## Parámetros de `new BoldCheckout({...})`

Obligatorios (todos como texto): `orderId`, `amount`, `currency` (`COP`), `apiKey` (identidad), `integritySignature`, `redirectionUrl`; `description` recomendado.

- **orderId**: único por intento de pago; letras, números, `_` y `-`.
- **amount**: `"0"` significa "monto no definido" (el cliente lo digita en Bold). Si lo defines, va firmado.
- **integritySignature**: SHA-256 hex de `{orderId}{amount}{currency}{llaveSecreta}` (concatenación sin separadores).

Opcionales: `tax` (`vat-19` o `consumption`), `originUrl` (botón "volver al comercio"), `expirationDate` (epoch en milisegundos), `renderMode: 'embedded'` (modal en tu página en vez de redirigir), `customerData` y `billingAddress` (**JSON.stringify** de objetos con email, fullName, phone, dialCode, documentNumber, documentType / address, zipCode, city, state, country), `extraData1`, `extraData2`.

Métodos de la instancia: `open()`, `getConfig(key)`, `updateConfig(key, value)` (valores siempre texto).

> Ante cualquier duda sobre un parámetro opcional, verifica en https://developers.bold.co (integración personalizada del Botón de pagos); no lo supongas.

## Retorno

Bold redirige a `redirectionUrl` agregando `bold-order-id` y `bold-tx-status`. Úsalos solo para saber qué orden consultar.

## Estados de una transacción en Bold

En proceso: `PROCESSING`, `PENDING` (PSE). Finales: `APPROVED`, `REJECTED`, `FAILED`, `VOIDED`. La consulta de estado puede responder `NO_TRANSACTION_FOUND` justo tras volver del checkout: trátalo como "pendiente".

## Consulta de estado (respaldo del webhook)

`GET https://payments.api.bold.co/v2/payment-voucher/{orderId}` con `Authorization: x-api-key {llave_de_identidad}`.
Disponible ~10 minutos después del pago y durante 24 h; solo para Botón de pagos. Campos útiles: `payment_status`, `transaction_id`, `total`, `payment_method`, `payer_email`, `reference_id`.
