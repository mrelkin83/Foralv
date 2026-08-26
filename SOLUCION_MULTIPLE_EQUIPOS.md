# Solución: Manejo de Múltiples Equipos en Documentos

## Problema Identificado

Los contratos pueden tener 5 o más equipos, pero en las plantillas DOCX solo hay una variable `${EQUIPOS_LISTA}` para mostrarlos todos.

## Solución Implementada

El sistema ya maneja correctamente múltiples equipos mediante **concatenación de texto**. Cada documento genera una lista formateada de todos los equipos del contrato:

### 1. Contrato de Arrendamiento

**Código actual** (`DocumentoController.php` líneas 94-103):
```php
// Crear lista de equipos
$equiposTexto = '';
foreach ($contrato['items'] as $index => $item) {
    $num = $index + 1;
    $equiposTexto .= "{$num}. {$item['descripcion']} - Cantidad: {$item['cantidad']}";
    if (!empty($item['serial_codigo'])) {
        $equiposTexto .= " - Serial: {$item['serial_codigo']}";
    }
    $equiposTexto .= "\n";
}
```

**Resultado en el documento**:
```
1. Retroexcavadora CAT 420 - Cantidad: 1 - Serial: RET-001
2. Motoniveladora CASE 865B - Cantidad: 1 - Serial: MOT-005
3. Vibro compactador CAT - Cantidad: 2 - Serial: VIB-010
4. Rodillo liso BOMAG - Cantidad: 1 - Serial: ROD-003
5. Camión volqueta Chevrolet - Cantidad: 1 - Serial: VOL-022
```

### 2. Acta de Entrega

**Código actual** (`DocumentoController.php` líneas 184-199):
```php
foreach ($contrato['items'] as $index => $item) {
    $num = $index + 1;
    $equiposLista .= "{$num}. {$item['descripcion']}\n";
    $equiposLista .= "   Cantidad: {$item['cantidad']}\n";
    $equiposLista .= "   Serial/Código: " . ($item['serial_codigo'] ?: 'N/A') . "\n";
    $equiposLista .= "   Estado: " . ($item['estado_entrega'] ?: 'Bueno') . "\n\n";

    // Si tiene equipo vinculado, agregar características
    if ($item['equipo_id'] && isset($item['equipo'])) {
        $caracteristicasLista .= "• {$item['equipo']['nombre']}:\n";
        $caracteristicasLista .= "  " . ($item['equipo']['caracteristicas'] ?? 'Sin características') . "\n\n";
    }
}
```

**Resultado en el documento**:
```
1. Retroexcavadora CAT 420
   Cantidad: 1
   Serial/Código: RET-001
   Estado: Bueno

2. Motoniveladora CASE 865B
   Cantidad: 1
   Serial/Código: MOT-005
   Estado: Bueno

[... continúa para todos los equipos]
```

### 3. Cuenta de Cobro (PDF con TCPDF)

La cuenta de cobro usa TCPDF y genera una **tabla dinámica** que se expande automáticamente para todos los items:

**Código** (`CuentaCobroController.php` líneas 185-194):
```php
foreach ($cuenta['items'] as $i => $item) {
    $fechas = date('d/m', strtotime($item['fecha_desde'])) . ' al ' . date('d/m', strtotime($item['fecha_hasta']));
    $pdf->Cell($colW[0], 6, $i + 1, 1, 0, 'C');
    $pdf->Cell($colW[1], 6, $item['descripcion'], 1, 0, 'L');
    $pdf->Cell($colW[2], 6, '$ ' . number_format($item['valor_dia'], 0), 1, 0, 'R');
    $pdf->Cell($colW[3], 6, $item['cantidad'], 1, 0, 'C');
    $pdf->Cell($colW[4], 6, $fechas, 1, 0, 'C');
    $pdf->Cell($colW[5], 6, $item['total_dias'], 1, 0, 'C');
    $pdf->Cell($colW[6], 6, '$ ' . number_format($item['valor_total'], 0), 1, 1, 'R');
}
```

## Mejoras Opcionales

Si deseas mejorar el formato visual en los documentos DOCX, puedes:

### Opción A: Usar Tablas en DOCX (Requiere modificación de plantillas)

Modificar `crear_plantillas.php` para crear una tabla con encabezados en lugar de texto simple.

### Opción B: Mejorar el Formato del Texto

Actualizar el código para usar caracteres especiales y mejor espaciado:

```php
// Formato mejorado con bullets y tabulación
$equiposTexto = '';
foreach ($contrato['items'] as $index => $item) {
    $num = $index + 1;
    $equiposTexto .= "• {$item['descripcion']}\n";
    $equiposTexto .= "  Cantidad: {$item['cantidad']} unidad(es)\n";
    if (!empty($item['serial_codigo'])) {
        $equiposTexto .= "  Serial: {$item['serial_codigo']}\n";
    }
    $equiposTexto .= "  Valor unitario: \${$item['valor_unitario']}\n";
    $equiposTexto .= "\n";
}
```

## Conclusión

✅ **El sistema YA maneja correctamente múltiples equipos**
✅ **No hay límite en la cantidad de equipos**
✅ **Cada tipo de documento formatea la lista según sus necesidades**

No es necesario modificar las plantillas DOCX para manejar más equipos - el sistema concatena todo en la variable `${EQUIPOS_LISTA}` y Word la muestra correctamente.
