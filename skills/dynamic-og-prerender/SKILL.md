---
name: dynamic-og-prerender
description: Genera metaetiquetas Open Graph y Twitter Card por página en SPAs y sitios estáticos sin SSR (React, Vue, Svelte con Vite…), creando en el build un index.html estático por ruta con título, descripción e imagen propios a partir de Markdown con frontmatter, JSON o un CMS. Los rastreadores de redes sociales ven las etiquetas correctas y los usuarios siguen con la SPA. Funciona en Firebase Hosting, Netlify, Vercel, Cloudflare Pages o GitHub Pages. Úsala cuando pidan "Open Graph", "og:image", "vista previa al compartir en WhatsApp/Facebook/LinkedIn/X", "meta tags por página" o que los enlaces del blog o de productos se vean bien al compartirlos, y el proyecto no tenga un framework SSR que ya lo resuelva.
inclusion: manual
---

# Dynamic Open Graph Pre-rendering

Generate per-page Open Graph meta tags for static/SPA sites by creating static HTML files at build time. This approach works without SSR — social media crawlers get proper OG tags while real users still get the SPA experience.

## When to use

- The project is a client-side SPA (React, Vue, Svelte, etc.) deployed as static files
- The user wants different OG title, description, and image per page (e.g., blog posts, product pages)
- The hosting is static (Firebase Hosting, Netlify, Vercel static, Cloudflare Pages, GitHub Pages, etc.)
- There is no SSR framework (Next.js, Nuxt, Astro, etc.) already handling this

## How it works

1. A post-build script reads the content source (Markdown with frontmatter, JSON, CMS data, etc.)
2. For each page that needs custom OG tags, it copies the built `index.html` and replaces the meta tags
3. The output is placed at the correct path in `dist/` so the hosting serves it directly
4. The SPA still boots normally for real users (same scripts, same body)

## Implementation steps

### 1. Identify the content source

Find where page metadata lives:
- Markdown files with YAML frontmatter (title, description/excerpt, image)
- A JSON/JS data file with page entries
- An API or CMS that can be queried at build time

### 2. Identify existing OG tags in index.html

Look at the root `index.html` for existing `<meta property="og:*">` and `<meta name="twitter:*">` tags. The script will replace these with per-page values.

If the project does NOT have OG tags in `index.html` yet, add them first — the script replaces existing tags, it does not insert new ones.

### 3. Create the post-build script

Create `scripts/generate-og-pages.ts` (or `.js` if no TypeScript) with this structure:

```typescript
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const ROOT = path.resolve(__dirname, '..');
const DIST_DIR = path.join(ROOT, 'dist');
const BASE_URL = ''; // ← Set to the production URL (e.g., 'https://example.com')

// Content source path — adapt to the project
const CONTENT_DIR = path.join(ROOT, 'src', 'content', 'blog');

interface PageMeta {
  slug: string;
  title: string;
  description: string;
  image?: string; // Absolute path from root (e.g., '/blog/my-image.webp')
}

function getPages(): PageMeta[] {
  // ← Adapt this function to read from whatever content source the project uses
  // For Markdown with YAML frontmatter, parse the files with js-yaml
  // For JSON, just read/import the file
  // Return an array of { slug, title, description, image }
  return [];
}

function generateHtml(template: string, page: PageMeta, routePrefix: string): string {
  const title = page.title;
  const description = page.description;
  const url = `${BASE_URL}/${routePrefix}/${page.slug}/`;
  const image = page.image ? `${BASE_URL}${page.image}` : `${BASE_URL}/og-image.png`;

  let html = template;

  // Replace title
  html = html.replace(/<title>[^<]*<\/title>/, `<title>${escapeHtml(title)}</title>`);

  // Replace meta description
  html = html.replace(
    /<meta name="description" content="[^"]*" \/?>/, 
    `<meta name="description" content="${escapeAttr(description)}" />`
  );

  // Replace OG tags
  html = html.replace(/<meta property="og:type" content="[^"]*" \/?>/, `<meta property="og:type" content="article" />`);
  html = html.replace(/<meta property="og:url" content="[^"]*" \/?>/, `<meta property="og:url" content="${escapeAttr(url)}" />`);
  html = html.replace(/<meta property="og:title" content="[^"]*" \/?>/, `<meta property="og:title" content="${escapeAttr(title)}" />`);
  html = html.replace(/<meta property="og:description" content="[^"]*" \/?>/, `<meta property="og:description" content="${escapeAttr(description)}" />`);
  html = html.replace(/<meta property="og:image" content="[^"]*" \/?>/, `<meta property="og:image" content="${escapeAttr(image)}" />`);

  // Replace Twitter/X tags
  html = html.replace(/<meta name="twitter:url" content="[^"]*" \/?>/, `<meta name="twitter:url" content="${escapeAttr(url)}" />`);
  html = html.replace(/<meta name="twitter:title" content="[^"]*" \/?>/, `<meta name="twitter:title" content="${escapeAttr(title)}" />`);
  html = html.replace(/<meta name="twitter:description" content="[^"]*" \/?>/, `<meta name="twitter:description" content="${escapeAttr(description)}" />`);
  html = html.replace(/<meta name="twitter:image" content="[^"]*" \/?>/, `<meta name="twitter:image" content="${escapeAttr(image)}" />`);

  return html;
}

function escapeHtml(str: string): string {
  return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

function escapeAttr(str: string): string {
  return str.replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

async function main() {
  const templatePath = path.join(DIST_DIR, 'index.html');
  if (!fs.existsSync(templatePath)) {
    console.error('❌ dist/index.html not found. Run the build first.');
    process.exit(1);
  }
  const template = fs.readFileSync(templatePath, 'utf-8');

  const pages = getPages();
  const routePrefix = 'blog'; // ← Adapt to match the URL route prefix

  console.log(`📝 Generating OG pages for ${pages.length} entries...`);

  for (const page of pages) {
    const outputDir = path.join(DIST_DIR, routePrefix, page.slug);
    fs.mkdirSync(outputDir, { recursive: true });

    const html = generateHtml(template, page, routePrefix);
    fs.writeFileSync(path.join(outputDir, 'index.html'), html, 'utf-8');

    console.log(`  ✅ /${routePrefix}/${page.slug}/`);
  }

  console.log(`\n🎉 Done! ${pages.length} OG pages generated.`);
}

main().catch(err => {
  console.error('❌ Error:', err);
  process.exit(1);
});
```

### 4. Install tsx (TypeScript runner)

```bash
npm install --save-dev tsx
```

If the project is JavaScript-only, the script can be written as `.mjs` and run with `node` directly — no extra dependency needed.

### 5. Update the build script in package.json

Append the OG generation after the existing build command:

```json
{
  "scripts": {
    "build": "<existing-build-command> && tsx scripts/generate-og-pages.ts",
    "generate-og": "tsx scripts/generate-og-pages.ts"
  }
}
```

### 6. Ensure the hosting serves static files with priority

The hosting must serve `dist/<route>/<slug>/index.html` directly when the URL matches, BEFORE falling back to the SPA's root `index.html`.

- **Firebase Hosting**: Works by default with `cleanUrls: true`. Static files take priority over rewrites.
- **Netlify**: Works by default. Static files take priority over `_redirects` rules.
- **Vercel (static)**: Works by default. Files in output directory are served first.
- **Cloudflare Pages**: Works by default. `_redirects` only apply when no file matches.
- **GitHub Pages**: Works by default for folder-based `index.html` files.
- **Apache/Nginx**: Serve static files first, then fallback to index.html for 404s.

### 7. Verify locally

⚠️ `vite preview` does NOT work for verification — it always falls back to root `index.html` as SPA.

Use the hosting platform's local emulator or a static file server:

- **Firebase**: `firebase emulators:start --only hosting`
- **Netlify**: `npx netlify dev --dir dist`
- **General**: `npx serve dist` (serves static files without SPA fallback)

Then open the URL and use "View Page Source" (Ctrl+U) to confirm the OG tags. Do NOT rely on DevTools Elements tab — that shows the DOM after JavaScript runs.

### 8. Validate with social media tools

- [Facebook Sharing Debugger](https://developers.facebook.com/tools/debug/)
- [Twitter Card Validator](https://cards-dev.twitter.com/validator)
- [OpenGraph.xyz](https://www.opengraph.xyz/)
- [LinkedIn Post Inspector](https://www.linkedin.com/post-inspector/)

## Adapting for different content sources

### Markdown with YAML frontmatter (most common)

```typescript
import yaml from 'js-yaml';

function getPages(): PageMeta[] {
  const files = fs.readdirSync(CONTENT_DIR).filter(f => f.endsWith('.md'));
  return files.map(file => {
    const raw = fs.readFileSync(path.join(CONTENT_DIR, file), 'utf-8');
    const match = raw.match(/^---\n([\s\S]*?)\n---/);
    if (!match) return null;
    const data = yaml.load(match[1]) as Record<string, any>;
    return {
      slug: file.replace('.md', ''),
      title: data.title || '',
      description: data.excerpt || data.description || '',
      image: data.seo?.image?.src || data.image || data.coverImage,
    };
  }).filter(Boolean) as PageMeta[];
}
```

### JSON data file

```typescript
import data from '../src/data/projects.json' assert { type: 'json' };

function getPages(): PageMeta[] {
  return data.map(item => ({
    slug: item.slug,
    title: item.name,
    description: item.summary,
    image: item.coverImage,
  }));
}
```

### Multiple route groups

If you need OG tags for `/blog/:slug`, `/projects/:slug`, etc.:

```typescript
const routeGroups = [
  { prefix: 'blog', contentDir: 'src/content/blog' },
  { prefix: 'projects', contentDir: 'src/content/projects' },
];

for (const group of routeGroups) {
  const pages = getPages(group.contentDir);
  for (const page of pages) {
    const outputDir = path.join(DIST_DIR, group.prefix, page.slug);
    fs.mkdirSync(outputDir, { recursive: true });
    const html = generateHtml(template, page, group.prefix);
    fs.writeFileSync(path.join(outputDir, 'index.html'), html, 'utf-8');
  }
}
```

## Important notes

- The `og:image` must be an absolute URL including protocol and domain (e.g., `https://example.com/images/post.jpg`)
- Always include `<meta name="twitter:card" content="summary_large_image" />` for proper Twitter/X previews
- If the project adds new pages dynamically (CMS), a rebuild + redeploy is needed for the OG tags to update
- This does NOT help with client-side-only dynamic content — only pages whose metadata is known at build time
- The generated HTML files are identical to the SPA root except for the meta tags, so the app works normally for users
