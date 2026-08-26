<!-- Dashboard Principal -->

<!-- Grid de métricas -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">

    <!-- Contratos Activos -->
    <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-blue-500">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-600 mb-1">Contratos Activos</p>
                <p class="text-3xl font-bold text-gray-900"><?= $contratosActivos ?></p>
            </div>
            <div class="w-14 h-14 bg-blue-100 rounded-full flex items-center justify-center">
                <i class="fas fa-file-contract text-2xl text-blue-600"></i>
            </div>
        </div>
    </div>

    <!-- Equipos Disponibles -->
    <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-green-500">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-600 mb-1">Equipos Disponibles</p>
                <p class="text-3xl font-bold text-gray-900"><?= $equiposDisponibles ?></p>
                <p class="text-xs text-gray-500 mt-1"><?= $equiposArrendados ?> arrendados</p>
            </div>
            <div class="w-14 h-14 bg-green-100 rounded-full flex items-center justify-center">
                <i class="fas fa-tools text-2xl text-green-600"></i>
            </div>
        </div>
    </div>

    <!-- Cuentas Pendientes -->
    <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-yellow-500">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-600 mb-1">Cuentas Pendientes</p>
                <p class="text-3xl font-bold text-gray-900"><?= $cuentasPendientes ?></p>
            </div>
            <div class="w-14 h-14 bg-yellow-100 rounded-full flex items-center justify-center">
                <i class="fas fa-file-invoice-dollar text-2xl text-yellow-600"></i>
            </div>
        </div>
    </div>

    <!-- Ingresos del Mes -->
    <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-orange-500">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-600 mb-1">Ingresos del Mes</p>
                <p class="text-2xl font-bold text-gray-900">
                    $ <?= number_format($ingresosMes, 0, ',', '.') ?>
                </p>
            </div>
            <div class="w-14 h-14 bg-orange-100 rounded-full flex items-center justify-center">
                <i class="fas fa-dollar-sign text-2xl text-orange-600"></i>
            </div>
        </div>
    </div>

</div>

<!-- Grid de tablas -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">

    <!-- Últimos Contratos -->
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
            <h3 class="text-lg font-bold text-gray-900">
                <i class="fas fa-file-contract mr-2 text-primary-500"></i>
                Últimos Contratos
            </h3>
        </div>
        <div class="p-6">
            <?php if (empty($ultimosContratos)): ?>
                <p class="text-gray-500 text-center py-8">
                    <i class="fas fa-inbox text-4xl mb-3 block text-gray-300"></i>
                    No hay contratos registrados
                </p>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($ultimosContratos as $contrato): ?>
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                            <div class="flex-1">
                                <p class="font-semibold text-gray-900"><?= htmlspecialchars($contrato['numero']) ?></p>
                                <p class="text-sm text-gray-600"><?= htmlspecialchars($contrato['cliente_nombre']) ?></p>
                            </div>
                            <div class="text-right">
                                <span class="inline-block px-3 py-1 text-xs font-semibold rounded-full <?php
                                    echo $contrato['estado'] === 'activo' ? 'bg-green-100 text-green-800' : '';
                                    echo $contrato['estado'] === 'finalizado' ? 'bg-gray-100 text-gray-800' : '';
                                    echo $contrato['estado'] === 'mora' ? 'bg-red-100 text-red-800' : '';
                                ?>">
                                    <?= ucfirst($contrato['estado']) ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <a href="<?= APP_URL ?>/contratos" class="block text-center mt-4 text-primary-500 hover:text-primary-600 font-semibold">
                    Ver todos <i class="fas fa-arrow-right ml-1"></i>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Cuentas de Cobro Recientes -->
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
            <h3 class="text-lg font-bold text-gray-900">
                <i class="fas fa-file-invoice-dollar mr-2 text-primary-500"></i>
                Cuentas de Cobro Recientes
            </h3>
        </div>
        <div class="p-6">
            <?php if (empty($cuentasRecientes)): ?>
                <p class="text-gray-500 text-center py-8">
                    <i class="fas fa-inbox text-4xl mb-3 block text-gray-300"></i>
                    No hay cuentas de cobro registradas
                </p>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($cuentasRecientes as $cuenta): ?>
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                            <div class="flex-1">
                                <p class="font-semibold text-gray-900"><?= htmlspecialchars($cuenta['numero']) ?></p>
                                <p class="text-sm text-gray-600"><?= htmlspecialchars($cuenta['cliente_nombre']) ?></p>
                            </div>
                            <div class="text-right">
                                <p class="font-bold text-gray-900">$ <?= number_format($cuenta['total'], 0, ',', '.') ?></p>
                                <span class="inline-block px-3 py-1 text-xs font-semibold rounded-full <?php
                                    echo $cuenta['estado'] === 'pagada' ? 'bg-green-100 text-green-800' : '';
                                    echo $cuenta['estado'] === 'emitida' ? 'bg-yellow-100 text-yellow-800' : '';
                                    echo $cuenta['estado'] === 'borrador' ? 'bg-gray-100 text-gray-800' : '';
                                ?>">
                                    <?= ucfirst($cuenta['estado']) ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <a href="<?= APP_URL ?>/cuentas-cobro" class="block text-center mt-4 text-primary-500 hover:text-primary-600 font-semibold">
                    Ver todas <i class="fas fa-arrow-right ml-1"></i>
                </a>
            <?php endif; ?>
        </div>
    </div>

</div>

<!-- Alertas: Contratos Vencidos o en Mora -->
<?php if (!empty($contratosAlerta)): ?>
<div class="bg-red-50 border-l-4 border-red-500 rounded-xl shadow-md overflow-hidden">
    <div class="px-6 py-4 border-b border-red-200 bg-red-100">
        <h3 class="text-lg font-bold text-red-900">
            <i class="fas fa-exclamation-triangle mr-2"></i>
            Alertas: Contratos Vencidos o en Mora
        </h3>
    </div>
    <div class="p-6">
        <div class="space-y-3">
            <?php foreach ($contratosAlerta as $contrato): ?>
                <div class="flex items-center justify-between p-4 bg-white rounded-lg border border-red-200">
                    <div class="flex-1">
                        <p class="font-bold text-gray-900"><?= htmlspecialchars($contrato['numero']) ?></p>
                        <p class="text-sm text-gray-600"><?= htmlspecialchars($contrato['cliente_nombre']) ?></p>
                        <?php if ($contrato['fecha_fin']): ?>
                            <p class="text-xs text-red-600 mt-1">
                                <i class="fas fa-calendar-times mr-1"></i>
                                Vence: <?= date('d/m/Y', strtotime($contrato['fecha_fin'])) ?>
                            </p>
                        <?php endif; ?>
                    </div>
                    <div>
                        <a href="<?= APP_URL ?>/contratos/<?= $contrato['id'] ?>"
                           class="inline-block px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-semibold rounded-lg transition">
                            Revisar
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Acciones Rápidas -->
<div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">

    <a href="<?= APP_URL ?>/contratos/crear"
       class="block p-6 bg-gradient-to-br from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 rounded-xl shadow-lg text-white transition transform hover:-translate-y-1">
        <i class="fas fa-plus-circle text-3xl mb-3"></i>
        <h4 class="text-lg font-bold">Nuevo Contrato</h4>
        <p class="text-sm text-blue-100 mt-1">Crear contrato de arrendamiento</p>
    </a>

    <a href="<?= APP_URL ?>/cuentas-cobro/crear"
       class="block p-6 bg-gradient-to-br from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 rounded-xl shadow-lg text-white transition transform hover:-translate-y-1">
        <i class="fas fa-file-invoice text-3xl mb-3"></i>
        <h4 class="text-lg font-bold">Nueva Cuenta de Cobro</h4>
        <p class="text-sm text-orange-100 mt-1">Generar cuenta de cobro</p>
    </a>

    <a href="<?= APP_URL ?>/clientes/crear"
       class="block p-6 bg-gradient-to-br from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 rounded-xl shadow-lg text-white transition transform hover:-translate-y-1">
        <i class="fas fa-user-plus text-3xl mb-3"></i>
        <h4 class="text-lg font-bold">Nuevo Cliente</h4>
        <p class="text-sm text-green-100 mt-1">Registrar nuevo cliente</p>
    </a>
</div>

<?php if (Auth::role() === 'admin'): ?>
<div class="mt-8 bg-white rounded-xl shadow-md p-6 border border-yellow-300">
    <div class="flex items-center justify-between">
        <div>
            <h3 class="text-lg font-bold text-gray-900"><i class="fas fa-sync-alt text-yellow-500 mr-2"></i>Sincronizar Datos</h3>
            <p class="text-sm text-gray-600 mt-1">Repara estados de equipos y auto_increment después de operaciones manuales en la base de datos.</p>
        </div>
        <form method="POST" action="<?= APP_URL ?>/dashboard/sync">
            <button type="submit" class="bg-yellow-500 hover:bg-yellow-600 text-white px-4 py-2 rounded-lg font-semibold text-sm transition">
                <i class="fas fa-sync-alt mr-1"></i> Sincronizar
            </button>
        </form>
    </div>
</div>
<?php endif; ?>
