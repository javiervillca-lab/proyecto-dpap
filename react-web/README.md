# React Web — Gestión de pedidos

Frontend base para el sistema de gestión de pedidos. Está construido con React, TypeScript y Vite.

La interfaz integra los endpoints disponibles del backend: creación de productos y pedidos, cancelación por ID y reporte de ventas. La API aún no expone endpoints de listado; por eso los productos/pedidos recientes se guardan solo en el estado de la sesión del navegador y se pueden ingresar IDs existentes manualmente.

## Requisitos

- Node.js 22.15 o compatible con Vite 8.
- npm 10 o superior.
- Docker y Docker Compose para los modos contenedorizados.

## Desarrollo local

```bash
npm ci
cp .env.example .env
npm run dev
```

Edita `VITE_API_BASE_URL` en `.env` si la API no está en `http://localhost:8008`.

Vite imprime la dirección local al iniciar. Para validar el código:

```bash
npm run lint
npm run build
```

## Desarrollo con Docker

Desde esta carpeta (`react-web`):

```bash
docker compose up --build -d
```

La aplicación estará disponible en `http://localhost:4400`. El código fuente se monta como volumen y Vite ofrece recarga en caliente. Compose pasa `VITE_API_BASE_URL` al contenedor; la URL debe ser accesible desde el navegador del usuario.

Para detener el contenedor:

```bash
docker compose down
```

## Imagen de producción

El Dockerfile de Nginx compila el frontend y copia `dist/` a una imagen ligera que sirve archivos estáticos. Para construirla e iniciarla:

```bash
docker compose -f docker-compose.prod.yml up --build -d
```

La aplicación estará disponible en `http://localhost:4300`. Nginx redirige rutas de cliente a `index.html` para soportar navegación SPA. `VITE_API_BASE_URL` se incluye en el build estático; para otro destino, configura esa variable al construir la imagen.

El backend debe permitir el origen de la interfaz en `CORS_ALLOW_ORIGIN` (por ejemplo, `http://localhost:4400` o `http://localhost:4300`). La configuración local del backend acepta los puertos de localhost.

## Estructura Docker

```text
docker/
├── node/Dockerfile             # Servidor Vite de desarrollo
└── nginx/
    ├── Dockerfile              # Build multi-stage para producción
    └── default.conf            # SPA fallback y cache de assets
docker-compose.yml              # Desarrollo, puerto 4400
docker-compose.prod.yml         # Producción, puerto 4300
```
