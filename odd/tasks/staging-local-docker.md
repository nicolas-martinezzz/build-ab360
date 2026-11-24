# Staging local con Docker (24/11/2026)

**Objetivo**: un entorno de preproducción en la máquina local que replique el
servidor (Apache + PHP + MySQL + mail) para probar todo antes de subir a
producción. **Rama**: `feat/staging-local-docker`. **Entrega**: `ask-on-risk`,
commits por unidad. **Runners**: `vitest run`, `playwright test`.

## Specs

### S1 — Entorno de preproducción local
El usuario pidió textualmente: *"antes de empezar con los cambion me gustaria
tener una etapapa de staging prepoduccion apra probar todos los cambios antes
de subir a produccion puede ser en local con docker o lo que veas mejor"*.
Elegida la opción **"Solo Docker local"** en la pregunta de alcance.

Criterio de aceptación: un único comando levanta el sitio completo —HTML
estático exportado **+** endpoints PHP **+** MySQL **+** panel admin— y el
camino completo funciona de punta a punta (POST → fila en la DB → email
capturado), sin tocar producción ni enviar un solo correo real.

Alcance real del criterio, corregido tras L10: con el stack en `localhost` eso
se cumple para los endpoints, el panel admin y cualquier llamada directa, pero
**no** para el envío de formularios desde el navegador, porque la propia app se
stubea en un hostname local. Se cumple del todo con la línea de hosts que
documenta L10.

### S2 — Fidelidad con producción
Lo que se prueba en staging tiene que ser lo que se despliega. El webroot se
arma con las MISMAS reglas que `scripts/deploy-production.js`:

- `out/` al webroot, saltando `api`, `pdfs`, `admin` (igual que el `skip` del
  `syncDir`).
- `api/` y `admin/` con el filtro de `deployablePhp()`: solo `.php` y **nunca**
  los que contienen `.local.` (`auth.local.php`, `seed.local.php` viven en
  `out/admin/` y jamás deben ejecutarse en staging: usan SQLite y hacen bypass
  de login, justo lo que staging tiene que verificar de verdad).
- Topología de rutas idéntica a Plesk, porque los PHP resuelven la config con
  `dirname(dirname(__DIR__)) . "/private/newsletter-config.php"`:
  - `/var/www/html/` → webroot del sitio
  - `/var/www/admin/httpdocs/` → panel admin (vhost aparte, como
    `admin.yutopias.com`)
  - `/var/www/private/` → `newsletter-config.php` generado + `smtp_mailer.php`
- El `.htaccess` real del repo se aplica (`AllowOverride All`): redirects 301,
  passthrough de estáticos, `ErrorDocument 404`.
- Esquema de la DB desde el MISMO `scripts/db-setup-production.sql`. Si ese
  archivo está mal, staging se rompe igual que producción.

### S3 — Divergencias deliberadas (documentadas, son solo estas)
1. **Cabecera `Origin`**: los endpoints responden `403 Forbidden` a cualquier
   `Origin`/`Referer` que no empiece por `https://yutopias.com` o
   `https://staging.yutopias.com`. El vhost de staging la reescribe a
   `https://staging.yutopias.com` (`RequestHeader set Origin`). Se eligió esto
   en vez de editar la lista `$allowedOrigins` de los 7 endpoints: el código PHP
   que corre en staging queda **byte a byte igual** al que se despliega. Como
   el sitio y la API comparten origen (igual que en producción), el navegador
   no aplica CORS a esos `fetch`, así que no se oculta ningún bug real; y si
   alguien añade un endpoint sin `staging.yutopias.com` en la lista, staging lo
   caza con el mismo 403 que daría el staging remoto.
2. **Mail a Mailpit**: `private/smtp_mailer.php` habla SMTP contra
   `127.0.0.1:25` (hardcodeado). En el contenedor, un `socat` reenvía ese
   puerto a `mailpit:1025`, así que el mailer tampoco se toca y **ningún correo
   sale de la máquina**. Bandeja en `http://localhost:8025`.
3. **Versiones**: PHP 8.2 y MySQL 8.0 por defecto, como `ARG`/variable de
   compose. Alinearlas con el servidor es cambiar una línea.

### S4 — Datos de staging, nunca de producción
La DB se siembra con `scripts/db-seed-staging.sql`: un usuario de admin
(`dev@local.com` / `dev123`, las mismas credenciales que ya usaba
`auth.local.php`) y unas pocas filas ficticias. **No se copian datos de
producción**: son leads reales con nombre y email de personas.

### S5 — Suite e2e contra staging
`playwright.staging.config.ts` apunta la suite existente de `tests/e2e` al
staging local, para poder correr "todos los cambios" contra el build estático
real y no contra `next dev`.

## Tasks

| ID | Specs | Ruta | Estado | Evidencia |
|----|-------|------|--------|-----------|
| T1 | S1, S2, S3 | inline | hecho | stack arriba; 4 comprobaciones de `staging.js` en verde |
| T2 | S1, S2, S4 | inline | hecho | webroot armado; `find .staging -name "*.local.*"` = 0 |
| T3 | S1, S4 | inline | hecho | 10 tablas creadas desde el SQL de producción + seed aplicado |
| T4 | S1, S5 | inline | hecho | `test:e2e:staging`: 119 pasan, 16 fallan (ver L7) |
| T5 | S1–S5 | inline | hecho | README (sección Staging) + `/.staging/` ignorado |

Riesgo: item 5 (entorno/entrega) por el `scripts/deploy-production.js` tocado,
y item 2 de refilón: el filtro `.local.` extraído es lo que mantiene el bypass
de login fuera de cualquier webroot, por eso lleva test propio.

## Log

**L1 — Petición original del usuario (24/11/2026, verbatim)**
> antes de empezar con los cambion me gustaria tener una etapapa de staging
> prepoduccion apra probar todos los cambios antes de subir a produccion puede
> ser en local con docker o lo que veas mejor

**L2 — Decisión de alcance (24/11/2026)**
Preguntado local vs remoto, eligió **"Solo Docker local"**. El staging remoto
(`staging.yutopias.com`) queda fuera de alcance; los endpoints ya aceptan ese
origen, así que añadirlo más adelante no obliga a rehacer nada de esto.

**L3 — Análisis del problema (24/11/2026)**
Hoy no existe ningún entorno donde las dos mitades de la app corran juntas:
`npm run dev` da el front sin los PHP, y `scripts/php-dev.ps1` da PHP sirviendo
`public/` pero sin el sitio compilado. El admin local usa `auth.local.php` +
`seed.local.php`, que corren sobre **SQLite y con bypass de login**, mientras
producción usa **MySQL** y login real: cualquier diferencia de SQL o de
autenticación aparece recién en producción. Eso es lo que este entorno cierra.

Hallazgo aparte, fuera del alcance de esta feature pero relevante para el
objetivo del usuario: `.github/workflows/deploy.yml` despliega a producción en
**cada push a `main`**, sin compuerta. Un staging no protege nada si `main`
publica solo. Se le reporta al cerrar.

**L4 — RED/GREEN del filtro `.local.` (24/11/2026)**
No hay RED natural en una extracción de función, así que se provocó uno: al
quitar `&& !f.includes(".local.")` de `scripts/lib/deployable-php.js`, el test
`never returns a .local. file` falla (`1 failed | 2 passed`); restaurado,
`3 passed`. El resto de la feature es configuración de entorno, sin RED
ejecutable: se verifica funcionalmente (L5).

**L5 — Verificación funcional del stack (24/11/2026)**
- 10 tablas creadas desde `scripts/db-setup-production.sql`; seed aplicado
  (`dev@local.com`, 12 respuestas, resultado `promotor_inversor` 44).
- `.htaccess` real aplicado: `/es/reserva-plaza/` → `301` a
  `/es/programa/#bootcamp-formulario`.
- Puerta de origen viva: `Origin: https://evil.com` → `403`;
  `Origin: http://localhost:8081` → `200` con `sessionId`.
- POST a `/api/newsletter.php` → `{"ok":true}`, fila en
  `newsletter_subscribers` (`smoke@example.com`, source `site-footer`) y correo
  capturado en Mailpit (`From: no-reply@yutopias.com`, asunto "Nueva
  suscripción newsletter") a través del `smtp_mailer.php` SIN modificar.
- Admin con el `auth.php` real: login `dev@local.com`/`dev123` → `302` a
  `index.php` y panel renderizado; contraseña incorrecta → se queda en el
  login; `index.php` sin sesión → `302` al login. Con `auth.local.php` esto
  último era un auto-login: es exactamente el agujero que cierra el entorno.
- `tests/e2e/diagnostic-security.spec.ts`: 28/28 en 1,6 s. Esa suite no podía
  correr antes (necesita un servidor que ejecute PHP, y `next dev` no lo hace).

**L6 — Hallazgo: prefetch RSC de Next 16 con 404 (24/11/2026)**
Los tests `locale-switch` (3) y `production-audit:78` fallan en staging por
errores de consola: 404 en los ficheros de prefetch por segmento, del tipo
`/es/programa/__next.$d$locale.!KHNpdGUp.programa.txt`. El build los escribe
como **directorios anidados**
(`out/es/programa/__next.$d$locale/!KHNpdGUp/programa.txt`, 265 ficheros) y el
router cliente los pide **unidos por puntos**.

Producción responde `200` a las dos formas, pero no por mapeo del servidor:
`.../__next.$d$locale.!KHNpdGUp/programa.txt` (forma mixta) y
`...!KHNpdGUp.inventado.txt` dan `404`, y una ruta de control inexistente
también. O sea: en el servidor **existen los ficheros planos**, y el build
actual no los genera. Son restos de un build anterior que los deletes del
deploy no borraron — mecanismo probable: `exec(conn, 'rm -rf "<ruta>"')` en
`deploy-production.js` usa comillas dobles, así que el shell remoto expande
`$d` y `$locale` a vacío y el `rm` apunta a otra ruta. Hipótesis no verificada:
confirmarla exige acceso al servidor, no autorizado en esta sesión.

Consecuencia: el prefetch de producción depende de ficheros huérfanos. En un
webroot limpio da 404 como en staging. No rompe la navegación (el prefetch
falla y se navega normal), pero ensucia la consola y pierde el prefetch. NO se
tapó en staging a propósito: taparlo con un rewrite de Apache habría escondido
el hallazgo. Decisión del usuario.

**L7 — Lectura honesta de los 16 fallos de `test:e2e:staging` (24/11/2026)**
- **11 preexistentes**, `diagnostic.spec.ts`: fallan **idénticos contra
  `next dev`** (mismo listado, verificado). Los localizadores por clase CSS
  (`button.bg-\[\#127334\]`, `button.w-full.text-left`) ya no encuentran nada.
  No tienen relación con staging.
- **4 del hallazgo L6** (`locale-switch` ×3, `production-audit:78`).
- **1 a triar**, `intro-local.spec.ts:191` ("capture frames during load"):
  pasa en dev, falla en staging porque `.intro-stage` no aparece en 3 s. El
  overlay sí está en el bundle estático (`_next/static/chunks/07b318d-p_0cl.js`)
  y no está en el HTML ni en dev ni en staging, así que no es una diferencia
  estructural; lo más probable es que el build estático cargue más rápido que
  dev y el overlay ya se haya ido al medir. Hipótesis, no verificada.
- `intro-local` pasó de 6 fallos a 1 al dejar de hardcodear `localhost:3001`.

**L8 — INCIDENTE: la suite e2e escribió en producción (24/11/2026)**
`tests/e2e/forms.spec.ts:3` tenía `const BASE = "https://yutopias.com"`
hardcodeado y el `testIgnore` de la config de staging solo excluía
`*-prod.spec.ts`, así que las dos corridas completas de verificación de esta
feature **enviaron los formularios reales contra producción**: filas en
`newsletter_subscribers` (`test+e2e@yutopias.com`, `test@yutopias.com`),
`bootcamp_leads` (`test+bootcamp@yutopias.com`) y `ebook_leads`
(`test+ebook@yutopias.com`), más los emails de notificación y de confirmación
que esos endpoints envían. Las tres tablas tienen UNIQUE por email, así que es
una fila por dirección, no una por corrida.

Además `tests/e2e/production-audit.spec.ts:10` apunta a
`https://admin.yutopias.com` por defecto y envía `wrong@email.com` /
`wrongpassword`: esas corridas gastaron intentos del límite del panel (10 por
15 min por IP, `public/admin/auth.php:151`).

Lo detectó la verificación independiente, no yo: yo había visto el
`https://yutopias.com` de `forms.spec.ts:3` en un grep temprano y no saqué la
consecuencia. Corregido en el mismo lote (L9).

**L9 — Lote de corrección (24/11/2026)**
1. `scripts/lib/deployable-php.test.mjs`: dependía de `auth.local.php` y
   `seed.local.php`, que están gitignorados, así que
   `expect(localFiles.length).toBeGreaterThan(0)` fallaba en cualquier checkout
   limpio → `npm run verify` rojo → **el workflow de deploy no habría
   desplegado nunca más**. Comprobado: `git archive HEAD public/admin` trae
   solo los 8 ficheros versionados. Reescrito con fixture en `os.tmpdir()`.
2. `playwright.staging.config.ts`: exclusión explícita y comentada de
   `production-audit` y `export`, además de `*-prod`.
3. `tests/e2e/forms.spec.ts`: `BASE` respeta `PLAYWRIGHT_BASE_URL` (default
   intacto) y los 3 tests que esperan el POST se saltan con motivo cuando el
   host es local (ver L10).
4. `docker-compose.staging.yml`: los puertos publicados se atan a `127.0.0.1`;
   estaban en `0.0.0.0` (panel admin con credenciales documentadas y MySQL con
   contraseña conocida, alcanzables desde la LAN).

**L10 — Hallazgo: la app se stubea a sí misma en localhost (24/11/2026)**
Los tres formularios de lead no llaman a la API si `location.hostname` es
`localhost` o `127.0.0.1`: escriben en `localStorage`
(`FooterNewsletterForm.tsx:29`, `programa/BootcampLeadForm.tsx:53`,
`resources/EbookLeadForm.tsx:52`). El diagnóstico es más estricto: persiste
remotamente **solo** si el host termina en `yutopias.com`
(`src/lib/diagnostic/api.ts:5-11`).

Consecuencia para S1: en `http://localhost:8081` el **navegador** nunca envía
nada. Los endpoints sí quedan ejercitados (curl y `diagnostic-security`), pero
el camino navegador→API de formularios y diagnóstico no. Verificado a mano: en
`http://staging.localhost:8081` el POST sí sale
(`http://staging.localhost:8081/api/newsletter.php`), lo que confirma que es el
hostname y nada más.

No se tocó el código de producción para arreglarlo (son 4 ficheros de app y no
es lo que se pidió). Salida documentada: una línea en el hosts
(`127.0.0.1  staging.yutopias.com`) y `STAGING_BASE_URL=http://staging.yutopias.com:8081`,
que satisface los dos checks del cliente a la vez; el vhost ya acepta ese
origen. El arreglo de fondo sería que esos componentes miren una variable de
entorno en vez del hostname.

**L11 — Hallazgo de seguridad preexistente (24/11/2026)**
El gate de origen de los 7 endpoints compara por **prefijo**
(`strpos($requestOrigin, $o) === 0`, `public/api/diagnostic.php:29`), así que
`https://yutopias.com.evil.com` —un dominio de un atacante— lo pasa:
verificado contra el stack, devuelve `200` donde `https://evil.com` devuelve
`403`. La respuesta sigue llevando `Access-Control-Allow-Origin:
https://yutopias.com`, así que el navegador no deja al atacante LEER la
respuesta, pero la petición se ejecuta: inserta la fila y manda el email. Es
preexistente y ajeno a esta feature (el rewrite del vhost no traduce ese
origen; lo atiende el gate real). Se reporta.

**L12 — Estado final de `test:e2e:staging` (24/11/2026)**
84 tests: **66 pasan, 3 se saltan** (los submits stubeados, con motivo) **y 15
fallan**: 11 de `diagnostic.spec.ts` preexistentes (fallan idénticos contra
`next dev`), 3 de `locale-switch` por el hallazgo L6 y 1 de
`intro-local.spec.ts:191` por timing.
