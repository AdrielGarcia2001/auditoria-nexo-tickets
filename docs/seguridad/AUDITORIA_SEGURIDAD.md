# AUDITORIA_SEGURIDAD.md

Auditoría de seguridad del sistema SIGO-NEXO (Laravel 13).
Base: PLAN_IMPLEMENTACION_SEGURIDAD_SIGO_NEXO.md, hallazgos C1–C16.

## Alcance

Stack: Blade + Livewire 4 + Alpine.js + Tailwind 4 + Vite.
Base de datos: PostgreSQL + PostGIS (app) / PostgreSQL `auditoria_tickets_test` (tests).
Package manager: pnpm.

Roles: admin, supervisor, tecnico. Sin registro público.

## Hallazgos C1–C16

| ID | Riesgo y evidencia | Impacto | Corrección aplicada | Estado | Prueba |
|----|-------------------|---------|--------------------|--------|--------|
| C1 | `routes/web.php:38`: `tickets.show` sin `can:view,ticket` | IDOR de lectura | `middleware('can:view,ticket')` + `TicketPolicy::view` | ✅ Corregido | T12, T14 |
| C2 | `DetalleTicket.php`: 9 acciones públicas validan solo rol | IDOR de escritura/comentarios/fotos | `#[Locked]` en `ticketId`/`articuloId`; `authorize()` en acciones | ✅ Corregido | T11–T14, T28 |
| C3 | `ExportarTicketsController.php`: `Ticket::query()` sin `porRol()` | Supervisor exporta global | `Gate::authorize('export', Ticket::class)` + `Ticket::porRol()` | ✅ Corregido | T01, T14, T52 |
| C4 | `SitiosController.php`: escrituras sin zona; `tecnicos.*` solo `exists:users,id` | Sitios y técnicos ajenos | `SitioPolicy` + validación de zona | ✅ Corregido | T15 |
| C5 | `TicketCrearController.php`: `sitio_id` sin validar zona | Ticket en zona ajena | Validar `sitio.zona_id` ∈ zonas del supervisor | ✅ Corregido | T06, T07 |
| C6 | `GastoController.php`: solo rol, gastos globales | Gastos ajenos | `ConsumibleTicket::scopePorRol()` + `Gate::authorize('viewAny')` | ✅ Corregido | T21 |
| C7 | `GpsController.php`: `ticket_id` solo `exists`; posiciones/recorrido/km libres | GPS ajeno | `RegistroGpsPolicy` + `UserPolicy` + scope por rol | ✅ Corregido | T20, T21 |
| C8 | Canal Reverb público; `allowed_origins=['*']` | GPS expuesto | Pendiente (requiere Bloque 0.6) | ⏳ Pendiente | T20, T39 |
| C9 | PWA/IndexedDB sin separación de usuario | Fuga entre usuarios | Pendiente (requiere D13) | ⏳ Pendiente | T25, T28, T41–T45 |
| C10 | `tokenPreview` público en ruta de archivo | Path traversal | `#[Locked]` + validación `^[a-f0-9]{32}$` en `rutaDatos()` | ✅ Corregido | T27 |
| C11 | Importación 100 MB, sin tope de filas | DoS | Pendiente (requiere D10) | ⏳ Pendiente | T04, T07 |
| C12 | `activo` solo en login | Sesión de inactivo | Pendiente (middleware de revalidación) | ⏳ Pendiente | T25 |
| C13 | Token Google en claro | Robo de token | Pendiente (cast cifrado) | ⏳ Pendiente | T55 |
| C14 | `APP_DEBUG=true`; cookies sin asegurar | Exposición | `APP_DEBUG=false` por defecto; `SESSION_SECURE_COOKIE=true` en `.env.example`; `SESSION_ENCRYPT=true` | ✅ Corregido | T29 |
| C15 | `DatabaseSeeder.php` borra usuarios | Pérdida de datos | Bloque destructivo eliminado; solo `updateOrCreate` | ✅ Corregido | T25 |
| C16 | Sin `app/Policies`, sin `Gate` | Autorización difusa | 9 Policies creadas y registradas en `AppServiceProvider` | ✅ Corregido | Todas |

## Policies creadas

- `app/Policies/TicketPolicy.php`
- `app/Policies/SitioPolicy.php`
- `app/Policies/ConsumibleTicketPolicy.php`
- `app/Policies/GastoPolicy.php`
- `app/Policies/RegistroGpsPolicy.php`
- `app/Policies/UserPolicy.php`
- `app/Policies/ArticuloInventarioPolicy.php`
- `app/Policies/ImportacionPolicy.php`

Todas registradas en `app/Providers/AppServiceProvider.php` vía `Gate::policy()`.

## Decisiones pendientes (D1–D13)

| ID | Decisión | Bloquea |
|----|----------|---------|
| D1 | Cupo limpieza: 1 vs 2 | Bloque 3.6 |
| D2 | Catálogo oficial de zonas | Bloque 2, 3.3 |
| D3 | Cambio de zona de supervisor/sitio | T44 |
| D4 | Nombre `supervisor_origen_id` | 3.1 |
| D5 | Reglas futuras de SLA | Fase posterior |
| D6 | 19 grupos de duplicados | Ninguna |
| D7 | Rol Auditor | 1.4.B |
| D8 | Flujo Auditor | T62–T64 |
| D9 | Ámbito territorial Auditor | T60 |
| D10 | Límites de importación | 0.9 |
| D11 | Lista temporal supervisores | 1.5 |
| D12 | Historial de sitios | 2.2 |
| D13 | Cifrado offline | 0.7 |

## Resultados de pruebas

- SQLite (`phpunit.xml`): 36 tests, 73 assertions — OK
- PostgreSQL (`phpunit.pgsql.xml`): 42 tests, 88 assertions — OK

## Credenciales de prueba

- `admin@nexo.com` / `password`
- `supervisor@nexo.com` / `password`
- `hugogavilan@nexo.com` / `password`
- `lucas.barreto@nexo.com` / `password`
- `santiago.garcia@nexo.com` / `password`
- `reginafrutos@nexo.com` / `password`
