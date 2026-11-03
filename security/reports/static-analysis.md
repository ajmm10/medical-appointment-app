# Analisis estatico

Generado: 2026-11-03T16:23:43.585Z
Archivos analizados: 119
Hallazgos: 18 (critical 0, high 5, medium 12, low 1)

| Severidad | Regla | Archivo | Linea | Evidencia |
| --- | --- | --- | --- | --- |
| high | debug-enabled | .env | 4 | APP_DEBUG=true |
| high | authorization-true | app/Http/Requests/Admin/StoreRoleRequest.php | 12 | public function authorize(): bool |
| high | authorization-true | app/Http/Requests/Admin/UpdateRoleRequest.php | 13 | public function authorize(): bool |
| high | missing-security-headers | bootstrap/app.php | 1 | No se encontro middleware de cabeceras de seguridad. |
| high | admin-routes-without-role-check | routes/admin.php | 9 | Route::resource('roles', RoleController::class) |
| medium | external-cdn | resources/views/layouts/admin.blade.php | 11 | <link rel="preconnect" href="https://fonts.bunny.net"> |
| medium | external-cdn | resources/views/layouts/admin.blade.php | 12 | <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" /> |
| medium | external-cdn | resources/views/layouts/admin.blade.php | 18 | <script src="https://kit.fontawesome.com/3f8ce600e5.js" crossorigin="anonymous"></script> |
| medium | external-cdn | resources/views/layouts/admin.blade.php | 21 | <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script> |
| medium | external-cdn | resources/views/layouts/app.blade.php | 11 | <link rel="preconnect" href="https://fonts.bunny.net"> |
| medium | external-cdn | resources/views/layouts/app.blade.php | 12 | <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" /> |
| medium | external-cdn | resources/views/layouts/guest.blade.php | 11 | <link rel="preconnect" href="https://fonts.bunny.net"> |
| medium | external-cdn | resources/views/layouts/guest.blade.php | 12 | <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" /> |
| medium | unescaped-blade | resources/views/policy.blade.php | 9 | {!! $policy !!} |
| medium | unescaped-blade | resources/views/terms.blade.php | 9 | {!! $terms !!} |
| medium | external-cdn | resources/views/welcome.blade.php | 10 | <link rel="preconnect" href="https://fonts.bunny.net"> |
| medium | external-cdn | resources/views/welcome.blade.php | 11 | <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" /> |
| low | session-not-encrypted | .env | 33 | SESSION_ENCRYPT=false |
