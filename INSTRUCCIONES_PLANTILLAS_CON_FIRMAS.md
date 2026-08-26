# Instrucciones: Agregar Variables a Plantillas con Firmas Digitales

## Problema Identificado

Las plantillas DOCX en `docus/` fueron sobrescritas por el script `crear_plantillas.php`, eliminando las **firmas digitales** que tenías originalmente.

## Solución: Editar Plantillas Manualmente

Para preservar las firmas digitales, debes **editar manualmente** tus plantillas originales en Microsoft Word.

---

## PASO 1: Restaurar Plantillas Originales

Si tienes backup de las plantillas con firmas:
1. Copia tus plantillas originales a la carpeta `docus/`
2. Renombra las plantillas según estos nombres exactos:
   - `CONTRATO_ARRENDAMIENTO_MAQUINARIA.docx`
   - `ACTA_DE_ENTREGA_TECNICA.docx`
   - `PAGARE.docx`
   - `CARTA_DE_INSTRUCCIONES.docx`

---

## PASO 2: Agregar Variables a las Plantillas

### A. Variables para CONTRATO_ARRENDAMIENTO_MAQUINARIA.docx

Abre el documento en Word y reemplaza estos textos por las variables indicadas:

| Texto a reemplazar | Variable |
|-------------------|----------|
| Número del contrato | `${CONTRATO_NUMERO}` |
| Día de firma | `${FECHA_DIA}` |
| Mes de firma | `${FECHA_MES}` |
| Año de firma | `${FECHA_ANIO}` |
| Nombre del cliente | `${CLIENTE_NOMBRE}` |
| Documento del cliente | `${CLIENTE_DOC}` |
| Dirección del cliente | `${CLIENTE_DIRECCION}` |
| Teléfono del cliente | `${CLIENTE_TELEFONO}` |
| Nombre del codeudor | `${CODEUDOR_NOMBRE}` |
| Documento del codeudor | `${CODEUDOR_DOC}` |
| Lista de equipos | `${EQUIPOS_LISTA}` |
| Fecha de inicio | `${FECHA_INICIO}` |
| Fecha de entrega | `${FECHA_ENTREGA}` |
| Canon de arrendamiento | `${CANON}` |
| Periodicidad (mensual/diario) | `${PERIODICIDAD}` |
| Valor total | `${VALOR_TOTAL}` |
| Valor comercial | `${VALOR_COMERCIAL}` |
| Observaciones | `${OBSERVACIONES}` |

**Ejemplo:**
```
Contrato No. ${CONTRATO_NUMERO}

En la ciudad de Arauca, a los ${FECHA_DIA} días del mes de ${FECHA_MES}
de ${FECHA_ANIO}, entre los suscritos a saber:

EL ARRENDATARIO: ${CLIENTE_NOMBRE}, identificado con ${CLIENTE_DOC}
Dirección: ${CLIENTE_DIRECCION}
Teléfono: ${CLIENTE_TELEFONO}

CODEUDOR: ${CODEUDOR_NOMBRE}, identificado con ${CODEUDOR_DOC}

EQUIPOS:
${EQUIPOS_LISTA}

...

[Aquí van tus firmas digitales]
```

---

### B. Variables para ACTA_DE_ENTREGA_TECNICA.docx

| Texto a reemplazar | Variable |
|-------------------|----------|
| Número del contrato | `${CONTRATO_NUMERO}` |
| Fecha del acta | `${FECHA_ACTA}` |
| Nombre del cliente | `${CLIENTE_NOMBRE}` |
| Documento del cliente | `${CLIENTE_DOC}` |
| Lista de equipos | `${EQUIPOS_LISTA}` |
| Características técnicas | `${EQUIPO_CARACTERISTICAS}` |
| Observaciones técnicas | `${OBSERVACIONES_TECNICAS}` |

---

### C. Variables para PAGARE.docx

| Texto a reemplazar | Variable |
|-------------------|----------|
| Número del pagaré | `${PAGARE_NUMERO}` |
| Número del contrato | `${CONTRATO_NUMERO}` |
| Fecha de vencimiento | `${FECHA_VENCIMIENTO}` |
| Valor en letras | `${VALOR_LETRAS}` |
| Valor en cifras | `${VALOR_CIFRAS}` |
| Nombre del arrendatario | `${ARRENDATARIO_NOMBRE}` |
| Documento del arrendatario | `${ARRENDATARIO_DOC}` |
| Dirección del arrendatario | `${ARRENDATARIO_DIRECCION}` |
| Teléfono del arrendatario | `${ARRENDATARIO_TELEFONO}` |
| Nombre del codeudor | `${CODEUDOR_NOMBRE}` |
| Documento del codeudor | `${CODEUDOR_DOC}` |
| Teléfono del codeudor | `${CODEUDOR_TELEFONO}` |

---

### D. Variables para CARTA_DE_INSTRUCCIONES.docx

| Texto a reemplazar | Variable |
|-------------------|----------|
| Día | `${FECHA_DIA}` |
| Mes | `${FECHA_MES}` |
| Año | `${FECHA_ANIO}` |
| Número del pagaré | `${PAGARE_NUMERO}` |
| Número del contrato | `${CONTRATO_NUMERO}` |
| Nombre del arrendatario | `${ARRENDATARIO_NOMBRE}` |
| Documento del arrendatario | `${ARRENDATARIO_DOC}` |
| Dirección del arrendatario | `${ARRENDATARIO_DIRECCION}` |
| Teléfono del arrendatario | `${ARRENDATARIO_TELEFONO}` |
| Nombre del codeudor | `${CODEUDOR_NOMBRE}` |
| Documento del codeudor | `${CODEUDOR_DOC}` |
| Teléfono del codeudor | `${CODEUDOR_TELEFONO}` |

---

## PASO 3: Verificar las Variables

Después de editar cada plantilla, guárdala y ejecuta:

```bash
cd C:/xampp/php
./php.exe C:/xampp/htdocs/foralv/test_plantilla.php
```

Deberías ver:
```
=== CONTRATO_ARRENDAMIENTO_MAQUINARIA.docx ===
Variables encontradas (18):
Array
(
    [0] => CONTRATO_NUMERO
    [1] => FECHA_DIA
    ...
)
```

---

## PASO 4: Verificar que las Firmas Digitales se Preservaron

1. Abre cada plantilla en Word
2. Ve al final del documento
3. Verifica que las firmas digitales estén presentes
4. Si usas imágenes de firma, asegúrate de que se vean correctamente

---

## IMPORTANTE: Formato de Variables

- Las variables DEBEN tener el formato exacto: `${NOMBRE_VARIABLE}`
- Incluir las llaves `${ }` y el nombre en MAYÚSCULAS
- No agregar espacios: ❌ `${ NOMBRE }` ✅ `${NOMBRE}`
- Copiar y pegar desde este documento para evitar errores de escritura

---

## Alternativa: Script para Agregar Variables SIN Destruir Firmas

Si prefieres no editar manualmente, puedo crear un script que:
1. Lea tu plantilla original
2. Busque texto específico
3. Lo reemplace por variables
4. Preserve todo el formato y las firmas

Para esto necesitarías indicarme:
- ¿Qué texto exacto aparece donde debe ir cada variable?
- ¿En qué posición del documento están las firmas?

---

## Sobre los ADJUNTOS.pdf

El sistema YA está configurado para unir ADJUNTOS.pdf con las cuentas de cobro.

**Verificar que funcione:**

1. Asegúrate de que existe: `C:/xampp/htdocs/foralv/docus/ADJUNTOS.pdf`
2. El código en `CuentaCobroController.php` líneas 225-261 hace la fusión
3. Si ADJUNTOS.pdf existe, genera: `COBRO-{numero}-COMPLETO.pdf`
4. Si no existe, genera solo: `CC-{numero}.pdf`

**Para verificar:**
```bash
ls -lh C:/xampp/htdocs/foralv/docus/ADJUNTOS.pdf
```

Si el archivo existe pero no se está fusionando, puede ser un problema con la librería FPDI.

---

## Resumen

1. ✅ Restaura tus plantillas originales con firmas
2. ✅ Agrega las variables manualmente en Word
3. ✅ Guarda las plantillas
4. ✅ Verifica con `test_plantilla.php`
5. ✅ Genera un documento de prueba
6. ✅ Abre el documento y verifica que las firmas estén presentes

**Las firmas digitales se preservarán porque estás editando el contenido, no recreando el documento.**
