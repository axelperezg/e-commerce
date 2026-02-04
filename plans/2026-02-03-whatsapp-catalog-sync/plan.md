# Sincronización de Productos con Catálogo WhatsApp

> **IMPORTANTE:** A medida que completes cada tarea, actualiza este archivo marcando las casillas [x] para seguimiento de progreso en tiempo real.

## Descripción General

Implementar sincronización automática de productos entre Laravel y el catálogo de WhatsApp Cloud API usando **Saloon** (API integration framework). Cuando se cree, actualice o elimine un producto en la base de datos, debe reflejarse automáticamente en el catálogo de WhatsApp.

## Arquitectura con Saloon

```
┌─────────────────┐     Eventos Eloquent     ┌──────────────────┐
│  Model Product  │ ─────────────────────────>│     Observer     │
└─────────────────┘  (created/updated/deleted) └────────┬─────────┘
                                                       │
                                                       ▼
                                              ┌──────────────────┐
                                              │ WhatsAppService  │
                                              │   (Orchestration)│
                                              └────────┬─────────┘
                                                       │
                                                       ▼
                                              ┌──────────────────┐
                                              │WhatsAppConnector │
                                              │  (Saloon Conn.)  │
                                              └────────┬─────────┘
                                                       │
                              ┌────────────────────────┼────────────────────────┐
                              │                        │                        │
                              ▼                        ▼                        ▼
                    ┌──────────────────┐    ┌──────────────────┐    ┌──────────────────┐
                    │CreateProductReq. │    │UpdateProductReq. │    │DeleteProductReq. │
                    │  (Saloon Req.)   │    │  (Saloon Req.)   │    │  (Saloon Req.)   │
                    └────────┬─────────┘    └────────┬─────────┘    └────────┬─────────┘
                             │                       │                       │
                             └───────────────────────┼───────────────────────┘
                                                     │
                                                     ▼
                                            ┌──────────────────┐
                                            │   Meta Graph API │
                                            │  (Catálogo WABA) │
                                            └──────────────────┘
```

---

## Fase 1: Instalación de Saloon

### 1.1 Instalar Paquete
- [ ] Ejecutar `composer require saloonphp/laravel-plugin`
- [ ] Publicar configuración (si es necesaria)

### 1.2 Estructura de Directorios
- [ ] Crear directorio `app/Http/Integrations/WhatsApp/`
- [ ] Crear subdirectorios: `Connectors/`, `Requests/`

---

## Fase 2: Conector de Saloon

### 2.1 Crear WhatsAppConnector
- [ ] Crear `app/Http/Integrations/WhatsApp/WhatsAppConnector.php`
- [ ] Extender `Saloon\Http\Connector`
- [ ] Implementar `resolveBaseUrl()`: `https://graph.facebook.com/v23.0/`
- [ ] Implementar `defaultHeaders()` con `Accept: application/json`
- [ ] Implementar autenticación con token dinámico (vía constructor o config)

```php
// Ejemplo de implementación
class WhatsAppConnector extends Connector
{
    public function __construct(private readonly string $accessToken) {}
    
    public function resolveBaseUrl(): string
    {
        return 'https://graph.facebook.com/v23.0/';
    }
    
    protected function defaultAuth(): TokenAuthenticator
    {
        return new TokenAuthenticator($this->accessToken);
    }
}
```

---

## Fase 3: Requests de Saloon

### 3.1 Crear Producto
- [ ] Crear `app/Http/Integrations/WhatsApp/Requests/CreateProductRequest.php`
- [ ] Extender `Request` e implementar `HasBody`
- [ ] Usar trait `HasJsonBody`
- [ ] Método: `POST`
- [ ] Resolver endpoint: `{catalog_id}/products`
- [ ] Constructor con datos del producto
- [ ] Implementar `defaultBody()` con campos: `retailer_id`, `name`, `description`, `price`, `currency`, `availability`, `condition`, `image_url`, `url`

### 3.2 Actualizar Producto
- [ ] Crear `app/Http/Integrations/WhatsApp/Requests/UpdateProductRequest.php`
- [ ] Extender `Request` e implementar `HasBody`
- [ ] Usar trait `HasJsonBody`
- [ ] Método: `POST` (Meta usa POST para updates)
- [ ] Resolver endpoint: `{whatsapp_product_id}`
- [ ] Constructor con `whatsapp_product_id` y datos a actualizar
- [ ] Implementar `defaultBody()` con campos modificables

### 3.3 Eliminar Producto
- [ ] Crear `app/Http/Integrations/WhatsApp/Requests/DeleteProductRequest.php`
- [ ] Extender `Request`
- [ ] Método: `DELETE`
- [ ] Resolver endpoint: `{whatsapp_product_id}`
- [ ] Constructor con `whatsapp_product_id`

### 3.4 Obtener Producto (Opcional)
- [ ] Crear `app/Http/Integrations/WhatsApp/Requests/GetProductRequest.php`
- [ ] Extender `Request`
- [ ] Método: `GET`
- [ ] Resolver endpoint: `{whatsapp_product_id}`
- [ ] Soporte para query params `fields`

### 3.5 Listar Productos (Opcional)
- [ ] Crear `app/Http/Integrations/WhatsApp/Requests/ListProductsRequest.php`
- [ ] Extender `Request`
- [ ] Método: `GET`
- [ ] Resolver endpoint: `{catalog_id}/products`
- [ ] Soporte para paginación

---

## Fase 4: Service Layer

### 4.1 Crear WhatsAppCatalogService
- [ ] Crear `app/Services/WhatsAppCatalogService.php`
- [ ] Inyectar dependencias: `Company` (para credenciales)
- [ ] Implementar método `createProduct(Product $product): array`
  - [ ] Crear connector con `access_token` de company
  - [ ] Preparar datos (precio en centavos)
  - [ ] Enviar `CreateProductRequest`
  - [ ] Retornar `id` del producto creado
- [ ] Implementar método `updateProduct(string $productId, Product $product): array`
  - [ ] Crear connector con `access_token`
  - [ ] Enviar `UpdateProductRequest`
  - [ ] Manejar respuesta
- [ ] Implementar método `deleteProduct(string $productId): bool`
  - [ ] Crear connector con `access_token`
  - [ ] Enviar `DeleteProductRequest`
  - [ ] Retornar éxito/fracaso
- [ ] Implementar método `getProduct(string $productId): array`
- [ ] Implementar manejo de excepciones Saloon
- [ ] Agregar logging de requests/responses

### 4.2 Manejo de Errores
- [ ] Crear excepción personalizada `WhatsAppApiException`
- [ ] Capturar errores de Saloon y transformar a mensajes amigables
- [ ] Manejar códigos de error específicos de Meta

---

## Fase 5: Modelo y Base de Datos

### 5.1 Actualizar Modelo Product
- [ ] Agregar campo `whatsapp_product_id` (nullable string, index)
- [ ] Agregar campo `last_synced_at` (nullable timestamp)
- [ ] Agregar campo `sync_status` (enum: `pending`, `synced`, `failed`)
- [ ] Agregar campo `sync_error_message` (nullable text)
- [ ] Verificar/Agregar relación `company(): BelongsTo`

### 5.2 Crear Migración
- [ ] Crear migración para agregar columnas a tabla `products`
- [ ] Agregar índice en `whatsapp_product_id`
- [ ] Ejecutar migración

### 5.3 Actualizar Factory
- [ ] Actualizar `ProductFactory` con nuevos campos opcionales (defaults a null)

---

## Fase 6: Observer y Eventos

### 6.1 Crear ProductObserver
- [ ] Crear `app/Observers/ProductObserver.php`
- [ ] Implementar método `created(Product $product)`
  - [ ] Validar que el producto tenga company con credenciales WhatsApp
  - [ ] Establecer `sync_status = 'pending'`
  - [ ] Llamar a `WhatsAppCatalogService::createProduct()`
  - [ ] Guardar `whatsapp_product_id` y `sync_status = 'synced'`
  - [ ] Actualizar `last_synced_at`
  - [ ] En caso de error: `sync_status = 'failed'` + `sync_error_message`
- [ ] Implementar método `updated(Product $product)`
  - [ ] Detectar cambios relevantes (nombre, descripción, precio, imagen, etc.)
  - [ ] Si tiene `whatsapp_product_id`, llamar a `updateProduct()`
  - [ ] Actualizar timestamps de sincronización
- [ ] Implementar método `deleted(Product $product)`
  - [ ] Si tiene `whatsapp_product_id`, llamar a `deleteProduct()`
  - [ ] Loguear error si falla (no bloquear eliminación local)

### 6.2 Registrar Observer
- [ ] Registrar `ProductObserver` en `AppServiceProvider::boot()`

---

## Fase 7: Integración con Filament

### 7.1 Actualizar ProductResource - Formulario
- [ ] Agregar campo `whatsapp_product_id` (read-only, visible solo si existe)
- [ ] Agregar indicador visual de `sync_status` (badge de colores)
- [ ] Mostrar `last_synced_at` formateado
- [ ] Mostrar `sync_error_message` (solo si `sync_status = 'failed'`)

### 7.2 Acciones
- [ ] Agregar acción manual "Sincronizar con WhatsApp" en header
- [ ] Agregar acción "Ver en WhatsApp" (link al catálogo)
- [ ] Agregar bulk action "Sincronizar seleccionados"

### 7.3 Tabla de Productos
- [ ] Agregar columna de estado de sincronización (icono + color)
- [ ] Badge: 🟢 Sincronizado / 🟡 Pendiente / 🔴 Error

### 7.4 Notificaciones
- [ ] Mostrar notificación de éxito al sincronizar
- [ ] Mostrar notificación de error con detalles

---

## Fase 8: Testing con Saloon

### 8.1 Tests Unitarios del Service
- [ ] Test de `createProduct()` con mock de Saloon
- [ ] Test de `updateProduct()` con mock
- [ ] Test de `deleteProduct()` con mock
- [ ] Test de manejo de errores

```php
// Ejemplo de test con Saloon Facade
use Saloon\Laravel\Facades\Saloon;
use Saloon\Http\Faking\MockResponse;

Saloon::fake([
    CreateProductRequest::class => MockResponse::make(
        body: ['id' => '123456789'],
        status: 200,
    ),
]);
```

### 8.2 Tests de Integración
- [ ] Test de creación de producto y sincronización automática
- [ ] Test de actualización de producto
- [ ] Test de eliminación de producto
- [ ] Test de observer (detectar que se llaman los métodos correctos)

### 8.3 Tests de Requests
- [ ] Verificar que requests tienen método HTTP correcto
- [ ] Verificar que requests tienen body correcto
- [ ] Verificar resolución de endpoints

---

## Fase 9: Comandos Artisan (Opcional)

### 9.1 Sincronización Masiva
- [ ] Crear comando `whatsapp:sync-products`
- [ ] Sincronizar productos pendientes o todos
- [ ] Mostrar barra de progreso
- [ ] Reportar estadísticas (sincronizados/errores)

---

## Fase 10: Documentación

- [ ] Documentar arquitectura Saloon en código
- [ ] Agregar comentarios en Connector y Requests
- [ ] Documentar formato de precio (centavos)
- [ ] Actualizar AGENTS.md con la nueva arquitectura

---

## Notas Técnicas

### Estructura de Archivos Saloon

```
app/Http/Integrations/
└── WhatsApp/
    ├── WhatsAppConnector.php
    └── Requests/
        ├── CreateProductRequest.php
        ├── UpdateProductRequest.php
        ├── DeleteProductRequest.php
        ├── GetProductRequest.php
        └── ListProductsRequest.php

app/Services/
├── WhatsAppCatalogService.php
└── Exceptions/
    └── WhatsAppApiException.php
```

### Formato de Precio
El precio debe enviarse en **centavos** sin punto decimal:
- `$299.00` → `29900`
- `$1,599.50` → `159950`

Conversión en el Service:
```php
$priceInCents = (int) round($product->price * 100);
```

### Campos Requeridos por WhatsApp
- `retailer_id`: ID único del producto en tu sistema (`product->id`)
- `name`: Nombre del producto
- `description`: Descripción
- `price`: Precio en centavos
- `currency`: Código ISO (`MXN`)
- `availability`: `in_stock` | `out_of_stock`
- `condition`: `new` | `used` | `refurbished`
- `image_url`: URL pública de la imagen (desde Spatie Media Library)
- `url`: URL del producto en la tienda

### Flujo de Sincronización

```
1. Usuario crea/edita/elimina producto en Filament
   ↓
2. ProductObserver detecta el evento Eloquent
   ↓
3. Observer llama a WhatsAppCatalogService
   ↓
4. Service crea WhatsAppConnector con credenciales
   ↓
5. Service crea Request (Create/Update/Delete) y lo envía
   ↓
6. Connector envía request a Meta Graph API
   ↓
7. Response actualiza producto (whatsapp_product_id, sync_status, last_synced_at)
   ↓
8. Notificación al usuario (éxito/error)
```

### Testing con Saloon

Saloon proporciona un Facade para testing:
```php
use Saloon\Laravel\Facades\Saloon;
use Saloon\Http\Faking\MockResponse;

// Antes de la prueba
Saloon::fake([
    CreateProductRequest::class => MockResponse::make(
        body: ['id' => '33535309572780443'],
        status: 200,
    ),
]);

// Ejecutar código...

// Assert
Saloon::assertSent(CreateProductRequest::class);
```

---

## Checklist Final

- [ ] Plan completado y revisado
- [ ] Saloon instalado y configurado
- [ ] Connector creado
- [ ] Requests creados (Create, Update, Delete, Get, List)
- [ ] Service implementado
- [ ] Modelo y migraciones actualizadas
- [ ] Observer creado y registrado
- [ ] Filament actualizado con indicadores
- [ ] Tests con Saloon Mock pasando
- [ ] Pint ejecutado (`vendor/bin/pint --dirty`)
