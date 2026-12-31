# Gestión integral de pedidos — Backend y Frontend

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

## Frontend React

El proyecto incluye ahora una aplicación web en [`react-web/`](./react-web/), construida con React, TypeScript y Vite. Se comunica con los endpoints del backend para:

- Registrar productos con precio e inventario inicial.
- Crear pedidos y cancelar pedidos por ID.
- Consultar reportes de ventas confirmadas por rango de fechas.

La URL base de la API se configura mediante `VITE_API_BASE_URL`; por defecto es `http://localhost:8008`. Los productos y pedidos recientes se muestran únicamente durante la sesión actual del navegador, ya que el backend todavía no ofrece endpoints para listar el catálogo o el historial de pedidos. Para pedidos existentes se puede ingresar el ID manualmente.

El detalle de la configuración y ejecución del frontend está en [`react-web/README.md`](./react-web/README.md). El backend debe permitir el origen del frontend mediante `CORS_ALLOW_ORIGIN`.

## Patrones aplicados

| Patrón | Aplicación |
|---|---|
| Factory (creacional) | `OrderFactory` construye pedidos válidos y captura precios. |
| Builder (creacional) | `SalesReportBuilder` reúne líneas y calcula el total. |
| Adapter (estructural) | `EmailNotificationSender` adapta el puerto de dominio a Symfony Mailer. |
| Decorator (estructural) | `RetryingNotificationSender` agrega reintentos al envío sin modificar el adaptador de correo. |
| Strategy (comportamiento) | `PricingStrategy` permite cambiar la política de precio. |
| State (comportamiento) | `OrderState` valida transiciones pendiente, confirmado y cancelado. |
| Repository (arquitectónico) | Los repositorios desacoplan la aplicación de Doctrine. No se cuenta entre los dos patrones estructurales GoF. |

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
    class RetryingNotificationSender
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
    NotificationSender <|.. RetryingNotificationSender
    RetryingNotificationSender --> EmailNotificationSender
    SalesReportBuilder --> SalesReport
```

## Diagramas UML por patrón

Los siguientes diagramas complementan el **diagrama principal anterior**, que se conserva como vista global de las relaciones del dominio. Cada diagrama enfoca las clases que colaboran en un patrón y muestra la implementación actual.

### Factory — creación de pedidos

`OrderFactory` recibe borradores de línea, solicita el precio a `PricingStrategy` y crea las líneas y el pedido. También aplica las validaciones de creación antes de devolver el resultado.

```mermaid
classDiagram
    class OrderFactory {
        +create(customerId, customerEmail, drafts) Order
    }
    class OrderLineDraft {
        +product() Product
        +quantity() int
    }
    class PricingStrategy {
        <<interface>>
        +priceFor(product) Money
    }
    class StandardPricingStrategy {
        +priceFor(product) Money
    }
    class OrderLine {
        +OrderLine(productId, quantity, unitPrice)
    }
    class Order {
        +Order(customerId, customerEmail, lines)
    }

    OrderFactory ..> OrderLineDraft : recibe
    OrderFactory --> PricingStrategy : consulta precio
    PricingStrategy <|.. StandardPricingStrategy
    OrderFactory ..> OrderLine : crea
    OrderFactory ..> Order : crea
    OrderLineDraft --> Product : referencia
```

### Builder — construcción de reportes

`SalesReportBuilder` valida las líneas y la moneda, suma los ingresos y construye el reporte final.

```mermaid
classDiagram
    class SalesReportBuilder {
        +build(from, to, lines, currency) SalesReport
    }
    class SalesReportLine {
        +revenue() Money
    }
    class SalesReport {
        +from() DateTimeImmutable
        +to() DateTimeImmutable
        +lines() SalesReportLine[]
        +total() Money
    }
    class Money

    SalesReportBuilder ..> SalesReportLine : valida y agrega
    SalesReportBuilder ..> Money : calcula total
    SalesReportBuilder ..> SalesReport : construye
    SalesReport "1" *-- "0..*" SalesReportLine : contiene
    SalesReport --> Money : total
    SalesReportLine --> Money : ingresos
```

### Adapter — integración con Symfony Mailer

`EmailNotificationSender` implementa el puerto del dominio y transforma una `Notification` en un correo de Symfony.

```mermaid
classDiagram
    class NotificationSender {
        <<interface>>
        +send(notification) void
    }
    class EmailNotificationSender {
        -mailer: MailerInterface
        -fromAddress: string
        +send(notification) void
    }
    class Notification {
        +recipient() string
        +subject() string
        +body() string
    }
    class MailerInterface {
        <<Symfony>>
        +send(email) void
    }
    class Email {
        <<Symfony>>
    }

    NotificationSender <|.. EmailNotificationSender
    EmailNotificationSender --> Notification : adapta
    EmailNotificationSender --> MailerInterface : usa
    EmailNotificationSender ..> Email : construye
```

### Decorator — reintentos de notificación

`RetryingNotificationSender` implementa el mismo contrato que el sender interno. Añade reintentos limitados y delega el envío real; al agotar intentos, propaga el último error.

```mermaid
classDiagram
    class NotificationSender {
        <<interface>>
        +send(notification) void
    }
    class RetryingNotificationSender {
        -sender: NotificationSender
        -maxAttempts: int
        +send(notification) void
    }
    class EmailNotificationSender {
        +send(notification) void
    }
    class Notification {
        +recipient() string
        +subject() string
        +body() string
    }

    NotificationSender <|.. RetryingNotificationSender
    NotificationSender <|.. EmailNotificationSender
    RetryingNotificationSender o--> NotificationSender : decora
    RetryingNotificationSender ..> Notification : reenvía
```

En Symfony, `NotificationSender` se enlaza al decorador y este recibe explícitamente `EmailNotificationSender` como sender interno.

### Strategy — política de precios

`OrderFactory` depende de la interfaz `PricingStrategy`; la implementación estándar delega al precio del producto. Se puede sustituir la política sin cambiar la fábrica.

```mermaid
classDiagram
    class PricingStrategy {
        <<interface>>
        +priceFor(product) Money
    }
    class StandardPricingStrategy {
        +priceFor(product) Money
    }
    class OrderFactory {
        -pricingStrategy: PricingStrategy
        +create(customerId, customerEmail, drafts) Order
    }
    class Product {
        +price() Money
    }
    class Money

    PricingStrategy <|.. StandardPricingStrategy
    OrderFactory --> PricingStrategy : usa
    StandardPricingStrategy ..> Product : obtiene precio
    StandardPricingStrategy ..> Money : retorna
```

### State — transiciones del pedido

`Order` guarda el estado como `OrderStatus`. En cada transición, `OrderStateFactory` selecciona un objeto de estado que valida la operación. Los estados son objetos temporales; no quedan almacenados dentro de `Order`.

```mermaid
classDiagram
    class Order {
        -status: OrderStatus
        +confirm() void
        +cancel() void
        +markConfirmed() void
        +markCancelled() void
    }
    class OrderStateFactory {
        +forStatus(status) OrderState$
    }
    class OrderState {
        <<interface>>
        +confirm(order) void
        +cancel(order) void
    }
    class PendingOrderState {
        +confirm(order) void
        +cancel(order) void
    }
    class ConfirmedOrderState {
        +confirm(order) void
        +cancel(order) void
    }
    class CancelledOrderState {
        +confirm(order) void
        +cancel(order) void
    }
    class OrderStatus {
        <<enumeration>>
        PENDING
        CONFIRMED
        CANCELLED
    }

    Order --> OrderStatus : persiste estado
    Order ..> OrderStateFactory : solicita estado
    OrderStateFactory ..> OrderState : crea por estado
    OrderState <|.. PendingOrderState
    OrderState <|.. ConfirmedOrderState
    OrderState <|.. CancelledOrderState
    PendingOrderState ..> Order : valida y cambia
    ConfirmedOrderState ..> Order : valida y cambia
    CancelledOrderState ..> Order : rechaza transición
```

### Repository — abstracción de persistencia

Los repositorios del dominio definen operaciones necesarias para la aplicación. Las implementaciones Doctrine se encargan del acceso a base de datos. Se muestra el repositorio de productos como ejemplo representativo.

```mermaid
classDiagram
    class ProductRepository {
        <<interface>>
        +findById(id) Product?
        +findByIds(ids) Product[]
        +save(product) void
    }
    class DoctrineProductRepository {
        -entityManager: EntityManagerInterface
        +findById(id) Product?
        +findByIds(ids) Product[]
        +save(product) void
    }
    class EntityManagerInterface {
        <<Doctrine>>
    }
    class Product
    class RegisterProductHandler
    class PlaceOrderHandler

    ProductRepository <|.. DoctrineProductRepository
    DoctrineProductRepository --> EntityManagerInterface : usa
    DoctrineProductRepository ..> Product : persiste y consulta
    RegisterProductHandler --> ProductRepository : depende de interfaz
    PlaceOrderHandler --> ProductRepository : depende de interfaz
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

### Backend

```bash
userid=1000 docker compose up -d
userid=1000 docker compose exec pro-api-be php bin/console doctrine:migrations:migrate
```

La base principal es el servicio `db`, con PostgreSQL en `localhost:5439`. Dentro de la red Docker, la aplicación usa `db:5432`.

### Frontend en desarrollo

Desde la raíz del repositorio:

```bash
cd react-web
cp .env.example .env
npm ci
npm run dev
```

Vite imprime la URL local al iniciar. Para levantarlo en Docker, desde `react-web/` ejecuta `docker compose up --build -d`; estará disponible en `http://localhost:4400`.

### Frontend en producción

Desde `react-web/`:

```bash
docker compose -f docker-compose.prod.yml up --build -d
```

La versión de producción estará disponible en `http://localhost:4300`. `VITE_API_BASE_URL` se incorpora al build; configúrala para el entorno destino antes de construir la imagen.

## Validación

### Backend

```bash
userid=1000 docker compose exec pro-api-be php bin/console lint:container
userid=1000 docker compose exec pro-api-be php bin/console doctrine:schema:validate
userid=1000 docker compose exec pro-api-be php bin/phpunit
```

### Frontend

Desde `react-web/`:

```bash
npm run build
npm run lint
```
