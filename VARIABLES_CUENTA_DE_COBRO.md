# Variables para CUENTA DE COBRO.docx

## Instrucciones para Agregar Variables

Abre el archivo `docus/CUENTA DE COBRO.docx` en Microsoft Word y reemplaza los siguientes textos por las variables indicadas:

---

## VARIABLES PRINCIPALES

### Encabezado y Fecha
| Dónde está (buscar texto) | Variable a poner |
|---------------------------|------------------|
| Ciudad y fecha (ejemplo: "Arauca, 26 de marzo de 2026") | `Arauca, ${FECHA_DIA} de ${FECHA_MES} de ${FECHA_ANIO}` |
| Número de cuenta | `${NUMERO_CUENTA}` |

### Cliente (DEBE A)
| Dónde está | Variable |
|-----------|----------|
| Nombre del cliente | `${CLIENTE_NOMBRE}` |
| Tipo y número de documento | `${CLIENTE_DOC}` |
| Dirección | `${CLIENTE_DIRECCION}` |

### Cobrador (Información del que cobra)
| Dónde está | Variable |
|-----------|----------|
| Nombre del cobrador | Ya está fijo: "YOSBELYS DEL CARMEN GONZALEZ SANGUINO" |
| NIT | Ya está fijo: "700528069-4" |

### Monto
| Dónde está | Variable |
|-----------|----------|
| Valor en letras (ejemplo: "UN MILLON DE PESOS") | `${TOTAL_LETRAS}` |
| Valor en cifras (ejemplo: "$1,000,000") | `${TOTAL_CIFRAS}` |

### Período
| Dónde está | Variable |
|-----------|----------|
| Fecha desde | `${PERIODO_DESDE}` |
| Fecha hasta | `${PERIODO_HASTA}` |

### Tabla de Items/Equipos

**IMPORTANTE**: La tabla debe tener encabezados y luego una fila que será repetida para cada item.

En la **primera fila de datos** (después de encabezados), pon:

| Columna | Variable |
|---------|----------|
| # (número) | `${ITEM_NUM}` |
| Descripción del equipo | `${ITEM_DESCRIPCION}` |
| Valor/Día | `${ITEM_VALOR_DIA}` |
| Cantidad | `${ITEM_CANTIDAD}` |
| Fechas (desde - hasta) | `${ITEM_FECHAS}` |
| Días | `${ITEM_DIAS}` |
| Valor Total del item | `${ITEM_TOTAL}` |

**Nota sobre la tabla**: El sistema reemplazará esta fila por cada item/equipo del contrato.

### Totales
| Dónde está | Variable |
|-----------|----------|
| Subtotal | `${SUBTOTAL}` |
| Descuento (si aplica) | `${DESCUENTO}` |
| Total final | `${TOTAL_CIFRAS}` |

### Información Bancaria (si está en el documento)
| Dónde está | Variable |
|-----------|----------|
| Banco | Ya está fijo: "Bancolombia" |
| Cuenta | Ya está fijo: "31794024190" |
| Tipo de cuenta | Ya está fijo: "Ahorros" |

---

## LISTA COMPLETA DE VARIABLES

```
${NUMERO_CUENTA}          - Número de la cuenta de cobro (ej: CC-2026-001)
${FECHA_DIA}              - Día de emisión (ej: 26)
${FECHA_MES}              - Mes en texto (ej: marzo)
${FECHA_ANIO}             - Año (ej: 2026)
${CLIENTE_NOMBRE}         - Nombre completo del cliente
${CLIENTE_DOC}            - Tipo y número de documento (ej: CC 1234567)
${CLIENTE_DIRECCION}      - Dirección del cliente
${PERIODO_DESDE}          - Fecha inicio del período (ej: 01/03/2026)
${PERIODO_HASTA}          - Fecha fin del período (ej: 26/03/2026)
${TOTAL_LETRAS}           - Monto en letras (ej: UN MILLON DE PESOS)
${TOTAL_CIFRAS}           - Monto en números (ej: $1,000,000)
${SUBTOTAL}               - Subtotal antes de descuentos
${DESCUENTO}              - Valor del descuento
${CONTRATO_NUMERO}        - Número del contrato relacionado (opcional)
```

### Variables de la Tabla (para cada fila de item):
```
${ITEM_NUM}               - Número secuencial del item (1, 2, 3...)
${ITEM_DESCRIPCION}       - Descripción del equipo
${ITEM_VALOR_DIA}         - Valor por día del equipo
${ITEM_CANTIDAD}          - Cantidad de equipos
${ITEM_FECHAS}            - Rango de fechas del item
${ITEM_DIAS}              - Días totales
${ITEM_TOTAL}             - Valor total del item
```

---

## EJEMPLO DE CÓMO SE VE ANTES Y DESPUÉS

### ANTES (en tu plantilla actual):
```
Arauca, 26 de marzo de 2026

Cuenta de Cobro No. CC-2026-001

DEBE A:
Juan Pérez
CC 1234567
Calle 123 #45-67

LA SUMA DE: UN MILLON DE PESOS ($1,000,000.00)
Por concepto de alquiler de maquinaria
Período: 01/03/2026 al 26/03/2026
```

### DESPUÉS (con variables):
```
Arauca, ${FECHA_DIA} de ${FECHA_MES} de ${FECHA_ANIO}

Cuenta de Cobro No. ${NUMERO_CUENTA}

DEBE A:
${CLIENTE_NOMBRE}
${CLIENTE_DOC}
${CLIENTE_DIRECCION}

LA SUMA DE: ${TOTAL_LETRAS} (${TOTAL_CIFRAS})
Por concepto de alquiler de maquinaria
Período: ${PERIODO_DESDE} al ${PERIODO_HASTA}
```

---

## FORMATO IMPORTANTE

- Las variables DEBEN estar entre `${ }` exactamente
- TODO EN MAYÚSCULAS
- Sin espacios dentro de las llaves: ✅ `${VARIABLE}` ❌ `${ VARIABLE }`
- Puedes copiar y pegar directamente desde este documento

---

## VERIFICACIÓN

Después de agregar todas las variables:

1. Guarda el archivo (mismo nombre, misma ubicación)
2. Ejecuta este comando:
```bash
php test_plantilla.php
```

3. Deberías ver:
```
=== CUENTA DE COBRO.docx ===
Variables encontradas (15+):
Array
(
    [0] => NUMERO_CUENTA
    [1] => FECHA_DIA
    [2] => FECHA_MES
    ...
)
```

Si ves las variables listadas, ¡está listo! ✅

---

## NOTAS IMPORTANTES

1. **NO modifiques el formato** del documento (fuentes, colores, imágenes, firmas)
2. **Solo reemplaza texto** por las variables
3. **La tabla se maneja especial**: El sistema clonará la fila de ejemplo para cada item
4. **Las firmas digitales** se preservarán intactas
5. **Puedes agregar o quitar variables** según tu plantilla real

---

## ¿Necesitas ayuda?

Si tu plantilla tiene una estructura diferente, avísame y te daré las variables exactas para tu caso.
