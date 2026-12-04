# Guía para el usuario: lo que solo él puede hacer

Estos pasos necesitan la cuenta, el dominio o los secretos del usuario. Dáselos **uno a la vez** con el
formato de abajo, espera su respuesta y actualiza `BREVO-PENDIENTES.md` antes de pasar al siguiente. Salta
los que ya estén hechos (pregunta primero: "¿Ya tienes cuenta en Brevo con el dominio autenticado?").

Los pasos 1 a 7 dejan funcionando la captación. Los 8 a 10 son para usar la lista (bienvenida, segmentos,
campañas): ofrécelos al final según lo que el usuario quiera hacer con sus contactos.

Los menús de Brevo cambian de nombre y de lugar, y aparecen en el idioma de la cuenta. Da la ruta en
español con el nombre en inglés entre paréntesis. Si el usuario no encuentra algo, pídele que te diga qué ve
en pantalla en vez de adivinar.

## Formato de cada paso

```
Paso N de M · <título corto>
Por qué: <una línea>
Qué hacer:
  1. …
  2. …
Cuando termines, respóndeme: <exactamente qué necesitas, o "listo">
```

Nunca pidas que te pegue la clave de API ni el secreto de Turnstile. Si la pega de todos modos: no la
repitas, no la escribas en ningún archivo, dile que la revoque en Brevo y cree otra.

---

## Paso 1 · Cuenta de Brevo

Por qué: Brevo guarda los contactos, envía los correos de confirmación y las campañas. El plan gratis sirve
para empezar (300 correos al día y el logo de Brevo en los correos de campaña).
1. Crea la cuenta en brevo.com con el correo de la organización (no uno personal si es un proyecto de empresa).
2. Completa los datos de la empresa: Brevo los pone en el pie de los correos y son obligatorios para enviar.
Respuesta: "listo".

## Paso 2 · Dominio y remitente

Por qué: sin dominio autenticado (SPF, DKIM, DMARC) los correos caen en spam o Gmail/Yahoo los rechazan.
1. Brevo → menú de la cuenta → Remitentes, dominios e IP dedicadas (Senders, Domains & Dedicated IPs) → Dominios → Agregar dominio.
2. Si el DNS está en Cloudflare, GoDaddy u otro proveedor compatible, usa la opción de autenticación
   automática. Si no, copia en el DNS los registros que muestra Brevo (código de verificación, DKIM y DMARC) y
   vuelve a Brevo a pulsar "Autenticar". Puede tardar de minutos a unas horas.
3. En la pestaña Remitentes, crea el remitente con un correo de ese dominio (p. ej. `hola@tudominio.com`),
   idealmente un buzón que alguien lea: la gente responde a los boletines.
Respuesta: el correo y el nombre del remitente (no son secretos).

> Si la IA tiene acceso al DNS del usuario (p. ej. CLI o API de Cloudflare ya autenticados), puede ofrecer
> crear ella los registros que el usuario le copie desde Brevo. Siempre pide confirmación antes.

## Paso 3 · Clave de API

Por qué: el servidor del sitio la usa para hablar con Brevo. Nunca va al navegador.
1. Brevo → menú de la cuenta → SMTP y API (SMTP & API) → Claves de API (API Keys) → Generar nueva clave.
   Nómbrala como el proyecto (p. ej. "midominio · web").
2. Cópiala a tu gestor de contraseñas: Brevo no la vuelve a mostrar.
3. Brevo → Configuración → Seguridad → IP autorizadas (Authorised IPs): si el bloqueo de IP desconocidas está
   activo, desactívalo. Los servidores serverless cambian de IP y Brevo rechazaría cada envío.
Respuesta: "listo". **No me pegues la clave.**

## Paso 4 · Listas, atributos y plantillas (con el script)

Por qué: crea en tu cuenta todo lo que el sitio necesita y me devuelve los IDs. Lo corres tú para que la
clave no pase por mí.

Antes, la IA ya dejó `brevo.config.json`, las plantillas en `emails/` y el script en `scripts/brevo.mjs`.
Dale el comando exacto, desde la carpeta donde está `brevo.config.json`:

```
node scripts/brevo.mjs configurar
```

Pide la clave oculta (en PowerShell, macOS, Linux o Git Bash). Requiere Node 18+; si no tiene Node, ruta manual abajo.

Respuesta: que pegue **toda la salida** (no contiene la clave). Al final trae las variables de entorno ya
armadas, y el script guardó los IDs en `brevo.config.json`.

Problemas comunes en la salida:
- *Remitente no verificado* → falta el paso 2; las listas y atributos sí quedaron. Volver a correr luego.
- *No existe el atributo FIRSTNAME, tu cuenta usa NOMBRE* → cambia `atributoNombre` en la config, el atributo
  del campo `nombre` en `CONFIG.campos` del endpoint y `{{ contact.NOMBRE }}` en las plantillas; que lo vuelva a correr.
- *401 … IP* → falta desactivar las IP autorizadas (paso 3).

### Ruta manual (sin Node)
1. Contactos (Contacts) → Listas → Agregar lista, una por cada lista de la config. Anota cada **ID**.
2. Contactos → Configuración (Settings) → Atributos de contacto: crea cada atributo de la config con el mismo
   nombre en mayúsculas y el tipo indicado (Texto, Booleano, Fecha, Número). El de nombre ya existe.
3. Campañas → Plantillas (Templates) → Nueva plantilla → **Pegar tu código** (editor de código, no el
   visual): pega el HTML de `emails/`, asunto de la config, remitente del paso 2. En la configuración de la
   plantilla pon la etiqueta (tag) `optin` y actívala. Anota el **ID**.
Respuesta: los IDs de listas y plantillas.

## Paso 5 · Variables de entorno

Por qué: el endpoint lee de ahí la clave y los IDs; sin ellas el formulario responde "no pudimos guardar".
Dale la ruta exacta de su plataforma (ver `references/endpoint.md`) y la tabla con los valores ya llenos
(salen del paso 4):

| Nombre | Tipo | Valor |
|---|---|---|
| `BREVO_API_KEY` | Secreto | la clave del paso 3 (la pega él) |
| `BREVO_LIST_ID` | Texto | `<id>` o `<id>,<id>` |
| `BREVO_DOI_TEMPLATE_ID` | Texto | `<id plantilla>` |
| `BREVO_REDIRECT_URL` | Texto | `https://<dominio>/gracias/` |
| `BREVO_FORMS` | Texto | solo si hay varios formularios con listas o plantillas distintas: la línea que imprimió el script |

- Cloudflare Pages: Workers & Pages → proyecto → Settings → Variables and secrets, entorno Production. Después hay que **volver a desplegar**.
- Cloudflare Workers: él corre `npx wrangler secret put BREVO_API_KEY` (lo pide oculto); los no secretos puedes ponerlos tú en `vars`.
- Vercel: Project → Settings → Environment Variables (Production y Preview) y redeploy.
- Netlify: Site configuration → Environment variables y redeploy.
- Servidor propio: archivo `.env` fuera del repositorio.
- Local: `.dev.vars` (Cloudflare), `.env.local` (Next), `.env` (resto). Comprueba que esté en `.gitignore`.

> La IA puede poner ella los valores **no secretos** si tiene la CLI de la plataforma autenticada; la clave
> siempre la pone el usuario.

Respuesta: "listo" y si ya volvió a desplegar.

## Paso 6 · Turnstile (opcional, recomendado)

Por qué: frena bots que llenan formularios y queman la cuota de correos de Brevo.
1. Cloudflare → Turnstile → Agregar widget: nombre del proyecto, modo **Managed**, dominios del sitio
   (producción, previsualizaciones y `localhost` para pruebas).
2. Copia la **clave del sitio** (pública) y la **clave secreta**.
3. En las variables de entorno: `TURNSTILE_SECRET` (secreto) y `TURNSTILE_HOSTNAMES` (texto, los dominios separados por coma).
Respuesta: solo la **clave del sitio** (es pública; la pongo en el formulario). La secreta no.

## Paso 7 · Prueba de punta a punta

1. Abre el sitio publicado, llena cada formulario con un correo tuyo y envía.
2. Debe aparecer "Revisa tu correo". Revisa la bandeja (y spam): llega el correo con tu marca.
3. Toca "Confirmar": debes llegar a la página de gracias.
4. En Brevo → Contactos, el contacto aparece en la lista correcta, con `FORMULARIO` y los demás atributos.
Respuesta: qué pasó en cada punto. Si algo falla, pide el mensaje exacto en pantalla y, si puede, los
registros del endpoint (solo traen códigos como `brevo_error`, sin datos personales).

---

## Paso 8 · Correo de bienvenida o entrega (automatización)

Por qué: el mejor momento para escribirle a alguien es justo después de confirmar. Aquí también se entrega
un recurso descargable.
La IA puede preparar el HTML del correo de bienvenida en `emails/` con la misma marca (sin `{{ doubleoptin }}`;
con `{{ unsubscribe }}` en el pie). El usuario:
1. Brevo → Automatizaciones (Automations) → Crear → disparador **Contacto agregado a una lista**
   (Contact added to a list) → la lista del formulario. Si varios formularios comparten lista, agrega una
   condición por el atributo `FORMULARIO`.
2. Acción **Enviar un correo** con la plantilla de bienvenida (pegar el HTML en el editor de código).
3. Activa la automatización. Prueba con un correo nuevo (no uno ya suscrito: no vuelve a dispararse).
Respuesta: "listo" o qué no encontró.

## Paso 9 · Segmentos

Por qué: escribirle a cada grupo lo que le interesa (p. ej. solo a quienes vinieron del formulario de
"espera", o a quienes marcaron un interés).
1. Brevo → Contactos → Segmentos (Segments) → Crear segmento, con condiciones sobre listas y atributos
   (`FORMULARIO`, intereses, casillas booleanas como "quiere novedades").
Respuesta: "listo". La IA puede proponer los segmentos a partir de los campos que se capturan.

## Paso 10 · Campañas

Por qué: enviar el boletín, el anuncio del lanzamiento, una oferta.
1. Brevo → Campañas → Correo → Crear campaña: destinatarios (lista o segmento), remitente del paso 2.
2. Diseño: el editor visual de Brevo, o "Pegar tu código" con un HTML que la IA puede preparar con la marca
   (mismas reglas que la plantilla: tablas, estilos en línea, imágenes https, `{{ unsubscribe }}` en el pie;
   `{{ contact.FIRSTNAME }}` para personalizar).
3. Envía una prueba a tu correo, revisa en celular y escritorio, y programa el envío.
Regla de cumplimiento: a quien solo autorizó "avísame del lanzamiento" no se le mandan ofertas; usa el
segmento de quienes sí aceptaron novedades.
