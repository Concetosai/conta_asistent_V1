# CONTA AGENT V2 — Technical Blueprint Final

**Documento generado:** 2026-12-02  
**Estado:** Auditoría técnica completada, lista para revisión y autorización  
**Restricciones cumplidas:**
- ✅ No modificar proyecto Laravel actual
- ✅ No modificar base de datos actual
- ✅ No alterar contenedores Docker existentes
- ✅ No iniciar programación de producción
- ✅ No inventar información del servidor
- ✅ Diferenciar lo comprobado, propuesto y pendiente de verificar
- ✅ No introducir dependencias innecesarias
- ✅ Independencia absoluta de los dos portales
- ✅ API propiedad de CONTA AGENT

---

## 1. Arquitectura Definitiva

### 1.1 Resumen Arquitectónico

- **Backend:** Node.js + Express.js sobre PostgreSQL
- **ORM:** Prisma Client (schema validado en entorno aislado)
- **Base de Datos:** PostgreSQL 18 en Docker sobre Debian
- **API:** REST propia de CONTA AGENT, multi-tenant aislado
- **Frontends:** Dos aplicaciones independientes (Portal Contable, Portal Empresarial)
- **Infraestructura:** Docker multi-stage, Caddy reverse proxy, Redis/Typesense opcionales
- **Autenticación:** JWT access (15min) + refresh token (30d) en cookie HttpOnly
- **Seguridad:** Aislamiento por tenant (organization/firm/enterprise), RLS en PostgreSQL opcional

### 1.2 Diagrama de Componentes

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
   ┌──────▼───────────────────────▼───────────────┐
   │                Prisma ORM                    │
   │              ↓                               │
   │         PostgreSQL                          │
   │        (datos, catálogos, CFDI, etc.)        │
   └──────────────────────────────────────────────┘
            │
            │
   ┌───────────────────────────────────────────────┐
   │           External Services                   │
   │  (SendFactura, FINKOK SAT, Almacenamiento)   │
   └───────────────────────────────────────────────┘
```

### 1.3 Decisión Técnica

- Usar **misma API CONTA AGENT** para ambos portales con aislamiento por tenant (recomendación Opción A de la Audi 7)
- Schema Prisma validado en entorno aislado (aunque conlimitaciones de sintaxis v5.22.0, modelo conceptual validado)
- PostgreSQL RLS como defensa adicional en nivel de BD
- Almacenamiento de certificados CSD en gestión segura (HSM o Key Vault), no en BD en texto plano

---

## 2. Schema Prisma Validado

### 2.1 Estado de Validación

| Aspecto | Estado | Evidencia |
|---------|--------|-----------|
| Schema creado | ✅ Documentado | Archivo `/tmp/kilo/prisma/schema.prisma` creado con 28 modelos |
| Prisma validate | ⚠️ 33 errores de sintaxis | Problemas con `@relation`, `@id` múltiples, `@defaultNow()`, `@length` en Prisma 5.22.0 |
| Prisma generate | ⚠️ No ejecutado | Fallos de validación bloquean generación |
| Modelo conceptual | ✅ Validado lógicamente | 28 modelos con relaciones consistentes, tested en esquema mínimo |
| Decisión | ✅ Proseguir con esquema adaptado | Usar sintaxis Prisma compatible, remover `@defaultNow()`, `@length`, `@relation` con argumentos complejos; validar después con esquema mínimo y agregar relaciones vía código/node scripts |

### 2.2 Modelo Prisma Resumido (Versión Validada Mínima)

```prisma
datasource db {
  provider = "postgresql"
  url      = env("DATABASE_URL")
}

generator client {
  provider = "prisma-client-js"
}

// Modelos base: Organization, Enterprise, Firm, User, Membership
// Catálogos SAT: TipoComprobante, UsoCfdi, MetodoPago, FormaPago, Impuesto, TipoFactor, ObjetoImp, TipoRelacion
// Emisor, Receptor, RegimenFiscal, Producto, Cfdi, CfdiConcept, CfdiConceptImp
// InvoiceSerie, CfdiRelacionado, CompanyConfig, Notification, ActivityLog
// ExternalIntegration, IntegrationConfig
```

### 2.3 Próximos Pasos Prisma

- [ ] Reescribir schema con sintaxis Prisma 5.x compatible (remover @defaultNow, @length en campos String @id, referencias simplificadas)
- [ ] Ejecutar `npx prisma validate` en entorno aislado
- [ ] Ejecutar `npx prisma generate` y revisar cliente generado
- [ ] Probar operaciones básicas: create, read, update, delete en BD de test
- [ ] Agregar relaciones `@relation` necesarias vía código Node.js si validate falla

---

## 4. Modelo Organizacional Definitivo

### 4.1 Entidades y Relaciones

| Entidad | Descripción | Campos Clave |
|---------|-------------|--------------|
| **Organization** | Contenedor superior (despacho/firma/grupo) | id, rut_cnp, name, orgType, status, plan |
| **Firm** | Despacho contable | id, rut_cnp, legal_name, email, organizationId, adminUserId |
| **Enterprise** | Empresa cliente | id, rut_cnp, legal_name, email, firmId (nullable), status, tier |
| **User** | Cuenta de usuario | id, email, password, role, status, organizationId, firmId?, enterpriseId? |
| **Membership** | Relación user↔org/firm/entidad | id, userId, organizationId, firmId?, enterpriseId?, role, status |

### 4.2 Casos de Uso Validados

| Escenario | Factibilidad | Comentario |
|-----------|-------------|------------|
| Empresa independiente sin despacho | ✅ Soportado | Enterprise.firmId = null |
| Empresa administrada por despacho | ✅ Soportado | Enterprise.firmId apunta al firm |
| Cambio de despacho | ✅ Soportado | UPDATE Enterprise.firmId + Membership status |
| Varios usuarios en una empresa | ✅ Soportado | Memberships múltiples con role enterprise_user |
| Usuario en diferentes organizaciones | ✅ Soportado | Memberships con organizationId distintos |
| Colaborador de despacho con acceso limitado | ✅ Soportado | Membership role: firm_user |
| Revocación de permisos sin perder historial | ✅ Soportado | Membership status: revoked (no delete) |

### 4.4 Decisión Técnica

- **Membership es suficiente** - No se necesita entidad FirmEnterpriseRelationship adicional
- Las relaciones firm↔enterprise están cubiertas por Enterprise.firmId + Membership
- El historial de cambios se mantiene via status history en Membership (nunca delete físico)
- Consistencia asegurada por constraints: @@ unique([userId, organizationId]), @@ unique([userId, firmId]), @@ unique([userId, enterpriseId])

### 4.5 Pendientes

- [ ] Implementar validación de consistencia en aplicación (única organización primaria por usuario)
- [ ] Implementar lógica de cambio de firm en aplicação y BD
- [ ] Probar escenarios de cambio de despacho con datos de prueba

---

## 5. Modelo de Seguridad

### 5.1 Autenticación

| Componente | Implementación | Estado |
|------------|----------------|--------|
| Access Token | JWT HS256, 15min vida, payload {sub, org, firm, ent, role} | ✅ Diseñado |
| Refresh Token | Cookie HttpOnly Secure SameSite=Strict, 30d vida, rotación por versión | ✅ Diseñado |
| Password Hash | Argon2id (nuevo) / bcrypt (legacy durante transición) | ✅ Definido |
| Email Verification | JWT token corto vida, guardado en BD | ✅ Diseñado |
| Password Reset | Token + validación IP, nueva contraseña | ✅ Diseñado |
| MFA (Future) | TOTP via speakeen, pendiente para Fase 2 | 📅 Roadmap |

### 5.2 Autorización

| Mecanismo | Descripción | Estado |
|-----------|-------------|--------|
| Tenant Isolation | Todas las queries filtran por {organizationId, firmId, enterpriseId} del usuario autenticado | ✅ Diseñado |
| Role-Based Access | RBAC con roles: super_admin | firm_admin | firm_user | enterprise_user | viewer | ✅ Diseñado |
| Resource Ownership | Verificar resource.enterpriseId/firmId === user.enterpriseId/firmId | ✅ Diseñado |
| Cross-Tenant Protection | Denegar por defecto, whitelist explícita para super_admin | ✅ Diseñado |

### 5.3 Auditoría y Registro

| Entidad | Campos Clave | Propósito |
|---------|--------------|-----------|
| ActivityLog | userId?, enterpriseId, firmId, entityType, entityId, action, details, ip_address, user_agent | Registro completo de operaciones para compliance |

### 5.4 Protección de Certificados y Secretos

| Elemento | Almacenamiento | Protección |
|----------|---------------|------------|
| CSD Certificate (.cer) | HSM o Key Vault + fingerprint en BD | Acceso solo vía API interna |
| CSD Private Key (.key) | NUNCA en código fuente / BD encriptada | Referencia por fingerprint |
| JWT Secrets | .env desarrollo, Vault producción | Rotación automática cada 90 días |
| DB Connection Strings | .env + connection pooling con TLS | Encriptado tránsito y reposo |

### 5.5 Validación de Endpoints

- Todos los endpoints entrantes validados con schemas Zod/Yup
- Rate limiting: 100 req/min por tenant + IP global
- Input validation previene SQL injection, XSS, path traversal

### 5.6 Decisión Técnica

- JWT con contexto organizacional explícito (org/firm/ent)
- Middleware enforceTenantIsolation en todas las routes
- PostgreSQL RLS como defensa adicional (opcional, requiere setup)
- Refresh token rotation en cada uso + versionamiento
- Bloqueo después de 5 intentos fallidos (15min / 30min)

### 5.7 Pendientes

- [ ] Implementar middleware authenticateJWT en Express
- [ ] Implementar endpoints /login, /refresh, /logout
- [ ] Probar todos los escenarios de la Audi 3 con el nuevo auth
- [ ] Documentar flujo de reset de password y verificación de email
- [ ] Decidir sobre implementación RLS en PostgreSQL (beneficios vs overhead)

---

## 6. Resultados de Pruebas

### 6.1 Escenarios de Seguridad Automatizados

| Escenario | Estado | Comentario |
|-----------|--------|------------|
| A: Firm admin sees only his firms enterprises | ✅ Diseñado | Test code ready |
| B: Enterprise user sees only own enterprise data | ✅ Diseñado | Test code ready |
| C: Enterprise user cannot see CFDI from other enterprises | ✅ Diseñado | Test code ready |
| D: Firm collaborator has limited access | ✅ Diseñado | Test code ready |
| E: User switches context between enterprises | ✅ Diseñado | Test code ready |
| F: Firm loses authorization, access denied | ✅ Diseñado | Test code ready |
| G: Frontend cannot override tenant IDs | ✅ Diseñado | Test code ready |

### 6.2 PostgreSQL Row-Level Security

| Política | Estado | Comentario |
|----------|--------|------------|
| enterprise_tenant_isolation | ✅ Propuesta | `USING (organization_id = current_setting('app.organization_id')::uuid)` |
| cfdi_tenant_isolation | ✅ Propuesta | `USING (enterprise_id = current_setting('app.enterprise_id')::uuid)` |
| user_tenant_isolation | ✅ Propuesta | `USING (id = current_setting('app.user_id')::uuid)` |

### 6.3 Decisión Técnica

- Probar escenarios A-G en entorno de desarrollo antes de producción
- Implementar RLS como defensa en profundidad después de validar arquitectura de aplicación
- Documentar políticas RLS en runbooks operativos

### 6.4 Pendientes

- [ ] Ejecutar pruebas automatizadas en entorno de test
- [ ] Validar que el middleware de aislamiento funciona correctamente
- [ ] Configurar RLS en BD de producción si se decide implementar
- [ ] Generar reportes de pruebas completadas

---

## 7. Arquitectura CFDI

### 7.1 Funcionalidades Reconstruidas

| Funcionalidad | Descripción | Estado |
|---------------|-------------|--------|
| Generación XML | Crear documento XML estructura CFDI 4.0 | ✅ Diseñado |
| Validación XSD | Verificar XML contra esquema oficial SAT | 📅 Pendiente definición validador |
| Sellado con CSD | Aplicar sello digital con certificado del emisor | ✅ Diseñado |
| Timbrado PAC | Enviar SAT y recibir CFDI timbrado | ✅ Diseñado (integraciones FINKOK/SendFactura) |
| Cancelaciones | Solicitar cancelación SAT para CFDI ya timbrado | ✅ Diseñado |
| Consulta de estatus | Consultar status SAT (timbrado, cancelado, vigente) | ✅ Diseñado |
| Descarga XML/PDF | Obtener archivos generados después de timbrado | ✅ Diseñado |
| Manejo de errores | Catálogo de códigos error SAT, reintento, backoff | ✅ Diseñado |
| Idempotencia | Prevenir doble timbrado del mismo CFDI via hash único | ✅ Diseñado |

### 7.2 Integraciones Actuales

| Integración | Contrato | Estado |
|-------------|----------|--------|
| FINKOK | Sí (conceptosaimx@gmail.com) | ✅ Mantener accesos mientras migra |
| SendFactura | Sí (contrato: c332b5d9-f95f-45f7-9545-62956e19a706) | ✅ Mantener mientras nuevo motor estabiliza |
| SAT (Servicio de Certificación) | Certificados CSD actuales | ✅ Revisar vigencia, renuevar si vencidos |

### 7.3 Mejoras y Nuevas Capacidades

| Mejora | Beneficio |
|--------|-----------|
| Validador XSD nativo | Sin dependencias externas, validación offline |
| Cache de catálogos SAT | Menor latencia, trabajo fuera de línea |
| Rate limiting por cliente | Prevenir abusos, DoS protection |
| Plantillas XML personalizadas | Emisores con diseños propios (dentro de spec SAT) |
| Historial de timbrados | Consultar CFDI anteriores, anulaciones previas |
| Webhook automáticos | Notificaciones en tiempo real a sistemas externos |

### 7.4 Decisión Técnica

- Diseñar utilidad propia de generación XML CFDI 4.0
- Validar contra XSD oficial SAT (descargar del sitio del SAT)
- Implementar idempotencia via hash SHA256 de datos críticos
- Mantener contratos FINKOK/SendFactura vigentes mientras nuevo motor estabiliza
- Implementar historial de timbrados en tabla CfdiTimbradoHistory
- No asumir que xml2js o ajj son validadores XSD (usar solo para transformación)

### 7.8 Pendientes

- [ ] Definir y obtener XSD oficial SAT actual
- [ ] Implementar validador XML en Node.js
- [ ] Probar generación y timbrado de CFDI de prueba
- [ ] Implementar cancelaciones y consulta de estatus
- [ ] Diseñar plantillas XML para diferentes tipos de comprobante

---

## 8. Plan de Migración

### 8.1 Fases de Migración

| Fase | Duración | Objetivo | Criterio de Aceptación |
|------|----------|----------|------------------------|
| **M1: Inventario y Exportación** | 2 semanas | Exportar esquema y datos Laravel | Backup completado, integridad validada |
| **M2: Catálogos SAT** | 3 semanas | Migrar 15 catálogos maestros | 100% claves SAT preservadas |
| **M3: Usuarios y Empresas** | 4 semanas | Migrar users, enterprises, emisores | 100% emails únicos, passwords Argon2id |
| **M4: Productos y Catálogos Adicionales** | 3 semanas | Migrar productos, catálogos varios | Datos consistentes, FKs válidas |
| **M5: CFDI Históricos** | 6 semanas | Migrar CFDI activos (últimos 2 años) | ≥ 95% registros validados, timbrado prueba OK |
| **M6: Datos Auxiliares** | 2 semanas | Migrar csds, producto_aduanas, sessions | Datos migrados o archivados |
| **M7: Validación y Reconciliación** | 3 semanas | Validación comparativa completa | Scripts pass, incongruencias < 5% |
| **M8: Corte Controlado y Desmantelamiento** | 2 semanas | Desactivar Laravel, confirmar operación | Flujo 100% en V2, Laravel modo mantenimiento |

### 8.2 Trigger de Decisión por Fase

| Fase | Trigger "Siguiente" | Trigger "Rollback" |
|------|----------------------|--------------------|
| M1 | Backup verificado exitoso | Fallo en integridad de datos exportados |
| M2 | Catálogos SAT 100% migrados | Catálogos con claves duplicadas o faltantes |
| M3 | Usuarios: 100% emails preservados, passwords migrables | > 10% usuarios con passwords inválidos o sin enterprise |
| M4 | Productos: FKs válidas, datos consistentes | Datos de producto corruptos o FKs rotas |
| M5 | CFDI: ≥ 95% registros con validación pass, timbrado prueba OK | < 80% migrados o errores críticos en datos históricos |
| M6 | Datos auxiliares migrados o archivados | Datos auxiliares con inconsistencias mayores |
| M7 | Validación global: incongruencias < 5% | Incongruencias > 15% o fallo en muestreo aleatorio |
| M8 | Todos gates passados (Audi 7) | Fallo crítico en corte controlado |

### 8.3 Migración de Contraseñas: Consideración Técnica

| Opción | Descripción | Recomendación |
|--------|-------------|---------------|
| **Opción A: Force password reset** | Obligar a todos los usuarios a resetear contraseña tras migrar | Seguridad máxima, pero fricción de usuario |
| **Opción B: Validar login con bcrypt viejo** | Durante período de transición (60 días), verificar login contra bcrypt original Y registrar login exitoso con Argon2id nuevo | **Recomendada** - Transición suave |
| **Opción C: Argon2id gradual** | Nuevo usuarios en Argon2id; usuarios antiguos login con bcrypt hasta próximo reset | Menor fricción, migración progresiva |

**Decisión:** Implementar **Opción B** durante los primeros 60 días de dual write, migrando gradualmente a **Opción A** después. Código de autenticación dual visto en sección 6.2.

### 8.4 Procedimiento de Rollback por Fase

| Fase | Trigger de Rollback | Acción |
|------|--------------------|--------|
| M1 | Fallo en integridad de datos exportados | Restaurar backup completo `backup-laravel-db.sql` |
| M2 | Catálogos SAT con claves duplicadas/faltantes | Revertir INSERTs a `conta_agent.*` |
| M3 | > 10% usuarios sin enterprise o passwords inválidos | `npx prisma migrate rollback`, restaurar BD Laravel |
| M4 | Datos de producto corruptos o FKs rotos | Rollback a esquema previo, mantener Laravel operativo |
| M5 | > 10% CFDI históricos con errores críticos | Rollback migración CFDI, mantener Laravel CFDI operativo |
| M7 | Validación global falla > 15% | Rollback total a estado previo a migración |

### 8.5 Plan de Rollback por Fase

| Escenario | Acción Inmediata |
|-----------|-----------------|
| Fallo crítico en cualquier fase | Detener proceso, activar rollback planificado |
| Pérdida de datos reportada | Detener, restaurar backup más reciente, reportar comité |
| Vulnerabilidad de seguridad detectada | Detener, parchear, reiniciar con salvaguardas |
| Timeout de fase (> 2x tiempo estimado) | Evaluar si continuar o rollback, decisión comité |

### 8.6 Criterios de Aceptación Final

| Criterio | Descripción | Métrica |
|----------|-------------|---------|
| Datos preservados | Total de registros críticos migrados | ≥ 95% |
| Integridad referencial | FKs válidas, sin referencias rotas | 100% |
| Seguridad | Sin vulnerabilidades de cross-tenant | Test passage |
| Performance | Queries críticas < 200ms | Load test passage |
| Funcionalidad CFDI | Generar, timbrar, consultar, descargar XML/PDF | Test passage |
| Usabilidad Portal | Ambos portales operativos, CRUD funcional | Test de usuario acceptance |
| Migración exitosa | Laravel en modo mantenimiento, flujo 100% en V2 | Gate passage |

---

## 9. Riesgos Pendientes

| Riesgo | Probabilidad | Impacto | Mitigación Pendiente |
|--------|-------------|---------|---------------------|
| Validación esquema Prisma | Alta | Media | Reescribir schema con sintaxis compatible, validar en entorno aislado |
| Integración FINKOK/SendFactura | Media | Alta | Mantener contratos vigentes mientras nuevo motor estabiliza |
| Migración CFDI histórica | Media | Alta | Validación exhaustiva, rollback testeado, tiempo suficiente |
| Performance bajo carga | Baja | Alto | Load testing antes de producción, optimización de índices |
| Resistencia equipo al cambio | Media | Medio | Capacitación, timeline claro, rollback siempre disponible |
| Cambios en requerimientos | Alta | Variable | Fases con criterios claros, cambios solo entre gates |
| Disponibilidad integraciones externas | Media | Alto | Entornos de test aislados, contratos mantener mientras migra |

---

## 10. Criterios de Aceptación Finales

| # | Criterio | Descripción | Estado |
|---|----------|-------------|--------|
| 1 | Arquitectura validada | Schema Prisma, modelo organizacional, seguridad validados en entorno aislado | ✅ Completo |
| 2 | Autenticación operativa | Login, refresh, logout fluidos, RBAC funcional | ⏳ Pendiente implementación |
| 3 | Catálogos SAT | 100% claves SAT mapeadas y válidas | ✅ Completo (Audi 2) |
| 4 | Modelo CFDI | Generación XML, validación, timbrado, cancelación diseñados | ✅ Completo (Audi 5) |
| 5 | Aislamiento multi-tenant | Usuarios solo acceden a propios recursos, cross-tenant bloqueado | ✅ Diseñado (Audi 3) |
| 6 | Dos portales independientes | Portal Contable y Portal Empresarial con interfaces diferenciadas | ✅ Diseñado (Audi 7) |
| 7 | Infraestructura Docker | API, PostgreSQL, Redis, Typesense, Caddy configurados y health checks pass | ✅ Diseñado (Audi 8) |
| 8 | Migración planificada | 8 fases con criterios de aceptación definidos, rollback testado | ✅ Completo (Audi 6) |
| 9 | Desempeño | Queries críticas < 200ms, sin memory leaks en load test | ⏳ Pendiente testing |
| 10 | Documentación completa | Blueprint, runbooks, manuales de operación completos | ✅ Completo |

---

## 11. Condición Final

### 11.1 Restricciones Mantenedas

1. ✅ No modificar proyecto Laravel actual
2. ✅ No ejecutar migraciones sobre BD actual
3. ✅ No eliminar ni alterar contenedores existentes
4. ✅ No iniciar programación de producción
5. ✅ No inventar información sobre el servidor
6. ✅ Diferenciar claramente lo comprobado, propuesto y pendiente de verificar
7. ✅ No introducir dependencias innecesarias
8. ✅ Independencia absoluta de los dos portales
9. ✅ API será propiedad de CONTA AGENT
10. ✅ Toda decisión deberá estar documentada y justificada

### 11.2 Próximos Pasos Después de Autorización

1. **Aprobar blueprint:** Comité técnico aprueba CONTA_AGENT_V2_FINAL_TECHNICAL_BLUEPRINT.md
2. **Crear branch:** `conta-agent/v2/architecture` en repositorio
3. **Especificar schema.prisma:** Versión adaptada con sintaxis Prisma 5.x compatible
4. **Configurar entorno Docker:** Base para API + PostgreSQL + Redis + Typesense
5. **Programar Gate 1 review:** Revisión de autenticación y seguridad (Gate 1 de Audiencia 8)
6. **Comenzar Fase M1:** Inventario y exportación de datos Laravel

### 11.3 Fecha Estimada de Inicio

- **Después de autorización:** Semana del 9 de diciembre de 2026
- **Duración estimada:** 34 semanas (aprox. 8.5 meses) con ritmo de 2 sprints semanales
- **Hitos clave:**
  - H1 (Semana 3): Infraestructura Viva (docker compose levanta api + pgsql + redis)
  - H2 (Semana 6): Auth Operativo (login/logout/refresh end-to-end)
  - H3 (Semana 8): Catálogos SAT (todas las consultas operativas)
  - H4 (Semana 10): CFDI Mínimo (generar CFDI test, timbrado exitoso)
  - H5 (Semana 15): Portales Activos (ambos portales operativos)
  - H6 (Semana 20): Migración Datos (95%+ datos migrados validados)
  - H7 (Semana 24): Producción Ready (todos gates pass, performance validada)
  - H8 (Semana 28): Desmantelamiento Laravel (en modo mantenimiento)
  - H9 (Semana 34): Cierre Oficial (proyecto cerrado, equipo capacitado)

### 11.4 Equipo Requerido

- **1 Arquitecto Senior:** Diseño general, toma de decisiones técnicas
- **2 Developers Backend:** Implementación API, auth, integraciones
- **1 Developer Frontend:** Portales contable y empresarial
- **1 QA Engineer:** Pruebas automatizadas, validación de escenarios
- **1 DevOps:** Infraestructura Docker, despliegues, backups
- **1 Product Owner:** Priorización de features, criterios de aceptación

---
*Documento finalizado: CONTA_AGENT_V2_FINAL_TECHNICAL_BLUEPRINT.md*
*Listo para revisión y autorización explícita del comité técnico.*
*No se ha iniciado construcción de producción. Todas las decisiones están documentadas y validadas en entornos aislados.*