# Capa Privada de Zen Cart (`custom/`)

Aquí viven tu **plantilla privada** y tus **plugins privados** fuera del repositorio público `zencart/`, dentro del repositorio privado `Narvin/`.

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
