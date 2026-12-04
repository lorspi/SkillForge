#!/usr/bin/env node
// Configura y verifica Brevo para la captación de contactos con doble confirmación. Node 18+, sin dependencias.
//
//   node brevo.mjs configurar                        crea o reutiliza carpeta, listas, atributos y plantillas; guarda los IDs
//   node brevo.mjs verificar                         revisa que todo esté listo (sale con código 1 si algo falta)
//   node brevo.mjs subir-plantillas                  sube de nuevo el HTML de las plantillas (conserva sus IDs)
//   node brevo.mjs probar correo@ejemplo.com [formulario]  envía un correo real de doble confirmación a esa dirección
//
// Opciones: --config ruta/brevo.config.json (por defecto ./brevo.config.json)
//
// La clave se toma de BREVO_API_KEY o se pide oculta en la terminal. No se guarda en ningún archivo.
// Lo que imprime este script no contiene la clave, así que se puede compartir con la IA.

import { readFile, writeFile } from 'node:fs/promises';
import path from 'node:path';

const API = 'https://api.brevo.com/v3';
const args = process.argv.slice(2);
const cmd = args[0];
const flag = (n) => { const i = args.indexOf(n); return i >= 0 ? args[i + 1] : undefined; };
const posicionales = args.filter((a, i) => !a.startsWith('--') && !(i > 0 && args[i - 1].startsWith('--')));
const cfgPath = path.resolve(flag('--config') ?? 'brevo.config.json');

const ok = (m) => console.log(`  ✔ ${m}`);
const bad = (m) => console.log(`  ✘ ${m}`);
const info = (m) => console.log(`  · ${m}`);

if (!['configurar', 'verificar', 'subir-plantillas', 'probar'].includes(cmd)) {
  console.log('Uso: node brevo.mjs <configurar|verificar|subir-plantillas|probar correo [formulario]> [--config brevo.config.json]');
  process.exit(2);
}
if (typeof fetch !== 'function') { console.error('Necesitas Node 18 o superior.'); process.exit(2); }

function pedirOculto(pregunta) {
  if (!process.stdin.isTTY) throw new Error('Define BREVO_API_KEY en el entorno antes de correr el script.');
  return new Promise((resolve) => {
    process.stdout.write(pregunta);
    const stdin = process.stdin;
    stdin.setRawMode(true); stdin.resume(); stdin.setEncoding('utf8');
    let v = '';
    const on = (chunk) => {
      for (const c of chunk) {
        if (c === '\r' || c === '\n' || c === '\u0004') {
          stdin.setRawMode(false); stdin.pause(); stdin.off('data', on); process.stdout.write('\n'); resolve(v.trim()); return;
        }
        if (c === '\u0003') { process.stdout.write('\n'); process.exit(130); }
        if (c === '\u007f' || c === '\b') { v = v.slice(0, -1); continue; }
        v += c;
      }
    };
    stdin.on('data', on);
  });
}

let KEY = process.env.BREVO_API_KEY?.trim();

async function api(method, p, body) {
  const r = await fetch(API + p, {
    method,
    headers: { 'api-key': KEY, accept: 'application/json', ...(body ? { 'content-type': 'application/json' } : {}) },
    body: body ? JSON.stringify(body) : undefined,
    signal: AbortSignal.timeout(20_000),
  });
  const text = await r.text();
  let data = null;
  try { data = text ? JSON.parse(text) : null; } catch { data = text; }
  if (!r.ok) {
    const e = new Error(`${method} ${p} → ${r.status} ${data?.code ?? ''} ${data?.message ?? String(text).slice(0, 200)}`.trim());
    e.status = r.status; e.data = data;
    throw e;
  }
  return data;
}

async function todas(p, clave) {
  const out = [];
  for (let offset = 0; ; offset += 50) {
    const d = await api('GET', `${p}?limit=50&offset=${offset}`);
    const items = d?.[clave] ?? [];
    out.push(...items);
    if (items.length < 50 || out.length >= (d?.count ?? 0)) return out;
  }
}

const cfg = JSON.parse(await readFile(cfgPath, 'utf8').catch(() => { console.error(`No encuentro ${cfgPath}`); process.exit(2); }));
cfg.ids ??= {};
cfg.ids.listas ??= {};
cfg.ids.plantillas ??= {};
const guardarCfg = () => writeFile(cfgPath, JSON.stringify(cfg, null, 2) + '\n', 'utf8');
const DOI_RE = /\{\{\s*doubleoptin\s*\}\}/;
const nombreAttr = (cfg.atributoNombre || 'FIRSTNAME').toUpperCase();

if (!KEY) KEY = await pedirOculto('Clave de API de Brevo (no se mostrará): ');
if (!KEY) { console.error('Sin clave no puedo seguir.'); process.exit(2); }

// ─── comprobaciones compartidas ───

async function cuenta() {
  try {
    const a = await api('GET', '/account');
    ok(`Clave válida · cuenta ${a.companyName || a.email}`);
    return true;
  } catch (e) {
    bad(`La clave no funciona: ${e.message}`);
    if (e.status === 401 && /ip/i.test(e.message)) info('Brevo bloqueó la IP. En Brevo → Configuración → Seguridad → IP autorizadas, desactiva el bloqueo (los servidores serverless cambian de IP).');
    return false;
  }
}

async function remitente() {
  const correo = cfg.remitente?.correo?.toLowerCase();
  const senders = (await api('GET', '/senders'))?.senders ?? [];
  const s = senders.find((x) => x.email?.toLowerCase() === correo);
  if (!s) { bad(`El remitente ${correo} no existe en Brevo (Remitentes, dominios e IP dedicadas → Remitentes).`); return null; }
  if (s.active === false) { bad(`El remitente ${correo} existe pero no está verificado.`); return null; }
  ok(`Remitente ${correo} activo`);
  return s;
}

function variablesDeEntorno() {
  const forms = Object.entries(cfg.formularios ?? {});
  const resolver = ([, f]) => ({
    listas: (f.listas ?? []).map((k) => cfg.ids.listas[k]).filter(Boolean),
    plantilla: cfg.ids.plantillas[f.plantilla],
    redireccion: f.redireccion,
  });
  console.log('\nValores para las variables de entorno (no son secretos):');
  if (!forms.length) { info('No hay "formularios" en la config.'); return; }
  const def = resolver(forms[0]);
  console.log(`  BREVO_LIST_ID=${def.listas.join(',') || '(pendiente)'}`);
  console.log(`  BREVO_DOI_TEMPLATE_ID=${def.plantilla ?? '(pendiente)'}`);
  if (def.redireccion) console.log(`  BREVO_REDIRECT_URL=${def.redireccion}`);
  if (forms.length > 1) {
    const reglas = forms.map((f) => {
      const r = resolver(f);
      return `${f[0]}:lists=${r.listas.join(',')},template=${r.plantilla ?? ''}${r.redireccion ? `,redirect=${r.redireccion}` : ''}`;
    });
    console.log(`  BREVO_FORMS=${reglas.join(';')}`);
  }
  console.log('  BREVO_API_KEY=(la clave; ponla tú como secreto, no la pegues en el chat)\n');
}

// ─── comandos ───

async function configurar() {
  console.log(`\nConfigurando Brevo con ${path.basename(cfgPath)}\n`);
  if (!(await cuenta())) process.exit(1);

  // Carpeta y listas
  const listasBrevo = await todas('/contacts/lists', 'lists');
  let carpeta = null;
  for (const [clave, nombre] of Object.entries(cfg.listas ?? {})) {
    let id = cfg.ids.listas[clave];
    if (id) {
      try { const l = await api('GET', `/contacts/lists/${id}`); ok(`Lista «${clave}» existente #${l.id} «${l.name}»`); continue; }
      catch { info(`La lista #${id} guardada para «${clave}» ya no existe; la busco o la creo.`); }
    }
    const l = listasBrevo.find((x) => x.name === nombre);
    if (l) { id = l.id; ok(`Lista «${clave}» encontrada #${l.id}`); }
    else {
      if (!carpeta) {
        const carpetas = await todas('/contacts/folders', 'folders');
        carpeta = carpetas.find((f) => f.name === cfg.carpeta) ?? (await api('POST', '/contacts/folders', { name: cfg.carpeta }));
      }
      id = (await api('POST', '/contacts/lists', { name: nombre, folderId: carpeta.id })).id;
      ok(`Lista «${clave}» creada #${id} «${nombre}»`);
    }
    cfg.ids.listas[clave] = id;
    await guardarCfg();
  }

  // Atributos
  const existentes = (await api('GET', '/contacts/attributes'))?.attributes ?? [];
  const porNombre = new Map(existentes.map((a) => [a.name.toUpperCase(), a]));
  if (porNombre.has(nombreAttr)) ok(`Atributo de nombre ${nombreAttr} existe`);
  else {
    const alt = ['FIRSTNAME', 'NOMBRE', 'PRENOM', 'VORNAME', 'NOME'].filter((n) => porNombre.has(n));
    bad(`No existe el atributo ${nombreAttr}.${alt.length ? ` Tu cuenta usa ${alt.join(' / ')}: pon "atributoNombre": "${alt[0]}" en la config, el mismo atributo en CONFIG.campos del endpoint y {{ contact.${alt[0]} }} en las plantillas.` : ''}`);
  }
  for (const [nombre, tipo] of Object.entries(cfg.atributos ?? {})) {
    const a = porNombre.get(nombre.toUpperCase());
    if (a) { a.type && a.type !== tipo ? bad(`Atributo ${nombre} existe pero es de tipo ${a.type} (se esperaba ${tipo}).`) : ok(`Atributo ${nombre} (${tipo}) existe`); continue; }
    await api('POST', `/contacts/attributes/normal/${encodeURIComponent(nombre)}`, { type: tipo });
    ok(`Atributo ${nombre} (${tipo}) creado`);
  }

  // Remitente y plantillas
  const s = await remitente();
  if (!s) info('Las plantillas se crean cuando el remitente esté verificado. Vuelve a correr «configurar» después.');
  else await subirPlantillas(s);

  variablesDeEntorno();
}

async function subirPlantillas(senderYaVerificado) {
  const s = senderYaVerificado ?? (await remitente());
  if (!s) process.exit(1);
  for (const [clave, p] of Object.entries(cfg.plantillas ?? {})) {
    const html = await readFile(path.resolve(path.dirname(cfgPath), p.archivo), 'utf8');
    if (!DOI_RE.test(html)) { bad(`La plantilla «${clave}» no contiene {{ doubleoptin }}; sin ese enlace nadie puede confirmar.`); process.exit(1); }
    const cuerpo = {
      htmlContent: html,
      subject: p.asunto,
      tag: 'optin',
      isActive: true,
      sender: { name: cfg.remitente.nombre, email: cfg.remitente.correo },
    };
    let id = cfg.ids.plantillas[clave];
    if (id) {
      try { await api('GET', `/smtp/templates/${id}`); }
      catch { info(`La plantilla #${id} guardada para «${clave}» ya no existe; creo una nueva.`); id = null; }
    }
    if (id) {
      try { await api('PUT', `/smtp/templates/${id}`, cuerpo); ok(`Plantilla «${clave}» #${id} actualizada`); }
      catch (e) {
        bad(`Brevo rechazó la actualización de la plantilla #${id}: ${e.message}`);
        info('Pasa con plantillas hechas en el editor visual. Pega el HTML a mano en Brevo (editor de código) o borra su ID de la config para crear una nueva.');
        process.exit(1);
      }
    } else {
      id = (await api('POST', '/smtp/templates', { ...cuerpo, templateName: p.nombre })).id;
      ok(`Plantilla «${clave}» creada #${id}`);
    }
    cfg.ids.plantillas[clave] = id;
    await guardarCfg();
  }
}

async function verificar() {
  console.log(`\nVerificando Brevo con ${path.basename(cfgPath)}\n`);
  let fallas = 0;
  const f = (cond, si, no) => { cond ? ok(si) : (bad(no), fallas++); return cond; };
  if (!(await cuenta())) process.exit(1);

  for (const clave of Object.keys(cfg.listas ?? {})) {
    const id = cfg.ids.listas[clave];
    if (!f(!!id, `Lista «${clave}»: ID ${id}`, `Falta el ID de la lista «${clave}» (corre «configurar»).`)) continue;
    try { const l = await api('GET', `/contacts/lists/${id}`); ok(`  #${l.id} «${l.name}» · ${l.uniqueSubscribers ?? l.totalSubscribers ?? 0} contactos`); }
    catch (e) { bad(`La lista #${id} no existe: ${e.message}`); fallas++; }
  }

  const attrs = new Map(((await api('GET', '/contacts/attributes'))?.attributes ?? []).map((a) => [a.name.toUpperCase(), a]));
  f(attrs.has(nombreAttr), `Atributo ${nombreAttr}`, `Falta el atributo ${nombreAttr}`);
  for (const [n, t] of Object.entries(cfg.atributos ?? {})) {
    const a = attrs.get(n.toUpperCase());
    f(!!a && (!a.type || a.type === t), `Atributo ${n} (${t})`, a ? `Atributo ${n} es ${a.type}, se esperaba ${t}` : `Falta el atributo ${n}`);
  }

  if (!(await remitente())) fallas++;

  for (const clave of Object.keys(cfg.plantillas ?? {})) {
    const id = cfg.ids.plantillas[clave];
    if (!f(!!id, `Plantilla «${clave}»: ID ${id}`, `Falta el ID de la plantilla «${clave}» (corre «configurar»).`)) continue;
    try {
      const t = await api('GET', `/smtp/templates/${id}`);
      f(t.isActive === true, '  activa', '  la plantilla está inactiva');
      f(t.tag === 'optin', '  etiqueta optin', `  la etiqueta es «${t.tag ?? ''}», debe ser «optin»`);
      f(DOI_RE.test(t.htmlContent ?? ''), '  contiene {{ doubleoptin }}', '  no contiene {{ doubleoptin }}');
    } catch (e) { bad(`La plantilla #${id} no existe: ${e.message}`); fallas++; }
  }

  for (const [clave, fo] of Object.entries(cfg.formularios ?? {})) {
    f((fo.listas ?? []).every((k) => k in (cfg.listas ?? {})) && (fo.listas ?? []).length > 0, `Formulario «${clave}» apunta a listas definidas`, `Formulario «${clave}»: listas inexistentes o vacías`);
    f(fo.plantilla in (cfg.plantillas ?? {}), `Formulario «${clave}» apunta a una plantilla definida`, `Formulario «${clave}»: plantilla «${fo.plantilla}» no definida`);
    if (fo.redireccion) f(/^https:\/\//.test(fo.redireccion), `Formulario «${clave}» redirige a ${fo.redireccion}`, `Formulario «${clave}»: la redirección debe ser https absoluta`);
  }

  console.log(fallas ? `\n${fallas} cosa(s) por resolver.` : '\nTodo listo en Brevo.');
  variablesDeEntorno();
  process.exit(fallas ? 1 : 0);
}

async function probar() {
  const correo = posicionales[1];
  const forms = Object.entries(cfg.formularios ?? {});
  const [clave, fo] = (posicionales[2] ? forms.find(([k]) => k === posicionales[2]) : forms[0]) ?? [];
  if (!correo || !correo.includes('@')) { console.error('Uso: node brevo.mjs probar correo@ejemplo.com [formulario]'); process.exit(2); }
  if (!fo) { console.error('No encuentro ese formulario en la config.'); process.exit(2); }
  const listIds = (fo.listas ?? []).map((k) => Number(cfg.ids.listas[k])).filter(Boolean);
  const templateId = Number(cfg.ids.plantillas[fo.plantilla]);
  if (!listIds.length || !templateId) { console.error('Faltan IDs en la config; corre «configurar» primero.'); process.exit(1); }
  try {
    await api('POST', '/contacts/doubleOptinConfirmation', {
      email: correo,
      attributes: { [nombreAttr]: 'Prueba', FORMULARIO: clave, ORIGEN: 'prueba-script' },
      includeListIds: listIds,
      templateId,
      redirectionUrl: fo.redireccion,
    });
    ok(`Brevo aceptó la solicitud (formulario «${clave}»). Revisa ese buzón (y spam) y toca el botón de confirmar.`);
  } catch (e) {
    if (e.status === 400 && (e.data?.code === 'duplicate_parameter' || /already exist/i.test(e.data?.message ?? ''))) ok('Ese correo ya estaba suscrito (el endpoint lo trata como éxito).');
    else { bad(e.message); process.exit(1); }
  }
}

try {
  if (cmd === 'configurar') await configurar();
  else if (cmd === 'verificar') await verificar();
  else if (cmd === 'subir-plantillas') { console.log(''); await subirPlantillas(); console.log(''); }
  else if (cmd === 'probar') await probar();
} catch (e) {
  bad(e.message);
  process.exit(1);
}
