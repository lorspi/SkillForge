# Pruebas, producción y problemas frecuentes

## Sandbox (llaves de pruebas)

- Usa las llaves de **pruebas**; el checkout muestra una etiqueta amarilla "Modo de pruebas".
- **No hay webhooks automáticos ni correos.** Para probar el webhook: en el comprobante de la venta de prueba usa **Probar el webhook** e ingresa tu URL (con túnel si es local). Para el resto del flujo, la consulta a la API de estado ya lo cubre.
- Las referencias de órdenes de prueba se eliminan tras ~12 h.
- Datos de prueba (con otros datos, toda transacción simulada se rechaza):

| Método | Dato | Resultado |
|---|---|---|
| Tarjeta VISA | `4111 1111 1111 1111` | Aprobada |
| Tarjeta MasterCard | `5100 0100 0000 0015` | Aprobada |
| Tarjeta | `4970 1100 0000 0062` | Rechazada |
| Tarjeta | `5204 7300 0000 8404` | Fallida |
| PSE | banco "BANCO QUE APRUEBA" | Aprobada |
| PSE | banco "BANCO QUE RECHAZA" | Rechazada |
| PSE | banco "BANCO QUE SIMULA UN ERROR" | Fallida |

Las demás casillas (nombre, vencimiento futuro, CVV, documento) pueden ser cualquier valor válido. Verifica los datos vigentes en la documentación de Bold si algo cambió.

### Plan de pruebas mínimo

1. Pago aprobado con VISA → la página de resultado pasa de "confirmando" a "aprobado".
2. Rechazado y fallido → mensaje y reintento.
3. PSE aprobado (queda `PENDING` un momento).
4. Cerrar el checkout sin pagar → la orden queda `pending` (y la limpieza la elimina).
5. Webhook con firma válida, con firma inválida (debe dar 401), repetido (sin efectos dobles), con referencia ajena (200 y ignorado).
6. Intentar pagar con monto manipulado en el navegador → el servidor lo rechaza o la firma no coincide.

## Paso a producción

1. En el panel de Bold, solicita la **activación de llaves de producción** y completa la certificación.
2. Reemplaza `BOLD_API_KEY` y `BOLD_SECRET_KEY` por las de producción en el entorno de producción (las dos a la vez).
3. Registra el webhook de **producción** (el de pruebas no aplica).
4. Haz una compra real de monto mínimo y verifica orden, webhook y efectos de negocio.
5. Anula esa venta de prueba desde el panel si corresponde y confirma que llega `VOID_APPROVED`.

## Errores frecuentes

| Síntoma | Causa probable | Solución |
|---|---|---|
| El checkout da error de firma/integridad | Monto distinto al firmado (formato), `currency` distinta, o llave secreta de otro ambiente | Firmar con el mismo texto de `amount`; usar el mismo ambiente en ambas llaves |
| 401 "Firma no válida" en el webhook | Cuerpo parseado antes de verificar; llave de otro ambiente; proxy que altera el cuerpo | Leer el cuerpo crudo; revisar la llave en el entorno que recibe el webhook |
| La orden queda `pending` para siempre | Webhook sin registrar o URL inaccesible; en pruebas no hay webhooks | Registrar el webhook; probar con "Probar el webhook"; confirmar que el endpoint de estado consulta la API |
| La consulta de estado da `NO_TRANSACTION_FOUND` | Muy pronto tras el retorno | Seguir sondeando; es normal los primeros segundos |
| La consulta devuelve 401 | Se usó la llave secreta o de otro ambiente | Usar la llave de **identidad** del mismo ambiente |
| El botón no abre nada | Script bloqueado (adblock) o `BoldCheckout` no cargado | Mensaje de error claro; probar sin extensiones |
| Eventos de ventas que no son tuyas | La cuenta Bold recibe otras ventas en el mismo webhook | Ignorar por prefijo de `reference` y responder 200 |
| Bold reintenta el mismo evento | No se respondió 200 a tiempo | Responder rápido; procesar en segundo plano; idempotencia |
| Entrega duplicada | Efecto de negocio ejecutado en cada evento | Ejecutarlo solo si `applyPayment` cambió el estado |
