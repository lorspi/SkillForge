# Skill: pagos con Bold (Botón de pagos)

Instrucciones y código base para que una IA integre [Bold](https://bold.co), la pasarela de pagos colombiana
(tarjetas, PSE, Nequi, Botón Bancolombia, QR), con la **integración personalizada del Botón de pagos** en cualquier
proyecto web. Es independiente del framework y de la base de datos. El punto de entrada es [SKILL.md](SKILL.md).

## Qué cubre

- Llaves de identidad y secreta, ambientes de pruebas y producción.
- Orden pendiente en el servidor, monto validado y firma de integridad SHA-256.
- Carga del script `BoldCheckout` y apertura del checkout (redirección o modal).
- Webhook con verificación HMAC-SHA256 (`x-bold-signature`), reintentos e idempotencia.
- Consulta de estado por API como respaldo, y página de resultado con sondeo.
- Máquina de estados segura (aprobada → anulada; eventos tardíos o repetidos sin efecto).
- Adaptadores: Cloudflare Pages + D1, Express, Next.js; esquema SQL; pruebas en sandbox y paso a producción.

## Archivos

```text
bold-payments/
├── SKILL.md                    Principios, flujo, pasos y checklist
├── references/                 Llaves y parámetros · backend · webhook · frontend · pruebas y producción
└── assets/
    ├── backend/                bold-core.ts (cripto, validación, estados) · bold-service.ts (orden, webhook, estado)
    ├── frontend/               bold-checkout.ts (loader, startPayment, sondeo)
    ├── adapters/               Cloudflare Pages + D1 · Express · Next.js
    ├── schema.sql              Tabla de órdenes
    └── env.example             Variables de entorno
```

## Requisitos

- Cuenta de comercio en Bold con las llaves de integración del Botón de pagos (pruebas para empezar).
- Un backend donde guardar la llave secreta (no sirve un sitio 100 % estático sin servidor).
- Los `.ts` usan solo Web Crypto y `fetch` (Node 18+, Workers, Deno, Bun); se pueden pasar a JS quitando los tipos.

## Instalar

Copia la carpeta `bold-payments` completa:

| Herramienta | Dónde |
|---|---|
| Claude Code | `~/.claude/skills/` (todos tus proyectos) o `.claude/skills/` del proyecto |
| Kiro | `.kiro/skills/` del proyecto |
| Codex CLI y otras con Agent Skills | `~/.agents/skills/` o `.agents/skills/` del proyecto (o la carpeta de skills que use la herramienta) |
| Cursor, Windsurf, Copilot, Gemini u otras sin skills | Copia la carpeta al proyecto y en el chat di: «Lee `bold-payments/SKILL.md` y síguelo para integrar pagos con Bold». También puedes referenciarla desde `AGENTS.md` o las reglas del proyecto. |

Más detalles por herramienta en las [instrucciones de uso](../../Instrucciones.md).

## Usar

Pídele a tu IA: «Usa la skill bold-payments para integrar pagos con Bold en este proyecto». Te preguntará qué
cobras, el backend y la base de datos, y el prefijo de las órdenes. Las llaves las guardas tú en tu gestor de
secretos o `.env` local: no las pegues en el chat.

## Seguridad

La llave secreta solo vive en el servidor; el monto lo fija el servidor; el estado real sale del webhook o de la
API de Bold, nunca de los parámetros de la URL de retorno. La skill no incluye llaves ni datos de ningún comercio.

> Verifica los detalles vigentes (tarjetas de prueba, parámetros) en https://developers.bold.co: Bold puede cambiarlos.
