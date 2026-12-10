# 6. Diseño: pasar CSS, JS, fuentes e imágenes al tema

Objetivo: el tema se ve y se comporta **igual** que el sitio fuente, sin reescribir el diseño. Se logra
reutilizando el CSS tal cual y replicando el marcado ([bloques.md](bloques.md)). El JS se reescribe a JS plano
si el original depende de un framework.

## Estrategia según la tecnología de origen

| Origen | CSS | JS |
|---|---|---|
| **HTML estático / Astro / plantillas simples** | Copiar el CSS compilado (o los `<style>` de los componentes, unidos en orden) a `assets/css/theme.css` | Pasar los `<script>` de los componentes a un único `assets/js/theme.js` en JS plano, sin módulos ni dependencias |
| **React / Vue / Svelte (Vite)** | Un **segundo build de Vite** que compila el CSS compartido a `theme.css` (ver abajo): un solo CSS para el sitio y el tema | El mismo build empaqueta el JS "de comportamiento" (no los componentes) como IIFE: `theme.js` |
| **Tailwind** | Ejecutar el CLI de Tailwind apuntando a los PHP del tema (`content: ['./**/*.php']`) para que genere solo las clases usadas; la salida va a `theme.css` | igual que arriba |
| **Node + motor de plantillas (EJS, Handlebars, Nunjucks…)** | CSS estático tal cual | JS del cliente tal cual |

Si el proyecto fuente sigue vivo (se seguirá diseñando allí y pasando al tema), documente el flujo en
`docs/wordpress.md`: *diseñar en el proyecto → `npm run build:theme` → recargar WordPress*. Los cambios de
CSS y de comportamiento llegan solos; los de **estructura HTML** hay que replicarlos en el render PHP del
bloque (tabla *componente → bloque → función de render* en la documentación del proyecto).

### Build de Vite para el tema (React/Vue/Svelte)

`vite.theme.config.ts` en la raíz del proyecto fuente:

```ts
import { defineConfig } from 'vite';
import { copyFileSync, mkdirSync, rmSync } from 'node:fs';
import { resolve } from 'node:path';

const out = resolve(__dirname, 'wp-theme/<slug>/assets');

export default defineConfig({
  publicDir: false,
  base: './',                       // las fuentes se referencian relativas al CSS
  build: {
    outDir: out,
    emptyOutDir: false,             // conserva editor.css, favicon/, img/
    cssCodeSplit: false,            // un solo CSS
    assetsInlineLimit: 0,           // las fuentes no se incrustan: se copian a assets/fonts
    modulePreload: false,
    sourcemap: false,
    rollupOptions: {
      input: resolve(__dirname, 'src/wp/main.ts'),   // punto de entrada SOLO con comportamiento (sin React)
      output: {
        format: 'iife',             // un script clásico, sin type="module"
        entryFileNames: 'theme.js',
        assetFileNames: (info) => {
          const name = info.names?.[0] ?? '';
          if (name.endsWith('.css')) return 'css/theme.css';
          if (/\.(woff2?|ttf)$/.test(name)) return 'fonts/[name][extname]';
          return '[name][extname]';
        },
      },
    },
  },
  plugins: [{
    name: 'theme-static',
    buildStart() { rmSync(resolve(out, 'fonts'), { recursive: true, force: true }); },
    closeBundle() {
      mkdirSync(resolve(out, 'img'), { recursive: true });
      for (const f of ['logo.svg']) copyFileSync(resolve(__dirname, 'public/img', f), resolve(out, 'img', f));
    },
  }],
});
```

`package.json`: `"build:theme": "vite build --config vite.theme.config.ts"`, `"watch:theme": "… --watch"`,
`"zip:theme": "npm run build:theme && python tools/package.py"`.

El punto de entrada `src/wp/main.ts` importa los estilos compartidos y el código de comportamiento
(scroll suave, revelados, menú móvil, transiciones) pero **no** monta React: el HTML lo pone PHP. El código
de comportamiento debe engancharse por atributos `data-*` o clases del marcado, no por componentes. Si hoy
vive dentro de componentes React, extráigalo a módulos que reciben el elemento del DOM.

Ajuste las rutas del CSS (`url(...)` de fuentes) para que, tras el build, apunten a `../fonts/…` (el CSS está
en `assets/css/` y las fuentes en `assets/fonts/`).

## Fuentes

- **Autoalojadas**, no de Google Fonts en línea (privacidad, rendimiento, sin dependencia externa). Si el
  proyecto fuente usa `@fontsource`, el build las copia solas; si no, descargue los `.woff2` variables
  (latin y latin-ext como mínimo) a `assets/fonts/`.
- `font-display: swap` y `<link rel="preload" as="font" crossorigin>` de **la fuente del texto que más pinta
  arriba** (la del titular del hero): se hace en `setup.php`. Ajuste el nombre del archivo.
- Incluya el archivo de licencia (OFL) junto a las fuentes.

## Imágenes del diseño que no son contenido

Logos fijos, fondos decorativos, iconos: `assets/img/`. El **logo** además es un ajuste editable. Imágenes que
el cliente cambiará (fotos de secciones) **no** van en `assets/`: son medios importados desde `seed/media/`.

## Favicon

`assets/favicon/` con `favicon.ico`, `favicon.svg`, `apple-touch-icon.png`, `icon-192.png`, `icon-512.png` y
`site.webmanifest`. `setup.php` los imprime solo si el editor no fijó un Icono del sitio.

## JS: reglas

- JS plano (ES2015+), un solo archivo, `defer`. Sin jQuery ni dependencias nuevas.
- Se engancha a **atributos y clases del marcado** que el render conserva (`data-reveal`, `[data-menu-toggle]`…).
- Si el original oculta contenido hasta animarlo (`opacity: 0`), el CSS debe mostrarlo cuando no hay JS o
  cuando el usuario prefiere menos movimiento (`prefers-reduced-motion`). `setup.php` añade la clase `js` al
  `<html>` antes del primer pintado para esto.
- Estado entre páginas (transiciones tipo SPA, detección de país/idioma): guárdelo en `sessionStorage` o
  cookies; el sitio ya no es SPA, cada página es una carga completa.
- Pase al JS los datos de PHP con `wp_add_inline_script( 'handle', 'window.X=' . wp_json_encode( $datos ) . ';', 'before' )`.
- El formulario de contacto ya trae su JS en `theme.js` ([formulario-contacto.md](formulario-contacto.md)).

## Rendimiento del front (lo que ya hace la plantilla y lo que falta)

Hecho: un CSS, un JS con `defer`, una fuente precargada, sin CSS de bloques del núcleo en las páginas,
miniaturas WebP, `fetchpriority="high"` y `loading="eager"` en la imagen principal, el resto `lazy`.
Falta revisarlo con Lighthouse y la skill `web-perf` si está disponible: LCP, CLS (dimensiones de las imágenes
con `width/height` o `aspect-ratio`), peso de las imágenes importadas.
