# AUDITORÍA 7: Arquitectura de los dos Portales Independientes

## 7.1 Principio Recto

**"No compartir dashboards, navegación ni interfaces administrativas."**

Ambos portales consumen exclusivamente la API propia de CONTA AGENT. Cada portal tiene su propia interfaz de usuario, flujo de navegación y conjunto de funcionalidades, aisladas de la otra.

---

## 7.2 Portal Contable

### 7.2.1 Público Objetivo

- **Usuarios:** Contadores, personal administrativo del despacho, colaboradores con rol `firm_admin` o `firm_user`.
- **Propósito:** Gestión operativa del despacho, administración de empresas autorizadas, generación y timbrado de CFDI, configuración contable y reportes internos.

### 7.2.2 Módulos y Funcionalidades

| Módulo | Descripción | Endpoints API Asociados |
|--------|-------------|------------------------|
| **Gestión de Empresas** | Administrar empresas autorizadas para facturar. Dar/quitar autorización a nuevos clientes. | `GET/POST /api/enterprises`, `PUT /api/enterprises/:id/authorize` |
| **Emisores y Receptores** | Datos fiscales de emisores y receptores asociados al despacho. | `GET/POST /api/emisores`, `GET/POST /api/receptores` |
| **CFDI** | Generar nuevos CFDI, consultar estatus, historial de timbrados, descargar XML y PDF. | `POST /api/cfdis/generate`, `GET /api/cfdis/:uuid`, `PUT /api/cfdi/:uuid/stamp` |
| **Series y Folios** | Control de series numéricas, siguiente folio, anulación de series. | `GET/POST /api/invoice-series`, `PUT /api/serie/:id/folio` |
| **Catálogos SAT** | Consultar catálogos vigentes (claves CFDI, regimenes, etc.). | `GET /api/catalogos/*` |
| **Productos y Servicios** | Catálogo de productos/servicios que el despacho factura para sus empresas. | `GET/POST /api/productos` |
| **Configuración** | Configuración general del despacho: datos fiscales, información de contacto, logotipo. | `GET/PUT /api/config/empresa` |
| **Notificaciones** | Alertas de CFDI generados, expiración de certificados, recordatorios de folios. | `GET /api/notifications` |
| **Auditoría** | Log de operaciones realizadas por personal del despacho. | `GET /api/activity/log` |

### 7.2.3 Flujo de Trabajo Típico

```
1. Contador entra al portal contable
2. Autenticación JWT (rol: firm_admin o firm_user)
3. Panel principal: Empresas autorizadas + CFDI recientes
4. Selección de empresa → Acceso a módulos correspondientes
5. Generación de CFDI → Validación XSD → Timbrado PAC → Descarga
6. Consultar estatus CFDI existentes → Reportes
7. Cerrar sesión
```

### 7.2.4 Diseño de Interfaz (UX Consideraciones)

- **Menú lateral** solo con opciones de portal contable
- **Breadcrumb** clara: Inicio → Empresas → [Empresa Seleccionada] → Módulo Actual
- **Contexto organizacional** siempre visible: "Despacho Contable XYZ - Empresa: Empresa ABC"
- **No mostrar** nunca elementos del portal empresarial
- **Colores y branding** propios del despacho, no los de las empresas clientes

---

## 7.3 Portal Empresarial

### 7.3.1 Público Objetivo

- **Usuarios:** Propietarios, gerentes, contables y usuarios operativos de la empresa.
- **Propósito:** Facturación propia, consulta de CFDI propios, gestión de productos/servicios, configuración empresarial y recibo de notificaciones.

### 7.3.2 Módulos y Funcionalidades

| Módulo | Descripción | Endpoints API Asociados |
|--------|-------------|------------------------|
| **Facturación propia** | Generar CFDI para propios productos/servicios. | `POST /api/cfdis/generate` (con contexto enterprise) |
| **Consulta de CFDI** | Ver lista de CFDI propios, filtrar por fecha, status, tipo. | `GET /api/cfdis` (filtrado por enterpriseId) |
| **Mis productos** | Catálogo de productos y servicios de la empresa. | `GET/POST /api/productos` (filtered by enterprise) |
| **Series y folios** | Ver series asociadas a la empresa, siguiente folio disponible. | `GET /api/invoice-series` (filtered by enterpriseId) |
| **Configuración empresarial** | Datos fiscales de la empresa, RFC, dirección, datos de contacto. | `GET/PUT /api/config/empresa` |
| **Notificaciones** | Recibir alertas de nuevos CFDI, recordatorios, mensajes del despacho. | `GET /api/notifications` |
| **Documentos** | Subir y consultar documentos asociados a la empresa (contratos, recibos, etc.). | `POST /api/upload`, `GET /api/documents` |

### 7.3.4 Flujo de Trabajo Típico

```
1. Empleado entra al portal empresarial
2. Autenticación JWT (rol: enterprise_user)
3. Panel principal: Mis CFDI recientes + Productos
4. Generar nuevo CFDI para propia venta/service
5. Consultar estatus de CFDI pendientes
6. Ver mis productos y series
7. Configurar datos fiscales de la empresa
8. Cerrar sesión
```

### 7.3.5 Diseño de Interfaz (UX Consideraciones)

- **Menú lateral** con opciones: Inicio, Mis CFDI, Mis Productos, Configuración, Notificaciones
- **Contexto empresarial** siempre visible: "Empresa: [Nombre Empresa] - RFC: [RFC]"
- **No mostrar** nunca elementos del portal contable/despacho (sin autorización explícita)
- **Botón "Solicitar acceso al despacho"** visible para usuarios que necesiten gestionar configuración avanzada
- **Branding propio** de la empresa (colores, logo), no del despacho

---

## 7.4 Mecanismo de Aislamiento entre Portales

### 7.4.1 Autenticación y Contexto JWT

```javascript
// El JWT contiene contexto organizacional explícito
payload = {
  sub: userId,          // ID único del usuario
  org: organizationId,  // Organización primaria
  firm: firmId,         // Firm del usuario (null si es enterprise_user)
  ent: enterpriseId,    // Enterprise del usuario (null si es firm_user)
  role: user.role,      // "super_admin" | "firm_admin" | "firm_user" | "enterprise_user" | "viewer"
}
```

### 7.4.2 Middleware de Selección de Portal

```javascript
// middleware/portal-isolation.js
export const enforcePortalIsolation = async (req, res, next) => {
  const { role } = req.user
  const { enterpriseId, firmId } = req.user
  
  // Determinar qué portal debe renderirse/servirse
  if (role.startsWith('enterprise')) {
    // Portal Empresarial - filtrar por enterpriseId
    req.tenantConditions = { enterpriseId, mode: 'enterprise' }
  } else if (role === 'firm_admin' || role === 'firm_user') {
    // Portal Contable - filtrar por firmId
    req.tenantConditions = { firmId, mode: 'firm' }
  } else if (role === 'super_admin') {
    // Acceso total, pero por defecto ir al portal corporativo
    req.tenantConditions = { mode: 'corporate' }
  }
  
  next()
}
```

### 7.4.3 Filtrado en Queries DB

```javascript
// Ejemplo: Obtener CFDI para el portal correcto
const { mode, enterpriseId, firmId } = req.tenantConditions

let cfdiQuery = prisma.cfdi.findMany({
  include: { emisor: true, receptor: true }
})

if (mode === 'enterprise') {
  cfdiQuery = cfdiQuery.where({ enterpriseId })
} else if (mode === 'firm') {
  cfdiQuery = cfdiQuery.where({ firmId })
}
// modo 'corporate' retorna todos (solo super_admin)

// Aplicar también en relaciones
cfdiQuery = cfdiQuery.include({
  // ... incluye relaciones necesarias
})
```

### 7.4.4 Rutas Públicas Compartidas (Mínimas)

Sólo endpoints estrictamente necesarios que ambos portales puedan usar, sin compartir estado visual:

| Endpoint | Uso en Portal Contable | Uso en Portal Empresarial |
|----------|------------------------|---------------------------|
| `POST /api/auth/login` | Acceso ambos roles | Acceso ambos roles |
| `POST /api/auth/logout` | Ambos | Ambos |
| `POST /api/auth/refresh` | Ambos | Ambos |
| `GET /api/catalogos/*` | Consultas generales | Consultas generales |
| `GET /api/health` | Monitoreo | Monitoreo |

**Nunca compartir:**
- Routes de dashboard/panel principal
- Components de navegación
- Estados globales de la aplicación
- Configuraciones visuales

---

## 7.5 Estrategia de Despliegue de Portales

### Opción A: Mismo Backend, Frontends Separados

```
                  ┌─────────────────────┐
                  │  CONTA AGENT API    │
                  │  (Node.js + Express)│
                  └───────▲───────▲─────┘
                        │       │
  ┌───────────────────────┘       ┌───────────────────────┐
  │                           │                       │
  │  Portal Contable        │   Portal Empresarial  │
  │  (React + Vite/Tailwind)│   (React + Vite/Tailwind)│
  │  Puerto: 3000         │   Puerto: 3001        │
  └───────────────────────┘       └───────────────────────┘
```

**Ventajas:**
- Mismo código backend, menor duplicación de lógica
- Despliegue independiente de cada portal
- Misma base de datos, aislamiento por tenant

**Desventajas:**
- Deployments coordinados (aunque cada frontend se despliega por separado)
- Configuración de CORS más restrictiva necesaria

### Opción B: Backends Independientes, Mismo Dominio

```
  ┌─────────────────────┐     ┌─────────────────────┐
  │  API Contable       │     │  API Empresarial    │
  │  (Node.js + Express)│     │  (Node.js + Express)│
  └───────▲───────▲─────┘     └───────▲───────▲─────┘
          │       │               │       │
  ┌───────┘       └───────┐  ┌──────┘       └───────┐
  │                     │  │                    │
  │ Portal Contable     │  │  Portal Empresarial│
  │  (React + Vite)     │  │  (React + Vite)   │
  └─────────────────────┘  └─────────────────────┘
```

**Ventajas:**
- Aislamiento completo (cada portal tiene su propio API)
- Equipo independiente en cada uno
- Deployments totalmente independientes

**Desventajas:**
- Duplicación de lógica de negocio
- Necesidad de sincronizar catálogos y configuraciones
- Mayor overhead de infraestructura

### Recomendación: Opción A

Usar **misma API CONTA AGENT, dos frontends separados** con aislamiento por tenant mediante JWT y middleware. Esto reduce la duplicación de esfuerzo y mantiene la arquitectura "API propia de CONTA AGENT" como eje central.

### Configuración de CORS

```javascript
// CORS configurado para ambos portales
const corsOptions = {
  origin: function (origin, callback) {
    // Permitir requests sin origin (extensiones, móvil, etc.)
    if (!origin) return callback(null, true)
    
    // Lista de portales permitidos
    const allowedPortals = [
      'https://portal-contable.conta-agent.mx',
      'https://portal-empresarial.conta-agent.mx'
    ]
    
    if (allowedPortals.includes(origin)) {
      callback(null, true)
    } else {
      callback(new Error('Not allowed by CORS'))
    }
  },
  methods: ['GET', 'POST', 'PUT', 'DELETE'],
  allowedHeaders: ['Content-Type', 'Authorization', 'X-Requested-With'],
  credentials: true, // Para cookies HttpOnly de refresh token
}
```

---

## 7.6 Validación de Aislamiento (Checklist)

| Escenario | Resultado Esperado | Verificación |
|-----------|--------------------|--------------|
| **Usuario enterprise_user entra al portal contable** | Acceso denegado (403) o redirección a portal empresarial | Test automatizado |
| **Usuario firm_user entra al portal empresarial** | Acceso denegado o funcionalidad limitada sin permisos | Test automatizado |
| **Usuario super_admin ve ambos portales** | Acceso total a ambos, pero interfaces diferenciadas | Test de permisos |
| **Consulta CFDI desde portal equivocado** | Datos filtrados por tenant, solo propios | Test de aislamiento de datos |
| **Modificar enterpriseId desde frontend** | Ignorado, servidor usa contexto del JWT | Test seguridad IDs frontend |
| **Compartir dashboard entre portales** | No compartir, interfaces totalmente distintas | revisar diseño UI/UX |

---
*Final de la Auditoría 7: Arquitectura de los dos Portales*