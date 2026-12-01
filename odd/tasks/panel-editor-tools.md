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
| T1 | S1.1 | delegada (respaldo de contexto; mismo archivo que T2 y T3, en serie) | hecho | 4197c52; RED: sin asa → GREEN; padre: 20/20 dos veces |
| T2 | S1.2 | delegada (mismo escritor, después de T1) | hecho | 2bb7ff0; RED sólo del recorrido de la lista (el del editor no se vio fallar solo); padre: 22/22 |
| T3 | S1.3 | delegada (mismo escritor, después de T2) | hecho | 9806311; RED: no existía `#ce-docx` → GREEN; padre: 23/23 |
| T4 | S1.4 | inline | hecho | 4af3f90; RED: `#ce-panel` sin `lang` → GREEN; e2e 3/3 |
| T5 | S1.5 | delegada (respaldo de contexto) | hecho | 29088a2, c58dad3 (B1); PHP RED 43/12 → GREEN 55/0; e2e RED (sin «Historial») → GREEN; con resources-cms 18/18 |
| T6 | S1.6 | inline | hecho | fd448b1 en `fix/hero-gif`; RED: check-asset-weight falla con el GIF y la foto de 10 MB → GREEN; `verify` exit 0 |

- **T1** arrastrar con asa en cada bloque. Risk: item 5 (dependencia nueva).
- **T2** recorridos de la lista y del editor, botón para repetirlos. Risk:
  item 5 (dependencia nueva).
- **T3** importar `.docx` en la pestaña de idioma abierta. Risk: item 5
  (dependencia nueva).
- **T4** `lang` y `spellcheck` por pestaña. Risk: none.
- **T5** tabla `content_versions`, API y diálogo de historial. Risk: item 1
  (tabla nueva en la base de datos de producción).
- **T6** «La solución» reutiliza el vídeo de la portada en lugar del GIF (ver
  L6, que sustituye el plan de L4), la foto de 10 MB se reduce y `verify` mide
  el peso de lo que referencian las páginas. Risk: item 6 (ninguna prueba cubría
  el peso de la web).

Librerías (jsDelivr, versión fija, con SRI; comprobadas el 30/11/2026, HTTP 200):

| Archivo | Bytes | integrity |
|---|---|---|
| `sortablejs@1.15.7/Sortable.min.js` | 45478 | `sha384-DgmC6Xe2bSN2WjTDXzWYbUbxyhNP+NNkGDR/g78pCXV7E7rcVTGxVg0uIVCUUcBc` |
| `driver.js@1.14.0/dist/driver.js.iife.js` | 47077 | `sha384-0fSBYDd+zN+yo/szH/rAT0tN30dPGCDcfyS9XXEQtz/tXLMqBh/ewu0KDMlZQKjQ` |
| `driver.js@1.14.0/dist/driver.css` | 7539 | `sha384-BJfO5/tOobs3YQKlK7AV19ilZxd21Hf8EaBcHREEzsJqlntNPqPWP27BSUqHQ45G` |
| `mammoth@1.13.0/mammoth.browser.min.js` | 405060 | `sha384-8NWE3bZDrmRI4IePMoQaEoLhAQ1MmRMJkdNgnGiHRFanTqsFKr0TmK6aSZvFJ/PO` |

Prefijo: `https://cdn.jsdelivr.net/npm/`. Mammoth se carga sólo al importar.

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
- **L4** rutas: T5 delegada a un escritor por el respaldo de contexto, en
  paralelo al verificador de S5 de `resources-cms`. Mientras el verificador usa
  staging, nadie lo reconstruye: el e2e de T5 se escribe pero lo ejecuta el
  padre después. T6: el video a 1280 px (H.264, CRF 30) pesa 1,3 MB frente a los
  96,7 MB del GIF; el WebM pesaba más (1,46 MB), así que sólo MP4, con póster
  JPG de 60 KB. El fotograma revisado se ve bien y en la web va bajo la capa
  oscura al 80 %.
- **L5** T5 (`29088a2`): tabla `content_versions` (esquema 2), instantánea del
  estado anterior en cada guardado de un contenido existente dentro de la misma
  transacción, 30 por contenido, se borran con el contenido; API
  `content_versions` / `content_version_get`; «Historial» en el pie. En staging
  la migración sobre la base existente funcionó (`schema_version` 2). Aviso: el
  e2e de resources-cms publica y despublica el artículo nuevo desde el editor, así
  que cada ejecución deja dos versiones suyas (se recortan a 30).
- **L6** T6 (`fd448b1`, rama `fix/hero-gif` desde `main`): la portada ya usaba
  la misma filmación como vídeo (`/videos/hero-background.{webm,mp4}`, 3,2 y
  6,8 MB; mismo fotograma a los 6 s), así que «La solución» reutiliza
  `HeroBackdropGif` y no hace falta vídeo nuevo; las conversiones de ffmpeg se
  descartaron. Al medir apareció `partners-cta-lounge.jpg` (5000×3338, 10,4 MB)
  detrás de los banners de la portada y «Nosotros»: reducida a 2400 px, 366 KB.
  Nuevo `check:asset-weight` al final de `verify` (imagen > 3 MB, vídeo
  > 10 MB, PDF > 25 MB): RED con el GIF y la foto, GREEN tras el cambio (75
  archivos, 546 páginas y payloads). El GIF sigue en el repo sin uso; se puede
  borrar aparte. Al unir `fix/hero-gif` y `feat/resources-cms` en `main`,
  `verify` chocará en `package.json` (cada rama añade un paso): hay que
  quedarse con los dos.
- **L7** T4 (`4af3f90`): `lang` y `spellcheck` en el panel de cada pestaña; la
  dirección queda fuera. T1–T3 y las sondas del verificador de S5 pasan a un
  escritor, en serie, con commit del padre entre tareas.
- **L8** T1 (`4197c52`): asa por bloque con SortableJS (`forceFallback`); las
  flechas siguen. Una ejecución del escritor mostró un fallo suelto de
  `resources-cms.spec.ts:103` junto al test de arrastre roto; el padre repitió
  las dos suites dos veces: 20/20 cada vez.
- **L9** (01/12/2026) la sesión se reinició con T2 a medias; el usuario: *"dale,
  avisame cuando termine todo"*. T2 (`2bb7ff0`): recorridos de lista (5 pasos) y
  editor (8), automáticos una vez por navegador, «¿Cómo funciona?» y «?» para
  repetirlos, Escape cierra el recorrido sin cerrar el editor. RED observado sólo
  para el recorrido de la lista. Las suites marcan los recorridos como vistos
  (`tests/e2e/fixtures/panel-tours.ts`). Ejecuciones interrumpidas habían dejado
  contenidos `e2e-` en staging; el escritor los borró por API.
- **L10** T3 (`9806311`): «Importar Word» con mammoth cargado al primer uso;
  título, subtítulos, párrafos con negrita y enlaces (sólo http, https, mailto),
  listas y citas; imágenes y tablas se cuentan en el aviso; el HTML sólo se lee.
  El `.docx` de la prueba se genera al ejecutar (`tests/e2e/fixtures/docx.ts`).
- **L11** sondas del verificador de S5 como pruebas (`ce28f5f`): fallo 422, clic
  forzado sin envío, subida en curso, «Cambios guardados», y
  `tests/e2e/intro-preview.spec.ts`. Las tres suites: 30/30. Staging: 6
  contenidos, ningún `e2e-` ni `verif-`.
- **L12** verificación final: `npm run verify` exit 0 (210 vitest, 55 PHP,
  build); suite e2e completa de staging 96 pasan y 15 fallan, los mismos 15
  previos (11 de diagnostic, 3 de locale-switch, 1 de intro-local). Verificador
  independiente (54cd75d..55f089b y 0462e9f..fd448b1): S1.1, S1.2, S1.3, S1.4 y
  S1.6 **cumplidos**; migración 1→2 probada sobre SQLite (idempotente, datos
  intactos) y en MySQL de staging; los cuatro SRI coinciden con jsDelivr; XSS
  guardado en una versión y Word hostil quedan como texto; sin CDN el panel
  sigue funcionando. **B1 (bloqueante, S1.5)**: el Historial usaba la rejilla
  de la biblioteca y con dos o más versiones las filas se tapaban el botón
  «Restaurar». Arreglado en `c58dad3` (prueba RED → GREEN); recomprobación:
  resuelto, cada «Restaurar» con clic normal restaura su fila y no guarda.
  Sondas convertidas en pruebas: `0438cd8` (Word hostil, CDN caído) y
  `9c7dcfd` en `fix/hero-gif` (la auditoría de producción falla si
  «La solución» pide un GIF). Avisos sin corrección: enlaces de Word con `)` o
  `]` y negritas con `**` generan marcas raras pero inertes; «Vista previa»
  guarda antes de abrir (comportamiento previo), también tras restaurar; cada
  publicar o despublicar desde el editor añade una versión. Las 30 versiones que
  los e2e dejaron en el artículo del usuario en staging se borraron (sólo eran
  de `dev@local.com` por Playwright; el usuario no escribió nada hoy).
- **L13** cierre: T1–T6 hechos y verificados. Ramas sin publicar:
  `feat/panel-editor-tools` (sobre `feat/resources-cms`) y `fix/hero-gif`
  (sobre `main`). Push, PR, merge y despliegue son decisión del usuario. Tras
  desplegar el panel, la primera apertura crea `content_versions`.

