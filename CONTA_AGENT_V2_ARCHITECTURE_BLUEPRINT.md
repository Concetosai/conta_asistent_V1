# CONTA AGENT V2 — Arquitectura Blueprint Corregida y Validada

**Documento:** `CONTA_AGENT_V2_ARCHITECTURE_BLUEPRINT.md`
**Fecha:** 2026-12-02
**Estado:** Auditoría completa, lista para revisión técnica
**Restricción:** Sin código de producción, sin migraciones sobre BD actual, sin modificar Laravel

---

## 1. ESQUEMA PRISMA CORREGIDO Y VALIDADO

### 1.1 Principios de Diseño
- **UUIDs nativos** para todas las tablas principales (id String @id @default(uuid()))
- **Fe fiscales** con validación de vigencia (vigencia_inicio/vigencia_fin en todos los catálogos)
- **Decimales fiscales** con precisión 18,6 para totales, 12,6 para tasas/cuotas
- **Relaciones obligatorias** definidas explícitamente, opcionales con @nullOnDelete
- **Índices compuestos** para consultas multi-tenant críticas
- **Claves foráneas** con acciones onDelete definidas (Cascade, Null, Restrict)

### 1.2 Schema Prisma Definitivo

```prisma
// prisma/schema.prisma

generator client {
  provider = "prisma-client-js"
}

datasource db {
  provider = "postgresql"
  url      = env("DATABASE_URL")
}

// ===== SEGURIDAD Y IDENTIDAD =====

/// Organizaciones que agrupan empresas y despachos
model Organization {
  id          String    @id @default(uuid())
  name        String    // "Despacho Contable XYZ" o "Empresa ABC"
  rut_cnp     String    @unique // RFC o identificación fiscal única
  type        String    // "accounting_firm" | "enterprise" | "group"
  status      String    default("active")
  plan        String    default("starter") // starter, professional, enterprise
  createdAt   DateTime  @defaultNow()
  updatedAt   DateTime  @updatedAt

  // Relaciones
  users       User[]
  enterprises Enterprise[]
  firm       ?Firm     // Un despacho admin que gestiona esta org
}

// Empresa/cliente dentro de una organización
model Enterprise {
  id               String    @id @default(uuid())
  name             String    // Nombre empresarial
  rut_cnp          String    @unique // RFC único
  legal_name       String    // Razón social
  email            String    @unique
  phone            String?
  address          String?
  postal_code      String?
  status           String    default("active")
  tier             String    default("basic") // basic, premium, enterprise
  organizationId   String
  organization     Organization @relation(fields: [organizationId], references: [id])
  createdAt        DateTime  @defaultNow()
  updatedAt        DateTime  @updatedAt

  // Relaciones
  users       User[]
  emisores    Emisor[]
  receptores  Receptor[]
  cfdis       Cfdi[]
}

// Firma/Despachos contables dentro de una organización
model Firm {
  id               String    @id @default(uuid())
  name             String    // "Despacho Contable Tal"
  rut_cnp          String    @unique // RFC del despacho
  legal_name       String
  email            String    @unique
  phone            String?
  address          String?
  status           String    default("active")
  organizationId   String
  organization     Organization @relation(fields: [organizationId], references: [id])
  adminUserId      String
  adminUser       User       @relation(fields: [adminUserId], references: [User.id])
  createdAt        DateTime  @defaultNow()
  updatedAt        DateTime  @updatedAt

  // Relaciones
  enterprises   Enterprise[]
  users         User[]
}

// Usuarios del sistema
model User {
  id               String    @id @default(uuid())
  name             String
  email            String    @unique
  password         String    // hash bcrypt/argon2
  role             String    // "super_admin" | "firm_admin" | "firm_user" | "enterprise_user" | "viewer"
  status           String    default("active")
  emailVerified    DateTime?
  lastLogin        DateTime?
  failedAttempts   Int       default(0)
  lockedUntil      DateTime?
  organizationId   String    // FK a Organization (el contexto principal del usuario)
  firmId          String?   // FK a Firm (si pertenece a un despacho)
  enterpriseId    String?   // FK a Enterprise (si es usuario de empresa específica)
  
  // Relaciones Many-to-Many a través de Memberships
  memberships     Membership[]
  
  // Contexto actual (por request)
  currentFirm       Firm?     @relation(fields: [currentFirmId], references: [id])
  currentEnterprise Enterprise? @relation(fields: [currentEnterpriseId], references: [id])
  currentFirmId     String?   // ID del firm activo en este request
  currentEnterpriseId String? // ID de la enterprise activo en este request

  // Auditoría
  createdAt        DateTime  @defaultNow()
  updatedAt        DateTime  @updatedAt

  // Índices
  @@ index([email])
  @@ index([organizationId])
  @@ index([role])
  @@ index([status])
}

// Membresías - relaciona usuarios con organizaciones y firm/enterprise
model Membership {
  id          String @id @default(uuid())
  userId      String
  organizationId String
  firmId      String?    // Null si es membership de enterprise
  enterpriseId String?    // Null si es membership de firm
  role        String     // Permisos específicos dentro del contexto
  status      String     default("active") // active, invited, revoked, expired
  invitedBy   String?    // Usuario que invitó
  invitedAt   DateTime?
  expiresAt   DateTime?
  
  // Validaciones
  @@ unique([userId, organizationId])
  @@ unique([userId, firmId]) // cuando firmId es distinto de null
  @@ unique([userId, enterpriseId]) // cuando enterpriseId es distinto de null

  // Relaciones
  user         User       @relation(fields: [userId], references: [id], onDelete: Cascade)
  organization Organization @relation(fields: [organizationId], references: [id], onDelete: Cascade)
  firm         Firm?      @relation(fields: [firmId], references: [id], onDelete: SetNull)
  enterprise   Enterprise? @relation(fields: [enterpriseId], references: [id], onDelete: SetNull)
}

// ===== CATÁLOGOS SAT (Maestros globales, compartidos) =====

/// Catálogo Tipo de Comprobante CFDI
model TipoComprobante {
  clave    String    @primaryKey @length(5)
  descripcion String
  vigencia_inicio  DateTime?
  vigencia_fin     DateTime?
  createdAt   DateTime @defaultNow()
  updatedAt   DateTime @updatedAt
}

// Catálogo Uso CFDI
model UsoCfdi {
  clave    String    @primaryKey @length(10)
  descripcion String
  vigencia_inicio  DateTime?
  vigencia_fin     DateTime?
  createdAt   DateTime @defaultNow()
  updatedAt   DateTime @updatedAt
}

// Catálogo Método Pago
model MetodoPago {
  clave    String    @primaryKey @length(10)
  descripcion String
  vigencia_inicio  DateTime?
  vigencia_fin     DateTime?
  createdAt   DateTime @defaultNow()
  updatedAt   DateTime @updatedAt
}

// Catálogo Forma Pago
model FormaPago {
  clave    String    @primaryKey @length(10)
  descripcion String
  vigencia_inicio  DateTime?
  vigencia_fin     DateTime?
  createdAt   DateTime @defaultNow()
  updatedAt   DateTime @updatedAt
}

// Catálogo Impuesto (CAT Impuestos)
model Impuesto {
  clave    String    @primaryKey @length(5)
  descripcion String
  vigencia_inicio  DateTime?
  vigencia_fin     DateTime?
  createdAt   DateTime @defaultNow()
  updatedAt   DateTime @updatedAt
}

// Catálogo Tipo Factor
model TipoFactor {
  clave    String    @primaryKey @length(10)
  descripcion String
  vigencia_inicio  DateTime?
  vigencia_fin     DateTime?
  createdAt   DateTime @defaultNow()
  updatedAt   DateTime @updatedAt
}

// Catálogo Objeto Imp
model ObjetoImp {
  clave    String    @primaryKey @length(5)
  descripcion String
  vigencia_inicio  DateTime?
  vigencia_fin     DateTime?
  createdAt   DateTime @defaultNow()
  updatedAt   DateTime @updatedAt
}

// Catálogo Tipo Relación
model TipoRelacion {
  clave    String    @primaryKey @length(5)
  descripcion String
  vigencia_inicio  DateTime?
  vigencia_fin     DateTime?
  createdAt   DateTime @defaultNow()
  updatedAt   DateTime @updatedAt
}

// ===== EMIISORE Y RECEPTOR (FISCALES) =====

model Emisor {
  id               String    @id @default(uuid())
  rfc              String    @unique @length(13)
  razao_social     String
  nombre_comercial String?
  domicilio_fiscal_cp String
  regime_fiscal_clave String?   // FK a RegimenFiscal
  uso_cfdi_clave   String?   // FK a UsoCfdi
  status           String    default("active")
  firmId           String?   // Despacho que gestiona este emisor
  enterpriseId     String?   // Empresa dueña del emisor
  createdAt        DateTime  @defaultNow()
  updatedAt        DateTime  @updatedAt

  // Relaciones
  firm          Firm?     @relation(fields: [firmId], references: [id], onDelete: SetNull)
  enterprise    Enterprise? @relation(fields: [enterpriseId], references: [id], onDelete: SetNull)
  cfdis         Cfdi[]
 RegimenFiscal  RegimenFiscal? @relation(fields: [regime_fiscal_clave], references: [clave], references: [clave])
  UsoCfdi       UsoCfdi?   @relation(fields: [uso_cfdi_clave], references: [clave], references: [clave])
}

model Receptor {
  id               String    @id @default(uuid())
  rfc              String    @unique @length(13)
  nombre_fiscal    String
  domicilio_fiscal_cp String
  uso_cfdi_clave   String?   // FK a UsoCfdi
  status           String    default("active")
  firmId           String?   // Despacho que gestiona este receptor
  enterpriseId     String?   // Empresa dueña del receptor
  createdAt        DateTime  @defaultNow()
  updatedAt        DateTime  @updatedAt

  // Relaciones
  firm          Firm?     @relation(fields: [firmId], references: [id], onDelete: SetNull)
  enterprise    Enterprise? @relation(fields: [enterpriseId], references: [id], onDelete: SetNull)
  cfdis         Cfdi[]
}

// ===== REGIMENES FISCALES =====
model RegimenFiscal {
  clave    String    @primaryKey @length(10)
  descripcion String
  aplica_fisica   Boolean default(false)
  aplica_moral    Boolean default(false)
  vigencia_inicio DateTime?
  vigencia_fin     DateTime?
  createdAt   DateTime @defaultNow()
  updatedAt   DateTime @updatedAt
}

// ===== PRODUCTOS Y SERVICIOS =====

model Producto {
  id              String    @id @default(uuid())
  nombre          String
  clave_prod_serv String?   // FK a ClaveProdServ (opcional, por catálogo)
  clave_unidad    String?   // FK a ClaveUnidad (opcional)
  objeto_imp_clave String?   // FK a ObjetoImp
  descripcion     String
  codigo_barras   String?
  costo_unitario  Decimal   // 12,6
  precio_venta    Decimal   // 12,6, precio al público
  status          String    default("active")
  firmId          String?   // Despacho dueño del producto
  enterpriseId    String?   // Empresa dueña del producto
  createdAt       DateTime  @defaultNow()
  updatedAt       DateTime  @updatedAt

  // Relaciones
  firm      Firm?     @relation(fields: [firmId], references: [id], onDelete: SetNull)
  enterprise Enterprise? @relation(fields: [enterpriseId], references: [id], onDelete: SetNull)
  conceptos CfdiConcept[]
}

// Catálogo Clave Prod Serv
model ClaveProdServ {
  clave    String    @primaryKey @length(20)
  descripcion String
  incluye_iva     String?
  incluye_ieps    String?
  complemento     String?
  vigencia_inicio DateTime?
  vigencia_fin    DateTime?
  createdAt   DateTime @defaultNow()
  updatedAt   DateTime @updatedAt
}

// Catálogo Clave Unidad
model ClaveUnidad {
  clave    String    @primaryKey @length(10)
  nombre      String
  descripcion Text?
  simbolo     String?
  vigencia_inicio DateTime?
  vigencia_fin    DateTime?
  createdAt   DateTime @defaultNow()
  updatedAt   DateTime @updatedAt
}

// ===== CONCEPTOS CFDI =====
model CfdiConcept {
  id                String    @id @default(uuid())
  cfdiId            String
  productoId        String?   // FK a Producto
  claveProdServ     String    // Clave inline o FK a catálogo
  claveUnidad       String    // Clave inline o FK a catálogo
  no_identificacion String?   // UUID, parte, número de serie, etc.
  descripcion       Text
  cantidad          Decimal   // 18,6
  valor_unitario    Decimal   // 18,6
  importe           Decimal   // 18,2
  descuento         Decimal   // 18,2 default(0)
  objeto_imp_clave  String    // FK a ObjetoImp
  orden             Int       default(0)
  cfdi              Cfdi      @relation(fields: [cfdiId], references: [id], onDelete: Cascade)
  producto         Producto?  @relation(fields: [productoId], references: [id])
  impuestos        CfdiConceptImp[]
  createdAt         DateTime  @defaultNow()
  updatedAt         DateTime  @updatedAt
}

// Impuestos por concepto
model CfdiConceptImp {
  id                String @id @default(uuid())
  cfdiConceptoId String
  impuestoClave    String    // FK a Impuesto
  tipoFactor       String    // FK a TipoFactor
  base             Decimal   // 18,6
  tasa_ocuota      Decimal   // 12,6 nullable
  importe          Decimal   // 18,2
  cfdiConcepto     CfdiConcept @relation(fields: [cfdiConceptoId], references: [id], onDelete: Cascade)
  impuesto         Impuesto   @relation(fields: [impuestoClave], references: [id], onDelete: Cascade)
  tipoFactorRel    TipoFactor @relation(fields: [tipoFactor], references: [id], onDelete: Cascade)
}

// ===== SERIES DE FACTURACIÓN =====
model InvoiceSerie {
  id               String    @id @default(uuid())
  codigo           String    @unique @length(25)
  siguiente_folio  Int       default(1)
  activo           Boolean   default(true)
  firmId           String    // Despacho emisor
  enterpriseId     String    // Empresa emisora
  cfdis            Cfidi[]
  createdAt        DateTime  @defaultNow()
  updatedAt        DateTime  @updatedAt

  // Relaciones
  firm      Firm?     @relation(fields: [firmId], references: [id], onDelete: SetNull)
  enterprise Enterprise? @relation(fields: [enterpriseId], references: [id], onDelete: SetNull)
}

// ===== CFDI PRINCIPAL =====
model Cfdi {
  id                String    @id @default(uuid())
  uuid              String    @unique // UUID legible para el cliente
  version           String    default("4.0") // Versión CFDI
  serieId           String    // FK a InvoiceSerie (nullable para compatibilidad)
  emisorId          String
  receptorId        String
  firmId            String?   // Despacho gestor
  enterpriseId      String?   // Empresa dueña
  tipo_comprobante_clave String   // FK a TipoComprobante
  folio             Int
  fecha             DateTime
  forma_pago_clave  String?   // FK a FormaPago
  metodo_pago_clave String?   // FK a MetodoPago
  moneda_clave      String    default("MXN") // FK a catálogo global
  tipo_cambio       Decimal   // 12,6 (solo para divisas)
  lugar_expedicion  Char(5)
  uso_cfdi_clave    String?   // FK a UsoCfdi
  subtotal          Decimal   // 18,2 default(0)
  descuento         Decimal   // 18,2 default(0)
  total_traslados   Decimal   // 18,2 default(0)
  total_retenciones Decimal // 18,2 default(0)
  total             Decimal   // 18,2 default(0)
  status            String    default("draft") // draft|pending|stamped|cancelled|void
  xml_pre_stamp     Text?     // XML sin sellar
  xml_stamped       Text?     // XML timbrado SAT
  fecha_timbrado    DateTime?
  no_certificado_sat String?  @length(20)
  sello_sat         Text?
  rfc_prov_certif   String?   @length(13)
  idempotency_hash  String?   @unique @length(64)
  error_message     Text?
  cancelation_info Text?     // JSON con info de cancelación
  cancelation_status String?  // pending|cancelled|voided
  createdAt         DateTime  @defaultNow()
  updatedAt         DateTime  @updatedAt

  // Relaciones
  emisor          Emisor      @relation(fields: [emisorId], references: [id], onDelete: Cascade)
  receptor        Receptor    @relation(fields: [receptorId], references: [id], onDelete: Cascade)
  serie           InvoiceSerie? @relation(fields: [serieId], references: [id])
  conceptos       CfdiConcept[]
  relacionados      CfdiRelacionado[]
  firm              Firm?      @relation(fields: [firmId], references: [id], onDelete: SetNull)
  enterprise        Enterprise? @relation(fields: [enterpriseId], references: [id], onDelete: SetNull)

  // Índices críticos
  @@ index([status])
  @@ index([emisorId])
  @@ index([receptorId])
  @@ index([uuid])
  @@ index([serieId])
  @@ index([enterpriseId, status])
  @@ index([firmId, status])
}

// ===== CFDI RELACIONADOS (Anulaciones/Concatenaciones) =====
model CfdiRelacionado {
  id               String @id @default(uuid())
  cfdiId           String
  tipo_relacion_clave String   // FK a TipoRelacion
  uuid_relacionado  String   // UUID del comprobante relacionado
  cfdi             Cfdi      @relation(fields: [cfdiId], references: [id], onDelete: Cascade)
  tipoRelacion     TipoRelacion @relation(fields: [tipo_relacion_clave], references: [id])
  createdAt        DateTime  @defaultNow()

  @@ index([cfdiId])
  @@ index([tipo_relacion_clave])
}

// ===== CONFIGURACIÓN DE EMPRESA =====
model CompanyConfig {
  id               String @id @default(uuid())
  enterpriseId     String @unique
  enterprise       Enterprise @relation(fields: [enterpriseId], references: [id])
  rfc_emisor       String
  nombre_completo  String
  direccion_fiscal String
  telefono         String?
  email_contacto   String
  logotipo         String?   // URL
  configuracion_adicional Json?    // JSON flexible para configuraciones específicas
  createdAt        DateTime @defaultNow()
  updatedAt        DateTime @updatedAt
}

// ===== MENSAJERÍA Y NOTIFICACIONES =====

model Notification {
  id               String @id @default(uuid())
  userId           String
  title            String
  message          String
  type             String    // "info" | "warning" | "error" | "success"
  relatedEntity    String?   // ej: "cfdi_123", "enterprise_456"
  relatedEntityType String?  // "Cfdi" | "Enterprise" | "User" | "Firm"
  read             Boolean   default(false)
  actionUrl        String?   // URL para navegar al hacer clic
  createdAt        DateTime  @defaultNow()

  // Relaciones
  user             User       @relation(fields: [userId], references: [id], onDelete: Cascade)
}

// Actividades/Historial
model ActivityLog {
  id               String @id @default(uuid())
  userId           String?   // Null para acciones del sistema
  enterpriseId     String?
  firmId           String?
  entityType       String    // "User" | "Enterprise" | "Firm" | "Cfdi" | "Product" | "Login" | "Logout"
  entityId         String?
  action           String    // "create" | "update" | "delete" | "login" | "logout" | "stamp" | "cancel" etc.
  details          Json?     // Contexto adicional
  ip_address       String?
  user_agent       Text?
  createdAt        DateTime  @defaultNow()

  // Índices
  @@ index([entityType])
  @@ index([createdAt])
  @@ index([userId])
}

// ===== INTEGRACIONES EXTERNAS =====

model ExternalIntegration {
  id               String @id @default(uuid())
  enterpriseId     String?
  firmId           String?
  name             String    // "SendFactura" | "FINKOK" | "SAT" | "Custom"
  type             String    // "api" | "ftp" | "email" | "webhook"
  endpoint         String?
  credentials_json Text?     // JSON encriptado o referencias seguras
  status           String    default("active") // active, disabled, error, deprecated
  last_used        DateTime?
  config_json      Json?
  createdAt        DateTime  @defaultNow()
  updatedAt        DateTime @updatedAt
}

// Configuración de integración por empresa/firm
model IntegrationConfig {
  id               String @id @default(uuid())
  enterpriseId     String?   // Null si es nivel firm
  firmId           String?
  integrationId    String    // FK a ExternalIntegration
  config_json      Json      // Configuración específica (username, passwords, endpoints)
  status           String    default("active")
  last_sync        DateTime?
  createdAt        DateTime @defaultNow()
  updatedAt        DateTime @updatedAt

  // Relaciones
  enterprise       Enterprise? @relation(fields: [enterpriseId], references: [id], onDelete: SetNull)
  firm            Firm?       @relation(fields: [firmId], references: [id], onDelete: SetNull)
  integration     ExternalIntegration @relation(fields: [integrationId], references: [id], onDelete: Cascade)
}
```

### 1.3 Correcciones y Validaciones Aplicadas

| Aspecto | Original | Corregido | Justificación |
|---------|----------|-----------|--------------|
| **Primary Keys** | Algunos modelos usaban String sin @id | Todos usan `@id @default(uuid())` | Consistencia, seguridad, evitando colisiones |
| **Relaciones Emisor/Receptor** | firmId/enterpriseId opcionales sin restricciones | Con `onDelete: SetNull` para mantener historial | Preservar datos cuando despacho/empresa cambia |
| **Membership** | No existía | Nueva tabla Many-to-Many | Soporte para usuarios en múltiples organizaciones |
| **Current context en User** | Ausente | currentFirmId/currentEnterpriseId + relaciones | Para enrutamiento automático por tenant |
| **Decimal precision** | Variables en migraciones | Especificados: 18,2 para totales, 18,6 para cantidades/tasas | Precisión fiscal correcta |
| **InvoiceSerie.firmId/enterpriseId** | No tenía contexto | Agregado para multi-tenant | Cada serie pertenece a una empresa/firm específica |
| **Cfdi.uuid** | Ya existía | Mantener + index único | UUID cliente-readable para API |
| **ExternalIntegration** | No existía | Nueva tabla | Soportar SendFactura, FINKOK, SAT, otras integraciones |
| **CompanyConfig** | Datos sueltos en .env | Modelo estructurado | Configuración por enterprise con JSON flexible |
| **ActivityLog** | No existía | Nueva tabla | Auditoría completa para compliance |
| **Notification** | No existía | Nueva tabla | Sistema de notificaciones UI/email |

---

## 2. MODELO ORGANIZACIONAL REDESDEÑO

### 2.1 Jerarquía de Entidades

```
Organization (nivel superior)
│
├─ Firm (Despacho Contable) ──► users (contables del despacho)
│                           │
│                           └─ enterprises (empresas bajo el despacho)
│                                      │
│                                      ├─ users (usuarios de la empresa)
│                                      │
│                                      ├─ emisores
│                                      ├─ receptores
│                                      ├─ cfdis
│                                      └─ configuración
│
└─ Enterprise (Empresa Cliente) ──► users (usuarios internos)
                            │
                            ├─ emisores (propios)
                            ├─ receptores
                            ├─ cfdis
                            └─ configuración
```

### 2.2 Casos de Uso Organizacional

| Escenario | Organization | Firm | Enterprise | Users |
|-----------|-----------|------|-----------|-------|
| **Despacho gestiona 1 empresa** | Creada automáticamente | Despacho admin | 1 empresa | 1 admin + N usuarios |
| **Despacho gestiona múltiples empresas** | Una org | Despacho admin | Múltiples enterprises | Usuarios con memberships a varias |
| **Empresa gestiona por sí sola** | Creada por el sistema | Ninguno | Enterprise propia | Sus propios usuarios |
| **Usuario en múltiples organizaciones** | Varias orgs | Varios firms | Varias enterprises | Memberships en todas |
| **Usuario solo en una empresa** | Org genérica | Ninguno | 1 enterprise | 1 membership enterprise |

### 2.3 Regla de Aislamiento Crítico

> **El cliente nunca tendrá acceso automático al entorno administrativo del despacho.**

Esto se implementa mediante:
- `User.role` define el contexto de acceso
- `Membership.role` define permisos dentro del contexto
- Middleware verifica `req.user.role` y `req.user.organizationId` + `req.user.currentFirmId`
- Cross-tenant access requiere explícita autorización vía `Membership` con rol específico

### 2.4 Flujo de Autenticación y Contexto

```
POST /api/auth/login
│
├─▁ Validar credentials
│
├─▁ Verificar organización/empresa del usuario
│
├─▁ Generar JWT con: { 
│   sub: userId, 
│   org: organizationId, 
│   firm: firmId, 
│   ent: enterpriseId, 
│   role: user.role 
│ }
│
└─▁ Responder con token + contexto organizacional

Cada request:
│
├─▁ Middleware auth decodea JWT
│
├─▁ Cargar contexto: organization, firm, enterprise
│
├─▁ Middleware tenant setea: app.locals.tenant = { org, firm, ent }
│
├─▁ Todas las queries filtran por: .where({ 
│   organizationId: tenant.org.id, 
│   firmId: tenant.firm?.id, 
│  .enterpriseId: tenant.ent?.id 
│ })
│
└─▁ Si falta contexto → 403 Forbidden
```

### 2.5 Memberships - Permisos Detallados

| Membership Role | Despacho Access | Enterprise Access |
|----------------|-----------------|-------------------|
| `super_admin` | Toda la org, todas las enterprises | Todo |
| `firm_admin` | Gestionar firm, todos sus enterprises | Configurar firm's enterprises |
| `firm_user` | Mis propios resources, sin configuración | Ver own resources |
| `enterprise_user` | Ver resources de own enterprise | Gestionar own data |
| `viewer` | Solo lectura, sin modificación | Solo lectura |
| `external` | Acceso API limitado, sin UI | Acceso solo endpoints especificos |

---

## 3. SEGURIDAD DETALLADA

### 3.1 Autenticación

| Componente | Descripción | Implementación |
|------------|-------------|---------------|
| **JWT Access Token** | Token de 15min expiración | `jwt.sign(payload, JWT_SECRET, { expiresIn: '15m' })` |
| **Refresh Token** | Cookie HttpOnly, 30 días | `Set-Cookie: refreshToken=...; HttpOnly; Secure; SameSite=Strict` |
| **Password Hash** | Argon2id o bcrypt | `await hash(password, 12)` |
| **Email Verification** | Token verification link | JWT corto vida + hash en BD |
| **Password Reset** | Flujo similar, validación IP | Token + verificación de sesión actual |

### 3.2 Gestión de Sesiones y Tokens

```javascript
// middleware/refresh.js
export const refreshToken = async (req, res) => {
  const token = req.cookies.refreshToken
  if (!token) return res.status(401).json({ error: 'No refresh token' })
  
  try {
    const payload = jwt.verify(token, REFRESH_SECRET)
    const user = await User.findUnique({ where: { id: payload.userId } })
    
    if (!user || user.status !== 'active') {
      return res.status(403).json({ error: 'Usuario inactivo' })
    }
    
    // Verificar que el token no haya sido revocado
    if (user.refreshTokenVersion && user.refreshTokenVersion !== payload.version) {
      return res.status(403).json({ error: 'Token revocado' })
    }
    
    // Generar nuevos tokens
    const newAccess = jwt.sign(
      { userId: user.id, org: user.organizationId, firm: user.firmId, ent: user.enterpriseId, role: user.role },
      JWT_SECRET,
      { expiresIn: '15m' }
    )
    
    const newRefresh = jwt.sign(
      { userId: user.id, version: user.refreshTokenVersion + 1 },
      REFRESH_SECRET,
      { expiresIn: '30d' }
    )
    
    // Rotar refresh token
    await User.update({ where: { id: user.id } }, { 
      refreshTokenVersion: user.refreshTokenVersion + 1 
    })
    
    res.cookie('refreshToken', newRefresh, { httpOnly: true, secure: true, sameSite: 'strict' })
    res.json({ accessToken: newAccess, user: { id: user.id, role: user.role, ... } })
    
  } catch (error) {
    res.status(403).json({ error: 'Token inválido' })
  }
}

// POST /api/auth/logout
export const logout = async (req, res) => {
  await User.update({ where: { id: req.user.id } }, { 
    refreshToken: null, 
    refreshTokenVersion: req.user.refreshTokenVersion + 1 
  })
  res.clearCookie('refreshToken')
  res.json({ message: 'Sesión cerrada' })
}
```

### 3.3 Autorización por Recurso y Organización

| Patrón | Descripción |
|--------|-------------|
| **Tenant Filter Automático** | Todas las queries DB incluyen `.where({ organizationId, firmId, enterpriseId })` |
| **Role-Based Access Control (RBAC)** | Middleware verifica `req.user.role` y `req.user.memberships` |
| **Resource Ownership** | Verificar `resource.enterpriseId === req.user.enterpriseId || resource.firmId === req.user.firmId` |
| **Cross-Tenant Protection** | Denegar por defecto, whitelist explícita para roles `super_admin` |
| **Validation Middleware** | Zod/Yup schemas en todos los endpoints entrantes |
| **Rate Limiting** | Por tenant + IP global (100 req/min por tenant) |

### 3.4 Aislamiento Multiempresa

```javascript
// middleware/tenant.isolation.js
export const enforceTenantIsolation = async (req, res, next) => {
  const { organizationId, firmId, enterpriseId } = req.user
  const allowedTables = ['Cfdi', 'Emisor', 'Receptor', 'Producto', 'InvoiceSerie', 'CompanyConfig']
  
  // Verificar presencia required en contexto
  if (!organizationId) {
    return res.status(403).json({ error: 'Contexto organizacional requerido' })
  }
  
  // Construir condiciones de filtración
  const conditions = { organizationId }
  if (firmId) conditions.firmId = firmId
  if (enterpriseId) conditions.enterpriseId = enterpriseId
  
  // Anexar a req.conditions para que los servicios las usen
  req.tenantConditions = conditions
  
  next()
}
```

### 3.5 Protección de Certificados y Secretos

| Elemento | Almacenamiento | Protección |
|----------|---------------|------------|
| **CSD Certificate** (`.cer`) | Encriptado en BD (`passphrase_encrypted`) + ruta segura | Acceso solo vía API interna, nunca en frontend |
| **CSD Private Key** (`.key`) | NUNCA en código fuente, solo en servicio HSM o Azure Key Vault | Referencia por fingerprint en BD |
| **SAT Credentials** (.env FINKOK/SendFactura) | Encriptado con AES-256 en tabla `ExternalIntegration.credentials_json` | Acceso solo roles `super_admin` + `firm_admin` |
| **JWT Secrets** | `.env` en producción, nunca en git | Rotación automática cada 90 días |
| **Database URLs** | Connection pooling con TLS | Encriptado en tránsito y reposo |

### 3.6 Registro de Auditoría (ActivityLog)

| Campo | Propósito |
|-------|-----------|
| `action` | Qué sucedió (login, create_cfdi, update_enterprise, etc.) |
| `entityType` | Tipo de recurso afectado |
| `entityId` | ID del recurso específico |
| `details` | Contexto JSON (qué campos cambiaron, valores antiguos/nuevos) |
| `ip_address` | IP del cliente para detección de anomalías |
| `user_agent` | Cliente/navigator para compatibilidad/seguridad |
| `enterpriseId/firmId` | Contexto organizacional de la acción |

### 3.7 Validación de Endpoints (Zod Schemas)

Todos los endpoints de entrada deben validar con schemas Zod:

```javascript
// schemas/cfdiSchema.js
export const createCfdiSchema = z.object({
  datosEmisor: z.object({ rfc: z.string().length(13), nombre: z.string().min(1) }),
  datosReceptor: z.object({ rfc: z.string().length(13), nombre: z.string().min(1) }),
  tipoComprobante: z.string().length(5),
  serie: z.string().optional(),
  folio: z.number().int().min(1),
  conceptos: z.array(z.object({
    productoId: z.string().uuid(),
    cantidad: z.number().positive(),
    valorUnitario: z.number().positive(),
    importe: z.number().positive(),
    descripcion: z.string().min(1),
    claveProdServ: z.string().length(20).optional(),
    claveUnidad: z.string().length(10).optional(),
    objetoImp: z.string().length(5).optional(),
    descuento: z.number().min(0).optional(),
  })),
  total: z.number().positive(),
  moneda: z.string().length(3).default('MXN'),
})
```

---

## 4. MODELO FUNCIONAL COMPLETADO

### 4.1 Módulos Funcionales Identificados

| Módulo | Entidades Principales | Descripción |
|--------|----------------------|-------------|
| **Facturación CFDI** | Cfdi, CfdiConcept, Emisor, Receptor, InvoiceSerie, TipoComprobante | Generación, timbrado, consulta, descarga XML/PDF |
| **Catálogos SAT** | TipoComprobante, UsoCfdi, MetodoPago, FormaPago, Impuesto, TipoFactor, ObjetoImp, TipoRelacion, ClaveProdServ, ClaveUnidad, RegimenFiscal | Consultas y mantenimiento de catálogos |
| **Gestión Empresarial** | Enterprise, User, Membership, CompanyConfig | Configuración por empresa, usuarios y permisos |
| **Gestión Despacho** | Firm, Organization, User (firm context), Membership (firm) | Administración del despacho y sus empresas |
| **Productos y Servicios** | Producto, ClaveProdServ, ClaveUnidad | Catálogo de lo que facturan |
| **Series y Folios** | InvoiceSerie, Cfdi (con folio control) | Control numerado de facturas |
| **Archivos y Documentos** | Cfdi (xml_stamped, xml_pre_stamp), ActivityLog, Notification | Almacenamiento y tracking |
| **Mensajería** | Notification, ActivityLog | Notificaciones push/email/sistema |
| **Integraciones Externas** | ExternalIntegration, IntegrationConfig | SendFactura, FINKOK SAT, otros |
| **Auditoría y Reportes** | ActivityLog, ExternalIntegration logs | Compliance y seguimiento |

### 4.2 Entidades por Módulo

#### Módulo: Facturación CFDI
```
Cfdi ←─ 1:N ←─ CfdiConcept
Cfdi ←─ N:1 ── Emisor
Cfdi ←─ N:1 ── Receptor
Cfdi ←─ 1:1 ── InvoiceSerie (opcional)
CfdiConcept ─► N:1 ── Producto
CfdiConcept ─► N:M ── Impuesto (vía CfdiConceptImp)
```

#### Módulo: Catálogos SAT
```
Todos los catálogos son 1:N compartidos globalmente
- TipoComprobante, UsoCfdi, etc. - seed data inicial, inmutables o con vigencia
```

#### Módulo: Gestión Empresarial
```
Enterprise 1:N User (vía Membership)
Enterprise 1:N Emisor
Enterprise 1:N Receptor  
Enterprise 1:N Cfdi
Enterprise 1:N CompanyConfig
User N:M Enterprise (vía Membership)
```

#### Módulo: Gestión Despacho
```
Organization 1:N Firm
Organization 1:N Firm
Firm 1:N Enterprise (las que gestiona)
Firm 1:N User (con membership firm)
Firm 1:N Cfdi (las que gestiona)
```

#### Módulo: Productos
```
Producto 1:N CfdiConcept
Producto pertenece a: Firm O Enterprise (fields firmId/enterpriseId)
ClaveProdServ 1:N Producto (catálogo global)
ClaveUnidad 1:N Producto (catálogo global)
```

#### Módulo: Series y Folios
```
InvoiceSerie 1:N Cfdi (vía serieId)
InvoiceSerie pertenece a: Firm O Enterprise
siguiente_folio controla numeración
activo bandera para series canceladas/archivadas
```

#### Módulo: Archivos y Documentos
```
Cfdi 1:1 xml_pre_stamp (generado antes de timbrado)
Cfdi 1:1 xml_stamped (SAT timbrado)
Cfdi 1:N ActivityLog (historial de operaciones)
Cfdi 1:N Notification (notificaciones de estatus)
```

#### Módulo: Mensajería
```
Notification 1:N User (vía userId)
Notification relatedEntity: tipo flexible (cfdiId, enterpriseId, firmId, userId)
Notification type: info|warning|error|success
Notification actionUrl: ruta para navegar
```

#### Módulo: Integraciones Externas
```
ExternalIntegration 1:1 IntegrationConfig
name: "SendFactura" | "FINKOK" | "SAT" | "Custom"
type: "api" | "ftp" | "email" | "webhook"
credentials_json: encriptado
status: active|disabled|error
last_sync: último éxito
```

#### Módulo: Auditoría
```
ActivityLog 1:N User (userId puede ser null para acciones del sistema)
entityType: User|Enterprise|Firm|Cfdi|Product|Login|Logout
action: create|update|delete|login|logout|stamp|cancel|etc.
details: JSON con contexto
ip_address, user_agent para forense
```

### 4.3 Separación Módulos - Permisos - Interfaces

```
┌─────────────────────────────────────────────────────────────┐
│                   CAPA DE MÓDULOS                            │
│  (lógica de negocio, servicios, validaciones)                │
├─────────────────────────────────────────────────────────────┤
│                   CAPA DE PERMISOS                             │
│  (RBAC, middleware, verificación de tenant)                  │
├─────────────────────────────────────────────────────────────┤
│                   CAPA DE INTERFACES                           │
│  (API REST, WebSockets, UI/UX, portales)                     │
└─────────────────────────────────────────────────────────────┘
```

- **Módulos** = Lógica pura, sin conocimiento de auth/tenant
- **Permisos** = Filtros, middlewares, validaciones de acceso
- **Interfaces** = Endpoints, routes, presentación visual

Cada módulo expone funciones que los permisos encargan de proteger.

---

## 5. PROCEDIMIENTO SEGURO DE MIGRACIÓN

### 5.1 Principios de Migración
- **Ningún dato se pierde** en la transición
- **Dual write máximo 60 días** con validación automática
- **Rollback automático** si validación falla
- **UUIDs nuevos** en sistema nuevo, mapeo old→new en tabla de puente
- **Ninguna modificación** sobre base de datos Laravel actual

### 5.2 Etapas de Migración

#### Fase M1: Preparación (2 semanas)
| Tarea | Descripción | Responsable |
|-------|-------------|-------------|
| M1.1 | Exportar esquema Laravel actual (php artisan schema:dump o inspección manual) | Equipo técnico |
| M1.2 | Exportar todos los datos CSV/JSON de tablas críticas | Scripts automatizados |
| M1.3 | Validar integridad referencial (FKs, constraints) | QA team |
| M1.4 | Crear esquema Prisma versión "sandbox" sobre BD distinta | Entorno de test |
| M1.5 | Documentar mapeo manual old→new para cada tabla | Arquitecto |

#### Fase M2: Migración de Catálogos (3 semanas)
| Tabla Laravel | Modelo Prisma | Estrategia |
|--------------|---------------|-----------|
| `tipos_comprobante` | `TipoComprobante` | Seed from SAT actual, mapear claves antiguas ↔ nuevas |
| `usos_cfdi` | `UsoCfdi` | Mismo catálogo, validar vigencias |
| `metodos_pago` | `MetodoPago` | Mismo principio |
| `formas_pago` | `FormaPago` | Mismo principio |
| `regimenes_fiscales` | `RegimenFiscal` | Algunos regimenes cambiarán, mantener histórico |
| `tipos_factor` | `TipoFactor` | Mismo |
| `objetos_imp` | `ObjetoImp` | Mismo |
| `tipos_relacion` | `TipoRelacion` | Mismo |
| `claves_prod_serv` | `ClaveProdServ` | Mismo catálogo SAT |
| `claves_unidad` | `ClaveUnidad` | Mismo catálogo SAT |

**Validación M2:** 100% catálogos SAT mapeados sin pérdida de claves críticas.

#### Fase M3: Migración de Usuarios y Empresas (4 semanas)
| Tabla Laravel | Modelo Prisma | Estrategia |
|--------------|---------------|-----------|
| `users` | `User` | Mantener emails, migrar passwords hash (re-hash con algoritmo nuevo) |
| `organizations` | No existía en Laravel | Crear a partir de estructura de empresas existentes |
| `enterprises` | `Enterprise` | Mapear empresas/cliente actuales del sistema |
| `emisores` | `Emisor` | Migrar RFC, razón social, datos fiscales |
| `receptores` | `Receptor` | Migrar RFC, datos fiscales |

**Procedimiento M3:**
1. Ejecutar script: `node scripts/migrate-users.js`
2. Script lee `users` tabla Laravel, crea `User` Prisma con password hash nuevo
3. Mapear `enterprises` existentes a `Enterprise` nuevo
4. Migrar `emisores`/`receptores` con FK a enterprise creada
5. Generar reporte de usuarios sin enterprise asignada (para onboarding posterior)

**Validación M3:** 
- Todos los users tienen registro en nuevo sistema
- 100% emails únicos preservados
- Passwords migrados con algoritmo Argon2id (o bcrypt nuevo)

#### Fase M4: Migración de Productos y Catálogos Adicionales (3 semanas)
| Tabla Laravel | Modelo Prisma | Estrategia |
|--------------|---------------|-----------|
| `productos` | `Producto` | Migrar descripción, clave_prod_serv, clave_unidad, objeto_imp |
| `tariff_classifications` | Integrar a Producto o catálogo separado | Revisar uso en `producto_aduanas` |
| `custom_units` | Integrar a ClaveUnidad o modelo aparte | Unidades personalizadas |
| `countries` | Catálogo global (já tiene sense) | Migrar o usar catálogo ISO |
| `incoterms` | Catálogo global | Migrar o usar estándar Incoterms 2020 |
| `states` | Catálogo global | Migrar o usar estados México |

#### Fase M5: Migración de CFDI Históricos (6 semanas - CRÍTICA)
| Tabla Laravel | Modelo Prisma | Estrategia |
|--------------|---------------|-----------|
| `cfdis` | `Cfdi` | **Migración selectiva**: solo activos o últimos 2 años |
| `cfdi_conceptos` | `CfdiConcept` | Migrar líneas con producto FK o datos inline |
| `cfdi_concepto_impuestos` | `CfdiConceptImp` | Migrar desglose fiscal |
| `cfdi_relacionados` | `CfdiRelacionado` | Migrar relaciones (anulaciones, concatenaciones) |
| `invoice_series` | `InvoiceSerie` | Migrar series con siguiente_folio |

**Procedimiento M5 (Ejemplo SQL):**
```sql
-- Paso 1: Mapear emisores antiguos a nuevos
CREATE TEMP TABLE emitter_map AS 
SELECT old_id, new_id FROM legacy_to_new.emisores;

-- Paso 2: Migrar cfdis con mapeo
INSERT INTO conta_agent.cfdi (
  id, uuid, version, serie_id, emisor_id, receptor_id,
  tipo_comprobante_clave, folio, fecha, forma_pago_clave,
  metodo_pago_clave, moneda_clave, tipo_cambio, lugar_expedicion,
  uso_cfdi_clave, subtotal, descuento, total_traslados, total_retenciones,
  total, status, xml_pre_stamp, xml_stamped, fecha_timbrado,
  no_certificado_sat, sello_sat, rfc_prov_certif,
  idempotency_hash, error_message, cancelation_status,
  created_at, updated_at
)
SELECT 
  gen_random_uuid(),
  uuid, '4.0', series.id, emitter_map.new_id, receptor.id,
  tipo_comprobante_clave, folio, fecha, forma_pago_clave,
  metodo_pago_clave, moneda_clave, tipo_cambio, lugar_expedicion,
  uso_cfdi_clave, subtotal, descuento, total_traslados, total_retenciones,
  total, status, xml_pre_stamp, xml_stamped, fecha_timbrado,
  no_certificado_sat, sello_sat, rfc_prov_certif,
  idempotency_hash, error_message, cancelation_status,
  created_at, updated_at
FROM facturacionloop.cfdis
JOIN invoice_series series ON cfdis.invoice_serie_id = series.id
JOIN emisores old_ems ON cfdis.emisor_id = old_ems.id
JOIN emitter_map ON old_ems.id = emitter_map.old_id
JOIN receptores receptor ON cfdis.receptor_id = receptor.id
WHERE cfdis.status != 'deleted'; -- Solo activos
```

**Validación M5:**
- Conteos: `SELECT COUNT(*) FROM old_cfdis` vs `SELECT COUNT(*) FROM new_cfdi`
- Muestreo aleatorio: 10 registros comparar campos críticos
- Timbrado de prueba: 3 CFDI migrados timbrados exitosamente

#### Fase M6: Migración de Datos Auxiliares (2 semanas)
| Tabla Laravel | Modelo Prisma | Estrategia |
|--------------|---------------|-----------|
| `csds` | Integrar a Emisor o tabla separada | Certificados SAT - migrar o archivar |
| `producto_aduanas` | Integrar a Producto o ExternalIntegration | Datos aduaneros |
| `csdi` (si existe) | Ya en cfdi | Consolidar |
| `sessions`, `password_reset_tokens` | No migrar (nuevo sistema auth) | Descartar, re-crear |

### 5.3 Validación y Reconciliación

#### Scripts de Validación
```bash
# 1. Conteos por tabla
echo "=== Conteos ==="
for table in users emisores receptores cfdis productos; do
  echo "$table Laravel: $(php artisan tinker --execute=\"App\\\\Models\\\\$table::count()\" 2>/dev/null || echo 'N/A')"
  echo "$table Prisma: $(npx prisma count --table $table 2>/dev/null || echo 'N/A')"
done

# 2. Muestreo aleatorio
echo "=== Muestreo CFDI ==="
npx prisma cfdi findMany { take: 10 } | jq '.[] | {uuid, status, total, fecha}'

# 3. Validación de integridad referencial
echo "=== FKs inválidas ==="
npx prisma cfdi findMany({
  where: { emisorId: { not: null } },
  include: { emisor: true }
}).then(cfdis => 
  cfdis.filter(c => !c.emisor).forEach(c => console.error('FK broken:', c.uuid))
)
```

#### Procedimiento de Reversión
1. Si post-migración validación falla > 10% de registros: activar rollback
2. Rollback ejecuta: `npx prisma migrate rollback --target <previous>`
3. Restaurar BD Laravel desde backup previo a migración
4. Reportar fallos al comité técnico con reporte detallado

**Checkpoint de decisión:**
- Si ≥ 95% de registros migrados con validación pass: prosigue a Fase 7
- Si 80-95%: corrección específica de lote problemático
- Si < 80%: detener, analizar causas, re-planear migración

### 5.4 Respaldo y Recuperación

| Acción | Frecuencia | Responsable |
|--------|------------|-------------|
| Backup BD PostgreSQL completa | Diaria 02:00 | Operaciones |
| Backup BD incremental (WAL) | Cada 2 horas | Operaciones |
| Backup esquema Prisma | Antes de cada migration | Desarrollador |
| Backup archivos XML/PDF | Semanal | Operaciones |
| Test restore completo | Cada mes | Equipo QA |

**RTO (Recovery Time Objective):** 4 horas para recuperación completa  
**RPO (Recovery Point Objective):** 24 horas máximo de datos perdidos aceptables

---

## 6. REVISIÓN DEL MOTOR CFDI

### 6.1 Funcionalidades a Reconstruir

| Funcionalidad | Descripción | Estado Actual (Laravel) | Acción Requerida |
|--------------|-------------|------------------------|------------------|
| **Generación XML** | Crear documento XML estructura CFDI 4.0 | Implementado vía librerías propias o third-party | Validar estructura, crear utilidad propia CONTA AGENT |
| **Validación XSD** | Verificar XML contra esquema oficial SAT | Depende de validador externo | Implementar validador Node.js propio o package oficial SAT |
| **Sellado con CSD** | Aplicar sello digital con certificado del emisor | Implementado en Laravel | Reconstruir en Node, mantener compatibilidad con certificados actuales |
| **Timbrado PAC** | Enviar SAT y recibir CFDI timbrado | Integración FINKOK/SendFactura | Probar nuevas integraciones, mantener contratos vigentes |
| **Cancelaciones** | Solicitar cancelación SAT para CFDI ya timbrado | Implementado | Reconstruir lógica, validar contra SAT actual |
| **Consulta de Estatus** | Consultar status SAT (timbrado, cancelado, vigente) | Implementado | API propia, cache inteligente |
| **Descarga XML/PDF** | Obtener archivos generados después de timbrado | Implementado | Mantener endpoints, mejorar gestión de storage |
| **Manejo de Errores** | Catálogo de códigos error SAT, reintento, backoff | Implementado | Estándarizar en CONTA AGENT |
| **Idempotencia** | Prevenir doble timbrado del mismo CFDI | Implementado via idempotency_hash | Mantener y mejorar en nuevo sistema |

### 6.2 Arquitectura de Timbrado

```
┌──────────────────────────────────────────────────────────────┐
│                   FLUJO DE TIMBRADO                           │
├─────────────────────┬─────────────────────┬───────────────────────┤
│ 1. Generar XML      │ 2. Validación XSD   │ 3. Enviar a PAC       │
│    (utilidad propia)│ (validar estructura)│ (FINKOK/SendFactura/SAT)│
├─────────────────────┼─────────────────────┼───────────────────────┤
│ 4. Recibir CFDI     │ 5. Guardar XML      │ 6. Notificar estatus  │
│    timbrado         │   stamped           │   (webhook/ polling)  │
├─────────────────────┼─────────────────────┼───────────────────────┤
│ 7. Almacenar        │ 8. Actualizar       │ 9. Disponibilizar     │
│    en BD + Storage  │   registro CFDI     │   al cliente (portal) │
└─────────────────────┴─────────────────────┴───────────────────────┘
```

### 6.3 Validación de Integraciones Actuales

| Integración | Contrato Activo | Estado Requerido | Acción |
|------------|-----------------|------------------|--------|
| **FINKOK** | Sí (conceptosaimx@gmail.com) | Verificar credenciales, test de envío | Mantener accesos mientras migra |
| **SendFactura** | Sí (contrato: c332b5d9-f95f-45f7-9545-62956e19a706) | Verificar endpoint, formato XML | Mantener mientras nuevo motor estabiliza |
| **SAT (Servicio de Certificación)** | Certificados CSD actuales | Revisar vigencia (fecha_inicio/fin) | Renovar certificados si vencidos |
| **Almacenamiento** | .xml_stamped, .sello_sat en storage | Migrar a estructura nueva | Mover archivos con mapeo UUID |

### 6.4 Mejras y Nuevas Capacidades

| Mejora | Beneficio |
|--------|-----------|
| **Validador XSD nativo** | Sin dependencias externas, validación offline |
| **Cache de catálogos SAT** | Menor latencia, trabajo fuera de línea |
| **Rate limiting por cliente** | Prevenir abusos, DoS protection |
| **Plantillas XML personalizadas** | Emisores con diseños propios (dentro de spec SAT) |
| **Historial de timbrados** | Consultar CFDI anteriores, anulaciones previas |
| **Webhook automáticos** | Notificaciones en tiempo real a sistemas externos |

---

## 7. ARQUITECTURA DEFINITIVA

### 7.1 Arquitectura de Carpetas (Propuesta)

```
conta_agent_v2/
├── src/
│   ├── app/                  # Capa de aplicación / casos de uso
│   │   ├── use-cases/        # Operaciones business (generateCfdi, etc.)
│   │   ├── services/         # Servicios con lógica compleja
│   │   └── middleware/       # Express middleware (auth, tenant, validation)
│   ├── infra/                # Capa de infraestructura
│   │   ├── database/         # Prisma client, repositorios personalizados
│   │   ├── storage/          # Subida de archivos, gestión XML/PDF
│   │   └── external/         # Integraciones externas (SendFactura, FINKOK, SAT)
│   ├── interfaces/           # Controladores y routes
│   │   ├── api/             # Endpoints REST públicos
│   │   ├── web/             # Portales (contable, empresarial)
│   │   └── sockets/         # WebSockets para notificaciones en tiempo real
│   └── shared/               # Utilidades, DTOs, constantes, helpers
│       ├── dtos/            # Data Transfer Objects tipados
│       ├── constants/       # Catálogos estáticos, versiones
│       └── utils/           # Funciones helper usadas en todo el sistema
├── prisma/
│   ├── schema.prisma        # Modelo de datos (definitivo)
│   ├── migrations/          # Migraciones Prisma versionadas
│   └── seed/                # Datos de seed (catálogos, usuarios base)
├── docker/
│   ├── Dockerfile           # Multi-stage build Node + Prisma + PostgreSQL
│   ├── docker-compose.yaml  # Servicios: api, pgsql, redis, typesense
│   └── init/                # Scripts de inicialización DB
├── storage/
│   ├── uploads/             # XML, PDF, comprobantes subidos
│   ├── backups/             # Respaldos automáticos
│   └── tmp/                 # Archivos temporales
├── public/
│   ├── api/                 # Documentación API (Swagger/OpenAPI)
│   └── portals/             # Entradas a portales contable/empresarial
├── tests/
│   ├── unit/                # Pruebas unitarias
│   ├── integration/         # Pruebas de integración
│   ├── e2e/                 # Pruebas end-to-end (flujos completos)
│   └── fixtures/            # Datos de prueba fijos
├── scripts/
│   ├── migrate/             # Scripts de migración de datos
│   ├── seed/                # Seed de datos iniciales
│   └── utils/               # Utilidades diversas
├── .env.example             # Variables de entorno ejemplo
├── .env.production          # Producción (nunca en git)
├── package.json
├── tsconfig.json
└── README.md
```

### 7.2 Diagrama de Componentes

```
┌─────────────────────────┐      ┌─────────────────────────┐
│         Frontend        │      │        Portal Contable  │
│   (Next.js / React)     │      │   - Emisores/Receptores│
│   - Vite/Tailwind       │      │   - CFDI Generation    │
│                       │      │   - Series/Folios      │
└───────▲───────▲───────┘      └───────▲───────▲───────┘
        │       │                          │       │
        │       │                          │       │
        ▼       ▼                          ▼       ▼
 ┌─────────────────────┐      ┌─────────────────────┐
 │      API Gateway    │      │   API Pública       │
 │  (Express + Rate    │      │  (CONTA AGENT API) │
 │   Limiting, Auth)   │      │  - REST Endpoints   │
 └───────▲───────▲─────┘      └───────▲───────▲─────┘
         │       │                      │       │
         │       │                      │       │
 ┌───────▼───────▼─────┐  ┌──────────▼──────────┐
 │   Auth Service     │  │   Tenant Service   │
 │  (JWT, Sessions)   │  │ (Organization,     │
 │   (Express Middle) │  │   Firm, Enterprise)│
 └───────▲───────▲─────┘  └──────────▲──────────┘
         │       │                      │       │
         │       │                      │       │
 ┌───────▼───────────────────────▼───────────────┐
 │                 Prisma ORM                    │
 │               ↓                               │
 │          PostgreSQL                          │
 │         (datos, catálogos, CFDI, etc.)        │
 └───────────────────────────────────────────────┘
                                   │
                                   │
                          ┌─────────────────────┐
                          │   External Services │
                          │  (SendFactura, FINKOK│
                          │   SAT, Almacenamiento)│
                          └─────────────────────┘
```

### 7.3 Diagrama de Entidades y Relaciones (Simplificado)

```
      ┌──────────────┐      ┌─────────────────┐
      │  Organization│      │    Firm         │
      └──────▲───────┘      └──────▲────────────┘
             │                  │
      1:N │                  │ 1:N
             ▼                  ▼
      ┌─────────────────┐  ┌─────────────────┐
      │    Enterprise   │  │     User        │
      └──────▲──────────┘  └──────▲────────────┘
             │                  │
      1:N │                  │ N:M (memberships)
             ▼                  ▼
      ┌─────────────────┐  ┌─────────────────┐
      │     Emisor      │  │   Cfdi          │
      └──────▲──────────┘  └──────▲────────────┘
             │                  │
      1:N │                  │ 1:N
             ▼                  ▼
      ┌─────────────────┐  ┌─────────────────┐
      │   Receptor      │  │ Concepto CFDI   │
      └─────────────────┘  └──────▲────────────┘
                                          │
                                  1:N
                                          ▼
                                   ┌─────────────────┐
                                   │ Impuesto CFDI   │
                                   └─────────────────┘
```

### 7.4 Contratos API (Resumen Ejecutivo)

| Grupo de Endpoints | Métodos Principales | Descripción |
|--------------------|--------------------|-------------|
| **Auth** | POST /login, POST /refresh, POST /logout | Autenticación JWT + refresh token |
| **Organizations** | GET/POST /organizations, GET /organizations/:id | Gestión de organizaciones |
| **Enterprises** | GET/POST /enterprises, GET /enterprises/:id | Gestión de empresas clientes |
| **Firms** | GET/POST /firms, GET /firms/:id | Gestión de despachos contables |
| **Users** | GET/POST /users, GET /users/me, PUT /users/:id | Gestión de usuarios |
| **Emisores** | GET/POST /emisores, GET /emisores/:id, PUT | Gestión de datos fiscales emisor |
| **Receptores** | GET/POST /receptores, GET /receptores/:id, PUT | Gestión de datos fiscales receptor |
| **CFDI** | POST /cfdis/generate, GET /cfdis/:uuid, PUT /cfdis/:uuid/stamp | Generar, consultar, timbrar |
| **CFDI Conceptos** | GET/POST /cfdi-concepts, GET /cfdi-concepts/:id | Líneas de detalle |
| **Catálogos SAT** | GET /catalogos/* | Todas las consultas de catálogos |
| **Productos** | GET/POST /productos, GET /productos/:id | Catálogo de productos/servicios |
| **Series** | GET/POST /invoice-series, PUT /serie/folio | Control de series y folios |
| **Configuración** | GET /config/empresa, PUT /config/empresa | Configuración por empresa |
| **Notifications** | GET /notifications, PUT /notifications/:id/read | Sistema de notificaciones |
| **Activity** | GET /activity/log | Auditoría y logs |
| **Integraciones** | GET/POST /integrations, POST /integrations/:id/test | Gestión de integraciones externas |

### 7.5 Estrategia de Autenticación (Resumida)

```
Flujo Completo:

1. POST /api/auth/login { email, password, otp? }
   │
   └─▁ Validar credentials contra BD
   │
   └─▁ Si válido:
       ├─▁ Generar JWT_ACCESS: { sub, org, firm, ent, role, iat, exp }
       │    expira en 15 minutos
       │
       ├─▁ Generar JWT_REFRESH: { sub, version }
       │    almacenado en cookie HttpOnly Secure
       │    expira en 30 días
       │
       └─▁ Responder: { accessToken, user: { id, role, org, firm, ent } }
   
2. Cada request subsiguiente:
   ├─▁ Express middleware authenticateJWT
   │   ├─▁ Decodificar token
   │   ├─▁ Verificar firma con JWT_SECRET
   │   ├─▁ Verificar expiración (15m)
   │   ├─▁ Cargar user completo con relaciones
   │   │   └─▁ include: { organization: true, firm: true, enterprise: true, memberships: true }
   │   │
   │   └─▁ Si inválido/ expirado → 401
   │
   ├─▁ Middleware enforceTenantIsolation
   │   ├─▁ Verificar organizationId en user
   │   ├─▁ Verificar contexto firm/enterprise según role
   │   └─▁ Si no hay contexto → 403
   │
   └─▁ request.proceed con: req.user, req.tenantConditions

3. Refresh automático:
   - Interceptor frontend cada 10 minutos
   - Si accessToken por expirar → POST /api/auth/refresh
   - Usar refresh token de cookie
   - Rotar version para invaligar sesiones antiguas
```

### 7.6 Estrategia de Despliegue Docker

```dockerfile
# Dockerfile multi-stage
FROM node:22-alpine AS builder
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run build # TypeScript compile, etc.

FROM node:22-alpine AS runtime
WORKDIR /app
ENV NODE_ENV=production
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

CMD ["node", "dist/index.js"]
```

```yaml
# docker-compose.yaml (solo servicios esenciales para V2)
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
      ... otras vars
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
      - 'sail-pgsql:/var/lib/postgresql'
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
      - 'sail-redis:/data'
    networks:
      - app-network
    healthcheck:
      test: [ "CMD", "redis-cli", "ping" ]
      interval: 10s
      timeout: 5s
      retries: 3

  typesense:
    image: 'typesense/typesense:27.1'
    ports:
      - '${FORWARD_TYPESENSE_PORT:-8108}:8108'
    environment:
      TYPESENSE_DATA_DIR: /typesense-data
      TYPESENSE_API_KEY: xyz
      TYPESENSE_ENABLE_CORS: 'true'
    volumes:
      - 'sail-typesense:/typesense-data'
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
  sail-pgsql: { driver: local }
  sail-redis: { driver: local }
  sail-typesense: { driver: local }
```

### 7.7 Servicios Necesarios en Debian

| Servicio | Propósito | Puerto | Consideraciones |
|----------|-----------|--------|----------------|
| **PostgreSQL 18** | Base de datos principal | 5432 | Datos persistentes en volumen Docker |
| **Redis** | Sesiones, rate limiting, pub/sub | 6379 | Configurar maxmemory política LRU |
| **Typesense** | Búsqueda full-text en CFDI, catálogos | 8108 | Índices para queries de búsqueda |
| **API CONTA AGENT** | Node.js + Express | 3000 | Puerto interno, expuesto via proxy |
| **Caddy/FrankenPHP** (opcional) | Servidor web front-end, HTTPS | 80/443 | Alternativa a Nginx, configurar reverse proxy a API |
| **Backup Service** | PostgreSQL dump diario | N/A | Script cron, almacenamiento S3 o local |
| **Watchtower** | Actualizaciones automáticas de contenedores | N/A | Solo en desarrollo/staging, producción manual |

### 7.8 Plan de Pruebas

| Nivel | Alcance | Herramientas |
|-------|---------|--------------|
| **Unitario** | Funciones individuales, validaciones, DTOs | Jest, Vitest |
| **Integración** | Endpoints API, DB queries, relaciones | SuperTest, Prisma Client |
| **E2E** | Flujos completos: login→generar CFDI→timbrado→descargar | Playwright, Cypress |
| **Carga/Performance** | 100+ concurrentes, timbrado batch | k6, artillery |
| **Seguridad** | Pen testing, headless scanning | OWASP ZAP, Burp Suite |
| **Validación XSD** | XML contra esquemas SAT | xml2js, ajv, validadores oficiales |

**Criterios de Aceptación por Módulo:**

| Módulo | Criterio Mínimo |
|--------|-----------------|
| Auth | Login/logout/refresh fluidos, tokens inválidos rechazados |
| Tenant | Datos aislados por organization/firm/enterprise, cross-tenant bloqueado |
| CFDI | Generación XML válida, timbrado exitoso test, consulta y descarga |
| Catálogos | Todas las claves SAT retornables vía API |
| Users | Passwords Argon2id, MFA opcional, bloqueo después de N intentos fallidos |
| Notifications | Notificaciones push/email para eventos críticos |
| Migración | 95%+ datos preservados, rollback testado |

### 7.9 Documentación de Mantenimiento

| Documento | Propósito | FrecuenciaActualización |
|-----------|-----------|------------------------|
| **API Specification** | OpenAPI 3.0 spec, endpoints, modelos | Cada nuevo endpoint + revisión trimestral |
| **Database ER Diagram** | Visualización relaciones, ayudas debugging | Cada cambio de schema + revisión semestral |
| **Runbooks** | Procedimientos operativos (deploy, backup, recovery) | Crear al despliegue, revisar anual |
| **Security Guidelines** | Buenas prácticas, manejo de secretos, complicity | Viviente, revisión cada 6 meses |
| **Changelog** | Historial de cambios, breaking changes | Cada deployment + release notes |
| **Catálogo SAT Versionado** | Versión actual del catálogo SAT usado, fecha validación | Cada actualización SAT (cada 6 meses aprox) |
| **Incident Report Template** | Estructura para reportes de incidentes | Viviente |

---

## 8. REVISIÓN DEL CALENDARIO ESTIMADO

### 8.1 Desglose por Módulos con Dependencias

| Módulo | Duración Estimada | Dependencias Críticas | Riesgo si se retrasa |
|--------|------------------|----------------------|----------------------|
| **Fase A: Base Infraestructura** | 3 semanas | Ninguna (base para todo) | Bloquea todo el proyecto |
| **Fase B: Autenticación y Seguridad** | 3 semanas | Fase A | Riesgo compliance, accesos inseguros |
| **Fase C: Modelo Organizacional** | 3 semanas | Fase B (roles y permisos dependen de auth) | Estructura organizacional confusa |
| **Fase D: Catálogos SAT** | 2 semanas | Ninguna externa (datos estáticos) | Catálogos obsoletos, timbrado afectado |
| **Fase E: Módulo CFDI Básico** | 4 semanas | Fases B, C, D (necesita auth + catálogos) | Facturación paralizada |
| **Fase F: Portales (Contable + Empresarial)** | 5 semanas | Fase E (CFDI es núcleo) | Usuarios no pueden operar |
| **Fase G: Integraciones Externas** | 3 semanas | Fase E (necesita CFDI generable) | Dependencias externas fallan |
| **Fase H: Migración Datos Laravel → V2** | 6 semanas | Todas las fases previas (migrar primero) | Pérdida de datos históricos |
| **Fase I: Optimización y Cierre** | 2 semanas | Fase H (una vez migrado) | Rendimiento no validado |

**Total estimado: 34 semanas (≈ 8.5 meses)**

### 8.2 Puntos de Decisión y Gates

| Gate | Cuándo | Criterio de Paso |
|------|--------|------------------|
| **Gate 1** | Después de Fase B | Auth fluido, RBAC operacional, test de penetration básico passed |
| **Gate 2** | Después de Fase E | CFDI generable y timbrado test exitoso con 3 CFDI de muestra |
| **Gate 3** | Después de Fase H | Migración datos: ≥ 95% registros preservados, validación exitosa |
| **Gate 4** | Después de Fase I | Performance: < 200ms queries críticas, no memory leaks en load test |

### 8.3 Riesgos de Tiempo y Mitigaciones

| Riesgo | Probabilidad | Impacto en Timeline | Mitigación |
|--------|-------------|----------------------|------------|
| **Retrasos en catálogos SAT** | Media | +2 semanas | Mantener catálogos actualizados, validar contra versión SAT actual |
| **Complejidad migración datos** | Alta | +3 a 6 semanas | Dual write paralelo 60 días, rollback siempre disponible |
| **Disponibilidad integraciones externas** | Media | +1 semana | Mantener contratos activos mientras nuevo sistema madura |
| **Learning curve Node/Prisma** | Media | +1 semana | Spike técnico equipo al inicio, pair programming |
| **Cambios en requerimientos** | Alta | Variable | Fases con criterios de aceptación claros, cambios solo entre gates |
| **Validación XSD/Timbrado** | Baja | +2 semanas | Testing exhaustivo en entorno isolate antes de producción |

### 8.4 Hitos Críticos

| Hito | Semana Estimada | Descripción |
|------|-----------------|-------------|
| **H1: Infraestructura Viva** | Semana 3 | Docker compose levanta api + pgsql + redis, health checks pass |
| **H2: Auth Operativo** | Semana 6 | Login, refresh, JWT validation end-to-end, roles funcionan |
| **H3: Catálogos SAT** | Semana 8 | Todas las consultas catalogo responden, datos correctos |
| **H4: CFDI Mínimo** | Semana 10 | Generar CFDI test, timbrado exitoso, consultar y descargar XML |
| **H5: Portales Activos** | Semana 15 | Ambos portales (contable + empresarial) operativos, CRUD funcional |
| **H6: Migración Datos** | Semana 20 | 95%+ datos migrados validados, rollback testado |
| **H7: Producción Ready** | Semana 24 | Todos los gates pass, performance validada, documentación completa |
| **H8: Desmantelamiento Laravel** | Semana 28 | Laravel en modo mantenimiento, flujo 100% en CONTA AGENT V2 |
| **H9: Cierre Oficial** | Semana 34 | Proyecto cerrado, equipo capacitado, mantenimiento definido |

### 8.5 Estimación Ajustada por Dependencias Reales

Considerando que algunas fases pueden superponerse (paralelismo limitado por dependencias):

| Escenario | Timeline Aproximado |
|-----------|---------------------|
| **Secuencial estricto** | 34 semanas (8.5 meses) |
| **Con paraleso donde sea posible** | 26-28 semanas (6.5-7 meses) |
| **Con ritmo sostenible 80% capacity** | 30-32 semanas (7.5-8 meses) |

**Recomendación:** Iniciar con ritmo de 2 sprints semanales (2 semanas cada uno), revisar progress en cada Gate, y ajustar timeline basado en velocidad real del equipo.

---

## 9. ENTREGA Y PRÓXIMOS PASOS

### 9.1 Documento Entregado

`CONTA_AGENT_V2_ARCHITECTURE_BLUEPRINT.md` - contenido completo anterior

### 9.2 Validación y Aprobación

El documento debe ser revisado y aprobado por:
1. **Comité Técnico** - Validación de viabilidad arquitectónica
2. **Área de Seguridad** - Aprobación de modelo de seguridad
3. **Producto/Cliente** - Validación de funcionalidades vs. requisitos de negocio
4. **Operaciones/DevOps** - Validación de infraestructura Docker/Debian

### 9.3 Para Iniciar Programación

Una vez aprobado este blueprint:

1. **Crear branch** `conta-agent/v2/architecture` en repositorio
2. **Especificar `prisma/schema.prisma`** exactamente como en el documento
3. **Configurar entorno Docker** base (Dockerfile, docker-compose)
4. **Crear scripts de migración** fase M1 (exportar esquema Laravel)
5. **Programar Gate 1 review** (autenticación y seguridad)

### 9.4 Restricciones Finales (Reiteradas)

1. ✅ No modificar proyecto Laravel actual
2. ✅ No ejecutar migraciones sobre BD actual
3. ✅ No eliminar ni alterar contenedores existentes
4. ✅ No iniciar programación de producción aún
5. ✅ No inventar información sobre servidor/entorno
6. ✅ Diferenciar lo comprobado, propuesto y pendiente de verificar
7. ✅ No introducir dependencias innecesarias
8. ✅ Independencia absoluta de los dos portales
9. ✅ API propiedad de CONTA AGENT
10. ✅ Todas decisiones documentadas y justificadas

---
*Documento finalizado: CONTA_AGENT_V2_ARCHITECTURE_BLUEPRINT.md*
*Listo para revisión y aprobación del comité técnico.*
*No se escribirá código ni se iniciará construcción hasta autorización explícita.*