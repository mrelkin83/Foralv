<?php
$estadoClass = match($contrato['estado']) {
    'activo' => 'bg-green-100 text-green-800',
    'finalizado' => 'bg-gray-100 text-gray-800',
    'cancelado' => 'bg-red-100 text-red-800',
    default => 'bg-blue-100 text-blue-800'
};
$esIndefinido = ($contrato['tipo_duracion'] ?? 'fijo') === 'indefinido';
$esLiquidado = !empty($contrato['fecha_liquidacion']);
?>

<div class="container mx-auto px-4 py-6">
    <!-- Header con acciones -->
    <div class="flex justify-between items-start mb-6">
        <div>
            <div class="flex items-center gap-3 mb-2">
                <h1 class="text-3xl font-bold text-gray-900"><?= htmlspecialchars($contrato['numero']) ?></h1>
                <span class="px-4 py-2 text-sm font-semibold rounded-full <?= $estadoClass ?>">
                    <?= ucfirst($contrato['estado']) ?>
                </span>
            </div>
            <p class="text-gray-600">
                Contrato creado el <?= date('d/m/Y H:i', strtotime($contrato['created_at'])) ?>
            </p>
        </div>

        <div class="flex gap-2">
            <a href="<?= APP_URL ?>/contratos"
               class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg font-semibold flex items-center gap-2 transition">
                <i class="fas fa-arrow-left"></i>
                Volver
            </a>
            <?php if (Auth::role() === 'admin'): ?>
                <?php if ($contrato['estado'] !== 'finalizado' && $contrato['estado'] !== 'cancelado'): ?>
                    <a href="<?= APP_URL ?>/contratos/<?= $contrato['id'] ?>/editar"
                       class="bg-primary-500 hover:bg-primary-600 text-white px-4 py-2 rounded-lg font-semibold flex items-center gap-2 transition">
                        <i class="fas fa-edit"></i>
                        Editar
                    </a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Columna Principal -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Datos del Cliente -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <i class="fas fa-user text-primary-500"></i>
                    Datos del Cliente
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">Nombre</label>
                        <div class="text-lg font-semibold text-gray-900">
                            <?= htmlspecialchars($contrato['cliente']['nombre']) ?>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">Documento</label>
                        <div class="text-lg font-semibold text-gray-900">
                            <?= htmlspecialchars($contrato['cliente']['tipo_doc'] ?? '') ?>
                            <?= htmlspecialchars($contrato['cliente']['numero_doc'] ?? '') ?>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">Teléfono</label>
                        <div class="text-gray-900">
                            <?= htmlspecialchars($contrato['cliente']['telefono']) ?>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">Email</label>
                        <div class="text-gray-900">
                            <?= htmlspecialchars($contrato['cliente']['email']) ?>
                        </div>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-500 mb-1">Dirección</label>
                        <div class="text-gray-900">
                            <?= htmlspecialchars($contrato['cliente']['direccion']) ?>
                        </div>
                    </div>
                </div>

                <a href="<?= APP_URL ?>/clientes/<?= $contrato['cliente']['id'] ?>"
                   class="inline-flex items-center gap-2 mt-4 text-primary-600 hover:text-primary-800 font-semibold">
                    <i class="fas fa-external-link-alt"></i>
                    Ver perfil completo del cliente
                </a>
            </div>

            <!-- Equipos del Contrato -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <i class="fas fa-boxes text-primary-500"></i>
                    Equipos del Contrato
                </h2>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Equipo</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cant.</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Serial/Código</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Estado</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Valor Unit.</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($contrato['items'] as $item): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3">
                                        <div class="text-sm font-medium text-gray-900">
                                            <?= htmlspecialchars($item['descripcion']) ?>
                                        </div>
                                        <?php if ($item['equipo_id'] && isset($item['equipo']['serial']) && $item['equipo']['serial']): ?>
                                            <div class="text-xs text-gray-500">
                                                Serial: <?= htmlspecialchars($item['equipo']['serial']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-900">
                                        <?= $item['cantidad'] ?>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-900">
                                        <?= htmlspecialchars($item['serial_codigo'] ?: '-') ?>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
                                            <?= htmlspecialchars($item['estado_entrega'] ?: 'Bueno') ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-right text-gray-900">
                                        $<?= number_format($item['valor_unitario'], 0, ',', '.') ?>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-right font-semibold text-gray-900">
                                        $<?= number_format($item['valor_total'], 0, ',', '.') ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="bg-gray-50">
                            <tr>
                                <td colspan="5" class="px-4 py-3 text-right font-bold text-gray-900">
                                    VALOR TOTAL:
                                </td>
                                <td class="px-4 py-3 text-right font-bold text-primary-600 text-lg">
                                    $<?= number_format($contrato['valor_total'], 0, ',', '.') ?>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Observaciones -->
            <?php if (!empty($contrato['observaciones'])): ?>
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <i class="fas fa-comment-alt text-primary-500"></i>
                        Observaciones
                    </h2>
                    <div class="text-gray-700 whitespace-pre-wrap">
                        <?= nl2br(htmlspecialchars($contrato['observaciones'])) ?>
                    </div>
                </div>
            <?php endif; ?>

        </div>

        <!-- Sidebar -->
        <div class="lg:col-span-1 space-y-6">
            <!-- Documentos a Imprimir -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <i class="fas fa-file-pdf text-primary-500"></i>
                    Documentos a Imprimir
                </h3>
                <div class="grid grid-cols-2 gap-2">
                    <form method="POST" action="<?= APP_URL ?>/documentos/generar-contrato" target="_blank">
                        <input type="hidden" name="contrato_id" value="<?= $contrato['id'] ?>">
                        <button type="submit"
                                class="w-full bg-blue-500 hover:bg-blue-600 text-white text-xs font-semibold py-2 px-2 rounded transition flex items-center justify-center gap-1">
                            <i class="fas fa-file-contract"></i>
                            Contrato
                        </button>
                    </form>

                    <form method="POST" action="<?= APP_URL ?>/documentos/generar-acta" target="_blank">
                        <input type="hidden" name="contrato_id" value="<?= $contrato['id'] ?>">
                        <button type="submit"
                                class="w-full bg-green-500 hover:bg-green-600 text-white text-xs font-semibold py-2 px-2 rounded transition flex items-center justify-center gap-1">
                            <i class="fas fa-clipboard-check"></i>
                            Acta
                        </button>
                    </form>

                    <form method="POST" action="<?= APP_URL ?>/documentos/generar-pagare" target="_blank">
                        <input type="hidden" name="contrato_id" value="<?= $contrato['id'] ?>">
                        <button type="submit"
                                class="w-full bg-purple-500 hover:bg-purple-600 text-white text-xs font-semibold py-2 px-2 rounded transition flex items-center justify-center gap-1">
                            <i class="fas fa-money-check-alt"></i>
                            Pagaré
                        </button>
                    </form>

                    <form method="POST" action="<?= APP_URL ?>/documentos/generar-carta" target="_blank">
                        <input type="hidden" name="contrato_id" value="<?= $contrato['id'] ?>">
                        <button type="submit"
                                class="w-full bg-orange-500 hover:bg-orange-600 text-white text-xs font-semibold py-2 px-2 rounded transition flex items-center justify-center gap-1">
                            <i class="fas fa-file-signature"></i>
                            Carta
                        </button>
                    </form>
                </div>
            </div>

            <!-- Resumen del Contrato -->
            <div class="bg-white rounded-lg shadow-md p-6 sticky top-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Resumen</h3>

                <div class="space-y-3">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Fecha de inicio:</span>
                        <span class="font-semibold text-gray-900">
                            <?= date('d/m/Y', strtotime($contrato['fecha_inicio'])) ?>
                        </span>
                    </div>

                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Fecha de fin:</span>
                        <span class="font-semibold text-gray-900">
                            <?php if ($esIndefinido && empty($contrato['fecha_fin'])): ?>
                                <span class="text-yellow-600">Indefinido</span>
                            <?php else: ?>
                                <?= date('d/m/Y', strtotime($contrato['fecha_fin'] ?? '')) ?>
                            <?php endif; ?>
                        </span>
                    </div>

                    <?php if ($esIndefinido): ?>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Tipo:</span>
                        <span class="font-semibold text-yellow-600">
                            <i class="fas fa-infinity"></i> Abierto
                        </span>
                    </div>
                    <?php endif; ?>

                    <?php if ($esLiquidado): ?>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Fecha liquidación:</span>
                        <span class="font-semibold text-green-600">
                            <?= date('d/m/Y', strtotime($contrato['fecha_liquidacion'])) ?>
                        </span>
                    </div>
                    <?php endif; ?>

                    <?php
                    if (!empty($contrato['fecha_fin'])) {
                        $dias = (strtotime($contrato['fecha_fin']) - strtotime($contrato['fecha_inicio'])) / 86400;
                    } elseif ($esLiquidado) {
                        $dias = (strtotime($contrato['fecha_liquidacion']) - strtotime($contrato['fecha_inicio'])) / 86400;
                    }
                    ?>
                    <?php if (isset($dias)): ?>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Duración:</span>
                        <span class="font-semibold text-gray-900">
                            <?= intval($dias) ?> días
                        </span>
                    </div>
                    <?php endif; ?>

                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Total equipos:</span>
                        <span class="font-semibold text-gray-900">
                            <?= count($contrato['items']) ?>
                        </span>
                    </div>

                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Total unidades:</span>
                        <span class="font-semibold text-gray-900">
                            <?= array_sum(array_column($contrato['items'], 'cantidad')) ?>
                        </span>
                    </div>

                    <div class="border-t pt-3 mt-3">
                        <div class="flex justify-between items-center">
                            <span class="text-gray-900 font-bold">Valor Total:</span>
                            <span class="text-2xl font-bold <?= $esIndefinido && !$esLiquidado ? 'text-yellow-600' : 'text-primary-600' ?>">
                                <?php if ($esIndefinido && !$esLiquidado): ?>
                                    Por liquidar
                                <?php else: ?>
                                    $<?= number_format($contrato['valor_total'], 0, ',', '.') ?>
                                <?php endif; ?>
                            </span>
                        </div>
                        <?php if ($esLiquidado && !empty($contrato['valor_liquidado'])): ?>
                        <div class="flex justify-between items-center mt-1">
                            <span class="text-xs text-gray-500">Liquidado:</span>
                            <span class="text-xs font-semibold text-green-600">
                                $<?= number_format($contrato['valor_liquidado'], 0, ',', '.') ?>
                            </span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Acciones -->
                <div class="mt-6 space-y-2">
                    <?php if (Auth::role() === 'admin'): ?>
                        <?php if ($contrato['estado'] === 'activo' && $esIndefinido): ?>
                            <button onclick="liquidarContrato()"
                                    class="w-full bg-yellow-500 hover:bg-yellow-600 text-white py-2 rounded-lg font-semibold transition">
                                <i class="fas fa-calculator"></i>
                                Liquidar Contrato
                            </button>
                        <?php endif; ?>
                        <?php if ($contrato['estado'] !== 'cancelado'): ?>
                            <button onclick="renovarContrato()"
                                    class="w-full bg-blue-500 hover:bg-blue-600 text-white py-2 rounded-lg font-semibold transition">
                                <i class="fas fa-sync-alt"></i>
                                Renovar Contrato
                            </button>
                        <?php endif; ?>
                        <?php if ($contrato['estado'] === 'activo'): ?>
                            <button onclick="cambiarEstado('finalizado')"
                                    class="w-full bg-green-500 hover:bg-green-600 text-white py-2 rounded-lg font-semibold transition">
                                <i class="fas fa-check-circle"></i>
                                Finalizar Contrato
                            </button>
                            <button onclick="cambiarEstado('cancelado')"
                                    class="w-full bg-red-500 hover:bg-red-600 text-white py-2 rounded-lg font-semibold transition">
                                <i class="fas fa-times-circle"></i>
                                Cancelar Contrato
                            </button>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <!-- Metadatos -->
                <div class="mt-6 pt-6 border-t text-xs text-gray-500 space-y-2">
                    <div>
                        <strong>Creado:</strong> <?= date('d/m/Y H:i', strtotime($contrato['created_at'])) ?>
                    </div>
                    <?php if ($contrato['updated_at']): ?>
                        <div>
                            <strong>Modificado:</strong> <?= date('d/m/Y H:i', strtotime($contrato['updated_at'])) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function liquidarContrato() {
    Swal.fire({
        title: 'Liquidar Contrato Indefinido',
        text: 'Ingrese la fecha de devolución de la herramienta y el método de pago.',
        icon: 'info',
        html: `
            <div class="text-left">
                <label class="block text-sm font-medium text-gray-700 mb-1">Fecha de Devolución:</label>
                <input type="date" id="fechaLiquidacion" class="swal2-input" value="<?= date('Y-m-d') ?>">
                <label class="block text-sm font-medium text-gray-700 mb-1 mt-3">Método de Pago:</label>
                <select id="metodoPagoLiquidacion" class="swal2-input">
                    <option value="efectivo">Efectivo</option>
                    <option value="nequi">Nequi</option>
                    <option value="daviplata">Daviplata</option>
                    <option value="transferencia">Transferencia</option>
                    <option value="otro">Otro</option>
                </select>
            </div>
        `,
        showCancelButton: true,
        confirmButtonColor: '#f59e0b',
        cancelButtonColor: '#6b7280',
        confirmButtonText: '<i class="fas fa-calculator"></i> Liquidar',
        cancelButtonText: 'Cancelar',
        preConfirm: () => {
            const fecha = document.getElementById('fechaLiquidacion').value;
            if (!fecha) {
                Swal.showValidationMessage('Debe ingresar la fecha de devolución');
                return false;
            }
            return {
                fecha_liquidacion: fecha,
                metodo_pago: document.getElementById('metodoPagoLiquidacion').value
            };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '<?= APP_URL ?>/contratos/<?= $contrato['id'] ?>/liquidar';

            const inputFecha = document.createElement('input');
            inputFecha.type = 'hidden';
            inputFecha.name = 'fecha_liquidacion';
            inputFecha.value = result.value.fecha_liquidacion;
            form.appendChild(inputFecha);

            const inputPago = document.createElement('input');
            inputPago.type = 'hidden';
            inputPago.name = 'metodo_pago';
            inputPago.value = result.value.metodo_pago;
            form.appendChild(inputPago);

            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_csrf_token';
            csrfInput.value = foralvCsrfToken();
            form.appendChild(csrfInput);

            document.body.appendChild(form);
            form.submit();
        }
    });
}

function renovarContrato() {
    const esIndefinido = <?= $esIndefinido ? 'true' : 'false' ?>;
    Swal.fire({
        title: 'Renovar Contrato',
        text: 'Ingrese las nuevas fechas para la renovación.',
        icon: 'info',
        html: `
            <div class="text-left">
                <label class="block text-sm font-medium text-gray-700 mb-1">Fecha de Inicio:</label>
                <input type="date" id="fechaInicioRenovacion" class="swal2-input" value="<?= date('Y-m-d') ?>">
                <label class="block text-sm font-medium text-gray-700 mb-1 mt-3">Fecha de Fin:</label>
                <input type="date" id="fechaFinRenovacion" class="swal2-input" value="<?= date('Y-m-d', strtotime('+8 days')) ?>">
                <div class="flex items-center gap-2 mt-3">
                    <input type="checkbox" id="indefinidoRenovacion" class="w-4 h-4">
                    <label for="indefinidoRenovacion" class="text-sm text-gray-700">Contrato Indefinido</label>
                </div>
                <div id="diasEstimadosRenovacionContainer" class="hidden mt-3">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Días estimados (para el abono):</label>
                    <input type="number" id="diasEstimadosRenovacion" class="swal2-input" min="1" step="1" value="10">
                </div>
                <label class="block text-sm font-medium text-gray-700 mb-1 mt-3">Método de Pago:</label>
                <select id="metodoPagoRenovacion" class="swal2-input">
                    <option value="efectivo">Efectivo</option>
                    <option value="nequi">Nequi</option>
                    <option value="daviplata">Daviplata</option>
                    <option value="transferencia">Transferencia</option>
                    <option value="otro">Otro</option>
                </select>
            </div>
        `,
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#6b7280',
        confirmButtonText: '<i class="fas fa-sync-alt"></i> Renovar',
        cancelButtonText: 'Cancelar',
        didOpen: () => {
            document.getElementById('indefinidoRenovacion').addEventListener('change', function() {
                document.getElementById('fechaFinRenovacion').disabled = this.checked;
                document.getElementById('diasEstimadosRenovacionContainer').classList.toggle('hidden', !this.checked);
            });
        },
        preConfirm: () => {
            const fechaInicio = document.getElementById('fechaInicioRenovacion').value;
            if (!fechaInicio) {
                Swal.showValidationMessage('Debe ingresar la fecha de inicio');
                return false;
            }
            const indefinido = document.getElementById('indefinidoRenovacion').checked;
            const fechaFin = document.getElementById('fechaFinRenovacion').value;
            if (!indefinido && !fechaFin) {
                Swal.showValidationMessage('Debe ingresar la fecha de fin o marcar Indefinido');
                return false;
            }
            const diasEstimados = document.getElementById('diasEstimadosRenovacion').value;
            if (indefinido && (!diasEstimados || parseInt(diasEstimados, 10) < 1)) {
                Swal.showValidationMessage('Debe ingresar los días estimados para calcular el abono');
                return false;
            }
            return {
                fecha_inicio: fechaInicio,
                fecha_fin: indefinido ? '' : fechaFin,
                tipo_duracion: indefinido ? 'indefinido' : 'fijo',
                dias_estimados: indefinido ? diasEstimados : '',
                metodo_pago: document.getElementById('metodoPagoRenovacion').value
            };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '<?= APP_URL ?>/contratos/<?= $contrato['id'] ?>/renovar';

            Object.entries(result.value).forEach(([key, value]) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = value;
                form.appendChild(input);
            });

            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_csrf_token';
            csrfInput.value = foralvCsrfToken();
            form.appendChild(csrfInput);

            document.body.appendChild(form);
            form.submit();
        }
    });
}

function cambiarEstado(nuevoEstado) {
    const mensajes = {
        'finalizado': '¿Finalizar este contrato?\n\nEsto indica que el contrato ha sido completado satisfactoriamente.',
        'cancelado': '¿Cancelar este contrato?\n\n⚠️ Esta acción no se puede deshacer.'
    };

    // Valores reales del contrato, serializados por PHP una sola vez al renderizar
    // (antes se intentaba leer $contrato[$field] dentro de este forEach, pero $field
    // es una variable de JS, no de PHP: PHP la evaluaba indefinida y siempre
    // generaba cadena vacía, vaciando fecha_inicio/fecha_fin/valor_total/etc. en
    // cada Finalizar o Cancelar).
    const contratoActual = <?= json_encode([
        'cliente_id'    => $contrato['cliente_id'],
        'fecha_inicio'  => $contrato['fecha_inicio'],
        'fecha_fin'     => $contrato['fecha_fin'],
        'valor_total'   => $contrato['valor_total'],
        'tipo_duracion' => $contrato['tipo_duracion'] ?? 'fijo',
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

    if (confirm(mensajes[nuevoEstado])) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '<?= APP_URL ?>/contratos/<?= $contrato['id'] ?>/update';

        const inputEstado = document.createElement('input');
        inputEstado.type = 'hidden';
        inputEstado.name = 'estado';
        inputEstado.value = nuevoEstado;
        form.appendChild(inputEstado);

        // Copiar los demás campos con sus valores reales para no perderlos
        ['cliente_id', 'fecha_inicio', 'fecha_fin', 'valor_total', 'tipo_duracion'].forEach(field => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = field;
            input.value = contratoActual[field] ?? '';
            form.appendChild(input);
        });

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
