<?php
$totalIngresos = $resumenPeriodo['total_ingresos'] ?? 0;
$totalEgresos = $resumenPeriodo['total_egresos'] ?? 0;
$saldoNeto = $resumenPeriodo['saldo_neto'] ?? 0;
?>

<div class="container mx-auto px-4 py-6">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">📊 Reportes y Estadísticas</h1>
            <p class="text-gray-600 mt-1">Análisis de ventas, alquileres e ingresos</p>
        </div>
        <a href="<?= APP_URL ?>/reportes/exportar-pdf?fecha_desde=<?= $fechaDesde ?>&fecha_hasta=<?= $fechaHasta ?>"
           class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg font-semibold flex items-center gap-2 transition"
           target="_blank">
            <i class="fas fa-file-pdf"></i>
            Exportar PDF
        </a>
    </div>

    <!-- Filtros de Búsqueda -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <h2 class="text-lg font-bold text-gray-900 mb-4">🔍 Filtros de Búsqueda</h2>

        <form method="GET" action="<?= APP_URL ?>/reportes" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <!-- Tipo de búsqueda -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Tipo</label>
                <select name="tipo" id="tipoBusqueda" onchange="cambiarTipoBusqueda(this.value)"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                    <option value="rango" <?= $tipoBusqueda === 'rango' ? 'selected' : '' ?>>Rango de fechas</option>
                    <option value="hoy" <?= $tipoBusqueda === 'hoy' ? 'selected' : '' ?>>Hoy</option>
                    <option value="mes" <?= $tipoBusqueda === 'mes' ? 'selected' : '' ?>>Por mes</option>
                    <option value="año" <?= $tipoBusqueda === 'año' ? 'selected' : '' ?>>Por año</option>
                </select>
            </div>

            <!-- Campos dinámicos según tipo -->
            <div id="camposRango" style="display: <?= $tipoBusqueda === 'rango' ? 'contents' : 'none' ?>;">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Desde</label>
                    <input type="date" name="fecha_desde" value="<?= $fechaDesde ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Hasta</label>
                    <input type="date" name="fecha_hasta" value="<?= $fechaHasta ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                </div>
            </div>

            <div id="campoMes" style="display: <?= $tipoBusqueda === 'mes' ? 'block' : 'none' ?>;">
                <label class="block text-sm font-medium text-gray-700 mb-2">Mes</label>
                <input type="month" name="mes" value="<?= date('Y-m') ?>"
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
            </div>

            <div id="campoAño" style="display: <?= $tipoBusqueda === 'año' ? 'block' : 'none' ?>;">
                <label class="block text-sm font-medium text-gray-700 mb-2">Año</label>
                <input type="number" name="año" value="<?= date('Y') ?>" min="2020" max="<?= date('Y') + 1 ?>"
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
            </div>

            <!-- Botón buscar -->
            <div class="flex items-end">
                <button type="submit"
                        class="w-full bg-primary-500 hover:bg-primary-600 text-white py-2 px-4 rounded-lg font-semibold transition">
                    <i class="fas fa-search mr-2"></i>Buscar
                </button>
            </div>
        </form>
    </div>

    <!-- Tarjetas de Resumen -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <!-- Ventas de Hoy -->
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg shadow-lg p-6 text-white">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-sm font-semibold opacity-90">💰 VENTAS DE HOY</h3>
                <i class="fas fa-calendar-day text-2xl opacity-50"></i>
            </div>
            <div class="text-3xl font-bold mb-1">
                $<?= number_format($ventasHoy['total_ingresos'], 0, ',', '.') ?>
            </div>
            <div class="text-xs opacity-75">
                <?= $ventasHoy['total_transacciones'] ?> transacciones
            </div>
        </div>

        <!-- Ingresos del Periodo -->
        <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-lg shadow-lg p-6 text-white">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-sm font-semibold opacity-90">📈 INGRESOS PERIODO</h3>
                <i class="fas fa-arrow-up text-2xl opacity-50"></i>
            </div>
            <div class="text-3xl font-bold mb-1">
                $<?= number_format($totalIngresos, 0, ',', '.') ?>
            </div>
            <div class="text-xs opacity-75">
                <?= date('d/m', strtotime($fechaDesde)) ?> - <?= date('d/m', strtotime($fechaHasta)) ?>
            </div>
        </div>

        <!-- Egresos del Periodo -->
        <div class="bg-gradient-to-br from-red-500 to-red-600 rounded-lg shadow-lg p-6 text-white">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-sm font-semibold opacity-90">📉 EGRESOS PERIODO</h3>
                <i class="fas fa-arrow-down text-2xl opacity-50"></i>
            </div>
            <div class="text-3xl font-bold mb-1">
                $<?= number_format($totalEgresos, 0, ',', '.') ?>
            </div>
            <div class="text-xs opacity-75">
                Gastos y salidas
            </div>
        </div>

        <!-- Saldo Neto -->
        <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-lg shadow-lg p-6 text-white">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-sm font-semibold opacity-90">💵 SALDO NETO</h3>
                <i class="fas fa-balance-scale text-2xl opacity-50"></i>
            </div>
            <div class="text-3xl font-bold mb-1">
                $<?= number_format($saldoNeto, 0, ',', '.') ?>
            </div>
            <div class="text-xs opacity-75">
                Ingresos - Egresos
            </div>
        </div>
    </div>

    <!-- Gráfico de Ingresos por Día -->
    <?php if (!empty($ingresosPorDia)): ?>
    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <h2 class="text-xl font-bold text-gray-900 mb-4">📊 Ingresos Diarios</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fecha</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Transacciones</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Gráfico</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php
                    $maxIngreso = max(array_column($ingresosPorDia, 'total'));
                    foreach ($ingresosPorDia as $dia):
                        $porcentaje = $maxIngreso > 0 ? ($dia['total'] / $maxIngreso) * 100 : 0;
                    ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm font-semibold text-gray-900">
                            <?= date('d/m/Y', strtotime($dia['fecha'])) ?>
                            <span class="text-xs text-gray-500 ml-2">
                                <?php 
                                $formatter = new IntlDateFormatter('es_CO', IntlDateFormatter::FULL, IntlDateFormatter::NONE);
                                $formatter->setPattern('EEEE');
                                echo ucfirst($formatter->format(strtotime($dia['fecha'])));
                                ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center text-sm text-gray-600">
                            <?= $dia['cantidad'] ?>
                        </td>
                        <td class="px-4 py-3 text-right text-sm font-bold text-green-600">
                            $<?= number_format($dia['total'], 0, ',', '.') ?>
                        </td>
                        <td class="px-4 py-3">
                            <div class="w-full bg-gray-200 rounded-full h-4">
                                <div class="bg-primary-500 h-4 rounded-full flex items-center justify-end px-2"
                                     style="width: <?= $porcentaje ?>%">
                                    <span class="text-xs text-white font-bold"><?= round($porcentaje) ?>%</span>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <!-- Equipos Más Alquilados -->
        <?php if (!empty($equiposPopulares)): ?>
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">🏆 Equipos Más Alquilados</h2>
            <div class="space-y-3">
                <?php foreach ($equiposPopulares as $index => $equipo): ?>
                    <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                        <div class="flex-shrink-0 w-8 h-8 rounded-full bg-primary-500 text-white flex items-center justify-center font-bold">
                            <?= $index + 1 ?>
                        </div>
                        <div class="flex-1">
                            <div class="font-semibold text-gray-900"><?= htmlspecialchars($equipo['nombre']) ?></div>
                            <div class="text-xs text-gray-600">
                                <?= $equipo['veces_alquilado'] ?> veces • <?= $equipo['unidades_totales'] ?> unidades
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="font-bold text-green-600">
                                $<?= number_format($equipo['ingresos_generados'], 0, ',', '.') ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Clientes Más Activos -->
        <?php if (!empty($clientesActivos)): ?>
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">👥 Clientes Más Activos</h2>
            <div class="space-y-3">
                <?php foreach ($clientesActivos as $index => $cliente): ?>
                    <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                        <div class="flex-shrink-0 w-8 h-8 rounded-full bg-blue-500 text-white flex items-center justify-center font-bold">
                            <?= $index + 1 ?>
                        </div>
                        <div class="flex-1">
                            <div class="font-semibold text-gray-900"><?= htmlspecialchars($cliente['nombre']) ?></div>
                            <div class="text-xs text-gray-600">
                                <?= $cliente['contratos'] ?> contratos • <?= $cliente['cuentas_cobro'] ?> cuentas
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="font-bold text-blue-600">
                                $<?= number_format($cliente['total_facturado'], 0, ',', '.') ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Detalles de Cuentas de Cobro y Contratos -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Cuentas de Cobro del Periodo -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">📄 Cuentas de Cobro (<?= count($cuentasCobro) ?>)</h2>
            <div class="overflow-x-auto max-h-96">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 sticky top-0">
                        <tr>
                            <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Número</th>
                            <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Cliente</th>
                            <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">Valor</th>
                            <th class="px-3 py-2 text-center text-xs font-medium text-gray-500 uppercase">Estado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($cuentasCobro as $cuenta): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-3 py-2 font-semibold"><?= htmlspecialchars($cuenta['numero']) ?></td>
                            <td class="px-3 py-2 text-gray-600"><?= htmlspecialchars($cuenta['cliente_nombre']) ?></td>
                            <td class="px-3 py-2 text-right font-bold text-green-600">
                                $<?= number_format($cuenta['valor_total'], 0, ',', '.') ?>
                            </td>
                            <td class="px-3 py-2 text-center">
                                <span class="px-2 py-1 text-xs font-semibold rounded-full
                                    <?= $cuenta['estado'] === 'pagada' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' ?>">
                                    <?= ucfirst($cuenta['estado']) ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Contratos del Periodo -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">📋 Contratos (<?= count($contratos) ?>)</h2>
            <div class="overflow-x-auto max-h-96">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 sticky top-0">
                        <tr>
                            <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Número</th>
                            <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Cliente</th>
                            <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">Valor</th>
                            <th class="px-3 py-2 text-center text-xs font-medium text-gray-500 uppercase">Estado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($contratos as $contrato): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-3 py-2 font-semibold"><?= htmlspecialchars($contrato['numero']) ?></td>
                            <td class="px-3 py-2 text-gray-600"><?= htmlspecialchars($contrato['cliente_nombre']) ?></td>
                            <td class="px-3 py-2 text-right font-bold text-blue-600">
                                $<?= number_format($contrato['valor_total'], 0, ',', '.') ?>
                            </td>
                            <td class="px-3 py-2 text-center">
                                <span class="px-2 py-1 text-xs font-semibold rounded-full
                                    <?= $contrato['estado'] === 'activo' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' ?>">
                                    <?= ucfirst($contrato['estado']) ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function cambiarTipoBusqueda(tipo) {
    // Ocultar todos
    document.getElementById('camposRango').style.display = 'none';
    document.getElementById('campoMes').style.display = 'none';
    document.getElementById('campoAño').style.display = 'none';

    // Mostrar según tipo
    if (tipo === 'rango') {
        document.getElementById('camposRango').style.display = 'contents';
    } else if (tipo === 'mes') {
        document.getElementById('campoMes').style.display = 'block';
    } else if (tipo === 'año') {
        document.getElementById('campoAño').style.display = 'block';
    }
}
</script>
