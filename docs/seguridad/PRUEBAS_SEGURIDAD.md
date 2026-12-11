# PRUEBAS_SEGURIDAD.md

Pruebas de seguridad por rol, acción, ruta e ID. Ejecutadas en entorno de testing aislado (SQLite + PostgreSQL). Nunca con escrituras en BD real.

## Suite de pruebas ejecutadas

| Suite | Tests | Assertions | Estado |
|-------|-------|------------|--------|
| SQLite (`phpunit.xml`) | 36 | 73 | ✅ OK |
| PostgreSQL (`phpunit.pgsql.xml`) | 42 | 88 | ✅ OK |

## Pruebas de autorización (archivos de prueba)

| Archivo | Pruebas |
|---------|---------|
| `tests/Feature/AutorizacionTicketsTest.php` | Acceso a tickets por rol (C1, C2) |
| `tests/Feature/AutorizacionSitiosTest.php` | Acceso a sitios por rol (C4, C5) |
| `tests/Feature/ExportacionTest.php` | Exportación filtrada por rol (C3) |
| `tests/Feature/GastosAlcanceTest.php` | Gastos solo tickets propios (C6) |
| `tests/Feature/GpsAlcanceTest.php` | GPS propio/ajeno (C7) |
| `tests/Feature/ContrasenaAdminTest.php` | Admin exento de cambio de contraseña |

## Matriz T01–T66 (estado de diseño)

| ID | Objetivo | Rol | Ruta / acción | Resultado esperado | Riesgo | Estado |
|----|----------|-----|---------------|-------------------|--------|--------|
| T01 | Admin ve/exporta importados | Admin | `/tickets`, `/tickets-exportar` | Todos | C3 | Diseñada |
| T02 | Alta manual Admin | Admin | `/tickets/crear` | `creado_por=admin` | C5 | Diseñada |
| T06 | Supervisor importa fila válida | Supervisor | `/importar` | ✅ tras D2 | C5 | Diseñada |
| T07 | Supervisor importa sin sitio/zona ajena | Supervisor | `/importar` | ❌ con motivo | C5, C11 | Diseñada |
| T11 | Supervisor ve ticket propio | Supervisor | `/tickets/{ticket}` | ✅ tras D2/D11 | C1 | Diseñada |
| T12 | Supervisor ve ticket ajeno | Supervisor | `/tickets/{id}` manipulado | ❌ | C1 | Diseñada |
| T14 | Supervisor edita/resuelve/exporta ajeno | Supervisor | Livewire + exportar | ❌ | C2, C3 | Diseñada |
| T15 | Supervisor asigna técnico no habilitado | Supervisor | `guardarAsignacion` | ❌ | C4 | Diseñada |
| T19 | Técnico ve asignado / no asignado | Técnico | `/tickets/{ticket}` | ✅ / ❌ | C2 | Diseñada |
| T20 | GPS propio / ajeno | Técnico | `/gps/posiciones`, `/gps/recorrido/{user}` | ✅ / ❌ | C7, C8 | Diseñada |
| T21 | Gastos/GPS ajenos | Supervisor | `/gastos`, `/gps/*` | ❌ | C6, C7 | Diseñada |
| T26 | Auditor sin acciones de escritura | Auditor | Todas | ❌ | D7 | Diseñada |
| T27 | `tokenPreview` inválido | Supervisor | `/importar` | ❌ | C10 | Diseñada |
| T28 | Acceso directo a servicios/Livewire | Técnico/Sup | Propiedades/ID manipulados | ❌ | C2, C13 | Diseñada |
| T29 | Acción Admin no declarada | Admin | Ability inexistente | ❌ | C16 | Diseñada |
| T52 | Exportación filtrada | Supervisor | `/tickets-exportar` | Solo autorizados | C3 | Diseñada |
| T54 | Sesión de usuario desactivado | Inactivo | Cualquier ruta | ❌ | C12 | Diseñada |
| T56 | Auditor no entra a admin | Auditor | `/control`, `/usuarios`, `/usuarios/{user}/zonas` | ❌ | D7 | Diseñada |
| T57 | Auditor no importa | Auditor | `/importar` | ❌ | D7 | Diseñada |
| T58 | Auditor no exporta | Auditor | `/tickets-exportar` | ❌ | D7 | Diseñada |
| T59 | Auditor no asigna técnicos | Auditor | `guardarAsignacion` | ❌ | D7 | Diseñada |
| T61 | Auditor no edita ticket | Auditor | `guardarEdicion` | ❌ | D7 | Diseñada |

Nota: `/zonas` no existe; la funcionalidad real es `/usuarios/{user}/zonas`.
