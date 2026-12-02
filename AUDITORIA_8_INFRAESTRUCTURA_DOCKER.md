# AUDITORÍA 8: Infraestructura Docker

## 8.1 Revisión del Entorno Existente (Sin Modificaciones)

### Estado Actual de Contenedores

| Contenedor | Imagen | Puerto | Volumen | Propósito |
|------------|--------|--------|---------|-----------|
| `laravel.test` | `sail-8.5/app` | 80, 5173 | `sail-redis`, `sail-pgsql`, `sail-typesense` | Aplicación Laravel existente |
| `redis` | `redis:alpine` | 6379 | `sail-redis` | Caché y colas Laravel |
| `pgsql` | `postgres:18-alpine` | 5432 | `sail-pgsql` | Base de datos Laravel (`facturacionloop`) |
| `typesense` | `typesense/typesense:27.1` | 8108 | `sail-typesense` | Motor de búsqueda Laravel |

**Restricciones:**
- ❌ No modificar contenedores existentes
- ❌ No ejecutar migraciones sobre BD actual
- ❌ No alterar volúmenes existentes sin verificar identidad y propósito

### Puertos Mapeados Actuales (compose.yaml)

| Servicio | Puerto Host → Puerto Contenedor | Variables .env |
|----------|--------------------------------|---------------|
| laravel.test | `${APP_PORT:-8082}:80` , `${VITE_PORT:-5173}:5173` | APP_PORT=8082, VITE_PORT=5173 |
| redis | `${FORWARD_REDIS_PORT:-6379}:6379` | FORWARD_REDIS_PORT=6380 |
| pgsql | `${FORWARD_DB_PORT:-5432}:5432` | FORWARD_DB_PORT=5433 |
| typesense | `${FORWARD_TYPESENSE_PORT:-8108}:8108` | FORWARD_TYPESENSE_PORT=8109 |

### Archivos de Configuración Actuales

- `./docker/8.5/Dockerfile` - Build Laravel 8.5
- `Caddyfile` - Servidor web FrankenPHP
- `.dockerignore` - Patrones de exclusión (git, env, vendor, node_modules, storage logs, sat_file, etc.)
- `compose.local.yaml` - Configuración local (no leída todavía)
- `compose.yaml` - Configuración principal

## 8.2 Propuesta de Infraestructura para CONTA AGENT V2

### 8.2.1 Servicios Necesarios

| Servicio | Motivo | Puerto | Almacenamiento | Dependencias |
|----------|--------|--------|----------------|--------------|
| **API CONTA AGENT** | Aplicación Node.js + Express | 3000 (interno) | - | PostgreSQL, Redis (opcional) |
| **PostgreSQL 18** | Base de datos principal | 5432 | Volumen persistente (`sail-pgsql-v2`) | Ninguna (base) |
| **Redis** | Sesiones, rate limiting, pub/sub | 6379 | Volumen (`sail-redis-v2`) | API CONTA AGENT |
| **Typesense** | Búsqueda full-text en CFDI, catálogos | 8108 | Volumen (`sail-typesense-v2`) | Opcional, depende de necesidades |
| **Reverse Proxy (Caddy/FrankenPHP)** | Terminar HTTPS, routing a API | 80/443 | Certificados SSL (Let's Encrypt o propios) | API CONTA AGENT |
| **Backup Service** | Respaldos automatizados de BD | N/A | Programa cron, almacenamiento S3 o local | Ninguna |
| **Watchtower** | Actualizaciones automáticas de contenedores | N/A | Solo development/staging | API CONTA AGENT |

### 8.2.2 Estructura de Carpetas Docker (Propuesta)

```
docker/
├── Dockerfile          # Multi-stage build: Node builder → Runtime
├── docker-compose.yaml # Servicios: api, pgsql, redis, typesense, caddy
├── caddyfile           # Configuración reverse proxy + HTTPS
├── init/               # Scripts de inicialización BD
│   ├── 01-schema.prisma.sql
│   ├── 02-catalogs-sat.sql
│   └── 03-admin-user.sql
└── volumes/            # Definición de volúmenes nombrados
    ├── sail-pgsql-v2
    ├── sail-redis-v2
    └── sail-typesense-v2
```

### 8.2.3 Dockerfile Multi-stage (Node + Prisma + PostgreSQL)

```dockerfile
# Etapa 1: Build
FROM node:22-alpine AS builder
WORKDIR /app
# Instalar dependencias
COPY package.json package-lock.json ./
RUN npm ci --omit=dev
# Copiar código fuente
COPY . .
# Compilar TypeScript si existe
RUN npm run build 2>/dev/null || true

# Etapa 2: Runtime optimizado
FROM node:22-alpine AS runtime
WORKDIR /app
 
# Variables de entorno seguras
ENV NODE_ENV=production
ENV PORT=3000

# Crear usuario no root para seguridad
RUN addgroup -S appgroup && adduser -S appuser -G appgroup

# Copiar solo lo necesario desde builder
COPY --from=builder /app/package.json ./
COPY --from=builder /app/node_modules ./node_modules
COPY --from=builder /app/dist ./dist
COPY --from=builder /app/prisma ./prisma

# Exponer puerto
EXPOSE 3000

# Usuario no root
USER appuser

# Health check
HEALTHCHECK --interval=30s --timeout=3s \
  CMD wget --no-verbose --tries=1 --spider http://localhost:3000/health || exit 1

# Comando de inicio
CMD ["node", "dist/index.js"]
```

### 8.2.4 docker-compose.yaml (Servicios Essenciales)

```yaml
services:
  api:
    build:
      context: ./docker
      dockerfile: Dockerfile
    ports:
      - '${API_PORT:-3000}:3000'
    environment:
      DATABASE_URL: postgres://${DB_USERNAME}:${DB_PASSWORD}@pgsql:5432/${DB_DATABASE}
      DIRECT_URL: postgres://${DB_USERNAME}:${DB_PASSWORD}@pgsql:5432/${DB_DATABASE}
      # JWT secrets, etc.
    depends_on:
      pgsql:
        condition: service_healthy
      redis:
        condition: service_healthy
    networks:
      - app-network

  pgsql:
    image: 'postgres:18-alpine'
    environment:
      POSTGRES_DB: ${DB_DATABASE}
      POSTGRES_USER: ${DB_USERNAME}
      POSTGRES_PASSWORD: ${DB_PASSWORD}
    ports:
      - '${FORWARD_DB_PORT:-5432}:5432'
    volumes:
      - 'sail-pgsql-v2:/var/lib/postgresql'
    networks:
      - app-network
    healthcheck:
      test: [ "CMD-SHELL", "pg_isready -U ${DB_USERNAME} -d ${DB_DATABASE}" ]
      interval: 10s
      timeout: 5s
      retries: 5

  redis:
    image: 'redis:alpine'
    ports:
      - '${FORWARD_REDIS_PORT:-6379}:6379'
    volumes:
      - 'sail-redis-v2:/data'
    networks:
      - app-network
    healthcheck:
      test: [ "CMD", "redis-cli", "ping" ]
      interval: 10s
      timeout: 5s
      retries: 3

  caddy:
    image: 'caddy:2-alpine'
    ports:
      - '${APP_PORT:-80}:80'
      - '${APP_PORT:-443}:443'
    volumes:
      - './Caddyfile:/etc/caddy/Caddyfile'
      - './storage:/var/www/html:ro'
    networks:
      - app-network
    depends_on:
      api:
        condition: service_healthy

  typesense:
    image: 'typesense/typesense:27.1'
    environment:
      TYPESENSE_DATA_DIR: /typesense-data
      TYPESENSE_API_KEY: xyz
      TYPESENSE_ENABLE_CORS: 'true'
    ports:
      - '${FORWARD_TYPESENSE_PORT:-8108}:8108'
    volumes:
      - 'sail-typesense-v2:/typesense-data'
    networks:
      - app-network
    healthcheck:
      test: [ "CMD", "bash", "-c", "exec 3<>/dev/tcp/localhost/8108 && printf 'GET /health HTTP/1.1\r\nConnection: close\r\n\r\n' >&3 && head -n1 <&3 | grep '200' && exec 3>&-" ]
      retries: 5
      timeout: 7s

networks:
  app-network:
    driver: bridge

volumes:
  sail-pgsql-v2: { driver: local }
  sail-redis-v2: { driver: local }
  sail-typesense-v2: { driver: local }
```

### 8.2.5 Caddyfile (Reverse Proxy + HTTPS)

```caddyfile
CONTA-AGENT-API.APPS do {
  reverse_proxy localhost:3000
  # HTTPS automático con Let's Encrypt (requiere dominio público)
  # enrollment dns google {
  #   ttl 3600
  #   api_key GOOGLE_DNS_API_KEY
  # }
}

# Alternativa: SSL autofirmado para desarrollo
# CONTA-AGENT-API.APPS do {
#   proxy / localhost:3000
#   tls internal {
#     subject "CONTA AGENT API"
#   }
# }
```

### 8.2.6 Scripts de Inicialización BD (init/)

```bash
#!/bin/bash
# 01-schema.prisma.sql - Aplicar esquema Prisma inicial
npx prisma migrate dev --create-only --schema=prisma/schema.prisma

# 02-catalogs-sat.sql - Catálogos SAT iniciales (datos estáticos)
psql -U ${DB_USERNAME} -d ${DB_DATABASE} -f sql/catalogs-sat-initial.sql

# 03-admin-user.sql - Usuario administrador inicial
psql -U ${DB_USERNAME} -d ${DB_DATABASE} -f sql/admin-user.sql
```

### 8.3 Migración de Volúmenes Existentes

**Procedimiento para migrar volúmenes si fuera necesario:**

```bash
# 1. Identificar volumen a migrar
docker volume ls | grep sail-pgsql

# 2. Inspeccionar contenido (solo lectura, diagnóstico)
docker run --rm -it -v sail-pgsql:/volume busybox tar czf /dev/stdout / | head -20

# 3. Si es necesario crear nuevo volumen con datos
#    - Exportar BD: pg_dump -Fc old-volume > backup.sql
#    - Crear nuevo volumen: docker volume create new-pgsql
#    - Importar: docker run -i -v new-pgsql:/var/lib/postgresql postgres:15 pg_restore -U user -d db backup.sql
#    - Verificar integridad de datos

# 4. NUNCA modificar volúmenes existentes sin:
#    - Documentar propósito actual
#    - Validar integridad de datos
#    - Tener backup verificado
#    - Plan de rollback
```

### 8.4 Health Checks y Monitoreo

| Servicio | Health Check | Frecuencia | Umbral de Fallo |
|----------|-------------|------------|-----------------|
| **API CONTA AGENT** | `GET /health` (endpoint propio) | Cada 30s | 3 fallos consecutivos → reiniciar |
| **PostgreSQL** | `pg_isready -U user -d db` | Cada 10s | 5 fallos → alerta operativo |
| **Redis** | `redis-cli ping` | Cada 10s | 3 fallos → reiniciar |
| **Typesense** | `GET /health` | Cada 15s | 5 fallos → desactivar búsqueda |
| **Caddy** | Puerto HTTP 80/443 responde | Cada 30s | Reiniciar servicio |

### 8.5 Estrategia de Backups

```bash
# Backup diario de PostgreSQL (02:00 AM)
0 2 * * * pg_dump -U ${DB_USERNAME} -d ${DB_DATABASE} | gzip > /backups/pg-db-$(date +\%F).sql.gz

# Backup incremental (cada 6 horas)
0 */6 * * * pg_dump -U ${DB_USERNAME} -d ${DB_DATABASE} --schema-only | gzip > /backups/pg-schema-$(date +\%F).sql.gz

# Retention policy (mantener 30 días, borrar automáticamente)
find /backups -name "pg-db-*.sql.gz" -mtime +30 -delete

# Test de restauración cada mes
# (Procedimiento documentado, no automatizado en crontab)
```

### 8.6 Gestión de Secretos

| Secretos | Almacenamiento | Acceso |
|----------|---------------|--------|
| **JWT_SECRET** | Variable de entorno .env + Docker Secrets en producción | API CONTA AGENT solo |
| **DB_PASSWORD** | Variable de entorno .env + PostgreSQL password_auth | Solo contenedor pgsql |
| **SAT Credentials** (FINKOK/SendFactura) | Azure Key Vault / AWS Secrets Manager | APIs externas, nunca en código |
| **Caddy TLS Certificates** | Let's Encrypt / almacenamiento seguro | Reverse proxy solo |

**Nunca commitear secrets en Git.** Usar `.env` en desarrollo y secret management services en producción.

### 8.7 Plan de Despliegue y Rollback

#### Despliegue (Deploy)

```bash
# 1. Build y subir imágenes
docker build -t conta-agent/api:latest .
docker push conta-agent/api:latest

# 2. Ejecutar nuevos servicios
docker-compose -f compose.yaml up -d

# 3. Esperar health checks
docker ps --filter "name=conta-agent-api" --filter "health=healthy"

# 4. Migración de BD si es necesario
npx prisma migrate deploy

# 5. Verificar funcionalidad
curl -s http://localhost:8082/health
```

#### Rollback

```bash
# 1. Detener servicios nuevos
docker-compose -f compose.yaml down

# 2. Regresar a imagen anterior
docker pull conta-agent/api:previous-tag

# 3. Re-iniciar servicios anteriores
docker-compose -f compose.yaml up -d

# 4. Revertir migraciones de BD si fue necesario
npx prisma migrate rollback --target <version_anterior>
```

### 8.8 Validación de Infraestructura

| Componente | Test de Validación | Comando |
|------------|-------------------|---------|
| **Docker Compose levanta** | Todos servicios health checks pass | `docker-compose up -d && docker ps` |
| **API responde** | Endpoint /health retorna 200 | `curl -s http://localhost:8082/health` |
| **BD conexiona** | Prisma client conecta exitoso | `npx prisma generate && npx prisma migrate status` |
| **Redis conecta** | PING responde PONG | `redis-cli ping` |
| **Typesense conecta** | /health retorna 200 | `curl -s http://localhost:8108/health` |
| **Caddy sirve** | Puerto 80/443 responde | `curl -s -o /dev/null -w "%{http_code}" http://localhost` |
| **CORS configurado** | Headers correctos en response | Inspeccionar headers en navegador/Postman |

---
*Final de la Auditoría 8: Infraestructura Docker*