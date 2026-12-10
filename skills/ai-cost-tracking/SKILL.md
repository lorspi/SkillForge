---
name: ai-cost-tracking
description: Instala en cualquier proyecto un seguimiento de lo que cuesta desarrollarlo con IA, en una carpeta .costos/ que se actualiza sola y sirve para cotizar el trabajo. Lee los tokens reales de las sesiones de Claude Code (subagentes incluidos, con historial que sobrevive al borrado de transcripciones) y permite registrar el uso de cualquier otra IA (Codex, Gemini, Cursor, Kiro, Copilot, chats web…) con un comando; lo valora con tarifas públicas editables y genera RESUMEN.md por día, modelo, herramienta, sesión y etiqueta. Scripts Node sin dependencias; hook Stop en Claude Code y regla en AGENTS.md para las demás IAs. Úsala cuando pidan "llevar los costos de IA", "cuánto cuesta desarrollar con IA", "contador de tokens o créditos del proyecto", "carpeta .costos", "estimar el costo de desarrollo con IA para cotizar" o "seguimiento de consumo de Claude/Codex/Cursor".
inclusion: manual
---

# Seguimiento de costos de IA del proyecto (`.costos/`)

Deja instalado en el proyecto un seguimiento del costo de desarrollarlo con IA. Patrón probado en
producción: Claude Code se lee solo desde sus transcripciones locales; el resto de herramientas se anotan con
un comando. Todo se valora con tarifas públicas y queda en un resumen legible que se actualiza al final de
cada turno de trabajo.

```
Claude Code ── transcripciones locales ──┐
                                         ├─▶ calcular.mjs ──▶ RESUMEN.md  (personas)
Otras IAs ── registrar.mjs ─▶ uso-manual ┘        │           resumen.json (herramientas)
                                  tarifas.json ───┘
```

## Qué se instala (`assets/costos/` → `<proyecto>/.costos/`)

| Archivo | Para qué |
|---|---|
| `calcular.mjs` | Lee las fuentes, actualiza el libro y genera el resumen. Node 18+, sin dependencias |
| `registrar.mjs` | Añade una entrada manual (tokens, monto o créditos) y recalcula |
| `config.json` | Nombre del proyecto, moneda, zona horaria, fuentes activas, USD por crédito |
| `tarifas.json` | Precio por millón de tokens de cada modelo (**hay que completarlo y confirmarlo**) |
| `registro.jsonl` y `RESUMEN.md`, `resumen.json`, `uso-manual.jsonl` | Los crea el script al correr |

Cómo calcula, formato del libro y límites: [references/como-se-calcula.md](references/como-se-calcula.md).

## Reglas

1. **Estimación a precio de API, dicha como tal.** No es lo que cobra un plan de suscripción ni incluye
   tiempo humano; el resumen ya lo dice y no se debe presentar como factura.
2. **Nunca inventar consumo ni tarifas.** Los tokens salen de transcripciones, de un contador de la
   herramienta o de la persona; las tarifas, de la página oficial de precios del proveedor (consultada ahora).
   Si no se pueden obtener, se pregunta.
3. **No tocar lo que ya existe**: fusionar con `.claude/settings.json`, `AGENTS.md` y `package.json` existentes;
   no sobrescribir un `.costos/` previo ni sus datos.
4. **Solo Claude Code es automático.** Con otras IAs el consumo lo registra alguien; explíquelo al usuario.
5. **No commitear** a menos que lo pidan.

## Instalación (haga esto)

### 1. Preguntar (lo que no se sepa)

- Nombre del proyecto (para el encabezado del resumen).
- ¿Qué IAs se usan o usarán? (decide hook, reglas y tarifas a completar).
- ¿`.costos/` se versiona o se ignora? Si el repositorio es público o lo ve el cliente, quizá no deba mostrarse
  cuánto cuesta la IA. Recomendación: versionar si el repositorio es del equipo.
- ¿Ya hay un `.costos/` o algún seguimiento previo? Revíselo antes de tocar nada.

### 2. Comprobar el entorno

`node -v` debe ser 18 o superior. Sin Node, dígaselo al usuario (los scripts son JS; puede portarse a
Python, pero no es lo previsto) y deténgase a preguntar.

### 3. Copiar y configurar

1. Copie `assets/costos/*` a `<proyecto>/.costos/` (sin pisar archivos que ya existan).
2. En `config.json`: `proyecto`; `zonaHoraria` (p. ej. `America/Bogota`; vacío = la del sistema); `locale` y
   `moneda` si no son es-CO / USD.

### 4. Tarifas

Para **cada modelo que se use** (Claude: el id que aparece en las transcripciones; otras IAs: el que reporten):
busque la tarifa vigente en la página de precios oficial del proveedor y complete `tarifas.json`, con la fecha
en `consultadas`. Detalle y reglas de caché en [references/otras-ias.md](references/otras-ias.md#tarifas).
Pida al usuario que **confirme** las cifras. El resumen avisa de los modelos sin tarifa.

### 5. Automatizar según la herramienta

Detalle en [references/instalacion-por-herramienta.md](references/instalacion-por-herramienta.md).

- **Claude Code**: hook `Stop` en `.claude/settings.json` que ejecuta
  `node "$CLAUDE_PROJECT_DIR/.costos/calcular.mjs" --silencioso` (fusionar con los hooks existentes).
- **Cualquier otra IA**: pegar `assets/regla-agentes.md` en el archivo de reglas que lea
  (`AGENTS.md`, `GEMINI.md`, `.kiro/steering/`, `.cursor/rules/`, `.github/copilot-instructions.md`…).
  Si hay `CLAUDE.md` que no lee `AGENTS.md`, añada la misma regla o una referencia.
- Si hay `package.json`: script `"costos": "node .costos/calcular.mjs"`.
- Enlace al resumen en el `README.md` del proyecto (una línea) si el usuario lo quiere.
- Git: según lo decidido (versionar o añadir `.costos/` al `.gitignore`).

### 6. Primera ejecución y verificación

1. `node .costos/calcular.mjs` y mostrar el total y las tablas.
2. Claude Code: ¿aparecen llamadas? Si dice «no hay llamadas», la carpeta de transcripciones no se encontró o aún
   no hay sesiones: revise `config.json → claude.carpetas`.
3. Otras IAs: probar `node .costos/registrar.mjs --herramienta prueba --usd 0.01 --nota "prueba"`, comprobar que
   aparece y **eliminar esa línea de `uso-manual.jsonl`**; volver a calcular.
4. Si el proyecto ya tenía historia, avise que lo que Claude Code borró antes de instalar no se recupera y ofrezca
   registrar una estimación manual.

### 7. Explicarle al usuario (breve)

- Qué se actualiza solo (Claude Code) y qué no (el resto: `registrar.mjs`).
- Dónde está el resumen y qué significan «incluye caché» y «estimación a precio de API».
- Cómo registrar otra IA (`references/otras-ias.md`) y cómo actualizar tarifas.

## Uso diario

- Claude Code: nada que hacer; el resumen se actualiza al final de cada turno.
- Otras IAs: al terminar una sesión o fase, `node .costos/registrar.mjs --herramienta … --modelo … --entrada … --salida … --etiqueta "fase"`.
- Recalcular a mano: `node .costos/calcular.mjs`.
- Cotizar: el total y la tabla por día/etiqueta de `RESUMEN.md`; añadir el margen y el tiempo humano aparte.

## Archivos de la skill

| Archivo | Contenido |
|---|---|
| `assets/costos/` | Los scripts y la configuración que se copian al proyecto |
| `assets/regla-agentes.md` | Regla lista para pegar en `AGENTS.md` y equivalentes |
| `references/instalacion-por-herramienta.md` | Hook de Claude, reglas por herramienta, historial y Git |
| `references/otras-ias.md` | De dónde sacar los tokens de otras IAs, cómo registrarlos y cómo completar tarifas |
| `references/como-se-calcula.md` | Fórmula, deduplicación, libro, límites |
