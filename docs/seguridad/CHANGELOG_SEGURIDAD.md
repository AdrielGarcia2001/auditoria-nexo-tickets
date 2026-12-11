# CHANGELOG_SEGURIDAD.md

Cambios de seguridad aplicados al repositorio `main`. Prefijos de commit en inglés, descripciones en español.

## Commit 38ccd4a — feat(security): completar policies y gates del Bloque 1.1

Archivos creados:
- `app/Policies/TicketPolicy.php`
- `app/Policies/SitioPolicy.php`
- `app/Policies/ConsumibleTicketPolicy.php`
- `app/Policies/GastoPolicy.php`
- `app/Policies/RegistroGpsPolicy.php`
- `app/Policies/UserPolicy.php`
- `app/Policies/ArticuloInventarioPolicy.php`
- `app/Policies/ImportacionPolicy.php`

Archivos modificados:
- `app/Providers/AppServiceProvider.php`: registro de todas las `Gate::policy`
- `app/Http/Controllers/GastoController.php`: `Gate::authorize('createArticulo')` reemplaza `abort(403)` manual
- `tests/Feature/GpsAlcanceTest.php`: corrección de sintaxis de variable

Pruebas: SQLite 36/73 OK, PostgreSQL 42/88 OK.

## Commit 0747d7a — fix(security): forzar cookie de sesión segura en producción (C14)

Archivo modificado:
- `.env.example`: descomentar `SESSION_SECURE_COOKIE=true`; documentar que en desarrollo local HTTP permanece desactivado

`APP_DEBUG=false` y `SESSION_ENCRYPT=true` ya estaban por defecto en `config/app.php` y `config/session.php`.

Pruebas: SQLite 36/73 OK, PostgreSQL 42/88 OK.

## Commit 4252e63 — fix(security): eliminar bloque destructivo del seeder (C15)

Archivo modificado:
- `database/seeders/DatabaseSeeder.php`: remover borrado de usuarios no en lista activa (antes líneas 17–34); solo `updateOrCreate`

Pruebas: SQLite 36/73 OK, PostgreSQL 42/88 OK.

## Commit 8121533 — fix(security): bloquear y validar tokenPreview del importador Excel (C10)

Archivo modificado:
- `app/Livewire/ImportadorExcel.php`: `#[Locked]` en `tokenPreview`; validación `^[a-f0-9]{32}$` en `rutaDatos()`

Pruebas: SQLite 36/73 OK, PostgreSQL 42/88 OK.

## Documentación creada

- `docs/seguridad/AUDITORIA_SEGURIDAD.md`
- `docs/seguridad/PLAN_CORRECCIONES.md`
- `docs/seguridad/MATRIZ_PERMISOS.md`
- `docs/seguridad/PRUEBAS_SEGURIDAD.md`
- `docs/seguridad/CHANGELOG_SEGURIDAD.md`
