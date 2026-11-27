# Capa Privada de Zen Cart (`custom/`)

Aquí viven tu **plantilla privada** y tus **plugins privados** fuera del repositorio público `zencart/`:
- `custom/zc_plugins/` es un repositorio privado independiente (`https://github.com/NilEsteveSerra/plugins-zencart.git`), ignorado en el `.gitignore` del repositorio plataforma (`https://github.com/NilEsteveSerra/narvin.git`).
- El resto de `custom/` (`templates/`, docs y contratos) vive en `narvin.git`.

## Estructura recomendada

1. **Plantilla y plugins encapsulados (`custom/zc_plugins/` — recomendado para Zen Cart 3.0):**
   Sigue el patrón nativo de `zencart/zc_plugins/ResponsiveClassicPlugin`:
   ```text
   custom/zc_plugins/
   ├── NarvinTheme/
   │   └── v1.0.0/
   │       ├── manifest.php
   │       └── catalog/includes/{templates,languages,modules}/
   └── NarvinManticore/
       └── v1.0.0/
           └── ...
   ```
   `zencart/zc_plugins/.gitignore` ignora `*` por defecto, así que el repo público de `zencart/` nunca rastreará tus plugins montados.

2. **Plantilla clásica opcional (`custom/templates/`):**
   Si prefieres usar `includes/templates/<mi_plantilla>/`, colócala en `custom/templates/<mi_plantilla>/` y añade `includes/templates/<mi_plantilla>/` en `zencart/.git/info/exclude` (solo local) para que Docker no deje directorios rastreados al montar el volumen en desarrollo.

## Cómo funciona en Desarrollo vs Producción

- **Desarrollo ([compose.dev.yaml](../compose.dev.yaml)):** monta cada plugin o plantilla individual bajo `zencart.volumes` para editar en vivo sin ocultar los plugins del core en `zencart/zc_plugins/`:
  ```yaml
  volumes:
    - ./zencart:/var/www/html
    - ./custom/zc_plugins/NarvinTheme:/var/www/html/zc_plugins/NarvinTheme
  ```
- **Producción ([infra/zencart/Dockerfile](../infra/zencart/Dockerfile)):** el stage `prod` copia automáticamente `custom/zc_plugins/` → `/var/www/html/zc_plugins/` y `custom/templates/` → `/var/www/html/includes/templates/` (excluyendo `.git` y `.gitkeep`) dentro de la imagen inmutable.

## Contrato de Design Tokens CSS (`--narvin-*`)

Todas las plantillas y plugins de storefront comparten los tokens canónicos `--narvin-*` documentados en [NARVIN_CSS_TOKENS.md](NARVIN_CSS_TOKENS.md). Cada plantilla mapea sus propias variables (`--cz-*`, `--bs-*`, `--primary`, `--zc-*`, etc.) en `stylesheet_narvin_tokens.css` para que los plugins sean independientes del framework CSS y de la versión de Bootstrap.

## Contratos de Notifiers de Plataforma (`NOTIFY_NARVIN_*`)

Todas las plantillas privadas y plugins de negocio deben comunicarse usando notifiers estables con prefijo `NOTIFY_NARVIN_*` en lugar de nombres atados a una plantilla concreta:

1. **`NOTIFY_NARVIN_PB_REGISTER_WIDGETS`** (`NarvinPageBuilder`):
   - Permite a cualquier plantilla o plugin registrar variantes y widgets personalizados en `WidgetRegistry`.
2. **`NOTIFY_NARVIN_SHIPPING_PROGRESS`** (todas las plantillas storefront y AJAX):
   - Desacopla la barra de progreso de envío gratis y la barra superior promocional respecto a la configuración visual de la plantilla.
   - **Por defecto (sin observer):** lee `MODULE_ORDER_TOTAL_SHIPPING_FREE_SHIPPING` (`'true'`) y `MODULE_ORDER_TOTAL_SHIPPING_FREE_SHIPPING_OVER` (`> 0`). Si no está activo, devuelve `enabled => false` y la barra no se renderiza.
   - **Parámetros recibidos por el observer (`update($class, $eventID, $context, &$progress)`):**
     - `$context`: `['cart' => ?object, 'subtotal' => float, 'template_key' => string, 'currencies' => ?object]`
     - `$progress` (por referencia): `['enabled' => bool, 'threshold' => float, 'current' => float, 'remaining' => ?float, 'remaining_formatted' => ?string, 'threshold_formatted' => ?string, 'percent' => ?int, 'qualified' => ?bool, 'message' => string, 'topbar_message' => string]`
   - Ejemplo mínimo en un plugin de envíos:
     ```php
     public function notify_narvin_shipping_progress($class, string $eventID, array $context, array &$progress): void
     {
         $progress['enabled'] = true;
         $progress['threshold'] = 75.0;
         $progress['message'] = 'Envío gratis Península a partir de 75 €';
     }
     ```
