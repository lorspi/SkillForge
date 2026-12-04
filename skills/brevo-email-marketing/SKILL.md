---
name: brevo-email-marketing
description: Implementa en cualquier proyecto web la captación de contactos para email marketing con Brevo (antes Sendinblue) y doble confirmación por correo — newsletter, lista de espera, recurso descargable, registro de interesados o cualquier formulario de suscripción —, con un endpoint de servidor que guarda la clave, varios formularios en un solo endpoint, protección contra bots (campo trampa, tiempo mínimo, Turnstile opcional), plantillas de correo con la marca, páginas de confirmación, atributos para segmentar y guía para bienvenida automática y campañas. Úsala cuando pidan conectar un formulario a Brevo, "newsletter", "suscripción", "lista de espera", "avísame", "double opt-in", "lead magnet" o email marketing con Brevo. La IA escribe todo el código y guía al usuario, paso a paso, en lo que solo él puede hacer (cuenta, dominio, clave de API, variables de entorno, automatizaciones).
---

# Email marketing con Brevo (captación con doble confirmación)

Patrón probado en producción: un formulario del sitio envía los datos a un endpoint propio; el endpoint
filtra bots, valida el consentimiento y pide a Brevo que mande un correo de confirmación con la marca; la
persona toca el enlace, Brevo la agrega a la(s) lista(s) y la lleva a una página de gracias. A partir de ahí
el usuario usa esas listas en Brevo para bienvenidas automáticas, segmentos y campañas.

```
Formulario(s) ──POST JSON──▶ /api/suscribir ──▶ Brevo /v3/contacts/doubleOptinConfirmation
 (trampa, t, token,           (origen, bots, validación,       │
  formulario)                  Turnstile, listas por formulario) ▼
                                                         Correo "Confirma" (plantilla con {{ doubleoptin }})
                                                                │ clic
                                                                ▼
                                          Contacto en la(s) lista(s) + redirección a /gracias/
                                                                │
                                          Automatización de bienvenida · segmentos · campañas (en Brevo)
```

## Reparto del trabajo

| La IA hace sola | El usuario hace (guiado) |
|---|---|
| Endpoint, adaptador de la plataforma, formularios, estados, página(s) de gracias | Cuenta de Brevo y datos de la empresa |
| Plantillas de correo con la marca del proyecto | Autenticar el dominio y crear el remitente |
| `brevo.config.json`, script de configuración, `.env.example`, README | Crear la clave de API y desactivar el bloqueo de IP |
| Mención de Brevo en la política de privacidad (borrador) | Correr el script con su clave y pasar la salida |
| Revisar la salida del script y armar las variables | Poner las variables y secretos en el hosting; redeploy |
| HTML de bienvenida y de campañas, propuesta de segmentos | Turnstile, automatizaciones, segmentos y campañas en los paneles |

## Reglas que no se negocian

1. **La clave de API nunca pasa por la IA.** No la pidas, no la escribas en archivos, comandos ni registros.
   El usuario la pone en su hosting o la escribe en el prompt oculto del script. Si la pega en el chat: no la
   repitas y recomiéndale revocarla.
2. **Nunca llames a Brevo desde el navegador.** Siempre a través del endpoint propio.
3. **Doble confirmación por defecto** y consentimiento explícito (casilla sin marcar, con enlace a la
   política de privacidad). La variante sin confirmación solo si el usuario la pide sabiendo el riesgo.
4. **Registros sin datos personales:** solo códigos de resultado y la clave del formulario.
5. **Duplicados = éxito; otros errores no se ocultan.** "Ya existe" responde `ok` (no revela quién está
   suscrito); "lista o plantilla no existe" es un error real.
6. **No inventes IDs ni valores** de Brevo: salen del script o del usuario.
7. Respeta el stack, las convenciones, el idioma y el sistema de diseño del proyecto. No agregues
   dependencias: el núcleo usa solo `fetch`.

## Flujo

### Fase 0 · Reconocer el proyecto (sin preguntar lo que se puede leer)

- Framework, hosting y dónde puede correr código de servidor (lee `package.json`, configs de
  `wrangler`/`vercel`/`netlify`, carpetas `functions/`, `api/`, `app/api/`). Si es un sitio estático sin
  funciones, ver la última sección de `references/endpoint.md`.
- Formularios existentes que haya que conectar, idioma del sitio, sistema de diseño, logo en PNG, colores,
  si hay política de privacidad y página de gracias, si ya hay Turnstile o integración de Brevo.
- Si existe `BREVO-PENDIENTES.md`, es una sesión retomada: lee el estado y sigue desde ahí.

Pregunta solo lo que no se puede inferir, todo junto y con valores por defecto propuestos:
- **Qué formularios** y para qué (newsletter, lista de espera, descarga…), y si comparten lista.
- **Qué datos** pedir además del correo (por defecto: ninguno, o nombre si se va a personalizar).
- **Dominio del remitente** (por defecto el del sitio) y correo de contacto para el mensaje de error.
- **Turnstile** sí/no (por defecto sí si el hosting es Cloudflare; si no, opcional).

### Fase 1 · Implementar (la IA sola)

1. **Endpoint:** copia `assets/suscripcion.ts` al código de servidor del proyecto, ajusta `CONFIG`
   (formularios, origen, redirección, campos y sus atributos, acción de Turnstile, tiempo mínimo) y conéctalo
   con el adaptador de `references/endpoint.md`.
2. **Formularios:** según `references/formulario.md`, cada uno con su clave `formulario`, textos de
   consentimiento y éxito acordes al caso. Si ya existen, conéctalos sin rediseñarlos.
3. **Página(s) de confirmación** (`/gracias/` u otras), con `noindex`.
4. **Plantilla(s):** copia `assets/plantilla-confirmacion.html` a `emails/brevo-confirmacion.html` (una por
   formulario si el mensaje cambia), reemplaza todos los `%%…%%` con la marca, borra el comentario inicial y
   verifica que quede `{{ doubleoptin }}` en los enlaces. El logo debe ser PNG en una URL https pública del
   sitio (crea `public/email/logo.png` o similar si hace falta, a partir del logo existente).
5. **Configuración:** copia `scripts/brevo.mjs` a `scripts/` del proyecto y crea `brevo.config.json` desde
   `assets/brevo.config.example.json` con listas, atributos (los de `CONFIG.campos` + `FORMULARIO`,
   `FECHA_CONSENTIMIENTO`, `ORIGEN`), plantillas, formularios y redirecciones. Tipos: `text`, `boolean`,
   `date`, `float`. Los IDs quedan vacíos.
6. **Secretos fuera del repo:** `.env.example` (o `.dev.vars.example`) con los nombres sin valores, y que
   `.env`, `.env.local`, `.dev.vars` estén en `.gitignore`.
7. **Documentación:** sección corta en el README (cómo funciona, variables, cómo cambiar la plantilla,
   cómo probar en local).
8. **Privacidad:** agrega Brevo como encargado en la política si existe (borrador para revisión) o avisa que falta.
9. **Estado:** crea `BREVO-PENDIENTES.md` desde `assets/BREVO-PENDIENTES.md` y marca lo hecho.
10. **Comprueba** lo que puedas sin credenciales: compilación/tipos, que el endpoint responda 503
    `unavailable` sin variables y 422 sin consentimiento, y que el formulario muestre el mensaje de salida.

Al terminar, resume en pocas líneas qué archivos creaste o cambiaste y pasa a la fase 2.

### Fase 2 · Guiar al usuario (un paso a la vez)

Sigue `references/guia-usuario.md`: pasos 1–7 para dejar la captación funcionando, 8–10 (bienvenida,
segmentos, campañas) al final, según lo que quiera hacer. Cada paso con el formato *Por qué / Qué hacer /
Respóndeme*, espera la respuesta, actualiza `BREVO-PENDIENTES.md` y continúa. Cuando el usuario pegue la
salida del script, léela tú: si hay ✘, explica el arreglo concreto; si todo está ✔, arma la tabla de
variables con los valores reales.

Si tienes herramientas que pueden hacer parte de un paso (CLI de la plataforma o del DNS ya autenticadas),
ofrécelo y pide confirmación; los secretos siguen siendo del usuario.

### Fase 3 · Verificar

- `node scripts/brevo.mjs verificar` (lo corre el usuario) debe terminar en "Todo listo en Brevo".
- Opcional: `node scripts/brevo.mjs probar su@correo.com [formulario]` prueba Brevo sin pasar por el sitio.
- Prueba de punta a punta del paso 7 en producción, por cada formulario.
- Marca todo en `BREVO-PENDIENTES.md`. Cuando la captación funcione y no queden pasos opcionales pendientes,
  ofrece borrar ese archivo.

## Problemas frecuentes

| Síntoma | Causa probable | Arreglo |
|---|---|---|
| El formulario dice "no pudimos guardar" | Faltan variables (503) o no se redesplegó | Revisa variables en el entorno correcto y redeploy |
| 401 con mención de IP en los registros | Bloqueo de IP autorizadas en Brevo | Desactivarlo (paso 3) |
| `brevo_error` "does not exist" | ID de lista o plantilla equivocado | `brevo.mjs verificar` y corregir variables |
| No llega el correo | Plantilla sin etiqueta `optin`, inactiva o remitente sin verificar; o cayó en spam | `verificar`; autenticar dominio (DKIM/DMARC) |
| El correo llega sin nombre | El atributo es `NOMBRE` y no `FIRSTNAME`, o el formulario no pide nombre | Ajustar `CONFIG.campos`, config y plantilla |
| Brevo rechaza actualizar la plantilla por API | Fue creada con el editor visual | Pegar el HTML a mano o crear una nueva (editor de código) |
| `challenge` siempre | `action` distinta entre widget y endpoint, o el dominio no está en `TURNSTILE_HOSTNAMES` | Igualar `subscribe` y agregar el dominio |
| En local las funciones no corren | El servidor de desarrollo del framework no ejecuta Functions | Usar el comando local de la plataforma (`references/endpoint.md`) |
| Muchos `bot_trap` de personas reales | `tiempoMinimoMs` alto para un formulario de un solo campo | Bajarlo a ~1200 |

## Archivos de esta skill

- `assets/suscripcion.ts` — núcleo del endpoint (estándar web, sin dependencias).
- `assets/plantilla-confirmacion.html` — correo de confirmación con marcadores `%%…%%`.
- `assets/brevo.config.example.json` — configuración de listas, atributos, plantillas y formularios.
- `assets/BREVO-PENDIENTES.md` — seguimiento del estado entre sesiones y herramientas.
- `scripts/brevo.mjs` — configurar / verificar / subir plantillas / probar (lo corre el usuario con su clave).
- `references/endpoint.md` — contrato del endpoint y adaptadores por plataforma.
- `references/formulario.md` — formularios, script de cliente, textos por caso y página de confirmación.
- `references/guia-usuario.md` — los 10 pasos del usuario, con rutas en los paneles.
