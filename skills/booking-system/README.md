# Skill: sistema de agendamiento multi-paso

Instrucciones para que una IA implemente, en cualquier proyecto React + TypeScript, un flujo de agendamiento
de citas dentro de un drawer: datos del cliente → fecha y hora → confirmación → éxito. No depende del diseño
visual ni del proveedor de calendario: el backend solo tiene que exponer dos endpoints
(`GET /availability` y `POST /bookings`), así que sirve con Google Calendar, Outlook, Cal.com, Calendly o una
base de datos propia. El punto de entrada es [SKILL.md](SKILL.md).

> ¿Usas Cal.com y quieres la integración completa (proxy, caché, correos propios)? Mira
> [calcom-headless-booking](../calcom-headless-booking).

## Qué cubre

- Tipos y contratos, cliente API y utilidades de zona horaria (UTC en todo el flujo, sin librerías extra).
- Orquestador con state machine, pasos del wizard, vista de éxito, drawer y botón de apertura.
- Contrato REST del backend, con verificación de disponibilidad al crear la reserva.
- Accesibilidad WCAG 2.1 AA, Turnstile opcional, checklist y tabla de personalización por proyecto.

## Requisitos

React 18+, TypeScript, Tailwind CSS y shadcn/ui (Sheet, Calendar, Button, Skeleton, Select, Input),
`date-fns` y `lucide-react`. Un backend que implemente los dos endpoints.

## Instalar

Copia la carpeta `booking-system` completa:

| Herramienta | Dónde |
|---|---|
| Claude Code | `~/.claude/skills/` (todos tus proyectos) o `.claude/skills/` del proyecto |
| Kiro | `.kiro/skills/` del proyecto |
| Codex CLI y otras con Agent Skills | `~/.agents/skills/` o `.agents/skills/` del proyecto (o la carpeta de skills que use la herramienta) |
| Cursor, Windsurf, Copilot, Gemini u otras sin skills | Copia la carpeta al proyecto y en el chat di: «Lee `booking-system/SKILL.md` y síguelo para agregar el agendamiento de citas». También puedes referenciarla desde `AGENTS.md` o las reglas del proyecto. |

Más detalles por herramienta en las [instrucciones de uso](../../Instrucciones.md).

## Usar

Pídele algo como «Agrega un botón de "Agendar cita" con selección de fecha y hora usando la skill
booking-system» o «Implementa el flujo de reservas y el backend de disponibilidad con Google Calendar».
