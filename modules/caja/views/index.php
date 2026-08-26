<div class="container mx-auto px-4 py-6">
    <!-- Header con acciones -->
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold text-gray-900">
            <i class="fas fa-cash-register text-primary-500 mr-2"></i>
            Caja del Día
        </h1>
        <div class="flex gap-3">
            <a href="<?= APP_URL ?>/caja/historial"
               class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg font-semibold transition">
                <i class="fas fa-history mr-2"></i>
                Historial
            </a>
        </div>
    </div>

    <!-- Resumen del día -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
        <!-- Total Ingresos -->
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-green-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600 mb-1">Total Ingresos</p>
                    <p class="text-2xl font-bold text-green-600">
                        $<?= number_format($totalIngresos ?? 0, 0, ',', '.') ?>
                    </p>
                </div>
                <div class="bg-green-100 rounded-full p-3">
                    <i class="fas fa-arrow-up text-green-600 text-2xl"></i>
                </div>
            </div>
        </div>

        <!-- Total Egresos -->
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-red-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600 mb-1">Total Egresos</p>
                    <p class="text-2xl font-bold text-red-600">
                        $<?= number_format($totalEgresos ?? 0, 0, ',', '.') ?>
                    </p>
                </div>
                <div class="bg-red-100 rounded-full p-3">
                    <i class="fas fa-arrow-down text-red-600 text-2xl"></i>
                </div>
            </div>
        </div>

        <!-- Saldo del Día -->
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600 mb-1">Saldo del Día</p>
                    <p class="text-2xl font-bold text-blue-600">
                        $<?= number_format(($totalIngresos ?? 0) - ($totalEgresos ?? 0), 0, ',', '.') ?>
                    </p>
                </div>
                <div class="bg-blue-100 rounded-full p-3">
                    <i class="fas fa-wallet text-blue-600 text-2xl"></i>
                </div>
            </div>
        </div>

        <!-- Movimientos -->
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-primary-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600 mb-1">Movimientos</p>
                    <p class="text-2xl font-bold text-gray-900">
                        <?= count($movimientos ?? []) ?>
                    </p>
                </div>
                <div class="bg-primary-100 rounded-full p-3">
                    <i class="fas fa-exchange-alt text-primary-600 text-2xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Acciones rápidas -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <!-- Registrar Ingreso -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4 flex items-center gap-2">
                <i class="fas fa-plus-circle text-green-500"></i>
                Registrar Ingreso
            </h2>
            <form method="POST" action="<?= APP_URL ?>/caja/ingreso">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Concepto</label>
                    <input type="text" name="concepto" required
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                           placeholder="Ej: Pago cuenta de cobro #123">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Valor</label>
                    <input type="number" name="valor" required step="1" min="1"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                           placeholder="0">
                </div>
                <button type="submit"
                        class="w-full bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg font-semibold transition">
                    <i class="fas fa-check mr-2"></i>
                    Registrar Ingreso
                </button>
            </form>
        </div>

        <!-- Registrar Egreso -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4 flex items-center gap-2">
                <i class="fas fa-minus-circle text-red-500"></i>
                Registrar Egreso
            </h2>
            <form method="POST" action="<?= APP_URL ?>/caja/egreso">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Concepto</label>
                    <input type="text" name="concepto" required
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500"
                           placeholder="Ej: Compra de combustible">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Valor</label>
                    <input type="number" name="valor" required step="1" min="1"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500"
                           placeholder="0">
                </div>
                <button type="submit"
                        class="w-full bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg font-semibold transition">
                    <i class="fas fa-check mr-2"></i>
                    Registrar Egreso
                </button>
            </form>
        </div>
    </div>

    <!-- Tabla de movimientos del día -->
    <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-bold text-gray-900">Movimientos del Día</h2>
            <span class="text-sm text-gray-600">
                <?= date('d/m/Y') ?>
            </span>
        </div>

        <?php if (empty($movimientos)): ?>
            <div class="text-center py-12">
                <i class="fas fa-inbox text-gray-400 text-5xl mb-4"></i>
                <p class="text-gray-500 text-lg">No hay movimientos registrados hoy</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Hora</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tipo</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Concepto</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Valor</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Usuario</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($movimientos as $mov): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm text-gray-900">
                                    <?= date('H:i', strtotime($mov['created_at'])) ?>
                                </td>
                                <td class="px-4 py-3">
                                    <?php if ($mov['tipo'] === 'ingreso'): ?>
                                        <span class="px-3 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                            <i class="fas fa-arrow-up mr-1"></i>
                                            Ingreso
                                        </span>
                                    <?php else: ?>
                                        <span class="px-3 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                                            <i class="fas fa-arrow-down mr-1"></i>
                                            Egreso
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-900">
                                    <?= htmlspecialchars($mov['concepto']) ?>
                                </td>
                                <td class="px-4 py-3 text-sm text-right">
                                    <span class="font-semibold <?= $mov['tipo'] === 'ingreso' ? 'text-green-600' : 'text-red-600' ?>">
                                        <?= $mov['tipo'] === 'ingreso' ? '+' : '-' ?>$<?= number_format($mov['valor'], 0, ',', '.') ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-600">
                                    <?= htmlspecialchars($mov['usuario_nombre'] ?? 'Sistema') ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Botón cerrar caja -->
    <?php if (!empty($movimientos)): ?>
        <div class="mt-6 flex justify-end">
            <button onclick="cerrarCaja()"
                    class="bg-primary-500 hover:bg-primary-600 text-white px-6 py-3 rounded-lg font-semibold transition">
                <i class="fas fa-lock mr-2"></i>
                Cerrar Caja del Día
            </button>
        </div>
    <?php endif; ?>
</div>

<script>
function cerrarCaja() {
    if (confirm('¿Está seguro de cerrar la caja del día?\n\nEsto generará un reporte y no podrá agregar más movimientos.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '<?= APP_URL ?>/caja/cerrar';

        const cajaIdInput = document.createElement('input');
        cajaIdInput.type = 'hidden';
        cajaIdInput.name = 'caja_id';
        cajaIdInput.value = '<?= (int) $caja['id'] ?>';
        form.appendChild(cajaIdInput);

        const csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = '_csrf_token';
        csrfInput.value = foralvCsrfToken();
        form.appendChild(csrfInput);

        document.body.appendChild(form);
        form.submit();
    }
}
</script>
