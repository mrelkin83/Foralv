<!-- Listado de Cuentas de Cobro -->

<div class="flex justify-between items-center mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Cuentas de Cobro</h1>
        <p class="text-gray-600 mt-1">Gestión y generación de cuentas de cobro con PDF fusionado</p>
    </div>
    <a href="<?= APP_URL ?>/cuentas-cobro/crear"
       class="hidden md:inline-flex items-center gap-2 bg-primary-500 hover:bg-primary-600 text-white font-bold py-2 px-6 rounded-lg shadow-lg transition">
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

        <!-- Tarjetas de cuentas de cobro (solo móvil) -->
        <div class="md:hidden divide-y divide-gray-100">
            <?php foreach ($cuentas as $cuenta): ?>
                <?php
                $ccEstadoClass = match($cuenta['estado']) {
                    'emitida' => 'bg-yellow-100 text-yellow-800',
                    'pagada' => 'bg-green-100 text-green-800',
                    'borrador' => 'bg-gray-100 text-gray-800',
                    'anulada' => 'bg-red-100 text-red-800',
                    default => 'bg-blue-100 text-blue-800'
                };
                ?>
                <div class="p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-gray-900 truncate"><?= htmlspecialchars($cuenta['numero']) ?></p>
                            <p class="text-sm text-gray-500 truncate"><?= htmlspecialchars($cuenta['cliente_nombre']) ?></p>
                            <p class="text-xs text-gray-400 mt-0.5">
                                Contrato: <?= htmlspecialchars($cuenta['contrato_numero'] ?: 'S/N') ?>
                                &middot; <?= date('d/m/Y', strtotime($cuenta['fecha_emision'])) ?>
                            </p>
                        </div>
                        <div class="flex items-center gap-1 flex-shrink-0">
                            <span class="inline-block px-2.5 py-1 text-xs font-semibold rounded-full <?= $ccEstadoClass ?>">
                                <?= ucfirst($cuenta['estado']) ?>
                            </span>
                            <button type="button" class="fv-kebab" aria-label="Acciones" title="Acciones"
                                    data-id="<?= (int)$cuenta['id'] ?>"
                                    data-numero="<?= htmlspecialchars($cuenta['numero'], ENT_QUOTES) ?>"
                                    data-cliente="<?= htmlspecialchars($cuenta['cliente_nombre'], ENT_QUOTES) ?>"
                                    onclick="abrirSheetCuenta(this)">&#8942;</button>
                        </div>
                    </div>
                    <div class="text-right font-bold text-gray-900 mt-2" style="word-break:break-word;">
                        $ <?= number_format($cuenta['total'], 0, ',', '.') ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="hidden md:block overflow-x-auto">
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
                            <button type="button" class="fv-kebab" aria-label="Acciones" title="Acciones"
                                    data-id="<?= (int)$cuenta['id'] ?>"
                                    data-numero="<?= htmlspecialchars($cuenta['numero'], ENT_QUOTES) ?>"
                                    data-cliente="<?= htmlspecialchars($cuenta['cliente_nombre'], ENT_QUOTES) ?>"
                                    onclick="abrirSheetCuenta(this)">&#8942;</button>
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

<script>
// Sheet de acciones por cuenta de cobro (patrón ⋮)
function abrirSheetCuenta(btn) {
    var d = btn.dataset;
    var base = FORALV_URL + '/cuentas-cobro/' + d.id;
    var items = [
        { label: 'Ver detalle', icon: 'fa-eye', href: base },
        {
            label: 'Generar PDF', icon: 'fa-file-pdf',
            onClick: function () { window.open(base + '/generar', '_blank'); }
        }
    ];
    if (FORALV_ROLE === 'admin') {
        items.push({
            label: 'Eliminar', icon: 'fa-trash-alt', danger: true,
            onClick: function () { confirmarEliminar(base + '/delete', '¿Eliminar cuenta de cobro ' + d.numero + '?'); }
        });
    }
    fvOpenSheet('Cuenta ' + d.numero, d.cliente, items);
}
</script>
