# Frontend del módulo SGC

## Vistas (`Modules/SGC/Resources/views`)

Organizadas por **módulo funcional**, igual que los controladores. Nombres en minúscula y kebab-case.

```
views/
├── layouts/      app · navbar · sidebar/{admin, resp-calidad, lider-area}
│                 partials/{estilos, scripts, scripts-comunes, alertas, paginacion}
├── components/   componentes x-sgc:: reutilizables
├── tableros/     admin · resp-calidad · lider-area · partials/
├── documentos/   index · vigentes · vista-previa · partials/ (detalle e historial por rol)
├── solicitudes/  supervision (Admin) · bandeja, evaluar (Calidad) · mis-solicitudes, detalle (Líder)
├── estructura-documental/ · versiones/ · trazabilidad/ · reportes/
├── usuarios/ · roles-permisos/ · notificaciones/
├── publico/      inicio (portada sin sesión)
└── pdf/          documento · listado-maestro · layout · reportes/
```

Reglas:
- `components/` solo guarda piezas genéricas que usan varios módulos.
- `<modulo>/partials/` guarda fragmentos que usa un solo módulo; no hay una carpeta `partials/` global.
- Si dos roles ven la misma entidad, la vista va en el módulo y su nombre dice el uso: por ejemplo, `bandeja` y `supervision`.
- Toda vista interna extiende `sgc::layouts.app`.

## Componentes Blade (en español)

| Componente | Propiedades | Slots |
|---|---|---|
| `<x-sgc::encabezado-pagina>` | `titulo`, `subtitulo`, `icono`, `volver` | `acciones`, `detalle` |
| `<x-sgc::tarjeta>` | `titulo`, `subtitulo`, `icono`, `compacta` | `acciones`, `pie` |
| `<x-sgc::grupo-indicadores>` + `<x-sgc::indicador>` | `etiqueta`, `valor`, `icono`, `tono`, `ayuda`, `url`, `activo` | — |
| `<x-sgc::modal>` | `id`, `titulo`, `subtitulo`, `icono`, `tamano`, `tono`, `formulario`, `estatico` | `pie` |
| `<x-sgc::seccion-formulario>` | `titulo`, `icono`, `ayuda` | — |
| `<x-sgc::campo>` | `etiqueta`, `nombre`, `requerido`, `ayuda`, `para` | contenido |
| `<x-sgc::barra-filtros>` | `accion`, `limpiar` | contenido |
| `<x-sgc::estado-vacio>` | `icono`, `titulo`, `texto` | acciones |
| `<x-sgc::insignia-estado>` | `estado`, `version` | — (clase `View/Components/InsigniaEstado`) |

Tonos: `verde` (vigente/aprobado), `ambar` (pendiente), `rojo` (rechazado/obsoleto), `azul` (totales), `gris` (neutro).

## CSS y JS (`public/modules/sgc`)

```
css/base/        paleta heredada y ajustes de AdminLTE
css/core/        tokens.css (variables --ds-*), typography.css, utilities.css (clases ds-*)
css/components/  buttons, forms, filters, layout, tables, modals, notifications
css/effects/     motion, skeleton
css/pages/       dashboard, welcome
js/core/fluid.js       navegación sin recarga; emite sgc:carga-inicio / sgc:carga-fin
js/ui/skeleton.js      skeleton, shimmer, botón "guardando" e interfaz optimista al eliminar
js/ui/autofiltro.js    los filtros GET consultan solos (excluir con data-no-autofiltro)
js/ui/motion.js        scroll suave, revelados, contadores, efecto de onda
```

Solo se cargan desde `layouts/partials/estilos.blade.php` y `layouts/partials/scripts.blade.php`; el orden de esas
listas define la cascada. `CP13ArquitecturaFrontendTest` falla si una vista enlaza CSS/JS por fuera de ellos.

## Reglas de interfaz

- **Botones:**
  - `btn-sgc-primary`: acción principal.
  - `btn-sgc-navy`: acción secundaria.
  - `btn-outline-secondary`: cancelar o volver.
  - `btn-danger`: solo para eliminar.
- **Tipografía:** usa la escala `ds-fs-2xs` … `ds-fs-2xl`. No se escribe `font-size` en línea.
- **Alturas:** campos, selects y botones miden 40 px; la variante `-sm` mide 32 px.
- **Estilos en línea:** no se usa `style=""` con valores fijos. Solo se permite para valores dinámicos.
- **Formularios:**
  - Cada campo lleva una etiqueta `.form-label` asociada con `for`.
  - Los campos obligatorios se marcan con `.is-required`.
  - Los errores se muestran con `.is-invalid` + `.invalid-feedback`.
- **Accesibilidad:**
  - Los botones que solo tienen ícono llevan `aria-label`.
  - Las animaciones respetan `prefers-reduced-motion`.
