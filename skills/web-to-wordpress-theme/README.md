# Skill: de un sitio web a un tema de WordPress con su contenido

Instrucciones y una plantilla funcional para que una IA convierta un sitio hecho desde cero (Astro, React/Vite,
Node, HTML estático…) en un **tema de WordPress a medida con el contenido ya cargado**: secciones como bloques
Gutenberg (Carbon Fields incluido en el tema), ajustes y colecciones administrables, SEO, formulario de
contacto y un **importador idempotente** que deja un WordPress limpio igual que el sitio original. El punto de
entrada es [SKILL.md](SKILL.md).

## Qué cubre

- Análisis del sitio fuente y mapeo a bloques, ajustes, tipos de contenido, menús y entradas.
- Esqueleto de tema listo para copiar (`assets/theme-template/`), sin datos de ningún cliente.
- Bloques con campos editables y render que replica el marcado original para reutilizar su CSS y JS.
- Semilla de contenido (`seed/content.json` + medios sin IDs) y script de extracción reejecutable.
- Importador por WP-CLI y por pantalla de admin; idempotente; restaura medios sin archivo.
- SEO (título, descripción, OG, JSON-LD, `noindex` fuera de producción, redirecciones 301), formulario de
  contacto sin plugin o con Contact Form 7.
- Módulos opcionales: varios idiomas (Polylang) y varios países con catálogo.
- WordPress local, paquete ZIP y LEEME de implementación para quien instala en el servidor.
- Verificación y lista de trampas conocidas (Carbon Fields, importación, caché, correo).

## Archivos

```text
web-to-wordpress-theme/
├── SKILL.md                    Flujo, reglas y fases
├── references/                 Una guía por fase y por módulo + problemas conocidos + verificación
└── assets/
    ├── theme-template/         Esqueleto del tema (tokens __pfx__, __THEME_SLUG__…)
    ├── optional/               Módulo de idiomas (Polylang)
    ├── tools/package.py        Empaquetado del tema
    └── handoff/                Plantilla del LEEME de implementación
```

## Requisitos

- El código y el contenido del sitio fuente.
- Un WordPress local para probar (LocalWP, wp-env, Docker…) con WP-CLI.
- Para el tema: WordPress 6.5+ y PHP 7.4+ en el servidor final.
- Carbon Fields 3.6 (se copia dentro del tema una vez, ver
  [arquitectura-tema.md](references/arquitectura-tema.md)). Se necesita Composer **solo** en tu máquina para
  descargarlo, o el release de GitHub.
- Python 3 (extracción y empaquetado) o Node, según prefieras.

## Instalar

Copia la carpeta `web-to-wordpress-theme` completa:

| Herramienta | Dónde |
|---|---|
| Claude Code | `~/.claude/skills/` (todos tus proyectos) o `.claude/skills/` del proyecto |
| Kiro | `.kiro/skills/` del proyecto |
| Codex CLI y otras con Agent Skills | `~/.agents/skills/` o `.agents/skills/` del proyecto (o la carpeta de skills que use la herramienta) |
| Cursor, Windsurf, Copilot, Gemini u otras sin skills | Copia la carpeta al proyecto y en el chat di: «Lee `web-to-wordpress-theme/SKILL.md` y síguelo para crear el tema de WordPress de este sitio». También puedes referenciarla desde `AGENTS.md` o las reglas del proyecto. |

Más detalles por herramienta en las [instrucciones de uso](../../Instrucciones.md).

## Usar

Pídele algo como «Usa la skill web-to-wordpress-theme para crear el tema de WordPress y el contenido semilla de
este sitio» indicando la carpeta del proyecto. La IA te hará algunas preguntas (prefijo, idiomas, formulario,
hosting), propondrá el mapeo sección → bloque, construirá el tema, generará el seed y te dejará el ZIP y el
LEEME de instalación. No modifica el proyecto original: el tema y las herramientas se crean en carpetas nuevas.
