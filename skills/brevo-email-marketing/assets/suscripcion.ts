// Núcleo del endpoint POST de suscripción → Brevo con doble confirmación (double opt-in).
// Sirve para cualquier formulario de email marketing: newsletter, lista de espera, recurso descargable,
// registro de interesados, pie de página… La persona recibe un correo, toca el enlace y solo entonces Brevo
// la agrega a la(s) lista(s). Un mismo endpoint atiende varios formularios (campo `formulario`).
//
// Usa solo el estándar web (Request, Response, fetch, AbortSignal.timeout), así que funciona sin
// dependencias en Cloudflare Pages/Workers, Vercel, Next.js, Netlify Functions v2, Astro, SvelteKit,
// Deno, Bun y Node 18+. Los adaptadores por plataforma están en references/endpoint.md.
//
// Variables de entorno (nunca en el código ni en el repositorio):
//   BREVO_API_KEY            secreto  clave de la API v3 de Brevo
//   BREVO_LIST_ID            texto    ID(s) de lista por defecto, separados por coma: "3" o "3,7"
//   BREVO_DOI_TEMPLATE_ID    texto    ID de la plantilla de doble confirmación por defecto (etiqueta "optin")
//   BREVO_REDIRECT_URL       texto    opcional; a dónde llega la persona al confirmar
//   BREVO_FORMS              texto    opcional; reglas por formulario, separadas por ";":
//                                     "newsletter:lists=3;espera:lists=4,template=5,redirect=https://midominio.com/gracias-espera/"
//   TURNSTILE_SECRET         secreto  opcional; si existe, se exige un token válido de Turnstile
//   TURNSTILE_HOSTNAMES      texto    dominios del sitio aceptados por siteverify, separados por coma
//   ALLOWED_ORIGINS          texto    opcional; orígenes extra permitidos si el formulario vive en otro dominio
//
// Respuestas (JSON): { ok: true } o { ok: false, error } con error ∈
//   invalid (422)      falta correo válido, consentimiento, o un campo obligatorio del formulario
//   challenge (403)    Turnstile no verificó
//   forbidden (403)    origen no permitido
//   unavailable (503)  faltan variables de entorno
//   upstream (502)     Brevo falló o no respondió

// ───────────────────────────── Ajusta esto a tu proyecto ─────────────────────────────

type Campo =
  | { campo: string; atributo: string; tipo: 'texto'; max: number; obligatorio?: boolean }
  | { campo: string; atributo: string; tipo: 'telefono'; obligatorio?: boolean }
  | { campo: string; atributo: string; tipo: 'si-no' }
  | { campo: string; atributo: string; tipo: 'opciones'; opciones: string[]; obligatorio?: boolean };

export const CONFIG = {
  /** Formularios que acepta el endpoint (valor del campo `formulario`). El primero es el que se usa si no llega. */
  formularios: ['newsletter'],
  /** Se guarda en el atributo ORIGEN para saber de qué sitio vino el contacto. */
  origen: 'midominio.com',
  redireccionPorDefecto: 'https://midominio.com/gracias/',
  /** Debe coincidir con la "action" del widget de Turnstile en el formulario. */
  accionTurnstile: 'subscribe',
  /** Menos tiempo que esto entre mostrar el formulario y enviarlo = bot. Bájalo (p. ej. 1200) si el formulario es solo un correo. */
  tiempoMinimoMs: 2500,
  /**
   * Campos del formulario → atributos de Brevo (créalos en Brevo con el mismo nombre y tipo).
   * El nombre de la persona va al atributo FIRSTNAME (o NOMBRE en muchas cuentas en español).
   * Pon solo lo que el negocio de verdad va a usar para segmentar o personalizar.
   */
  campos: [
    { campo: 'nombre', atributo: 'FIRSTNAME', tipo: 'texto', max: 80 },
    // { campo: 'empresa', atributo: 'EMPRESA', tipo: 'texto', max: 120 },
    // { campo: 'ciudad', atributo: 'CIUDAD', tipo: 'texto', max: 80 },
    // { campo: 'whatsapp', atributo: 'TELEFONO', tipo: 'telefono' },
    // { campo: 'intereses', atributo: 'INTERESES', tipo: 'opciones', opciones: ['Producto', 'Eventos', 'Ofertas'] },
  ] as Campo[],
};

// ──────────────────────────────────────────────────────────────────────────────────────

export type Env = {
  BREVO_API_KEY?: string;
  BREVO_LIST_ID?: string;
  BREVO_DOI_TEMPLATE_ID?: string;
  BREVO_REDIRECT_URL?: string;
  BREVO_FORMS?: string;
  TURNSTILE_SECRET?: string;
  TURNSTILE_HOSTNAMES?: string;
  ALLOWED_ORIGINS?: string;
};

const EMAIL_RE = /^[^\s@]{1,64}@[^\s@]{1,190}\.[^\s@]{2,24}$/;

const json = (status: number, body: Record<string, unknown>) =>
  new Response(JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json; charset=utf-8', 'Cache-Control': 'no-store' },
  });

// Diagnóstico: solo códigos de resultado, nunca el correo ni otros datos personales.
const log = (evt: string, extra: Record<string, unknown> = {}) => console.log(JSON.stringify({ evt, ...extra }));

const limpiar = (v: unknown, max: number) =>
  typeof v === 'string' ? v.replace(/[\u0000-\u001f<>]/g, '').trim().slice(0, max) : '';

const sinCorreos = (s: string) => s.replace(/[^\s@]+@[^\s@]+/g, '<email>');

const ids = (s: string | undefined) => (s ?? '').split(',').map((x) => Number(x.trim())).filter((n) => Number.isInteger(n) && n > 0);

/** Lee BREVO_FORMS: "newsletter:lists=3;espera:lists=4,7,template=5,redirect=https://…". */
function reglasFormulario(env: Env, formulario: string) {
  for (const regla of (env.BREVO_FORMS ?? '').split(';')) {
    const i = regla.indexOf(':');
    if (i < 0 || regla.slice(0, i).trim() !== formulario) continue;
    const out: { lists?: number[]; template?: number; redirect?: string } = {};
    // "lists=4,7,template=5" → los números sueltos tras lists= pertenecen a lists
    let clave = '';
    for (const parte of regla.slice(i + 1).split(',')) {
      const [k, ...v] = parte.split('=');
      if (v.length) clave = k.trim();
      const valor = (v.length ? v.join('=') : k).trim();
      if (clave === 'lists') out.lists = [...(out.lists ?? []), ...ids(valor)];
      else if (clave === 'template') out.template = Number(valor) || undefined;
      else if (clave === 'redirect' && /^https:\/\//.test(valor)) out.redirect = valor;
    }
    return out;
  }
  return {};
}

function origenPermitido(request: Request, env: Env) {
  const origin = request.headers.get('Origin');
  if (!origin) return true; // algunos navegadores no lo envían en mismo origen
  let host: string;
  try { host = new URL(origin).host; } catch { return false; }
  if (host === new URL(request.url).host) return true;
  const extra = (env.ALLOWED_ORIGINS ?? '').split(',').map((o) => o.trim()).filter(Boolean);
  return extra.some((o) => { try { return new URL(o).host === host; } catch { return o === host; } });
}

async function verificarTurnstile(env: Env, token: unknown, ip: string | null) {
  const hostnames = new Set((env.TURNSTILE_HOSTNAMES ?? '').split(',').map((h) => h.trim()).filter(Boolean));
  if (typeof token !== 'string' || token.length === 0 || token.length > 2048 || hostnames.size === 0) return false;
  try {
    const body = new URLSearchParams({ secret: env.TURNSTILE_SECRET!, response: token });
    if (ip) body.set('remoteip', ip);
    const r = await fetch('https://challenges.cloudflare.com/turnstile/v0/siteverify', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body,
      signal: AbortSignal.timeout(10_000),
    });
    if (!r.ok) { log('turnstile_http', { status: r.status }); return false; }
    const res = (await r.json()) as { success?: boolean; action?: string; hostname?: string; 'error-codes'?: string[] };
    const ok = res.success === true && res.action === CONFIG.accionTurnstile && hostnames.has(res.hostname ?? '');
    if (!ok) log('turnstile_fail', { success: res.success, action: res.action, hostname: res.hostname, codes: res['error-codes'] });
    return ok;
  } catch (e) {
    log('turnstile_error', { message: String(e) });
    return false; // si falla la verificación, se rechaza
  }
}

/** Devuelve los atributos, o null si falta un campo obligatorio. */
function atributosDeCampos(data: Record<string, unknown>) {
  const out: Record<string, unknown> = {};
  for (const c of CONFIG.campos) {
    const v = data[c.campo];
    let valor: unknown;
    if (c.tipo === 'texto') valor = limpiar(v, c.max);
    else if (c.tipo === 'telefono') valor = limpiar(v, 20).replace(/[^\d+]/g, '');
    else if (c.tipo === 'si-no') valor = v === true;
    else valor = (Array.isArray(v) ? v : [v]).filter((x): x is string => typeof x === 'string' && c.opciones.includes(x)).join(', ');
    if (c.tipo !== 'si-no' && c.obligatorio && !valor) return null;
    if (valor !== '') out[c.atributo] = valor; // no pisar con vacío lo que Brevo ya tenga
  }
  return out;
}

/** POST /api/suscribir: recibe el JSON del formulario y pide a Brevo el correo de doble confirmación. */
export async function manejarSuscripcion(request: Request, env: Env, ip: string | null = null): Promise<Response> {
  if (request.method !== 'POST') return json(405, { ok: false, error: 'method' });
  if (!origenPermitido(request, env)) return json(403, { ok: false, error: 'forbidden' });

  let data: Record<string, unknown>;
  try {
    data = (await request.json()) as Record<string, unknown>;
    if (!data || typeof data !== 'object') throw new Error();
  } catch {
    return json(400, { ok: false, error: 'invalid' });
  }

  // Bots: campo trampa oculto y tiempo mínimo de llenado. Se responde "ok" para no darles pistas.
  const ms = Number(data.t);
  if (limpiar(data.website, 200) !== '' || !Number.isFinite(ms) || ms < CONFIG.tiempoMinimoMs) {
    log('bot_trap');
    return json(200, { ok: true });
  }

  const formulario = typeof data.formulario === 'string' && CONFIG.formularios.includes(data.formulario) ? data.formulario : CONFIG.formularios[0];
  const email = limpiar(data.email, 254).toLowerCase();
  const consentimiento = data.consentimiento === true;
  const extra = atributosDeCampos(data);
  if (!EMAIL_RE.test(email) || !consentimiento || !extra) { log('invalid', { formulario }); return json(422, { ok: false, error: 'invalid' }); }

  if (env.TURNSTILE_SECRET) {
    const ok = await verificarTurnstile(env, data.token, ip);
    if (!ok) return json(403, { ok: false, error: 'challenge' });
  }

  const reglas = reglasFormulario(env, formulario);
  const listIds = reglas.lists?.length ? reglas.lists : ids(env.BREVO_LIST_ID);
  const templateId = reglas.template ?? Number(env.BREVO_DOI_TEMPLATE_ID);
  if (!env.BREVO_API_KEY || !listIds.length || !templateId) {
    log('not_configured', { key: !!env.BREVO_API_KEY, listIds, templateId, formulario });
    return json(503, { ok: false, error: 'unavailable' });
  }

  const attributes: Record<string, unknown> = {
    ...extra,
    FECHA_CONSENTIMIENTO: new Date().toISOString().slice(0, 10), // prueba de cuándo autorizó
    FORMULARIO: formulario, // de qué formulario vino (para segmentar y automatizar)
    ORIGEN: CONFIG.origen,
  };

  let r: Response;
  try {
    r = await fetch('https://api.brevo.com/v3/contacts/doubleOptinConfirmation', {
      method: 'POST',
      headers: { 'api-key': env.BREVO_API_KEY, 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({
        email,
        attributes,
        includeListIds: listIds,
        templateId,
        redirectionUrl: reglas.redirect || env.BREVO_REDIRECT_URL || CONFIG.redireccionPorDefecto,
      }),
      signal: AbortSignal.timeout(10_000),
    });
  } catch (e) {
    log('brevo_network', { message: String(e), formulario });
    return json(502, { ok: false, error: 'upstream' });
  }

  if (r.ok) { log('brevo_ok', { status: r.status, formulario }); return json(200, { ok: true }); }

  const detalle = await r.text().catch(() => '');
  let code = '', message = '';
  try {
    const d = JSON.parse(detalle) as { code?: string; message?: string };
    code = d.code ?? '';
    message = sinCorreos(d.message ?? '');
  } catch {
    message = sinCorreos(detalle.slice(0, 200));
  }
  log('brevo_error', { status: r.status, code, message, formulario });
  // Ya estaba suscrito: se trata como éxito para no revelar quién está en la lista.
  // Solo un duplicado real; un "does not exist" (lista o plantilla mal configurada) NO se oculta.
  if (r.status === 400 && (code === 'duplicate_parameter' || /already exist/i.test(message))) return json(200, { ok: true });
  return json(502, { ok: false, error: 'upstream' });
}
