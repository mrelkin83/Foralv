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

            <!-- Estado de pago -->
            <?php
            [$pagoLbl, $pagoCls] = ContratoModel::badgePago($estadoPago);
            $modalidadLbl = ['completo' => 'Pago completo', 'abono' => 'Abono parcial', 'sin_anticipo' => 'Sin anticipo (crédito)'][$contrato['modalidad_pago'] ?? 'completo'] ?? 'Pago completo';
            $valorEsEstimado = $esIndefinido && !$esLiquidado;
            ?>
            <div class="bg-white rounded-lg shadow-md p-6" id="estadoPago">
                <div class="flex items-start justify-between gap-2 mb-4">
                    <h2 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-wallet text-primary-500"></i>
                        Estado de pago
                    </h2>
                    <span class="px-3 py-1 text-sm font-semibold rounded-full <?= $pagoCls ?>"><?= $pagoLbl ?></span>
                </div>

                <div class="text-sm text-gray-600 mb-4">
                    Forma de pago pactada: <strong class="text-gray-900"><?= $modalidadLbl ?></strong>
                    <?php if (!empty($contrato['autorizado_por']) && ($contrato['modalidad_pago'] ?? 'completo') !== 'completo'): ?>
                        <br><span class="text-xs">Autorizado por <?= htmlspecialchars($autorizadoPor ?? 'usuario eliminado') ?>
                        <?php if (!empty($contrato['fecha_autorizacion'])): ?>el <?= date('d/m/Y H:i', strtotime($contrato['fecha_autorizacion'])) ?><?php endif; ?></span>
                    <?php endif; ?>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
                    <div class="bg-gray-50 rounded-lg p-3">
                        <div class="text-xs text-gray-500"><?= $esLiquidado ? 'Valor liquidado' : ($valorEsEstimado ? 'Valor a cobrar (estimado)' : 'Valor a cobrar') ?></div>
                        <div class="text-lg font-bold text-gray-900">$<?= number_format($valorACobrar, 0, ',', '.') ?></div>
                    </div>
                    <div class="bg-gray-50 rounded-lg p-3">
                        <div class="text-xs text-gray-500">Total pagado</div>
                        <div class="text-lg font-bold text-green-600">$<?= number_format($pagado, 0, ',', '.') ?></div>
                    </div>
                    <div class="rounded-lg p-3 <?= $saldo > 0 ? 'bg-red-50 border border-red-200' : 'bg-gray-50' ?>">
                        <div class="text-xs text-gray-500">Saldo pendiente</div>
                        <div class="text-xl font-bold <?= $saldo > 0 ? 'text-red-600' : 'text-gray-900' ?>">$<?= number_format($saldo, 0, ',', '.') ?></div>
                    </div>
                </div>
                <?php if ($pagado > $valorACobrar && $esLiquidado): ?>
                    <p class="text-xs text-blue-700 mb-3"><i class="fas fa-info-circle"></i> Saldo a favor del cliente: $<?= number_format($pagado - $valorACobrar, 0, ',', '.') ?></p>
                <?php endif; ?>

                <?php if ($saldo > 0 && $contrato['estado'] !== 'cancelado'): ?>
                    <button type="button" onclick="registrarAbono()"
                            class="w-full sm:w-auto bg-green-600 hover:bg-green-700 text-white px-5 py-3 rounded-lg font-semibold transition mb-4">
                        <i class="fas fa-hand-holding-usd"></i>
                        Registrar abono
                    </button>
                <?php endif; ?>

                <h3 class="text-sm font-semibold text-gray-700 mb-2">Pagos registrados</h3>
                <?php if (empty($pagos)): ?>
                    <p class="text-sm text-gray-500">Aún no hay pagos registrados para este contrato.</p>
                <?php else: ?>
                    <div class="divide-y divide-gray-100 border border-gray-100 rounded-lg">
                        <?php foreach ($pagos as $pg): ?>
                            <div class="p-3 flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="text-sm text-gray-900" style="word-break:break-word;"><?= htmlspecialchars($pg['concepto']) ?></div>
                                    <div class="text-xs text-gray-500">
                                        <?= date('d/m/Y H:i', strtotime($pg['created_at'])) ?> &middot;
                                        <?= htmlspecialchars(ucfirst($pg['metodo_pago'] ?? '')) ?>
                                        <?php if (!empty($pg['usuario_nombre'])): ?>&middot; <?= htmlspecialchars($pg['usuario_nombre']) ?><?php endif; ?>
                                    </div>
                                </div>
                                <div class="text-sm font-bold whitespace-nowrap <?= $pg['tipo'] === 'ingreso' ? 'text-green-600' : 'text-red-600' ?>">
                                    <?= $pg['tipo'] === 'ingreso' ? '+' : '-' ?>$<?= number_format((float) $pg['valor'], 0, ',', '.') ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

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
            <!-- Firma electrónica -->
            <?php
            $firma = $firma ?? null;
            $firmaEstado = 'sin_enviar';
            if ($firma) {
                $firmaEstado = $firma['estado'];
                if ($firmaEstado === 'pendiente' && strtotime($firma['expira_en']) < time()) {
                    $firmaEstado = 'vencido';
                }
            }
            $firmaBadge = match ($firmaEstado) {
                'pendiente' => ['bg-yellow-100 text-yellow-800', 'Pendiente (vence ' . date('d/m/Y H:i', strtotime($firma['expira_en'] ?? 'now')) . ')'],
                'firmado' => ['bg-green-100 text-green-800', empty($firma['huella_path'])
                    ? 'Firmado (' . date('d/m/Y', strtotime($firma['firmado_en'] ?? 'now')) . ') – huella pendiente'
                    : 'Completo (firma y huella)'],
                'vencido' => ['bg-red-100 text-red-800', 'Vencido'],
                'anulado' => ['bg-gray-200 text-gray-700', 'Anulado'],
                default => ['bg-gray-100 text-gray-700', 'Sin enviar'],
            };
            ?>
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-3 flex items-center gap-2">
                    <i class="fas fa-signature text-primary-500"></i>
                    Firma electrónica
                </h3>

                <span class="inline-block px-3 py-1 text-xs font-semibold rounded-full mb-4 <?= $firmaBadge[0] ?>">
                    <?= htmlspecialchars($firmaBadge[1]) ?>
                </span>

                <?php if ($firmaEstado === 'firmado'): ?>
                    <div class="space-y-3">
                        <div class="border border-gray-200 rounded-lg bg-white p-2 flex items-center justify-center">
                            <img src="<?= APP_URL ?>/firmas/<?= (int) $firma['id'] ?>/imagen/firma"
                                 alt="Firma del cliente" class="max-h-24 w-auto">
                        </div>
                        <dl class="text-sm space-y-1">
                            <div class="flex justify-between gap-3">
                                <dt class="text-gray-600">Fecha:</dt>
                                <dd class="font-semibold text-gray-900"><?= date('d/m/Y H:i', strtotime($firma['firmado_en'])) ?></dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-gray-600">IP:</dt>
                                <dd class="font-semibold text-gray-900"><?= htmlspecialchars($firma['ip'] ?? '-') ?></dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-gray-600">Cédula verificada:</dt>
                                <dd class="font-semibold text-gray-900"><?= htmlspecialchars($firma['doc_verificado'] ?? '-') ?></dd>
                            </div>
                        </dl>

                        <?php if (empty($firma['huella_path'])): ?>
                            <a href="<?= APP_URL ?>/contratos/<?= (int) $contrato['id'] ?>/huella"
                               class="w-full min-h-[44px] bg-primary-500 hover:bg-primary-600 text-white font-semibold py-2 px-3 rounded-lg transition flex items-center justify-center gap-2">
                                <i class="fas fa-fingerprint"></i>
                                Registrar huella
                            </a>
                        <?php else: ?>
                            <div class="border border-gray-200 rounded-lg bg-white p-2 flex items-center justify-center">
                                <img src="<?= APP_URL ?>/firmas/<?= (int) $firma['id'] ?>/imagen/huella"
                                     alt="Huella del cliente" class="max-h-28 w-auto">
                            </div>

                            <?php if (!empty($firma['copia_token_hash']) && !empty($firma['copia_expira_en'])): ?>
                                <p class="text-xs text-gray-600">
                                    <i class="fas fa-paper-plane text-green-600"></i>
                                    Copia enviada &middot; <?= strtotime($firma['copia_expira_en']) < time() ? 'venció' : 'vence' ?> <?= date('d/m/Y', strtotime($firma['copia_expira_en'])) ?>
                                </p>
                            <?php endif; ?>

                            <?php if (($firma['copia_modo'] ?? null) === 'basico'): ?>
                                <div class="bg-yellow-50 border border-yellow-300 text-yellow-800 rounded-lg p-2 text-xs flex gap-2">
                                    <i class="fas fa-triangle-exclamation mt-0.5"></i>
                                    <span>PDF en formato básico (servicio de conversión no disponible)</span>
                                </div>
                                <form method="POST" action="<?= APP_URL ?>/contratos/<?= (int) $contrato['id'] ?>/firma/regenerar">
                                    <?= Csrf::field() ?>
                                    <button type="submit"
                                            class="w-full min-h-[44px] bg-yellow-500 hover:bg-yellow-600 text-white font-semibold py-2 px-3 rounded-lg transition flex items-center justify-center gap-2">
                                        <i class="fas fa-rotate"></i>
                                        Regenerar PDF
                                    </button>
                                </form>
                            <?php endif; ?>

                            <button type="button" onclick="enviarCopia()"
                                    class="w-full min-h-[44px] bg-green-500 hover:bg-green-600 text-white font-semibold py-2 px-3 rounded-lg transition flex items-center justify-center gap-2">
                                <i class="fa-brands fa-whatsapp text-lg"></i>
                                Enviar copia por WhatsApp
                            </button>
                            <a href="<?= APP_URL ?>/firmas/<?= (int) $firma['id'] ?>/pdf" target="_blank" rel="noopener"
                               class="w-full min-h-[44px] bg-blue-500 hover:bg-blue-600 text-white font-semibold py-2 px-3 rounded-lg transition flex items-center justify-center gap-2">
                                <i class="fas fa-file-pdf"></i>
                                Ver PDF firmado
                            </a>
                            <?php if (Auth::isAdmin()): ?>
                                <a href="<?= APP_URL ?>/contratos/<?= (int) $contrato['id'] ?>/huella"
                                   class="block text-center text-sm text-gray-500 hover:text-gray-800 underline">
                                    Reemplazar huella
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if (Auth::isAdmin()): ?>
                            <button type="button" onclick="reemplazarFirma()"
                                    class="block w-full text-center text-sm text-red-500 hover:text-red-700 underline">
                                Enviar nueva firma (reemplaza la actual)
                            </button>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="space-y-2">
                        <button type="button" onclick="crearFirma('whatsapp')"
                                class="w-full min-h-[44px] bg-green-500 hover:bg-green-600 text-white font-semibold py-2 px-3 rounded-lg transition flex items-center justify-center gap-2">
                            <i class="fa-brands fa-whatsapp text-lg"></i>
                            <?= $firmaEstado === 'sin_enviar' ? 'Enviar por WhatsApp' : 'Reenviar por WhatsApp' ?>
                        </button>
                        <button type="button" onclick="crearFirma('mostrador')"
                                class="w-full min-h-[44px] bg-blue-500 hover:bg-blue-600 text-white font-semibold py-2 px-3 rounded-lg transition flex items-center justify-center gap-2">
                            <i class="fas fa-pen-nib"></i>
                            Firmar en mostrador
                        </button>
                        <?php if ($firmaEstado === 'pendiente'): ?>
                            <button type="button" onclick="anularFirma()"
                                    class="w-full min-h-[44px] bg-white border border-red-300 text-red-600 hover:bg-red-50 font-semibold py-2 px-3 rounded-lg transition flex items-center justify-center gap-2">
                                <i class="fas fa-ban"></i>
                                Anular
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Documentos a Imprimir -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <i class="fas fa-file-pdf text-primary-500"></i>
                    Documentos a Imprimir
                </h3>
                <?php if (!empty($docsFirmados)): ?>
                    <p class="text-xs text-green-700 mb-3 flex items-center gap-1">
                        <i class="fas fa-signature"></i>
                        Se descargarán con firma y huella
                    </p>
                <?php endif; ?>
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
// ── Firma electrónica ──
const FIRMA_URL_CREAR = '<?= APP_URL ?>/contratos/<?= (int) $contrato['id'] ?>/firma/crear';
const FIRMA_URL_COPIA = '<?= APP_URL ?>/contratos/<?= (int) $contrato['id'] ?>/firma/copia';
const FIRMA_URL_ANULAR = '<?= APP_URL ?>/contratos/<?= (int) $contrato['id'] ?>/firma/anular';
const FIRMA_CSRF = <?= json_encode(Csrf::token()) ?>;
const FIRMA_CSRF_CAMPO = <?= json_encode(Csrf::FIELD_NAME) ?>;

async function crearFirma(canal, reemplazar = false) {
    // La ventana se abre ANTES del fetch (dentro del gesto del usuario) para evitar el bloqueo de popups
    const ventana = window.open('', '_blank');
    if (ventana) ventana.opener = null;

    try {
        const datos = new FormData();
        datos.append('canal', canal);
        if (reemplazar) datos.append('reemplazar', '1');

        const resp = await fetch(FIRMA_URL_CREAR, {
            method: 'POST',
            headers: { 'X-CSRF-Token': FIRMA_CSRF, 'Accept': 'application/json' },
            body: datos
        });
        // Se parsea desde el primer "{" por si PHP antepone avisos (display_errors en desarrollo)
        const texto = await resp.text();
        const inicio = texto.indexOf('{');
        const r = JSON.parse(inicio >= 0 ? texto.slice(inicio) : '{}');
        if (!resp.ok || !r.ok) throw new Error(r.message || 'No se pudo crear la solicitud de firma');

        if (canal === 'mostrador') {
            if (ventana) ventana.location = r.url_firma; else window.open(r.url_firma, '_blank');
            location.reload();
            return;
        }

        if (ventana) ventana.location = r.whatsapp_url; else window.open(r.whatsapp_url, '_blank');

        Swal.fire({
            icon: 'success',
            title: 'Enlace de firma creado',
            html: '<p class="mb-3 text-sm text-gray-600">Se abrió WhatsApp con el mensaje. El enlace vence en 72 horas.</p>' +
                  '<input id="firmaUrlCopiable" class="swal2-input" readonly style="font-size:.8rem">',
            didOpen: () => { document.getElementById('firmaUrlCopiable').value = r.url_firma; },
            showDenyButton: true,
            denyButtonText: '<i class="fas fa-copy"></i> Copiar enlace',
            denyButtonColor: '#3b82f6',
            confirmButtonText: 'Listo',
            confirmButtonColor: '#16a34a',
            preDeny: () => {
                const campo = document.getElementById('firmaUrlCopiable');
                campo.select();
                (navigator.clipboard ? navigator.clipboard.writeText(r.url_firma) : Promise.reject())
                    .catch(() => document.execCommand('copy'));
                Swal.showValidationMessage('Enlace copiado');
                return false;
            }
        }).then(() => location.reload());
    } catch (e) {
        if (ventana) ventana.close();
        Swal.fire({ icon: 'error', title: 'Error', text: e.message, confirmButtonColor: '#d33' });
    }
}

async function enviarCopia() {
    // Ventana abierta antes del fetch para evitar el bloqueo de popups
    const ventana = window.open('', '_blank');
    if (ventana) ventana.opener = null;

    try {
        const resp = await fetch(FIRMA_URL_COPIA, {
            method: 'POST',
            headers: { 'X-CSRF-Token': FIRMA_CSRF, 'Accept': 'application/json' }
        });
        const texto = await resp.text();
        const inicio = texto.indexOf('{');
        const r = JSON.parse(inicio >= 0 ? texto.slice(inicio) : '{}');
        if (!resp.ok || !r.ok) throw new Error(r.message || 'No se pudo crear el enlace de la copia');

        if (ventana) ventana.location = r.whatsapp_url; else window.open(r.whatsapp_url, '_blank');

        Swal.fire({
            icon: 'success',
            title: 'Enlace de la copia creado',
            html: '<p class="mb-3 text-sm text-gray-600">Se abrió WhatsApp con el mensaje. El enlace estará disponible 30 días.</p>' +
                  '<input id="copiaUrlCopiable" class="swal2-input" readonly style="font-size:.8rem">',
            didOpen: () => { document.getElementById('copiaUrlCopiable').value = r.url_copia; },
            showDenyButton: true,
            denyButtonText: '<i class="fas fa-copy"></i> Copiar enlace',
            denyButtonColor: '#3b82f6',
            confirmButtonText: 'Listo',
            confirmButtonColor: '#16a34a',
            preDeny: () => {
                document.getElementById('copiaUrlCopiable').select();
                (navigator.clipboard ? navigator.clipboard.writeText(r.url_copia) : Promise.reject())
                    .catch(() => document.execCommand('copy'));
                Swal.showValidationMessage('Enlace copiado');
                return false;
            }
        }).then(() => location.reload());
    } catch (e) {
        if (ventana) ventana.close();
        Swal.fire({ icon: 'error', title: 'Error', text: e.message, confirmButtonColor: '#d33' });
    }
}

function reemplazarFirma() {
    Swal.fire({
        icon: 'warning',
        title: 'Ya existe un contrato firmado',
        text: '¿Reemplazar? La firma actual quedará anulada y el cliente deberá firmar de nuevo.',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Sí, reemplazar',
        cancelButtonText: 'Cancelar'
    }).then((res) => { if (res.isConfirmed) crearFirma('whatsapp', true); });
}

function anularFirma() {
    Swal.fire({
        icon: 'warning',
        title: 'Anular solicitud de firma',
        text: 'El enlace enviado al cliente dejará de funcionar.',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Sí, anular',
        cancelButtonText: 'Cancelar'
    }).then((res) => {
        if (!res.isConfirmed) return;
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = FIRMA_URL_ANULAR;
        const csrf = document.createElement('input');
        csrf.type = 'hidden';
        csrf.name = FIRMA_CSRF_CAMPO;
        csrf.value = FIRMA_CSRF;
        form.appendChild(csrf);
        document.body.appendChild(form);
        form.submit();
    });
}
</script>

<script>
const LIQ_TARIFA_DIARIA = <?= json_encode(array_reduce($contrato['items'], fn($c, $i) => $c + (float) $i['cantidad'] * (float) $i['valor_unitario'], 0.0)) ?>;
const LIQ_FECHA_INICIO = <?= json_encode($contrato['fecha_inicio']) ?>;
const LIQ_PAGADO = <?= json_encode((float) $pagado) ?>;
const CONTRATO_ID = <?= (int) $contrato['id'] ?>;
const METODOS_PAGO_OPTS = `
    <option value="efectivo">Efectivo</option>
    <option value="nequi">Nequi</option>
    <option value="daviplata">Daviplata</option>
    <option value="bre-b">Bre-B</option>
    <option value="transferencia">Transferencia</option>
    <option value="cheque">Cheque</option>
    <option value="otro">Otro</option>`;

function fmtCOP(n) { return '$' + Math.round(n).toLocaleString('es-CO'); }

// Envía un POST con campos ocultos + token CSRF
function postForm(action, campos) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = action;
    Object.entries(Object.assign({ _csrf_token: foralvCsrfToken() }, campos)).forEach(([n, v]) => {
        const i = document.createElement('input');
        i.type = 'hidden'; i.name = n; i.value = v;
        form.appendChild(i);
    });
    document.body.appendChild(form);
    form.submit();
}

// Mismo cálculo que ContratoController::liquidar() (días reales, mínimo 1)
function calcLiquidacion(fecha) {
    const ms = Date.parse(fecha + 'T00:00:00Z') - Date.parse(LIQ_FECHA_INICIO + 'T00:00:00Z');
    const dias = Math.max(1, Math.ceil(ms / 86400000) + 1);
    const valor = LIQ_TARIFA_DIARIA * dias;
    return { dias, valor, saldo: valor - LIQ_PAGADO };
}

function liquidarContrato() {
    Swal.fire({
        title: 'Liquidar Contrato Indefinido',
        icon: 'info',
        html: `
            <div class="text-left">
                <label class="block text-sm font-medium text-gray-700 mb-1">Fecha de Devolución:</label>
                <input type="date" id="fechaLiquidacion" class="swal2-input" value="<?= date('Y-m-d') ?>">
                <div class="bg-gray-50 rounded-lg p-3 mt-3 text-sm space-y-1" id="liqResumen"></div>
                <div id="liqPagoWrap">
                    <label class="block text-sm font-medium text-gray-700 mb-1 mt-3">Valor que paga ahora (COP):</label>
                    <input type="number" id="liqValorPago" class="swal2-input" min="0" step="1" inputmode="numeric">
                    <label class="block text-sm font-medium text-gray-700 mb-1 mt-3">Método de Pago:</label>
                    <select id="metodoPagoLiquidacion" class="swal2-input">${METODOS_PAGO_OPTS}</select>
                </div>
            </div>
        `,
        showCancelButton: true,
        confirmButtonColor: '#f59e0b',
        cancelButtonColor: '#6b7280',
        confirmButtonText: '<i class="fas fa-calculator"></i> Liquidar',
        cancelButtonText: 'Cancelar',
        didOpen: () => {
            const fechaEl = document.getElementById('fechaLiquidacion');
            const pagoEl = document.getElementById('liqValorPago');
            const render = (resetPago) => {
                const r = fechaEl.value ? calcLiquidacion(fechaEl.value) : null;
                if (!r) { document.getElementById('liqResumen').textContent = ''; return; }
                let html = `<div class="flex justify-between"><span>Valor liquidado (${r.dias} días):</span><strong>${fmtCOP(r.valor)}</strong></div>
                            <div class="flex justify-between"><span>Pagado:</span><strong class="text-green-600">${fmtCOP(LIQ_PAGADO)}</strong></div>`;
                if (r.saldo > 0) {
                    html += `<div class="flex justify-between"><span>Saldo:</span><strong class="text-red-600">${fmtCOP(r.saldo)}</strong></div>`;
                } else if (r.saldo < 0) {
                    html += `<div class="flex justify-between"><span>Saldo a favor (se reembolsa):</span><strong class="text-blue-600">${fmtCOP(-r.saldo)}</strong></div>`;
                } else {
                    html += `<div class="flex justify-between"><span>Saldo:</span><strong>$0</strong></div>`;
                }
                document.getElementById('liqResumen').innerHTML = html;
                // Con saldo: se puede pagar 0 o parcial. Sin saldo no hay campo de pago.
                document.getElementById('liqPagoWrap').style.display = r.saldo > 0 ? '' : 'none';
                pagoEl.max = Math.max(r.saldo, 0);
                if (resetPago) pagoEl.value = Math.max(Math.round(r.saldo), 0);
            };
            fechaEl.addEventListener('change', () => render(true));
            render(true);
        },
        preConfirm: () => {
            const fecha = document.getElementById('fechaLiquidacion').value;
            if (!fecha) {
                Swal.showValidationMessage('Debe ingresar la fecha de devolución');
                return false;
            }
            const r = calcLiquidacion(fecha);
            let pago = 0;
            if (r.saldo > 0) {
                pago = parseFloat(document.getElementById('liqValorPago').value);
                if (isNaN(pago) || pago < 0 || pago > Math.round(r.saldo)) {
                    Swal.showValidationMessage('El valor a pagar debe estar entre $0 y ' + fmtCOP(r.saldo));
                    return false;
                }
            }
            return {
                fecha_liquidacion: fecha,
                valor_pago: pago,
                metodo_pago: document.getElementById('metodoPagoLiquidacion').value
            };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            postForm('<?= APP_URL ?>/contratos/<?= $contrato['id'] ?>/liquidar', result.value);
        }
    });
}

// Abono posterior sobre el saldo pendiente
function registrarAbono() {
    const saldo = <?= json_encode((float) $saldo) ?>;
    Swal.fire({
        title: 'Registrar abono',
        html: `
            <div class="text-left">
                <p class="text-sm text-gray-600 mb-2">Saldo pendiente: <strong>${fmtCOP(saldo)}</strong></p>
                <label class="block text-sm font-medium text-gray-700 mb-1">Valor del abono (COP):</label>
                <input type="number" id="abonoValor" class="swal2-input" min="1" max="${saldo}" step="1" inputmode="numeric" value="${Math.round(saldo)}">
                <label class="block text-sm font-medium text-gray-700 mb-1 mt-3">Método de pago:</label>
                <select id="abonoMetodo" class="swal2-input">${METODOS_PAGO_OPTS}</select>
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
            return { valor_abono: v, metodo_pago: document.getElementById('abonoMetodo').value };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            postForm('<?= APP_URL ?>/contratos/' + CONTRATO_ID + '/abono', result.value);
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
        'observaciones' => $contrato['observaciones'] ?? '',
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
        ['cliente_id', 'fecha_inicio', 'fecha_fin', 'valor_total', 'tipo_duracion', 'observaciones'].forEach(field => {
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
