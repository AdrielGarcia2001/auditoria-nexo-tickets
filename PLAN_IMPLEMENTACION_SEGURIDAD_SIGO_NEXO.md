# PLAN_IMPLEMENTACION_SEGURIDAD_SIGO_NEXO.md

> Documento de planificación. **No autoriza implementación.** Cada tarea requiere aprobación individual.
> Base: FASE 0 (solo lectura), plan anterior y revisión técnica final con contradicciones K1–K10 y correcciones A–F.
> Estado del repositorio al consolidar: `main`, último commit `20d0000`, único archivo sin trackear `auditoria-nexo-tickets.zip`.

---

## 0. Alcance y reglas

1. **Modo:** el código fuente, las configuraciones, las migraciones, los seeders y PostgreSQL se tratan en modo **solo lectura** hasta nueva autorización.
2. **Único cambio permitido por este documento:** la existencia de este archivo de plan.
3. **No implementar** ningún bloque sin aprobación expresa.
4. **No declarar corregido** ningún hallazgo sin evidencia de prueba real.
5. **No inventar** rutas, tablas, campos, permisos, estados, valores de decisión ni resultados de pruebas.
6. **Conservar los 19 grupos de posibles duplicados** sin eliminar, fusionar ni modificar.
7. **No usar `importado_por` como criterio de autorización ni como sustituto de `creado_por`.**
8. **Auditor:** perfil obligatorio en el diseño, pero **no crear ni habilitar** el rol hasta D7; no implementar su flujo hasta D8/D9.

---

## 1. Protocolo obligatorio de ejecución (por cada tarea)

| Paso | Acción |
|---|---|
| 1 | `git status --short` y `git log --oneline -3`; confirmar estado inicial limpio salvo el cambio autorizado |
| 2 | Si la tarea toca esquema o datos: `pg_dump` y **restauración completa verificada** en BD aislada (esquema, FKs, índices, PostGIS y filas, no solo `count(*)`) |
| 3 | Modificar **una unidad funcional pequeña** por commit; prefijo en inglés, descripción en español |
| 4 | `php -l` de lo tocado; `pnpm run build` si hay cambios JS/CSS; suite SQLite y suite PostgreSQL; prueba específica de la tarea |
| 5 | Comparar contra baseline **real ejecutado en ese momento**, no cifras copiadas |
| 6 | Presentar archivos modificados y `git diff` |
| 7 | Informar resultados reales (pasan/fallan con números) |
| 8 | Esperar aprobación antes de la siguiente tarea |

**Regla de parada:** si una prueba falla, se detiene todo. No se acumulan cambios posteriores.

---

## 2. Estado real y diagnóstico de seguridad C1–C16

### Datos verificados (consultas `SELECT`)

| Dato | Resultado |
|---|---:|
| `tickets` | 3.122 |
| `ticket_historial` | 3.134 |
| `zonas` | 0 |
| `sitios` | 96 |
| `sitios con zona_id` | 0 |
| `supervisor_zonas` | 0 |
| `supervisor_tecnicos` | 0 |
| `tecnicos_sitios` | 5 |
| `importaciones_excel` | 0 |
| usuarios | 10 (6 técnicos, 3 supervisores, 1 admin) |
| tickets con SLA | 324 |
| tickets con `resuelto_at` | 2.916 |
| tickets cerrados | 2 |
| tickets nuevos | 206 |
| `importado_por` | `user_id=1` para los 3.122 tickets; ningún supervisor |
| asignaciones | 2 filas en 2 tickets |
| grupos sobre cupo | 0 |
| grupos de posibles duplicados | 19 |

### Hallazgos

Todos están **vigentes por evidencia estática**. La explotabilidad dinámica **no ha sido demostrada** en FASE 0; debe probarse en entorno de testing aislado.

| ID | Riesgo y evidencia | Impacto | Corrección propuesta | Prueba | Depende |
|---|---|---|---|---|---|
| C1 | `routes/web.php:38`: `tickets.show` sin `can:view,ticket` | IDOR de lectura | Policy + alcance por rol | T12, T14 | 1.1, 3.3 |
| C2 | `DetalleTicket.php:519-523`: `ticket()` sin alcance; 9 acciones públicas validan solo rol | IDOR de escritura/comentarios/fotos | `#[Locked]` + `authorize()` en `mount()` y acciones | T11–T14, T28 | 1.1, 3.3 |
| C3 | `ExportarTicketsController.php:24-26`: `Ticket::query()` sin `porRol()` | Supervisor exporta global | Policy `export` + scope | T01, T14, T52 | 3.3 |
| C4 | `SitiosController.php:52-116`: escrituras sin zona; `tecnicos.*` solo `exists:users,id` | Sitios y técnicos ajenos | `SitioPolicy`, validar rol/zona | T15 | D2, 2.2 |
| C5 | `TicketCrearController.php:44,98`: `sitio_id` sin validar zona | Ticket en zona ajena | Validar `sitio.zona_id` ∈ zonas | T06, T07 | D2 |
| C6 | `GastoController.php:15,103`: solo rol | Gastos globales | Scope por tickets autorizados | T21 | 3.5 |
| C7 | `GpsController.php:35-41,83-143`: `ticket_id` solo existe; posiciones/recorrido/km libres | GPS ajeno | `GpsPolicy` + scope | T20, T21 | 3.5 |
| C8 | `NuevaPosicionGps.php:34` canal público; `config/reverb.php:85` `allowed_origins=['*']`; `channels.php:5-7` solo canal de usuario | GPS expuesto | Canal autorizado + orígenes explícitos | T20, T39 | 0.6 |
| C9 | `public/sw.js:65-79` cachea páginas autenticadas; `offline.js:22-37` sin separación de usuario | Fuga entre usuarios | Purga + separación por `owner_id` + cifrado D13 | T25, T28, T41–T45 | 0.7, D13 |
| C10 | `ImportadorExcel.php:273-276`: `tokenPreview` público en ruta de archivo | Path traversal | `#[Locked]` + regex + ciclo de vida del temporal | T27 | 0.8 |
| C11 | `ImportadorExcel.php:54`: 100 MB, sin tope de filas | DoS | Límites **pendientes D10** | T04, T07 | D10 |
| C12 | `AuthController.php:31`: `activo` solo en login | Sesión de inactivo | Middleware de revalidación | T25 | 1.1 |
| C13 | `PerfilController.php:70`, `GoogleOAuthController.php:78`, `.env`: token en claro | Robo de token | Cast cifrado + recuperación | T28 | 0.4 |
| C14 | `APP_DEBUG=true`; `SESSION_SECURE_COOKIE` sin definir; `SESSION_ENCRYPT=false` | Exposición | Config dev/prod | T29 | 0.3 |
| C15 | `DatabaseSeeder.php:29-34` borra usuarios | Pérdida de datos | Eliminar bloque destructivo | T25 | 0.5 |
| C16 | Sin `app/Policies`, sin `Gate`, sin backup, sin `docs/` | Autorización difusa | Policies + docs + backup | Todas | 0.1, 1.1, 0.10 |

### Riesgo adicional confirmado (K2)

`Ticket::scopePorRol()` (`Ticket.php:254-265`) solo filtra para técnico y supervisor; **para cualquier otro rol no aplica filtro**. Un futuro rol `auditor` vería todos los tickets. Debe reescribirse con denegación explícita en Bloque 1.

---

## 3. Decisiones pendientes D1–D13

| ID | Decisión | Bloquea |
|---|---|---|
| D1 | Cupo limpieza: código `1` (`Ticket.php:176-179`) vs negocio `2`. **No resolver automáticamente** | Tarea 3.6 |
| D2 | Catálogo oficial de zonas y clasificación de los 96 sitios. **No crear ZN/ZC/ZS por defecto** | Bloque 2, 3.3 |
| D3 | Política si cambia zona de supervisor o de sitio (A/B/C/D) | 3.3 |
| D4 | Nombre definitivo de `supervisor_origen_id` u alternativa | 3.1 |
| D5 | Reglas futuras de SLA (pausa/exclusión/acumulación). No implementar `excluirSla` | Fase posterior |
| D6 | 19 grupos de duplicados: conservar sin dedupe | Ninguna; revisión futura |
| D7 | Alta técnica de `ROLE_AUDITOR` | 1.4.B |
| D8 | Flujo funcional del Auditor (inspección/aprobación/devolución) | Fase posterior, T62–T64 |
| D9 | Ámbito territorial del Auditor | T60, 3.3 |
| D10 | Límites concretos de importación (tamaño/filas) | 0.9 |
| D11 | Lista temporal de acceso de supervisores (nombre de tabla propuesto, no existente) | Transición Bloque 1 |
| D12 | Historial independiente de sitios (nombre propuesto `sitio_historial`, no existente) | Bloque 2.2 |
| D13 | Cifrado real de cola offline y gestión de claves | Bloque 0.7 |

---

## 4. Matriz completa de permisos (cuatro perfiles)

| Acción | Administrador | Supervisor | Técnico | Auditor |
|---|---|---|---|---|
| Ver ticket | Todos | Origen/responsable + zona (D2/D4) | Solo asignados | Solo ámbito D9; hoy ninguno |
| Crear ticket manual | ✅ | ✅ en su zona | ❌ | ❌ |
| Importar Excel | ✅ | ✅ filas con sitio y zona propia | ❌ | ❌ (salvo decisión futura) |
| Editar datos | ✅ | ✅ en sus tickets | ❌ | ❌ |
| Resolver | ✅ | ✅ en sus tickets | ❌ | ❌ |
| Cerrar | ✅ | ❌ | ❌ | Según D8; hoy ❌ |
| Asignar/cambiar técnicos | ✅ | ✅ en sus tickets | ❌ | ❌ (salvo aprobación) |
| Exportar Excel | ✅ Todos | ✅ solo autorizados | ❌ | ❌ (salvo aprobación) |
| Gestionar sitios | ✅ | ❌ | ❌ | ❌ |
| Gestionar zonas | ✅ | ❌ | ❌ | ❌ |
| Gestionar usuarios/roles | ✅ | ❌ | ❌ | ❌ |
| Consultar GPS | ✅ Global | Solo técnicos de sus tickets | Solo propio | ❌ (salvo D9) |
| Consultar gastos | ✅ Global | Solo sus tickets | ❌ | ❌ |
| Registrar inspección | N/A | N/A | N/A | Según D8 — pendiente |
| Registrar devolución correctiva | N/A | N/A | N/A | Según D8 — con motivo obligatorio |
| Aprobar cierre tras inspección | ✅ por rol admin | ❌ | ❌ | Según D8 — pendiente |
| `excluirSla` | ❌ no implementado | ❌ | ❌ | ❌ |

**Transversales:** sin `Gate::before`; Admin explícito en cada ability; denegación por defecto; ver no implica editar/resolver/cerrar/asignar/exportar; sin acción independiente "reasignar".

---

## 5. Arquitectura de autorización

### 5.1 Policies y Gates
- `app/Policies` no existe: deben crearse `TicketPolicy`, `GastoPolicy`, `GpsPolicy`, `SitioPolicy`, `ImportacionPolicy`.
- Una ability por acción: `viewAny`, `view`, `create`, `edit`, `resolve`, `close`, `assign`, `export`, `import`, `viewGps`, `viewGastos`.
- Admin: `true` explícito en cada método. Ningún `Gate::before` global.
- Auditor: `view`/`viewAny` condicionados a D9; `review`, `approve`, `registerCorrection` definidas pero `false` hasta D8.
- Corregir `perfilLabel()` (`User.php:57-64`) con `match` para evitar el `else` que devuelve "Supervisor".
- Corregir `scopePorRol()` con default deny: Admin sin filtro; técnico y supervisor con sus reglas; cualquier otro rol sin acceso.

### 5.2 Auditor — tres niveles separados

| Nivel | Qué incluye | Estado |
|---|---|---|
| **A. Diseño de permisos y Policies** | Abilities, matriz, documentación, rutas y Livewire en el diseño | Puede hacerse ahora |
| **B. Alta técnica** | `ROLE_AUDITOR`, cuentas, menú, middleware, `perfilLabel`, `scopePorRol` | Requiere D7. **No crear todavía** |
| **C. Flujo funcional** | Inspección, aprobación, cierre y devolución correctiva; trazabilidad | Requiere D8/D9. **No implementar** |

No se inventan estados, tablas, campos ni transiciones del flujo del Auditor. La devolución correctiva no se confunde con `preventivo/correctivo` existente.

### 5.3 Rutas reales (`routes/web.php`)

Existentes: `/`, `/login`, `/logout`, `/dashboard`, `/tickets-exportar`, `/tickets`, `/tickets/crear`, `/tickets/{ticket}`, `/password/cambiar`, `/perfil`, `/google/auth`, `/google/callback`, `/gastos`, `/gastos/insumos`, `/mapa`, `/gps/check-in`, `/gps/check-out`, `/gps/tracking`, `/gps/posiciones`, `/gps/recorrido/{user}`, `/gps/km/{user}`, `/importar`, `/sitios`, `/sitios/{sitio}`, `/sitios/{sitio}/tecnicos`, `/sitios/{sitio}/contrato`, `/usuarios`, `/usuarios/crear`, `/usuarios/{user}/alternar-activo`, `/usuarios/{user}/zonas`, `/control`, `/alertas`.

**No existe `/zonas`.** La funcionalidad real es `/usuarios/{user}/zonas` (`:87-88`). Las pruebas T56 se corrigen en consecuencia.

---

## 6. BLOQUE 0 — tareas independientes de zonas

| ID | Problema | Archivos reales / a crear | Cambio propuesto | Efectos secundarios | Pruebas | Aceptación | Reversión | Depende | Aprobación |
|---|---|---|---|---|---|---|---|---|---|
| 0.1 | C16: sin backup verificable | Deben crearse `docs/operacion/backup.md` y, si se decide, `app/Console/Commands/BackupDb.php` | `pg_dump` parametrizado; restore documentado | Disco/permisos | Restaurar en BD aislada; comparar esquema, FKs, índices, PostGIS, 3.122 tickets, 3.134 historial, 96 sitios | Restore completo sin errores | Borrar archivos creados | — | Sí |
| 0.2 | Falta baseline real | `tests/`, `phpunit.xml`, `phpunit.pgsql.xml` | Ejecutar suites y registrar cifras del momento | Ninguno | SQLite + PostgreSQL + `php -l` + build | Ambas verdes; cifras documentadas | Revertir commit | 0.1 si toca BD test | Sí |
| 0.3 | C14: debug/cookies | `config/app.php`, `config/session.php`, `.env.example` | `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true` en producción; documentar local HTTP | Sesiones existentes se invalidan si cambia `SESSION_ENCRYPT` | `config:cache`; cabecera `Set-Cookie`; 500 sin stack trace | Dev/prod diferenciados | Revertir config + `config:clear` | — | Sí |
| 0.4 | C13: token en claro | `User.php`, `PerfilController.php`, `GoogleOAuthController.php`, `config/google.php`; migración nueva | Cast `encrypted`; cifrar tokens existentes; quitar token de `.env`; plan de recuperación | APP_KEY estable; si cambia, tokens ilegibles | Guardar/leer token; `estaConfigurado()`; OAuth en test; BD y `.env` sin token en claro | Drive funciona; recovery documentado | Migración `down()` + backup | 0.1 | Sí |
| 0.5 | C15: seeder destructivo | `database/seeders/DatabaseSeeder.php` | Eliminar `:29-34`; solo `updateOrCreate` | Usuarios viejos dejan de borrarse | Seeder en BD test con usuarios extra | Sin `DELETE` en seeder | Revertir archivo | — | Sí |
| 0.6 | C8: Reverb público | `config/reverb.php`, `config/broadcasting.php`, `routes/channels.php`, `NuevaPosicionGps.php`, `bootstrap.js`, `mapa/index.blade.php` | Orígenes explícitos por env; canal autorizado; sin canal público de GPS; Auditor no se suscribe | Mapa exige auth | WS sin sesión → rechazo; técnico ajeno → rechazo; admin → ok; auditor → rechazo | Sin canal público | Revertir config/evento; reiniciar Reverb | 0.3 | Sí |
| 0.7 | C9: PWA/IndexedDB | `public/sw.js`, `resources/js/offline.js`, `layouts/app.blade.php` | Purga en logout; `owner_id` desde `auth()->id()`; filtrar lectura/sync; **no afirmar cifrado**; diseño D13 pendiente | Pérdida de acceso a cola si se aplica cifrado sin clave | Usuario A encola → logout → B no ve cola; volver A recupera; caché purgada | Sin cruce y sin pérdida | Revertir SW/JS; re-registrar SW | D13 | Sí |
| 0.8 | C10: `tokenPreview` | `app/Livewire/ImportadorExcel.php` | `#[Locked]`; generar `bin2hex(random_bytes(16))`; validar `^[a-f0-9]{32}$` en `rutaDatos()`, `importar()`, `reiniciar()`; borrar temporal al finalizar | Ninguno | T27 con `../` y tokens inválidos | Rechazo en las 3 rutas; temporales limpios | Revertir componente | — | Sí |
| 0.9 | C11: importación sin límites | `ImportadorExcel.php`, `ImportadorTickets.php` | **No fijar valores**; dejar D10 pendiente | Ninguno | Pendiente de D10 | Ningún límite inventado | No aplica | D10 | Sí |
| 0.10 | C16: sin documentación | Deben crearse `AUDITORIA_SEGURIDAD.md`, `PLAN_CORRECCIONES.md`, `MATRIZ_PERMISOS.md`, `PRUEBAS_SEGURIDAD.md`, `CHANGELOG_SEGURIDAD.md` | Documentar C1–C16, D1–D13, 4 perfiles, resultados reales | Ninguno | Revisión manual de consistencia | Cada finding/perfil con evidencia y prueba | Borrar documentos | — | Sí |

---

## 7. BLOQUE 1 — autorización sin restricción territorial activa

| ID | Problema | Archivos | Cambio | Efectos | Pruebas | Aceptación | Reversión | Depende | Aprobación |
|---|---|---|---|---|---|---|---|---|---|
| 1.1 | Sin Policies | `app/Policies/*` (crear), `AppServiceProvider.php` | Abilities por acción; Admin explícito; Auditor solo lectura condicionada; sin `Gate::before` | Supervisor denegado hasta D2/D11; Auditor hasta D9 | T14, T19, T29, T56–T66 | Denegación por defecto; ver≠editar | Eliminar Policies | 0.2 | Sí |
| 1.2 | IDOR rutas/Livewire | `routes/web.php`, `DetalleTicket.php`, `ListaTickets.php`, `ImportadorExcel.php`, `tickets/show.blade.php` | `can:view,ticket`; `authorize()` en `mount()` y acciones; `#[Locked]` en `ticketId`/`tokenPreview`; corregir `scopePorRol` default deny | Supervisor y Auditor sin acceso temporal | T11–T14, T28, T42–T44 | Admin y Técnico legítimos ok; ningún ID manipulado | Revertir | 1.1, D9 para Auditor | Sí |
| 1.3 | Export/import globales | `ExportarTicketsController.php`, `ImportadorExcel.php` | `authorize('export'|'import')`; Admin ✅, Supervisor temporal ❌, Técnico/Auditor ❌ | Supervisor no exporta/importa hasta Bloque 3 | T01, T14, T52, T57–T59 | Sin export/import para roles no autorizados | Revertir | 1.1 | Sí |
| 1.4.A | Auditor diseño | Documentos y Policies | Definir abilities con `false` operativo; documentar | Sin impacto funcional | T56–T66 marcadas según corresponda | Perfil presente en toda la arquitectura | Revertir docs | — | Sí |
| 1.4.B | Auditor alta técnica | `User.php`, `EnsureRole.php`, `routes/web.php`, seeders | `ROLE_AUDITOR`, `match` en `perfilLabel`, whitelist, cuentas y menú | Nuevo rol visible | T56–T66 | Sin herencia; no admin | Revertir | D7 | **No crear todavía** |
| 1.5 | Transición Supervisor | `app/Policies/*`, tabla propuesta `supervisor_ticket_acceso` (D11) | Lista explícita Admin→tickets, temporal; **no usar `importado_por`** | Requiere cargar autorizaciones | T42–T44, T49 | Sin IDOR, sin global, sin acceso por ID | Eliminar tabla/reglas | D11 | Sí |

**Evaluación de transición (K8):** todos los tickets tienen `importado_por=1` (admin), por lo que una regla basada en ese campo daría 0 tickets a los 3 supervisores. Se rechaza esa alternativa. No se conserva acceso global.

---

## 8. BLOQUE 2 — catálogo y asignación de zonas

| ID | Archivos | Cambio | Aceptación | Depende |
|---|---|---|---|---|
| 2.1 | Migración/seeder nuevos | Crear zonas **solo con catálogo oficial entregado**; no ZN/ZC/ZS automáticos | Zonas == catálogo aprobado | D2 |
| 2.2 | `SitiosController.php`, `SitioPolicy.php` (crear), `sitios/index.blade.php` | `asignarZona(Sitio, Zona)` explícita de Admin; historial en `sitio_historial` (D12), **no** en `ticket_historial` | Admin ✅; Supervisor/Auditor ❌ | 2.1, D12 |
| 2.3 | `SitiosController.php`, vista | Listado derivado de `sitio.zona_id IS NULL`; sin columna nueva | 96 pendientes visibles para Admin | 2.2 |
| 2.4 | `FlujoTicketService.php`, `TicketCrearController.php`, `ImportadorExcel.php` | Sin zona válida: no asignar, resolver, cerrar ni importar Supervisor | T06–T10, T41, T42 | 2.1–2.3 |

`ticket_historial` (`migración 120007:13`) tiene `ticket_id NOT NULL`; no soporta eventos de sitio. Por eso D12 exige mecanismo independiente.

---

## 9. BLOQUE 3 — identidad, origen y autorización territorial

| ID | Archivos | Cambio | Puede adelantarse sin zonas | Depende |
|---|---|---|---|---|
| 3.1 | Migración M1 (crear), `Ticket.php` | `creado_por`, `origen_tipo`; `supervisor_origen_id` solo tras D4 | Parcial | D4 para el campo de atribución |
| 3.2 | Migración de datos M3 (crear) | Backfill idempotente; sin inferir responsables ni `origen_tipo=excel` sin evidencia | Parcial | 0.1, D4 |
| 3.3 | Policies, `Ticket.php`, controladores | Scopes definitivos por rol; activar Supervisor (D11 → definitivo) y Auditor (D9) | No | D2, D3, D9, 1.1, 2.x |
| 3.4 | `ImportadorExcel.php`, `ImportadorTickets.php`, exportador | Origen y zona en import/export; preview con `estado`/`estatus` | Parcial | D2, D4, D10 |
| 3.5 | `GastoController.php`, `GpsController.php`, modelos | Scopes de gastos y GPS | No | 3.3 |
| 3.6 | `FlujoTicketService.php`, `DetalleTicket.php` | Servicio único de asignación; transacción + `lockForUpdate`; cupo **según D1** | No | D1, D2 |
| 3.7 | Policies + tests | Activación final de Supervisor y Auditor | No | D2, D7, D9, 3.3 |

---

## 10. Reglas de asignación y cambios de técnicos

- **No existe "reasignar".** Cambiar técnicos se hace con `FlujoTicketService::asignar()`, invocado por `DetalleTicket::guardarAsignacion()`.
- `ticket_asignaciones` es fuente de asignaciones; `tecnicos_sitios` + `sitios.zona_id` solo habilitación.
- Conteo: `COUNT(DISTINCT tecnico_id)` sobre tickets NUEVO/RESUELTO del sitio y tipo; CERRADO libera cupo sin borrar filas.
- Límites: **D1 pendiente**. El código actual dice limpieza 1 (`Ticket.php:176-179`), el negocio comunicó 2. No fijar valor sin aprobación; mantenimiento 2 es el valor actual del código y de la comunicación.
- Transacción + `Sitio::whereKey(...)->lockForUpdate()` en `asignar()` y `reabrir()`.
- Historial en la misma transacción: usuario, fecha, técnicos anteriores, nuevos, agregados, retirados, `asignado_por`, motivo si aplica. Solo si hay cambio real.
- Reapertura RESUELTO→NUEVO conserva asignaciones, valida habilitación y cupo, registra `tecnicos_recuperados`; sin CERRADO→NUEVO.

---

## 11. Seguridad PWA / IndexedDB / cifrado (D13)

- **Hecho:** `offline.js:26-33` guarda objetos en claro; no hay Web Crypto en `resources/js`. **No afirmar cifrado actual**.
- Separación: `owner_id` inyectado desde `auth()->id()`, no desde el payload; filtrar lectura/escritura/sincronización.
- Otro usuario: no puede leer ni sincronizar la cola ajena.
- Cifrado propuesto (D13): AES-GCM con Web Crypto, clave no extraíble derivada de secreto efímero entregado por el servidor al login, no persistida; logout descarta la clave; la cola queda ilegible para otro usuario; el mismo usuario la recupera al volver a autenticarse. Sin clave, es irrecuperable por diseño.
- Logout: purgar caché de páginas, conservar la cola del usuario, descartar clave.
- Cambio de cuenta: cargar solo registros del `owner_id` actual.
- Nada de esto se implementa sin aprobación de D13.

---

## 12. Fase posterior — Auditor y clasificación por colores

### 12.1 Auditor
- Requiere D7, D8, D9. Sin estados/tablas/campos inventados.
- Devolución correctiva: motivo obligatorio y trazabilidad; distinta de preventivo/correctivo existente.
- Seguimiento hasta nueva inspección, según flujo aprobado.
- No hereda permisos admin; no importa/exporta ni asigna salvo decisión expresa.

### 12.2 Clasificación por colores
- `clasificacion_referencia` independiente de `estado`, `estatus` y `estado_workflow`.
- Valores controlados: `realizado`, `reprogramado`, `derivado_no_abono`, `fuera_abono`, `NULL`.
- Sin inferencia por colores ni textos; reimportación no sobrescribe clasificación manual.
- No equiparar `ESTADO=REALIZADO` con clasificación `realizado`.
- Sin cambios de SLA; `excluirSla` no implementado.
- Colores CSS: `#92D54B`, `#009AF0`, `#FBFF00`, `#EA4335`; siempre **texto + color**.
- Auditor: solo lectura.

---

## 13. Pruebas por rol, acción, ruta e ID

Las pruebas se ejecutan en **entorno de testing aislado**; nunca con escrituras en la BD real. Los resultados esperados son objetivos de diseño, no ejecuciones ya realizadas.

| ID | Objetivo | Rol | Ruta / acción | Resultado esperado | Riesgo | Estado |
|---|---|---|---|---|---|---|
| T01 | Admin ve/exporta importados | Admin | `/tickets`, `/tickets-exportar` | Todos | C3 | Diseñada |
| T02 | Alta manual Admin | Admin | `/tickets/crear` | `creado_por=admin`, `importado_por=null` | C5 | Diseñada |
| T03 | Admin importa con responsable explícito | Admin | `/importar` | Atribución auditable | D4 | Diseñada |
| T04 | Import sin sitio | Admin | `/importar` | Pendiente, no operable | C11 | Diseñada |
| T05 | Admin asigna/cambia/cierra | Admin | Livewire `DetalleTicket` | Historial ✅ | C2 | Diseñada |
| T06 | Supervisor importa fila válida | Supervisor | `/importar` | ✅ tras D2 | C5 | Diseñada |
| T07 | Supervisor importa sin sitio/zona ajena | Supervisor | `/importar` | ❌ con motivo | C5, C11 | Diseñada |
| T08 | Sin creación automática de sitios | Ambos | `/importar` | No se crea | C5 | Diseñada |
| T09 | Sitio sin zona | Admin | `/sitios/{sitio}` | Pendiente territorial | D2 | Diseñada |
| T10 | Sitio inexistente/referencia rota | Admin | `/sitios/{sitio}` | Pendiente | C4 | Diseñada |
| T11 | Supervisor ve ticket propio | Supervisor | `/tickets/{ticket}` | ✅ tras D2/D11 | C1 | Diseñada |
| T12 | Supervisor ve ticket ajeno | Supervisor | `/tickets/{id}` manipulado | ❌ | C1 | Diseñada |
| T13 | Supervisor ve ticket importado por Admin | Supervisor | `/tickets/{ticket}` | ✅ si `responsable_origen_id` suyo | D4 | Diseñada |
| T14 | Supervisor edita/resuelve/exporta ajeno | Supervisor | Livewire + `/tickets-exportar` | ❌ | C2, C3 | Diseñada |
| T15 | Supervisor asigna técnico no habilitado | Supervisor | Livewire `guardarAsignacion` | ❌ | C4 | Diseñada |
| T16 | Concurrencia sobre cupo | Admin+Sup | `asignar()` simultáneo | Una falla | D1 | Diseñada |
| T17 | Historial de asignación | Admin | Asignar + modificar | 2 registros | Asignación | Diseñada |
| T18 | Asignación sin cambio | Admin | Asignar mismo técnico | Sin historial | Asignación | Diseñada |
| T19 | Técnico ve asignado / no asignado | Técnico | `/tickets/{ticket}` | ✅ / ❌ | C2 | Diseñada |
| T20 | GPS propio / ajeno | Técnico | `/gps/posiciones`, `/gps/recorrido/{user}` | ✅ / ❌ | C7, C8 | Diseñada |
| T21 | Gastos/GPS ajenos | Supervisor | `/gastos`, `/gps/*` | ❌ | C6, C7 | Diseñada |
| T22 | Ticket sin autor → solo Admin | Admin | `/tickets/{ticket}` | ✅ | Identidad | Diseñada |
| T23 | Backfill origen desconocido | Admin | M3 | `origen_tipo=null` | M3 | Diseñada |
| T24 | Backfill idempotente | Admin | M3 repetido | Sin duplicados | M3 | Diseñada |
| T25 | Inactivo / rol desconocido | Inactivo/otro | Rutas y Livewire | ❌ | C12, C15 | Diseñada |
| T26 | Auditor sin acciones de escritura | Auditor | Todas | ❌ | D7 | Diseñada |
| T27 | `tokenPreview` inválido | Supervisor | `/importar` | ❌ | C10 | Diseñada |
| T28 | Acceso directo a servicios/Livewire | Técnico/Sup | Propiedades/ID manipulados | ❌ | C2, C13 | Diseñada |
| T29 | Acción Admin no declarada | Admin | Ability inexistente | ❌ | C16 | Diseñada |
| T30 | Cerrado libera cupo | Admin | Conteo | Cupo libre, pivotes intactos | Asignación | Diseñada |
| T31 | Resuelto ocupa cupo | Admin | Conteo | Ocupa | Asignación | Diseñada |
| T32 | Técnico repetido cuenta una vez | Admin | Conteo | 1 distinto | Asignación | Diseñada |
| T33 | Limpieza 2 técnicos | Admin | Asignar 3º | 3º rechazado **si D1=2** | D1 | **Pendiente D1** |
| T34 | Mantenimiento 2 técnicos | Admin | Asignar 3º | ❌ | Asignación | Diseñada |
| T35 | Cupos independientes | Admin | 2+2 | 4 permitidos | Asignación | Diseñada |
| T36 | Reemplazo válido | Admin | `[A,B]`→`[A,C]` | ✅ | Asignación | Diseñada |
| T37 | Reapertura conserva asignaciones | Admin | `reabrir()` | Sin nuevas filas | Asignación | Diseñada |
| T38 | Reapertura con inconsistencia | Admin | `reabrir()` | ❌ sin cambios | Asignación | Diseñada |
| T39 | Concurrencia entre tipos | Admin+Sup | Mismo sitio | Serializa | Asignación | Diseñada |
| T40 | `tecnicos_sitios` solo habilita | Admin | Conteo | No cuenta | Asignación | Diseñada |
| T41 | Sitio con zona | Admin | `/sitios/{sitio}` | Operable | D2 | Diseñada |
| T42 | Supervisor con una zona | Supervisor | `/tickets` | Solo su zona | D2, D11 | Diseñada |
| T43 | Supervisor con varias zonas | Supervisor | `/tickets` | Todas sus zonas | D2 | Diseñada |
| T44 | Supervisor pierde una zona | Supervisor | `/tickets` | Según D3 | D3 | **Pendiente D3** |
| T45 | Cambio de zona del sitio | Admin | `asignarZona` | Historial D12 | D12 | Diseñada |
| T46 | Ticket sin autor | Admin | `/tickets/{ticket}` | Solo Admin | Identidad | Diseñada |
| T47 | Admin importa con responsable | Admin | `/importar` | Atribución explícita | D4 | Diseñada |
| T48 | Técnico asignado/no asignado | Técnico | Livewire | ✅/❌ | C2 | Diseñada |
| T49 | ID manipulado | Todos | URL + Livewire | ❌ | C1, C2 | Diseñada |
| T50 | Cambio de asignaciones | Admin/Sup | Livewire | Historial en transacción | Asignación | Diseñada |
| T51 | Concurrencia | Admin+Sup | `lockForUpdate` | Sin exceso | Asignación | Diseñada |
| T52 | Exportación filtrada | Supervisor | `/tickets-exportar` | Solo autorizados | C3 | Diseñada |
| T53 | Importación sitio fuera de zona | Supervisor | `/importar` | ❌ | C5 | Diseñada |
| T54 | Sesión de usuario desactivado | Inactivo | Cualquier ruta | ❌ | C12 | Diseñada |
| T55 | Token Google cifrado | Admin | `/perfil` | Sin token en claro | C13 | Diseñada |
| T56 | Auditor no entra a admin | Auditor | `/control`, `/usuarios`, `/usuarios/{user}/zonas` | ❌ | D7 | Diseñada (ruta corregida) |
| T57 | Auditor no importa | Auditor | `/importar` | ❌ | D7 | Diseñada |
| T58 | Auditor no exporta | Auditor | `/tickets-exportar` | ❌ | D7 | Diseñada |
| T59 | Auditor no asigna técnicos | Auditor | Livewire `guardarAsignacion` | ❌ | D7 | Diseñada |
| T60 | Auditor fuera de ámbito | Auditor | `/tickets/{ticket}` | ❌ | D9 | **Pendiente D9** |
| T61 | Auditor no edita ticket | Auditor | Livewire `guardarEdicion` | ❌ | D7 | Diseñada |
| T62 | Auditor no aprueba sin flujo | Auditor | Ability `approve` | ❌ | D8 | **Pendiente D8** |
| T63 | Auditor no registra devolución sin motivo | Auditor | Ability `registerCorrection` | ❌ | D8 | **Pendiente D8** |
| T64 | Inspecciones con usuario y fecha | Auditor | Historial | Completo | D8 | **Pendiente D8** |
| T65 | Auditor no cierra por ruta alternativa | Auditor | HTTP + Livewire | ❌ | D8 | Diseñada |
| T66 | Auditor no gana permisos por ID/URL | Auditor | Parámetros manipulados | ❌ | D7 | Diseñada |

**Nota:** `/zonas` no existe; no se incluye. La funcionalidad real es `/usuarios/{user}/zonas`.

---

## 14. Reversión y recuperación

| Tipo | Procedimiento | Advertencia |
|---|---|---|
| Código | `git revert` del commit | Reversible |
| Esquema | `down()` de la migración | **No garantiza recuperación**; M3 `down()` es no-op |
| Datos | Restaurar desde `pg_dump` en BD aislada; verificar esquema, FKs, índices, PostGIS y filas | `migrate:rollback` no equivale a restore |
| Secretos/tokens | Backup de `APP_KEY` y tokens cifrados; rotar si se exponen; re-OAuth si la clave se pierde | Sin `APP_KEY`, tokens cifrados son irrecuperables |
| Colas offline | Respaldo/export de IndexedDB + clave disponible | Sin clave (D13), datos cifrados son irrecuperables por diseño |
| Config | Revertir config + `config:clear` | Cerrar sesiones activas si cambia `SESSION_ENCRYPT` |
| PWA | Revertir SW/JS y re-registrar service worker | Limpiar cachés del navegador |

---

## 15. Criterios verificables de terminación

Una tarea solo se considera terminada cuando:
1. El diff contiene únicamente la unidad funcional autorizada.
2. `php -l` y build (si aplica) pasan.
3. Las suites SQLite y PostgreSQL pasan con cifras reales registradas.
4. La prueba específica de la tarea pasa con evidencia.
5. No hay datos históricos alterados salvo migración revisada, backup y aprobación.
6. La documentación refleja el cambio real.
7. El usuario aprobó el resultado.

---

## 16. Dependencias y orden recomendado

| Tarea | Bloqueada por | Bloquea |
|---|---|---|
| 0.1 | — | 0.4, 3.2 |
| 0.2 | — | Todas |
| 0.3 | — | 0.6 |
| 0.4 | 0.1 | 0.7 |
| 0.6 | 0.3 | — |
| 0.7 | D13 | — |
| 0.9 | D10 | 3.4 |
| 1.1 | 0.2 | 1.2–1.5, 3.3 |
| 1.2 | 1.1, D9 para Auditor | 3.3 |
| 1.4.B | D7 | Fase Auditor |
| 1.5 | D11 | Transición Supervisor |
| 2.1 | D2 | 2.2–2.4, 3.3 |
| 2.2 | D12 | 2.3 |
| 3.1 | D4 (parcial) | 3.2, 3.4 |
| 3.3 | D2, D3, D9, 2.x, 1.1 | 3.5–3.7 |
| 3.6 | D1, D2 | — |
| Fase Auditor | D7, D8, D9 | — |

**Orden:** Bloque 0 (tarea por tarea, con aprobación individual) → Bloque 1 (Policies con denegación por defecto; Admin y Técnico activos; Supervisor vía D11 o denegado con mensaje; Auditor solo diseño) → esperar D1, D2, D3, D4, D7, D9 → Bloque 2 → Bloque 3 → Fase posterior (Auditor y clasificación por colores).

**Restricción de activación:** no activar scopes territoriales sin catálogo y sitios clasificados. Admin conserva acceso total durante toda la transición.

---

## 17. Condiciones que impiden avanzar

1. Sin backup y restauración completa verificada: no tocar esquema/datos.
2. Sin D1: no fijar cupo de limpieza.
3. Sin D2: no crear zonas ni asignar sitios; no activar Supervisor.
4. Sin D3: no decidir acceso histórico por cambio de zona.
5. Sin D4: no agregar campo de atribución.
6. Sin D7: no crear rol Auditor.
7. Sin D8/D9: no abilities operativas ni ámbito del Auditor.
8. Sin D10: no fijar límites de importación.
9. Sin D11: no transición segura de Supervisor.
10. Sin D12: no historial de sitios.
11. Sin D13: no afirmar cifrado offline.
12. Sin aprobación expresa: no iniciar ningún bloque.

---

**Fin del documento. No ejecutar nada hasta aprobación explícita.**
