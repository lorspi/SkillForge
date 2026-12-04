# Skill: Open Graph por página sin SSR

Instrucciones para que una IA haga que cada página de una SPA o sitio estático tenga su propia vista previa
al compartirla (WhatsApp, Facebook, LinkedIn, X…), sin migrar a un framework con SSR. El punto de entrada es
[SKILL.md](SKILL.md).

## Cómo funciona

1. Después del build, un script lee el contenido del sitio (Markdown con frontmatter, JSON o un CMS).
2. Por cada página copia el `index.html` generado y reemplaza las etiquetas `og:*` y `twitter:*` con su
   título, descripción e imagen.
3. Guarda el archivo en la ruta correcta dentro de `dist/`, así el hosting lo sirve directamente.
4. Los rastreadores leen las etiquetas correctas y las personas siguen usando la SPA igual que siempre.

## Requisitos

- SPA o sitio estático (React, Vue, Svelte con Vite…) sin un framework SSR que ya resuelva esto (Next.js,
  Nuxt, Astro).
- Hosting estático: Firebase Hosting, Netlify, Vercel, Cloudflare Pages, GitHub Pages u otro similar.
- Node para el script de build (`tsx` si es TypeScript).

## Instalar

Copia la carpeta `dynamic-og-prerender` completa:

| Herramienta | Dónde |
|---|---|
| Claude Code | `~/.claude/skills/` (todos tus proyectos) o `.claude/skills/` del proyecto |
| Kiro | `.kiro/skills/` del proyecto |
| Codex CLI y otras con Agent Skills | `~/.agents/skills/` o `.agents/skills/` del proyecto (o la carpeta de skills que use la herramienta) |
| Cursor, Windsurf, Copilot, Gemini u otras sin skills | Copia la carpeta al proyecto y en el chat di: «Lee `dynamic-og-prerender/SKILL.md` y síguelo para generar las etiquetas Open Graph de cada página». También puedes referenciarla desde `AGENTS.md` o las reglas del proyecto. |

Más detalles por herramienta en las [instrucciones de uso](../../Instrucciones.md).

## Usar

Pídele algo como «Usa la skill dynamic-og-prerender para que cada artículo del blog muestre su título e
imagen al compartirlo». Si el contenido cambia desde un CMS, hay que volver a compilar y publicar para que
se actualicen las vistas previas.
