# Instrucciones: Generación de Cuentas de Cobro con Plantilla DOCX

## ✅ Estado de Implementación

Se ha configurado el sistema para generar cuentas de cobro utilizando la plantilla `docus/CUENTA DE COBRO.docx` y fusionarlas automáticamente con `docus/ADJUNTOS.pdf`.

---

## 📋 Variables de la Plantilla

El sistema reemplazará automáticamente las siguientes variables en la plantilla DOCX:

| Variable | Descripción | Ejemplo |
|----------|-------------|---------|
| `${CIUDAD}` | Ciudad de emisión | Arauca |
| `${FECHA}` | Fecha completa en texto | 28 de marzo de 2026 |
| `${NOMBRE_PAGADOR}` | Nombre del cliente (quien paga) | MARIA FERNANDA ROJAS |
| `${DOC_PAGADOR}` | Documento del cliente | CC: 1234567890 |
| `${NOMBRE_DEUDOR}` | Nombre de quien cobra (empresa) | FORALV |
| `${DOC_DEUDOR}` | NIT de la empresa | NIT: 900123456-7 |
| `${VALOR_EN_LETRAS}` | Valor total en letras | SETECIENTOS VEINTE MIL PESOS |
| `${VALOR_TOTAL}` | Valor total en cifras | $720,000 |

---

## ⚠️ IMPORTANTE: Correcciones Necesarias en la Plantilla

La plantilla actual tiene algunas inconsistencias que debes corregir manualmente en el archivo DOCX:

### 1. **Corregir `DOC_DEUDOR`**
   - **Actual:** `DOC_DEUDOR` (sin `${}`)
   - **Debe ser:** `${DOC_DEUDOR}`

### 2. **Corregir `VALOR_EN_LETRAS`**
   - **Actual:** `{VALOR_EN_LETRAS}` (con llaves simples)
   - **Debe ser:** `${VALOR_EN_LETRAS}`

### 3. **Verificar formato consistente**
   - TODAS las variables deben usar el formato: `${NOMBRE_VARIABLE}`
   - Usar MAYÚSCULAS y guiones bajos para separar palabras

---

## 🔧 Cómo Corregir la Plantilla

1. Abre el archivo `C:\xampp\htdocs\foralv\docus\CUENTA DE COBRO.docx` en Microsoft Word
2. Usa "Buscar y Reemplazar" (Ctrl+H):
   - Buscar: `DOC_DEUDOR`
   - Reemplazar por: `${DOC_DEUDOR}`
3. Buscar y reemplazar:
   - Buscar: `{VALOR_EN_LETRAS}`
   - Reemplazar por: `${VALOR_EN_LETRAS}`
4. Guarda el documento

---

## 📦 Dependencias Requeridas

El sistema necesita las siguientes librerías PHP (ya configuradas en `composer.json`):

```json
{
  "require": {
    "phpoffice/phpword": "^1.2",
    "tecnickcom/tcpdf": "^6.7",
    "setasign/fpdi": "^2.6",
    "setasign/fpdi-tcpdf": "^2.6"
  }
}
```

### Instalación de Dependencias

Si las librerías no están instaladas, ejecuta:

```bash
cd C:\xampp\htdocs\foralv
composer install
```

---

## 🔄 Proceso de Generación

Cuando se genera una cuenta de cobro, el sistema realiza los siguientes pasos:

### **PASO 1: Procesamiento de Plantilla DOCX**
1. Carga la plantilla `docus/CUENTA DE COBRO.docx`
2. Reemplaza todas las variables `${VARIABLE}` con datos reales
3. Guarda el DOCX procesado en `storage/documentos/CC-[NUMERO].docx`

### **PASO 2: Conversión a PDF**
- **Opción A (Preferida):** Si LibreOffice está instalado:
  - Convierte el DOCX a PDF usando LibreOffice
  - Mantiene formato, fuentes y estilos exactos
- **Opción B (Fallback):** Si no hay LibreOffice:
  - Genera un PDF básico con TCPDF
  - Formato simple pero funcional

### **PASO 3: Fusión OBLIGATORIA con ADJUNTOS.pdf**
1. Toma el PDF de la cuenta de cobro generado
2. Fusiona con `docus/ADJUNTOS.pdf`
3. Orden final: **CUENTA DE COBRO + ADJUNTOS**
4. Guarda el PDF final en `storage/documentos/COBRO-[NUMERO]-COMPLETO.pdf`

### **PASO 4: Entrega al Usuario**
- Muestra el PDF fusionado en el navegador
- Actualiza el estado de la cuenta de cobro a "emitida"

---

## 🚨 Archivo ADJUNTOS.pdf

El archivo `docus/ADJUNTOS.pdf` es **OBLIGATORIO** y debe existir siempre.

- **Ruta:** `C:\xampp\htdocs\foralv\docus\ADJUNTOS.pdf`
- **Propósito:** Contiene información legal, términos y condiciones, o documentos adicionales
- **Si no existe:** El sistema generará un error y NO creará la cuenta de cobro

---

## ✨ Configuración de LibreOffice (Opcional pero Recomendado)

Para obtener PDFs de mejor calidad, instala LibreOffice:

1. **Descargar:** https://www.libreoffice.org/download/
2. **Instalar** en una de estas ubicaciones:
   - `C:\Program Files\LibreOffice\`
   - `C:\Program Files (x86)\LibreOffice\`
3. El sistema detectará automáticamente LibreOffice y lo usará

Si LibreOffice no está disponible, el sistema usará TCPDF automáticamente (formato más simple).

---

## 🧪 Prueba del Sistema

### Crear una Cuenta de Cobro de Prueba:

1. Ve a `/cuentas-cobro/crear`
2. Selecciona un contrato activo
3. Agrega los items de cobro
4. Haz clic en "Guardar"
5. En la vista de detalle, haz clic en "Generar PDF"
6. Verifica que se muestre el PDF fusionado correctamente

### Verificar Archivos Generados:

```
storage/documentos/
├── CC-2026-001.docx          (DOCX procesado)
├── CC-2026-001.pdf           (PDF de cuenta de cobro)
└── COBRO-2026-001-COMPLETO.pdf  (PDF final fusionado) ⭐
```

---

## 📝 Ejemplo de Mapeo de Variables

```php
// Datos de la cuenta de cobro
$cuenta = [
    'numero' => 'CC-2026-001',
    'fecha_emision' => '2026-03-28',
    'total' => 720000,
    'total_letras' => 'setecientos veinte mil pesos',
    'cliente' => [
        'nombre' => 'María Fernanda Rojas',
        'tipo_doc' => 'CC',
        'numero_doc' => '1234567890'
    ]
];

// Variables reemplazadas en la plantilla:
${CIUDAD} => "Arauca"
${FECHA} => "28 de marzo de 2026"
${NOMBRE_PAGADOR} => "MARIA FERNANDA ROJAS"
${DOC_PAGADOR} => "CC: 1234567890"
${NOMBRE_DEUDOR} => "FORALV"
${DOC_DEUDOR} => "NIT: 900123456-7"
${VALOR_EN_LETRAS} => "SETECIENTOS VEINTE MIL PESOS"
${VALOR_TOTAL} => "$720,000"
```

---

## 🔍 Solución de Problemas

### Error: "Plantilla no encontrada"
- Verifica que existe `C:\xampp\htdocs\foralv\docus\CUENTA DE COBRO.docx`

### Error: "ADJUNTOS.pdf no existe"
- Verifica que existe `C:\xampp\htdocs\foralv\docus\ADJUNTOS.pdf`
- Este archivo es OBLIGATORIO

### Error: "La librería FPDI no está instalada"
- Ejecuta: `composer require setasign/fpdi-tcpdf`

### Las variables no se reemplazan
- Asegúrate de que la plantilla usa el formato `${VARIABLE}`
- Las llaves `{}` simples NO funcionarán
- Las variables sin `$` NO funcionarán

### El PDF se ve mal o sin formato
- Instala LibreOffice para mejor calidad de conversión
- O revisa el fallback de TCPDF en `generarPDFconTCPDF()`

---

## 📞 Contacto

Si tienes problemas con la implementación, revisa:
1. Los logs de PHP: `C:\xampp\php\logs\php_error_log`
2. Los logs de error en el navegador (F12 → Console)
3. El directorio `storage/documentos/` para ver los archivos generados

---

**Fecha de última actualización:** 2026-03-28
