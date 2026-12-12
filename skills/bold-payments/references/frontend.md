# Frontend

`assets/frontend/bold-checkout.ts` no tiene dependencias y expone:

- `loadBold()` — carga una sola vez `https://checkout.bold.co/library/boldPaymentButton.js`; si falla (bloqueador de anuncios, sin red) lanza un error con un mensaje para el usuario y permite reintentar.
- `startPayment(createUrl, body)` — llama a tu `POST` de creación, recibe la configuración firmada, instancia `BoldCheckout` y llama `open()`.
- `readReturn()` — lee `bold-order-id` y `bold-tx-status` de la URL de retorno.
- `pollOrderStatus(statusUrl, onUpdate)` — sondea tu `GET` de estado cada 5 s (máx. 24 intentos ≈ 2 min) hasta que deje de estar `pending`.

## Botón de pago (cualquier framework)

```ts
import { startPayment } from './bold-checkout';

async function onPay(amount: number) {
  setLoading(true);
  try { await startPayment('/api/payments', { amount, description: 'Mi producto' }); }
  catch (e) { showError(e.message); setLoading(false); } // si abre Bold, la página se va; solo restablece en error
}
```

Valida el monto en el formulario para dar feedback inmediato, pero recuerda que la validación real es la del servidor.

## Página de resultado (`redirectionUrl`)

1. Lee `bold-order-id` con `readReturn()`. Si no existe, muestra el flujo normal.
2. Llama a `pollOrderStatus('/api/payments/' + orderId, …)` y renderiza según estado:
   - `pending` → "Confirmando tu pago…" (con indicador de progreso)
   - `approved` → éxito; es aquí (o en el servidor) donde muestras recibo/siguiente paso
   - `rejected` / `failed` → mensaje claro y botón para reintentar
   - `voided` → "Pago anulado"
   - tras agotar los intentos aún `pending` → "Seguimos esperando la confirmación; puedes cerrar esta página, te avisaremos / vuelve a consultar en unos minutos" (el webhook puede tardar).
3. No marques nada como pagado por el solo parámetro `bold-tx-status`.

Con React Query/SWR puedes reemplazar `pollOrderStatus` por `refetchInterval` mientras el estado sea `pending`.

## Modal embebido

Agrega `renderMode: 'embedded'` a la configuración para abrir el checkout como modal sin salir del sitio; igual conserva la `redirectionUrl` y la página de resultado.
