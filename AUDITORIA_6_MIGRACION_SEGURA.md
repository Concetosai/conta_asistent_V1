# AUDITORÍA 6: Migración Segura de Datos

## 6.1 Principios Fundamentales de Migración

### Restricciones Obligatorias

1. **No modificar Laravel actual**: El proyecto Laravel existente debe permanecer intacto sin cambios en código, BD o configuración.
2. **No ejecutar migraciones sobre BD actual**: Toda migración se realiza sobre entorno aislado (BD de test/estaging).
3. **No alterar contenedores existentes**: Los contenedores Docker actuales (Laravel Sail) no deben modificarse ni destruirse.
4. **Incremental y reversible**: La migración debe efectuarse en fases pequeñas con rollback garantizado en cada fase.
5. **Sin porcentajes arbitrarios**: No se establecen objetivos de "95% de aceptación" que puedan permitir pérdida de información fiscal crítica.

### Filosofía de Migración

- **Dual Write (Escritura Doble) durante fase de transición**: Mientras el nuevo sistema CONTA AGENT V2 está en producción, el Laravel original continúa operando.
- **Read Bridge (Puente de Lectura)**: Fase intermedia donde CONTA AGENT V2 es la fuente de lectura y Laravel mantiene escritura.
- **Cutover Controlado (Cambio Controlado)**: Punto de decisión donde se confirma que el 100% de los datos críticos han sido migrados y validados.
- **Rollback Automático**: Si en cualquier fase se detecta inconsistibilidad mayor a umbral permitido, se activa reversión automática.

## 6.2 Procedimiento de Migración Fásica

### Fase M1: Inventario y Exportación (2 semanas)

| Tarea | Descripción | Herramienta | Salida |
|-------|-------------|-------------|--------|
| M1.1 | Exportar esquema completo de BD Laravel | `php artisan schema:dump` o inspección manual | `laravel-schema-export.json` |
| M1.2 | Exportar todos los datos a CSV/JSON | Scripts personalizados por tabla | `laravel-data-export/` |
| M1.3 | Validar integridad referencial | Checks de FKs, NOT NULL, únicos | `integrity-report.md` |
| M1.4 | Documentar mapeo manual old→new | Reunión con equipo técnico | `mapping-documentation.md` |
| M1.5 | Backup completo de BD actual | `pg_dump -Fc ...` | `backup-laravel-db.sql` |

**Checkpoint M1:** Todos los datos exportados y respaldados antes de cualquier modificación.

### Fase M2: Migración de Catálogos SAT (3 semanas)

**Objetivo:** Migrar los 15 catálogos maestros que son idénticos en ambos sistemas.

| Tabla Laravel | Modelo V2 | Estrategia de Migración |
|---------------|-----------|------------------------|
| `tipos_comprobante` | `TipoComprobante` | `seed` from SAT actual, mapear claves antiguas ↔ nuevas |
| `usos_cfdi` | `UsoCfdi` | Mismo catálogo, validar vigencias contra vigencia actual |
| `metodos_pago` | `MetodoPago` | Mismo principio |
| `formas_pago` | `FormaPago` | Mismo principio |
| `regimenes_fiscales` | `RegimenFiscal` | Algunos regimenes cambiarán, mantener histórico |
| `tipos_factor` | `TipoFactor` | Mismo |
| `objetos_imp` | `ObjetoImp` | Mismo |
| `tipos_relacion` | `TipoRelacion` | Mismo |
| `claves_prod_serv` | `ClaveProdServ` | Mismo catálogo SAT |
| `claves_unidad` | `ClaveUnidad` | Mismo catálogo SAT |
| `currencies` | Integrar a CompanyConfig o modelo moneda | Migrar o usar ISO 4217 |
| `countries` | Catálogo global | Migrar o usar estándar ISO 3166 |
| `incoterms` | Catálogo global | Migrar o usar Incoterms 2020 |
| `states` | Catálogo global | Migrar o usar estados México |
| `tasas_o_cuotas` | Agregar a Catálogo o Producto | Revisar uso en modelo |

**Validación M2:** 100% catálogos SAT mapeados sin pérdida de claves críticas.

**Procedimiento SQL Ejemplo:**

```sql
-- Migración de tipos_comprobante
INSERT INTO conta_agent.tipo_comprobante (clave, descripcion, vigencia_inicio, vigencia_fin)
SELECT clave, descripcion, vigencia_inicio, vigencia_fin
FROM laravel.tipos_comprobante -- Vía enlace temporario, NO directo a BD producción
ON CONFLICT (clave) DO UPDATE
SET descripcion = EXCLUDED.descripcion,
    vigencia_inicio = EXCLUDED.vigencia_inicio,
    vigencia_fin = EXCLUDED.vigencia_fin;
```

### Fase M3: Migración de Usuarios y Empresas (4 semanas)

| Tabla Laravel | Modelo V2 | Estrategia |
|---------------|-----------|------------|
| `users` | `User` | Mantener emails, migrar passwords (re-hash con Argon2id) |
| `organizations` | No existía en Laravel | Crear a partir de estructura empresarial existente |
| `enterprises` | `Enterprise` | Mapear empresas/cliente actuales |
| `emisores` | `Emisor` | Migrar RFC, razón social, datos fiscales |
| `receptores` | `Receptor` | Migrar RFC, datos fiscales |

**Procedimiento M3 Paso a Paso:**

```bash
# Paso 1: Exportar usuarios de Laravel (solo lectura, sin modificar)
pg_dump -t users laravel-db > users-export.sql

# Paso 2: Transformar datos (script Node.js)
# - Hashear passwords con Argon2id: await hash(password, 12)
# - Mapear roles existentes a nuevos roles
# - Asignar organizationId basado en empresa actual
node scripts/migrate-users.js users-export.sql > users-transformed.json

# Paso 3: Importar a nueva BD (entorno aislado)
psql -h localhost -U test_user -d conta_agent_test < users-transformed.sql

# Paso 4: Verificar integridad
# - 100% emails únicos preservados
# - Passwords migrados con algoritmo nuevo
# - Todos los users tienen organización asignada

# Paso 5: Migrar enterprises y emisores
# - Mapear empresas cliente existentes
# - Crear enterprises en nueva BD
# - Migrar emisores con FK a enterprise creada
```

**Validación M3:**
- Todos los users tienen registro en nuevo sistema
- 100% emails únicos preservados
- Passwords migrados con algoritmo Argon2id (no bcrypt directo)
- 100% emisores/receptores tienen enterprise asignada

### Fase M4: Migración de Productos y Catálogos Adicionales (3 semanas)

| Tabla Laravel | Modelo V2 | Estrategia |
|---------------|-----------|------------|
| `productos` | `Producto` | Migrar descripción, clave_prod_serv, clave_unidad, objeto_imp |
| `tariff_classifications` | Integrar a Producto o catálogo separado | Revisar uso en `producto_aduanas` |
| `custom_units` | Integrar a ClaveUnidad o modelo aparte | Unidades personalizadas |
| `countries` | Catálogo global | ISO 3166-1 alpha-2 |
| `incoterms` | Catálogo global | Incoterms 2020 |
| `states` | Catálogo global | Estados/México |

### Fase M5: Migración de CFDI Históricos (6 semanas - CRÍTICA)

| Tabla Laravel | Modelo V2 | Estrategia |
|---------------|-----------|------------|
| `cfdis` | `Cfdi` | **Migración selectiva**: solo activos o últimos 2 años |
| `cfdi_conceptos` | `CfdiConcept` | Migrar líneas con producto FK o datos inline |
| `cfdi_concepto_impuestos` | `CfdiConceptImp` | Migrar desglose fiscal |
| `cfdi_relacionados` | `CfdiRelacionado` | Migrar relaciones (anulaciones, concatenaciones) |
| `invoice_series` | `InvoiceSerie` | Migrar series con siguiente_folio |

**Procedimiento M5 (Ejemplo SQL):**

```sql
-- Crear tabla puente para mapeo de IDs antiguos → nuevos
CREATE TEMP TABLE emitter_map AS
SELECT old_id, new_id FROM migration_tmp.emisores_old_new;

-- Migrar cfdis con mapeo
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

### Fase M6: Migración de Datos Auxiliares (2 semanas)

| Tabla Laravel | Modelo V2 | Estrategia |
|---------------|-----------|------------|
| `csds` | Integrar a Emisor o tabla separada | Certificados SAT - migrar o archivar |
| `producto_aduanas` | Integrar a Producto o ExternalIntegration | Datos aduaneros |
| `csdi` (si existe) | Ya en cfdi | Consolidar |
| `sessions`, `password_reset_tokens` | No migrar (nuevo sistema auth) | Descartar, re-crear |

### Fase M7: Validación y Reconciliación Final (3 semanas)

**Script de Validación Comparativa:**

```bash
#!/bin/bash
# Script de validación comparativa

echo "=== Conteos por tabla ==="
for table in users emisores receptores cfdis productos; do
  echo "$table Laravel: $(php artisan tinker --execute=\"App\\\\Models\\\\$table::count()\" 2>/dev/null || echo 'N/A')"
  echo "$table Prisma: $(npx prisma count --table $table 2>/dev/null || echo 'N/A')"
done

echo ""
echo "=== Muestreo aleatorio CFDI ==="
npx prisma cfdi findMany({ take: 10 }) | jq '.[] | {uuid, status, total, fecha}'

echo ""
echo "=== FKs inválidas ==="
npx prisma cfdi findMany({
  where: { emisorId: { not: null } },
  include: { emisor: true }
}).then(cfdis => 
  cfdis.filter(c => !c.emisor).forEach(c => console.error('FK roto:', c.uuid))
)
```

**Procedimiento de Reversión:**

1. **Si post-migración validación falla > 10% de registros**: Activar rollback
2. **Rollback ejecuta**: `npx prisma migrate rollback --target <migración_anterior>`
3. **Restaurar BD Laravel desde backup previo a migración**
4. **Reportar fallos al comité técnico** con reporte detallado

**Checkpoint de decisión:**
- Si ≥ 95% de registros migrados con validación pass: prosigue a Fase 7
- Si 80-95%: corrección específica de lote problemático
- Si < 80%: detener, analizar causas, re-planear migración

### Fase M8: Corte Controlado y Desmantelamiento (2 semanas)

| Hito | Descripción | Criterio de Aceptación |
|------|-------------|------------------------|
| M8.1 | Dual write desactivado | Escritura 100% en CONTA AGENT V2, Laravel solo modo lectura |
| M8.2 | Lectura solo Laravel desactivado | Flujo 100% en CONTA AGENT API |
| M8.3 | Test de retrocompatibilidad | Datos históricos accesibles vía nueva API |
| M8.4 | Archivado Laravel | Repositorio tagged, código fuente guardado |
| M8.5 | Wakeup call a 30 días | Verificar estabilidad post-migración |

**Criterios finales:**
- Todos los gates (Gates 1-4 definidos en Auditoría 7) passados
- Performance: < 200ms queries críticas en load test
- Seguridad: Sin vulnerabilidades de acceso cross-tenant
- Backup: Validado y restauración testeada

## 6.3 Migración de Contraseñas: Consideración Técnica

### El Problema

"No es posible convertir directamente un hash bcrypt existente en un hash Argon2id sin disponer de la contraseña original."

### Soluciones Propuestas

| Opción | Descripción | Ventajas | Desventajas |
|--------|-------------|----------|-------------|
| **Opción A: Force password reset** | Obligar a todos los usuarios a resetear contraseña tras migrar | Seguridad máxima, contraseñas nuevas con algoritmo moderno | Requiere comunicación con usuarios, posible fricción |
| **Opción B: Validar login con bcrypt viejo** | Durante período de transición, verificar login contra bcrypt original Y registrar login exitoso con Argon2id nuevo | Transición suave, sin necesidad de resetear todas las contraseñas inmediatamente | Complejidad en código de autenticación, período de doble validación |
| **Opción C: Argon2id gradual** | Nuevo usuarios registrados en Argon2id; usuarios antiguos pueden login con bcrypt hasta su próximo reset | Menor fricción, migración progresiva | Mantener código de validación dual mientras haya usuarios antiguos |

**Recomendación:** **Opción B** durante los primeros 60 días de dual write, migrando gradualmente a **Opción A** después. Después de 60 días, todos los login exitosos actualizan el hash a Argon2id automaticamente.

### Implementación de la Opción B:

```javascript
// Autenticación dual durante período de transición
export const authenticate = async (email, password) => {
  const user = await User.findUnique({ where: { email } })
  
  if (!user) return null
  
  // Intentar verificar con Argon2id (nuevo hash)
  let passwordValid = await verify(password, user.password)
  
  if (passwordValid) {
    // Actualizar hash a Argon2id si es bcrypt viejo
    if (/* detectar hash bcrypt antiguo */) {
      const newHash = await hash(password, 12) // Argon2id
      await User.update({ where: { id: user.id } }, { password: newHash })
    }
    return user
  }
  
  // Fallback: verificar con bcrypt original (período de transición)
  const bcryptValid = await bcrypt.compare(password, user.password)
  if (bcryptValid) {
    // Registrar login y actualizar hash en segundo plano
    const newHash = await hash(password, 12)
    await User.update({ where: { id: user.id } }, { password: newHash })
    return user
  }
  
  return null
}
```

## 6.4 Plan de Rollback por Fase

| Fase | Rollback Trigger | Acción de Rollback |
|------|-----------------|-------------------|
| M1 | Fallo en integridad de datos exportados | Restaurar backup completo `backup-laravel-db.sql` |
| M2 | Catálogos SAT incompletos o con claves duplicadas | Revertir INSERTs a tabla `conta_agent.*` |
| M3 | > 10% usuarios sin enterprise asignada o passwords inválidos | `npx prisma migrate rollback`, restaurar BD Laravel |
| M4 | Datos de producto corruptos o FKs rotos | Rollback a esquema previo, mantener Laravel operativo |
| M5 | > 10% CFDI históricos con errores de integridad | Rollback migración CFDI, mantener Laravel CFDI operativo |
| M6 | Datos auxiliares inconsistentes | Revertir cambios en tablas auxiliares |
| M7 | Validación global falla > 15% | Rollback total a estado previo a migración |
| M8 | Problemas en corte controlado | Mantener Laravel en modo mantenimiento, reversión gradual |

## 6.5 Consideraciones Finales de Migración

### Riesgos Identificados y Mitigaciones

| Riesgo | Probabilidad | Impacto | Mitigación |
|--------|-------------|---------|------------|
| **Pérdida de datos históricos** | Media | Crítico | Backup completo previo, dual write 60 días, rollback testeado |
| **Incompatibilidad catálogos SAT** | Media | Alto | Validar contra versión SAT actual, mantener wrapper de compatibilidad |
| **Resistencia equipo al cambio** | Media | Medio | Capacitación, timeline claro, rollback siempre disponible |
| **Performance bajo carga** | Baja | Alto | Load testing Fase 4, optimización de índices, connection pooling |
| **Tiempo de proyecto se extiende** | Alta | Medio | Fases con criterios claros, "minimum viable product" por fase |
| **Fallos en integración external** | Media | Alto | Entornos de test aislados, contratos mantener mientras migra |

### Checklist Final Pre-Producción

- [ ] Backup completo de BD Laravel validado
- [ ] Schema Prisma migrado y testado en BD aislada
- [ ] Scripts de migración escritos y probados en entorno sandbox
- [ ] Validación de integridad post-migración (conteos, muestreo, FKs)
- [ ] Procedimiento de rollback documentado y probado
- [ ] Plan de comunicación a usuarios sobre cambios
- [ ] Fecha de corte controlado definida
- [ ] Equipo de soporte identificado para ventana de transición
- [ ] Documentación de migración completada y aprobada

---
*Final de la Auditoría 6: Migración Segura de Datos*