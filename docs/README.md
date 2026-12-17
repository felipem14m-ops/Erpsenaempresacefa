# Documentación del módulo SGC

| Documento | Contenido |
|---|---|
| [ARQUITECTURA.md](ARQUITECTURA.md) | Qué hace cada carpeta del módulo y por qué está ahí |
| [TRAZABILIDAD.md](TRAZABILIDAD.md) | Recorrido de cada proceso: ruta → controlador → request → acción → evento → vista, y dónde queda la evidencia |
| [FRONTEND.md](FRONTEND.md) | Vistas, componentes Blade, CSS/JS y reglas de interfaz |

El código vive en `Modules/SGC` (módulo nwidart de Laravel). Los recursos estáticos están en `public/modules/sgc`.
Las pruebas `Modules/SGC/Tests/Feature/CP01…CP14` son la especificación ejecutable: cada documento cita la prueba que valida cada proceso.

```
php artisan test Modules/SGC/Tests
```
