# Skill: seguimiento de costos de IA del proyecto

Instrucciones y scripts para que una IA instale en cualquier proyecto una carpeta `.costos/` que lleva el
costo de desarrollarlo con IA: tokens reales de **Claude Code** leídos solos, y el uso de **cualquier otra IA**
(Codex, Gemini, Cursor, Kiro, Copilot, chats web…) anotado con un comando. Se valora con tarifas públicas
editables y deja un `RESUMEN.md` por día, modelo, herramienta, sesión y etiqueta, útil para cotizar. El punto de
entrada es [SKILL.md](SKILL.md).

## Qué cubre

- Lectura de las transcripciones locales de Claude Code, subagentes incluidos, con deduplicación.
- Libro de llamadas (`registro.jsonl`) que **conserva el historial** aunque Claude Code borre transcripciones viejas.
- Registro manual para otras IAs: tokens, monto fijo o créditos.
- Tarifas por modelo en un JSON; cambiar una tarifa recalcula todo el historial.
- Aviso de modelos sin tarifa (no se suman en silencio como cero).
- Hook `Stop` para Claude Code y una regla lista para `AGENTS.md`, `GEMINI.md`, Kiro, Cursor y Copilot.

## Archivos

```text
ai-cost-tracking/
├── SKILL.md                  Reglas y pasos de instalación
├── references/               Instalación por herramienta · otras IAs y tarifas · cómo se calcula
└── assets/
    ├── costos/               calcular.mjs · registrar.mjs · config.json · tarifas.json
    └── regla-agentes.md      Regla para el archivo de instrucciones de cualquier IA
```

## Requisitos

- Node 18 o superior en la máquina de desarrollo (los scripts no tienen dependencias).
- Para completar las tarifas, acceso a las páginas de precios oficiales de cada proveedor.

## Instalar

Copia la carpeta `ai-cost-tracking` completa:

| Herramienta | Dónde |
|---|---|
| Claude Code | `~/.claude/skills/` (todos tus proyectos) o `.claude/skills/` del proyecto |
| Kiro | `.kiro/skills/` del proyecto |
| Codex CLI y otras con Agent Skills | `~/.agents/skills/` o `.agents/skills/` del proyecto (o la carpeta de skills que use la herramienta) |
| Cursor, Windsurf, Copilot, Gemini u otras sin skills | Copia la carpeta al proyecto y en el chat di: «Lee `ai-cost-tracking/SKILL.md` y síguelo para instalar el seguimiento de costos de IA». También puedes referenciarla desde `AGENTS.md` o las reglas del proyecto. |

Más detalles por herramienta en las [instrucciones de uso](../../Instrucciones.md).

## Usar

Pídele a tu IA: «Usa la skill ai-cost-tracking para llevar los costos de IA de este proyecto». Te preguntará
el nombre del proyecto, qué IAs usas y si `.costos/` se versiona; completará las tarifas con los precios
oficiales vigentes (que debes confirmar) y dejará todo funcionando. Con Claude Code no tienes que hacer nada
más; con otras IAs, al terminar una sesión registra su consumo con `node .costos/registrar.mjs`.

Es una **estimación a precio de API**: no refleja lo que cobra un plan de suscripción ni incluye tiempo humano.
