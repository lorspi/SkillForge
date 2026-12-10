<!-- Pegar en AGENTS.md (y en CLAUDE.md, .kiro/steering/, .cursor/rules/, .github/copilot-instructions.md o el archivo de reglas que lea la herramienta) -->

## Costos de IA del proyecto

Este proyecto lleva el seguimiento de lo que cuesta desarrollarlo con IA en `.costos/` (resumen en `.costos/RESUMEN.md`).

- Al terminar un bloque de trabajo (una tarea completa, no cada mensaje), ejecuta `node .costos/calcular.mjs` y deja los archivos de `.costos/` en el mismo commit que el trabajo.
- Si la herramienta que usas **no es Claude Code** y te muestra el consumo de la sesión (por ejemplo `/status`, `/stats` o un panel de uso), registra ese consumo con:
  `node .costos/registrar.mjs --herramienta <nombre> --modelo <modelo> --entrada <n> --salida <n> [--cache-lectura <n>] [--etiqueta "<fase>"]`
  Si no conoces los tokens reales, **no los inventes**: pídeselos a la persona o deja constancia con una nota.
- No edites a mano `RESUMEN.md`, `resumen.json` ni `registro.jsonl`: se regeneran. Las tarifas están en `.costos/tarifas.json`.
