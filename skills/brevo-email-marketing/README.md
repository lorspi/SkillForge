# Skill: email marketing con Brevo

Instrucciones para que una IA implemente, en cualquier proyecto web, la captación de contactos con Brevo y
doble confirmación: newsletter, lista de espera, recursos descargables o cualquier formulario de suscripción. La IA escribe el código y guía paso a paso en lo que requiere
tu cuenta. El punto de entrada es [SKILL.md](SKILL.md).

## Instalar

Copia la carpeta `brevo-email-marketing` completa:

| Herramienta | Dónde |
|---|---|
| Claude Code | `~/.claude/skills/` (todos tus proyectos) o `.claude/skills/` del proyecto |
| Codex CLI y otras con Agent Skills | `~/.agents/skills/` o `.agents/skills/` del proyecto (o la carpeta de skills que use la herramienta) |
| Cursor, Windsurf, Copilot, Gemini u otras sin skills | Copia la carpeta al proyecto y en el chat di: «Lee `brevo-email-marketing/SKILL.md` y síguelo para conectar el formulario de newsletter a Brevo». También puedes referenciarla desde `AGENTS.md` o las reglas del proyecto. |

## Usar

Pídele algo como «Conecta el formulario de newsletter a Brevo» o «Agrega una lista de espera con Brevo».
Necesitas Node 18+ solo para correr `scripts/brevo.mjs` (configura Brevo con tu clave sin que la IA la vea).
