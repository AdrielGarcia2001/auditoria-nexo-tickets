# PLAN_CORRECCIONES.md

Plan de correcciones de seguridad pendientes, derivado de PLAN_IMPLEMENTACION_SEGURIDAD_SIGO_NEXO.md.

## Correcciones aplicadas (commits en main)

| Commit | Corrección | Hallazgo |
|--------|-----------|----------|
| `38ccd4a` | Policies y gates del Bloque 1.1 (9 policies, Gate registradas) | C16 |
| `0747d7a` | `SESSION_SECURE_COOKIE=true` en `.env.example` | C14 |
| `4252e63` | Eliminar bloque destructivo del seeder | C15 |
| `8121533` | `#[Locked]` y validación `tokenPreview` | C10 |

## Correcciones pendientes por prioridad

### Bloque 0 (independiente de zonas)

| ID | Hallazgo | Acción | Depende |
|----|----------|--------|---------|
| 0.6 | C8: Reverb público | Orígenes explícitos por env; canal autorizado | 0.3 |
| 0.7 | C9: PWA/IndexedDB | Purga en logout; `owner_id` desde `auth()->id()` | D13 |
| 0.9 | C11: Límites de importación | No fijar valores; dejar D10 pendiente | D10 |
| 0.10 | C16: Documentación | Este documento y los asociados | — |

### Bloque 1 (autorización sin restricción territorial activa)

| ID | Hallazgo | Acción | Depende |
|----|----------|--------|---------|
| 1.1 | Sin Policies | ✅ Hecho (9 policies) | 0.2 |
| 1.2 | IDOR rutas/Livewire | ✅ Hecho (can:view, #[Locked], authorize) | 1.1, D9 |
| 1.3 | Export/import globales | ✅ Hecho (Gate en controladores) | 1.1 |
| 1.4.A | Auditor diseño | ✅ Hecho (abilities con false) | — |
| 1.4.B | Auditor alta técnica | ⏳ No crear hasta D7 | D7 |
| 1.5 | Transición Supervisor | ⏳ Tabla `supervisor_ticket_acceso` | D11 |

### Bloque 2 (catálogo y zonas)

| ID | Acción | Depende |
|----|--------|---------|
| 2.1 | Crear zonas solo con catálogo oficial | D2 |
| 2.2 | SitioPolicy, historial de sitios | D12 |
| 2.3 | Listado sitios sin zona | 2.2 |
| 2.4 | Sin zona válida: no asignar/resolver/cerrar/importar | 2.1–2.3 |

### Bloque 3 (identidad y origen territorial)

| ID | Acción | Depende |
|----|--------|---------|
| 3.1 | `creado_por`, `origen_tipo` | D4 |
| 3.2 | Backfill idempotente | 0.1, D4 |
| 3.3 | Scopes definitivos por rol | D2, D3, D9, 1.1, 2.x |
| 3.5 | Scopes de gastos y GPS | 3.3 |
| 3.6 | Servicio único de asignación + cupo | D1, D2 |

## Restricción de activación

No activar scopes territoriales sin catálogo y sitios clasificados. Admin conserva acceso total durante toda la transición.
