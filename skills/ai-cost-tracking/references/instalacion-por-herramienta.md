# Instalación y automatización por herramienta

El seguimiento tiene dos mitades independientes:

1. **Entrada de datos**: de dónde salen los tokens (transcripciones de Claude Code o registro manual).
2. **Disparo**: qué hace que `calcular.mjs` corra (hook, regla para la IA o comando a mano).

## Claude Code (automático)

Claude Code guarda cada sesión en `~/.claude/projects/<ruta-del-proyecto>/*.jsonl` con los tokens reales
de cada llamada (subagentes en `…/<sesión>/subagents/`). `calcular.mjs` los lee solo: no hay que registrar nada.

Hook `Stop` (recalcula al final de cada respuesta). En `.claude/settings.json` del proyecto, **fusionando**
con lo que ya haya (no sobrescriba otros hooks ni otras claves):

```json
{
  "hooks": {
    "Stop": [
      { "hooks": [ { "type": "command", "command": "node \"$CLAUDE_PROJECT_DIR/.costos/calcular.mjs\" --silencioso", "timeout": 30 } ] }
    ]
  }
}
```

- `--silencioso` evita ruido en cada turno; quítelo si quiere ver la línea del total.
- Si el equipo no debe compartir la configuración, use `.claude/settings.local.json` (no se versiona).
- Si ya existe un bloque `"Stop"`, añada el objeto al arreglo existente.
- La ruta se detecta sola (`ruta del proyecto` con lo no alfanumérico cambiado por `-`). Si el proyecto se movió de
  carpeta o se trabaja desde otra ruta, añada las carpetas de transcripciones en `config.json → claude.carpetas`.
- Un worktree de Claude Code (`<proyecto>/.claude/worktrees/x`) se suma solo.
- **Historial**: Claude Code borra transcripciones antiguas (por defecto a los ~30 días, ajustable con
  `cleanupPeriodDays`). Por eso `calcular.mjs` copia cada llamada a `registro.jsonl`: lo ya registrado se
  conserva. Lo que ya se borró antes de instalar el seguimiento **no se puede recuperar**; si importa, estímelo y
  regístrelo a mano con `registrar.mjs`.
- Claude Code dentro de un IDE (extensión de VS Code, Kiro, etc.) usa las mismas transcripciones.

## Cualquier otra IA (Codex CLI, Gemini CLI, Cursor, Kiro, Copilot, Antigravity, OpenCode, Aider, chats web…)

No hay un formato común de transcripciones ni todas exponen tokens, así que el camino universal es el
**registro manual** (`registrar.mjs`) más una **regla** en el archivo de instrucciones que esa herramienta lea
(`assets/regla-agentes.md`):

| Herramienta | Dónde poner la regla |
|---|---|
| Codex CLI, OpenCode, Amp y otras que leen `AGENTS.md` | `AGENTS.md` |
| Claude Code | `CLAUDE.md` (puede decir «Lee AGENTS.md») |
| Kiro | `.kiro/steering/costos.md` |
| Cursor | `.cursor/rules/costos.mdc` (con `alwaysApply: true`) |
| GitHub Copilot | `.github/copilot-instructions.md` |
| Gemini CLI | `GEMINI.md` |
| Antigravity y otras | el archivo de reglas del proyecto que use |

La regla le pide a la IA ejecutar `calcular.mjs` al terminar y, si conoce el consumo real, registrarlo. Una IA
**no siempre sabe cuántos tokens consumió**: lo fiable es el contador de la propia herramienta o el panel de
facturación del proveedor. Vea [otras-ias.md](otras-ias.md) para saber de dónde sacar esas cifras.

## Sin automatización

`node .costos/calcular.mjs` a mano cuando se quiera, o como script del proyecto
(`"costos": "node .costos/calcular.mjs"` en `package.json`; en proyectos sin Node, un alias o la línea en el README).

## Git

Decida con el usuario si `.costos/` se versiona:

- **Versionar** (recomendado si el repositorio es del equipo): el resumen queda en el historial y viaja con el
  proyecto. `registro.jsonl` solo crece al final, así que los diffs son pequeños.
- **Ignorar** (`.costos/` en `.gitignore`): si el repositorio es público o lo ve el cliente y no debe verse
  cuánto cuesta la IA. Entonces el historial vive solo en esa máquina.
- Un commit por trabajo que incluya `.costos/` evita que el resumen quede desfasado.
