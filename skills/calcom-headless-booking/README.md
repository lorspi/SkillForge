# Skill: reservas headless con Cal.com

Instrucciones para que una IA implemente un sistema de reservas sobre la Platform API v2 de Cal.com con la
interfaz 100 % propia (sin iframes ni widgets de Cal.com) y correos con tu marca. El punto de entrada es
[SKILL.md](SKILL.md).

```
Frontend React ──▶ Proxy Worker (Cloudflare) ──▶ Cal.com API v2
                    · caché KV de disponibilidad
                    · circuit breaker ante 429
Cal.com webhooks ──▶ Webhook Worker (Cloudflare) ──▶ Resend (correos con tu marca)
```

## Qué cubre

- **Frontend:** drawer responsivo multi-paso (a la derecha en escritorio, abajo en móvil) con TanStack Query,
  Zod y react-hook-form, estado persistido en `sessionStorage` y accesibilidad completa.
- **Proxy:** la API Key de Cal.com nunca llega al navegador; CORS por origen, caché de disponibilidad de
  5 min y pausa de 60 min si Cal.com responde 429.
- **Webhook:** verificación de firma HMAC-SHA256 y correos de confirmación y cancelación vía Resend, con
  reintento.
- Configuración de Cal.com, Resend y Wrangler, variables de entorno, errores comunes de la API y estrategia
  de pruebas.

## Requisitos

- Cuentas en Cal.com (con al menos un Event Type), Cloudflare (sirve el plan gratis) y Resend (con dominio
  verificado).
- Proyecto React + TypeScript con Tailwind CSS y shadcn/ui.

## Instalar

Copia la carpeta `calcom-headless-booking` completa:

| Herramienta | Dónde |
|---|---|
| Claude Code | `~/.claude/skills/` (todos tus proyectos) o `.claude/skills/` del proyecto |
| Kiro | `.kiro/skills/` del proyecto |
| Codex CLI y otras con Agent Skills | `~/.agents/skills/` o `.agents/skills/` del proyecto (o la carpeta de skills que use la herramienta) |
| Cursor, Windsurf, Copilot, Gemini u otras sin skills | Copia la carpeta al proyecto y en el chat di: «Lee `calcom-headless-booking/SKILL.md` y síguelo para integrar las reservas con Cal.com». También puedes referenciarla desde `AGENTS.md` o las reglas del proyecto. |

Más detalles por herramienta en las [instrucciones de uso](../../Instrucciones.md).

## Usar

Pídele algo como «Integra Cal.com con la skill calcom-headless-booking: quiero que la gente agende desde un
drawer con mi diseño y reciba correos con mi marca». Las claves de Cal.com y Resend van como secretos de
Wrangler (`wrangler secret put`), nunca en archivos del repositorio.
