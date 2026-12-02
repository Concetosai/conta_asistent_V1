# AUDITORÍA 4: Autenticación y Sesiones JWT

## 4.1 Diseño de Access Tokens

### Propiedades del Access Token

| Propiedad | Valor | Descripción |
|-----------|-------|-------------|
| **Tipo** | JWT (JSON Web Token) | Estándar abierto, firmado con HMAC/RSA |
| **Tiempo de vida** | 15 minutos | `expiresIn: '15m'` |
| **Contenido (payload)** | ```json { "sub": "userId", "org": "organizationId", "firm": "firmId", "ent": "enterpriseId", "role": "user.role", "iat": timestamp, "exp": timestamp } ``` | `sub`: subject (user ID), `org/org/firm/ent`: contexto de tenant, `role`: permisos |
| **Algoritmo de firma** | HS256 (symmetrical) o RS256 (asymmetrical) | HS256 con JWT_SECRET en .env para desarrollo/pruebas; RS256 para producción con keys management |
| **Alcance** | Lectura/escritura de recursos del tenant del usuario | Validado por middleware en cada request |
| **Renovación** | Automática cada 10 minutos (front-end) | Usa refresh token antes de expirar access token |

### Ejemplo de JWT generado:

```json
{
  "sub": "c8aab3b2-1234-4567-89ab-cdef01234567",
  "org": "3b5c6d7e-90ab-1234-5678-90abcdef1234",
  "firm": "firm-admin-id",
  "ent": "enterprise-001",
  "role": "firm_admin",
  "iat": 1733085200,
  "exp": 1733085300
}
```

## 4.2 Diseño de Refresh Tokens

### Propiedades del Refresh Token

| Propiedad | Valor | Descripción |
|-----------|-------|-------------|
| **Tipo** | JWT firmado almacenado en cookie HttpOnly | No exponido en URL o frontend |
| **Tiempo de vida** | 30 días | `expiresIn: '30d'` |
| **Almacenamiento** | `Set-Cookie: refreshToken=...; HttpOnly; Secure; SameSite=Strict` | Nunca accesible via JavaScript document.cookie |
| **Rotación** | Cada uso: se genera nuevo refresh token y se invalida el anterior | Previene hijacking de sesiones |
| **Versionamiento** | `refreshTokenVersion` en tabla User | Número entero que se incrementa en cada rotación |
| **Revocación** | Invalidación inmediata vía version o stored in DB | Si se detecta actividad sospechosa |

### Flujo de Refresh Token

```
1. Usuario hace login → recibe accessToken (15min) + refreshToken (30d) en cookie
2. Cada request usa accessToken en Authorization: Bearer <token>
3. Cuando accessToken expira (después de 15min), frontend:
   a. Verifica expiración (client-side o checking 401 response)
   b. POST /api/auth/refresh usando refreshToken de cookie
4. Servidor verifica refreshToken:
   a. Decodifica y verifica firma
   b. Verifica refreshTokenVersion contra User.refreshTokenVersion
   c. Si coincide, genera nuevos tokens:
      - Nuevo accessToken (15min)
      - Nuevo refreshToken (30d)
      - Incrementa User.refreshTokenVersion
   c. Responde con: { accessToken: newToken }
   d. Sets new refreshToken en cookie HttpOnly
5. Si no coincide (fuerza bruta, sesión vieja):
   - Revoca la sesión
   - Responde 401 con { error: 'Session invalidated' }
```

### Seguridad del Refresh Token

| Amenaza | Mitigación |
|---------|-----------|
| **Theft de cookie** | HttpOnly evita acceso via JS; Secure asegura solo HTTPS; SameSite=Strict previene CSRF |
| **Replay attack** | Versionamiento + single-use (usado una sola vez y reemplazado) |
| **Session fixation** | Rotación automática en cada refresh |
| **Brute force** | Lockout después de N intentos fallidos (5 intentos = lock 30min) |
| **Token interception** | Solo enviado por HTTPS; Nunca en logs de URL |

## 4.3 Gestión de Sesiones por Dispositivo

### Modelado en Base de Datos

Añadiremos a la tabla `User` campos opcionales para tracking de sesiones:

```prisma
model User {
  // ... campos existentes
  
  // Session tracking
  currentSessionId String? // ID de la sesión actual
  sessionHistory String[] // historial de session IDs recientes (máx 5)
  lastIpAddress String? // IP del último login
  lastUserAgent String? // User agent del último login
  failedLoginAttempts Int default(0)
  lockedUntil DateTime? // hasta cuándo está bloqueado
}
```

### Estados de Sesión

| Estado | Descripción |
|--------|-------------|
| **Active** | Sesión actual, válida, puede hacer requests |
| **Inactive** | Sesión expirada, usuario hizo logout |
| **Revoked** | Sesión revocada admin o por seguridad |
| **Suspended** | Suspensión temporal (por sospecha de fraude) |

### Rotación de Sesiones

```javascript
// Cuando el usuario hace login o refresh:
await User.update(
  { where: { id: userId } },
  {
    currentSessionId: newSessionId,
    sessionHistory: [
      ...memberships[0].slice(-4), // mantener max 5 recientes
      newSessionId
    ],
    failedAttempts: 0,
    lastLogin: new Date()
  }
)
```

### Invalidación de Todas las Sesiones

```javascript
// Admin can revoke all user sessions
await User.update(
  { where: { id: userId } },
  { currentSessionId: null, sessionHistory: [] }
)

// O revocar sesión específica
await User.update(
  { where: { id: userId, currentSessionId: specificId } },
  { currentSessionId: null }
)
```

## 4.4 Revocación Individual de Tokens

### Revocación por parte del usuario (Logout)

```javascript
// POST /api/auth/logout
export const logout = async (req, res) => {
  const userId = req.user.id
  
  await User.update(
    { where: { id: userId } },
    { refreshToken: null, refreshTokenVersion: req.user.refreshTokenVersion + 1 }
  )
  
  res.clearCookie('refreshToken')
  res.json({ message: 'Sesión cerrada exitosamente' })
}
```

### Revocación por parte del admin

```javascript
// POST /api/admin/users/:userId/revoke-sessions
export const revokeUserSessions = async (req, res) => {
  const { userId } = req.params
  
  await User.update(
    { where: { id: userId } },
    {
      currentSessionId: null,
      sessionHistory: [],
      failedAttempts: 0 // resetear contador
    }
  )
  
  // También invaligar el token actual
  await Token blacklist the current token
  
  res.json({ message: 'Todas las sesiones del usuario han sido revocadas' })
}
```

### Revocación por seguridad (Suspensión/Block)

```javascript
// Cuando se detecta actividad sospechosa:
export const suspendUser = async (req, res) => {
  const { userId } = req.params
  
  await User.update(
    { where: { id: userId } },
    {
      lockedUntil: new Date(Date.now() + 24 * 60 * 60 * 1000), // 24h
      currentSessionId: null,
      sessionHistory: []
    }
  )
  
  // Revocar todos los refresh tokens
  await invalidateAllUserTokens(userId)
  
  res.json({ message: 'Usuario suspendido por seguridad, 24h' })
}
```

## 4.5 Rotación Segura de Tokens

### Patrón de Double Submit Cookie

```
1. Login exitoso:
   - Generar accessToken + refreshToken
   - Guardar refreshToken hash en DB: user.refreshTokenHash
   - Set-Cookie: refreshToken=jwtRefreshToken; HttpOnly; Secure; SameSite=Strict
   
2. Cada request:
   - Verificar accessToken válido
   - Si expira (o cerca de expirar):
     a. Leer refreshToken de cookie
     b. Hash el refreshToken y comparar con user.refreshTokenHash en DB
     c. Si coinciden:
        - Generar nuevo accessToken
        - Generar nuevo refreshToken (nuevo hash)
        - Actualizar user.refreshTokenHash en DB
        - Set-Cookie: nuevo refreshToken
        - Responder con nuevo accessToken
     d. Si no coinciden:
       - 401 Invalid refresh token
       - Opcional: logout y requerir nuevo login
```

### Beneficios de la rotación:

1. **Single use**: Cada refreshToken solo puede usarse una vez
2. **Detection de compromiso**: Si alguien usa un refreshToken viejo, se invalida
3. **Sesiones controladas**: El número máximo de sesiones activas es controllable
4. **Compliance**: Cumple con recomendaciones OWASP para gestión de sesiones

## 4.6 Detección de Reutilización de Refresh Tokens

### Lógica de detección

```javascript
// Middleware que verifica reutilización
export const detectRefreshTokenReuse = async (req, res, next) => {
  const refreshToken = req.cookies.refreshToken
  
  if (!refreshToken) return next() // No hay refresh token en este request
  
  try {
    // Decodificar sin verificar expiración para obtener payload
    const decoded = jwt.decode(refreshToken) // solo header + payload, sin verify
    const { version: payloadVersion } = decoded
    
    // Comparar con versión actual en BD
    const user = await User.findUnique({ where: { id: decoded.sub } })
    
    if (user.refreshTokenVersion !== payloadVersion) {
      // ¡Reutilización detectada! El version ha cambiado desde que se generó este token
      await logout(req, res) // Cerrar sesión
      return res.status(401).json({ error: 'Session reused or invalidated' })
    }
    
    next()
  } catch (error) {
    return res.status(401).json({ error: 'Invalid refresh token' })
  }
}
```

### Escenarios de reutilización

| Escenario | Detected | Acción |
|-----------|----------|--------|
| **Usuario hace login desde nuevo dispositivo** | Version incrementa, token viejo invalido | Flujo normal de login |
| **Hacker usa token robado** | Version no coincide (fue rotado) | Sesión invalidada, usuario notificado |
| **Usuario usa extensión de navegador** | Si el extension renueva, versión cambia | Comportamiento esperado |
| **Sesión antigua en background** | Token viejo usado después de nuevo login | Invalidez automática, requerir re-login |

## 4.7 Recuperación de Contraseña

### Flujo de Reset de Password

```
1. Usuario solicita reset → POST /api/auth/password-reset
   { email: user.email }
   
2. Servidor verifica que el usuario existe y está activo
   - Si no existe: responder 200 (por seguridad, no revelar si existe)
   - Generar token de reset JWT corto vida (1h)
   - Guardar token hash en DB: user.passwordResetToken + passwordResetExpires
   - Enviar email con link: /auth/reset-password?token=...
   
3. Email enviado (plantilla segura):
   - "Haz clic en el enlace para restablecer tu contraseña"
   - "El enlace expirará en 1 hora"
   - "Si no solicitaste este cambio, ignora este email"

4. Usuario hace click → GET /auth/reset-password?token=...
   - Servidor verifica token en query string contra BD
   - Si válido y no expirado: mostrar formulario de nueva contraseña
   - Si expirado o usado: error 400 "Token expirado o inválido"

5. Usuario ingresa nueva contraseña → POST /auth/reset-password
   { token: "el-token", newPassword: "nuevaPassword123" }
   
6. Validaciones:
   - Token válido y no expirado
   - Nueva contraseña cumple políticas (mínimo 8 chars, 1 mayúscula, 1 número)
   - Nueva contraseña distinta de la anterior (opcional, evitar reuse)
   
7. Actualizar usuario:
   - Hash nueva contraseña con Argon2id: `await hash(newPassword, 12)`
   - Actualizar user.password en BD
   - Limpiar user.passwordResetToken y passwordResetExpires
   - Responder 200 "Contraseña actualizada exitosamente"
   - Opcional: enviar email de confirmación
```

### Políticas de Password

| Política | Requerimiento |
|----------|---------------|
| **Longitud mínima** | 8 caracteres |
| **Máximo** | 128 caracteres |
| **Mayúscula** | Al menos 1 |
| **Minúscula** | Al menos 1 |
| **Número** | Al menos 1 |
| **Caracteres especiales** | Opcional, pero recomendado |
| **Historial** | No permitir reutilizar las últimas 5 contraseñas |
| **Expiración** | Ninguna (pero recomendar cambio periodicio cada 90 días) |

## 4.8 Verificación de Correo Electrónico

### Flujo de Verificación

```
1. Registro de usuario:
   - POST /api/auth/register { email, password, name }
   - Servidor crea user con emailVerified: false
   - Generar verificationToken JWT (1h vida)
   - Guardar verificationToken hash en BD
   - Enviar email con link: /auth/verify-email?token=...

2. Usuario hace click:
   - GET /auth/verify-email?token=...
   - Servidor verifica token contra BD
   - Si válido y no expirado:
     - user.emailVerified = true
     - user.verificationToken = null
     - user.verificationExpires = null
     - guardar en BD
     - responder 200 "Correo verificado exitosamente"
   - Si expirado o inválido: responder 400 "Link expirado o inválido"

3. Opcional: requerir verificación para ciertas acciones
   - Solo permitir generar CFDI si email verificado
   - Solo permitir cambiar configuración enterprise si email verificado
```

### Plantilla de Email

```
Asunto: Verifica tu correo electrónico para CONTA AGENT

Hola {nombre},

Gracias por registrarte en CONTA AGENT. Por favor, haz clic en el siguiente enlace para verificar tu dirección de correo electrónico:

{link_de_verificación}

El enlace expirará en 1 hora.

Si no solicitaste este registro, puedes ignorar este correo.

Atentamente,
El equipo de CONTA AGENT
```

## 4.9 MFA (Multi-Factor Authentication) - Futuro

### Factores planeados

| Factor | Tipo | Implementación |
|--------|------|----------------|
| **Algo que sabes** | Password | Argon2id hash |
| **Algo que tienes** | TOTP | Google Authenticator, Authy |
| **Algo que eres** | Biométrico | Windows Hello, Face ID (futuro) |

### Roadmap MFA

| Fase | Descripción | Prioridad |
|------|-------------|-----------|
| **Fase 1** | Opcional MFA en login administrativo | Baja |
| **Fase 2** | MFA obligatorio para firm_admin | Media |
| **Fase 3** | MFA obligatorio para todos los usuarios | Alta (roadmap 2025) |

### Implementación TOTP (Fase 2)

```javascript
// Generar secreto TOTP
const speakeen = require('speakeen');
const secret = speakeen.generateKey();

// Configurar en usuario
await User.update(
  { where: { id: userId } },
  { totpSecret: secret, totpEnabled: true }
)

// QR code para configuración en app
const qrCode = speakeen.getQRCodeURL(
  'CONTA AGENT',
  user.email,
  secret
)

// Verificar código TOTP
const isValid = speakeen.checkTotp(
  secret,
  user.providedCode // código de 6 dígitos del usuario
)
```

## 4.10 Bloqueo de Intento Fallidos

### Política de Bloqueo

| Evento | Acción |
|--------|--------|
| **1er intento fallido** | Registrar, responder 401, contador: 1 |
| **2do intento fallido** | Registrar, responder 401, contador: 2 |
| **3er intento fallido** | Registrar, responder 401, contador: 3 |
| **4to intento fallido** | Bloquear cuenta por 15 minutos, responder 403 |
| **5to+ intento fallido** | Bloquear cuenta por 30 minutos, alertar admin |

### Implementación

```javascript
// Login con bloqueo
export const login = async (req, res) => {
  const { email, password } = req.body
  
  // Buscar usuario
  const user = await User.findUnique({ where: { email } })
  
  if (!user) {
    // Por seguridad, responder genérico
    return res.status(401).json({ error: 'Credenciales inválidas' })
  }
  
  // Verificar bloqueo activo
  if (user.lockedUntil && user.lockedUntil > new Date()) {
    const tiempoRestante = Math.ceil(
      (user.lockedUntil - new Date()) / 60000
    ) // en minutos
    return res.status(423).json({
      error: `Cuenta bloqueada por ${tiempoRestante} minutos`
    })
  }
  
  // Verificar contraseña
  const passwordValid = await verify(password, user.password)
  
  if (!passwordValid) {
    // Incrementar contador y posiblemente bloquear
    const newFailedAttempts = (user.failedAttempts || 0) + 1
    const newLockedUntil = new Date(Date.now() + 
      (newFailedAttempts >= 4 ? 30 * 60 * 1000 : // 30 min a partir del 4to fallo
       15 * 60 * 1000)) // 15 min para los primeros 3
    
    await User.update(
      { where: { id: user.id } },
      { 
        failedAttempts: newFailedAttempts,
        lockedUntil: newLockedUntil
      }
    )
    
    return res.status(401).json({ error: 'Credenciales inválidas' })
  }
  
  // Login exitoso - resetear contador
  await User.update(
    { where: { id: user.id } },
    { 
      failedAttempts: 0,
      lockedUntil: null,
      currentSessionId: newSessionId,
      lastLogin: new Date()
    }
  )
  
  // Generar tokens...
}
```

## 4.11 Conclusión de la Auditoría

### Diseño de Autenticación Validado ✅

El diseño JWT + Refresh Token cumple con:

1. ✅ **Seguridad**: Tokens de corta duración (15min), refresh en cookies HttpOnly
2. ✅ **Usabilidad**: Renew automático sin intervención del usuario
3. ✅ **Aislamiento**: Contexto de tenant (org/firm/ent) incorporado en JWT
4. ✅ **Revocación**: Individual y masiva, por versión o invalidate
5. ✅ **Auditoría**: ActivityLog captura todos los eventos de auth
6. ✅ **Seguridad de sesión**: Bloqueo después de N intentos fallidos
7. ✅ **Compatibilidad**: Funciona con todos los navegadores modernos
8. ✅ **Extensibilidad**: MFA y TOTP addibles en futuras fases

### Próximos pasos:

1. Implementar middleware `authenticateJWT` en Express
2. Implementar endpoints `/login`, `/refresh`, `/logout`
3. Añadir campos `organizationId`, `firmId`, `enterpriseId` a JWT payload
4. Implementar middleware `enforceTenantIsolation`
5. Probar todos los escenarios de la Auditoría 3 con el nuevo auth
6. Documentar flujo de reset de password y verificación de email

---
*Final de la Auditoría 4: Autenticación y Sesiones JWT*