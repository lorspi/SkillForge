# Skill: pagos con Wompi y Convex

Instrucciones para que una IA integre [Wompi](https://wompi.com), la pasarela de pagos colombiana de
Bancolombia (tarjetas, PSE, Nequi), en un proyecto React con backend Convex. El punto de entrada es
[SKILL.md](SKILL.md); los detalles de cada parte están en [references/](references/).

## Qué cubre

- Variables de entorno, tabla de pagos y estados del pago.
- Referencia de pago y firma de integridad SHA-256 generadas en el servidor.
- Widget de checkout (WidgetCheckout) y componente de compra en React.
- Webhook HTTP en Convex con verificación del checksum de Wompi.
- Sandbox vs. producción, tarjetas de prueba, checklist y errores comunes.

## Archivos

- `SKILL.md` — flujo completo y reglas de la integración.
- `references/payments-backend.md` — action de Convex para crear la referencia y la firma.
- `references/webhook-handler.md` — endpoint del webhook y procesamiento del pago.
- `references/widget-helper.md` — helper para abrir el widget de Wompi.
- `references/purchase-component.md` — componente de compra en React.

## Requisitos

- Cuenta de comercio en Wompi (sandbox o producción): https://comercios.wompi.co
- Proyecto Convex configurado y frontend React (Vite u otro bundler).

## Instalar

Copia la carpeta `wompi-payments` completa:

| Herramienta | Dónde |
|---|---|
| Claude Code | `~/.claude/skills/` (todos tus proyectos) o `.claude/skills/` del proyecto |
| Kiro | `.kiro/skills/` del proyecto |
| Codex CLI y otras con Agent Skills | `~/.agents/skills/` o `.agents/skills/` del proyecto (o la carpeta de skills que use la herramienta) |
| Cursor, Windsurf, Copilot, Gemini u otras sin skills | Copia la carpeta al proyecto y en el chat di: «Lee `wompi-payments/SKILL.md` y síguelo para integrar los pagos con Wompi; consulta `references/` cuando necesites detalles». También puedes referenciarla desde `AGENTS.md` o las reglas del proyecto. |

Más detalles por herramienta en las [instrucciones de uso](../../Instrucciones.md).

## Usar

Pídele algo como «Integra Wompi con la skill wompi-payments para cobrar los planes en COP». La clave
pública y los secretos de integridad y de eventos (`WOMPI_PUBLIC_KEY`, `WOMPI_INTEGRITY_SECRET`,
`WOMPI_EVENTS_SECRET`) van en las variables de entorno de Convex; los secretos nunca deben llegar al frontend
ni al repositorio.
