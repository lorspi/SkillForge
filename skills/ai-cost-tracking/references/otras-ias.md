# Cómo obtener los tokens de otras IAs

`registrar.mjs` necesita, por entrada, **modelo + tokens** (o un monto en dinero). Fuentes habituales
(los comandos y paneles cambian con las versiones: verifíquelos en la herramienta que use):

| Herramienta | Dónde ver el consumo |
|---|---|
| Codex CLI | `/status` (tokens de la sesión) |
| Gemini CLI | `/stats` (tokens por modelo en la sesión) |
| OpenCode | `opencode stats` |
| Aider | imprime tokens y costo después de cada mensaje; el historial queda en `.aider.chat.history.md` |
| Claude Code | automático; `/cost` o `/usage` solo para contrastar |
| Cursor | panel de uso de la cuenta (cobra por plan y solicitudes, no por token) |
| Kiro | panel de uso: cobra en **créditos** |
| GitHub Copilot | solicitudes premium en el panel de la cuenta |
| API propia / SDK | el campo `usage` de cada respuesta del proveedor |
| Chats web | normalmente no muestran tokens: use el valor del plan o una estimación |

## Cómo registrar según lo que se conozca

| Lo que se conoce | Registro |
|---|---|
| Tokens y modelo | `--modelo m --entrada n --salida n [--cache-lectura n] [--cache-escritura n]`. Se valora con `tarifas.json` |
| Solo un costo en dinero (factura, plan, solicitud premium) | `--usd x --nota "qué es"` |
| Créditos (Kiro y similares) | `--creditos n` y, **una vez**, `config.json → usdPorCredito: { "kiro": <USD por crédito> }` con el precio vigente del plan del usuario |
| Una estimación | los mismos campos con `--nota "estimado"`; mejor que nada, pero dígalo |

Reglas de buen registro:

- **Entrada = sin contar la caché.** Proveedores como OpenAI o Google reportan el total de entrada e indican
  aparte cuántos tokens fueron «cacheados»: reste esos de la entrada y póngalos en `--cache-lectura`.
- **La salida incluye el razonamiento** («thinking»/«reasoning»), que se factura como salida.
- Registre **por bloque de trabajo** (una fase, una sesión), no por mensaje. Use `--etiqueta "fase 2"` para
  poder sumar por fase.
- Un valor mostrado como **acumulado de la sesión** se registra una sola vez al terminar la sesión; si la
  sesión continúa al día siguiente, registre solo la diferencia.
- Un plan de suscripción de precio fijo (Cursor, Copilot, un plan de Claude…) no reparte costo por token: o se
  registra la parte proporcional del plan como `--usd`, o se deja fuera y el resumen es «a precio de API».
- Si la IA que trabaja no puede conocer su consumo, **no lo invente**: pida los números a la persona.

## Tarifas

`tarifas.json` define el precio de cada modelo (USD por millón de tokens). Para cada modelo usado:

1. Busque la tarifa **vigente en la página de precios oficial del proveedor** (no la recuerde de memoria).
2. Añádala con la clave exacta del modelo (o un prefijo: `claude-opus-5-5` cubre `claude-opus-5-5-2026…`).
3. Actualice `consultadas` con la fecha.
4. Si el proveedor cobra la escritura en caché distinto, añada `cacheEscritura5m` / `cacheEscritura1h` (USD por
   millón) en ese modelo; si no, se usan los multiplicadores de `cache` sobre la entrada.

Cambiar una tarifa **recalcula todo el historial** porque el libro guarda tokens, no dinero.
El resumen avisa de los modelos sin tarifa: su costo no entra en el total hasta que se añadan.
