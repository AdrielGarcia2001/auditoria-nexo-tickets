# SIGO-NEXO — Contexto completo

> Reconstruido desde `nuevocontexto.json` (sesión exportada `ses_d93d07345ffemItrqWIGCTA5eR`,
> 1332 mensajes, ~26 MB, 73 pedidos de usuario), que a su vez contenía la sesión original
> `ses_e866d2e98ffer2b8RBuuL8gfSx` ("Auditoría tickets Laravel con geolocalización").
> **Verificado contra este repo el 14/12/2026.** Donde el JSON y el repo no coinciden, manda el repo
> y queda señalado en la sección 8.

## 1. Qué es el proyecto

**SIGO-NEXO** — Sistema de auditoría de tickets y control de cuadrillas técnicas, pensado como
**Trabajo Final Integrador (TIF)**. Nace de un Excel real que es la guía obligatoria:
`Accesos a la APP Mi Acceso Limpieza y Mantenimiento Formosa Abril.xlsx`
(hojas tipo `MANT CORRECTIVO 2022`, etc.). Todo el modelo de tickets replica columnas de ese Excel.

Funciones centrales: tickets preventivos/correctivos, geolocalización de técnicos en tiempo real,
subida de fotos antes/después a Google Drive por carpeta de ticket, alertas de vencimiento SLA/contratos,
km recorridos, trabajo de campo desde el celular (PWA, uso sin internet en la medida de lo posible).

Flujo de negocio: el **supervisor** asigna/resuelve y marca la documentación; el **administrador** cierra
el caso (solo con documentación completa). El técnico sube fotos del lugar.

## 2. Stack (respetar, no cambiar)

- Laravel 13, PHP 8.4, Livewire 4, Alpine.js, Tailwind CSS 4 (Blade + Livewire; nada de SPA nueva)
- PostgreSQL + PostGIS (confirmado en producción local; en tests se usa SQLite en memoria)
- Vite 7 con **pnpm 11.8** (`package.json` → `pnpm run build`; con npm falla por `rollup` no encontrado)
- Laravel Reverb (websockets) + Echo/pusher-js, Leaflet para el mapa, Chart.js
- Google Drive API para fotos por ticket; OpenSpout para importar/exportar Excel
- Correo transaccional: **SMTP Brevo** (`smtp-relay.brevo.com:587`, TLS) vía Mail nativo, sin SDK
- Entornos: XAMPP/Herd en local (Windows), y **VPS propio Debian 13 Trixie + Nginx** en producción:
  `https://sigonexo.sytes.net` (PHP 8.4 FPM, `/etc/php/8.4/fpm/php.ini`)
- Base local de trabajo: `auditoria_tickets` — **no migrar sin respaldo y sin `--path` selectivo**

## 3. Roles y permisos

| Rol | Alcance |
|---|---|
| Administrador | Todo: usuarios, tickets, sitios, cierre. Global, sin filtro provincial. |
| Supervisor | Tickets de su ámbito territorial, asigna técnicos, marca documentación PENDIENTE/COMPLETA, resuelve. |
| Técnico de cuadrilla (`users.area='mantenimiento'`) | Solo tickets asignados; sube fotos (antes/después), check-in GPS, insumos. Viaja al interior. |
| Técnico de limpieza (`users.area='limpieza'`) | Sitios fijos asignados; puede cubrir ocasionalmente otros. |
| Auditor | Solo lectura + auditorías inmutables; no sube fotos ni gestiona usuarios. |

Decisiones de nombre (definitivas): visible **"Técnico de cuadrilla"**, interno `area='mantenimiento'`
(el valor guardado no cambia). Limpieza queda igual. No crear rol nuevo por esto.

Permisos admin sobre fotos/tickets: se corrigió en esta cadena — `TicketPolicy::uploadPhoto()` y
`TicketFotoPolicy::deletePhoto()` aceptan admin, botón "Nuevo ticket" visible para admin+supervisor,
sección de subida visible para técnico/admin. Test: `AdminPermisosFotosYTicketsTest`.

## 4. Módulos construidos (en este repo, HEAD `79a038d`)

- Tickets: alta/edición por formulario y por **importación Excel multilhoja** (`hojasSeleccionadas`,
  toggle de hojas, preview, importar todas a la vez; commit `32385fc`). Flujo nuevo → resuelto → cerrado;
  historial, comentarios, asignaciones (hasta 2 técnicos), insumos/consumibles con stock.
- Documentación fotográfica B3: fotos con ubicación, estados Drive, subida real de contenido a Drive.
- GPS: registro de posiciones, check-in, alcance por rol, mapa Leaflet, Reverb/Echo.
- Notificaciones, alertas SLA, dashboard con contadores.
- Sitios, clientes, artículos/inventario, gastos.
- Seguridad (bloques C10–C16): policies/gates, cookie segura en producción, tokenPreview del importador,
  seeder sin bloque destructivo, documentación en `docs/seguridad/`.
- PWA para celular.

Commits recientes: `79a038d` frontend/notificaciones/modo oscuro-claro · `32385fc` Excel multilhoja ·
`18f619d` · `46364f4` docs seguridad C16.

## 5. Ciclo de vida de cuentas, invitaciones y recuperación (Etapas 1 → 2C.1)

Diseñado en fases solo-lectura **0.1 → 0.5** (Brevo, tabla `invitaciones`, estados de cuenta, baja vs
desactivación vs eliminación física restringida) y luego implementado por etapas:

- **Etapa 1 — ciclo de vida:** `estado_cuenta` (`pendiente|activa|desactivada_temporal|baja_definitiva`)
  compatible con `activo`, campos `desactivado_por/_en`, `motivo_desactivacion`, tabla
  `auditorias_usuarios`, `UsuarioEstadoService`. Migraciones `2026_12_12_000001/000002/000003`.
  Una invitación **nunca** reactiva una cuenta desactivada/dada de baja. Baja ≠ borrado físico:
  se conserva todo el historial (tickets, fotos, auditorías).
- **Etapa 2A/2A.1 — invitaciones:** admin crea usuario pendiente (contraseña aleatoria hasheada, nunca
  conocida por el admin), token seguro de un solo uso guardado como hash SHA-256, comparación con
  `hash_equals()`, índice parcial PostgreSQL de una sola invitación vigente por email, reenvío/revocación.
  El envío encolado no se marca "enviada" hasta que el transporte acepta.
- **Etapa 2B/2B.1/2B.2 — recuperación:** implementación propia con tokens hasheados en
  `password_reset_tokens` (60 min, un solo uso, `lockForUpdate`). Solo cuentas `activa`.
  Al restablecer se invalidan sesiones previas — funciona **solo con driver `database`**
  (`SESSION_CONNECTION` si está definida). Migración duplicada de `password_reset_tokens` eliminada.
- **Etapa 2C.1 — correo/colas:** envíos síncronos conservados por seguridad (no encolar y marcar enviado
  antes de tiempo); sin exponer tokens/credenciales en logs; `Mail::fake()` en tests.
- **Brevo local:** variables SMTP en `.env` (nunca en código ni en el chat; la clave anterior fue revocada,
  usar una nueva). `.env.example` sin valores reales. Sin commits/push de credenciales.

Sobre esta cadena, la migración `000001` tuvo que ejecutarse en la base local para recuperar el acceso
de `admin@nexo.com` (antes: login rebotaba con "Tu sesión fue finalizada" porque `estado_cuenta` no existía).

## 6. Frontend (últimos trabajos dentro del HEAD)

Rediseño integral Blade+Livewire+Alpine: landing, login recuperado (contraste/labels/botón),
dashboard sin cards duplicadas de "SLA vencido" ("Tickets Nuevos"), menú hamburguesa, modo claro/oscuro,
campana de notificaciones, sidebar/buscador, logo SIGO-NEXO en landing/navbar/crear-usuario.
Hubo un error `Undefined constant "count"` en `layouts/app.blade.php:120` al entrar al dashboard, corregido
en el rediseño. Informe de usabilidad del TIF: `docs/informe-usabilidad-sigo-nexo.md` (+ PDF, sin trackear).

## 7. Problemas de entorno ya diagnosticados (no son bugs de la app)

- `stream_get_meta_data(): Argument #1 ($stream) must be of type resource, false given` en subida de
  fotos/Excel (Livewire `TemporaryUploadedFile`): `tmpfile()` devuelve `false` porque PHP no tiene
  directorio temporal válido/escribible. En el VPS: editar el `php.ini` de **FPM** (no el de CLI),
  `upload_tmp_dir = /var/www/tmp` y `session.save_path = /var/www/tmp` (sin prefijo `N;`),
  `www-data`, 770, reiniciar php8.4-fpm. En Herd local: el `php.ini` propio de Herd.
- `foreach(): int given` en `/importar` del VPS: colisión de variable `$filas` en Blade
  (bucle de hojas vs propiedad de preview). Corregido renombrando la variable del bucle.
- `npm run build` falla (`rollup` no encontrado): usar **`pnpm run build`**.

## 8. ⚠️ Estado real hoy vs. lo que dice el JSON (leer antes de seguir)

Verificado en este checkout (`main`, `79a038d`, limpio salvo `docs/informe-usabilidad-*` sin trackear):

**Sí está:** admin crea tickets y sube/borra fotos · importación Excel multilhoja · Etapas 1, 2A, 2B,
2C.1 (servicios, migraciones 000001–000003, tests `CicloVidaCuentasTest`, `InvitacionesTest`,
`RecuperacionTest`) · rediseño frontend y notificaciones/modo oscuro · "Técnico de cuadrilla" visible.

**Está en el JSON como hecho, pero NO está en este repo** (no hay `config/nexo.php`, `scopePorRol`
sigue filtrando por zona del sitio, "GRUPO PLANIFICADOR" sigue en el detalle, "Datos adicionales"
sigue completo, la vista de Zonas sigue existiendo):

1. Eliminar Zonas + restringir alta de Sitios + corrección de carga temporal Livewire. (U1081)
2. Limpiar "Datos adicionales (opcionales)": dejar solo MDA, Calle, Comentarios — y que `resolver()`
   estampe `lo_resolvio`/`fecha_resolucion`. (U1140/U1192/U1206)
3. Visibilidad del Supervisor por provincia (no por zona), sin excepción `importado_por`,
   con guard de importación/exportación por provincia. (U1227/U1256)
4. Provincia operativa única **Formosa (A36)** centralizada en `config/nexo.php`. (U1284)
5. Tablero de despacho GPS en `/mapa`. (U1307 — ver sección 9)

O esos cambios quedaron en otra PC/copia sin commitear, o hay que rehacerlos. Los informes del JSON
detallan archivo por archivo qué se hizo; los tests que allí se citan (228→234) **no** corresponden a
este checkout. El resumen viejo dentro del JSON ("lo anteúltimo fue el script `read.js` del Excel")
solo leyó las primeras ~1000 líneas del archivo anterior: no es confiable como estado final.

> **Actualización (misma sesión, 14/12/2026):** el HEAD avanzó a `922004e` ("vistas blades,
> interfaz visual mejorada"), que sí incorporó A36/supervisor por provincia/limpieza de formularios
> (secciones 8.2–8.4), pero **no** el tablero del mapa. El tablero (8.5) se rehízo sobre ese HEAD:
> endpoint `GET /gps/tablero`, vista `/mapa` de tres paneles + vista de campo para el técnico,
> auditor solo lectura con canal `mapa.vivo.auditor`, dedupe de posiciones y fallback de km sin
> PostGIS. Suite completa: **244 tests, 836 assertions, OK**; `pnpm run build` OK.
> Queda **sin commitear** a propósito (ver `git status`).

## 9. Lo último que íbamos a hacer

**Tablero de despacho con seguimiento GPS en tiempo real** (último pedido del JSON, U1307):
transformar `/mapa` en un tablero profesional de despacho — vista de campo para el técnico y tablero
de tres paneles para admin/supervisor/auditor, con Reverb (dedupe por timestamp) y polling de respaldo.

Avance registrado cuando la sesión quedó en `failed` (sin informe final):
auditoría OK de la base existente (evento privado, canales por rol, Echo, persistencia antes de emitir,
cola offline; Reverb corriendo en 8080) → policy de auditor solo lectura → `capturado_at` con dedupe →
endpoint de datos del tablero → vista `/mapa` reescrita → corrección de typo JS e `integrity` SRI →
5 tests del endpoint en verde → fallback de km sin PostGIS para SQLite. **Quedó pendiente la
verificación visual** (admin 912px, supervisor 390px, estado de conexión Reverb) y el informe final.

Como ningún commit lo contiene, hoy hay que decidir: retomar el tablero desde cero sobre el estado
actual de `/mapa`, o recuperar el diff de la otra copia si existe.

## 10. Reglas de trabajo acordadas (para todas las sesiones)

1. **Anti-bucle de herramientas:** máximo 2 intentos por estrategia; cada reintento con un cambio real
   basado en el error; si `write`/`edit` falla, releer el archivo y diagnosticar antes de insistir;
   si no hay solución segura, detenerse e informar (archivo, error exacto, qué se intentó, qué falta).
2. Preservar siempre los cambios locales: no restaurar/limpiar/sobrescribir trabajo previo sin revisar.
3. Nada de migraciones destructivas ni sobre `auditoria_tickets` sin respaldo verificado fuera del
   proyecto y ejecución selectiva con `--path`. Nunca `fresh`/`refresh`/`reset`/`seed` sin autorización.
4. No enviar correos reales ni tocar `.env`/credenciales sin autorización explícita; nunca credenciales
   en código, commits, logs ni en el chat.
5. Tareas "solo frontend/lectura": no tocar backend, rutas, middleware ni DB. Y viceversa, ceñirse al alcance.
6. Una tarea solo se declara terminada con archivos verificados + pruebas ejecutadas + resultados reales
   (TDD cuando aplique). No inventar resultados de tests.
7. Respetar el stack: Blade + Livewire + Alpine + Tailwind; build siempre con `pnpm run build`.
8. Para cambios en el VPS: pasar solo los archivos tocados (para subir por MobaXterm), no todo el proyecto.
