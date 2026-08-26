<!-- Detalle del Cliente -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <!-- Información del Cliente -->
    <div class="lg:col-span-1">
        <div class="bg-white rounded-xl shadow-md overflow-hidden">
            <div class="bg-gradient-to-r from-primary-500 to-primary-600 p-6 text-center">
                <div class="w-24 h-24 bg-white rounded-full mx-auto flex items-center justify-center mb-4">
                    <i class="fas fa-user text-5xl text-primary-500"></i>
                </div>
                <h2 class="text-xl font-bold text-white"><?= htmlspecialchars($cliente['nombre']) ?></h2>
                <p class="text-primary-100 mt-1"><?= $cliente['tipo_doc'] ?>: <?= htmlspecialchars($cliente['numero_doc']) ?></p>
            </div>
            <div class="p-6 space-y-3">
                <?php if ($cliente['telefono']): ?>
                <p class="text-sm"><i class="fas fa-phone w-5 text-primary-500"></i> <?= htmlspecialchars($cliente['telefono']) ?></p>
                <?php endif; ?>
                <?php if ($cliente['email']): ?>
                <p class="text-sm"><i class="fas fa-envelope w-5 text-primary-500"></i> <?= htmlspecialchars($cliente['email']) ?></p>
                <?php endif; ?>
                <p class="text-sm"><i class="fas fa-map-marker-alt w-5 text-primary-500"></i> <?= htmlspecialchars($cliente['direccion'] ?? '-') ?></p>
                <p class="text-sm"><i class="fas fa-city w-5 text-primary-500"></i> <?= htmlspecialchars($cliente['ciudad']) ?></p>
            </div>

            <?php if ($cliente['codeudor_nombre']): ?>
            <div class="border-t border-gray-200 p-6 bg-blue-50">
                <h3 class="font-bold text-blue-900 mb-3"><i class="fas fa-user-shield mr-2"></i>Codeudor Solidario</h3>
                <p class="text-sm text-blue-900 font-semibold"><?= htmlspecialchars($cliente['codeudor_nombre']) ?></p>
                <p class="text-sm text-blue-700">CC: <?= htmlspecialchars($cliente['codeudor_doc']) ?></p>
                <?php if ($cliente['codeudor_telefono']): ?>
                <p class="text-sm text-blue-700">Tel: <?= htmlspecialchars($cliente['codeudor_telefono']) ?></p>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if (Auth::role() === 'admin'): ?>
            <div class="p-6 border-t border-gray-200">
                <a href="<?= APP_URL ?>/clientes/<?= $cliente['id'] ?>/editar" class="block w-full text-center bg-primary-500 hover:bg-primary-600 text-white font-bold py-2 rounded-lg transition">
                    <i class="fas fa-edit mr-2"></i>Editar Cliente
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Historial -->
    <div class="lg:col-span-2 space-y-6">

        <!-- Contratos -->
        <div class="bg-white rounded-xl shadow-md overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 bg-gray-50 flex justify-between items-center">
                <h3 class="text-lg font-bold text-gray-900"><i class="fas fa-file-contract mr-2 text-primary-500"></i>Contratos</h3>
                <a href="<?= APP_URL ?>/contratos/crear?cliente_id=<?= $cliente['id'] ?>" class="text-sm bg-primary-500 hover:bg-primary-600 text-white font-semibold px-4 py-2 rounded-lg">
                    <i class="fas fa-plus mr-1"></i>Nuevo Contrato
                </a>
            </div>
            <div class="p-6">
                <?php if (empty($cliente['contratos'])): ?>
                    <p class="text-gray-500 text-center py-4">No hay contratos registrados</p>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($cliente['contratos'] as $contrato): ?>
                        <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                            <div class="flex-1">
                                <p class="font-semibold text-gray-900"><?= htmlspecialchars($contrato['numero']) ?></p>
                                <p class="text-sm text-gray-600">Canon: $<?= number_format($contrato['canon'], 0, ',', '.') ?> / <?= ucfirst($contrato['periodicidad']) ?></p>
                            </div>
                            <div class="text-right">
                                <span class="inline-block px-3 py-1 text-xs font-semibold rounded-full <?php
                                    echo $contrato['estado'] === 'activo' ? 'bg-green-100 text-green-800' : '';
                                    echo $contrato['estado'] === 'finalizado' ? 'bg-gray-100 text-gray-800' : '';
                                    echo $contrato['estado'] === 'mora' ? 'bg-red-100 text-red-800' : '';
                                ?>"><?= ucfirst($contrato['estado']) ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Cuentas de Cobro -->
        <div class="bg-white rounded-xl shadow-md overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                <h3 class="text-lg font-bold text-gray-900"><i class="fas fa-file-invoice-dollar mr-2 text-primary-500"></i>Cuentas de Cobro</h3>
            </div>
            <div class="p-6">
                <?php if (empty($cliente['cuentas_cobro'])): ?>
                    <p class="text-gray-500 text-center py-4">No hay cuentas de cobro</p>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($cliente['cuentas_cobro'] as $cuenta): ?>
                        <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                            <div class="flex-1">
                                <p class="font-semibold text-gray-900"><?= htmlspecialchars($cuenta['numero']) ?></p>
                                <p class="text-sm text-gray-600">Fecha: <?= date('d/m/Y', strtotime($cuenta['fecha_emision'])) ?></p>
                            </div>
                            <div class="text-right">
                                <p class="font-bold text-gray-900">$<?= number_format($cuenta['total'], 0, ',', '.') ?></p>
                                <span class="inline-block px-3 py-1 text-xs font-semibold rounded-full <?php
                                    echo $cuenta['estado'] === 'pagada' ? 'bg-green-100 text-green-800' : '';
                                    echo $cuenta['estado'] === 'emitida' ? 'bg-yellow-100 text-yellow-800' : '';
                                ?>"><?= ucfirst($cuenta['estado']) ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>
