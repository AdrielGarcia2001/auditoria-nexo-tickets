# Informe de Usabilidad — SIGO-NEXO

**Sistema:** SIGO-NEXO · Auditoría de Tickets y Control de Cuadrillas Técnicas
**Tipo de documento:** Prueba de usabilidad mediante tareas (TIF)
**Estado:** Protocolo listo para ejecutar + hallazgos de la revisión técnica ya realizada.
La sección «Resultados de las pruebas con usuarios» deberá completarse con los datos
observados al ejecutar la prueba con los participantes (ver §5). No se consignan
resultados simulados como reales.

---

## 1. Introducción

Un sistema puede funcionar correctamente desde el punto de vista técnico y, aun así,
resultar difícil de utilizar para sus usuarios finales. Este informe evalúa la
dimensión de uso de SIGO-NEXO: si las personas a las que está destinado pueden
utilizarlo de manera comprensible, intuitiva, eficiente y satisfactoria.

SIGO-NEXO es un sistema web de gestión y auditoría de tickets de campo, utilizado
por cuatro roles con tareas diferenciadas:

- **Administrador:** importa el Excel de tickets, crea y cierra tickets, gestiona
  usuarios e invitaciones, define contratos SLA y supervisa el panel de control.
- **Supervisor:** trabaja con los tickets de su provincia/zona, asigna técnicos y
  marca la documentación fotográfica como PENDIENTE o COMPLETA.
- **Técnico de cuadrilla:** ejecuta tareas en campo (check-in GPS, fotografías con
  ubicación, registro de materiales) sobre los tickets que le fueron asignados.
- **Auditor:** consulta tickets, fotografías e historial y registra auditorías
  inmutables con observaciones, sin modificar tickets ni gestionar usuarios.

## 2. Objetivos de la evaluación

- Evaluar la facilidad de uso del sistema.
- Verificar si los usuarios pueden completar las principales tareas de su rol.
- Identificar dificultades, errores y obstáculos de interacción.
- Analizar la percepción de los usuarios respecto de la interfaz.
- Proponer mejoras a partir de los resultados obtenidos.

## 3. Metodología

- **Tipo de evaluación:** prueba de usabilidad mediante tareas, sin guía del equipo
  durante la ejecución (solo se lee la consigna).
- **Cantidad de participantes:** 4 (rango recomendado por el modelo: 3 a 5).
- **Modalidad:** presencial o remota, con pantalla compartida y observación del
  moderador, que no interviene salvo que el participante se bloquee por completo.
- **Dispositivos:** computadora de escritorio/notebook y, para el perfil técnico,
  un teléfono celular (uso en campo).
- **Instrumentos de registro:** planilla de observación (sección 6), cronómetro por
  tarea y cuestionario de satisfacción final (sección 8).
- **Criterio de tarea completada:** el participante alcanza el objetivo sin ayuda.
  Si requiere orientación del moderador, se registra como «completada con ayuda» o
  «no completada», según el caso.
- **Entorno de prueba:** servidor local de desarrollo con datos de prueba
  (usuarios por rol creados para la evaluación). No se utilizan datos productivos.

### Perfil de los participantes

Describir de manera anónima a las personas que participarán. Se propone convocar
un representante por rol:

| Participante | Perfil | Experiencia tecnológica |
|---|---|---|
| P1 | Técnico de cuadrilla (usuario destinatario) | Básica |
| P2 | Supervisor (usuario destinatario) | Intermedia |
| P3 | Administrador (usuario destinatario) | Intermedia |
| P4 | Auditor / personal de control (usuario destinatario) | Básica |

No se consignan nombres completos ni datos personales.

## 4. Tareas propuestas

Las tareas se adaptan a las funcionalidades efectivamente implementadas, una por
rol más un núcleo común. Cada participante realiza el núcleo común más la tarea
propia de su rol.

| N.º | Consigna para el usuario | Qué se evalúa |
|---|---|---|
| 1 | Ingrese al sistema con el usuario indicado y cambie el tema de claro a oscuro (o viceversa). Verifique que el cambio se mantiene al recargar la página. | Acceso, persistencia del tema, claridad del selector. |
| 2 | Encuentre el ticket asignado con el número de orden indicado, utilizando la búsqueda o los filtros. | Navegación, búsqueda y filtros. |
| 3 | Identifique en el detalle del ticket: estado, prioridad, vencimiento de SLA y técnicos asignados. | Claridad de la información. |
| 4 | Abra la campana de notificaciones, observe cuántas hay sin leer y vuelva al panel. | Comprensibilidad del indicador y del dropdown. |
| 5 | Según su rol: **Técnico** — abra su ticket asignado e identifique dónde se cargan las fotografías de evidencia. **Supervisor** — marque la documentación fotográfica como COMPLETA (o devuélvala a PENDIENTE). **Administrador** — cree un usuario nuevo e identifique cómo se envía su invitación. **Auditor** — registre una auditoría con observaciones sobre un ticket. | Ejecución de la tarea central del rol. |
| 6 | Desde el menú lateral, navegue hasta «Mi perfil» sin usar el botón de retroceso del navegador. | Navegación y orientación (menú / hamburguesa en móvil). |

## 5. Resultados de las pruebas

> **Pendiente de ejecución con usuarios reales.** Al realizar la prueba, completar
> una fila por participante y tarea. La primera fila se incluye únicamente como
> ejemplo de formato (no corresponde a un resultado real).

| Participante | Tarea | ¿Completó? | Tiempo | Dificultades / observaciones |
|---|---|---|---|---|
| P1 | *Ejemplo: Buscar ticket asignado* | *Sí (ejemplo)* | *45 s (ejemplo)* | *Ninguna (ejemplo)* |
| P1 | 1. Ingresar y cambiar tema | | | |
| P1 | 2. Encontrar ticket | | | |
| P1 | 3. Identificar estado/SLA/técnicos | | | |
| P1 | 4. Campana de notificaciones | | | |
| P1 | 5. Rol técnico: evidencia fotográfica | | | |
| P1 | 6. Navegar a Mi perfil | | | |
| P2–P4 | *(mismo esquema)* | | | |

### Indicadores a calcular

- **Tasa de éxito:** (tareas completadas / tareas realizadas) × 100 =
- **Tiempo promedio por tarea:** Σtᵢ / n =
- **Tareas completadas con ayuda:** cantidad =
- **Promedio del cuestionario de satisfacción (1 a 5):** =

*(Ejemplo de interpretación —no aplicable a SIGO-NEXO—: 26 de 30 tareas
completadas equivalen a una tasa de éxito del 86,67 %.)*

## 6. Planilla de registro (instrumento)

Para cada participante y tarea, el observador completa:

| Campo | Qué registrar |
|---|---|
| ¿Completó? | Sí / Con ayuda / No |
| Tiempo | Segundos desde la consigna hasta la finalización |
| Dificultades | Confusiones, errores, clics en falso, dudas verbales |
| Ayuda requerida | Qué se le indicó, si fue necesario |

## 7. Hallazgos de la revisión técnica previa (resultados reales observados)

Durante el desarrollo y las pruebas de verificación del sistema se realizaron
recorridos completos de las interfaces con usuarios de prueba de cada rol
(administrador, supervisor y técnico), en modo claro y oscuro. Esa revisión, más
las pruebas automatizadas (222 tests, 688 aserciones, todas aprobadas), permitió
detectar problemas de usabilidad reales, ya corregidos o registrados:

| # | Problema encontrado | Impacto en el usuario | Prioridad | Medida adoptada | Estado |
|---|---|---|---|---|---|
| 1 | Pantalla de ingreso con fondo blanco y textos/inputs invisibles | Imposible iniciar sesión; el usuario no distinguía campos ni botón | Alta | Formulario reescrito con contraste verificado (etiquetas, inputs, botón "Iniciar sesión") | Corregido y verificado |
| 2 | Dashboard con error 500 (`Undefined constant "count"`) por conflicto Blade/Alpine en el contador de notificaciones | El panel principal no cargaba tras autenticarse | Alta | Contador migrado a renderizado de servidor (`x-text` correcto) | Corregido y verificado |
| 3 | CSS compilado desactualizado (clases del tema inexistentes en producción) | Vistas blancas con textos lavados en todo el sistema | Alta | Recompilación de assets (`npm run build`) | Corregido |
| 4 | Modo claro/oscuro no aplicado (tema forzado a oscuro, sin persistencia) | Preferencia del usuario ignorada; destellos al cambiar de página | Alta | Script de tema previo al renderizado, persistencia en navegador, variantes claro/oscuro en las 30 vistas | Corregido y verificado en navegador |
| 5 | Campana de notificaciones decorativa (lista Alpine sin datos, sin acción "marcar todas") | El usuario no podía ver ni gestionar sus notificaciones reales | Alta | Dropdown renderizado del servidor con notificaciones reales, enlace al ticket, marcado individual y total | Corregido; verificado con estado vacío real y endpoints (la BD local no tenía notificaciones: ver §10) |
| 6 | Menú lateral colapsado a solo íconos y etiqueta duplicada; botón hamburguesa desconectado del panel | Navegación confusa, especialmente en móvil/tablet | Media | Sidebar responsive con estado único, fila icono+etiqueta, sin duplicados | Corregido |
| 7 | Buscador del encabezado sin implementación (JS inexistente) | La búsqueda prometida no hacía nada | Media | Formulario GET real hacia el listado de tickets (`?busqueda=`) | Corregido |
| 8 | Perfil de administrador con error 500 al mostrar el token de Google Drive | El administrador no podía abrir su perfil | Media | La vista ya no desencripta el token: solo verifica su presencia | Corregido (el servicio de Drive requiere reconectar la cuenta, ver §10) |
| 9 | Migraciones de ciclo de vida de cuentas pendientes (000001–000003) | Sesiones finalizadas al ingresar; invitaciones y auditoría de cuentas inoperantes en la BD real | Alta | Respaldos verificados y ejecución controlada de las tres migraciones | Corregido |
| 10 | Mensaje "Tu sesión fue finalizada" al ingresar con credenciales válidas | El usuario creía que su contraseña era incorrecta | Alta | Causa raíz eliminada (migración 000001); el mensaje solo aparece ante sesiones realmente invalidadas | Corregido |

Aspectos que funcionan adecuadamente (verificados): ingreso por rol con redirección
al panel, listado de tickets con filtros y búsqueda, detalle de ticket con evidencia
fotográfica, importación de Excel, panel de control, alertas SLA, mapa con GPS,
gestión de usuarios e invitaciones, y la suite automatizada completa en verde.

## 8. Cuestionario de satisfacción

Al finalizar, cada participante valora de 1 (muy malo) a 5 (muy bueno):

1. Facilidad para completar las tareas sin ayuda.
2. Claridad de etiquetas, botones y mensajes.
3. Facilidad para encontrar información (tickets, estados, SLA).
4. Utilidad de los filtros y la búsqueda.
5. Comodidad visual (tema claro/oscuro, legibilidad en su dispositivo).
6. Confianza al usar las funciones propias de su rol.
7. Satisfacción general con el sistema.
8. ¿Qué fue lo más difícil o confuso? (respuesta abierta)
9. ¿Qué mejorarías primero? (respuesta abierta)

## 9. Problemas detectados y propuestas de mejora

| Problema | Prioridad | Propuesta |
|---|---|---|
| Pendiente: ejecutar la prueba con los 4 perfiles reales y obtener la tasa de éxito medida | Alta | Convocar a P1–P4, aplicar las tareas del §4 y completar §5 con datos observados |
| Sin notificaciones reales en el entorno local al momento de la revisión | Media | Generarlas por el flujo real (auditoría con observaciones de un auditor) durante la prueba del rol auditor/supervisor |
| Errores de consola por Reverb no iniciado (tiempo real del mapa) | Media | Levantar el servidor de broadcasting junto al web; si no está disponible, el mapa ya degrada a modo sin tiempo real |
| Token de Google Drive del administrador encriptado con otra clave | Media | Reconectar la cuenta desde Mi perfil (el nuevo token se cifra con la clave vigente) |
| Campos históricos MDA y Grupo Planificador aún visibles en formularios/detalle | Baja | Confirmar la decisión funcional: si fueron retirados, ocultarlos de formularios conservando los datos históricos |

## 10. Limitaciones de la prueba

- La presente versión del informe registra el protocolo completo y los hallazgos de
  la revisión técnica/de desarrollo; los resultados cuantitativos con usuarios
  reales (§5 y §8) se completarán al ejecutar la prueba con los participantes
  convocados. No se anticipan valores.
- No existe una cuenta con rol Auditor en la base local de pruebas; esas vistas se
  verificaron mediante pruebas automatizadas.
- La prueba se realiza en entorno local de desarrollo, no en el entorno productivo.

## 11. Conclusiones

La revisión técnica demostró que los problemas de usabilidad más graves del sistema
eran de presentación y navegación —contraste, tema, campana de notificaciones,
menú lateral y errores de renderizado— y no de lógica de negocio: las reglas por
rol se mantuvieron intactas en todo momento. Corregidos esos puntos y con la suite
automatizada en verde (222 tests), el sistema quedó en condiciones de ser evaluado
por usuarios reales. El paso siguiente es ejecutar la prueba de usabilidad con un
representante de cada rol (técnico de cuadrilla, supervisor, administrador y
auditor), completar la planilla de registro y el cuestionario, y cerrar los
indicadores de tasa de éxito, tiempo promedio y satisfacción con datos observados.

### Anexos sugeridos para la entrega final

- Capturas de login, dashboard (claro/oscuro) y listado de tickets.
- Planillas completas firmadas por el observador.
- Respuestas del cuestionario (anonimizadas).
