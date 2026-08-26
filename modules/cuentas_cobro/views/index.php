<!-- Listado de Cuentas de Cobro -->

<div class="flex justify-between items-center mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Cuentas de Cobro</h1>
        <p class="text-gray-600 mt-1">Gestión y generación de cuentas de cobro con PDF fusionado</p>
    </div>
    <a href="<?= APP_URL ?>/cuentas-cobro/crear"
       class="inline-flex items-center gap-2 bg-primary-500 hover:bg-primary-600 text-white font-bold py-2 px-6 rounded-lg shadow-lg transition">
        <i class="fas fa-plus-circle"></i>
        Nueva Cuenta de Cobro
    </a>
</div>

<!-- Tabla de Cuentas -->
<div class="bg-white rounded-xl shadow-md overflow-hidden">
    <?php if (empty($cuentas)): ?>
        <div class="p-12 text-center">
            <i class="fas fa-file-invoice-dollar text-6xl text-gray-300 mb-4"></i>
            <h3 class="text-xl font-semibold text-gray-700 mb-2">No hay cuentas de cobro</h3>
            <p class="text-gray-500 mb-6">Crea la primera cuenta de cobro</p>
            <a href="<?= APP_URL ?>/cuentas-cobro/crear"
               class="inline-flex items-center gap-2 bg-primary-500 hover:bg-primary-600 text-white font-bold py-2 px-6 rounded-lg transition">
                <i class="fas fa-plus-circle"></i>
                Nueva Cuenta de Cobro
            </a>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Número</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Cliente</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Contrato</th>
                        <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Fecha Emisión</th>
                        <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Total</th>
                        <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Estado</th>
                        <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($cuentas as $cuenta): ?>
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-6 py-4">
                            <div class="font-semibold text-gray-900"><?= htmlspecialchars($cuenta['numero']) ?></div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-900">
                            <?= htmlspecialchars($cuenta['cliente_nombre']) ?>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <?= htmlspecialchars($cuenta['contrato_numero'] ?: 'S/N') ?>
                        </td>
                        <td class="px-6 py-4 text-center text-sm text-gray-600">
                            <?= date('d/m/Y', strtotime($cuenta['fecha_emision'])) ?>
                        </td>
                        <td class="px-6 py-4 text-right font-bold text-gray-900">
                            $ <?= number_format($cuenta['total'], 0, ',', '.') ?>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <span class="inline-block px-3 py-1 text-xs font-semibold rounded-full <?php
                                echo $cuenta['estado'] === 'emitida' ? 'bg-yellow-100 text-yellow-800' : '';
                                echo $cuenta['estado'] === 'pagada' ? 'bg-green-100 text-green-800' : '';
                                echo $cuenta['estado'] === 'borrador' ? 'bg-gray-100 text-gray-800' : '';
                                echo $cuenta['estado'] === 'anulada' ? 'bg-red-100 text-red-800' : '';
                            ?>">
                                <?= ucfirst($cuenta['estado']) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <a href="<?= APP_URL ?>/cuentas-cobro/<?= $cuenta['id'] ?>"
                                   class="text-blue-600 hover:text-blue-800 font-semibold"
                                   title="Ver detalle">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="<?= APP_URL ?>/cuentas-cobro/<?= $cuenta['id'] ?>/generar"
                                   target="_blank"
                                   class="text-green-600 hover:text-green-800 font-semibold"
                                   title="Generar PDF">
                                    <i class="fas fa-file-pdf"></i>
                                </a>
                                <?php if (Auth::role() === 'admin'): ?>
                                <button type="button" 
                                        onclick="confirmarEliminar('<?= APP_URL ?>/cuentas-cobro/<?= $cuenta['id'] ?>/delete', '¿Eliminar cuenta de cobro <?= $cuenta['numero'] ?>?')"
                                        class="text-red-600 hover:text-red-800 font-semibold"
                                        title="Eliminar">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="bg-gray-50 px-6 py-4 border-t border-gray-200">
            <p class="text-sm text-gray-600">
                <i class="fas fa-info-circle mr-2"></i>
                Total de cuentas: <strong><?= count($cuentas) ?></strong>
            </p>
        </div>
    <?php endif; ?>
</div>
