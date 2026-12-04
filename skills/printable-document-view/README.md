# Skill: documento imprimible en PDF

Instrucciones para que una IA cree, en React + Tailwind CSS, una vista de documento que se ve en pantalla como
una hoja A4 y se imprime o guarda como PDF exactamente igual con `window.print()`, sin librerías de PDF.
Sirve para facturas, cotizaciones, recibos, certificados, contratos, cuentas de cobro y documentos parecidos.
El punto de entrada es [SKILL.md](SKILL.md).

## Qué cubre

- Componente del documento (`PrintableDocument.tsx`) con estilos `@media print` incluidos.
- Página contenedora (`DocumentView.tsx`) con navegación y botón de imprimir, y variante en modal.
- Documentos de varias páginas, nombre del PDF a partir de `document.title`, firma como imagen, montos en
  letras (español) y texto con negritas.
- Checklist para comprobar que el contenido cabe en A4 sin páginas de más.

## Requisitos

React 18+ y Tailwind CSS 3+. `lucide-react` es opcional (íconos).

## Instalar

Copia la carpeta `printable-document-view` completa:

| Herramienta | Dónde |
|---|---|
| Claude Code | `~/.claude/skills/` (todos tus proyectos) o `.claude/skills/` del proyecto |
| Kiro | `.kiro/skills/` del proyecto |
| Codex CLI y otras con Agent Skills | `~/.agents/skills/` o `.agents/skills/` del proyecto (o la carpeta de skills que use la herramienta) |
| Cursor, Windsurf, Copilot, Gemini u otras sin skills | Copia la carpeta al proyecto y en el chat di: «Lee `printable-document-view/SKILL.md` y síguelo para crear la vista imprimible de la factura». También puedes referenciarla desde `AGENTS.md` o las reglas del proyecto. |

Más detalles por herramienta en las [instrucciones de uso](../../Instrucciones.md).

## Usar

Pídele algo como «Con la skill printable-document-view, crea la vista de la cotización para que el cliente
la descargue en PDF». Para probarla, abre la vista previa de impresión del navegador (Ctrl+P / Cmd+P).
