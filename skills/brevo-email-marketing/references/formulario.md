# Formularios, estados y página de confirmación

Un mismo componente sirve para todos los formularios de captación del sitio: newsletter en el pie, lista de
espera, descarga de un recurso, registro a un evento, "avísame cuando vuelva a haber stock"… Cambian los
textos, los campos y la clave `formulario`; el **comportamiento** es siempre el mismo.

Adapta el marcado al sistema de diseño y al framework del proyecto (componentes, clases, textos).

## Requisitos

- **Mínimo:** correo + casilla de consentimiento (obligatoria, sin marcar por defecto, que diga qué va a
  recibir y enlace a la política de privacidad). Nombre solo si se va a usar para personalizar.
  Cada campo extra baja la conversión: pide solo lo que el negocio usará para segmentar.
- **Clave del formulario** `formulario` (`newsletter`, `espera`, `descarga-guia`…): campo oculto o constante
  en el envío. Debe existir en `CONFIG.formularios` del endpoint.
- **Campo trampa** `website`: fuera de la vista (no con `display:none`, que algunos bots detectan), con
  `tabindex="-1"`, `autocomplete="off"` y `aria-hidden="true"` en el contenedor.
- **Tiempo de llenado** `t`: milisegundos desde que el formulario se mostró hasta el envío. En formularios de
  un solo campo (newsletter del pie) baja `tiempoMinimoMs` en el endpoint a ~1200.
- **Turnstile (opcional):** widget en modo `interaction-only` con `action: 'subscribe'` (la misma que valida
  el endpoint). La clave pública (sitekey) puede ir en el código; el secreto, no. Se carga perezosamente
  cuando el formulario se acerca a la vista. Los tokens son de un solo uso: tras un intento fallido, `reset`.
  Con varios formularios en la misma página, un widget por formulario.
- **Estados:** enviando (botón deshabilitado, "Enviando…"), éxito (sustituye el formulario por "Revisa tu
  correo" y mueve el foco ahí), error con salida (correo de contacto en `mailto:`).
- **Accesibilidad:** `<label>` en cada campo (aunque sea visualmente oculto en el formulario compacto),
  errores con `aria-invalid` + `aria-describedby`, zona de estado `role="status" aria-live="polite"`, el foco
  va al primer campo con error.
- **Sin JS** el formulario debe seguir viéndose completo (aunque no envíe).
- **Analítica de sesiones** (Clarity, Hotjar…): enmascara el formulario (`data-clarity-mask="true"`,
  `data-hj-suppress`, etc.).

## Textos según el caso

| Caso | Consentimiento | Éxito |
|---|---|---|
| Newsletter | "Quiero recibir el boletín de <marca> por correo. Puedo darme de baja cuando quiera. Acepto la política de privacidad." | "Revisa tu correo y confirma tu suscripción." |
| Lista de espera | "Autorizo a <responsable> a tratar mis datos según la política de privacidad para avisarme del lanzamiento." (+ casilla aparte, opcional: "Quiero recibir novedades") | "Revisa tu correo. Con ese clic quedas en la lista." |
| Recurso descargable | "Quiero recibir <recurso> y correos de <marca>…" | "Te enviamos un enlace para confirmar; luego llega tu <recurso>." (el recurso se entrega con una automatización de Brevo, ver guía) |

Si hay una segunda casilla opcional (p. ej. "novedades además del aviso"), agrégala como campo `si-no` en
`CONFIG.campos` con su propio atributo booleano para poder segmentar a quién sí escribirle.

## Mensajes por respuesta del endpoint

| Respuesta | Qué mostrar |
|---|---|
| 200 `ok` | El texto de éxito del caso |
| 422 `invalid` | Marcar el campo que falla; si el cliente no ve error, el mensaje de salida |
| 403 `challenge` | "No pudimos verificar que no eres un robot. Inténtalo otra vez." (y reset de Turnstile) |
| 503, 502, red | "No pudimos guardar tus datos en este momento. Escríbenos a <correo>." |

## Marcado base

```html
<form data-subscribe data-formulario="newsletter" novalidate data-clarity-mask="true">
  <div data-sub-flow>
    <!-- opcional: solo si se usa para personalizar -->
    <label for="sub-nombre-newsletter">Nombre</label>
    <input id="sub-nombre-newsletter" name="nombre" type="text" autocomplete="given-name" maxlength="80">

    <label for="sub-email-newsletter">Correo</label>
    <input id="sub-email-newsletter" name="email" type="email" autocomplete="email" inputmode="email" maxlength="254" required aria-describedby="sub-err-email-newsletter">
    <p id="sub-err-email-newsletter" data-err-for="email"></p>

    <!-- campos extra del proyecto: mismos nombres que CONFIG.campos del endpoint -->

    <label><input type="checkbox" name="consentimiento" required aria-describedby="sub-err-consent-newsletter">
      Quiero recibir correos de <MARCA>. Puedo darme de baja cuando quiera. Acepto la <a href="/privacidad/" target="_blank" rel="noopener">política de privacidad</a>.</label>
    <p id="sub-err-consent-newsletter" data-err-for="consentimiento"></p>

    <!-- trampa: las personas no lo ven ni lo llenan -->
    <div aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden">
      <label>Sitio web <input name="website" type="text" tabindex="-1" autocomplete="off"></label>
    </div>

    <button type="submit" data-sub-submit>Suscribirme</button>
    <p role="status" aria-live="polite" data-sub-status></p>
    <!-- solo si hay Turnstile -->
    <div data-turnstile data-sitekey="<SITEKEY_PUBLICA>"></div>
  </div>
  <div data-sub-done hidden tabindex="-1">
    <p><strong>Revisa tu correo.</strong></p>
    <p>Te enviamos un enlace para confirmar tu suscripción.</p>
  </div>
</form>
```

Con varios formularios en una página, los `id` deben ser únicos (por eso llevan la clave del formulario).

## Script del cliente (vanilla, sirve en cualquier framework)

Inicializa todos los `[data-subscribe]` de la página. En React/Vue/Svelte, tradúcelo a un componente con
el mismo comportamiento y la clave del formulario como prop. Con navegación tipo SPA o transiciones de
página, inicialízalo en cada montaje y usa la función de limpieza al salir.

```js
const ENDPOINT = '/api/suscribir';
const CONTACTO = 'hola@midominio.com';
const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

let tsLoading = null;
const loadTurnstile = () => (tsLoading ??= new Promise((resolve, reject) => {
  if (window.turnstile) return resolve(window.turnstile);
  const s = document.createElement('script');
  s.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
  s.async = true;
  s.onload = () => (window.turnstile ? resolve(window.turnstile) : reject(new Error('turnstile')));
  s.onerror = reject;
  document.head.appendChild(s);
}));

function iniciarFormulario(form) {
  const flow = form.querySelector('[data-sub-flow]');
  const done = form.querySelector('[data-sub-done]');
  const btn = form.querySelector('[data-sub-submit]');
  const status = form.querySelector('[data-sub-status]');
  const tsHost = form.querySelector('[data-turnstile]');
  const btnText = btn.textContent;
  const fallback = `No pudimos guardar tus datos en este momento. Escríbenos a <a href="mailto:${CONTACTO}">${CONTACTO}</a>.`;
  let started = null, busy = false, token = '', widgetId = null;

  // El reloj arranca cuando el formulario se ve, no cuando carga la página (formularios al final de la página).
  const io = new IntersectionObserver(([e]) => {
    if (e.isIntersecting && started === null) started = performance.now();
    if (!e.isIntersecting || !tsHost || widgetId !== null) return;
    widgetId = '';
    loadTurnstile().then((t) => {
      widgetId = t.render(tsHost, {
        sitekey: tsHost.dataset.sitekey, action: 'subscribe', appearance: 'interaction-only',
        language: document.documentElement.lang || 'auto', size: 'flexible',
        callback: (v) => { token = v; }, 'expired-callback': () => { token = ''; }, 'error-callback': () => { token = ''; },
      });
    }).catch(() => {});
  }, { rootMargin: '300px' });
  io.observe(form);

  const setError = (name, msg) => {
    const input = form.elements[name];
    const err = form.querySelector(`[data-err-for="${name}"]`);
    if (err) err.textContent = msg;
    input?.setAttribute('aria-invalid', msg ? 'true' : 'false');
    if (msg) input?.focus();
    return !msg;
  };
  const validar = () => {
    const f = form.elements;
    ['email', 'consentimiento'].forEach((n) => setError(n, ''));
    if (!EMAIL.test(f.email.value.trim())) return setError('email', 'Revisa tu correo: así no nos llega.');
    if (!f.consentimiento.checked) return setError('consentimiento', 'Necesitamos tu autorización para escribirte.');
    return true;
  };

  const onSubmit = async (e) => {
    e.preventDefault();
    if (busy || !validar()) return;
    busy = true; btn.disabled = true; btn.textContent = 'Enviando…'; status.textContent = '';
    try {
      if (tsHost) { // dale un momento a la verificación invisible
        for (let i = 0; i < 40 && !token; i++) await new Promise((r) => setTimeout(r, 150));
        if (!token) { status.textContent = 'Confirma la verificación y vuelve a intentar.'; return; }
      }
      const fd = new FormData(form);
      const datos = { formulario: form.dataset.formulario };
      for (const [k, v] of fd) {
        if (k === 'consentimiento') continue;
        const todos = fd.getAll(k);
        datos[k] = todos.length > 1 ? todos : typeof v === 'string' ? v.trim() : v;
      }
      // casillas booleanas: true/false explícito (incluidas las extra de tipo si-no)
      form.querySelectorAll('input[type="checkbox"][name]').forEach((c) => {
        if (form.querySelectorAll(`input[name="${c.name}"]`).length === 1) datos[c.name] = c.checked;
      });
      datos.t = Math.round(performance.now() - (started ?? performance.now()));
      datos.token = token;
      const r = await fetch(ENDPOINT, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(datos) });
      const res = await r.json().catch(() => ({}));
      if (r.ok && res.ok) { flow.hidden = true; done.hidden = false; done.focus(); return; }
      if (res.error === 'invalid') { if (validar()) status.innerHTML = fallback; return; }
      status.innerHTML = res.error === 'challenge' ? 'No pudimos verificar que no eres un robot. Inténtalo otra vez.' : fallback;
    } catch {
      status.innerHTML = fallback;
    } finally {
      busy = false; btn.disabled = false; btn.textContent = btnText;
      if (widgetId && done.hidden) { token = ''; window.turnstile?.reset(widgetId); } // tokens de un solo uso
    }
  };
  const onInput = (e) => { if (e.target.getAttribute?.('aria-invalid') === 'true') setError(e.target.name, ''); };

  form.addEventListener('submit', onSubmit);
  form.addEventListener('input', onInput);
  form.addEventListener('change', onInput);
  return () => {
    io.disconnect();
    form.removeEventListener('submit', onSubmit);
    form.removeEventListener('input', onInput);
    form.removeEventListener('change', onInput);
    if (widgetId) window.turnstile?.remove(widgetId);
  };
}

export function iniciarSuscripciones(root = document) {
  const limpiezas = [...root.querySelectorAll('[data-subscribe]')].map(iniciarFormulario);
  return () => limpiezas.forEach((fn) => fn());
}
```

Variante "una pregunta a la vez" (como el formulario de lista de espera del proyecto de referencia): mismos
campos y mismo envío, pero cada grupo en un `<fieldset>` que se muestra solo con JS, con barra de progreso,
botón Atrás, y el botón principal dice "Saltar" en pasos opcionales vacíos, "Seguir" en los demás y el verbo
final en el último. Úsala solo si el usuario la pide o el formulario tiene más de 4 campos.

## Página de confirmación

Ruta pública (por defecto `/gracias/`; una por formulario si el mensaje cambia), con `noindex`, a la que
Brevo redirige tras el clic de confirmación. Contenido: "Listo, confirmaste tu correo" + lo que va a pasar
("cada mes te llega el boletín", "te avisamos el día del lanzamiento", "tu guía va camino a tu correo") y un
botón para volver. Sin formularios ni datos personales en la URL.

## Política de privacidad

Si el proyecto tiene política de privacidad, agrega a Brevo como encargado del tratamiento ("Brevo: envío de
correos y gestión de suscripciones") y las finalidades de cada formulario. Si no tiene, avísale al usuario: la
casilla de consentimiento debe enlazar a una. No redactes texto legal como definitivo; márcalo como borrador
para revisión.
