# Herramientas open source para quienes usan el panel (30/11/2026)

**Objetivo**: que el equipo (personas no técnicas) cargue y mantenga artículos y
eBooks con menos esfuerzo y menos errores, integrando herramientas open source
al editor del panel. **Rama**: `feat/panel-editor-tools`, sobre
`feat/resources-cms`; el GIF va en `fix/hero-gif`, desde `main`.
**Entrega**: `ask-on-risk`. **Runners**: `vitest run`,
`php scripts/php-tests/run.php`, `playwright test --config playwright.staging.config.ts`.

## Specs

### S1 — Lo que pidió el usuario
*"busquemos si hay herramientas open source que podamos integrar al panel para
facilitar su uso a los agentes que lo usaran"*, aclarado como *"agentes digo
personas que usaran"*. Tras ver la investigación: *"procedamos con todo lo que
veas necesario y aplicable"*.

La selección la delegó el usuario ("lo que veas necesario y aplicable"); los
puntos siguientes son esa elección, no requisitos literales suyos:

- **S1.1 Reordenar bloques arrastrando** (SortableJS 1.15.7, MIT). Los botones
  de subir y bajar se quedan, para usar el teclado. El orden nuevo se guarda
  igual que con los botones.
- **S1.2 Recorrido guiado** (Driver.js 1.14.0, MIT): se muestra la primera vez
  que alguien abre "Artículos & eBooks" y la primera vez que abre el editor;
  un botón lo repite cuando se quiera.
- **S1.3 Importar un Word (.docx) a bloques** (mammoth 1.13.0, BSD-2-Clause),
  en el navegador, sin mandar el archivo a otro servidor: títulos, párrafos,
  listas, citas, negritas y enlaces. Avisa de lo que no importa.
- **S1.4 Corrector del navegador en el idioma de cada pestaña** (es/en/ca), sin
  librerías.
- **S1.5 Historial de versiones**: cada guardado conserva la versión anterior
  del contenido; desde el editor se ve la lista y se restaura una, que queda
  como cambios sin guardar hasta que se guarda o publica.
- **S1.6 Fuera del panel**: el fondo de «La solución», un GIF de 96 MB que toda
  la web precarga por el menú, pasa a video y deja de precargarse en las
  demás páginas.

Descartadas, con su motivo (L3): Cropper.js (el CSS ya encuadra portadas y
fotos), Editor.js (obliga a rehacer el editor), DOMPurify (el HTML del Word se
lee en un documento inerte y el servidor ya sanea), LanguageTool y
LibreTranslate (necesitan un servidor Java o Python que el hosting no tiene),
jsondiffpatch (para deshacer basta con restaurar; comparar versiones puede
venir después).

## Tasks

| ID | Specs | Ruta | Estado | Evidencia |
|----|-------|------|--------|-----------|
| T1 | S1.1 | pendiente de decidir | pendiente | |
| T2 | S1.2 | pendiente de decidir | pendiente | |
| T3 | S1.3 | pendiente de decidir | pendiente | |
| T4 | S1.4 | pendiente de decidir | pendiente | |
| T5 | S1.5 | delegada (respaldo de contexto) | en curso | |
| T6 | S1.6 | inline | en curso | |

- **T1** arrastrar con asa en cada bloque. Risk: item 5 (dependencia nueva).
- **T2** recorridos de la lista y del editor, botón para repetirlos. Risk:
  item 5 (dependencia nueva).
- **T3** importar `.docx` en la pestaña de idioma abierta. Risk: item 5
  (dependencia nueva).
- **T4** `lang` y `spellcheck` por pestaña. Risk: none.
- **T5** tabla `content_versions`, API y diálogo de historial. Risk: item 1
  (tabla nueva en la base de datos de producción).
- **T6** GIF a MP4/WebM con póster, `<video>` en el héroe de «La solución».
  Risk: item 6 (ninguna prueba cubre hoy el peso de la web).

## Log

- **L1** (30/11/2026) el usuario: *"busquemos si hay herramientas open source
  que podamos integrar al panel para facilitar su uso a los agentes que lo
  usaran"*.
- **L2** (30/11/2026) el usuario: *"agentes digo personas que usaran"*.
  Investigación de solo lectura entregada (SortableJS, Driver.js, mammoth.js,
  Cropper.js, Editor.js, jsondiffpatch; descartadas Intro.js y Shepherd.js por
  AGPL o pago, LanguageTool y LibreTranslate por servidor aparte).
- **L3** (30/11/2026) el usuario: *"procedamos con todo lo que veas necesario y
  aplicable"*. Selección S1.1–S1.6. Hechos que la apoyan: el panel ya carga
  librerías de jsDelivr con versión fija (ag-grid 31.3.2, Chart.js 4.4.3) y no
  tiene CSP; npm confirma sortablejs 1.15.7 MIT, driver.js 1.14.0 MIT y mammoth
  1.13.0 BSD-2-Clause; el GIF es 1920×1080, 375 fotogramas, 12,5 s, y está
  disponible ffmpeg 8.1. El panel ya avisa de cambios sin guardar al cerrar y
  al salir. Forecast: ~900 líneas de autor; siguiente paso, cerrar S5 de
  `resources-cms` (verificador) y abrir la rama.
