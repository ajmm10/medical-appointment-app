# Informe de seguridad y pruebas E2E

**Proyecto:** `medical-appointment-app`  
**Fecha:** 2026-11-03  
**Alcance:** aplicacion Laravel 12 ejecutada en local (`http://127.0.0.1:8000`)  
**Enfoque:** revision estatica, auditoria de dependencias, pruebas E2E con Playwright y preparacion de DAST con OWASP ZAP y Burp Suite.

---

## 1. Resumen ejecutivo

La aplicacion funciona correctamente en sus flujos principales y la suite de pruebas
quedo verde: **44 pruebas Pest aprobadas** (7 omitidas) y **17 pruebas Playwright
aprobadas**, incluyendo dos fallos esperados que documentan hallazgos de seguridad
reales.

El riesgo mas importante es de **control de acceso**: cualquier usuario que se
registre puede entrar a `/admin` y administrar roles personalizados. Las rutas
`/admin/*` solo exigen autenticacion; no verifican rol ni permiso. El backend si
bloquea la edicion/eliminacion de los cinco roles del sistema, pero permite crear,
editar y eliminar roles personalizados.

En segundo lugar, el proyecto arrastra dependencias con vulnerabilidades conocidas,
incluida una **critical de Laravel TokenGuard** (`CVE-2026-114509`, corregida en
`laravel/framework >= 12.68.0`; el proyecto fija `12.45.2`). Tambien faltan
cabeceras de seguridad, `APP_DEBUG` esta activo en el entorno local y se cargan
scripts de CDN sin SRI.

| Riesgo | Severidad | Estado |
| --- | --- | --- |
| Control de acceso roto en `/admin/*` (F-01) | Critica | Confirmado con E2E |
| Dependencias vulnerables (F-03) | Critica/Alta | Confirmado con `composer audit` / `npm audit` |
| Cabeceras de seguridad ausentes (F-02) | Alta | Confirmado con E2E/estatico |
| `APP_DEBUG=true` (F-05) | Alta | Confirmado en `.env` |
| CDN sin SRI (F-04) | Media | Confirmado en Blade |
| Rate limiting incompleto (F-07) | Media | Login limitado; escrituras admin sin throttle |
| Credenciales semilla debiles (F-08) | Media | Confirmado en seeder |
| Cookie de sesion sin `Secure` (F-06) | Baja/Media | Confirmado en HTTP local |
| Localizacion incompleta (F-09) | Baja | `auth.failed` visible |
| Perfil hardcodeado (F-10) | Baja | `angel@demo.com` |

---

## 2. Metodologia y herramientas

| Actividad | Herramienta | Resultado |
| --- | --- | --- |
| Revision de codigo | Analisis manual + script propio | 18 hallazgos (5 high, 12 medium, 1 low) |
| Dependencias PHP | `composer audit --format=json` | 51 advisories (1 critical, 16 high, 27 medium, 6 low, 1 unknown) |
| Dependencias Node | `npm audit --json` | 19 vulnerabilidades (2 critical, 9 high, 4 moderate, 4 low) |
| Pruebas de regresion | Pest 4 | 44 passed, 7 skipped, 116 assertions |
| Pruebas E2E | Playwright 1.64.1 + Chromium | 17 passed (2 fallos esperados documentando F-01/F-02) |
| DAST | OWASP ZAP | Instalado localmente (2.17 + Java 21), pero el escaneo no se completo antes de la entrega; CI listo |
| DAST manual | Burp Suite | Plan de pruebas entregado; no ejecutado (requiere GUI/licencia) |

No se actualizaron dependencias de la aplicacion. Solo se agrego
`@playwright/test` como dependencia de desarrollo para cumplir el requerimiento
E2E.

---

## 3. Hallazgos

### F-01 - Control de acceso roto en el panel administrativo (Critica)

**Evidencia**

- `routes/admin.php` declara `Route::resource('roles', RoleController::class)`
  dentro de un grupo con `auth:sanctum`, `jetstream.auth_session` y `verified`.
- `app/Http/Requests/Admin/StoreRoleRequest.php:12` y
  `UpdateRoleRequest.php:13` retornan `authorize(): bool { return true; }`.
- `app/Models/User.php` no implementa `MustVerifyEmail`, por lo que `verified`
  no agrega una verificacion real.
- E2E `KNOWN FINDING F-01`: un usuario recien registrado obtiene `200` en
  `/admin/roles`; la prueba espera `403` y falla de forma controlada.

**Impacto**

Cualquier usuario autenticado puede listar, crear, editar y eliminar roles
personalizados. No puede modificar los cinco roles de sistema porque el
controlador lo impide, pero si puede alterar el modelo de autorizacion para
futuros roles y afectar a otros usuarios si la aplicacion empieza a usar esos
roles.

**Recomendacion**

- Agregar un middleware/policy de autorizacion por permiso, por ejemplo
  `can:manage-roles` o `role:Administrador|Super administrador`.
- Implementar `authorize()` real en los FormRequest o usar `$this->authorize()`
  en el controlador.
- Exigir verificacion de email real o eliminar el middleware `verified` si no se
  usa.
- Agregar pruebas de autorizacion negativa para usuarios sin rol.

**Referencias:** OWASP Top 10 2021 A01, WSTG-ATHZ-01/02.

---

### F-02 - Faltan cabeceras de seguridad (Alta)

**Evidencia**

- `GET /login` y `GET /admin` no envian `Content-Security-Policy`,
  `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy` ni
  `Strict-Transport-Security`.
- E2E `KNOWN FINDING F-02` falla de forma controlada al comprobar las cabeceras.

**Impacto**

Mayor superficie para clickjacking, MIME sniffing, fugas de referrer y ejecucion
de scripts inyectados. La ausencia de CSP agrava cualquier XSS.

**Recomendacion**

Crear un middleware global de cabeceras con, como minimo:

```php
$response->headers->set('X-Frame-Options', 'DENY');
$response->headers->set('X-Content-Type-Options', 'nosniff');
$response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
$response->headers->set('Content-Security-Policy', "default-src 'self'; ...");
```

Ajustar CSP a los CDN reales y agregar nonces para scripts inline. Habilitar HSTS
solo bajo HTTPS.

**Referencias:** OWASP Top 10 2021 A05, WSTG-CONF-01/07.

---

### F-03 - Dependencias con vulnerabilidades conocidas (Critica/Alta)

**Evidencia**

- `composer audit`: **51 advisories** en 16 paquetes.
  - **Critical:** `laravel/framework` `CVE-2026-114509`, TokenGuard auth bypass
    mediante credenciales API no string; afecta `< 12.68.0`, el proyecto usa
    `12.45.2`.
  - **High:** `guzzlehttp/guzzle` `CVE-2026-69246` (host bypass), multiples
    advisories de `league/commonmark`, `symfony/http-kernel`
    `CVE-2026-45075` (HEAD request bypass), `symfony/mime`, `symfony/yaml`,
    `phpunit/phpunit` (deserializacion en cobertura PHPT).
  - **Medium:** `livewire/livewire` `CVE-2026-81887` (DOM XSS), `laravel/framework`
    `CVE-2026-114508` (destruccion no autorizada por relaciones), `guzzlehttp/psr7`
    (CRLF/host confusion), `symfony/routing`, etc.
- `npm audit`: **19 vulnerabilidades** (2 critical, 9 high, 4 moderate, 4 low),
  principalmente tooling de desarrollo/build (`concurrently`, `shell-quote`,
  `axios`, `vite`, `postcss`, `rollup`, `flowbite`).

**Impacto**

El TokenGuard bypass de Laravel es especialmente relevante si se habilitan APIs
con Sanctum/TokenGuard. Las vulnerabilidades de Guzzle/Symfony afectan peticiones
salientes, redirecciones y manejo de cabeceras. Las de npm estan mayormente en
dependencias de desarrollo, pero pueden comprometer el pipeline de build.

**Recomendacion**

- Actualizar `laravel/framework` a `>= 12.68.0` y luego ejecutar
  `composer update --with-all-dependencies` de forma controlada.
- Actualizar `guzzlehttp/guzzle`, `symfony/*`, `league/commonmark`,
  `livewire/livewire` y `phpunit/phpunit`.
- Ejecutar `npm audit fix` y actualizar `vite`, `axios`, `concurrently`,
  `postcss` y `flowbite`; revisar cambios mayores antes de aplicar.
- Integrar `composer audit` y `npm audit` en CI con umbral de severidad.
- No se aplicaron cambios de dependencias en este trabajo por requerir aprobacion.

**Referencias:** OWASP Top 10 2021 A06, A08.

---

### F-04 - Scripts de CDN sin SRI y dependencia externa (Media)

**Evidencia**

`resources/views/layouts/admin.blade.php`:

- `https://kit.fontawesome.com/3f8ce600e5.js`
- `https://cdn.jsdelivr.net/npm/sweetalert2@11`
- `https://fonts.bunny.net/...`

Ninguno usa `integrity`/`crossorigin` (FontAwesome y SweetAlert2). Durante E2E
los CDN bloqueaban el evento `load` y provocaban timeouts; la suite los bloquea
para ser deterministica.

**Impacto**

Riesgo de supply chain, disponibilidad y privacidad. Un CDN comprometido puede
ejecutar JavaScript en el contexto de la aplicacion.

**Recomendacion**

- Autohospedar FontAwesome y SweetAlert2 (npm + Vite) o fijar versiones con
  `integrity` y `crossorigin`.
- Autohospedar las fuentes o usar `font-display: swap` con fallback local.
- Considerar una CSP que solo permita los origenes necesarios.

**Referencias:** OWASP Top 10 2021 A08, WSTG-CONF-01.

---

### F-05 - `APP_DEBUG=true` en el entorno analizado (Alta)

**Evidencia**

`.env:4` contiene `APP_DEBUG=true`. `.env.example` tambien lo deja en `true`.

**Impacto**

Si se despliega con esa configuracion, los errores exponen trazas, rutas,
consultas y variables de entorno.

**Recomendacion**

- `APP_DEBUG=false` en produccion y en cualquier entorno accesible.
- Usar `APP_ENV=production` y `APP_DEBUG=false` por defecto en el pipeline.
- Revisar que las paginas de error no muestren informacion interna.

---

### F-06 - Cookie de sesion sin `Secure` y sesion sin cifrar (Baja/Media)

**Evidencia**

- No se define `SESSION_SECURE_COOKIE=true`; en HTTP local la cookie no lleva
  `Secure`.
- `.env:33` define `SESSION_ENCRYPT=false`.
- E2E confirma `HttpOnly` y `SameSite=Lax` correctos.

**Impacto**

En HTTP, la cookie puede viajar en claro. En produccion HTTPS, `Secure` debe
estar activo. La falta de cifrado de sesion es un endurecimiento adicional.

**Recomendacion**

```env
SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true
SESSION_SAME_SITE=lax
```

Forzar HTTPS y redireccionar HTTP a HTTPS.

---

### F-07 - Rate limiting incompleto (Media)

**Evidencia**

- Fortify limita el login (se observo `429 Too Many Requests` durante E2E).
- `routes/admin.php` no declara `throttle` para escrituras administrativas.
- El registro publico no tiene un limite explicito en las rutas revisadas.

**Impacto**

Abuso de creacion de roles/usuarios y fuerza bruta distribuida contra el panel.

**Recomendacion**

Agregar `throttle:10,1` o un limiter por usuario/IP a las rutas de escritura y al
registro. Mantener el limiter de login y agregar bloqueo progresivo.

---

### F-08 - Credenciales semilla debiles (Media)

**Evidencia**

`database/seeders/DatabaseSeeder.php` crea `test@test.com` / `password`.

**Impacto**

Si el seeder se ejecuta en un entorno accesible, cualquiera conoce las
credenciales. Combinado con F-01, permite administrar roles.

**Recomendacion**

- No sembrar usuarios con contrasenas conocidas fuera de local/testing.
- Usar variables de entorno o un comando interactivo para el usuario inicial.
- Forzar cambio de contrasena en el primer login.

---

### F-09 - Localizacion incompleta (Baja)

**Evidencia**

`config/app.php` define `locale=es`, pero no existe `lang/es`; el login invalido
muestra `Whoops! Something went wrong.` y la clave cruda `auth.failed`. La UI de
autenticacion esta en ingles.

**Impacto**

Mala experiencia de usuario y posible filtracion de claves internas de
traduccion. No es un fallo de seguridad critico.

**Recomendacion**

Publicar traducciones de Jetstream/Fortify (`php artisan lang:publish`) y agregar
`lang/es/auth.php`, `passwords.php`, `validation.php`.

---

### F-10 - Perfil hardcodeado en el dashboard (Baja)

**Evidencia**

`resources/views/admin/partials/profile-card.blade.php` muestra
`angel@demo.com` de forma estatica.

**Impacto**

Confusion sobre la identidad de la sesion y posible exposicion de un correo de
ejemplo. No refleja al usuario autenticado.

**Recomendacion**

Usar `auth()->user()->email`, `auth()->user()->name` y el avatar del usuario.

---

### F-11 - Endpoint `/up` publico (Informativa)

**Evidencia**

Laravel registra `/up` como health check sin autenticacion.

**Impacto**

Bajo; revela que la aplicacion esta viva. Puede facilitar fingerprinting.

**Recomendacion**

Restringir a la red interna o a un token si no se usa para monitoreo publico.

---

### F-12 - Bug de UI en roles de sistema (Media, corregido)

**Evidencia**

`app/Livewire/Admin/Datatables/RoleTable.php` usaba columnas con `->label()`
sobre `is_system`; Rappasoft `selectFields()` no incluia la columna en el SELECT y
la tabla mostraba todos los roles como `Personalizado`, con enlaces de editar y
eliminar aunque el backend los bloqueaba.

**Correccion aplicada**

Se agrego `$this->setAdditionalSelects(['roles.is_system']);` en `configure()`.
Se agrego una prueba Pest de regresion y la E2E valida que los roles de sistema
muestren `Sistema`/`Protegido` y no tengan acciones.

**Impacto**

Era un fallo de defensa en profundidad/UX: la UI ofrecia acciones que el backend
rechazaba. No permitia saltarse la proteccion del backend.

---

## 4. Pruebas E2E con Playwright

### 4.1 Configuracion

- `@playwright/test@1.64.1`, Chromium.
- `playwright.config.ts`: `testDir: tests/e2e`, un worker en CI, 2 reintentos en
  CI, 45 s de timeout, reportes HTML/JUnit en `storage/playwright`.
- `scripts/e2e-server.mjs`: crea `database/e2e.sqlite`, fuerza SQLite, cache y
  sesiones en archivo, cola sync, mail array, `BCRYPT_ROUNDS=4`, ejecuta
  `migrate:fresh --seed` y levanta `artisan serve`.
- Proyecto `setup` autentica una vez y guarda `storage/playwright/auth.json`;
  `chromium` reutiliza la sesion. `auth.spec.ts` y las pruebas de invitado usan
  `storageState` vacio.
- Fixture `tests/e2e/support/fixtures.ts` bloquea CDNs externos, CSS de Rappasoft
  y la imagen de perfil para evitar bloqueos del evento `load`.
- Navegacion con `waitUntil: 'domcontentloaded'` para no depender de recursos
  externos lentos.

### 4.2 Resultado

```text
17 passed (2 expected failures documentando F-01 y F-02)
```

Cobertura:

- Redireccion de invitado a `/login`.
- Login valido e invalido; token CSRF en el formulario.
- Dashboard administrativo.
- Listado de los cinco roles de sistema.
- Creacion, duplicado, edicion y eliminacion de roles personalizados.
- Proteccion de roles de sistema (sin enlaces de editar/eliminar; redireccion si
  se intenta por URL directa).
- Cookie de sesion `HttpOnly` y `SameSite=Lax`.
- POST autenticado sin token CSRF devuelve `419`.
- F-01: usuario recien registrado accede a `/admin/roles` (fallo esperado).
- F-02: faltan cabeceras de seguridad (fallo esperado).

Comandos:

```powershell
npm run test:e2e
npm run test:e2e:report
```

Artefactos: `storage/playwright/report/index.html`,
`storage/playwright/junit.xml` y `test-results/` en caso de fallo.

---

## 5. Analisis estatico

Script: `security/static-analysis.mjs` (`npm run security:static`).

Resultado: **119 archivos, 18 hallazgos** (5 high, 12 medium, 1 low).

Reglas implementadas:

- Funciones peligrosas (`eval`, `exec`, `shell_exec`, `system`, etc.).
- `unserialize`.
- SQL raw (`DB::raw`, `whereRaw`, `selectRaw`, etc.).
- Blade sin escapar (`{!! !!}`), con filtros para casos seguros.
- `env()` fuera de `config/`.
- Asignacion masiva (`$guarded = []`).
- `md5`/`sha1` en contexto de contrasenas.
- Excepciones CSRF y `withoutMiddleware`.
- `authorize()` que siempre retorna `true`.
- CDN externo sin SRI.
- `APP_DEBUG=true`, `SESSION_ENCRYPT=false`, cookie no segura.
- Ausencia de cabeceras de seguridad.
- Rutas admin sin rol/permiso y sin throttle.

Triaje: no se encontraron funciones peligrosas ni SQL raw. Los `md5` detectados
en componentes de Jetstream se usan para IDs de DOM, no para contrasenas, y fueron
filtrados. Los `{!! !!}` de `$attributes->merge`, SVG 2FA y traducciones se
consideran seguros; quedan `$policy` y `$terms` como revision de contenido
confiable.

Reportes: `security/reports/static-analysis.json` y
`security/reports/static-analysis.md`.

---

## 6. Auditoria de dependencias

Comando: `npm run security:audit`.

Reportes: `security/reports/dependencies.md`, `composer-audit.json`,
`npm-audit.json`.

### Composer

- 51 advisories: 1 critical, 16 high, 27 medium, 6 low, 1 unknown.
- Prioridad inmediata:
  - `laravel/framework` `CVE-2026-114509` (critical, TokenGuard bypass).
  - `guzzlehttp/guzzle` `CVE-2026-69246` (high, host bypass).
  - `symfony/http-kernel` `CVE-2026-45075` (HEAD bypass de `#[IsGranted]`).
  - `livewire/livewire` `CVE-2026-81887` (DOM XSS).
  - `league/commonmark` (varias DoS/XSS).
- Nota: incluye dependencias de desarrollo (por ejemplo `phpunit/phpunit`) y
  paquetes transitivos; no todos los advisories son explotables en este flujo.

### npm

- 19 vulnerabilidades: 2 critical, 9 high, 4 moderate, 4 low.
- Afectan principalmente tooling de build/dev (`concurrently`, `shell-quote`,
  `axios`, `vite`, `postcss`, `rollup`, `flowbite`).
- Recomendacion: actualizar tooling y regenerar el lockfile; validar el bundle
  de produccion.

---

## 7. OWASP ZAP y Burp Suite

### ZAP

ZAP 2.17 se instalo de forma nativa con Java 21, pero el escaneo no se completo
antes de la entrega; no se presentan resultados como ejecutados. Se entregan:

- `security/zap/zap-baseline.yaml`: plan completo de Automation Framework
  (spider + passive scan + active scan + reportes HTML/JSON) para ejecucion
  manual; el CI usa `zap-baseline.py` para el baseline rapido.
- `security/zap/zap-authenticated.yaml`: autenticacion form con
  `test@test.com` / `password`; ZAP maneja el token `_token` como anti-CSRF token
  por defecto (verificar en el primer run; si no, agregar
  `-config anticsrf.tokens.token.name=_token`).
- `security/zap/rules.tsv`: overrides con formato `ruleId<TAB>level<TAB>urlRegex`.
- `.github/workflows/security-e2e.yml`: jobs `tests` y `zap`. El primero ejecuta
  Pest, analisis estatico, auditoria de dependencias y Playwright; el segundo
  compila assets, prepara SQLite, siembra, levanta el servidor y ejecuta baseline
  + autenticado con `ghcr.io/zaproxy/zaproxy:stable`.

Comando local equivalente (con Docker):

```powershell
docker run --rm --network host -v "${PWD}:/zap/wrk:rw" `
  ghcr.io/zaproxy/zaproxy:stable zap-baseline.py `
  -t http://127.0.0.1:8000 `
  -r /zap/wrk/security/reports/zap-baseline.html `
  -J /zap/wrk/security/reports/zap-baseline.json `
  -c /zap/wrk/security/zap/rules.tsv
```

### Burp

No se ejecuto por requerir GUI/licencia. Se entrega
`security/burp/BURP-TEST-PLAN.md` con alcance, credenciales, configuracion,
matriz de 22 casos (WSTG), pasos de explotacion, evidencia y criterios de salida.
Prioridad: B-05/B-06 (F-01), B-07 (roles de sistema), B-14 (CSRF), B-12/B-17
(XSS), B-18 (cabeceras).

---

## 8. Plan de remediacion

### Inmediato (0-7 dias)

1. Restringir `/admin/*` por rol/permiso y corregir los FormRequest (F-01).
2. Actualizar Laravel a `>= 12.68.0` y dependencias con CVE critical/high (F-03).
3. Poner `APP_DEBUG=false` y `APP_ENV=production` en despliegues (F-05).
4. Agregar middleware de cabeceras de seguridad (F-02).
5. Autohospedar o fijar con SRI los scripts de CDN (F-04).

### Corto plazo (1-4 semanas)

6. Activar `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, forzar HTTPS y
   HSTS (F-06).
7. Agregar throttling a escrituras admin y registro (F-07).
8. Eliminar credenciales semilla de entornos no locales (F-08).
9. Publicar traducciones `lang/es` (F-09).
10. Corregir el perfil para usar el usuario autenticado (F-10).

### Mediano plazo

11. Integrar ZAP baseline/autenticado y `composer/npm audit` en CI con umbral.
12. Ejecutar el plan Burp y convertir los casos B-05/B-06 en pruebas de
    autorizacion negativa automatizadas.
13. Agregar CSP con nonces y revision periodica de dependencias.
14. Revisar el endpoint `/up` y la exposicion de metadatos (F-11).

---

## 9. Evidencia y archivos entregados

| Archivo | Proposito |
| --- | --- |
| `tests/e2e/auth.spec.ts` | Login, logout, CSRF y redireccion |
| `tests/e2e/admin-roles.spec.ts` | CRUD de roles, proteccion de sistema |
| `tests/e2e/security.spec.ts` | F-01, F-02, cookie y CSRF |
| `tests/e2e/auth.setup.ts` | Sesion reutilizable para E2E |
| `tests/e2e/support/fixtures.ts` | Bloqueo de CDN/recursos lentos |
| `tests/e2e/support/auth.ts` | Helpers de login/registro |
| `playwright.config.ts` | Proyecto setup + chromium y reportes |
| `scripts/e2e-server.mjs` | Servidor E2E con SQLite y seed |
| `security/static-analysis.mjs` | Motor de analisis estatico |
| `scripts/security-audit.ps1` | Auditoria Composer/npm |
| `security/zap/*.yaml` | Planes ZAP baseline/autenticado |
| `security/zap/rules.tsv` | Filtros de alertas ZAP |
| `security/burp/BURP-TEST-PLAN.md` | Plan manual Burp |
| `.github/workflows/security-e2e.yml` | Pipeline Pest + Playwright + ZAP |
| `security/reports/*` | Reportes generados (JSON/MD) |
| `storage/playwright/*` | Reporte HTML/JUnit de Playwright |

---

## 10. Conclusion

El proyecto tiene una base funcional y pruebas automatizadas utiles, pero **no
esta listo para exposicion publica** sin corregir el control de acceso del panel
administrativo y actualizar dependencias criticas. La combinacion F-01 + F-08
(credenciales semilla) + F-05 (debug) es especialmente riesgosa si el entorno se
publica tal como esta. Las correcciones de F-01, F-02, F-03 y F-05 son
imprescindibles antes de cualquier despliegue.

Las pruebas E2E y los scripts de auditoria quedan listos para ejecutarse en cada
cambio; ZAP y Burp tienen configuracion/plan preparados para completar la
validacion dinamica en un entorno con Docker y GUI.
