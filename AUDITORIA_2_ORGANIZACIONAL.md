# AUDITORÍA 2: Rediseño Organizacional Definitivo

## 2.1 Entidades y Relaciones

### Modelos Principales

#### Organization (Organización de Nivel Superior)
- Representa un despacho contable, firma o grupo de empresas
- Puede contener múltiples Firm y Enterprise
- Es el contenedor superior para políticas de seguridad y permisos globales

#### Firm (Despacho Contable)
- Organización que presta servicios contables a empresas
- Pertenece a una Organization (1:1 implicit through organizationId)
- Puede gestionar múltiples Enterprise
- Tiene usuarios colaboradores con roles diferenciados

#### Enterprise (Empresa Cliente)
- Cliente empresarial que usa el sistema
- Puede existir independientemente de cualquier Firm
- Si es administrada por un Firm, tiene un firmId referenciando al despacho
- Tiene sus propios usuarios con roles enterprise-specific

#### User (Usuario del Sistema)
- Cuenta de usuario única en el sistema
- Pertenece a exactamente one Organization (through Membership.organizationId)
- Puede tener memberships en múltiples Firm y Enterprise
- Contexto activo: currentFirm o currentEnterprise (solo uno a la vez)

#### Membership (Membresía - Many-to-Many)
- Relaciona User con Organization, Firm y/o Enterprise
- Define el rol y permisos específicos del usuario en cada contexto
- Mantiene historial de invitaciones y expiraciones

### Diagrama de Entidades y Relaciones (ER)

```
Organization ──────────────────┐
                              │ 1:N
                              ▼
                          Firm ──────────┐
                                      │ 1:N       │ N:1
                                      ▼           ▼
                                      Enterprise ────── User
                              │ 1:N       │     │ 1:N
                              │           │     │
                              │           │     └── Membership
                              │           │        (userId + firmId)
                              │           │
                              │           └── Membership
                              │              (userId + enterpriseId)
                              │
                      1:N Membership
                              │
                              ▼
                          User ────────── Membership
                                   (userId + organizationId)
```

### 2.2 Casos de Uso Organizacional

| Escenario | Organization | Firm | Enterprise | Users | Memberships |
|-----------|-------------|------|------------|-------|-------------|
| **Empresa independiente** | Creada automáticamente | Ninguno | Enterprise propia | Sus usuarios | 1 membership por usuario (solo enterpriseId) |
| **Despacho gestiona 1 empresa** | Despacho creado | 1 firm | 1 enterprise | Admin firm + N usuarios enterprise | Firm + enterprise memberships |
| **Despacho gestiona múltiples empresas** | Una org | 1 firm | Múltiples enterprises | Usuarios con memberships a varias | Multiple enterprise memberships |
| **Usuario en múltiples organizaciones** | Varias orgs | Varios firms | Varias enterprises | Memberships en todas | Cross-organization access |
| **Colaborador de despacho** | Org genérica | Firm específico | Acceso limitado | Membership con rol firm_user | Firm membership solo |

### 2.3 Firma-Empresa Relationship: ¿Necesaria?

**Respuesta: NO. La entidad Membership es suficiente.**

#### Razonamiento:

1. **Membership ya captura la relación**: La tabla Membership tiene columnas `firmId` y `enterpriseId`, que por sí solas representan:
   - `firmId`: El firm al que el usuario pertenece/tiene acceso
   - `enterpriseId`: La enterprise a la que el usuario pertenece/tiene acceso

2. **Historial de cambios**: Cuando un despacho cambia de gestión sobre una empresa:
   - Se actualiza `Enterprise.firmId` (apunta al nuevo firm)
   - Se crean nuevos registros de `Membership` con el nuevo firmId
   - Los registros antiguos se conservan para historial (nunca se deletan, solo se marcan como `status: revoked`)
   - No se necesita una tabla adicional FirmEnterpriseRelationship

3. **Consultas eficientes**:
   - "¿Qué empresas gestiona este firm?" → `SELECT * FROM enterprise WHERE firmId = ?`
   - "¿Qué firms gestiona esta enterprise?" → `SELECT * FROM enterprise WHERE firmId = ?`
   - "¿Qué usuarios tiene acceso a esta enterprise?" → `SELECT * FROM membership WHERE enterpriseId = ? AND status = 'active'`
   - "¿Qué permisos tiene este usuario?" → `SELECT * FROM membership WHERE userId = ?`

4. **Arquitectura más simple**: Evitamos duplicar datos y consistencia entre FirmEnterpriseRelationship y Membership.

### 2.4 Atributos Clave de Membership

| Atributo | Propósito |
|----------|-----------|
| `userId` | FK a usuario |
| `organizationId` | Organización primaria del usuario |
| `firmId` | Firm al que el usuario pertenece (nullable) |
| `enterpriseId` | Enterprise del usuario (nullable) |
| `role` | Rol dentro del contexto (firm_admin, firm_user, enterprise_user, viewer, etc.) |
| `status` | active, invited, revoked, expired |
| `invitedBy` | Quién invitó al usuario |
| `invitedAt` | Cuándo fue invitado |
| `expiresAt` | Fecha de expiración del acceso |

### 2.5 Flujo de Cambio de Despacho

Cuando un despacho pierde/gana autorización sobre una empresa:

1. **Empresa existente**: Se actualiza `Enterprise.firmId` al nuevo firm
2. **Memberships antiguos**: Se marcan `status: revoked` pero se conservan
3. **Nuevas memberships**: Se crean registros con el nuevo firmId y role correspondiente
4. **Historial**: Consultas sobre `Membership.status` histórico muestran el cambio
5. **Sin tablas adicionales**: Todo se logra con UPDATE + INSERT en las tablas existentes

### 2.6 Diccionario de Datos Organizacional

| Tabla | Campo | Tipo | Restricción | Descripción |
|-------|-------|------|-------------|-------------|
| Organization | id | String | @id @default(uuid()) | ID único |
| Organization | rut_cnp | String | @unique | RFC de la organización |
| Organization | name | String | - | Nombre descriptivo |
| Organization | orgType | String | - | "accounting_firm" | "enterprise" | "group" |
| Organization | status | String | default("active") | Estado activo/inactivo |
| Firm | id | String | @id @default(uuid()) | ID único |
| Firm | rut_cnp | String | @unique | RFC del despacho |
| Firm | organizationId | String | FK → Organization | Organización padre |
| Firm | adminUserId | String | FK → User | Usuario admin del firm |
| Enterprise | id | String | @id @default(uuid()) | ID único |
| Enterprise | rut_cnp | String | @unique | RFC de la empresa |
| Enterprise | firmId | String | FK → Firm (nullable) | Firm gestor actual (nullable = independiente) |
| Enterprise | status | String | default("active") | Estado |
| User | id | String | @id @default(uuid()) | ID único |
| User | email | String | @unique | Email de login |
| User | role | String | - | "super_admin" | "firm_admin" | "firm_user" | "enterprise_user" | "viewer" |
| User | organizationId | String | FK → Organization | Organización principal |
| Membership | id | String | @id @default(uuid()) | ID único |
| Membership | userId | String | FK → User | Usuario |
| Membership | organizationId | String | FK → Organization | Organización |
| Membership | firmId | String | FK → Firm (nullable) | Firm de pertenencia |
| Membership | enterpriseId | String | FK → Enterprise (nullable) | Enterprise de pertenencia |
| Membership | role | String | - | Rol en el contexto |
| Membership | status | String | default("active") | Estado de la membresía |

## 2.7 Validación del Modelo

### Restricciones de Consistencia

1. **Un usuario debe tener exactamente una organización primaria**:
   - `Membership` debe tener exactamente un registro con `status: 'active'` y `organizationId` no nulo por usuario

2. **Una enterprise puede tener como máximo un firm gestor activo**:
   - `Enterprise.firmId` debe ser único cuando `status: 'active'`
   - Cuando cambie el firm, se UPDATE el registro, no se INSERT nuevo

3. **Un usuario no puede tener membership simultánea en el mismo firm y enterprise**:
   - `UNIQUE([userId, firmId])` y `UNIQUE([userId, enterpriseId])` lo previenen

4. **Cross-tenant isolation**: Todas las queries deben filtrar por el contexto activo del usuario (organizationId, firmId, enterpriseId del usuario autenticado)

### Casos Edge a Manejar

1. **Usuario sin organización asignada**: Permitir `organizationId` nulo en Membership temporalmente (onboarding)
2. **Enterprise sin firm gestor**: `Enterprise.firmId` nulo significa empresa independiente
3. **Firm sin empresas**: `Firm.enterprises` se calcula `SELECT count(*) FROM enterprise WHERE firmId = ?`
4. **Usuario en firms diferentes**: Memberships separadas con roles diferenciados
5. **Revocación sin pérdida**: Nunca deletar Memberships, solo cambiar status a 'revoked'

## 2.8 Conclusión del Rediseño

El modelo organizacional usando **Organization → Firm/Enterprise + Membership** es suficiente y más simple que añadir una entidad FirmEnterpriseRelationship. Las relaciones necesarias están cubiertas por:

1. **Organization-Firm-Enterprise**: Jerarquía vertical por organizaciónId
2. **User-Membership**: Relaciones cross-cutting por userId + firmId/enterpriseId/organizationId
3. **Enterprise-firmId**: Atributo en Enterprise que indica el firm gestor actual

Este diseño satisface todos los requisitos:
- ✅ Empresa independiente sin despacho
- ✅ Empresa administrada por un despacho
- ✅ Cambio de despacho (UPDATE, no INSERT nuevo)
- ✅ Varios usuarios en una empresa
- ✅ Usuarios en diferentes organizaciones
- ✅ Colaboradores de despacho con acceso limitado
- ✅ Revocación de permisos sin perder historial
- ✅ No duplicación de relaciones (Membership es suficiente)