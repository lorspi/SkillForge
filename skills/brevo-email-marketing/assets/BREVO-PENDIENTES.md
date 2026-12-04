# Email marketing con Brevo · estado

Lo lleva la IA para retomar en otra sesión o con otra herramienta. No escribas aquí claves ni secretos.

## Decisiones
- Plataforma / hosting: `<…>` · Ruta del endpoint: `<…>` · Atributo de nombre: `FIRSTNAME|NOMBRE`
- Formularios: `<clave> → lista <…>, plantilla <…>, gracias <…>` (uno por línea)
- Campos extra y su atributo: `<…>`
- Turnstile: `sí|no`

## Hecho por la IA
- [ ] Endpoint `POST <ruta>` → `<archivo>`
- [ ] Formulario(s) → `<archivos>`
- [ ] Página(s) de confirmación → `<rutas>`
- [ ] Plantilla(s) de confirmación → `emails/…`
- [ ] `brevo.config.json` y `scripts/brevo.mjs`
- [ ] `.env.example` / documentación en el README
- [ ] Política de privacidad (Brevo como encargado) → `<archivo o "no existe: avisado">`

## Pendiente del usuario
- [ ] Paso 1 · Cuenta de Brevo
- [ ] Paso 2 · Dominio autenticado y remitente → remitente: `<correo>`
- [ ] Paso 3 · Clave de API creada (bloqueo de IP desactivado)
- [ ] Paso 4 · `node scripts/brevo.mjs configurar` → listas `<ids>`, plantillas `<ids>`
- [ ] Paso 5 · Variables de entorno en `<plataforma>` + redeploy
- [ ] Paso 6 · Turnstile (opcional) → sitekey `<pública>`
- [ ] Paso 7 · Prueba de punta a punta
- [ ] Paso 8 · Bienvenida automática (opcional)
- [ ] Paso 9 · Segmentos (opcional)
- [ ] Paso 10 · Primera campaña (opcional)
