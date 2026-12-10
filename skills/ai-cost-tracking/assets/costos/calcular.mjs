#!/usr/bin/env node
// Seguimiento de costos de IA del proyecto. Sin dependencias (Node 18+).
//
//   node .costos/calcular.mjs [--silencioso]
//
// Fuentes de uso:
//   1. Claude Code: lee las transcripciones locales de las sesiones (subagentes incluidos) y guarda cada
//      llamada en .costos/registro.jsonl. Así el historial sobrevive aunque Claude Code borre las
//      transcripciones antiguas.
//   2. Registro manual: .costos/uso-manual.jsonl (cualquier otra IA o persona; ver registrar.mjs).
// El costo se calcula al generar el resumen con .costos/tarifas.json: cambiar una tarifa recalcula todo.
// Salidas: .costos/RESUMEN.md (para personas) y .costos/resumen.json (para otras herramientas).
import fs from 'node:fs';
import path from 'node:path';
import os from 'node:os';
import { fileURLToPath } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));
const root = path.resolve(here, '..');
const quiet = process.argv.includes('--silencioso');
const readJson = (name, fallback) => {
  try { return JSON.parse(fs.readFileSync(path.join(here, name), 'utf8')); } catch { return fallback; }
};
const readLines = (file) => {
  try { return fs.readFileSync(file, 'utf8').split('\n').map((l) => l.trim()).filter(Boolean); } catch { return []; }
};

const cfg = readJson('config.json', {});
const TARIFAS = readJson('tarifas.json', { modelos: {} });
const proyecto = cfg.proyecto || path.basename(root);
const moneda = cfg.moneda || 'USD';
const locale = cfg.locale || 'es-CO';
const zone = cfg.zonaHoraria || Intl.DateTimeFormat().resolvedOptions().timeZone;
const useClaude = cfg.fuentes?.claude !== false;
const useManual = cfg.fuentes?.manual !== false;
const M5 = TARIFAS.cache?.escritura5m ?? 1.25;
const M1 = TARIFAS.cache?.escritura1h ?? 2;

const dayFmt = new Intl.DateTimeFormat('sv-SE', { timeZone: zone, year: 'numeric', month: '2-digit', day: '2-digit' });
const dayOf = (ts) => { const d = new Date(ts); return Number.isNaN(d.getTime()) ? 'sin-fecha' : dayFmt.format(d); };

// ---------- 1. Claude Code ----------

function claudeDirs() {
  if (process.env.COSTOS_CLAUDE_DIR) return [process.env.COSTOS_CLAUDE_DIR];
  const base = process.env.CLAUDE_CONFIG_DIR || path.join(os.homedir(), '.claude');
  const projects = path.join(base, 'projects');
  const found = new Set((cfg.claude?.carpetas ?? []).filter((d) => fs.existsSync(d)));
  if (!fs.existsSync(projects)) return [...found];
  // Claude Code nombra la carpeta con la ruta del proyecto cambiando todo lo no alfanumérico por "-".
  const want = root.replace(/[^A-Za-z0-9]/g, '-').toLowerCase();
  for (const e of fs.readdirSync(projects, { withFileTypes: true })) {
    if (!e.isDirectory()) continue;
    const n = e.name.toLowerCase();
    // Igual al proyecto, o un worktree suyo (…proyecto--claude-worktrees-x).
    if (n === want || n.startsWith(`${want}--`)) found.add(path.join(projects, e.name));
  }
  return [...found];
}

function walk(dir, out = []) {
  for (const e of fs.readdirSync(dir, { withFileTypes: true })) {
    const p = path.join(dir, e.name);
    if (e.isDirectory()) walk(p, out);
    else if (e.name.endsWith('.jsonl')) out.push(p);
  }
  return out;
}

// Libro de llamadas (append-only en la práctica): id de mensaje → fila compacta.
//   i id · s sesión · d día · m modelo · t p|s (principal|subagente) · e entrada · o salida · w5/w1 escritura caché · r lectura caché
const ledgerFile = path.join(here, 'registro.jsonl');
const ledger = new Map();
for (const line of readLines(ledgerFile)) {
  try { const r = JSON.parse(line); if (r.i) ledger.set(r.i, r); } catch { /* línea dañada: se ignora */ }
}

if (useClaude) {
  for (const dir of claudeDirs()) {
    for (const file of walk(dir)) {
      const rel = path.relative(dir, file).split(path.sep);
      const session = rel[0].replace(/\.jsonl$/, '').slice(0, 8);
      const kind = rel.includes('subagents') ? 's' : 'p';
      for (const line of fs.readFileSync(file, 'utf8').split('\n')) {
        if (!line.includes('"usage"')) continue;
        let j;
        try { j = JSON.parse(line); } catch { continue; }
        const m = j.message;
        if (!m?.usage || !m.id || m.model === '<synthetic>') continue;
        const u = m.usage;
        const w = u.cache_creation ?? {};
        const w1 = w.ephemeral_1h_input_tokens ?? 0;
        const w5 = w.ephemeral_5m_input_tokens ?? Math.max(0, (u.cache_creation_input_tokens ?? 0) - w1);
        const row = { i: m.id, s: session, d: dayOf(j.timestamp), m: m.model, t: kind, e: u.input_tokens ?? 0, o: u.output_tokens ?? 0, w5, w1, r: u.cache_read_input_tokens ?? 0 };
        // Un mensaje puede salir en varias líneas (una por bloque): gana la de más tokens de salida.
        const prev = ledger.get(row.i);
        if (prev && prev.o >= row.o) continue;
        ledger.set(row.i, prev ? { ...row, d: prev.d } : row);
      }
    }
  }
  fs.writeFileSync(ledgerFile, [...ledger.values()].map((r) => JSON.stringify(r)).join('\n') + (ledger.size ? '\n' : ''));
}

// ---------- 2. Registro manual ----------

const manual = [];
if (useManual) {
  for (const line of readLines(path.join(here, 'uso-manual.jsonl'))) {
    try { manual.push(JSON.parse(line)); } catch { /* línea dañada */ }
  }
}

// ---------- Tarifas y costo ----------

const modelos = TARIFAS.modelos ?? {};
const priceFor = (model) => {
  if (!model) return null;
  if (modelos[model]) return modelos[model];
  const key = Object.keys(modelos).filter((k) => model.startsWith(k)).sort((a, b) => b.length - a.length)[0];
  return key ? modelos[key] : null;
};
const costOf = (model, t) => {
  const p = priceFor(model);
  if (!p) return null;
  const m5 = p.cacheEscritura5m ?? p.entrada * M5;
  const m1 = p.cacheEscritura1h ?? p.entrada * M1;
  return (t.entrada * p.entrada + t.salida * p.salida + t.cacheEscritura5m * m5 + t.cacheEscritura1h * m1 + t.cacheLectura * (p.cacheLectura ?? p.entrada)) / 1e6;
};

const zero = () => ({ llamadas: 0, entrada: 0, salida: 0, cacheEscritura5m: 0, cacheEscritura1h: 0, cacheLectura: 0, usd: 0 });
const add = (acc, r) => { for (const k of Object.keys(acc)) acc[k] += r[k] ?? 0; };

// Registros normalizados de ambas fuentes.
const records = [];
for (const r of ledger.values()) {
  records.push({ fuente: 'Claude Code', dia: r.d, modelo: r.m, tipo: r.t === 's' ? 'subagente' : 'principal', sesion: r.s, etiqueta: '',
    entrada: r.e, salida: r.o, cacheEscritura5m: r.w5, cacheEscritura1h: r.w1, cacheLectura: r.r, usdFijo: null, llamadas: 1 });
}
for (const r of manual) {
  let usdFijo = Number.isFinite(r.usd) ? r.usd : null;
  const hasTokens = [r.entrada, r.salida, r.cacheEscritura, r.cacheLectura].some((n) => Number.isFinite(n) && n > 0);
  if (usdFijo === null && !hasTokens && Number.isFinite(r.creditos) && cfg.usdPorCredito?.[r.herramienta]) usdFijo = r.creditos * cfg.usdPorCredito[r.herramienta];
  records.push({ fuente: r.herramienta || 'manual', dia: r.fecha || 'sin-fecha', modelo: r.modelo || '(sin modelo)', tipo: 'manual', sesion: '', etiqueta: r.etiqueta || '',
    entrada: r.entrada ?? 0, salida: r.salida ?? 0, cacheEscritura5m: r.cacheEscritura ?? 0, cacheEscritura1h: 0, cacheLectura: r.cacheLectura ?? 0, usdFijo, llamadas: Number.isFinite(r.llamadas) ? r.llamadas : 1, nota: r.nota });
}

const totals = zero();
const byDay = {}, byTool = {}, byModel = {}, byKind = {}, bySession = {}, byLabel = {};
const sessionDays = {};
const unpriced = {};
for (const r of records) {
  let usd = r.usdFijo;
  if (usd === null) {
    usd = costOf(r.modelo, r);
    if (usd === null) {
      (unpriced[r.modelo] ??= { llamadas: 0 }).llamadas += r.llamadas;
      usd = 0;
    }
  }
  const row = { ...r, usd };
  add(totals, row);
  add((byDay[r.dia] ??= zero()), row);
  add((byTool[r.fuente] ??= zero()), row);
  add((byModel[r.modelo] ??= zero()), row);
  if (r.tipo !== 'manual') add((byKind[r.tipo] ??= zero()), row);
  if (r.sesion) {
    add((bySession[`${r.sesion}`] ??= zero()), row);
    const d = (sessionDays[r.sesion] ??= { desde: r.dia, hasta: r.dia });
    if (r.dia < d.desde) d.desde = r.dia;
    if (r.dia > d.hasta) d.hasta = r.dia;
  }
  if (r.etiqueta) add((byLabel[r.etiqueta] ??= zero()), row);
}

// ---------- Salida ----------

const fmt = (n) => Math.round(n).toLocaleString(locale);
const money = (n) => `${moneda === 'USD' ? 'US$' : moneda} ${n.toLocaleString(locale, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
const tokensIn = (r) => r.entrada + r.cacheEscritura5m + r.cacheEscritura1h + r.cacheLectura;
const table = (title, obj, label = (k) => k) => Object.keys(obj).length ? [
  `## ${title}`, '',
  '| | Llamadas | Tokens entrada (incl. caché) | Tokens salida | Costo |',
  '|---|---:|---:|---:|---:|',
  ...Object.entries(obj).sort(([a], [b]) => a.localeCompare(b)).map(([k, v]) => `| ${label(k)} | ${fmt(v.llamadas)} | ${fmt(tokensIn(v))} | ${fmt(v.salida)} | ${money(v.usd)} |`),
  '',
].join('\n') : '';

const now = new Date().toISOString();
const fuentesTxt = [
  useClaude ? `Claude Code: transcripciones locales de la sesión (${ledger.size ? fmt(ledger.size) : '0'} llamadas en \`.costos/registro.jsonl\`; se conservan aunque Claude Code borre las transcripciones viejas).` : null,
  useManual ? `Registro manual: \`.costos/uso-manual.jsonl\` (${fmt(manual.length)} entradas).` : null,
].filter(Boolean).map((t) => `- ${t}`).join('\n');
const unpricedTxt = Object.keys(unpriced).length
  ? `\n> **Atención:** hay modelos sin tarifa en \`.costos/tarifas.json\`; su costo **no está incluido** en el total: ${Object.entries(unpriced).map(([m, v]) => `\`${m}\` (${fmt(v.llamadas)} llamadas)`).join(', ')}.\n`
  : '';

const md = `# Costos de IA del proyecto ${proyecto}

Actualizado: ${now}

**Total estimado: ${money(totals.usd)}** en ${fmt(totals.llamadas)} llamadas al modelo.
${unpricedTxt}
- Entrada sin caché: ${fmt(totals.entrada)} tokens
- Escritura en caché: ${fmt(totals.cacheEscritura5m + totals.cacheEscritura1h)} tokens
- Lectura de caché: ${fmt(totals.cacheLectura)} tokens
- Salida (incluye razonamiento): ${fmt(totals.salida)} tokens

${table('Por día', byDay)}
${table('Por herramienta', byTool)}
${table('Por modelo', byModel)}
${table('Agente principal vs. subagentes (Claude Code)', byKind)}
${table('Por sesión (Claude Code)', bySession, (k) => `${k} (${sessionDays[k].desde}${sessionDays[k].desde === sessionDays[k].hasta ? '' : ` → ${sessionDays[k].hasta}`})`)}
${table('Por etiqueta (registro manual)', byLabel)}
## Cómo se calcula

- Fuentes:
${fuentesTxt.replace(/^/gm, '  ')}
- Tarifas: \`.costos/tarifas.json\` (${moneda} por millón de tokens, API pública de cada proveedor${TARIFAS.consultadas ? `, consultadas ${TARIFAS.consultadas}` : ''}). Escritura en caché de 5 min a ${M5}x la entrada y de 1 h a ${M1}x, salvo tarifa propia del modelo.
- Es una **estimación a precio de API**. Con un plan de suscripción, el costo real lo fija el plan; esta cifra sirve para cotizar el trabajo.
- No incluye herramientas externas facturadas aparte, ni el tiempo humano. Las entradas manuales con monto fijo se suman tal cual.
- Los días usan la zona horaria ${zone}.
`;

const roundTotals = (o) => Object.fromEntries(Object.entries(o).map(([k, v]) => [k, Number.isInteger(v) ? v : Math.round(v * 1e6) / 1e6]));
const rounded = (obj) => Object.fromEntries(Object.entries(obj).map(([k, v]) => [k, roundTotals(v)]));
try {
  fs.writeFileSync(path.join(here, 'RESUMEN.md'), md);
  fs.writeFileSync(path.join(here, 'resumen.json'), JSON.stringify({
    proyecto, moneda, actualizado: now, total: roundTotals(totals), porDia: rounded(byDay), porHerramienta: rounded(byTool),
    porModelo: rounded(byModel), porTipo: rounded(byKind), porSesion: rounded(bySession), porEtiqueta: rounded(byLabel), modelosSinTarifa: unpriced,
  }, null, 2));
} catch (e) {
  console.error('No se pudo escribir el resumen de costos:', e.message);
}
if (!quiet) {
  console.log(`Costos IA ${proyecto}: ${money(totals.usd)} (${fmt(totals.llamadas)} llamadas). Ver .costos/RESUMEN.md`);
  if (useClaude && !ledger.size) console.log('Aviso: no hay llamadas de Claude Code registradas (¿no se ha usado Claude Code aquí o la carpeta de transcripciones no se encontró? Ver config.json → claude.carpetas).');
  if (Object.keys(unpriced).length) console.log(`Aviso: modelos sin tarifa: ${Object.keys(unpriced).join(', ')}. Añádalos a .costos/tarifas.json.`);
}
process.exit(0);
