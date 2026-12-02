# AUDITORÍA 5: Modelo CFDI Definitivo

## 5.1 Entidades del Modelo CFDI

### Modelos Principales

#### Emisor (Datos Fiscales del Emisor)

| Campo | Tipo | Restricción | Descripción |
|-------|------|-------------|-------------|
| `id` | String | @id @default(uuid()) | ID único |
| `rfc` | String | @unique @length(13) | RFC del emisor (13 caracteres) |
| `razao_social` | String | - | Razón social completa |
| `nombre_comercial` | String? | - | Nombre o marca comercial |
| `domicilio_fiscal_cp` | String | CP del domicilio fiscal (5 caracteres) |
| `regime_fiscal_clave` | String? | FK a RegimenFiscal | Régimen fiscal aplicable |
| `uso_cfdi_clave` | String? | FK a UsoCfdi | Uso que se le dará al comprobante |
| `status` | String | default("active") | Estado del registro |
| `firmId` | String? | FK a Firm | Despacho que gestiona este emisor |
| `enterpriseId` | String? | FK a Enterprise | Empresa dueña del emisor |
| `createdAt` | DateTime | - | Fecha de creación |
| `updatedAt` | DateTime | @updatedAt | Fecha de última actualización |

**Relaciones:**
- `firm` Firm? @relation(fields: [firmId], references: [id], onDelete: SetNull)
- `enterprise` Enterprise? @relation(fields: [enterpriseId], references: [id], onDelete: SetNull)
- `cfdis` Cfdi[] - Un emisor puede tener muchos CFDI

#### Receptor (Datos Fiscales del Receptor)

| Campo | Tipo | Restricción | Descripción |
|-------|------|-------------|-------------|
| `id` | String | @id @default(uuid()) | ID único |
| `rfc` | String | @unique @length(13) | RFC del receptor (13 caracteres) |
| `nombre_fiscal` | String | - | Nombre fiscal (razón social o nombre) |
| `domicilio_fiscal_cp` | String | CP del domicilio fiscal (5 caracteres) |
| `uso_cfdi_clave` | String? | FK a UsoCfdi | Uso que el receptor le dará al comprobante |
| `status` | String | default("active") | Estado del registro |
| `firmId` | String? | FK a Firm | Despacho que gestiona este receptor |
| `enterpriseId` | String? | FK a Enterprise | Empresa dueña del receptor |
| `createdAt` | DateTime | - | Fecha de creación |
| `updatedAt` | DateTime | @updatedAt | Fecha de última actualización |

**Relaciones:**
- `firm` Firm? @relation(fields: [firmId], references: [id], onDelete: SetNull)
- `enterprise` Enterprise? @relation(fields: [enterpriseId], references: [id], onDelete: SetNull)
- `cfdis` Cfdi[] - Un receptor puede tener muchos CFDI

#### CFDI (Comprobante Fiscal Digital)

| Campo | Tipo | Restricción | Descripción |
|-------|------|-------------|-------------|
| `id` | String | @id @default(uuid()) | ID único |
| `uuid` | String | @unique | UUID legible para el cliente (4.0) |
| `version` | String | default("4.0") | Versión CFDI (3.3 o 4.0) |
| `serieId` | String | FK a InvoiceSerie | Serie a la que pertenece (nullable) |
| `emisorId` | String | FK a Emisor | Emisor del comprobante |
| `receptorId` | String | FK a Receptor | Receptor del comprobante |
| `firmId` | String? | FK a Firm | Despacho gestor (nullable) |
| `enterpriseId` | String? | FK a Enterprise | Empresa dueña (nullable) |
| `tipo_comprobante_clave` | String | FK a TipoComprobante | I = Ingreso, E = Egreso, T = Traslados, N = Nulidad |
| `folio` | Int | - | Número de folio dentro de la serie |
| `fecha` | DateTime | - | Fecha y hora de expedición |
| `forma_pago_clave` | String? | FK a FormaPago | Forma de pago (01, 02, etc.) |
| `metodo_pago_clave` | String? | FK a MetodoPago | Método de pago (PUE, TD, etc.) |
| `moneda_clave` | String | default("MXN") | Clave moneda (MXN, USD, EUR, etc.) |
| `tipo_cambio` | Decimal | 12,6 | Tipo de cambio solo para divisas |
| `lugar_expedicion` | Char(5) | - | Lugar de expedición (código postal 5 chars) |
| `uso_cfdi_clave` | String? | FK a UsoCfdi | Uso que se le dará al comprobante |
| `subtotal` | Decimal | 18,2 | Subtotal de los conceptos |
| `descuento` | Decimal | 18,2 | Descuento aplicado |
| `total_traslados` | Decimal | 18,2 | Total de impuestos trasladados |
| `total_retenciones` | Decimal | 18,2 | Total de impuestos retenidos |
| `total` | Decimal | 18,2 | Total del comprobante |
| `status` | String | default("draft") | Estados: draft|pending|stamped|cancelled|void |
| `xml_pre_stamp` | String? | - | XML sin sellar (antes de timbrado SAT) |
| `xml_stamped` | String? | - | XML timbrado (con sello SAT) |
| `fecha_timbrado` | DateTime? | - | Fecha y hora exactas del timbrado |
| `no_certificado_sat` | String @length(20) | - | Número de certificado SAT |
| `sello_sat` | String? | - | Sello digital SAT |
| `rfc_prov_certif` | String @length(13) | RFC proveedor del certificado |
| `idempotency_hash` | String @unique @length(64) | - | Hash idempotencia para prevenir doble timbrado |
| `error_message` | String? | - | Mensaje de error si el timbrado falló |
| `cancelation_info` | String? | JSON | Información de cancelación (JSON estructurado) |
| `cancelation_status` | String? | pending|cancelled|voided | Estatus de cancelación |
| `createdAt` | DateTime | - | Fecha de creación |
| `updatedAt` | DateTime | @updatedAt | Fecha de última actualización |

**Relaciones:**
- `emisor` Emisor @relation(fields: [emisorId], references: Emisor.id, onDelete: Cascade)
- `receptor` Receptor @relation(fields: [receptorId], references: Receptor.id, onDelete: Cascade)
- `serie` InvoiceSerie? @relation(fields: [serieId], references: InvoiceSerie.id)
- `conceptos` CfdiConcept[] - Uno a muchos de conceptos
- `relacionados` CfdiRelacionado[] - CFDI relacionados (anulaciones, concatenaciones)
- `firm` Firm? @relation(fields: [firmId], references: [id], onDelete: SetNull)
- `enterprise` Enterprise? @relation(fields: [enterpriseId], references: [id], onDelete: SetNull)

**Índices:**
- `@@ index([status])` - Para filtrar por estatus
- `@@ index([emisorId])` - Para consultas por emisor
- `@@ index([receptorId])` - Para consultas por receptor
- `@@ index([uuid])` - Para búsquedas por UUID cliente
- `@@ index([serieId])` - Para consultas por serie
- `@@ index([enterpriseId, status])` - Para queries multi-tenant
- `@@ index([firmId, status])` - Para queries multi-tenant

#### CfdiConcept (Conceptos del CFDI)

| Campo | Tipo | Restricción | Descripción |
|-------|------|-------------|-------------|
| `id` | String | @id @default(uuid()) | ID único |
| `cfdiId` | String | FK a Cfdi | CFDI padre |
| `productoId` | String? | FK a Producto | Producto/servicio associated |
| `claveProdServ` | String | Clave catálogo SAT | Clave del catálogo de productos/servicios |
| `claveUnidad` | String | Clave catálogo SAT | Clave de unidad de medida |
| `no_identificacion` | String? | UUID, parte, número de serie, etc. | Identificación complementaria |
| `descripcion` | Text | - | Descripción del producto/servicio |
| `cantidad` | Decimal | 18,6 | Cantidad facturada |
| `valor_unitario` | Decimal | 18,6 | Valor unitario (precio) |
| `importe` | Decimal | 18,2 | Importe = cantidad × valor_unitario |
| `descuento` | Decimal | 18,2 default(0) | Descuento por concepto |
| `objeto_imp_clave` | String | FK a ObjetoImp | Objeto de impuesto |
| `orden` | Int | default(0) | Orden de los conceptos en el CFDI |
| `cfdi` Cfdi @relation(fields: [cfdiId]) | - | CFDI padre |
| `producto` Producto? @relation(fields: [productoId]) | - | Producto/servicio |
| `impuestos` CfdiConceptImp[] | - | Impuestos desglosados por concepto |
| `createdAt` | DateTime | - | Fecha de creación |
| `updatedAt` | DateTime | @updatedAt | Fecha de última actualización |

**Relaciones:**
- `cfdi` Cfdi @relation(fields: [cfdiId])
- `producto` Producto? @relation(fields: [productoId])

#### CfdiConceptImp (Impuestos por Concepto)

| Campo | Tipo | Restricción | Descripción |
|-------|------|-------------|-------------|
| `id` | String | @id @default(uuid()) | ID único |
| `cfdiConceptoId` | String | FK a CfdiConcept | Concepto padre |
| `impuestoClave` | String | FK a Impuesto | Clave del impuesto (IVA, IEPS, ISR, etc.) |
| `tipoFactor` | String | FK a TipoFactor | Tipo de factor (Tasa, Cuota, Percentual) |
| `base` | Decimal | 18,6 | Base sobre la cual se calcula el impuesto |
| `tasa_ocuota` | Decimal? | 12,6 nullable | Tasa o cuota (nullable para factor tipo) |
| `importe` | Decimal | 18,2 | importe del impuesto = base × tasa_ocuota |
| `cfdiConcepto` CfdiConcept @relation(fields: [cfdiConceptoId]) | - | Concepto padre |
| `impuesto` Impuesto @relation(fields: [impuestoClave]) | - | Impuesto catálogo |
| `tipoFactorRel` TipoFactor @relation(fields: [tipoFactor]) | - | Tipo factor catálogo |
| `createdAt` | DateTime | - | Fecha de creación |
| `updatedAt` | DateTime | @updatedAt | Fecha de última actualización |

**Relaciones:**
- `cfdiConcepto` CfdiConcept @relation(fields: [cfdiConceptoId])
- `impuesto` Impuesto @relation(fields: [impuestoClave])
- `tipoFactorRel` TipoFactor @relation(fields: [tipoFactor])

#### InvoiceSerie (Series de Facturación)

| Campo | Tipo | Restricción | Descripción |
|-------|------|-------------|-------------|
| `id` | String | @id @default(uuid()) | ID único |
| `codigo` | String | @unique @length(25) | Código de la serie (ej: "FAC", "NOTA-", "CK-") |
| `siguiente_folio` | Int | default(1) | Siguiente folio numérico disponible |
| `activo` | Boolean | default(true) | Si la serie está activa o dada de baja |
| `firmId` | String | FK a Firm | Despacho emisor (nullable) |
| `enterpriseId` | String | FK a Enterprise | Empresa emisora (nullable) |
| `cfdis` Cfdi[] | - | CFDI que usan esta serie |
| `createdAt` | DateTime | - | Fecha de creación |
| `updatedAt` | DateTime | @updatedAt | Fecha de última actualización |

**Relaciones:**
- `firm` Firm? @relation(fields: [firmId], references: [id], onDelete: SetNull)
- `enterprise` Enterprise? @relation(fields: [enterpriseId], references: [id], onDelete: SetNull)

#### CfdiRelacionado (CFDI Relacionados)

| Campo | Tipo | Restricción | Descripción |
|-------|------|-------------|-------------|
| `id` | String | @id @default(uuid()) | ID único |
| `cfdiId` | String | FK a Cfdi | CFDI principal |
| `tipo_relacion_clave` | String | FK a TipoRelacion | 01 = Relación, 02 = Anulación, 03 = Cancelación, etc. |
| `uuid_relacionado` | String | UUID del CFDI relacionado | UUID del comprobante relacionado |
| `cfdi` Cfdi @relation(fields: [cfdiId]) | - | CFDI principal |
| `tipoRelacion` TipoRelacion @relation(fields: [tipo_relacion_clave]) | - | Catálogo de tipos de relación |
| `createdAt` | DateTime | - | Fecha de creación |
| `updatedAt` | DateTime | @updatedAt | Fecha de última actualización |

**Índices:**
- `@@ index([cfdiId])` - Para consultas por CFDI principal
- `@@ index([tipo_relacion_clave])` - Para filtrar por tipo de relación

#### CompanyConfig (Configuración de Empresa)

| Campo | Tipo | Restricción | Descripción |
|-------|------|-------------|-------------|
| `id` | String | @id @default(uuid()) | ID único |
| `enterpriseId` | String | @unique | FK a Enterprise (único) |
| `rfc_emisor` | String | RFC del emisor principal |
| `nombre_completo` | String | Razón social o nombre empresarial |
| `direccion_fiscal` | String | Domicilio fiscal completo |
| `telefono` | String? | Teléfono de contacto |
| `email_contacto` | String | Email de contacto principal |
| `logotipo` | String? | URL del logotipo/imagen |
| `configuracion_adicional` | String? | JSON configuraciones adicionales |
| `createdAt` | DateTime | - | Fecha de creación |
| `updatedAt` | DateTime | @updatedAt | Fecha de última actualización |

**Relaciones:**
- `enterprise` Enterprise @relation(fields: [enterpriseId], references: [id])

#### ExternalIntegration (Integraciones Externas)

| Campo | Tipo | Restricción | Descripción |
|-------|------|-------------|-------------|
| `id` | String | @id @default(uuid()) | ID único |
| `enterpriseId` | String? | FK a Enterprise (nullable) |
| `firmId` | String? | FK a Firm (nullable) |
| `name` | String | Nombre de la integración ("SendFactura", "FINKOK", "SAT") |
| `type` | String | Tipo ("api", "ftp", "email", "webhook") |
| `endpoint` | String? | URL o ruta del endpoint |
| `credentials_json` | String? | JSON encriptado o referencias seguras |
| `status` | String | default("active") | active|disabled|error|deprecated |
| `last_used` | DateTime? | Última vez que se usó |
| `config_json` | String? | JSON configuración específica |
| `createdAt` | DateTime | - | Fecha de creación |
| `updatedAt` | DateTime | @updatedAt | Fecha de última actualización |

**Relaciones:**
- `enterprise` Enterprise? @relation(fields: [enterpriseId], references: [id], onDelete: SetNull)
- `firm` Firm? @relation(fields: [firmId], references: [id], onDelete: SetNull)
- `IntegrationConfig` one-to-one

#### IntegrationConfig (Configuración de Integración)

| Campo | Tipo | Restricción | Descripción |
|-------|------|-------------|-------------|
| `id` | String | @id @default(uuid()) | ID único |
| `enterpriseId` | String? | FK a Enterprise (nullable) |
| `firmId` | String? | FK a Firm (nullable) |
| `integrationId` | String | FK a ExternalIntegration |
| `config_json` | String? | JSON configuración (username, passwords, endpoints) |
| `status` | String | default("active") | active|disabled|error |
| `last_sync` | DateTime? | Última sincronización exitosa |
| `createdAt` | DateTime | - | Fecha de creación |
| `updatedAt` | DateTime | @updatedAt | Fecha de última actualización |

**Relaciones:**
- `enterprise` Enterprise? @relation(fields: [enterpriseId], references: [id], onDelete: SetNull)
- `firm` Firm? @relation(fields: [firmId], references: [id], onDelete: SetNull)
- `integration` ExternalIntegration @relation(fields: [integrationId], references: [id], onDelete: Cascade)

## 5.2 Estados y Flujo del CFDI

### Estados del Comprobante (Status Flow)

```
draft ─────► pending ─────► stamped ─────► void/cancelled
     │             │
     └──────► (rechazo)──────┘
```

| Estado | Significado | Acciones Permitidas |
|--------|-------------|---------------------|
| `draft` | CFDI en borrador, no ha sido timbrado | Editar, eliminar, generar XML, enviar a timbrado |
| `pending` | En proceso de timbrado, enviado a PAC | Esperar respuesta, verificar estatus |
| `stamped` | CFDI timbrado exitosamente, válido | Consultar, descargar XML/PDF, emitir, cancelar |
| `cancelled` | Cancelado por el SAT, ya no es válido | Solo consulta, no modificar |
| `void` | Anulado internamente (no SAT) | Solo consulta |

### Flujo de Timbrado

```
1. Generar XML estructura CFDI 4.0
   ↓
2. Validación XSD contra esquema SAT actual
   ↓
3. Enviar a PAC (Punto de Certificación) - FINKOK o SendFactura
   ↓
4. PAC valida y retorna CFDI timbrado (XML + sello SAT)
   ↓
5. Guardar xml_stamped en BD
   ↓
6. Actualizar status a "stamped"
   ↓
7. Notificar al cliente (portal, email, push)
   ↓
8. Disponibilizar descarga de XML y PDF
```

### Prevención de Doble Timbrado (Idempotencia)

```sql
-- El idempotency_hash es único en la tabla Cfdi
-- Flujo para prevenir doble timbrado:

1. Antes de timbrar, consultar:
   SELECT id, uuid, status, error_message
   FROM conta_agent.cfdi
   WHERE idempotency_hash = :hash_calculado

2. Si hay registro existente:
   - Si status = "stamped": Ya está timbrado, retornar error "CFDI ya timbrado"
   - Si status = "pending" y error_message: Reintentar timbrado o marcar como error
   - Si status = "draft": Actualizar con nuevo hash y continuar

3. Si no hay registro:
   - Proceed con generación y envío a PAC
   - Guardar con idempotency_hash calculado

-- Fórmula del hash idempotencia:
hash = SHA256(
  emisor.rfc + 
  receptor.rfc + 
  tipo_comprobante + 
  folio + 
  fecha + 
  subtotal + 
  total
)
```

### Historial de Intentos de Timbrado

```prisma
-- Nuevo modelo propuesto para historial
model CfdiTimbradoHistory {
  id               String @id @default(uuid())
  cfdiId           String
  intent_timestamp DateTime // Cuándo se intentó
  pac_name         String   // FINKOK, SendFactura, SAT
  request_payload  String?  // JSON del payload enviado
  response_status  String?  // "success", "error", "timeout"
  response_code    String?  // Código de respuesta del PAC
  response_message String?  // Mensaje de error del PAC
  timestamp        DateTime @defaultNow()
  duration_ms      Int?     // Tiempo de respuesta en ms
  
  cfdi             Cfdi     @relation(fields: [cfdiId], references: [id], onDelete: Cascade)
}
```

## 5.3 Validación XSD Real

### Dependencias Requeridas

| Componente | Propósito | Alternativa |
|------------|-----------|-------------|
| **Esquema XSD oficial SAT** | Validación estructura XML CFDI | Descargar directamente del sitio del SAT |
| **xml2js** | Parsear XML a JSON (no es validador XSD) | Usar solo para transformación, no validación |
| **ajv** | Validador JSON Schema (no válido para XSD nativo) | Compatible con schemas JSON, no XML XSD |
| **Librería propia** | Validador XSD personalizado CONTA AGENT | Necesario desarrollo propio |

### Recomendación de Implementación

```javascript
// Opción A: Usar validador XSD oficial SAT (recomendado)
const { XMLValidator } = require('some-xsd-validator');
const xsdPath = path.join(__dirname, '../schemas/cfdi-xsd-4.0.xsd');

const validateCFDI = (xmlString) => {
  const validator = new XMLValidator(xsdPath);
  return validator.validate(xmlString);
};

// Opción B: Generar JSON Schema desde XSD y usar ajv
// - Convertir XSD a JSON Schema (herramienta external)
// - Usar ajv para validación JSON Schema
// - Menor control, pero más fácil de implementar

// Opción C: Validación manual crítica (minimum viable)
// Validar nodos y atributos obligatorios sin esquema XSD completo:
// - UUIDs formato correcto
// - Rangos numéricos válidos
// - Claves CATálogos válidas
// - Decimales en rangos fiscales
```

## 5.4 Manejo de Certificados CSD

### Almacenamiento en Base de Datos

```prisma
model Emisor {
  // ... otros campos
  
  // Datos del certificado SAT (denormalizados o referenciados)
  no_certificado_sat String @length(20) // Número de serie del certificado
  sello_sat          String? // Sello generado con el certificado
  rfc_prov_certif    String @length(13) // RFC del proveedor del certificado
  key_path           String? // Ruta física al .key archivo (solo en dev, en prod en HSM)
  cert_path          String? // Ruta física al .cer archivo
}
```

### Seguridad de Certificados

| Almacenamiento | Nivel de Seguridad | Acceso |
|----------------|-------------------|--------|
| **En BD en texto plano** | Bajo | Solo APIs internas |
| **En BD encriptado (AES-256)** | Medio | Claves de desencriptación en gestión de secretos |
| **En HSM (Hardware Security Module)** | Alto | Nunca sale del hardware |
| **En Azure Key Vault / AWS Secrets Manager** | Alto | Acceso via API con permisos limitados |

### Flujo de Sellado

```
1. Emisor tiene certificado .key y .cer almacenados de forma segura
2. Aplicación CONTA AGENT lee certificado previo a timbrado
3. Aplicación crea cadena de firma:
   - Datos a firmar: XML sin sellar (xml_pre_stamp)
   - Algoritmo: SHA256 con certificado privado
4. Enviar a PAC con certificado y cadena de firma
5. PAC valida certificado y regresa CFDI timbrado
6. Aplicación guarda:
   - xml_stamped (XML con sello SAT)
   - sello_sat (cadena hexadecimal del sello)
   - no_certificado_sat (número de serie)
7. Actualizar registro Cfdi con estatus "stamped"
```

### Renovación de Certificados

```javascript
// Flujo de renovación de certificado

1. Detectar vencimiento (fecha_fin del certificado en BD)
2. Notificar al admin con 30, 15 y 7 días de antelación
3. Solicitar nuevo certificado al proveedor (FINKOK/SAT)
4. Recibir nuevo .key y .cer
5. Almacenar de forma segura (HSM o Key Vault)
6. Actualizar registro Emisor:
   - new no_certificado_sat
   - new sello_sat (primer timbrado con nuevo cert)
   - Actualizar fechas de vigencia
7. Probar timbrado con nuevo certificado (ambiente test)
8. Dar de baja certificado anterior (no deletar, marcar status="retired")
8. Comunicar a clientes que nuevos CFDI llevarán nuevo certificado
```

## 5.5 Cancelaciones y Consulta de Estatus

### Solicitud de Cancelación al SAT

```javascript
// Endpoint POST /api/cfdis/:uuid/cancel
export const cancelCFDI = async (req, res) => {
  const { uuid } = req.params
  const { reason } = req.body // razon validada del SAT
  
  // Buscar CFDI
  const cfdi = await prisma.cfdi.findUnique({
    where: { uuid },
    include: { emisor: true, enterprise: true }
  })
  
  // Validaciones previas
  if (cfdi.status !== 'stamped') {
    return res.status(400).json({ error: 'Solo CFDI timbrados pueden cancelarse' })
  }
  
  if (cfdi.cancelation_status === 'cancelled') {
    return res.status(400).json({ error: 'Ya estaba cancelado' })
  }
  
  // Enviar cancelación a PAC
  const pacResponse = await sendCancellationToPAC({
    rfcEmisor: cfdi.emisor.rfc,
    uuid: cfdi.uuid,
    motivo: reason,
    serie: cfdi.serie.codigo
  })
  
  // Actualizar registro
  await prisma.cfdi.update({
    where: { uuid },
    data: {
      cancelation_status: 'pending', // o 'cancelled' según respuesta
      cancelation_info: JSON.stringify({
        pacResponse,
        motivo: reason,
        fechaSolicitud: new Date()
      })
    })
  
  res.json({
    message: 'Solicitud de cancelación enviada al SAT',
    cancelationStatus: cfdi.cancelation_status,
    pacResponse
  })
}
```

### Consulta de Estatus SAT

```javascript
// Endpoint GET /api/cfdi/:uuid/status
export const getCFDIStatus = async (req, res) => {
  const { uuid } = req.params
  
  const cfdi = await prisma.cfdi.findUnique({
    where: { uuid },
    include: {
      emisor: true,
      enterprise: true,
      conceptos: true
    }
  })
  
  if (!cfdi) {
    return res.status(404).json({ error: 'CFDI no encontrado' })
  }
  
  // Consultar SAT si es necesario (opcional, ya que tenemos status local)
  const satStatus = await querySATStatus(cfdi.uuid)
  
  res.json({
    statusLocal: cfdi.status,
    cancelationStatus: cfdi.cancelation_status,
    fechaTimbrado: cfdi.fecha_timbrado,
    xmlDisponible: !!cfdi.xml_stamped,
    satStatus: satStatus || 'unknown'
  })
}
```

### Historial de Cancelaciones

```prisma
model CfdiCancelationHistory {
  id               String @id @default(uuid())
  cfdiId           String
  solicitudStatus  String   // "pending", "accepted", "rejected"
  respuestaSAT     String?  // Código respuesta SAT
  motivo           String   // Motivo de la cancelación
  fechaSolicitud   DateTime @defaultNow()
  fechaRespuesta   DateTime?
  usuarioId        String   // Quién solicitó
  activo           Boolean  default(true)
  
  cfdi             Cfdi     @relation(fields: [cfdiId], references: [id], onDelete: Cascade)
}
```

## 5.6 Archivos XML y PDF

### Almacenamiento de Archivos

| Tipo de Archivo | Almacenamiento | Acceso | Duración |
|-----------------|----------------|--------|----------|
| `xml_pre_stamp` | BD (columna Text o Storage) | API interna | Hasta eliminación |
| `xml_stamped`   | BD o Storage Cloud (S3, Azure Blob) | API pública/privada | Permanente o mientras sea vigente |
| `pdf_factura`   | Storage Cloud | API pública | Permanente |
| `sello_sat`     | BD o Storage | API interna | Mientras sea vigente |

### Rutas y Endpoints

```javascript
// Endpoints de descarga

// Descargar XML original (pre-timbrado)
GET /api/cfdi/:uuid/xml-pre-stamp
// Retorna 404 si no existe o status !== "draft"

// Descargar XML timbrado
GET /api/cfdi/:uuid/xml-stamped
// Retorna 404 si no existe o status !== "stamped"

// Descargar PDF generado
GET /api/cfdi/:uuid/pdf
// Genera PDF en vuelo o retorna el almacenado

// Endpoint combinado
GET /api/cfdi/:uuid/download
// Retorna zip con XML y PDF, o redirige a almacenamiento
```

### Generación de PDF

```javascript
// Usar librería como pdfkit o jsPDF
const pdfKit = require('pdfkit')
const fs = require('fs')
const path = require('path')

const generatePDF = (cfdiData) => {
  const doc = new PDFDocument()
  const out = fs.createWriteStream(path.join(__dirname, '../storage/pdf', `${cfdiData.uuid}.pdf`)
  
  doc.pipe(out)
  doc.fontSize(20).text('COMPROBANTE FISCAL DIGITAL', 100, 100)
  doc.fontSize(12).text(`RFC Emisor: ${cfdiData.emisor.rfc}`, 100, 150)
  doc.fontSize(12).text(`RFC Receptor: ${cfdiData.receptor.rfc}`, 100, 170)
  doc.fontSize(12).text(`Folio: #${cfdiData.folio}`, 100, 190)
  doc.fontSize(12).text(`Fecha: ${cfdiData.fecha.toLocaleDateString()}`, 100, 210)
  doc.fontSize(12).text(`Total: $${cfdiData.total.toFixed(2)}`, 100, 230)
  // ... más datos del CFDI
  doc.end()
  
  return new Promise((resolve, reject) => {
    out.on('finish', resolve)
    out.on('error', reject)
  })
}
```

## 5.7 Complementos Fiscales

### Complementos Satos Soportados

| Complemento | Uso | Campo Adicional en Modelo |
|-------------|-----|--------------------------|
| `Complemento al Comprobante Fiscal Digital por Internet` | Información adicional | `configuracion_adicional` JSON en CompanyConfig |
| `Complemento de Pago` | Detalles de pago | Campos adicionales en CfdiConcept |
| `Complemento de Traslados` | Desglose de impuestos | Ya cubierto en CfdiConceptImp |
| `Complemento de Retenciones` | Desglose de retenciones | Ya cubierto en CfdiConceptImp |
| `Complemento Certificación` | Certificación de terceros | Campos opcionales en Cfdi |

### Extensibilidad del Modelo

```prisma
// El modelo CompanyConfig con configuracion_adicional permite:
// Almacenar datos de complementos fiscales no contemplados originalmente

model CompanyConfig {
  // ... campos existentes
  configuracion_adicional String?  // JSON stored as text
  
  // Ejemplo de estructura JSON soportada:
  // {
  //   "complementoPago": { ... },
  //   "complementoTraslados": { ... },
  //   "datosAdicionales": { ... }
  // }
}
```

### Validación de Complementos

```javascript
// Validación condicional basada en tipo de comprobante y complementos

const validateAddenda = (cfdi) => {
  const validations = {
    // Si es tipo 'I' (ingreso) y tiene complementoPago
    hasPaymentComplement: cfdi.complementos?.some(
      c => c.tipo === 'pago'
    ),
    
    // Validaciones de campos requeridos por tipo
    requiredFields: checkRequiredFields(cfdi.tipoComprobante, cfdi.complementos)
  }
  
  return { valid: validations.valid, errors: validations.errors }
}
```

## 5.8 Migración de Datos desde Laravel

### Mapeo Laravel → CONTA AGENT V2

| Tabla Laravel | Modelo V2 | Campos Clave | Observaciones |
|---------------|-----------|--------------|---------------|
| `users` | User | id, email, password, name | Hashear passwords con Argon2id |
| `emisores` | Emisor | rfc, razao_social, regimen_fiscal_clave | Mapear regime_fiscal a RegimenFiscal |
| `receptores` | Receptor | rfc, nombre_fiscal | Igual que emisor |
| `cfdis` | Cfdi | uuid, folio, fecha, status, xml_stamped | Migrar xml_pre_stamp y xml_stamped |
| `cfdi_conceptos` | CfdiConcept | id, cfdi_id, producto_id, cantidad, valor_unitario, importe | Migrar relaciones producto |
| `cfdi_concepto_impuestos` | CfdiConceptImp | id, cfdi_concepto_id, impuesto_clave, tipo_factor, base, tasa_ocuota, importe | Nueva estructura |
| `productos` | Producto | id, nombre, clave_prod_serv, clave_unidad, descripcion | Mapear claves SAT |
| `claves_prod_serv` | ClaveProdServ | clave, descripcion | Catálogo SAT (seed data) |
| `claves_unidad` | ClaveUnidad | clave, nombre | Catálogo SAT (seed data) |
| `tipos_comprobante` | TipoComprobante | clave, descripcion | Catálogo SAT (seed data) |
| `usos_cfdi` | UsoCfdi | clave, descripcion | Catálogo SAT (seed data) |
| `metodos_pago` | MetodoPago | clave, descripcion | Catálogo SAT (seed data) |
| `formas_pago` | FormaPago | clave, descripcion | Catálogo SAT (seed data) |
| `impuestos` | Impuesto | clave, descripcion | Catálogo SAT (seed data) |
| `tipos_factor` | TipoFactor | clave, descripcion | Catálogo SAT (seed data) |
| `objetos_imp` | ObjetoImp | clave, descripcion | Catálogo SAT (seed data) |
| `tipos_relacion` | TipoRelacion | clave, descripcion | Catálogo SAT (seed data) |
| `csds` | Integrar a Emisor | no_certificado, rfc, key_path, cert_path | Migrar o archivar |
| `invoice_series` | InvoiceSerie | id, codigo, siguiente_folio, activo | Migrar series numéricas |
| `config_adicional` | CompanyConfig | rfc_emisor, nombre_completo, direccion_fiscal | Datos empresariales |

### Script de Migración de Ejemplo

```bash
#!/bin/bash
# Script de migración ejemplo: usuarios y emisores

# 1. Exportar datos de Laravel
php artisan tinker --execute="App\Models\User::all()->toArray()" > users.json
php artisan tinker --execute="App\Models\Emisor::all()->toArray()" > emisores.json

# 2. Transformar y migrar a Prisma
node scripts/transform-users.js users.json > users-migrated.json
node scripts/transform-emisores.js emisores.json > emisores-migrated.json

# 3. Importar a nueva BD
npx prisma migrate deploy --preview        # Ver migraciones nuevas
npx prisma migrate deploy                   # Aplicar migraciones

# 4. Verificar integridad
node scripts/verify-migration.js users-migrated.json emisores-migrated.json
```

### Validación de Integridad Post-Migración

```sql
-- Conteos comparativos
SELECT 
  (SELECT COUNT(*) FROM facturacionloop.users) AS users_laravel,
  (SELECT COUNT(*) FROM conta_agent.users) AS users_v2;

-- Muestreo aleatorio
SELECT 
  json_build_object(
    'email', u.email, 
    'name', u.name
  ) as sample_user
FROM conta_agent.users u
LIMIT 10;

-- Validar FKs
SELECT 
  c.id, 
  e.rfc as emisor_rfc
FROM conta_agent.cfdi c
LEFT JOIN conta_agent.emisores e ON c.emisor_id = e.id
WHERE e.id IS NULL; -- Debería retornar 0 registros
```

## 5.9 Criterios de Aceptación del Modelo CFDI

| Criterio | Descripción | Validación |
|----------|-------------|------------|
| **Generación XML** | XML genera estructura CFDI 3.3 y 4.0 válida | Validar contra XSD SAT |
| **Timbrado exitosa** | Envio a PAC y retorno exitoso | 95%+ timbrados en prueba |
| **Cancelaciones** | Cancelación SAT y actualización de estatus | Test con CFDI de prueba |
| **Consulta de estatus** | Retorno correcto de estatus actual | Query a BD + opcional SAT |
| **Descarga XML/PDF** | Archivos generados y disponibles | Endpoints retornan archivos |
| **Idempotencia** | Prevención de doble timbrado | Hash único por CFDI |
| **Historial completo** | Timbrados, cancelaciones, intentos | Tabla CfdiTimbradoHistory |
| **Manejo errores** | Errores de validación, SAT caído, validación XSD | Múltiples escenarios de error |
| **Complementos fiscales** | Soporte para complementos comunes | Test con addenda CFDI |
| **Multi-tenant** | Aislamiento por enterprise/firm | Test de aislamiento (Auditoría 3) |

---
*Final de la Auditoría 5: Modelo CFDI Definitivo*