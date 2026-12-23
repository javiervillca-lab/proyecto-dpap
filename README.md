# Ecommerce Order Management API

Backend de gestión de pedidos construido con Symfony 7.4, Doctrine ORM 3 y API Platform 5.

## Alcance

El MVP permite:

- Registrar productos y su inventario inicial.
- Crear pedidos con precio unitario capturado al momento de compra.
- Reservar inventario de forma transaccional.
- Confirmar y cancelar pedidos.
- Liberar inventario al cancelar.
- Enviar notificaciones por correo.
- Generar reportes de ventas confirmadas por rango de fechas.

## Arquitectura

```text
src/
├── Domain/
│   ├── Catalog/
│   ├── Orders/
│   ├── Inventory/
│   ├── Notifications/
│   └── Reports/
├── Application/
│   ├── Catalog/
│   ├── Orders/
│   └── Reports/
├── Infrastructure/
│   ├── Persistence/Doctrine/
│   └── Notifications/
└── Api/
    ├── Controller/
    ├── Request/
    └── Exception/
```

- `Domain` contiene entidades, invariantes y puertos.
- `Application` coordina casos de uso con comandos y handlers.
- `Infrastructure` implementa Doctrine, transacciones y correo.
- `Api` adapta HTTP a comandos de aplicación.

El pedido y el inventario se modifican dentro de una transacción. El inventario usa bloqueo pesimista por fila. La notificación se envía después del commit.

## Patrones aplicados

| Patrón | Aplicación |
|---|---|
| Factory | `OrderFactory` construye pedidos válidos y captura precios. |
| Builder | `SalesReportBuilder` reúne líneas y calcula el total. |
| Adapter | `EmailNotificationSender` adapta el puerto de dominio a Symfony Mailer. |
| Strategy | `PricingStrategy` permite cambiar la política de precio. |
| State | `OrderState` valida transiciones pendiente, confirmado y cancelado. |
| Repository | Los repositorios desacoplan la aplicación de Doctrine. |

Se mantiene una implementación estándar de precio y un canal de correo para respetar YAGNI.

## Diagrama principal

```mermaid
classDiagram
    class Order {
        +confirm()
        +cancel()
        +total() Money
    }
    class OrderLine {
        +quantity
        +unitPrice
        +subtotal() Money
    }
    class OrderFactory
    class PricingStrategy
    class StandardPricingStrategy
    class OrderState
    class PendingOrderState
    class ConfirmedOrderState
    class CancelledOrderState
    class InventoryItem {
        +reserve(quantity)
        +release(quantity)
    }
    class InventoryService
    class NotificationSender
    class EmailNotificationSender
    class SalesReportBuilder
    class SalesReport

    Order "1" *-- "1..*" OrderLine
    Order --> OrderState
    OrderState <|.. PendingOrderState
    OrderState <|.. ConfirmedOrderState
    OrderState <|.. CancelledOrderState
    OrderFactory --> PricingStrategy
    PricingStrategy <|.. StandardPricingStrategy
    InventoryService --> InventoryItem
    NotificationSender <|.. EmailNotificationSender
    SalesReportBuilder --> SalesReport
```

## API

### Registrar producto

```http
POST /api/products
Content-Type: application/json

{
  "sku": "SKU-001",
  "name": "Producto",
  "priceInCents": 1250,
  "currency": "BOB",
  "onHand": 10
}
```

### Crear pedido

```http
POST /api/orders
Content-Type: application/json

{
  "customerId": "CUST-001",
  "customerEmail": "customer@example.com",
  "lines": [
    {"productId": 1, "quantity": 2}
  ]
}
```

### Cancelar pedido

```http
POST /api/orders/{id}/cancel
```

### Reporte de ventas

```http
GET /api/reports/sales?from=2026-12-01&to=2026-12-31
```

## Ejecución

```bash
userid=1000 docker compose up -d
userid=1000 docker compose exec pro-api-be php bin/console doctrine:migrations:migrate
```

La base principal es el servicio `db`, con PostgreSQL en `localhost:5439`. Dentro de la red Docker, la aplicación usa `db:5432`.

## Validación

```bash
userid=1000 docker compose exec pro-api-be php bin/console lint:container
userid=1000 docker compose exec pro-api-be php bin/console doctrine:schema:validate
userid=1000 docker compose exec pro-api-be php bin/phpunit
```
