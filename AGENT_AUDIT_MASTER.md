# CONTA AGENT - Auditoría Maestra Investigativa

**Propósito:** Documentar el inventario completo del proyecto Laravel actual, estado de la infraestructura y definir la arquitectura propuesta para la nueva plataforma CONTA AGENT independiente.

**Estado:** Investigación activa - No modificar el sistema actual hasta completar el análisis y validar el nuevo diseño.

---

## 1. INVENTARIO DEL PROYECTO LARAVAL ACTUAL

### 1.1 Información General
- **Aplicación:** FacturacionLoop / CONTA AGENT v1
- **Framework:** Laravel (versión compatible con PHP 8.2+)
- **Fecha de última migración:** 2026-11-29
- **Propósito:** Sistema de facturación y contabilidad con enfoque CFDI (SAT México)

### 1.2 Pila Tecnológica Actual
- **Backend:** Laravel con PHP 8.5
- **Database:** PostgreSQL 18 (configurado en docker-compose)
- **Cache/Queue:** Redis
- **Search:** Typesense
- **Servidor:** FrankenPHP (Caddy) en producción
- **Frontend:** Vite + Tailwind CSS
- **Autenticación:** Laravel Sessions + Sanctum (implicado)

### 1.3 Estructura de Base de Datos (38 tablas migradas)

#### Núcleo de CFDI (Timbrado SAT)
- `cfdis` - Comprobantes fiscales (relacionado con emisor, receptor, serie)
- `cfdi_conceptos` - Líneas de productos/servicios
- `cfdi_concepto_impuestos` - Desglose de impuestos por concepto
- `cfdi_relacionados` - Comprobantes relacionados (anulaciones/concatenaciones)

#### CATálogos SAT (Catálogos Catálogos del SAT)
- `tipos_comprobante` - Clave CFDI tipo (I, E, T, N)
- `usos_cfdi` - Uso CFDI (G01, G02, etc.)
- `metodos_pago` - Método de pago (PUE, TD, etc.)
- `formas_pago` - Forma de pago (01, 02, etc.)
- `regimenes_fiscales` - Regímenes fiscales (RIMPE, GENERAL, etc.)
- `tipos_factor` - Tipos de factor (Tasa, Cuota, Percentual)
- `objetos_imp` - Objetos imposibles (01, 02, etc.)
- `tipos_relacion` - Tipos de relación (01, 02, 03, etc.)

#### Emisores y Receptores
- `emisores` - Datos fiscales del emisor (RFC, razón social, domicilio)
- `receptores` - Datos fiscales del receptor (RFC, nombre fiscal, regimen, uso CFDI)

#### Productos y Catálogos Adicionales
- `productos` - Catálogo de productos/servicios
- `claves_prod_serv` - Claves CATálogo de productos/servicios SAT
- `claves_unidad` - Unidades de medida SAT
- `csds` - Certificados CSD (Certificado Sellado Digital)
- `producto_aduanas` - Información aduanera por producto
- `tariff_classifications` - Clasificación arancelaria
- `custom_units` - Unidades personalizadas

#### Catálogos Generales
- `currencies` - Monedas (pesos, dólares, etc.)
- `countries` - Países
- `incoterms` - Condiciones de comercio internacional
- `states` - Estados/Provincias
- `tasas_o_cuotas` - Tazas y cuotas various

#### Transaccionales
- `invoice_series` - Series de facturas con siguiente folio
- `csdi` - Ya cubierto en cfdis
- `producto_impuestos` - Relación producto-impuesto many-to-many

### 1.4 Integraciones Externas (Desde .env)
- **FINKOK:** Proveedor CFDI (usuario: conceptosaimx@gmail.com)
- **SendFactura:** Servicio de facturación (contrato: c332b5d9-f95f-45f7-9545-62956e19a706)
- **BASE de datos:** PostgreSQL en Docker (pgsql service)
- **Redis:** Para colas y caché
- **Typesense:** Motor de búsqueda

### 1.5 Arquitectura de Laravel Actual
- **Routing:** `routes/web.php` y `routes/console.php`
- **Controladores:** Estructura estándar de Laravel
- **Migraciones:** 38 archivos de fecha 2026-02/04/26/11
- **Seeders:** 19 seeders para datos catalogo y prueba
- **Modelos:** Implícitos (Laravel convencion naming)
- **Politicas/Requests:** No encontradas en estructura básica
- **Politicas de seguridad:** Session driver database, BCRYPT_ROUNDS=12

---

## 2. INVENTARIO DE SERVICOS DOCKER EN DEBIAN

### 2.1 Arquitectura Docker Actual (compose.yaml)
Servicios definidos:
1. **laravel.test** - Contenedor principal Laravel con:
   - Build desde ./docker/8.5/Dockerfile
   - Dependencias: redis, pgsql, typesense
   - Puertos: APP_PORT (8082), VITE_PORT (5173)
   - Redes: red `sail`

2. **redis** - Servidor Redis alpine:
   - Puerto 6379 (forwarded: 6380)
   - Volumen: sail-redis

3. **pgsql** - PostgreSQL 18 alpine:
   - Puerto 5432 (forwarded: 5433 en .env)
   - Base de datos: `facturacionloop`
   - Usuario: root, Password: secret
   - Volumen: sail-pgsql
   - Script: create-testing-database.sql

4. **typesense** - Motor de búsqueda 27.1:
   - Puerto 8108 (forwarded: 8109)
   - API Key: xyz
   - Volumen: sail-typesense

### 2.2 Configuración Docker
- **Dockerfile.**vercel: Build de 3 etapas (frontend node, vendor composer, runtime frankenphp)
- **Caddyfile:** Configuración del servidor web (no leída aún, requiere inspección)
- **.dockerignore:** Exclusion de .git, .env, vendor, node_modules, storage logs, sat_file, etc.

### 2.3 Variables de Entorno Críticas (.env)
```
APP_PORT=8082
FORWARD_DB_PORT=5433
FORWARD_REDIS_PORT=6380
FORWARD_TYPESENSE_PORT=8109

DB_CONNECTION=pgsql
DB_HOST=pgsql
DB_PORT=5432
DB_DATABASE=facturacionloop
DB_USERNAME=root
DB_PASSWORD=secret

REDIS_HOST=redis
REDIS_PORT=6379

TYPESENSE_HOST=typesense
TYPESENSE_PORT=8108
TYPESENSE_API_KEY=xyz

SENDFACTURA_USERNAME="conceptosaimx@gmail.com"
SENDFACTURA_PASSWORD="N2Kc3Hoq7CyQXRdb"
SENDFACTURA_ENV="demo"

FINKOK_USERNAME="conceptosaimx@gmail.com"
FINKOK_PASSWORD="Mexico86"
```

### 2.4 Estructura de Directorios Docker
- `docker/8.5/` - Dockerfile y configuración
- `compose.local.yaml` - Configuración local (no leída)
- `compose.yaml` - Configuración principal
- `.dockerignore` - Patrones de exclusión

---

## 3. ESTADO Y DISPONIBILIDAD DE POSTGRESQL

### 3.1 Configuración Actual
- **Imagen:** `postgres:18-alpine`
- **Puerto:** 5432 (host) → 5433 (forwarded en .env como FORWARD_DB_PORT)
- **Base de datos:** `facturacionloop`
- **Usuario:** `root`
- **Password:** `secret`
- **Estado:** Contenedor activo en Docker Compose

### 3.2 Esquema de la Base de Datos
38 tablas migradas, principales:

| Tabla | Propósito | Relaciones clave |
|-------|-----------|------------------|
| `users` | Usuarios del sistema | - |
| `emisores` | Datos fiscales emisor | 1:N cfdis |
| `receptores` | Datos fiscales receptor | 1:N cfdis |
| `cfdis` | Comprobantes fiscales | N:1 emisor, receptor, csd, serie |
| `invoice_series` | Series de facturación | 1:N cfdis (por emisor) |
| `cfdi_conceptos` | Líneas de detalle | N:1 cfdi, producto |
| `productos` | Catálogo de productos | 1:N cfdi_conceptos |
| `cfdi_concepto_impuestos` | Impuestos por concepto | N:1 cfdi_concepto |

### 3.3 Datos de Semilla (Seeders - 19 archivos)
- Catálogos completos SAT: Monedas, países, incoterms,RegimenesFiscales, UsosCFDI, TiposComprobante, MetodosPago, FormasPago, Impuestos, TiposFactor, ObjetosImp, TiposRelacion, ClavesProdServ, ClavesUnidad
- Datos de prueba para emisores, receptores, productos

### 3.4 Migraciones Recientes
- `2026_11_29_134330_add_email_to_receptores_table.php` - Última migración agregando email a receptores
- `2026_05_11_201310_align_currencies_with_sat_catalog.php` - Alineación de monedas con SAT

### 3.5 Estado Actual
- PostgreSQL corriendo en Docker
- Base de datos `facturacionloop` con esquema completo
- Migraciones ejecutadas hasta Nov 2026
- Datos de catálogo SAT poblados via seeders

---

## 4. ARQUITECTURA PROPUESTA PARA NODE.JS Y EXPRESS

### 4.1 Objetivos de la Nueva Arquitectura
- **Independencia total:** No depender de Laravel PHP runtime
- **Rendimiento:** Node.js + Express para API REST/GraphQL
- **Escalabilidad:** Preparada para múltiples consumidores (web, móvil, IA)
- **Mantenibilidad:** Código propio, sin dependencias heredadas

### 4.2 Pila Tecnológica Propuesta
- **Runtime:** Node.js 22 ( Alpine o LTS)
- **Framework:** Express.js (o NestJS si se requiere estructura más robusta)
- **Base de Datos:** Prisma ORM sobre PostgreSQL
- **Containerización:** Docker multi-stage builds
- **API Design:** RESTful con convenios CONTA AGENT

### 4.3 Arquitectura de Carpetas Propuesta
```
conta_agent_api/
├── src/
│   ├── app/              # Capa de aplicación/ casos de uso
│   ├── infra/            # Capa de infraestructura (DB, external services)
│   ├── interfaces/       # Controladores, routes
│   ├── shared/           # DTOs, utils, constants
│   └── api/             # Endpoints públicos
├── prisma/
│   └── schema.prisma     # Modelo de datos
├── docker/
│   ├── Dockerfile        # Multi-stage build
│   └── docker-compose.yaml
├── tests/
└── package.json
```

### 4.4 Endpoints API Propuestos (Convención CONTA AGENT)

#### Autenticación y Administración
- `POST /api/auth/login` - Inicio de sesión
- `POST /api/auth/refresh` - Refresh token
- `POST /api/auth/logout` - Cierre de sesión

#### Emisores (Contables)
- `GET/POST /api/emisores` - Gestión de emisores
- `GET /api/emisores/:id` - Obtener emisor

#### Receptores
- `GET/POST /api/receptores` - Gestión de receptores
- `GET /api/receptores/:id` - Obtener receptor

#### CFDI - Timbrado
- `POST /api/cfdis/generate` - Generar nuevo CFDI
- `GET /api/cfdis/:uuid` - Obtener CFDI por UUID
- `POST /api/cfdis/:uuid/stamp` - Timbrado SAT
- `GET /api/cfdis` - Listado con filtros

#### CFDI Conceptos
- `GET/POST /api/cfdi-concepts` - Líneas de CFDI
- `GET /api/cfdi-concepts/:id` - Obtener línea

#### Catálogos SAT
- `GET /api/catalogos/tipos-comprobante`
- `GET /api/catalogos/usos-cfdi`
- `GET /api/catalogos/metodos-pago`
- `GET /api/catalogos/formas-pago`
- `GET /api/catalogos/regimenes-fiscales`

#### Productos
- `GET/POST /api/productos` - Gestión de productos
- `GET /api/productos/:id` - Obtener producto

#### Series de Facturación
- `GET/POST /api/invoice-series` - Series de facturación
- `PUT /api/invoice-series/:id/folio` - Actualizar siguiente folio

#### Configuración
- `GET /api/config/empresa` - Datos de la empresa
- `PUT /api/config/empresa` - Actualizar configuración

#### Autenticación Multi-tenant
- `GET/POST /api/tenants` - Gestión de empresas/despachos
- Middleware de aislamiento por tenant

### 4.5 Patrón de Seguridad Propuesto
- **JWT** para autenticación stateless
- **Role-based access control** (rol: contable, despacho, administrador)
- **Aislamiento por tenant** - cada empresa/despacho tiene datos aislados
- **Rate limiting** por endpoint y tenant
- **Validación de entrada** con Zod o Yup
- **Helmet** headers, **CORS** configurado

### 4.6 Estrategia de Despliegue
- **Docker multi-stage:** Build Node -> Runtime minimal
- **Docker Compose:** servicios isolated (api, pgsql, redis, typesense)
- **Debian base:** Imagen base Debian + Node setup
- **Health checks:** Endpoints de readiness/liveness
- **Volúmenes persistentes:** Datos de BD, configuración, logs

---

## 5. MODELO DE DATOS INICIAL CON PRISMA

### 5.1 Objetivos del Schema Prisma
- Reemplazar las 38 tablas Laravel con un schema optimizado
- Soportir multi-tenancy (empresas/despachos aislados)
- Preparado para CFDI y futuras integraciones
- Type-safe queries via TypeScript

### 5.2 Schema Prisma Propuesto

```prisma
// prisma/schema.prisma

generator client {
  provider = "prisma-client-js"
}

datasource db {
  provider = "postgresql"
  url      = env("DATABASE_URL")
}

// --- Configuración Multi-Tenant ---
model Tenant {
  id        String   @id @default(uuid())
  name      String   // Nombre del despacho/empresa
  ruccnp    String   // RFC o clave única
  createdAt DateTime @defaultNow()
  updatedAt DateTime @updatedAt

  // Relaciones
  users      User[]
  emisores   Emisor[]
  receptores Receptor[]
  cfdis      Cfdi[]
}

// --- Seguridad y Autenticación ---
model User {
  id           String    @id @default(uuid())
  name         String
  email        String    @unique
  password     String
  role         String    // "contable", "despacho", "admin"
  status       String    // "active", "inactive"
  tenantId     String    // FK a Tenant
  tenant       Tenant    @relation(fields: [tenantId], references: [id])
  createdAt    DateTime  @defaultNow()
  updatedAt    DateTime  @updatedAt
}

// --- Emisores y Receptores (CATálogos SAT) ---
model Emisor {
  id           String    @id @default(uuid())
  rfc          String    @unique @length(13)
  razaoSocial  String
  domicilioFiscalCp String
  logoPath     String?   // URL o path
  status       String    default("active")
  tenantId     String
  tenant       Tenant    @relation(fields: [tenantId], references: [id])
  cfdis        Cfdi[]
  createdAt    DateTime  @defaultNow()
  updatedAt    DateTime  @updatedAt
}

model Receptor {
  id           String    @id @default(uuid())
  rfc          String    @unique @length(13)
  nombreFiscal String
  usoCfdiClave String?   // FK a UsoCfdi
  status       String    default("active")
  tenantId     String
  tenant       Tenant    @relation(fields: [tenantId], references: [id])
  createdAt    DateTime  @defaultNow()
  updatedAt    DateTime  @updatedAt
}

// --- CFDI Principal ---
model Cfdi {
  id               String    @id @default(uuid())
  uuid             String    @unique
  tipoComprobanteClave String   // FK a TipoComprobante
  folio            Int
  fecha            DateTime
  formaPagoClave   String?   // FK a FormaPago
  metodoPagoClave  String?   // FK a MetodoPago
  monedaClave      String    default("MXN")
  tipoCambio       Decimal?  // 12,6
  lugarExpedicion  Char(5)
  usoCfdiClave     String?   // FK a UsoCfdi
  subtotal         Decimal   default(0)
  descuento        Decimal   default(0)
  totalTraslados   Decimal   default(0)
  totalRetenciones Decimal   default(0)
  total            Decimal   default(0)
  status           String    default("draft")
  xmlPreStamp      Text?
  xmlStamped       Text?
  fechaTimbrado    DateTime?
  noCertificadoSat String?   @length(20)
  selloSat         Text?
  rfcProvCertif    String?   @length(13)
  idempotencyHash  String?   @unique @length(64)
  errorMessage     Text?
  tenantId        String
  tenant          Tenant    @relation(fields: [tenantId], references: [id])
  emisorId        String    // FK a Emisor
  receptorId      String    // FK a Receptor
  invoiceSerieId  String?   // FK a InvoiceSerie
  createdAt       DateTime  @defaultNow()
  updatedAt       DateTime  @updatedAt

  // Relaciones
  emisor          Emisor     @relation(fields: [emisorId], references: [id], onDelete: Cascade)
  receptor        Receptor   @relation(fields: [receptorId], references: [id], onDelete: Cascade)
  invoiceSerie    InvoiceSerie? @relation(fields: [invoiceSerieId], references: [id])
  conceptos       CfdiConcept[]
  relacionados    CfdiRelacionado[]
}

// --- Catálogos SAT ---

model TipoComprobante {
  clave    String    @primaryKey @length(5)
  descripcion String
  vigenciaInicio DateTime?
  vigenciaFin    DateTime?
  createdAt    DateTime @defaultNow()
  updatedAt    DateTime @updatedAt
}

model FormaPago {
  clave    String    @primaryKey @length(10)
  descripcion String
  vigenciaInicio DateTime?
  vigenciaFin    DateTime?
  createdAt    DateTime @defaultNow()
  updatedAt    DateTime @updatedAt
}

model MetodoPago {
  clave    String    @primaryKey @length(10)
  descripcion String
  vigenciaInicio DateTime?
  vigenciaFin    DateTime?
  createdAt    DateTime @defaultNow()
  updatedAt    DateTime @updatedAt
}

model UsoCfdi {
  clave    String    @primaryKey @length(10)
  descripcion String
  vigenciaInicio DateTime?
  vigenciaFin    DateTime?
  createdAt    DateTime @defaultNow()
  updatedAt    DateTime @updatedAt
}

model Impuesto {
  clave    String    @primaryKey @length(5)
  descripcion String
  vigenciaInicio DateTime?
  vigenciaFin    DateTime?
  createdAt    DateTime @defaultNow()
  updatedAt    DateTime @updatedAt
}

model TipoFactor {
  clave    String    @primaryKey @length(10)
  descripcion String
  vigenciaInicio DateTime?
  vigenciaFin    DateTime?
  createdAt    DateTime @defaultNow()
  updatedAt    DateTime @updatedAt
}

model ObjetoImp {
  clave    String    @primaryKey @length(5)
  descripcion String
  vigenciaInicio DateTime?
  vigenciaFin    DateTime?
  createdAt    DateTime @defaultNow()
  updatedAt    DateTime @updatedAt
}

model TipoRelacion {
  clave    String    @primaryKey @length(5)
  descripcion String
  vigenciaInicio DateTime?
  vigenciaFin    DateTime?
  createdAt    DateTime @defaultNow()
  updatedAt    DateTime @updatedAt
}

// --- Productos y Conceptos ---
model Producto {
  id           String    @id @default(uuid())
  claveProdServ String?   // FK a ClaveProdServ
  claveUnidad   String?   // FK a ClaveUnidad
  objetoImpClave String?   // FK a ObjetoImp
  descripcion  String
  precioUnitario Decimal
  codigoBarras   String?
  status       String    default("active")
  tenantId     String
  tenant       Tenant    @relation(fields: [tenantId], references: [id])
  createdAt    DateTime @defaultNow()
  updatedAt    DateTime @updatedAt

  // Relaciones
  claveProdServ  ClaveProdServ?
  claveUnidad    ClaveUnidad?
  objetoImp      ObjetoImp?
  impuestos      ProductoImp[]
  conceptos      CfdiConcept[]
}

model ClaveProdServ {
  clave    String    @primaryKey @length(20)
  descripcion String
  incluyeIva    String?
  incluyeIeps   String?
  complemento   String?
  vigenciaInicio DateTime?
  vigenciaFin    DateTime?
  createdAt    DateTime @defaultNow()
  updatedAt    DateTime @updatedAt
}

model ClaveUnidad {
  clave    String    @primaryKey @length(10)
  nombre      String
  descripcion Text?
  nota        Text?
  simbolo     String?
  vigenciaInicio DateTime?
  vigenciaFin    DateTime?
  createdAt    DateTime @defaultNow()
  updatedAt    DateTime @updatedAt
}

// --- Conceptos del CFDI ---
model CfdiConcept {
  id               String    @id @default(uuid())
  cfdiId           String
  productoId       String?   // FK a Producto
  claveProdServ    String    // FK a ClaveProdServ (inline o FK)
  claveUnidad      String    // FK a ClaveUnidad
  noIdentificacion String?   // UUID, parte, etc.
  descripcion      Text
  cantidad         Decimal
  valorUnitario    Decimal
  importe          Decimal
  descuento        Decimal   default(0)
  objetoImpClave   String    // FK a ObjetoImp
  orden            Int       default(0)
  cfdi             Cfdi      @relation(fields: [cfdiId], references: [id], onDelete: Cascade)
  producto        Producto?  @relation(fields: [productoId], references: [id])
  impuestos       CfdiConceptImp[]
  createdAt        DateTime  @defaultNow()
  updatedAt        DateTime  @updatedAt
}

model CfdiConceptImp {
  id                String @id @default(uuid())
  cfdiConceptoId String
  impuestoClave    String    // FK a Impuesto
  tipoFactor       String    // FK a TipoFactor
  base             Decimal
  tasaOCuota       Decimal   // 12,6
  importe          Decimal
  cfdiConcepto     CfdiConcept @relation(fields: [cfdiConceptoId], references: [id], onDelete: Cascade)
  impuesto         Impuesto   @relation(fields: [impuestoClave], references: [id])
  tipoFactorRel    TipoFactor @relation(fields: [tipoFactor], references: [id])
}

// --- Series de Facturación ---
model InvoiceSerie {
  id               String    @id @default(uuid())
  codigo           String    @unique @length(25)
  siguienteFolio   Int       default(1)
  activo           Boolean   default(true)
  emisorId         String
  tenantId         String
  tenant           Tenant    @relation(fields: [tenantId], references: [id])
  cfdis            Cfidi[]
  createdAt        DateTime @defaultNow()
  updatedAt        DateTime @updatedAt

  // Relaciones
  emisor          Emisor     @relation(fields: [emisorId], references: [id])
}

// --- Relacionados ---
model CfdiRelacionado {
  id               String @id @default(uuid())
  cfdiId           String
  tipoRelacionClave String   // FK a TipoRelacion
  uuidRelacionado   String
  cfdi             Cfdi      @relation(fields: [cfdiId], references: [id], onDelete: Cascade)
  tipoRelacion     TipoRelacion @relation(fields: [tipoRelacionClave], references: [id])
  createdAt        DateTime @defaultNow()
}

// --- Configuración de Empresa ---
model CompanyConfig {
  id          String @id @default(uuid())
  tenantId    String @unique
  tenant      Tenant @relation(fields: [tenantId], references: [id])
  rfcEmisor   String
  nombreCompleto String
  direccion   String
  telefono    String?
  email       String
  logotipo    String?
  createdAt   DateTime @defaultNow()
  updatedAt   DateTime @updatedAt
}
```

### 5.3 Migración de Datos (Laravel → Prisma)
| Tabla Laravel | Modelo Prisma | Observaciones |
|--------------|---------------|---------------|
| `users` | `User` | Mantener emails, passwords hash |
| `emisores` | `Emisor` | RFC único, datos fiscales |
| `receptores` | `Receptor` | RFC único, datos fiscales |
| `cfdis` | `Cfdi` | Transformar CFDI records |
| `invoice_series` | `InvoiceSerie` | Series con folio |
| `cfdi_conceptos` | `CfdiConcept` | Conceptos con producto |
| `productos` | `Producto` | Catálogo de productos |
| `claves_prod_serv` | `ClaveProdServ` | Catálogo SAT inline |
| `claves_unidad` | `ClaveUnidad` | Catálogo SAT inline |
| `tipos_comprobante` | `TipoComprobante` | Catálogo SAT (seed data) |
| `usos_cfdi` | `UsoCfdi` | Catálogo SAT (seed data) |
| `metodos_pago` | `MetodoPago` | Catálogo SAT (seed data) |
| `formas_pago` | `FormaPago` | Catálogo SAT (seed data) |
| `impuestos` | `Impuesto` | Catálogo SAT (seed data) |
| `tipos_factor` | `TipoFactor` | Catálogo SAT (seed data) |
| `objetos_imp` | `ObjetoImp` | Catálogo SAT (seed data) |
| `tipos_relacion` | `TipoRelacion` | Catálogo SAT (seed data) |
| `csds` | Eliminar o fusionar con Emisor | Certificados SAT |
| `currencies` | Agregar a CompanyConfig o modelo separado | Monedas |
| `countries` | Catálogo general | Países |
| `incoterms` | Catálogo general | Condiciones comercio |
| `states` | Catálogo general | Estados/Provincias |

### 5.4 Datos de Semilla (Seed) Prisma
- Catálogos SAT base (15 tablas catálogo)
- Administrador/root tenant
- Emisor de prueba
- Configuración de empresa

---

## 6. ESTRATEGIA DE MIGRACIÓN DEL MOTOR CFDI

### 6.1 Desafíos de Migración
- **Datos históricos:** 38 tablas con años de datos CFDI deben conservarse o migrarse selectivamente
- **Catálogos SAT vigentes:** Las claves SAT cambian; requiere validación contra versión actual SAT
- **Timbrado existente:** Integración FINKOK/SendFactura con contratos activos
- **UUIDs vs IDs auto-increment:** Cambio de esquema requiere remapeo

### 6.2 Estrategia de Migración Fásica

#### Fase 1: Dual Write (2-3 meses)
- Nueva API CONTA AGENT junto al Laravel existente
- Write a ambos sistemas simultáneamente
- Validar consistencia de datos
- No cortar flujo de producción

#### Fase 2: Read Bridge (1 mes)
- API CONTA AGENT como fuente de lectura
- Laravel mantiene write
- Sincronización de catálogos maestros

#### Fase 3: Cutover (2 semanas)
- Migrar writes a CONTA AGENT API
- Validar 30 días en paralelo
- Desactivar módulos Laravel no críticos

#### Fase 4: Decommission (1 mes)
- Desactivar routes Laravel no usadas
- Mantener solo modo lectura de emergencia
- Archivar migraciones antiguas

### 6.3 Estrategia de Migración de Datos Específica

#### CFDis (Comprobantes Fiscales)
```sql
-- Migración ejemplo: migrar cfdis a nuevo esquema
INSERT INTO conta_agent.cfdis (
  id, uuid, emisor_id, receptor_id, csd_id, invoice_serie_id,
  tipo_comprobante_clave, folio, fecha, forma_pago_clave,
  metodo_pago_clave, moneda_clave, tipo_cambio, lugar_expedicion,
  uso_cfdi_clave, subtotal, descuento, total_traslados, total_retenciones,
  total, status, uuid, no_certificado_sat, fecha_timbrado, sello_sat,
  rf_prov_certif, idempotency_hash, error_message, created_at, updated_at
)
SELECT 
  gen_random_uuid(),
  uuid,
  emisor_id, receptor_id, csd_id, invoice_serie_id,
  tipo_comprobante_clave, folio, fecha, forma_pago_clave,
  metodo_pago_clave, moneda_clave, tipo_cambio, lugar_expedicion,
  uso_cfdi_clave, subtotal, descuento, total_traslados, total_retenciones,
  total, status, uuid, no_certificado_sat, fecha_timbrado, sello_sat,
  rf_prov_certif, idempotency_hash, error_message, created_at, updated_at
FROM facturacionloop.cfdis;
```

#### Catálogos SAT (Small tables - re-seed from SAT actual)
- Descargar catálogos actualizados del SAT website
- Insertar en tablas: `tipo_comprobante`, `uso_cfdi`, `metodo_pago`, `forma_pago`, etc.
- Hacer validación contra versión CFDI actual

#### Datos de Tenant/Empresa
- Extraer datos de la primera empresa/despacho del sistema Laravel
- Crear registro `Tenant` en nueva BD
- Migrar usuarios con mapeo de roles

### 6.4 Validación y Aceptación
- **Test de integridad:** 100% de UUIDs mapeados sin colisiones
- **Test de timbrado:** 10 CFDI de prueba timbrados exitosos vía nueva API
- **Test de catálogos:** Todas las claves SAT mapeadas vs. versión actual
- **Test de rendimiento:** < 200ms por endpoint de consulta CFDI
- **Test de seguridad:** Headers HTTP, CORS, rate limiting operativos

---

## 7. SEGURIDAD, AUTENTICACIÓN Y AISLAMIENTO DE EMPRESAS

### 7.1 Modelos de Aislamiento Multi-Tenant
- **Tenant-level isolation:** Cada empresa/despacho tiene su propio `tenantId`
- **Data isolation:** Todas las queries filtran por `tenantId` automaticamente
- **Database strategy:** Misma BD, schemas diferentes O bases de datos separadas (por demanda)

### 7.2 Patrones de Autenticación
```
Arquitectura propuesta:
1. JWT Access Token (15min expiración)
2. Refresh Token (30 días, stored http-only cookie)
3. Estrategia "Remember Me" con JWT en cookies secure

Flujos:
- Login → JWT emitido + refresh token en cookie
- API routes → Validar JWT + tenantId
- WebSocket/Socket.io → Validar sesión por cookie
- Logout → Invalidar JWT + borrar refresh token cookie
```

### 7.3 Middleware de Seguridad (Express Example)
```javascript
// middleware/auth.js
export const authenticate = async (req, res, next) => {
  try {
    const token = req.headers.authorization?.replace('Bearer ', '');
    if (!token) return res.status(401).json({ error: 'Acceso no autorizado' });
    
    const payload = jwt.verify(token, process.env.JWT_SECRET);
    req.user = await User.findUnique({ where: { id: payload.userId } });
    req.tenant = await Tenant.findUnique({ where: { id: payload.tenantId } });
    
    if (!req.user || !req.user.active) {
      return res.status(403).json({ error: 'Usuario inactivo' });
    }
    
    next();
  } catch (error) {
    res.status(401).json({ error: 'Token inválido' });
  }
};

// middleware/tenant.js
export const requireTenant = async (req, res, next) => {
  const tenantId = req.params.tenantId || req.body.tenantId || req.headers['x-tenant-id'];
  if (!tenantId) return res.status(400).json({ error: 'ID de tenant requerido' });
  
  req.tenant = await Tenant.findUnique({ where: { id: tenantId } });
  if (!req.tenant) return res.status(404).json({ error: 'Tenant no encontrado' });
  
  next();
};
```

### 7.4 Aislamiento de Datos por Tenant
- **Query pattern:** `.where({ tenantId })` en todas las operaciones
- **Row-level security:** PostgreSQL RLS policies por tenant
- **Acesso cross-tenant:** Denegado por default, whitelist explícita para reportes/admin

### 7.5 Permisos por Rol
| Rol | Permisos |
|-----|----------|
| `admin` | Todo acceso, configuración de empresa, gestión de usuarios |
| `despacho` | Gestionar own emisores, receptores, CFDI propios |
| `contable` | Generar CFDI, ver propios, editar conceptos |
| `usuario_básico` | Ver solo propios, sin permisos de configuración |

### 7.6 Seguridad Adicional
- **Rate limiting** por tenant y IP (100 req/min por tenant)
- **Input validation** con Zod schemas para todos los endpoints
- **Helmet middleware** para headers HTTP security
- **CORS configurado** solo-orígenes permitidos
- **Password policies** mínimo 8 caracteres, 1 mayúscula, 1 número
- **Secret management** via .env + secret management service production

---

## 8. PLAN DE IMPLEMENTACIÓN POR FASES CRITERIOS DE ACEPTACIÓN

### Fase 0: Preparación (2 semanas)
| Hito | Descripción | Criterio de Aceptación |
|------|-------------|----------------------|
| 0.1 | Repositorio limpio, sin cambios al Laravel actual | `git status` sin archivos modificados en main |
| 0.2 | Documentación de auditoría completada | `AGENT_AUDIT_MASTER.md` completado y revisado |
| 0.3 | Entorno Docker limpio levantado | `docker-compose up -d` funciona services base |
| 0.4 | Schema Prisma inicial creado | `prisma/schema.prisma` válido, `npx prisma migrate dev --create-only` |

### Fase 1: Infraestructura Base (3 semanas)
| Hito | Descripción | Criterio de Aceptación |
|------|-------------|----------------------|
| 1.1 | Docker CONTA AGENT API levantado | Contenedor Node/Express en puerto 3000 |
| 1.2 | Conexión PostgreSQL funcionando | Prisma client conectado a DB |
| 1.3 | Schema Prisma migrado a BD | Tablas create exitosas sin errores |
| 1.4 | Catálogos SAT seed inicial | 15 catálogos poblados con datos actuales |
| 📋 **Criterio:** API responde `GET /health` con 200 |

### Fase 2: Autenticación y Multi-Tenant (3 semanas)
| Hito | Descripción | Criterio de Aceptación |
|------|-------------|----------------------|
| 2.1 | Sistema de login/JWT implementado | POST /api/auth/login retorna token + user |
| 2.2 | Middleware de tenant activo | Todas las routes filtran por tenantId |
| 2.3 | Roles y permisos operativos | Admin, despacho, contable tienen accesos diferenciados |
| 2.4 | Refresh token flow | Rotación de tokens funcional |
| 📋 **Criterio:** Login con credenciales migradas funciona end-to-end |

### Fase 3: Módulo CFDI Básico (4 semanas)
| Hito | Descripción | Criterio de Aceptación |
|------|-------------|----------------------|
| 3.1 | Endpoint generar CFDI `POST /api/cfdis` | Recibe datos, retorna UUID temporal |
| 3.2 | Endpoint consultar CFDI `GET /api/cfdis/:uuid` | Retorna estructura completa |
| 3.3 | Catálogos SAT consultables | GET /api/catalogos/* retorna datos correctos |
| 3.4 | Validación XML pre-stamp | XML generado sin errores de sintaxis |
| 📋 **Criterio:** CFDI completo generable y consultable |

### Fase 4: Portales Integrados (6 semanas)
| Hito | Descripción | Criterio de Aceptación |
|------|-------------|----------------------|
| 4.1 | Portal Contable (CRUD emisores/receptores) | Interfaz funcional, CRUD completo |
| 4.2 | Portal Empresarial (gestión CFDI) | Listado, filtrado, timbrado desde UI |
| 4.3 | Responsive design móvil | UI usable en móvil 375px y desktop 1440px |
| 4.4 | Navegación entre portales | Mismo auth, contexto de tenant preservado |
| 📋 **Criterio:** Ambos portales operativos independientemente |

### Fase 5: Integraciones y API Pública (4 semanas)
| Hito | Descripción | Criterio de Aceptación |
|------|-------------|----------------------|
| 5.1 | Integración SendFactura | Envío de CFDI al servicio externo |
| 5.2 | Integración FINKOK Timbrado | Timbrado SAT exitoso test |
| 5.2 | Webhooks para estatus CFDI | Recibe notificaciones de timbrado |
| 5.3 | API pública documentación | Swagger/OpenAPI generado y publicado |
| 📋 **Criterio:** Integraciones externas funcionales validadas |

### Fase 6: Optimización y Desmantelamiento Laravel (6 semanas)
| Hito | Descripción | Criterio de Aceptación |
|------|-------------|----------------------|
| 6.1 | Dual write completado | 90+ días escribiendo en ambos sistemas |
| 6.2 | Lectura solo Laravel desactivado | Flujo 100% en CONTA AGENT API |
| 6.3 | Test de retrocompatibilidad | Datos históricos accesibles |
| 6.4 | Archivado Laravel | Repositorio tagged, código fuente guardado |
| 📋 **Criterio:** Laravel en modo mantenimiento solo, CONTA AGENT producción |

### Fase 7: Cierre y Documentación (2 semanas)
| Hito | Descripción | Criterio de Aceptación |
|------|-------------|----------------------|
| 7.1 | Documentación API completa | OpenAPI 3.0 specification |
| 7.2 | Manual de operaciones | Guía de despliegue, backup, recovery |
| 7.3 | Capacitación equipo | Sesiones de uso del nuevo sistema |
| 7.4 | Wakeup call a 30 días | Verificar estabilidad post-migración |
| 📋 **Criterio:** Equipo competent en nueva plataforma |

---

## 9. RIESGOS Y MITIGACIONES

| Riesgo | Probabilidad | Impacto | Mitigación |
|--------|-------------|---------|------------|
| Pérdida de datos históricos | Baja | Crítico | Backup completo antes de migrar, dual write 60 días |
| Incompatibilidad catálogos SAT | Media | Alto | Validar contra versión actual SAT, mantener wrapper de compatibilidad |
| Resistencia equipo al cambio | Media | Medio | Capacitación Fase 7, timeline claro, rollback siempre disponible |
| Performance bajo carga | Baja | Alto | Load testing Fase 4, optimización de índices, connection pooling |
| Tiempo de proyecto se extiende | Alta | Medio | Fases con criterios claros, "minimum viable product" por fase |
| Fallo en integración external (SendFactura/FINKOK) | Media | Alto | Entornos de test aislados, contratos mantener mientras migra |

---

## 10. PRÓXIMOS PASOS INMEDIATOS

1. **Firmar y validar** este documento como base del proyecto
2. **Programar session de kickoff** con equipo técnico
3. **Crear repositorio branch** `conta-agent-v2` aislado del Laravel actual
4. **Configurar entorno Docker** base para Node + Prisma + PostgreSQL
5. **Dar inicio Fase 0** con equipo de 2-3 desarrolladores
6. **Semanal:** Revisión de avances contra criterios de aceptación

**Fecha de inicio:** [Por definir]
**Responsable:** Equipo CONTA AGENT técnico
**Estimación total:** 24 semanas (6 meses) para plataforma completa

---
*Documento generado como parte de la Auditoría Maestra para IA investigadora.
*No modificar sistema Laravel actual hasta completar Fase 6 criterios de aceptación.
*Todas las decisiones arquitectónicas sujetas a validación técnica y aprobación del comité.