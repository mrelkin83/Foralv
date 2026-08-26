# 📦 MÓDULOS ADICIONALES - FORALV

Este documento describe los módulos 11 y 12 que extienden el sistema FORALV con funcionalidades avanzadas de control de stock y cierre de caja.

---

## ✅ MÓDULO 11: CONTROL DE STOCK Y DISPONIBILIDAD

### 🎯 Concepto

El sistema distingue **dos tipos de equipos** según su stock:

| Tipo | Ejemplos | Control |
|------|----------|---------|
| **Masivo** | Parales, cerchas, tableros, andamios | Stock alto (50-200 unidades) |
| **Único/Escaso** | Mezcladora, planta, compresor, taladro | Stock bajo (1-3 unidades) |

### 📊 Funcionalidades

1. **Columnas nuevas en `equipos`:**
   - `stock_total` - Unidades totales disponibles
   - `unidad_medida` - Generalmente "c/u"

2. **Vista en tiempo real:** `v_disponibilidad_equipos`
   - Calcula unidades en uso (contratos activos)
   - Calcula unidades disponibles
   - Calcula porcentaje de disponibilidad

3. **Verificación automática al crear contratos:**
   - Endpoint AJAX: `GET /equipos/disponibilidad?equipo_id=5&cantidad=2`
   - Retorna: stock_total, en_uso, disponibles, fecha_retorno

4. **Vista de control de stock:**
   - Ruta: `/equipos/stock`
   - Muestra disponibilidad de todos los equipos
   - Alerta de equipos con ≤ 20% disponibilidad

5. **Widget en Dashboard:**
   - Equipos en alerta (stock bajo)
   - Acceso rápido al control de stock

### 📥 Instalación

1. **Ejecutar migración:**
```bash
# En phpMyAdmin, importar:
database/migration_stock.sql
```

2. **Actualizar rutas en `index.php`:**
```php
$router->add('GET', '/equipos/stock', 'EquipoController@stock');
$router->add('GET', '/equipos/disponibilidad', 'EquipoController@disponibilidad');
```

3. **Reiniciar servidor y verificar:**
```
http://localhost/foralv/equipos/stock
```

### 🎨 Comportamiento en la UI

Cuando un operador crea un contrato y selecciona un equipo:

**✅ Stock disponible:**
```
Taladro para demoler   [2] ✅ Disponible (2 de 2 libres)
```

**⚠️ Stock parcial:**
```
Taladro para demoler   [2] ⚠️ Solo 1 disponible de 2
```

**❌ Sin stock:**
```
Taladro para demoler   [2] ❌ Sin unidades. Retorno: 15/04/2026
[Botón "Agregar" deshabilitado]
```

### 📈 Stock Inicial Configurado

Los equipos ya tienen stock asignado según el tipo:

- **Parales:** 200 unidades
- **Cerchas:** 100 unidades
- **Tableros:** 80 unidades
- **Andamios:** 50 unidades
- **Mezcladora:** 1 unidad
- **Planta eléctrica:** 2 unidades
- **Taladro:** 2 unidades

*(Ver `migration_stock.sql` para el listado completo)*

---

## 💰 MÓDULO 12: CIERRE DE CAJA DIARIO

### 🎯 Concepto

Sistema de libro de caja diario con las siguientes características:

1. **Apertura automática:** La caja del día se abre con el primer movimiento
2. **Registro de movimientos:** Ingresos y egresos con trazabilidad
3. **Cierre manual:** El operador cierra la caja al final del día
4. **PDF de resumen:** Se genera automáticamente al cerrar
5. **Solo lectura:** Una vez cerrada, no se pueden modificar movimientos

### 📊 Funcionalidades

#### 1. Tablas de BD

**`cajas`** - Registro diario de cajas:
- `fecha` - Día de la caja (UNIQUE)
- `estado` - abierta / cerrada
- `saldo_inicial` - Arrastre del día anterior
- `total_ingresos` - Suma de ingresos
- `total_egresos` - Suma de egresos
- `saldo_final` - Resultado del día

**`caja_movimientos`** - Movimientos individuales:
- `tipo` - ingreso / egreso
- `concepto` - Descripción del movimiento
- `valor` - Monto
- `metodo_pago` - efectivo, transferencia, nequi, daviplata, cheque
- `cuenta_cobro_id` - Vinculación con cuentas de cobro
- `cliente_id` - Cliente relacionado

#### 2. Vistas

**`v_caja_resumen`** - Resumen de cajas con totales calculados

#### 3. Integración Automática

Cuando se registra un pago de cuenta de cobro, el sistema **automáticamente**:
1. Crea el registro en la tabla `pagos`
2. Actualiza el estado de la cuenta a "pagada"
3. **Registra el movimiento en la caja del día** (ingreso)

#### 4. Rutas

```
GET  /caja              - Vista principal del día
POST /caja/ingreso      - Registrar ingreso manual
POST /caja/egreso       - Registrar egreso manual
POST /caja/cerrar       - Cerrar caja del día
GET  /caja/{id}/pdf     - Generar PDF de cierre
GET  /caja/historial    - Historial de cajas cerradas
```

### 📥 Instalación

1. **Ejecutar migración:**
```bash
# En phpMyAdmin, importar:
database/migration_caja.sql
```

2. **Actualizar rutas en `index.php`:**
```php
$router->add('GET', '/caja', 'CajaController@index');
$router->add('POST', '/caja/ingreso', 'CajaController@registrarIngreso');
$router->add('POST', '/caja/egreso', 'CajaController@registrarEgreso');
$router->add('POST', '/caja/cerrar', 'CajaController@cerrar');
$router->add('GET', '/caja/{id}/pdf', 'CajaController@pdf');
$router->add('GET', '/caja/historial', 'CajaController@historial');
```

3. **Actualizar sidebar en `views/layout/header.php`:**
```php
<li>
    <a href="<?= APP_URL ?>/caja"
       class="sidebar-link flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-gray-800 transition">
        <i class="fas fa-cash-register w-5"></i>
        <span>Caja</span>
    </a>
</li>
```

### 🎨 Vista Principal de Caja

```
┌────────────────────────────────────────────────────────┐
│  💰 CAJA DEL DÍA — Miércoles 25 de marzo de 2026      │
│                                          [ABIERTA]      │
├──────────────┬──────────────┬──────────────────────────┤
│ 📥 INGRESOS  │ 📤 EGRESOS   │   💵 SALDO FINAL         │
│ $ 3.840.000  │  $ 120.000   │   $ 3.720.000            │
├──────────────┴──────────────┴──────────────────────────┤
│ [+ Ingreso]  [+ Egreso]  [🔒 Cerrar Caja]             │
├────────────────────────────────────────────────────────┤
│  MOVIMIENTOS DEL DÍA                                   │
│ ┌──────┬───────────────────────────┬────────┬─────────┤
│ │ Hora │ Concepto                  │  Tipo  │ Valor   │
│ ├──────┼───────────────────────────┼────────┼─────────┤
│ │08:32 │Pago CC-2026-001 RADIOSALUD│INGRESO │$1.92M   │
│ │10:15 │Pago CC-2026-002 OBRAS SAS │INGRESO │$1.92M   │
│ │14:40 │Gasolina motobomba         │EGRESO  │$120K    │
│ └──────┴───────────────────────────┴────────┴─────────┘
└────────────────────────────────────────────────────────┘
```

### 📄 PDF de Cierre

Al cerrar la caja, se genera automáticamente un PDF con:

- Fecha y hora del cierre
- Usuario que cerró
- Saldo inicial, ingresos, egresos, saldo final
- Detalle de todos los movimientos (hora, concepto, valor, método)
- Espacio para firma del responsable

El PDF se abre en el navegador listo para **imprimir** (Ctrl+P) o **guardar** (Ctrl+S).

### 🔐 Seguridad

- **Solo lectura:** Caja cerrada no se puede modificar
- **Trazabilidad:** Todos los movimientos registran usuario y timestamp
- **Vinculación:** Los pagos de cuentas de cobro se vinculan automáticamente
- **Historial:** Todas las cajas cerradas quedan archivadas

---

## 📊 WIDGET EN DASHBOARD

Agregar tarjeta de caja en el dashboard principal:

```php
<!-- En dashboard/views/index.php -->

<?php
$cajaHoy = CajaModel::obtenerOCrearHoy();
?>

<div class="bg-white rounded-xl shadow-md overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
        <div class="flex items-center justify-between">
            <h3 class="text-lg font-bold text-gray-900">
                <i class="fas fa-cash-register mr-2 text-primary-500"></i>
                Caja del Día
            </h3>
            <span class="px-3 py-1 text-xs font-bold rounded-full <?=
                $cajaHoy['estado'] === 'abierta'
                    ? 'bg-green-100 text-green-800'
                    : 'bg-red-100 text-red-800'
            ?>">
                <?= strtoupper($cajaHoy['estado']) ?>
            </span>
        </div>
    </div>
    <div class="p-6">
        <div class="grid grid-cols-3 gap-4 mb-4">
            <div>
                <p class="text-xs text-gray-600">Ingresos</p>
                <p class="text-lg font-bold text-green-600">
                    $ <?= number_format($cajaHoy['total_ingresos'], 0, ',', '.') ?>
                </p>
            </div>
            <div>
                <p class="text-xs text-gray-600">Egresos</p>
                <p class="text-lg font-bold text-red-600">
                    $ <?= number_format($cajaHoy['total_egresos'], 0, ',', '.') ?>
                </p>
            </div>
            <div>
                <p class="text-xs text-gray-600">Saldo</p>
                <p class="text-lg font-bold text-primary-600">
                    $ <?= number_format($cajaHoy['saldo_final'], 0, ',', '.') ?>
                </p>
            </div>
        </div>
        <div class="flex gap-2">
            <a href="<?= APP_URL ?>/caja"
               class="flex-1 text-center bg-primary-500 hover:bg-primary-600 text-white text-sm font-semibold py-2 rounded-lg transition">
                Ver detalle
            </a>
            <?php if ($cajaHoy['estado'] === 'abierta'): ?>
            <form method="POST" action="<?= APP_URL ?>/caja/cerrar" class="flex-1"
                  onsubmit="return confirm('¿Cerrar la caja del día?')">
                <input type="hidden" name="caja_id" value="<?= $cajaHoy['id'] ?>">
                <button type="submit"
                        class="w-full bg-red-600 hover:bg-red-700 text-white text-sm font-semibold py-2 rounded-lg transition">
                    Cerrar caja
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>
```

---

## 🔗 INTEGRACIÓN CON CUENTAS DE COBRO

En `CuentaCobroController::registrarPago()`, agregar:

```php
// 3. Registrar automáticamente en caja del día
CajaModel::registrarMovimiento([
    'tipo'            => 'ingreso',
    'concepto'        => 'Pago cuenta de cobro ' . $cuenta['numero'] . ' — ' . $cuenta['cliente']['nombre'],
    'cuenta_cobro_id' => $id,
    'cliente_id'      => $cuenta['cliente_id'],
    'valor'           => $data['valor'],
    'metodo_pago'     => $data['metodo'],
    'referencia'      => $data['referencia'] ?? null,
]);
```

---

## ✅ CHECKLIST DE INSTALACIÓN

- [ ] Ejecutar `migration_stock.sql`
- [ ] Ejecutar `migration_caja.sql`
- [ ] Agregar rutas de Stock en `index.php`
- [ ] Agregar rutas de Caja en `index.php`
- [ ] Agregar enlace "Stock" en sidebar (Equipos)
- [ ] Agregar enlace "Caja" en sidebar
- [ ] Agregar widget de caja en Dashboard
- [ ] Integrar registro de pago con caja en CuentaCobroController
- [ ] Verificar permisos de escritura en `storage/documentos/`

---

## 📞 SOPORTE

Para más información:
- Ver `README.md` - Documentación general
- Ver `PROYECTO_COMPLETO.md` - Resumen técnico
- Ver `INICIO_RAPIDO.md` - Guía de instalación

---

**Sistema FORALV v1.1**
**Módulos Adicionales**
**Marzo 2026**
