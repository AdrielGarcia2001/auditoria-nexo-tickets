# SIGO-NEXO — Sistema de diseño visual

Documento de referencia del rediseño integral. Todo el frontend (landing, login,
panel interno) comparte **una sola paleta, una sola tipografía, una sola clave de
tema** (`localStorage['nexo-theme']`, valores `dark`/`light`, oscuro por defecto)
y un solo set de iconos SVG de trazo.

## Paleta (tokens en `resources/css/app.css`)

| Token | Valor | Uso |
|---|---|---|
| `night-950/900/800/700/600` | `#05080f` … `#111827` | Superficies del tema oscuro |
| `brand-600/700/800/900` | `#123f8c` / `#0b2f6b` / `#08234f` / `#061a3c` | Azul institucional (logotipo, hero, paneles) |
| `cy-400` | `#22d3ee` | Acento luminoso **solo sobre fondos oscuros** (texto, iconos, bordes) |
| `cy-500` | `#0e7490` | Sólido interactivo: blanco encima = 5,0:1 (AA) |
| `cy-600/700` | `#0891b2` / `#155e75` | Hover/activo y estados presionados |
| `seal-500/600` | `#f97316` / `#ea580c` | **Solo** el sello de auditoría (motivo propietario) |

Reglas: ningún botón primario blanco-sobre-`cy-400/500` brillante (no llega a AA);
en oscuro el primario es `cy-400` con texto `night-900`. El naranja no es color de
acción en ningún lugar del producto.

## Tipografía

- Cuerpo: **Public Sans** (`--font-sans`), cargada vía Google Fonts en los layouts.
- Display: **Bricolage Grotesque** (`--font-display`, clase `font-display`) para
  títulos de landing, login y dashboard. Sin fuentes locales: fallback del sistema.

## Componentes (`app.css`, capa de componentes)

- `.btn-primary`, `.btn-secondary`, `.icon-btn` (con `:active` scale 0.97/0.94).
- `.input-field` (borde/foco AA en ambos temas).
- `.card-panel` (superficie + borde + sombra mínima; nada de `shadow-lg` con glow).
- `.kpi-link` (tarjeta enlazada: `translateY(-2px)` al hover, solo con pointer fino).
- `.eyebrow`, `.bg-blueprint`.
- Foco global `:focus-visible` AA; `prefers-reduced-motion` respetado.
- Animaciones de UI: solo `transform`/`opacity`, 160–280 ms, curvas
  `--ease-out`/`--ease-drawer` (nunca `ease-in`, nunca `transition: all`).

## Logotipo

- `public/images/sigo-nexo-mark.svg` — símbolo para fondos claros (favicon incluido).
- `public/images/sigo-nexo-mark-light.svg` — símbolo para fondos oscuros
  (navy original sobre `night-800` ≈ 1,49:1, inadmisible; variante clara ≥3:1).
- `public/images/sigo-nexo-logo.svg` / `sigo-nexo-logo-dark.svg` — versión
  completa horizontal para fondo claro/oscuro (login y pie de landing). La
  «O» final es un círculo con check: el sello dentro del nombre.
- En Blade se usan de a pares: `<img class="dark:hidden">` + `<img class="hidden dark:block">`.
- Origen: activos propios del proyecto, refinados en este rediseño (sin marcas de terceros).

## Fotografía de landing

| Archivo | Descripción | Autor | Licencia |
|---|---|---|---|
| `public/images/landing-campo.jpg` | Técnico en escalera sobre poste de fibra óptica (1280×853, recorte propio) | Domalchuk | CC BY 4.0 — https://creativecommons.org/licenses/by/4.0 |

Fuente: Wikimedia Commons, archivo
«Fiber optic network installation technician on pole.jpg»
(https://commons.wikimedia.org/wiki/File:Fiber_optic_network_installation_technician_on_pole.jpg).
Recortada y recomprimida localmente (214 KB). La atribución figura también en el pie de la landing.

## Navegación e iconos

- Un solo set SVG de trazo (`stroke=currentColor`, 24×24, 1.8) en `partials/nav`
  y chrome. Prohibido emoji como icono en navegación, títulos y botones.
- Escritorio: sidebar fijo colapsable a riel de iconos (botón al pie).
- Tablet/móvil: hamburguesa visible con etiqueta «Menú», drawer con overlay,
  cierre por Escape, click fuera, click en enlace; scroll del fondo bloqueado;
  foco administrado y `aria-expanded`/`aria-controls`.

## Voz

Rioplatense consistente (voseo): «Ingresá», «resuelve por vos». Un solo nombre
para el campo de acceso: «Correo electrónico».
