# Carpeta DOCUS - Plantillas de Documentos

Esta carpeta debe contener las plantillas preexistentes de documentos legales en formato `.docx` y el archivo `ADJUNTOS.pdf` que se fusiona con las cuentas de cobro.

## Archivos Requeridos

### 📄 ADJUNTOS.pdf (OBLIGATORIO para Cuentas de Cobro)

**Descripción:** Documento PDF que se fusiona automáticamente al final de cada cuenta de cobro generada.

**Contenido sugerido:**
- Términos y condiciones del alquiler
- Políticas de pago
- Responsabilidades del arrendatario
- Cláusulas legales
- Información de contacto y formas de pago

**Instrucciones para crear ADJUNTOS.pdf:**

1. Crea un documento en Word con toda la información legal/administrativa que quieres incluir
2. Guárdalo como PDF
3. Nómbralo exactamente como: `ADJUNTOS.pdf`
4. Colócalo en esta carpeta: `C:\FORALV\docus\ADJUNTOS.pdf`

**Si no existe este archivo:**
- El sistema generará solo la cuenta de cobro (sin adjuntos)
- No habrá error, pero se recomienda crearlo

---

### 📄 Plantillas DOCX (Opcional - para módulo Documentos)

Estas plantillas se usan en el módulo de Documentos para generar contratos, pagarés, etc.

#### CONTRATO_ARRENDAMIENTO_MAQUINARIA.docx

**Variables que el sistema reemplaza:**
```
{{CONTRATO_NUMERO}}      → FORALV-2026-001
{{FECHA_DIA}}            → 15
{{FECHA_MES}}            → marzo
{{FECHA_ANIO}}           → 2026
{{CLIENTE_NOMBRE}}       → Juan Pérez
{{CLIENTE_DOC}}          → 17.123.456
{{CODEUDOR_NOMBRE}}      → María García
{{CODEUDOR_DOC}}         → 52.987.654
{{CANON}}                → $1,500,000
{{PERIODICIDAD}}         → mensual
{{FECHA_INICIO}}         → 01/03/2026
{{FECHA_ENTREGA}}        → 31/12/2026
{{VALOR_COMERCIAL}}      → $35,000,000
```

#### ACTA_DE_ENTREGA_TECNICA.docx

**Variables:**
```
{{CONTRATO_NUMERO}}
{{CLIENTE_NOMBRE}}
{{FECHA_ACTA}}
{{EQUIPO_NOMBRE}}
{{EQUIPO_SERIAL}}
{{EQUIPO_CARACTERISTICAS}}
{{OBSERVACIONES_TECNICAS}}
```

#### PAGARE.docx

**Variables:**
```
{{PAGARE_NUMERO}}
{{CONTRATO_NUMERO}}
{{FECHA_DIA}}
{{FECHA_MES}}
{{FECHA_ANIO}}
{{VALOR_CIFRAS}}
{{VALOR_LETRAS}}
{{FECHA_VENCIMIENTO}}
{{ARRENDATARIO_NOMBRE}}
{{ARRENDATARIO_DOC}}
{{CODEUDOR_NOMBRE}}
{{CODEUDOR_DOC}}
```

#### CARTA_DE_INSTRUCCIONES.docx

**Variables:**
```
{{PAGARE_NUMERO}}
{{CONTRATO_NUMERO}}
{{FECHA_DIA}}
{{FECHA_MES}}
{{FECHA_ANIO}}
{{ARRENDATARIO_NOMBRE}}
{{ARRENDATARIO_DOC}}
{{CODEUDOR_NOMBRE}}
{{CODEUDOR_DOC}}
```

---

## Cómo Crear las Plantillas

1. **Abre Microsoft Word**
2. **Escribe tu documento** legal/administrativo
3. **Inserta variables** donde corresponda usando el formato `{{NOMBRE_VARIABLE}}`
4. **Guarda como `.docx`** (NO como .doc)
5. **Coloca en esta carpeta** con el nombre exacto

### Ejemplo de Plantilla DOCX:

```
CONTRATO DE ARRENDAMIENTO No. {{CONTRATO_NUMERO}}

En la ciudad de Arauca, a los {{FECHA_DIA}} días del mes de {{FECHA_MES}} de {{FECHA_ANIO}},
entre FORALV, representada por OSCAR YESID FORERO NIEVES, y {{CLIENTE_NOMBRE}}, identificado
con {{CLIENTE_DOC}}, se celebra el presente contrato...

CANON: {{CANON}}
PERIODICIDAD: {{PERIODICIDAD}}
...
```

---

## Estado Actual de la Carpeta

- ✅ `README_DOCUS.md` - Este archivo de instrucciones
- ⚠️ `ADJUNTOS.pdf` - **PENDIENTE** (crear manualmente)
- ⚠️ `CONTRATO_ARRENDAMIENTO_MAQUINARIA.docx` - PENDIENTE (opcional)
- ⚠️ `ACTA_DE_ENTREGA_TECNICA.docx` - PENDIENTE (opcional)
- ⚠️ `PAGARE.docx` - PENDIENTE (opcional)
- ⚠️ `CARTA_DE_INSTRUCCIONES.docx` - PENDIENTE (opcional)

---

## Prioridad de Implementación

1. **ALTA PRIORIDAD:** `ADJUNTOS.pdf` - Necesario para cuentas de cobro
2. **MEDIA PRIORIDAD:** `CONTRATO_ARRENDAMIENTO_MAQUINARIA.docx` - Si usas contratos
3. **BAJA PRIORIDAD:** Demás plantillas - Según necesidad del negocio

---

**Nota:** El sistema funcionará sin estas plantillas, pero no podrá generar los documentos correspondientes. La única plantilla CRÍTICA es `ADJUNTOS.pdf` para las cuentas de cobro.
