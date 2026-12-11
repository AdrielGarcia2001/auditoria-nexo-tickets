# MATRIZ_PERMISOS.md

Matriz de permisos de los cuatro perfiles del sistema SIGO-NEXO.

## Perfiles

- **Administrador**: acceso total a todo.
- **Supervisor**: solo sus zonas y sus técnicos asignados.
- **Técnico**: solo tickets asignados, propias fotos y GPS.
- **Auditor**: solo lectura condicionada a D9 (ningún ámbito definido todavía).

## Matriz de acciones

| Acción | Administrador | Supervisor | Técnico | Auditor |
|--------|--------------|------------|---------|---------|
| Ver ticket | Todos | Origen/responsable + zona (D2/D4) | Solo asignados | Solo ámbito D9; hoy ninguno |
| Crear ticket manual | ✅ | ✅ en su zona | ❌ | ❌ |
| Importar Excel | ✅ | ✅ filas con sitio y zona propia | ❌ | ❌ |
| Editar datos | ✅ | ✅ en sus tickets | ❌ | ❌ |
| Resolver | ✅ | ✅ en sus tickets | ❌ | ❌ |
| Cerrar | ✅ | ❌ | ❌ | ❌ |
| Asignar/cambiar técnicos | ✅ | ✅ en sus tickets | ❌ | ❌ |
| Exportar Excel | ✅ Todos | ✅ solo autorizados | ❌ | ❌ |
| Gestionar sitios | ✅ | ❌ | ❌ | ❌ |
| Gestionar zonas | ✅ | ❌ | ❌ | ❌ |
| Gestionar usuarios/roles | ✅ | ❌ | ❌ | ❌ |
| Consultar GPS | ✅ Global | Solo técnicos de sus tickets | Solo propio | ❌ |
| Consultar gastos | ✅ Global | Solo sus tickets | ❌ | ❌ |
| Registrar inspección | N/A | N/A | N/A | Pendiente (D8) |
| Registrar devolución correctiva | N/A | N/A | N/A | Pendiente (D8) |
| Aprobar cierre tras inspección | ✅ por rol admin | ❌ | ❌ | Pendiente (D8) |

## Reglas transversales

- Sin `Gate::before` global.
- Admin: `true` explícito en cada ability.
- Denegación por defecto.
- Ver no implica editar/resolver/cerrar/asignar/exportar.
- Sin acción independiente "reasignar" (usar `FlujoTicketService::asignar()`).
- Auditor: no hereda permisos admin; no importa/exporta ni asigna salvo decisión expresa.

## Policies y abilities

| Policy | Abilities | Aplica a |
|--------|-----------|----------|
| TicketPolicy | viewAny, view, create, update, resolve, assign, registerConsumible, comment, uploadPhoto, close, reopen, export | tickets |
| SitioPolicy | viewAny, view, update | sitios |
| ConsumibleTicketPolicy | viewAny | consumibles_ticket |
| RegistroGpsPolicy | viewAny, create, viewUser | registros_gps, usuarios (recorrido/km) |
| UserPolicy | viewAny, create, update, alternarActivo, zonas, viewUser | usuarios |
| ArticuloInventarioPolicy | viewAny, create, createArticulo | articulos_inventario |
| ImportacionPolicy | viewAny, import, view | importaciones_excel |
