# Cómo se calcula (y qué guarda cada archivo)

```text
.costos/
├── calcular.mjs      Lee las fuentes, actualiza el libro y genera el resumen (sin dependencias)
├── registrar.mjs     Añade una entrada manual y recalcula
├── config.json       Proyecto, moneda, zona horaria, fuentes activas, USD por crédito
├── tarifas.json      Precio por millón de tokens de cada modelo
├── registro.jsonl    Libro de llamadas de Claude Code (generado; una línea por llamada)
├── uso-manual.jsonl  Entradas manuales (una línea por entrada; se puede editar a mano)
├── RESUMEN.md        Resumen para personas (generado)
└── resumen.json      Los mismos totales para otras herramientas (generado)
```

## Fórmula

Por cada llamada (en USD por millón de tokens, `p` = tarifa del modelo):

```text
costo = entrada·p.entrada + salida·p.salida
      + cacheEscritura5m·(p.cacheEscritura5m ?? p.entrada·1,25)
      + cacheEscritura1h·(p.cacheEscritura1h ?? p.entrada·2)
      + cacheLectura·p.cacheLectura
      ─────────────────────────────────────────────────────────  / 1.000.000
```

Una entrada manual con `usd` suma ese monto tal cual (no se valora por tokens).

## Claude Code: de dónde salen las cifras

- Cada línea de una transcripción con `message.usage` es una llamada al modelo. Una misma llamada aparece en
  varias líneas (una por bloque de respuesta) y las sesiones reanudadas copian mensajes: se **deduplica por
  `message.id`** y gana la línea con más tokens de salida.
- Los subagentes (`…/subagents/*.jsonl`) cuentan y se muestran aparte.
- `cache_creation.ephemeral_5m/1h_input_tokens` distingue la caché de 5 minutos y la de 1 hora.
- El **día** de cada llamada se calcula con la zona horaria de `config.json` (por defecto, la del sistema).

## Libro (`registro.jsonl`)

Una línea por llamada: `{ i: id, s: sesión, d: día, m: modelo, t: p|s, e: entrada, o: salida, w5/w1: escritura de caché, r: lectura de caché }`.

- Guarda **tokens, no dinero**: cambiar tarifas recalcula todo.
- Sobrevive al borrado de transcripciones de Claude Code (la única copia histórica).
- Se reescribe en cada ejecución conservando el orden, así que en Git los cambios son líneas nuevas al final.
- Si dos personas trabajan en el mismo repositorio, cada una tiene sus propias transcripciones: los libros se
  fusionan en Git por ser líneas independientes (resuelva el conflicto conservando todas las líneas; el `id`
  evita duplicados porque `calcular.mjs` indexa por él).

## Límites

- Es una **estimación a precio público de API**: un plan de suscripción o un descuento no se reflejan.
- Solo Claude Code se lee solo; lo demás depende de que alguien registre el consumo.
- No mide tiempo humano, ni búsquedas u otras herramientas facturadas aparte.
- Si se usa Claude Code con un proveedor intermedio (Bedrock, Vertex, gateways), los nombres de modelo pueden
  diferir: añada esos nombres a `tarifas.json` o el resumen los marcará «sin tarifa».
