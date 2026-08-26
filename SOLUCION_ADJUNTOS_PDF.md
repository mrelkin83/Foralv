# Solución: Problema con ADJUNTOS.pdf

## Problema Identificado

```
ERROR: This PDF document probably uses a compression technique which
is not supported by the free parser shipped with FPDI.
```

El archivo `ADJUNTOS.pdf` usa compresión que la versión gratuita de FPDI no puede leer.

---

## Soluciones Disponibles

### Opción 1: Recomprimir ADJUNTOS.pdf (RECOMENDADO)

Usar una herramienta online o software para guardar el PDF sin compresión avanzada:

#### A. Online (Gratis):
1. Ve a: https://www.ilovepdf.com/compress_pdf
2. Sube `ADJUNTOS.pdf`
3. Selecciona "Compresión recomendada"
4. Descarga el PDF resultante
5. Reemplaza el archivo en `docus/ADJUNTOS.pdf`

#### B. Con Ghostscript (Si lo tienes instalado):
```bash
gs -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dNOPAUSE -dQUIET -dBATCH \
   -sOutputFile=ADJUNTOS_compatible.pdf ADJUNTOS.pdf
```

#### C. Con Adobe Acrobat:
1. Abre ADJUNTOS.pdf
2. Archivo → Guardar como otro → PDF optimizado
3. Configura compatibilidad con Acrobat 5.0 o superior
4. Guarda

#### D. Con LibreOffice (Si está instalado):
1. Abre el PDF en LibreOffice Draw
2. Archivo → Exportar como PDF
3. En opciones, selecciona "PDF/A-1b"
4. Exporta

---

### Opción 2: Usar PDFtk (Software gratuito)

**Instalar PDFtk Server:**
- Descarga: https://www.pdflabs.com/tools/pdftk-server/
- Instalación en Windows: Ejecutar el instalador

**Recomprimir:**
```bash
pdftk ADJUNTOS.pdf output ADJUNTOS_compatible.pdf compress
```

---

### Opción 3: Comprar FPDI PDF-Parser (Comercial)

Si necesitas soporte para PDFs con compresión avanzada:
- Costo: €149 (licencia única)
- URL: https://www.setasign.com/fpdi-pdf-parser

No recomendado para este proyecto, la recompresión es más económica.

---

### Opción 4: NO FUSIONAR (Temporal)

Modificar el código para NO fusionar y solo generar la cuenta de cobro:

```php
// En CuentaCobroController.php línea 225, comentar la fusión:
$adjuntosPdf = ROOT_PATH . '/docus/ADJUNTOS.pdf';
$finalPdfPath = $cuentaPdfPath; // Usar solo la cuenta, sin ADJUNTOS

// Comentar todo el bloque if de fusión (líneas 228-261)
```

**Inconveniente:** Los adjuntos no se incluirán automáticamente.

---

## Solución RECOMENDADA: Script PHP para Generar ADJUNTOS Desde Cero

Como tienes acceso a TCPDF, puedes recrear ADJUNTOS.pdf sin compresión:

```php
<?php
require_once 'vendor/autoload.php';

$pdf = new TCPDF('P', 'mm', 'Letter', true, 'UTF-8', false);
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);
$pdf->SetMargins(15, 15, 15);

// Página 1: Información bancaria
$pdf->AddPage();
$pdf->SetFont('helvetica', 'B', 14);
$pdf->Cell(0, 10, 'INFORMACIÓN BANCARIA', 0, 1, 'C');
$pdf->Ln(5);

$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 7, 'Banco: Bancolombia', 0, 1);
$pdf->Cell(0, 7, 'Cuenta de Ahorros No: 31794024190', 0, 1);
$pdf->Cell(0, 7, 'Titular: YOSBELYS DEL CARMEN GONZALEZ SANGUINO', 0, 1);
$pdf->Cell(0, 7, 'NIT: 700528069-4', 0, 1);

// Página 2: Términos y condiciones
$pdf->AddPage();
$pdf->SetFont('helvetica', 'B', 14);
$pdf->Cell(0, 10, 'TÉRMINOS Y CONDICIONES', 0, 1, 'C');
$pdf->Ln(5);

$pdf->SetFont('helvetica', '', 11);
$pdf->MultiCell(0, 6,
    "1. El pago debe realizarse dentro de los 5 días hábiles posteriores a la recepción de esta cuenta de cobro.\n\n" .
    "2. Los pagos se deben realizar a la cuenta bancaria especificada.\n\n" .
    "3. En caso de mora, se aplicarán intereses del 2% mensual.\n\n" .
    "4. Esta cuenta de cobro es válida por 30 días calendario.\n\n" .
    "5. Para cualquier aclaración, contactar a: yosbelyssanguino209@gmail.com",
    0, 'L'
);

// Guardar sin compresión avanzada
$pdf->Output(__DIR__ . '/docus/ADJUNTOS.pdf', 'F');
echo "✓ ADJUNTOS.pdf generado correctamente\n";
```

Guarda este código como `generar_adjuntos.php` y ejecútalo:
```bash
php generar_adjuntos.php
```

---

## Verificar que Funcione

Después de recomprimir o regenerar ADJUNTOS.pdf:

```bash
php test_fpdi.php
```

Deberías ver:
```
✓ ADJUNTOS.pdf: X página(s)
✓ PDFs fusionados exitosamente
✅ FPDI FUNCIONANDO CORRECTAMENTE
```

---

## Estado Actual del Sistema

**Lo que SÍ funciona:**
- ✅ Generación de cuentas de cobro (PDF individual)
- ✅ Documentos DOCX (contratos, actas, pagarés, cartas)
- ✅ TCPDF genera PDFs correctamente
- ✅ FPDI instalado y funcional

**Lo que NO funciona:**
- ❌ Fusión de cuenta de cobro con ADJUNTOS.pdf
- **Causa:** ADJUNTOS.pdf usa compresión incompatible
- **Solución:** Recomprimir el PDF

---

## Prioridad

**ALTA** - Si necesitas que las cuentas de cobro incluyan automáticamente los ADJUNTOS

**BAJA** - Si puedes entregar los PDFs por separado (cuenta + adjuntos)

---

## Próximos Pasos

1. ✅ Regenerar ADJUNTOS.pdf con el script proporcionado
2. ✅ Ejecutar `test_fpdi.php` para verificar
3. ✅ Generar una cuenta de cobro de prueba
4. ✅ Verificar que se genera `COBRO-XXX-COMPLETO.pdf`
5. ✅ Abrir el PDF y verificar que tiene todas las páginas
