<!-- Control de Stock y Disponibilidad -->

<!-- Equipos en Alerta -->
<?php if (!empty($enAlerta)): ?>
<div class="bg-red-50 border-l-4 border-red-500 rounded-xl shadow-md overflow-hidden mb-6">
    <div class="px-6 py-4 border-b border-red-200 bg-red-100">
        <h3 class="text-lg font-bold text-red-900">
            <i class="fas fa-exclamation-triangle mr-2"></i>
            Equipos en Alerta (Disponibilidad ≤ 20%)
        </h3>
    </div>
    <div class="p-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php foreach ($enAlerta as $equipo): ?>
                <div class="bg-white p-4 rounded-lg border-2 border-red-300">
                    <h4 class="font-bold text-gray-900 mb-2"><?= htmlspecialchars($equipo['nombre']) ?></h4>
                    <div class="space-y-1 text-sm">
                        <p><span class="font-semibold">Stock total:</span> <?= $equipo['stock_total'] ?> unidades</p>
                        <p><span class="font-semibold">En uso:</span> <?= $equipo['en_uso'] ?> unidades</p>
                        <p class="text-red-600 font-bold">
                            <span class="font-semibold">Disponibles:</span> <?= $equipo['disponible'] ?> (<?= round($equipo['porcentaje_disponible'], 1) ?>%)
                        </p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Tabla de Disponibilidad General -->
<div class="bg-white rounded-xl shadow-md overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
        <h3 class="text-lg font-bold text-gray-900">
            <i class="fas fa-boxes mr-2 text-primary-500"></i>
            Disponibilidad de Stock en Tiempo Real
        </h3>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Equipo</th>
                    <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Stock Total</th>
                    <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">En Uso</th>
                    <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Disponibles</th>
                    <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">% Disponible</th>
                    <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Estado</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php foreach ($disponibilidad as $equipo): ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-6 py-4">
                        <div class="font-semibold text-gray-900"><?= htmlspecialchars($equipo['nombre']) ?></div>
                        <div class="text-xs text-gray-500">$ <?= number_format($equipo['valor_diario'], 0, ',', '.') ?>/día</div>
                    </td>
                    <td class="px-6 py-4 text-center font-semibold text-gray-900">
                        <?= $equipo['stock_total'] ?>
                    </td>
                    <td class="px-6 py-4 text-center">
                        <span class="inline-block px-3 py-1 text-sm font-semibold rounded-full bg-blue-100 text-blue-800">
                            <?= $equipo['en_uso'] ?>
                        </span>
                    </td>
                    <td class="px-6 py-4 text-center">
                        <span class="inline-block px-3 py-1 text-sm font-semibold rounded-full <?php
                            $porcentaje = $equipo['porcentaje_disponible'];
                            if ($porcentaje <= 20) {
                                echo 'bg-red-100 text-red-800';
                            } elseif ($porcentaje <= 50) {
                                echo 'bg-yellow-100 text-yellow-800';
                            } else {
                                echo 'bg-green-100 text-green-800';
                            }
                        ?>">
                            <?= $equipo['disponible'] ?>
                        </span>
                    </td>
                    <td class="px-6 py-4 text-center">
                        <!-- Barra de progreso -->
                        <div class="flex items-center gap-2">
                            <div class="flex-1 bg-gray-200 rounded-full h-2.5">
                                <div class="h-2.5 rounded-full <?php
                                    $p = $equipo['porcentaje_disponible'];
                                    if ($p <= 20) echo 'bg-red-600';
                                    elseif ($p <= 50) echo 'bg-yellow-500';
                                    else echo 'bg-green-600';
                                ?>" style="width: <?= min(100, $p) ?>%"></div>
                            </div>
                            <span class="text-sm font-semibold text-gray-700 w-12 text-right">
                                <?= round($equipo['porcentaje_disponible'], 1) ?>%
                            </span>
                        </div>
                    </td>
                    <td class="px-6 py-4 text-center">
                        <?php if ($equipo['disponible'] > 0): ?>
                            <span class="inline-flex items-center gap-1 px-3 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                <i class="fas fa-check-circle"></i>
                                Disponible
                            </span>
                        <?php else: ?>
                            <span class="inline-flex items-center gap-1 px-3 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                                <i class="fas fa-times-circle"></i>
                                Agotado
                            </span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Footer -->
    <div class="bg-gray-50 px-6 py-4 border-t border-gray-200">
        <div class="flex items-center justify-between text-sm">
            <p class="text-gray-600">
                <i class="fas fa-info-circle mr-2"></i>
                Datos actualizados en tiempo real basados en contratos activos
            </p>
            <a href="<?= APP_URL ?>/equipos" class="text-primary-500 hover:text-primary-600 font-semibold">
                <i class="fas fa-arrow-left mr-1"></i>
                Volver a Equipos
            </a>
        </div>
    </div>
</div>

<!-- Leyenda -->
<div class="mt-6 bg-white rounded-xl shadow-md p-6">
    <h4 class="font-bold text-gray-900 mb-4">
        <i class="fas fa-info-circle mr-2 text-primary-500"></i>
        Leyenda
    </h4>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
        <div class="flex items-center gap-3">
            <div class="w-4 h-4 bg-green-600 rounded"></div>
            <span><strong>Verde:</strong> Disponibilidad > 50%</span>
        </div>
        <div class="flex items-center gap-3">
            <div class="w-4 h-4 bg-yellow-500 rounded"></div>
            <span><strong>Amarillo:</strong> Disponibilidad 21-50%</span>
        </div>
        <div class="flex items-center gap-3">
            <div class="w-4 h-4 bg-red-600 rounded"></div>
            <span><strong>Rojo:</strong> Disponibilidad ≤ 20% (Alerta)</span>
        </div>
    </div>
</div>
