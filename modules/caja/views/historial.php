<div class="container mx-auto px-4 py-6">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold text-gray-900">
            <i class="fas fa-history text-primary-500 mr-2"></i>
            Historial de Caja
        </h1>
        <a href="<?= APP_URL ?>/caja"
           class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg font-semibold transition">
            <i class="fas fa-arrow-left mr-2"></i>
            Volver
        </a>
    </div>

    <!-- Filtros -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <form method="GET" action="<?= APP_URL ?>/caja/historial" class="flex gap-4">
            <div class="flex-1">
                <label class="block text-sm font-medium text-gray-700 mb-2">Desde</label>
                <input type="date" name="fecha_desde"
                       value="<?= $fechaDesde ?? date('Y-m-01') ?>"
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg">
            </div>
            <div class="flex-1">
                <label class="block text-sm font-medium text-gray-700 mb-2">Hasta</label>
                <input type="date" name="fecha_hasta"
                       value="<?= $fechaHasta ?? date('Y-m-d') ?>"
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg">
            </div>
            <div class="flex items-end">
                <button type="submit"
                        class="bg-primary-500 hover:bg-primary-600 text-white px-6 py-2 rounded-lg font-semibold transition">
                    <i class="fas fa-search mr-2"></i>
                    Buscar
                </button>
            </div>
        </form>
    </div>

    <!-- Resumen del periodo -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-green-500">
            <p class="text-sm text-gray-600 mb-1">Total Ingresos</p>
            <p class="text-2xl font-bold text-green-600">
                $<?= number_format($resumen['ingresos'] ?? 0, 0, ',', '.') ?>
            </p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-red-500">
            <p class="text-sm text-gray-600 mb-1">Total Egresos</p>
            <p class="text-2xl font-bold text-red-600">
                $<?= number_format($resumen['egresos'] ?? 0, 0, ',', '.') ?>
            </p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500">
            <p class="text-sm text-gray-600 mb-1">Saldo Neto</p>
            <p class="text-2xl font-bold text-blue-600">
                $<?= number_format(($resumen['ingresos'] ?? 0) - ($resumen['egresos'] ?? 0), 0, ',', '.') ?>
            </p>
        </div>
    </div>

    <!-- Listado de cierres -->
    <div class="bg-white rounded-lg shadow-md p-6">
        <h2 class="text-xl font-bold text-gray-900 mb-4">Cierres de Caja</h2>

        <?php if (empty($cierres)): ?>
            <div class="text-center py-12">
                <i class="fas fa-inbox text-gray-400 text-5xl mb-4"></i>
                <p class="text-gray-500 text-lg">No hay cierres de caja en este periodo</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fecha</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Ingresos</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Egresos</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Saldo</th>
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Movimientos</th>
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($cierres as $cierre): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm text-gray-900">
                                    <?= date('d/m/Y', strtotime($cierre['fecha'])) ?>
                                </td>
                                <td class="px-4 py-3 text-sm text-right text-green-600 font-semibold">
                                    $<?= number_format($cierre['total_ingresos'], 0, ',', '.') ?>
                                </td>
                                <td class="px-4 py-3 text-sm text-right text-red-600 font-semibold">
                                    $<?= number_format($cierre['total_egresos'], 0, ',', '.') ?>
                                </td>
                                <td class="px-4 py-3 text-sm text-right text-blue-600 font-bold">
                                    $<?= number_format($cierre['saldo'], 0, ',', '.') ?>
                                </td>
                                <td class="px-4 py-3 text-sm text-center text-gray-900">
                                    <?= $cierre['cantidad_movimientos'] ?>
                                </td>
                                <td class="px-4 py-3 text-sm text-center">
                                    <a href="<?= APP_URL ?>/caja/<?= $cierre['id'] ?>/pdf"
                                       target="_blank"
                                       class="text-primary-600 hover:text-primary-800 font-semibold">
                                        <i class="fas fa-file-pdf mr-1"></i>
                                        Ver PDF
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
