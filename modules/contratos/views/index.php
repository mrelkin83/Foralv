<?php
// "Por liquidar": contrato indefinido que aún no se liquida (igual que en show.php)
$porLiquidar = static fn(array $c): bool =>
    ($c['tipo_duracion'] ?? 'fijo') === 'indefinido' && empty($c['fecha_liquidacion']);
?>
<div class="container mx-auto px-4 py-6">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Contratos de Arrendamiento</h1>
            <p class="text-gray-600 mt-1">Gestión de contratos de alquiler de equipos</p>
        </div>
        <a href="<?= APP_URL ?>/contratos/crear"
           class="hidden md:flex bg-primary-500 hover:bg-primary-600 text-white px-6 py-3 rounded-lg font-semibold items-center gap-2 transition">
            <i class="fas fa-plus"></i>
            Nuevo Contrato
        </a>
    </div>

    <!-- Filtros -->
    <div class="bg-white rounded-lg shadow-md p-4 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Buscar</label>
                <input type="text" id="searchInput" placeholder="Número, cliente..."
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Estado</label>
                <select id="filterEstado" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">Todos</option>
                    <option value="activo">Activo</option>
                    <option value="finalizado">Finalizado</option>
                    <option value="cancelado">Cancelado</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Pago</label>
                <select id="filterPago" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">Todos</option>
                    <option value="saldo">Con saldo pendiente</option>
                    <option value="pagado">Pagados</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Tarjetas de contratos (solo móvil) -->
    <div class="md:hidden space-y-3">
        <?php if (empty($contratos)): ?>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-8 text-center text-gray-500">
                <i class="fas fa-file-contract text-4xl mb-3 opacity-50"></i>
                <p class="text-lg">No hay contratos registrados</p>
                <a href="<?= APP_URL ?>/contratos/crear" class="text-primary-500 hover:text-primary-600 font-semibold mt-2 inline-block">
                    Crear el primer contrato
                </a>
            </div>
        <?php else: ?>
            <?php foreach ($contratos as $contrato): ?>
                <?php
                $estadoClass = match($contrato['estado']) {
                    'activo' => 'bg-green-100 text-green-800',
                    'finalizado' => 'bg-gray-100 text-gray-800',
                    'cancelado' => 'bg-red-100 text-red-800',
                    default => 'bg-blue-100 text-blue-800'
                };
                ?>
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 contrato-row"
                     data-search="<?= htmlspecialchars(strtolower($contrato['numero'] . ' ' . $contrato['cliente_nombre']), ENT_QUOTES) ?>"
                     data-estado="<?= htmlspecialchars($contrato['estado'], ENT_QUOTES) ?>"
                     data-saldo="<?= $contrato['saldo'] > 0 ? '1' : '0' ?>">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-gray-900 truncate"><?= htmlspecialchars($contrato['numero']) ?></p>
                            <p class="text-sm text-gray-500 truncate"><?= htmlspecialchars($contrato['cliente_nombre']) ?></p>
                        </div>
                        <div class="flex items-center gap-1 flex-shrink-0">
                            <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?= $estadoClass ?>">
                                <?= ucfirst($contrato['estado']) ?>
                            </span>
                            <button type="button" class="fv-kebab" aria-label="Acciones" title="Acciones"
                                    data-id="<?= (int)$contrato['id'] ?>"
                                    data-numero="<?= htmlspecialchars($contrato['numero'], ENT_QUOTES) ?>"
                                    data-cliente="<?= htmlspecialchars($contrato['cliente_nombre'], ENT_QUOTES) ?>"
                                    data-estado="<?= htmlspecialchars($contrato['estado'], ENT_QUOTES) ?>"
                                    data-saldo-valor="<?= (float)$contrato['saldo'] ?>"
                                    onclick="abrirSheetContrato(this)">&#8942;</button>
                        </div>
                    </div>
                    <div class="flex items-end justify-between mt-3 pt-3 border-t border-dashed border-gray-200">
                        <div class="text-xs text-gray-500">
                            <i class="fas fa-calendar-alt mr-1"></i>
                            <?= date('d/m/Y', strtotime($contrato['fecha_inicio'])) ?>
                            &rarr;
                            <?php if (empty($contrato['fecha_fin'])): ?>
                                <span class="text-yellow-600 font-medium"><i class="fas fa-infinity"></i> Indefinido</span>
                            <?php else: ?>
                                <?= date('d/m/Y', strtotime($contrato['fecha_fin'])) ?>
                            <?php endif; ?>
                        </div>
                        <div class="text-sm font-bold text-gray-900 text-right" style="word-break:break-word;">
                            <?php if ($porLiquidar($contrato)): ?>
                                <span class="text-yellow-600">Por liquidar</span>
                            <?php else: ?>
                                $<?= number_format($contrato['valor_total'], 0, ',', '.') ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php [$pagoLbl, $pagoCls] = ContratoModel::badgePago($contrato['estado_pago']); ?>
                    <div class="flex items-center justify-between mt-2">
                        <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?= $pagoCls ?>"><?= $pagoLbl ?></span>
                        <?php if ($contrato['saldo'] > 0): ?>
                            <span class="text-xs font-semibold text-red-600">Saldo: $<?= number_format($contrato['saldo'], 0, ',', '.') ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Tabla de contratos (solo escritorio) -->
    <div class="hidden md:block bg-white rounded-lg shadow-md overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Número
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Cliente
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Fecha Inicio
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Fecha Fin
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Valor Total
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Estado
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Pago / Saldo
                        </th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Acciones
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200" id="contratosTable">
                    <?php if (empty($contratos)): ?>
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-file-contract text-4xl mb-3 opacity-50"></i>
                                <p class="text-lg">No hay contratos registrados</p>
                                <a href="<?= APP_URL ?>/contratos/crear" class="text-primary-500 hover:text-primary-600 font-semibold mt-2 inline-block">
                                    Crear el primer contrato
                                </a>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($contratos as $contrato): ?>
                            <tr class="hover:bg-gray-50 transition contrato-row"
                                data-search="<?= htmlspecialchars(strtolower($contrato['numero'] . ' ' . $contrato['cliente_nombre']), ENT_QUOTES) ?>"
                                data-estado="<?= htmlspecialchars($contrato['estado'], ENT_QUOTES) ?>"
                                data-saldo="<?= $contrato['saldo'] > 0 ? '1' : '0' ?>">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($contrato['numero']) ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900"><?= htmlspecialchars($contrato['cliente_nombre']) ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900"><?= date('d/m/Y', strtotime($contrato['fecha_inicio'])) ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900">
                                        <?php if (empty($contrato['fecha_fin'])): ?>
                                            <span class="text-yellow-600 font-medium"><i class="fas fa-infinity"></i> Indefinido</span>
                                        <?php else: ?>
                                            <?= date('d/m/Y', strtotime($contrato['fecha_fin'])) ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-semibold text-gray-900">
                                        <?php if ($porLiquidar($contrato)): ?>
                                            <span class="text-yellow-600">Por liquidar</span>
                                        <?php else: ?>
                                            $<?= number_format($contrato['valor_total'], 0, ',', '.') ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php
                                    $estadoClass = match($contrato['estado']) {
                                        'activo' => 'bg-green-100 text-green-800',
                                        'finalizado' => 'bg-gray-100 text-gray-800',
                                        'cancelado' => 'bg-red-100 text-red-800',
                                        default => 'bg-blue-100 text-blue-800'
                                    };
                                    ?>
                                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?= $estadoClass ?>">
                                        <?= ucfirst($contrato['estado']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php [$pagoLbl, $pagoCls] = ContratoModel::badgePago($contrato['estado_pago']); ?>
                                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?= $pagoCls ?>"><?= $pagoLbl ?></span>
                                    <?php if ($contrato['saldo'] > 0): ?>
                                        <div class="text-xs font-semibold text-red-600 mt-1">Saldo: $<?= number_format($contrato['saldo'], 0, ',', '.') ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <button type="button" class="fv-kebab" aria-label="Acciones" title="Acciones"
                                            data-id="<?= (int)$contrato['id'] ?>"
                                            data-numero="<?= htmlspecialchars($contrato['numero'], ENT_QUOTES) ?>"
                                            data-cliente="<?= htmlspecialchars($contrato['cliente_nombre'], ENT_QUOTES) ?>"
                                            data-estado="<?= htmlspecialchars($contrato['estado'], ENT_QUOTES) ?>"
                                            data-saldo-valor="<?= (float)$contrato['saldo'] ?>"
                                            onclick="abrirSheetContrato(this)">&#8942;</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// Sheet de acciones por contrato (patrón ⋮): las acciones replican las
// condiciones de rol y estado que antes vivían en los iconos de la fila.
function abrirSheetContrato(btn) {
    var d = btn.dataset;
    var base = FORALV_URL + '/contratos/' + d.id;
    var items = [{ label: 'Ver detalles', icon: 'fa-eye', href: base }];
    var saldo = parseFloat(d.saldoValor) || 0;
    if (saldo > 0 && d.estado !== 'cancelado') {
        items.push({
            label: 'Registrar abono', icon: 'fa-hand-holding-usd',
            onClick: function () { registrarAbonoContrato(d.id, d.numero, saldo); }
        });
    }
    if (FORALV_ROLE === 'admin') {
        if (d.estado !== 'finalizado' && d.estado !== 'cancelado') {
            items.push({ label: 'Editar', icon: 'fa-edit', href: base + '/editar' });
        }
        items.push({
            label: 'Eliminar', icon: 'fa-trash', danger: true,
            onClick: function () { confirmarEliminar(base + '/delete', '¿Eliminar contrato ' + d.numero + '?'); }
        });
    }
    fvOpenSheet('Contrato ' + d.numero, d.cliente, items);
}

// Abono posterior sobre el saldo (POST /contratos/{id}/abono)
function registrarAbonoContrato(id, numero, saldo) {
    Swal.fire({
        title: 'Registrar abono',
        html: `
            <div class="text-left">
                <p class="text-sm text-gray-600 mb-2">Contrato ${numero} &middot; saldo pendiente: <strong>$${saldo.toLocaleString('es-CO')}</strong></p>
                <label class="block text-sm font-medium text-gray-700 mb-1">Valor del abono (COP):</label>
                <input type="number" id="abonoValor" class="swal2-input" min="1" max="${saldo}" step="1" inputmode="numeric" value="${saldo}">
                <label class="block text-sm font-medium text-gray-700 mb-1 mt-3">Método de pago:</label>
                <select id="abonoMetodo" class="swal2-input">
                    <option value="efectivo">Efectivo</option>
                    <option value="nequi">Nequi</option>
                    <option value="daviplata">Daviplata</option>
                    <option value="bre-b">Bre-B</option>
                    <option value="transferencia">Transferencia</option>
                    <option value="cheque">Cheque</option>
                    <option value="otro">Otro</option>
                </select>
            </div>`,
        showCancelButton: true,
        confirmButtonColor: '#16a34a',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Registrar',
        cancelButtonText: 'Cancelar',
        preConfirm: () => {
            const v = parseFloat(document.getElementById('abonoValor').value);
            if (!(v > 0) || v > saldo) {
                Swal.showValidationMessage('El abono debe ser mayor a $0 y no superar el saldo');
                return false;
            }
            return { valor: v, metodo: document.getElementById('abonoMetodo').value };
        }
    }).then((result) => {
        if (!result.isConfirmed) return;
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = FORALV_URL + '/contratos/' + id + '/abono';
        [['valor_abono', result.value.valor], ['metodo_pago', result.value.metodo], ['_csrf_token', foralvCsrfToken()]].forEach(([n, v]) => {
            const i = document.createElement('input');
            i.type = 'hidden'; i.name = n; i.value = v;
            form.appendChild(i);
        });
        document.body.appendChild(form);
        form.submit();
    });
}

// Búsqueda en tiempo real
document.getElementById('searchInput')?.addEventListener('input', filtrarContratos);
document.getElementById('filterEstado')?.addEventListener('change', filtrarContratos);
document.getElementById('filterPago')?.addEventListener('change', filtrarContratos);

function filtrarContratos() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    const estadoFilter = document.getElementById('filterEstado').value.toLowerCase();
    const pagoFilter = document.getElementById('filterPago').value;
    const rows = document.querySelectorAll('.contrato-row');

    rows.forEach(row => {
        const searchData = row.getAttribute('data-search');
        const estado = row.getAttribute('data-estado');

        const matchSearch = searchData.includes(searchTerm);
        const matchEstado = !estadoFilter || estado === estadoFilter;

        const conSaldo = row.getAttribute('data-saldo') === '1';
        const matchPago = !pagoFilter || (pagoFilter === 'saldo' ? conSaldo : !conSaldo);

        row.style.display = (matchSearch && matchEstado && matchPago) ? '' : 'none';
    });
}
</script>
