# Ayuda memoria — Gestión integral de pedidos

Guía breve para acompañar la presentación [Presentacion_Patrones_Disenio_Ecommerce.pptx](./Presentacion_Patrones_Disenio_Ecommerce.pptx). No es necesario leerla literalmente: úsala como recordatorio de los mensajes principales.

## 1. Portada

**Idea clave:** El proyecto es un backend de comercio electrónico diseñado con orientación a objetos y patrones de diseño.

**Puedes decir:** “Voy a presentar cómo organizamos el sistema de pedidos y cómo los patrones ayudan a mantenerlo claro, probado y extensible.”

## 2. Alcance del sistema

**Idea clave:** El MVP cubre catálogo, pedidos, inventario, notificaciones y reportes.

**Puedes decir:** “El sistema registra productos, crea y cancela pedidos, reserva o libera inventario, notifica al cliente y reporta ventas confirmadas. El precio queda capturado en el pedido.”

## 3. Arquitectura por capas

**Idea clave:** Cada capa tiene una responsabilidad y las dependencias apuntan hacia el dominio.

**Puedes decir:** “La API recibe HTTP, Application coordina casos de uso, Domain concentra las reglas y Infrastructure conecta Doctrine y Symfony Mailer.”

## 4. Patrones identificados

**Idea clave:** Hay dos patrones creacionales, dos estructurales GoF y dos comportamentales.

- **Creacionales:** Factory y Builder.
- **Estructurales:** Adapter y Decorator.
- **Comportamentales:** Strategy y State.
- **Repository:** también se usa para abstraer persistencia; se presenta aparte como patrón arquitectónico de acceso a datos.

**Puedes decir:** “Repository complementa los seis patrones requeridos; no lo cuento como uno de los dos estructurales GoF.”

## 5. Factory — OrderFactory

**Idea clave:** Centraliza la creación de pedidos válidos.

**Puedes decir:** “OrderFactory valida que haya líneas, evita repetir productos y consulta la estrategia para capturar el precio de cada producto. Así no distribuimos estas reglas por los controladores.”

## 6. Builder — SalesReportBuilder

**Idea clave:** Construye un reporte completo y consistente.

**Puedes decir:** “El builder recibe líneas, valida que usen la misma moneda, calcula los ingresos y entrega un SalesReport. Mantiene el cálculo fuera de la clase que representa el resultado.”

## 7. Adapter — EmailNotificationSender

**Idea clave:** Traduce el contrato interno de notificaciones al servicio externo.

**Puedes decir:** “La aplicación conoce NotificationSender, no Symfony Mailer. EmailNotificationSender convierte la notificación del dominio en un correo de Symfony.”

## 8. Decorator — RetryingNotificationSender

**Idea clave:** Añade reintentos sin cambiar el sender de correo ni a sus clientes.

**Puedes decir:** “El decorador también implementa NotificationSender y envuelve al sender real. Si falla, intenta de nuevo hasta el máximo configurado; si agota los intentos, propaga el error.”

**Dato de la implementación:** La configuración actual permite dos intentos por defecto.

## 9. Strategy — PricingStrategy

**Idea clave:** Separa la política de precios de la creación del pedido.

**Puedes decir:** “Hoy usamos StandardPricingStrategy, que toma el precio vigente del producto. Más adelante podrían añadirse promociones o precios por cliente sin reescribir OrderFactory.”

**Trade-off:** Existe una sola estrategia activa porque el alcance actual no necesita más; esto evita complejidad prematura.

## 10. State — ciclo de vida del pedido

**Idea clave:** El estado determina qué transiciones son válidas.

**Puedes decir:** “Un pedido pendiente puede confirmarse o cancelarse; uno confirmado puede cancelarse; uno cancelado no puede volver a confirmarse ni cancelarse. Cada estado expresa esas reglas.”

## 11. Repository — persistencia

**Idea clave:** El dominio y los casos de uso no dependen directamente de Doctrine.

**Puedes decir:** “Los puertos de repositorio definen qué operaciones necesita la aplicación. Las implementaciones Doctrine resuelven cómo ejecutarlas en la base de datos.”

**Trade-off:** Añade interfaces y clases, pero facilita aislar la persistencia y probar los casos de uso.

## 12. SOLID

**Idea clave:** Las abstracciones ayudan a separar responsabilidades y cambiar implementaciones.

- **S:** handlers, entidades y adaptadores tienen responsabilidades distintas.
- **O:** Strategy, State y los puertos permiten agregar implementaciones.
- **L:** los adaptadores deben respetar los contratos de sus interfaces.
- **I:** interfaces pequeñas, enfocadas en una necesidad.
- **D:** la aplicación depende de abstracciones, no de Doctrine o Mailer.

**Puedes decir:** “SOLID no se logra por nombrar interfaces; se refleja en cómo cada pieza puede cambiar sin propagar modificaciones por todo el sistema.”

## 13. KISS, DRY y YAGNI

**Idea clave:** El diseño busca equilibrio entre reutilización y simplicidad.

- **KISS:** flujo directo y reglas explícitas.
- **DRY:** las reglas compartidas se concentran en sus clases responsables.
- **YAGNI:** no se agregan políticas o proveedores que el MVP aún no necesita.

**Puedes decir:** “Preparamos puntos de extensión reales, pero mantenemos una sola política de precio y un canal de correo mientras el alcance no requiera más.”

## 14. Diagrama de clases principal

**Idea clave:** El diagrama resume quién crea el pedido y quién controla las transiciones.

**Puedes decir:** “OrderFactory depende de PricingStrategy; Order delega confirmación y cancelación a OrderState. Las implementaciones concretas completan esos contratos.”

## 15. Diagrama del Decorator

**Idea clave:** Decorator y sender concreto son intercambiables para el cliente.

**Puedes decir:** “El handler puede invocar el mismo método send. El decorador añade comportamiento antes de delegar al adaptador de correo, sin que el handler necesite conocer los reintentos.”

## 16. Documentación y validación

**Idea clave:** El diseño se acompaña de documentación y pruebas ejecutables.

**Puedes decir:** “La validación ejecutada reportó nueve pruebas y diecisiete aserciones aprobadas; también pasó el lint del contenedor Symfony.”

## 17. Conclusiones

**Idea clave:** La solución cubre el alcance y permite evolucionar sin introducir complejidad innecesaria.

**Puedes decir:** “Los patrones no se agregaron como adorno: cada uno resuelve una responsabilidad concreta. La arquitectura separa reglas de negocio, casos de uso y detalles tecnológicos.”

## Preguntas que podrían hacerte

**¿Por qué usar patrones si hoy hay una sola política o implementación?**  
Porque la estrategia y los puertos aíslan decisiones que podrían variar. Se mantiene una sola implementación para respetar YAGNI.

**¿Repository es uno de los patrones estructurales solicitados?**  
En esta presentación se clasifica aparte como patrón arquitectónico de acceso a datos. Los estructurales GoF contados para el requisito son Adapter y Decorator.

**¿Qué garantiza el Decorator?**  
Añade un número limitado de reintentos. No garantiza entrega exactamente una vez; el mecanismo de correo o el proveedor puede tener sus propias condiciones y errores.

**¿Qué ocurre si fallan todos los intentos?**  
El último error se propaga; no se convierte en una respuesta de éxito. La aplicación o el nivel HTTP debe manejarlo según la política de errores definida.

**¿Cómo se protege el inventario?**  
La reserva y liberación se hacen dentro de transacciones; el repositorio de inventario utiliza bloqueo pesimista por fila.

## Cierre sugerido

“En resumen, el proyecto aplica patrones donde aportan valor, mantiene el dominio desacoplado de la infraestructura y verifica el comportamiento con pruebas automatizadas.”
