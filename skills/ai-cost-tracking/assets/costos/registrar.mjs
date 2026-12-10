#!/usr/bin/env node
// Registra a mano el uso de una IA que no deja transcripciones legibles (Codex, Gemini, Cursor, Kiro,
// Copilot, un chat web…) o un gasto fijo. Añade una línea a .costos/uso-manual.jsonl y recalcula el resumen.
//
//   node .costos/registrar.mjs --herramienta codex --modelo gpt-5 --entrada 120000 --salida 18000 \
//        [--cache-lectura 400000] [--cache-escritura 0] [--llamadas 12] [--etiqueta "fase 1"] \
//        [--nota "texto"] [--fecha 2026-01-31]
//   node .costos/registrar.mjs --herramienta cursor --usd 20 --nota "plan mensual, parte del proyecto"
//   node .costos/registrar.mjs --herramienta kiro --creditos 35          (necesita usdPorCredito.kiro en config.json)
//
// "entrada" = tokens de entrada SIN contar los que vinieron de caché (esos van en --cache-lectura).
import fs from 'node:fs';
import path from 'node:path';
import os from 'node:os';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));
const argv = process.argv.slice(2);
const opt = {};
for (let i = 0; i < argv.length; i++) {
  if (!argv[i].startsWith('--')) { console.error(`Argumento inesperado: ${argv[i]}`); process.exit(1); }
  const key = argv[i].slice(2);
  const next = argv[i + 1];
  if (next === undefined || next.startsWith('--')) { opt[key] = true; } else { opt[key] = next; i++; }
}
if (opt.ayuda || !opt.herramienta) {
  console.log('Uso: node .costos/registrar.mjs --herramienta <nombre> [--modelo m] [--entrada n] [--salida n] [--cache-lectura n] [--cache-escritura n] [--llamadas n] [--usd x] [--creditos n] [--etiqueta t] [--nota t] [--fecha AAAA-MM-DD]');
  process.exit(opt.ayuda ? 0 : 1);
}
const num = (name) => {
  if (opt[name] === undefined) return undefined;
  const n = Number(String(opt[name]).replace(/[_,]/g, ''));
  if (!Number.isFinite(n) || n < 0) { console.error(`--${name} debe ser un número >= 0`); process.exit(1); }
  return n;
};
let cfg = {};
try { cfg = JSON.parse(fs.readFileSync(path.join(here, 'config.json'), 'utf8')); } catch { /* sin config */ }
const zone = cfg.zonaHoraria || Intl.DateTimeFormat().resolvedOptions().timeZone;
const today = new Intl.DateTimeFormat('sv-SE', { timeZone: zone, year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date());
if (opt.fecha && !/^\d{4}-\d{2}-\d{2}$/.test(opt.fecha)) { console.error('--fecha debe ser AAAA-MM-DD'); process.exit(1); }

const entry = {
  fecha: opt.fecha || today,
  herramienta: String(opt.herramienta),
  modelo: opt.modelo && opt.modelo !== true ? String(opt.modelo) : undefined,
  entrada: num('entrada'), salida: num('salida'), cacheLectura: num('cache-lectura'), cacheEscritura: num('cache-escritura'),
  llamadas: num('llamadas'), usd: num('usd'), creditos: num('creditos'),
  etiqueta: opt.etiqueta && opt.etiqueta !== true ? String(opt.etiqueta) : undefined,
  nota: opt.nota && opt.nota !== true ? String(opt.nota) : undefined,
};
const hasData = ['entrada', 'salida', 'cacheLectura', 'cacheEscritura', 'usd', 'creditos'].some((k) => entry[k] !== undefined);
if (!hasData) { console.error('Indique tokens (--entrada/--salida…), un monto (--usd) o créditos (--creditos).'); process.exit(1); }
const tokens = ['entrada', 'salida', 'cacheLectura', 'cacheEscritura'].some((k) => entry[k] !== undefined);
if (tokens && !entry.modelo && entry.usd === undefined) { console.error('Con tokens hace falta --modelo para valorarlos (o un --usd fijo).'); process.exit(1); }

const clean = Object.fromEntries(Object.entries(entry).filter(([, v]) => v !== undefined));
fs.appendFileSync(path.join(here, 'uso-manual.jsonl'), JSON.stringify(clean) + os.EOL);
console.log(`Registrado: ${JSON.stringify(clean)}`);
execFileSync(process.execPath, [path.join(here, 'calcular.mjs')], { stdio: 'inherit' });
