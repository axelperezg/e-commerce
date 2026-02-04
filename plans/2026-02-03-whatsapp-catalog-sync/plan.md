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
- [x] Ejecutar `composer require saloonphp/laravel-plugin`
- [x] Publicar configuración (si es necesaria)

### 1.2 Estructura de Directorios
- [x] Crear directorio `app/Http/Integrations/WhatsApp/`
- [x] Crear subdirectorios: `Connectors/`, `Requests/`

---

## Fase 2: Conector de Saloon

### 2.1 Crear WhatsAppConnector
- [x] Crear `app/Http/Integrations/WhatsApp/WhatsAppConnector.php`
- [x] Extender `Saloon\Http\Connector`
- [x] Implementar `resolveBaseUrl()`: `https://graph.facebook.com/v23.0/`
- [x] Implementar `defaultHeaders()` con `Accept: application/json`
- [x] Implementar autenticación con token dinámico (vía constructor o config)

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
- [x] Crear `app/Http/Integrations/WhatsApp/Requests/CreateProductRequest.php`
- [x] Extender `Request` e implementar `HasBody`
- [x] Usar trait `HasJsonBody`
- [x] Método: `POST`
- [x] Resolver endpoint: `{catalog_id}/products`
- [x] Constructor con datos del producto
- [x] Implementar `defaultBody()` con campos: `retailer_id`, `name`, `description`, `price`, `currency`, `availability`, `condition`, `image_url`, `url`

### 3.2 Actualizar Producto
- [x] Crear `app/Http/Integrations/WhatsApp/Requests/UpdateProductRequest.php`
- [x] Extender `Request` e implementar `HasBody`
- [x] Usar trait `HasJsonBody`
- [x] Método: `POST` (Meta usa POST para updates)
- [x] Resolver endpoint: `{whatsapp_product_id}`
- [x] Constructor con `whatsapp_product_id` y datos a actualizar
- [x] Implementar `defaultBody()` con campos modificables

### 3.3 Eliminar Producto
- [x] Crear `app/Http/Integrations/WhatsApp/Requests/DeleteProductRequest.php`
- [x] Extender `Request`
- [x] Método: `DELETE`
- [x] Resolver endpoint: `{whatsapp_product_id}`
- [x] Constructor con `whatsapp_product_id`

### 3.4 Obtener Producto (Opcional)
- [x] Crear `app/Http/Integrations/WhatsApp/Requests/GetProductRequest.php`
- [x] Extender `Request`
- [x] Método: `GET`
- [x] Resolver endpoint: `{whatsapp_product_id}`
- [x] Soporte para query params `fields`

### 3.5 Listar Productos (Opcional)
- [x] Crear `app/Http/Integrations/WhatsApp/Requests/ListProductsRequest.php`
- [x] Extender `Request`
- [x] Método: `GET`
- [x] Resolver endpoint: `{catalog_id}/products`
- [x] Soporte para paginación

---

## Fase 4: Service Layer

### 4.1 Crear WhatsAppCatalogService
- [x] Crear `app/Services/WhatsAppCatalogService.php`
- [x] Inyectar dependencias: `Company` (para credenciales)
- [x] Implementar método `createProduct(Product $product): array`
  - [x] Crear connector con `access_token` de company
  - [x] Preparar datos (precio en centavos)
  - [x] Enviar `CreateProductRequest`
  - [x] Retornar `id` del producto creado
- [x] Implementar método `updateProduct(string $productId, Product $product): array`
  - [x] Crear connector con `access_token`
  - [x] Enviar `UpdateProductRequest`
  - [x] Manejar respuesta
- [x] Implementar método `deleteProduct(string $productId): bool`
  - [x] Crear connector con `access_token`
  - [x] Enviar `DeleteProductRequest`
  - [x] Retornar éxito/fracaso
- [x] Implementar método `getProduct(string $productId): array`
- [x] Implementar manejo de excepciones Saloon
- [x] Agregar logging de requests/responses

### 4.2 Manejo de Errores
- [x] Crear excepción personalizada `WhatsAppApiException`
- [x] Capturar errores de Saloon y transformar a mensajes amigables
- [x] Manejar códigos de error específicos de Meta

---

## Fase 5: Modelo y Base de Datos

### 5.1 Actualizar Modelo Product
- [x] Agregar campo `whatsapp_product_id` (nullable string, index)
- [x] Agregar campo `last_synced_at` (nullable timestamp)
- [x] Agregar campo `sync_status` (enum: `pending`, `synced`, `failed`)
- [x] Agregar campo `sync_error_message` (nullable text)
- [x] Verificar/Agregar relación `company(): BelongsTo`

### 5.2 Crear Migración
- [x] Crear migración para agregar columnas a tabla `products`
- [x] Agregar índice en `whatsapp_product_id`
- [x] Ejecutar migración

### 5.3 Actualizar Factory
- [x] Actualizar `ProductFactory` con nuevos campos opcionales (defaults a null)

---

## Fase 6: Observer y Eventos

### 6.1 Crear ProductObserver
- [x] Crear `app/Observers/ProductObserver.php`
- [x] Implementar método `created(Product $product)`
  - [x] Validar que el producto tenga company con credenciales WhatsApp
  - [x] Establecer `sync_status = 'pending'`
  - [x] Llamar a `WhatsAppCatalogService::createProduct()`
  - [x] Guardar `whatsapp_product_id` y `sync_status = 'synced'`
  - [x] Actualizar `last_synced_at`
  - [x] En caso de error: `sync_status = 'failed'` + `sync_error_message`
- [x] Implementar método `updated(Product $product)`
  - [x] Detectar cambios relevantes (nombre, descripción, precio, imagen, etc.)
  - [x] Si tiene `whatsapp_product_id`, llamar a `updateProduct()`
  - [x] Actualizar timestamps de sincronización
- [x] Implementar método `deleted(Product $product)`
  - [x] Si tiene `whatsapp_product_id`, llamar a `deleteProduct()`
  - [x] Loguear error si falla (no bloquear eliminación local)

### 6.2 Registrar Observer
- [x] Registrar `ProductObserver` en `AppServiceProvider::boot()`

---

## Fase 7: Integración con Filament

### 7.1 Actualizar ProductResource - Formulario
- [x] Agregar campo `whatsapp_product_id` (read-only, visible solo si existe)
- [x] Agregar indicador visual de `sync_status` (badge de colores)
- [x] Mostrar `last_synced_at` formateado
- [x] Mostrar `sync_error_message` (solo si `sync_status = 'failed'`)

### 7.2 Acciones
- [x] Agregar acción manual "Sincronizar con WhatsApp" en header
- [ ] Agregar acción "Ver en WhatsApp" (link al catálogo)
- [ ] Agregar bulk action "Sincronizar seleccionados"

### 7.3 Tabla de Productos
- [x] Agregar columna de estado de sincronización (icono + color)
- [x] Badge: 🟢 Sincronizado / 🟡 Pendiente / 🔴 Error

### 7.4 Notificaciones
- [x] Mostrar notificación de éxito al sincronizar
- [x] Mostrar notificación de error con detalles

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

- [x] Plan completado y revisado
- [x] Saloon instalado y configurado
- [x] Connector creado
- [x] Requests creados (Create, Update, Delete, Get, List)
- [x] Service implementado
- [x] Modelo y migraciones actualizadas
- [x] Observer creado y registrado
- [x] Filament actualizado con indicadores
- [ ] Tests con Saloon Mock pasando
- [x] Pint ejecutado (`vendor/bin/pint --dirty`)
