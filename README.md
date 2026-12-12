# SkillForge

> Forjando habilidades para una IA más útil.

SkillForge es una colección abierta de skills para IA creadas y compartidas por Lorspi. Cada skill está diseñada para resolver problemas reales, automatizar tareas o ampliar las capacidades de agentes inteligentes.

El objetivo de este repositorio es ofrecer recursos prácticos, reutilizables y fáciles de adaptar para que desarrolladores, creadores y equipos puedan construir mejores experiencias con inteligencia artificial.

## ¿Qué es una skill?

Una skill es un conjunto de instrucciones, conocimiento especializado, contexto y buenas prácticas que permite a un agente de IA ejecutar una tarea específica de manera más efectiva.

Las skills de este repositorio están diseñadas para ser reutilizables, fáciles de integrar y basadas en experiencias reales de desarrollo.

## Skills disponibles

| Skill                                                       | Descripción                                                                                                                                                                                                                                                 |
| -------------------------------------------------------------| -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| [wompi-payments](./skills/wompi-payments)                   | Skill para integrar Wompi (pasarela de pagos colombiana) en proyectos con Convex backend. Cubre configuración, widget de checkout, firma de integridad, webhook y procesamiento de pagos.                                                                   |
| [booking-system](./skills/booking-system)                   | Guía completa para implementar un sistema de agendamiento multi-paso en cualquier proyecto React + TypeScript. Independiente de diseño visual, contenido o integraciones específicas.                                                                       |
| [printable-document-view](./skills/printable-document-view) | Crea un componente de visualización de documentos/facturas optimizado para imprimir en PDF mediante `window.print()`. Utiliza React + Tailwind CSS con un diseño de página A4 simulado en pantalla que se corresponde perfectamente con una página impresa. |
| [dynamic-og-prerender](./skills/dynamic-og-prerender) | Genera metaetiquetas Open Graph por página para sitios estáticos/SPA creando archivos HTML estáticos durante la compilación. Este método funciona sin renderizado del lado del servidor (SSR): los rastreadores de redes sociales obtienen las etiquetas OG correctas, mientras que los usuarios reales siguen disfrutando de la experiencia SPA. |
| [calcom-headless-booking](./skills/calcom-headless-booking) | Sistema de reservas headless sobre la Platform API v2 de Cal.com con control total white-label de la interfaz: Drawer responsivo en React + TypeScript (shadcn/ui, Tailwind), proxy en Cloudflare Workers con caché KV y rate limiting, y webhook que envía correos transaccionales con la marca propia vía Resend. |
| [brevo-email-marketing](./skills/brevo-email-marketing) | Implementa la captación de contactos para email marketing con Brevo y doble confirmación (newsletter, lista de espera, recurso descargable…) en cualquier proyecto web: endpoint de servidor sin dependencias, varios formularios, protección contra bots (campo trampa, tiempo mínimo, Turnstile opcional), plantilla de correo con la marca, script de configuración y guía paso a paso para el usuario. |
| [web-to-wordpress-theme](./skills/web-to-wordpress-theme) | Convierte un sitio hecho desde cero (Astro, React, Node, HTML…) en un tema de WordPress a medida con el contenido ya cargado: secciones como bloques Gutenberg (Carbon Fields incluido), ajustes y tipos de contenido administrables, SEO, formulario, importador idempotente (WP-CLI y admin) con semilla de contenido sin IDs, módulos opcionales de idiomas (Polylang) y países, y paquete de entrega con LEEME de instalación. |
| [ai-cost-tracking](./skills/ai-cost-tracking) | Instala en cualquier proyecto una carpeta `.costos/` que lleva el costo de desarrollarlo con IA: lee solos los tokens reales de Claude Code (con historial que sobrevive al borrado de transcripciones) y permite registrar el uso de cualquier otra IA con un comando. Tarifas editables, resumen por día, modelo, herramienta y fase, hook Stop y regla para AGENTS.md. Scripts Node sin dependencias. |
| [bold-payments](./skills/bold-payments) | Integra Bold (Botón de pagos, integración personalizada) en cualquier proyecto web: orden y firma de integridad en el servidor, checkout `BoldCheckout`, webhook con firma HMAC, consulta de estado, estados idempotentes y página de resultado. Adaptadores para Cloudflare, Express y Next.js; sandbox y paso a producción. |

## Instrucciones de uso

Las skills de SkillForge pueden utilizarse en diferentes herramientas de desarrollo asistido por IA como Cursor, Claude Code, Kiro, TRAE, VS Code, Antigravity y otras plataformas compatibles.

Consulta la guía completa de uso para conocer la estructura de las skills, recomendaciones de integración y ejemplos para cada herramienta:

📖 **[Instrucciones de uso](./Instrucciones.md)**

En general, cada skill está compuesta por un archivo principal `SKILL.md` y documentación complementaria dentro de la carpeta `references/`. Se recomienda que la IA tenga acceso a toda la carpeta de la skill para obtener los mejores resultados.

## Filosofía

Las skills publicadas en SkillForge siguen algunos principios simples:

- 🧩 **Reutilizables**: diseñadas para ser utilizadas en múltiples proyectos.
- 🎯 **Enfocadas**: cada skill resuelve un problema específico.
- 🚀 **Prácticas**: construidas a partir de casos de uso reales.
- 🤝 **Abiertas**: compartidas para beneficio de toda la comunidad.
- 🧠 **Compatibles con IA moderna**: pensadas para agentes, asistentes y herramientas impulsadas por LLMs.

## Contribuciones

Las contribuciones son bienvenidas. Si encuentras una mejora, un error o quieres compartir una nueva skill, no dudes en abrir un issue o enviar un pull request.

## Licencia

Este proyecto se distribuye bajo la licencia **MIT**.

Se permite el uso, copia, modificación, distribución y uso comercial de las skills y recursos incluidos en este repositorio, siempre que se conserve el aviso de copyright y la licencia original.

Consulta el archivo [LICENSE](./LICENSE) para más información.