# Artículos y eBooks gestionados desde el panel (30/11/2026)

**Objetivo**: que el equipo cree, edite y publique artículos y eBooks desde el
panel de admin y aparezcan en yutopias.com sin tocar código ni desplegar.
**Rama**: `feat/resources-cms`. **Entrega**: `ask-on-risk`, commits por unidad.
**Runners**: `vitest run`, `php scripts/php-tests/run.php`, `playwright test --config playwright.staging.config.ts`.

## Specs

### S1 — Cargar y editar sin tocar código
El usuario: *"Lo más importante es el panel de administración. Necesitamos poder
cargar y editar artículos y ebooks desde ahí, sin tocar código."*

Aceptación: desde admin.yutopias.com se crea, edita, publica, despublica y borra
un artículo o un eBook (textos en es/en/ca, portada, PDF del eBook, autor,
categorías, bloques de contenido) y el cambio se ve en yutopias.com al recargar,
sin build ni deploy. Un borrador no es visible en la web; se puede previsualizar
desde el panel.

### S2 — Sobre el panel que ya existe
El usuario: *"el panel de admin que ya tenemos"*.

Aceptación: se amplía la sección "Artículos & eBooks" de `public/admin/index.php`;
no se crea otra herramienta ni otro login.

### S3 — El artículo nuevo, listo para publicar
El usuario: *"mira aca tenemos un nuevo articulo "C:\Users\nicolas.martinez\Downloads\Articulo_Nadie_transforma_el_sector_solo_maqueta_web (1).pdf" . tenemos que dejarselo preparado para lo puedan hacer sin tocar dodigo"*

Aceptación: el editor admite todos los elementos de la maqueta "Nadie transforma
el sector solo": antetítulo, entradilla, autor con foto, fecha y minutos de
lectura, portada con pie de foto, párrafo de entrada, subtítulos, tarjeta de
certificación (LEED Platinum), cifras (-48 %, -34 %, -41 %), frase destacada,
recuadro "Lo que puedes hacer esta semana", preguntas frecuentes, referencias
con enlace, ficha del autor con LinkedIn y llamada a la acción final. El
artículo queda cargado como **borrador** para que el equipo lo revise, ponga la
fecha (la maqueta dice "[FECHA DE PUBLICACIÓN]") y lo publique.

### S4 — Supuestos (no los pidió el usuario; se marcan como tales)
- **Supuesto A**: la web que muestra el contenido es yutopias.com (este repo).
  La maqueta usa el diseño de simulab; el contenido y la API quedan listos para
  que simulab los consuma después. Se avisa al usuario.
- **Supuesto B**: los 4 artículos y el eBook que hoy viven en
  `src/content/articles` pasan a la base de datos con las mismas URLs y el mismo
  contenido, para que también se puedan editar. La web en producción no pierde
  ni cambia nada al migrar.
- **Supuesto C**: título, descripción, canonical, hreflang, Open Graph y JSON-LD
  de cada artículo salen en el HTML del servidor (LinkedIn no ejecuta JS).

### S5 — Arreglos tras la prueba manual del panel (L16–L18)
El usuario respondió *"si"* a *"¿Arreglo los puntos 1, 2 y 3 del panel?"*, sobre
estos puntos, citados tal cual:

1. *"**Al publicar no se ve bien la confirmación.** Si estás más abajo en el
   editor, el aviso «Contenido publicado» queda arriba, fuera de la vista.
   Además, en el lugar de «Publicar» aparece «Guardar cambios». Desde tu
   navegador hubo 9 guardados en 3 segundos a las 14:27, así que parece que
   pulsaste varias veces. No rompe nada, porque guarda lo mismo, pero confunde."*
2. *"**Cada «Vista previa» pasa por la animación de entrada de la web.** Como se
   abre en una pestaña nueva, primero sale la pantalla negra y se descarga un GIF
   de 96 MB antes de mostrar el artículo."*
3. *"**Un detalle del formulario:** en un artículo nuevo, el campo «Dirección en
   la web» muestra en gris `nadie-transforma-el-sector-solo` como ejemplo. Parece
   que ya está relleno."*

Aceptación:
- **S5.1**: tras «Publicar», «Guardar cambios», «Guardar borrador» o
  «Despublicar», el resultado se lee junto a los botones, esté como esté
  desplazado el editor. Mientras no haya cambios, el botón de guardar está
  desactivado: un segundo clic donde estaba «Publicar» no vuelve a guardar. Un
  contenido nuevo se puede guardar como antes.
- **S5.2**: la vista previa abre directamente en el artículo, sin la animación de
  entrada. La primera visita normal a la web conserva la animación. El GIF de
  96 MB queda fuera: no lo provoca la vista previa (L18).
- **S5.3**: en un contenido nuevo, el campo de la dirección está vacío, sin un
  ejemplo dentro, y debajo explica que se rellena sola con el título.

## Diseño (decidido en L3)

- **Fuente única**: tablas nuevas `content_*` en la MySQL compartida. Las tablas
  viejas `articles`/`article_translations` no se tocan.
- **Render**: la web es export estático. Un PHP (`api/resource-page.php`) toma
  una página "cascarón" generada por Next (`/{locale}/resources/__shell__/`),
  le inyecta los meta del artículo en el `<head>` y el HTML del artículo en
  `<div id="resource-slot">`. El cliente hidrata el cascarón; si llega por
  navegación del lado cliente y el hueco está vacío, pide el fragmento a
  `api/resources.php`.
- **Archivos subidos**: en la DB por trozos de 1 MB (`content_media` +
  `content_media_chunks`), servidos por `api/media.php` en `/media/<sha256>.<ext>`.
  Ningún deploy los puede borrar y no dependen de la ruta del servidor.

### Contratos

- **C1 bloques** (`content_translations.blocks`, JSON): `paragraph {text}`,
  `lead {text}`, `heading {level 2|3, text}`, `list {style bullet|number, items[]}`,
  `quote {text, attribution}`, `callout {text}`, `image {src, alt, caption}`,
  `stats {items[{value,label}]}`, `card {badgeTitle, badgeSubtitle, badgeNote,
  eyebrow, text, footnote}`, `statement {text, accent}`, `steps {title, items[]}`,
  `faq {title, items[{q,a}]}`, `references {title, items[{label,url,note}]}`,
  `author {bio}` (foto, nombre y LinkedIn salen de la ficha),
  `cta {title, text, buttonLabel, buttonUrl}`. Texto en línea: `**negrita**` y
  `[texto](https://enlace)`.
- **C2 lista**: `GET /api/resources.php?locale=xx` →
  `{ok, items:[{slug,type,title,excerpt,kicker,categories[],cover{src,alt}|null,
  author{name,role},publishedAt,readingTimeMin,featured,url}]}`.
- **C3 fragmento**: `GET /api/resources.php?locale=xx&slug=s[&preview=t]` →
  `{ok, item:{slug,type,title,documentTitle,html,pdfUrl}}` o 404.
- **C4 cascarón**: `src/app/[locale]/(site)/resources/[slug]/page.tsx` con
  `generateStaticParams` = `__shell__` por idioma; SSR exacto del hueco
  `<div id="resource-slot"></div>`; `<script type="application/json"
  id="resource-labels">` con las etiquetas que usa el PHP; metadata sin
  description/alternates/openGraph/twitter (las pone el PHP).
- **C5 HTML del artículo**: raíz `<article data-resource data-slug data-type
  data-title data-pdf>`; el eBook lleva `<div data-ebook-form></div>` donde el
  cliente monta `EbookLeadForm` con un portal.

## Tasks

| ID | Specs | Ruta | Estado | Evidencia |
|----|-------|------|--------|-----------|
| T1 | S1 S2 S3 S4-B | inline | hecho | 22 pruebas PHP; RED por mutación (slug repetido) |
| T2 | S1 | inline | hecho | pruebas de subida; RED por mutación (SVG aceptado) |
| T3 | S1 S2 S3 | delegada (paralelo a T5) | hecho | 8587d13; probado por el escritor con Playwright sobre SQLite y por el e2e de staging |
| T4 | S1 S4-A S4-C | inline | hecho (PHP) | 17 pruebas de render; integración con el cascarón en T6 |
| T5 | S1 S4-B S4-C | delegada (paralelo a T3) | hecho | 0a807bb, afa1bcf; RED/GREEN de vitest (208) |
| T6 | S1–S4 | inline | hecho | de7a363, 11025b3; e2e staging 12/12; `verify` exit 0; paridad 205/205; verificador: S1–S4 cumplidos |
| T7 | S5.1 | inline | hecho | 8e7cbb5; RED: no existía `#ce-foot-msg` → GREEN; e2e resources-cms 13/13 |
| T8 | S5.2 | inline | hecho | e709ea1; RED: la intro aparecía en la vista previa → GREEN; la primera visita sigue con intro (prueba) |
| T9 | S5.3 | inline | hecho | 1499d6d; RED: placeholder `nadie-transforma-el-sector-solo` → GREEN |

- **T1** esquema `content_*`, migración idempotente desde el panel, siembra de
  los 5 contenidos actuales (publicados) y del artículo nuevo (borrador),
  saneado de bloques, CRUD, estado y tokens de vista previa.
  Risk: item 1 (formato persistido nuevo).
- **T2** subidas por trozos con validación por bytes mágicos y servicio público
  de medios. Risk: item 2 (subida de archivos).
- **T3** editor del panel: lista con estado e idiomas, formulario completo,
  bloques, subida y biblioteca de imágenes, PDF, vista previa, publicar.
- **T4** PHP público: render, controlador de páginas, API de lista y
  fragmento, sitemap dinámico, reglas `.htaccess`. Risk: item 5 (reglas del servidor).
- **T5** Next: cascarón, hueco cliente, lista y home desde la API, formulario
  del eBook con su PDF, sitemap/robots, i18n, retirar `src/content/articles`.
- **T6** staging (config, semilla), pruebas e2e del flujo completo, pruebas PHP
  por CLI, documentación.
- **T7** pie del editor: resultado de la acción junto a los botones y guardar
  desactivado sin cambios. La suite e2e guarda y restaura el estado en que
  encontró el artículo nuevo. Risk: item 3 (el pie lo usan todos los flujos de
  guardado).
- **T8** el arranque del escudo de la intro marca la intro como vista en las
  vistas previas. Risk: item 3 (script compartido por todas las páginas).
- **T9** campo de la dirección sin ejemplo, con ayuda debajo. Risk: item 3
  (`ceUpdateSlugInfo` se usa con todos los contenidos).

## Log

- **L1** (30/11/2026, pedido original): *"Lo más importante es el panel de
  administración. Necesitamos poder cargar y editar artículos y ebooks desde
  ahí, sin tocar código. el panel de admin que ya tenemos mira aca tenemos un
  nuevo articulo "C:\Users\nicolas.martinez\Downloads\Articulo_Nadie_transforma_el_sector_solo_maqueta_web (1).pdf" . tenemos que dejarselo preparado para lo puedan hacer sin tocar dodigo"*
- **L2** hallazgos: el panel ya guarda artículos en `articles` pero sólo los
  exporta como `.ts` para pegarlos en el código; la web lee `src/content/articles`
  en el build. El PDF es una maqueta de 1 página (1080×5700) con el diseño de
  simulab; los textos cortados en el render se recuperaron completos con pypdf y
  los enlaces de "Referencias" salen de las anotaciones del PDF. El enlace
  "Seguir en LinkedIn" de la maqueta está vacío; se usa
  `https://www.linkedin.com/in/juanjo-moreno/`, que ya figura en el repo.
- **L3** decisión de arquitectura: render en el servidor con PHP sobre un
  cascarón de Next (descartados: reconstruir y desplegar en cada publicación
  —depende de CI y tarda minutos— y render sólo en el cliente —LinkedIn y los
  rastreadores de IA no ejecutan JS—). Archivos en la DB y no en disco porque el
  deploy borra lo que no está en `out/` y no hay acceso para verificar la ruta
  compartida en el servidor. Tablas nuevas para no tocar los datos que pueda
  haber en `articles`.
- **L4** forecast: ~2.500 líneas de autor. Siguiente paso: T1.
- **L5** T1+T2: `public/admin/content-lib.php` (esquema, siembra, saneado,
  subidas), `content-api.php` (acciones `content_*`/`media_*`), semilla
  generada desde `src/content/articles` + el artículo nuevo en borrador. Se
  retiran de `api.php` las acciones viejas que sólo exportaban `.ts`. El
  bloque `author {bio}` se añade a C1 para colocar la ficha del autor donde
  la pone la maqueta (antes de la llamada final). Pruebas: `npm run test:php`
  (SQLite en memoria), añadido a `verify`.
- **L6** T4: `public/api/_resources.php` + `resource-page.php`, `resources.php`,
  `media.php`, `resources-sitemap.php` y reglas en `public/.htaccess`. Las
  pruebas cazaron dos fallos reales antes de entregar: una fecha imposible
  (`2026-13-40`) se convertía en otra fecha, y el corredor ensuciaba la salida
  antes de las cabeceras. 39/39 en verde.
- **L7** ruta: T3 (editor del panel) y T5 (Next) van a dos escritores en
  paralelo (superficies disjuntas, varios minutos cada una) y por el respaldo
  de contexto; el padre hace T6 y la revisión.
- **L8** (30/11/2026) la sesión anterior terminó con los dos escritores a
  medias: T3 sin ningún cambio en `index.php`; T5 con tarjetas, cuadrícula,
  mensajes, pruebas y `src/lib/resources/`. Ambos se retoman desde su
  transcripción. Mientras tanto, del padre: `ee88be8` (tablas `content_*` en
  `db-setup-production.sql` con prueba de que coinciden con la librería;
  `site_base_url` en la config de staging), `42bc523` y `cdaad57`.
- **L9** puesta en marcha: el panel crea y siembra las tablas la primera vez
  que se abre la sección, como hacía el `articles_init` anterior. Entre el
  deploy y esa primera visita las páginas de artículo responden **503 con
  Retry-After** y no 404 (RED observado en la prueba antes del cambio), para
  que los buscadores no las den por borradas. No se toca el orden del script
  de deploy. Paso documentado en el README: tras desplegar, abrir la sección
  una vez.
- **L10** incidente de commits: con los escritores trabajando en el mismo árbol,
  el `git add` + `git commit` del documento arrastró el borrado de
  `src/content/articles` que uno de ellos había dejado en el índice (`227abc5`,
  que no compilaba). Rehecho sin perder nada (`c7c9ee8`: sólo el documento).
  Desde ahí, commits con rutas explícitas.
- **L11** T5 (escritor) terminado. Correcciones del padre: el escape de `<` del
  script de etiquetas no escapaba nada (`"<"` en JS es el propio `<`); el
  PHP dependía del orden de los atributos de ese script (prueba RED → arreglo,
  `afa1bcf`); y **tras hidratar, Next volvía a poner el título del cascarón**
  ("Recursos | AB360 | …") encima del del artículo — lo detectó el e2e de
  staging; prueba unitaria RED y guarda con MutationObserver mientras la página
  está montada. `robots.txt` permite `/api/resources.php` para que los
  rastreadores que renderizan vean el listado. `0a807bb`.
- **L12** T3 (escritor) terminado, `8587d13`: lista con estado, idiomas y
  problemas; editor completo con los 15 bloques; subidas por trozos con
  reducción de imágenes; biblioteca; vista previa. El e2e de staging añade el
  flujo del editor (abrir el borrador, publicar, despublicar). `de7a363`.
- **L13** verificación: `npm run verify` exit 0 (lint sin errores, paleta, BOM,
  paridad 1020 claves, 208 unitarias estables en 3 corridas, 42 PHP, build);
  e2e `resources-cms` 11/11 contra Apache + MySQL reales; diferencial de
  contenido: los 205 textos de los 5 contenidos migrados aparecen en las 15
  páginas nuevas (es/en/ca). Suite completa de staging: 14 fallos **previos y
  ajenos** a esta funcionalidad — 11 de `diagnostic.spec.ts` buscan la clase
  `bg-[#127334]`, eliminada el 19/05 en `604a6e9`; 3 de `locale-switch.spec.ts`
  fallan por 404 de la precarga RSC en todas las páginas (Next pide
  `__next.$d$locale.!KHNpdGUp.programa.txt` y la build escribe
  `__next.$d$locale/!KHNpdGUp.txt`). Verificador independiente lanzado.
- **L14** verificador independiente: S1, S2, S3, S4-A (salvo B1), S4-B y S4-C
  **cumplidos**, con sondas propias: API del panel sin sesión → 302, sin CSRF
  → 403; reglas de publicación; borradores invisibles sin token, con token
  ajeno o caducado; subidas (SVG, hash, tamaños, trozos, ids ajenos); XSS en
  todos los campos y bloques; CORS; rutas privadas; siembra idempotente.
  **B1 (bloqueante)**: en las páginas de artículo el selector de idioma
  apuntaba a `/{locale}/resources/__shell__/` → 404. Arreglado en `11025b3`
  (pruebas RED → GREEN en PHP y vitest; e2e 12/12): el PHP corrige esos
  enlaces en el HTML del servidor y los selectores toman el slug real con
  carga completa; el resto de páginas conserva sus enlaces, fijado por prueba.
  Avisos sin corrección: el borrador sembrado lleva la fecha de hoy (hay que
  poner la real antes de publicar); no hay acción para borrar archivos de la
  biblioteca; dos primeras visitas simultáneas podrían dar un error una vez;
  un PNG con basura detrás se acepta como PNG (servido con `nosniff`).
  Recomprobación de B1: resuelto, sin regresiones (cabecera y pie llevan al
  mismo artículo; en `/es/programa/` siguen navegando en el cliente).
- **L15** cierre: las seis tareas hechas y verificadas; rama `feat/resources-cms`
  sin publicar. Quedan decisiones del usuario: push, PR, merge y despliegue.
  Tras desplegar, abrir una vez la sección "Artículos & eBooks" del panel para
  crear y sembrar las tablas; hasta entonces las páginas de artículo dan 503.
  El artículo nuevo queda en borrador: falta poner la fecha real y publicarlo.
- **L16** (30/11/2026) el usuario, tras *"levanta el entorno local para
  probar"*: *"haz los tests tu"*. `npm run verify` exit 0 (210 vitest, 43 PHP,
  build). Recorrido por el panel y la web con Playwright, en dos pasadas: todo
  el flujo funciona (borrador, vista previa sin indexar, publicar al momento,
  listado, sitemap, SEO, móvil, artículo y eBook desde cero, portada reducida a
  2400 px, descarga del PDF, honeypot, despublicar, eliminar). Los 6 fallos de la
  primera pasada eran del script: el usuario ya había publicado el artículo con
  fecha 01/12/2026 y el script lo devolvió a borrador; se restauró. Contenidos y
  archivos de prueba borrados. El e2e de staging no se repitió: da por hecho el
  borrador y su `afterAll` lo despublicaría. Hallazgos: los tres puntos de S5,
  que la fecha no programa la publicación y el GIF de 96 MB.
- **L17** (30/11/2026) el usuario: *"si"* → S5, T7–T9.
- **L18** corrección de diagnóstico: el GIF de 96 MB no viene de la vista previa
  ni de la intro. `SolutionHeroSection` usa `<img fetchPriority="high">` y React
  deja la precarga (`:HL[".../yutopias-hero-background.gif","image",...]`) en
  `out/es/solution/__next._tree.txt`, que todas las páginas precargan por el
  enlace del menú. S5.2 se limita a la animación; el GIF queda para que decida
  el usuario.
- **L19** T7 (`8e7cbb5`), T9 (`1499d6d`) y T8 (`e709ea1`) hechos, cada uno con
  su prueba e2e en RED antes del cambio y en GREEN después. La primera versión
  de la prueba de T8 pasaba sin el arreglo: la intro se cierra sola a los ~4,7 s
  y la prueba miraba después de `networkidle`. Ahora registra si la intro
  aparece en algún momento, y así dio RED. La suite e2e guarda y restaura el
  estado del artículo nuevo, que el usuario tiene publicado con fecha
  2026-12-01. `intro-local.spec.ts` › "capture frames during load" falla 3/3
  con el script nuevo y 3/3 con el viejo (prueba diferencial sobre
  `.staging/webroot/es/index.html`): es un fallo previo, no una regresión.
  Espera a `networkidle` con la CPU ×4 y la intro ya se ha cerrado.
- **L20** (30/11/2026) el usuario, durante T7: *"busquemos si hay herramientas
  open source que podamos integrar al panel para facilitar su uso a los agentes
  que lo usaran"*, y después: *"agentes digo personas que usaran"*.
  Investigación de solo lectura, sin cambios de código; el resultado se le
  entregó al usuario.
- **L21** verificador independiente de S5 (a3b4a10..e709ea1, sobre el staging
  que servía e709ea1): S1, S2, S3, S4 (A, B, C), S5.1, S5.2 y S5.3
  **cumplidos**, sin bloqueantes. Sondas propias: guardar desactivado sin
  cambios y un clic forzado no envía `content_save`; textos exactos del pie
  (publicar, guardar un publicado, despublicar, borrador con pendientes, 422 y
  fallo de red); vista previa con y sin cambios; subida en curso; cerrar con y
  sin cambios; intro ausente con `?preview=` (también `/es/?preview=abc`) y
  presente en la primera visita de todas las páginas probadas. Avisos: cualquier
  `?preview=` marca la intro como vista en esa pestaña (coherente con el
  diseño); no probó la ventana bloqueada de la vista previa. Sus sondas pasan a
  pruebas en la rama `feat/panel-editor-tools`. El artículo nuevo sigue
  publicado con fecha 2026-12-01. S5 cerrada; push, PR, merge y despliegue
  siguen siendo decisión del usuario.
