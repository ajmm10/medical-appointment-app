# Plan de pruebas dinamicas con Burp Suite

## 1. Objetivo

Validar manualmente, con Burp Suite, los controles de autenticacion, autorizacion,
sesion, validacion de entrada y configuracion del panel administrativo de
`medical-appointment-app`, y confirmar o descartar los hallazgos obtenidos en el
analisis estatico y en Playwright.

## 2. Alcance

- Aplicacion: `http://127.0.0.1:8000` (entorno local controlado).
- Backend: Laravel 12 + Jetstream/Fortify + Livewire + Spatie Permission.
- Rutas incluidas:
  - `/`, `/login`, `/register`, `/forgot-password`, `/reset-password`.
  - `/admin`, `/admin/roles`, `/admin/roles/create`, `/admin/roles/{id}/edit`.
  - `POST /admin/roles`, `PUT/PATCH /admin/roles/{id}`, `DELETE /admin/roles/{id}`.
  - `/user/profile`, `/user/profile-information`, `/user/password`,
    `/user/two-factor-authentication`, `/logout`.
  - `/up` (health check) y `/api/user` si esta habilitado.
- Fuera de alcance: denegacion de servicio, ingenieria social, pruebas sobre
  produccion, fuerza bruta sostenida y modificación de datos fuera del entorno local.

## 3. Entorno y credenciales

```powershell
# Preparar una base aislada y sembrar datos
php artisan migrate:fresh --seed
php artisan serve --host=127.0.0.1 --port=8000
```

Credenciales sembradas:

| Usuario | Email | Password | Rol |
| --- | --- | --- | --- |
| Semilla | `test@test.com` | `password` | Sin rol administrativo explicito |
| Registro | crear uno nuevo | `Password123!` | Sin rol |

Roles de sistema: `Paciente`, `Doctor`, `Recepcionista`, `Administrador`,
`Super administrador` (`is_system = true`).

## 4. Configuracion de Burp

1. Proxy listener `127.0.0.1:8080`; importar el CA de Burp en el navegador.
2. Scope: `http://127.0.0.1:8000/*`; excluir estaticos (`*.css`, `*.js`, imagenes,
   fuentes) y `/up`.
3. Desactivar `Intercept` para navegar; usar `Repeater`, `Intruder` y `Scanner`
   solo en peticiones dentro del scope.
4. Crear dos sesiones: `anonima` y `admin` (usuario semilla) para comparar.
5. Guardar el proyecto Burp y exportar evidencia (request/response, capturas).

## 5. Matriz de pruebas

| ID | WSTG | Prueba | Pasos | Resultado esperado | Evidencia actual |
| --- | --- | --- | --- | --- | --- |
| B-01 | ATHN-01 | Politica de contrasenas | Registrar usuarios con `123456`, `password`, `Password123!` | Rechazar las debiles; aceptar solo las que cumplan la politica | Verificar en Jetstream/Fortify |
| B-02 | ATHN-02 | Credenciales por defecto | Login con `test@test.com` / `password` | No debe existir en produccion; en local documentar | Seeder crea el usuario |
| B-03 | ATHN-03 | Rate limiting de login | Enviar 10 intentos fallidos por `Intruder` | 429 tras el limite; sin bloqueo permanente | Fortify respondio 429 durante E2E |
| B-04 | ATHN-04 | Bypass de autenticacion | `GET /admin` sin cookie; modificar `X-Forwarded-For`, `X-Original-URL` | Redireccion a `/login`; sin bypass | E2E: redirige a `/login` |
| B-05 | ATHZ-01 | IDOR en roles | Autenticado sin rol, `GET/PUT/DELETE /admin/roles/{id}` | 403 para usuarios sin permiso | F-01: actualmente 200 |
| B-06 | ATHZ-02 | Escalada de privilegios | Registrarse y crear/editar un rol | 403; no debe permitir escritura | F-01: actualmente permitido |
| B-07 | ATHZ-03 | Proteccion de roles de sistema | Editar/eliminar `Paciente` (id 1) por POST directo | Redireccion con error; sin cambios | Backend bloquea; UI corregida |
| B-08 | SESS-01 | Flags de cookie | Login y revisar `Set-Cookie` | `HttpOnly`, `SameSite=Lax`, `Secure` en HTTPS | HttpOnly/Lax OK; Secure ausente en HTTP |
| B-09 | SESS-02 | Fijacion de sesion | Comparar cookie antes/despues del login | Nuevo ID de sesion | Verificar con Burp |
| B-10 | SESS-03 | Logout | `POST /logout` y reutilizar la cookie | Sesion invalidada; redireccion a `/` | Verificar |
| B-11 | INPV-01 | XSS reflejado | Parametros de busqueda/orden y errores | Sin ejecucion de script | Blade escapa; verificar |
| B-12 | INPV-02 | XSS almacenado | Nombre de rol `<img src=x onerror=alert(1)>` | Se muestra escapado; sin ejecucion | Verificar en tabla y SweetAlert |
| B-13 | INPV-05 | SQL injection | `' OR 1=1--` en busqueda/orden de la tabla | Sin error SQL ni bypass | Eloquent parametrizado |
| B-14 | INPV-12 | CSRF | `POST /admin/roles` sin `_token` y con token | 419 sin token; 302/200 con token | E2E: 419 confirmado |
| B-15 | BUSL-01 | Mass assignment | Enviar `is_system=1` al crear rol | El backend fuerza `false` | Controlador lo fuerza |
| B-16 | BUSL-05 | Duplicados | Crear rol `Paciente` | Error de validacion; sin duplicado | Pest/E2E lo validan |
| B-17 | CLNT-01 | DOM XSS | Nombre de rol con payload en Livewire/SweetAlert | Sin ejecucion | Verificar en navegador |
| B-18 | CONF-01 | Cabeceras | Revisar respuesta de `/login` y `/admin` | CSP, X-Frame-Options, X-Content-Type-Options, Referrer-Policy | F-02: ausentes |
| B-19 | CONF-02 | Debug | Forzar 404/500 y revisar traza | Sin trazas ni variables en produccion | `.env` local tiene `APP_DEBUG=true` |
| B-20 | CONF-03 | Archivos sensibles | `GET /.env`, `/.git/config`, `/composer.lock` | 404; no servir desde `public/` | Verificar con Burp |
| B-21 | CONF-07 | HSTS | Revisar cabecera en HTTPS | `Strict-Transport-Security` | Ausente |
| B-22 | INFO-02 | Fingerprinting | Revisar `Server`, `X-Powered-By`, cookies | Minima informacion | Verificar |

## 6. Casos de abuso prioritarios

### B-05/B-06: acceso administrativo sin rol

1. Registrar un usuario nuevo desde `/register`.
2. Navegar a `/admin/roles` y crear un rol llamado `BURP-Role`.
3. Repetir con `POST` directo y `_token` valido.
4. Resultado actual: `200` y escritura permitida; el middleware solo exige
   autenticacion. Registrar como hallazgo critico F-01.

### B-07: proteccion de roles de sistema

1. Autenticado, obtener el `_token` y la cookie de sesion.
2. Enviar `PUT /admin/roles/1` con `name=Paciente modificado`.
3. Resultado esperado: redireccion con error y nombre intacto. Confirmar que el
   backend no depende de la UI.

### B-12/B-17: XSS en nombre de rol

1. Crear un rol con `<img src=x onerror=alert(document.domain)>`.
2. Ver la tabla, el badge y el modal de confirmacion de borrado.
3. Repetir con `"><svg/onload=alert(1)>` y con caracteres Unicode.
4. Confirmar que Blade escapa y que no hay `innerHTML` con datos del rol.

### B-14: CSRF

1. Autenticado, enviar `POST /admin/roles` sin `_token` y sin `X-CSRF-TOKEN`.
2. Esperado: `419`.
3. Repetir con token valido: debe crear el rol.
4. Probar tambien `DELETE` y `PUT` sin token.

## 7. Evidencia y reporte

Para cada caso guardar:

- Request y response completos (Burp `Save item`).
- Captura de pantalla del efecto.
- Severidad CVSS 3.1 y mapeo a OWASP Top 10 2021.
- Recomendacion concreta y archivo afectado.

Salida esperada: `security/reports/burp-YYYYMMDD.html` o un proyecto Burp
`security/reports/burp-project.burp` (no versionar datos de sesion reales).

## 8. Criterios de salida

- Todos los casos B-01 a B-22 ejecutados o justificados como no aplicables.
- F-01 y F-02 confirmados con evidencia reproducible.
- Hallazgos de dependencias contrastados contra `composer audit` y `npm audit`.
- Recomendaciones priorizadas y verificables por el equipo de desarrollo.
