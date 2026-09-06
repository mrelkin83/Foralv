<!-- Listado de Equipos -->

<div class="flex justify-between items-center mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Equipos y Herramientas</h1>
        <p class="text-gray-600 mt-1">Gestión del catálogo de equipos disponibles para alquiler</p>
    </div>
    <a href="<?= APP_URL ?>/equipos/crear"
       class="hidden md:inline-flex items-center gap-2 bg-primary-500 hover:bg-primary-600 text-white font-bold py-2 px-6 rounded-lg shadow-lg transition">
        <i class="fas fa-plus-circle"></i>
        Nuevo Equipo
    </a>
</div>

<!-- Filtros y Búsqueda -->
<div class="bg-white rounded-xl shadow-md p-6 mb-6">
    <form method="GET" action="<?= APP_URL ?>/equipos" class="grid grid-cols-1 md:grid-cols-3 gap-4">

        <!-- Búsqueda por nombre -->
        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-2">
                <i class="fas fa-search mr-1"></i>
                Buscar
            </label>
            <input type="text"
                   name="buscar"
                   value="<?= htmlspecialchars($buscar ?? '') ?>"
                   placeholder="Nombre o descripción..."
                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
        </div>

        <!-- Filtro por estado -->
        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-2">
                <i class="fas fa-filter mr-1"></i>
                Estado
            </label>
            <select name="estado"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                <option value="">Todos los estados</option>
                <option value="disponible" <?= ($estado ?? '') === 'disponible' ? 'selected' : '' ?>>Disponible</option>
                <option value="arrendado" <?= ($estado ?? '') === 'arrendado' ? 'selected' : '' ?>>Arrendado</option>
                <option value="mantenimiento" <?= ($estado ?? '') === 'mantenimiento' ? 'selected' : '' ?>>Mantenimiento</option>
                <option value="dado_baja" <?= ($estado ?? '') === 'dado_baja' ? 'selected' : '' ?>>Dado de Baja</option>
            </select>
        </div>

        <!-- Botones -->
        <div class="flex items-end gap-2">
            <button type="submit"
                    class="flex-1 bg-gray-700 hover:bg-gray-800 text-white font-semibold py-2 px-4 rounded-lg transition">
                <i class="fas fa-search mr-2"></i>Filtrar
            </button>
            <a href="<?= APP_URL ?>/equipos"
               class="bg-gray-300 hover:bg-gray-400 text-gray-700 font-semibold py-2 px-4 rounded-lg transition">
                <i class="fas fa-times"></i>
            </a>
        </div>
    </form>
</div>

<!-- Tabla de Equipos -->
<div class="bg-white rounded-xl shadow-md overflow-hidden">

    <?php if (empty($equipos)): ?>
        <div class="p-12 text-center">
            <i class="fas fa-tools text-6xl text-gray-300 mb-4"></i>
            <h3 class="text-xl font-semibold text-gray-700 mb-2">No hay equipos registrados</h3>
            <p class="text-gray-500 mb-6">Comienza agregando el primer equipo al catálogo</p>
            <a href="<?= APP_URL ?>/equipos/crear"
               class="inline-flex items-center gap-2 bg-primary-500 hover:bg-primary-600 text-white font-bold py-2 px-6 rounded-lg transition">
                <i class="fas fa-plus-circle"></i>
                Agregar Equipo
            </a>
        </div>
    <?php else: ?>

        <!-- Tarjetas de equipos (solo móvil) -->
        <div class="md:hidden divide-y divide-gray-100">
            <?php foreach ($equipos as $equipo): ?>
                <?php
                $eqEstadoClass = match($equipo['estado']) {
                    'disponible' => 'bg-green-100 text-green-800',
                    'arrendado' => 'bg-blue-100 text-blue-800',
                    'mantenimiento' => 'bg-yellow-100 text-yellow-800',
                    'dado_baja' => 'bg-red-100 text-red-800',
                    default => 'bg-gray-100 text-gray-800'
                };
                ?>
                <div class="p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-gray-900 truncate"><?= htmlspecialchars($equipo['nombre']) ?></p>
                            <p class="text-xs text-gray-500">
                                Serial: <?= htmlspecialchars($equipo['serial'] ?? '-') ?>
                                &middot; Stock: <strong class="text-primary-600"><?= (int)($equipo['stock_total'] ?? 1) ?></strong> <?= htmlspecialchars($equipo['unidad_medida'] ?? 'c/u') ?>
                            </p>
                        </div>
                        <div class="flex items-center gap-1 flex-shrink-0">
                            <span class="inline-block px-2.5 py-1 text-xs font-semibold rounded-full <?= $eqEstadoClass ?>">
                                <?= ucfirst($equipo['estado']) ?>
                            </span>
                            <?php if (Auth::role() === 'admin'): ?>
                            <button type="button" class="fv-kebab" aria-label="Acciones" title="Acciones"
                                    data-id="<?= (int)$equipo['id'] ?>"
                                    data-nombre="<?= htmlspecialchars($equipo['nombre'], ENT_QUOTES) ?>"
                                    data-serial="<?= htmlspecialchars($equipo['serial'] ?? '', ENT_QUOTES) ?>"
                                    onclick="abrirSheetEquipo(this)">&#8942;</button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="flex gap-4 mt-2 text-sm text-gray-700" style="word-break:break-word;">
                        <span>Día: <strong>$ <?= number_format($equipo['valor_diario'], 0, ',', '.') ?></strong></span>
                        <span>Mes: <strong>$ <?= number_format($equipo['valor_mensual'], 0, ',', '.') ?></strong></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="hidden md:block overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Equipo</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Serial</th>
                        <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase tracking-wider">Stock</th>
                        <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase tracking-wider">Valor Diario</th>
                        <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase tracking-wider">Valor Mensual</th>
                        <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase tracking-wider">Estado</th>
                        <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase tracking-wider">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($equipos as $equipo): ?>
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-6 py-4">
                            <div class="font-semibold text-gray-900"><?= htmlspecialchars($equipo['nombre']) ?></div>
                            <?php if ($equipo['descripcion']): ?>
                                <div class="text-sm text-gray-600 mt-1"><?= htmlspecialchars(substr($equipo['descripcion'], 0, 80)) ?>...</div>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <?= htmlspecialchars($equipo['serial'] ?? '-') ?>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <div class="font-bold text-lg text-primary-600">
                                <?= $equipo['stock_total'] ?? 1 ?>
                            </div>
                            <div class="text-xs text-gray-500">
                                <?= $equipo['unidad_medida'] ?? 'c/u' ?>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-right font-semibold text-gray-900">
                            $ <?= number_format($equipo['valor_diario'], 0, ',', '.') ?>
                        </td>
                        <td class="px-6 py-4 text-right font-semibold text-gray-900">
                            $ <?= number_format($equipo['valor_mensual'], 0, ',', '.') ?>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <span class="inline-block px-3 py-1 text-xs font-semibold rounded-full <?php
                                echo $equipo['estado'] === 'disponible' ? 'bg-green-100 text-green-800' : '';
                                echo $equipo['estado'] === 'arrendado' ? 'bg-blue-100 text-blue-800' : '';
                                echo $equipo['estado'] === 'mantenimiento' ? 'bg-yellow-100 text-yellow-800' : '';
                                echo $equipo['estado'] === 'dado_baja' ? 'bg-red-100 text-red-800' : '';
                            ?>">
                                <?= ucfirst($equipo['estado']) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <?php if (Auth::role() === 'admin'): ?>
                            <button type="button" class="fv-kebab" aria-label="Acciones" title="Acciones"
                                    data-id="<?= (int)$equipo['id'] ?>"
                                    data-nombre="<?= htmlspecialchars($equipo['nombre'], ENT_QUOTES) ?>"
                                    data-serial="<?= htmlspecialchars($equipo['serial'] ?? '', ENT_QUOTES) ?>"
                                    onclick="abrirSheetEquipo(this)">&#8942;</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Footer con total -->
        <div class="bg-gray-50 px-6 py-4 border-t border-gray-200">
            <p class="text-sm text-gray-600">
                <i class="fas fa-info-circle mr-2"></i>
                Total de equipos: <strong><?= count($equipos) ?></strong>
            </p>
        </div>
    <?php endif; ?>

</div>

<script>
// Sheet de acciones por equipo (patrón ⋮, solo admin)
function abrirSheetEquipo(btn) {
    var d = btn.dataset;
    var base = FORALV_URL + '/equipos/' + d.id;
    fvOpenSheet(d.nombre, d.serial ? 'Serial: ' + d.serial : 'Equipo', [
        { label: 'Editar', icon: 'fa-edit', href: base + '/editar' },
        {
            label: 'Eliminar', icon: 'fa-trash', danger: true,
            onClick: function () { confirmarEliminar(base + '/delete', '¿Eliminar equipo ' + d.nombre + '?'); }
        }
    ]);
}
</script>
