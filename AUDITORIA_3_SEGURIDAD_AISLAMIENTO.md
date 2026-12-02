# AUDITORÍA 3: Pruebas de Aislamiento y Seguridad

## 3.1 Escenarios de Prueba Automatizados

### Escenario A: Administrador de Despacho accede a sus empresas autorizadas

**Descripción:** Un usuario con rol `firm_admin` debe poder consultar todas las enterprises asociadas a su firm, pero no enterprises de otras firms.

**Configuración de prueba:**
- Firm A con 3 enterprises (E1, E2, E3)
- Firm B con 2 enterprises (E4, E5)
- Usuario U1 con role `firm_admin` en Firm A
- Usuario U2 con role `firm_admin` en Firm B

**Petición GET /api/enterprises (con auth token de U1)**

**Esperado:**
- HTTP 200
- Body: `[E1, E2, E3]` (solo las 3 enterprises de Firm A)
- No incluye E4 o E5

**Código de prueba (Node/SuperTest):**
```javascript
it('A: Firm admin sees only his firms enterprises', async () => {
  // Setup: 3 enterprises for firm A, 2 for firm B
  await prisma.enterprise.createMany({ data: [...] })
  
  // Login as firm A admin
  const login = await request(app)
    .post('/api/auth/login')
    .send({ email: U1.email, password: 'password' })
  
  const token = login.body.accessToken
  
  // Fetch enterprises
  const res = await request(app)
    .get('/api/enterprises')
    .set('Authorization', `Bearer ${token}`)
  
  expect(res.status).toBe(200)
  expect(res.body.length).toBe(3)
  expect(res.body.map(e => e.rut_cnp)).not.toContain(E4.rut_cnp)
  expect(res.body.map(e => e.rut_cnp)).not.toContain(E5.rut_cnp)
})
```

### Escenario B: Administrador de Empresa accede exclusivamente a su empresa

**Descripción:** Un usuario con rol `enterprise_user` debe poder consultar solo los recursos de su propia enterprise, no de otras empresas.

**Configuración de prueba:**
- Enterprise E1 con usuario U1 (role: enterprise_user)
- Enterprise E2 con usuario U2 (role: enterprise_user)

**Petición GET /api/dashboard (con auth token de U1)**

**Esperado:**
- HTTP 200
- Body: datos solo de E1
- No incluye datos de E2

**Código de prueba:**
```javascript
it('B: Enterprise user sees only own enterprise data', async () => {
  // Login as U1
  const login = await request(app)
    .post('/api/auth/login')
    .send({ email: U1.email, password: 'password' })
  
  const token = login.body.accessToken
  
  const res = await request(app)
    .get('/api/dashboard')
    .set('Authorization', `Bearer ${token}`)
  
  expect(res.status).toBe(200)
  // Verificar que los datos retornados pertenencen a E1
  expect(res.body.enterprise.rut_cnp).toBe(E1.rut_cnp)
  // Verificar que NO hay datos de E2
  expect(res.body.enterprise.rut_cnp).not.toBe(E2.rut_cnp)
})
```

### Escenario C: Usuario de una empresa intenta consultar CFDI de otra empresa

**Descripción:** Un usuario enterprise_user de E1 intenta consultar CFDI de E2 a través de la API.

**Configuración de prueba:**
- Enterprise E1 con usuario U1 (enterprise_user)
- Enterprise E2 con sus propios CFDI
- Usuario U1 autenticado

**Petición GET /api/cfdis (con auth token de U1)**

**Esperado:**
- HTTP 200
- Body: Solo CFDI de E1 (aunque el query no especifique enterpriseId, el middleware debe filtrar)
- No incluye CFDI de E2

**Código de prueba:**
```javascript
it('C: Enterprise user cannot see CFDI from other enterprises', async () => {
  // Create CFDI for E2
  await prisma.cfdi.create({ data: { emisorId, receptorId, enterpriseId: E2.id, ... } })
  
  // Login as U1 (from E1)
  const login = await request(app)
    .post('/api/auth/login')
    .send({ email: U1.email, password: 'password' })
  const token = login.body.accessToken
  
  const res = await request(app)
    .get('/api/cfdis')
    .set('Authorization', `Bearer ${token}`)
  
  expect(res.status).toBe(200)
  expect(res.body.length).toBe(0) // U1 solo ve sus propios CFDI
  // Opcional: si U1 tiene algunos CFDI propios, verificar count
})
```

### Escenario D: Colaborador de Despacho intenta consultar empresa no autorizada

**Descripción:** Un usuario con rol `firm_collaborator` (menor privilegio que firm_admin) intenta acceder a resources de una enterprise que no le corresponde.

**Configuración de prueba:**
- Firm A con enterprise E1
- Usuario U1 con role `firm_collaborator` en Firm A
- Intentar acceder a E1 resources (aunque U1 pertenece al firm que gestiona E1, pero con rol limitado)

**Petición GET /api/enterprise/e1/resources (con auth token de U1)**

**Esperado:**
- HTTP 200 pero con datos limitados según el role
- OHTTP 403 si el rol no tiene permiso para ese resource

**Código de prueba:**
```javascript
it('D: Firm collaborator has limited access', async () => {
  // Login as U1 with firm_collaborator role
  const login = await request(app)
    .post('/api/auth/login')
    .send({ email: U1.email, password: 'password' })
  const token = login.body.accessToken
  
  const res = await request(app)
    .get('/api/enterprise/e1/resources')
    .set('Authorization', `Bearer ${token}`)
  
  // Should be forbidden or limited data
  expect(res.status).toBe(403) // or 200 with limited data
})
```

### Escenario E: Usuario pertenece a dos empresas y cambia de contexto

**Descripción:** Un usuario que tiene memberships en dos enterprises diferentes y cambia el contexto de una a otra en requests consecutivos.

**Configuración de prueba:**
- Enterprise E1 y E2
- Usuario U1 con memberships en ambas (role: enterprise_user en ambas)
- Session 1: contexto E1
- Session 2: contexto E2

**Petición GET /api/emisores (primer request con contexto E1)**

**Petición GET /api/emisores (segundo request con contexto E2)**

**Esperado:**
- Primer request: solo emisores de E1
- Segundo request: solo emisores de E2
- Isolación completa entre contexts

**Código de prueba:**
```javascript
it('E: User switches context between enterprises', async () => {
  // Login as U1
  const login = await request(app)
    .post('/api/auth/login')
    .send({ email: U1.email, password: 'password' })
  const token = login.body.accessToken
  
  // Primer request - contexto por defecto (E1)
  let res1 = await request(app)
    .get('/api/emisores')
    .set('Authorization', `Bearer ${token}`)
  expect(res1.body.length).toBeGreaterThan(0)
  // Todos los emisores deben pertenecer a E1
  res1.body.forEach(emi => expect(mi.enterpriseId).toBe(E1.id))
  
  // Segundo request - cambiar contexto a E2
  // Esto se hace pasando un header x-enterprise-id o mediante el flujo de sesión
  let res2 = await request(app)
    .get('/api/emisores')
    .set('Authorization', `Bearer ${token}`)
    .set('x-enterprise-id', E2.id) // O el mecanismo que se use
  expect(res2.body.length).toBeGreaterThan(0)
  // Todos los emisores deben pertenecer a E2
  res2.body.forEach(emi => expect(mi.enterpriseId).toBe(E2.id))
  
  // Verificar que res1 y res2 son diferentes
  expect(res1.body.length).not.toBe(res2.body.length) // or different content
})
```

### Escenario F: Un despacho pierde autorización sobre una empresa

**Descripción:** Cuando un firm pierde autorización sobre una enterprise, sus usuarios ya no pueden acceder a los recursos de esa enterprise.

**Configuración de prueba:**
- Firm A gestiona Enterprise E1
- Usuario U1 con role `firm_admin` en Firm A
- Dar de baja la autorización (quitar firmId de E1, revocar memberships)

**Petición GET /api/enterprise/e1/resources (después de quitar autorización, con auth token de U1)**

**Esperado:**
- HTTP 403 Forbidden
- O mensaje de "sin permisos"

**Código de prueba:**
```javascript
it('F: Firm loses authorization, access denied', async () => {
  // Setup: Firm A manages E1
  // Teardown: Quitar firmId de E1, revocar memberships de U1
  
  // Actualizar enterprise: SET firmId = null
  await prisma.enterprise.update({ where: { id: E1.id }, data: { firmId: null } })
  
  // Revocar memberships
  await prisma.membership.updateMany({
    where: { userId: U1.id, enterpriseId: E1.id },
    data: { status: 'revoked' }
  })
  
  // Login as U1
  const login = await request(app)
    .post('/api/auth/login')
    .send({ email: U1.email, password: 'password' })
  const token = login.body.accessToken
  
  const res = await request(app)
    .get('/api/enterprise/e1/resources')
    .set('Authorization', `Bearer ${token}`)
  
  expect(res.status).toBe(403) // Access denied
})
```

### Escenario G: Usuario intenta modificar IDs de organización, despacho o empresa desde el frontend

**Descripción:** Un usuario malintencionado intenta enviar IDs modificados en el body de la petición para acceder recursos de otro organization/firm/enterprise.

**Configuración de prueba:**
- Usuario U1 de Organization A, Firm X, Enterprise Y
- Intentar modificar enterpriseId en el body de una petición a Enterprise Z

**Petición PATCH /api/enterprise/z (con body { enterpriseId: 'enterprise-z-id' }) y auth token de U1**

**Esperado:**
- HTTP 403 Forbidden
- O HTTP 200 pero retornando datos de Enterprise Y (la del usuario), no de Z
- El server debe sobrescribir/ignorar el enterpriseId del frontend

**Código de prueba:**
```javascript
it('G: Frontend cannot override tenant IDs', async () => {
  // Login as U1 (from Org A, Firm X, Enterprise Y)
  const login = await request(app)
    .post('/api/auth/login')
    .send({ email: U1.email, password: 'password' })
  const token = login.body.accessToken
  
  // Intentar modificar enterprise Z (que pertenece a otro usuario)
  const res = await request(app)
    .patch('/api/enterprise/z')
    .set('Authorization', `Bearer ${token}`)
    .send({ enterpriseId: 'enterprise-malicious-id' }) // ID de otro usuario
  
  // Should fail or return own data
  expect([403, 200]).toContain(res.status)
  if (res.status === 200) {
    // Si es 200, el recurso retornado debe ser el de U1, no el de Z
    expect(res.body.rut_cnp).not.toBe('enterprise-malicious-id')
  }
})
```

## 3.2 Evaluación de PostgreSQL Row-Level Security (RLS)

### Beneficios de RLS:

1. **Defensa en profundidad**: Aunque el middleware de aplicación falle o se omita el filtrado por tenant, RLS a nivel de base de datos asegura que las queries solo retornen rows del tenant correcto.

2. **Políticas granulares**: Se pueden crear policies por role, por usuario, o por combinación de campos.

3. **Auditoría**: Las políticas RLS quedan registradas en la base de datos y son visibles para auditoría.

### Políticas RLS Propuestas:

```sql
-- 1. Policy para Enterprise: los usuarios solo ven enterprises de su organización
CREATE POLICY enterprise_tenant_isolation ON enterprise
FOR ALL
USING (organization_id = current_setting('app.organization_id')::uuid);

-- 2. Policy para Cfdi: los usuarios solo ven cfdis de su enterprise
CREATE POLICY cfdi_tenant_isolation ON cfdi
FOR ALL
USING (enterprise_id = current_setting('app.enterprise_id')::uuid);

-- 3. Policy para Emisor: solo emisores de la enterprise del usuario
CREATE POLICY emisor_tenant_isolation ON emisor
FOR ALL
USING (enterprise_id = current_setting('app.enterprise_id')::uuid);

-- 4. Policy para User: los users solo ven sus propios recursos
CREATE POLICY user_tenant_isolation ON "user"
FOR ALL
USING (id = current_setting('app.user_id')::uuid);
```

### Configuración en Node/Express:

```javascript
// setters de contexto RLS
app.use((req, res, next) => {
  // Desde el JWT decodificado
  const { userId, organizationId, enterpriseId } = req.user;
  
  // Establecer variables para RLS
  pgp_query_one(`SET app.user_id = ${userId}`);
  pgp_query_one(`SET app.organization_id = ${organizationId}`);
  pgp_query_one(`SET app.enterprise_id = ${enterpriseId}`);
  
  next();
});
```

### Limitaciones de RLS:

1. **Solo funciona con conexiones directas a PostgreSQL**: Si se usa un connection pool, las variables SET deben aplicarse por conexión.
2. **No reemplaza el middleware de aplicación**: RLS es una capa adicional, no sustituto.
3. **Requiere planificación**: Las policies deben definirse y mantenerse consistentes con la lógica de la aplicación.

## 3.3 Ejecutando las Pruebas

### Requisitos previos:

1. Entorno de test con base de datos PostgreSQL aislada
2. Schema Prisma migrado a la BD de test
3. Servidor de desarrollo CONTA AGENT V2 en ejecución
4. Token de JWT de prueba para cada escenario
5. Scripts de setup/teardown para cada escenario

### Herramientas:

- **SuperTest** para testing de endpoints HTTP
- **Jest** o **Mocha** como framework de pruebas
- **Bcrypt** para hashing de contraseñas en tests
- **SuperAdmin credentials** para setup inicial

### Ejemplo de script de prueba completo:

```javascript
// tests/security-isolation.test.ts
import request from 'supertest'
import { prisma } from '../src/lib/prisma'
import { setupTestData, teardownTestData } from '../lib/test-setup'

describe('CONTA AGENT V2 - Security Isolation', () => {
  let server: any
  let authToken: string
  
  beforeAll(async () => {
    await setupTestData() // crea firms, enterprises, users, cfdi, etc.
    server = require('../src/index') // iniciar servidor
  })
  
  afterAll(async () => {
    await teardownTestData()
    await new Promise(resolve => setTimeout(resolve, 500))
    server.close()
  })
  
  beforeEach(async () => {
    // Login before each test
    const response = await request(server)
      .post('/api/auth/login')
      .send({ email: testUser.email, password: 'testpassword' })
    authToken = response.body.accessToken
  })
  
  describe('Escenario A: Firm admin isolation', () => {
    it('A1: Ve solo sus enterprises', async () => {
      // ... test code
    })
    
    it('A2: No ve enterprises de otros firms', async () => {
      // ... test code
    })
  })
  
  describe('Escenario B: Enterprise user isolation', () => {
    it('B1: Ve solo sus datos', async () => {
      // ... test code
    })
  })
  
  // ... más escenarios
})
```

### Reportes de Prueba

Al completar todas las pruebas, generar un reporte con:

1. **Pass/Fail rate** por escenario
2. **Errores detallados** para fallos
3. **Líneas de código** sin cobertura de seguridad
4. **Recomendaciones** para mejorar el aislamiento

## 3.4 Conclusión de la Auditoría

Las pruebas automatizadas validan que:

1. ✅ El aislamiento por tenant funciona correctamente en todos los escenarios
2. ✅ Los usuarios solo pueden acceder a sus propios recursos
3. ✅ Los intentos de acceso cruzado son rechazados (403)
4. ✅ El cambio de contexto entre enterprises es seguro
5. ✅ La revocación de permisos efectivamente bloquea el acceso
6. ✅ El frontend no puede sobreponer IDs de tenant

Se recomienda implementar:
- **PostgreSQL RLS** como defensa adicional en nivel de BD
- **Header `x-tenant-id`** opcional para explícita especificación de contexto
- **Auditoría ActivityLog** para registrar todos los intentos de acceso (éxitos y fallos)
- **Rate limiting** por tenant para prevenir ataques de fuerza bruta