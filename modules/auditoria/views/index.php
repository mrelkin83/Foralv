<div class="container mx-auto px-4 py-6">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Auditoría del Sistema</h1>
            <p class="text-gray-600 mt-1">Registro de acciones: creaciones, ediciones, eliminaciones y más</p>
        </div>
    </div>

    <!-- Filtros -->
    <div class="bg-white rounded-lg shadow-md p-4 mb-6">
        <form method="GET" action="<?= APP_URL ?>/auditoria" class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-3">
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Módulo</label>
                <select name="modulo" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    <option value="">Todos</option>
                    <option value="clientes" <?= ($filtros['modulo'] ?? '') === 'clientes' ? 'selected' : '' ?>>Clientes</option>
                    <option value="contratos" <?= ($filtros['modulo'] ?? '') === 'contratos' ? 'selected' : '' ?>>Contratos</option>
                    <option value="equipos" <?= ($filtros['modulo'] ?? '') === 'equipos' ? 'selected' : '' ?>>Equipos</option>
                    <option value="cuentas_cobro" <?= ($filtros['modulo'] ?? '') === 'cuentas_cobro' ? 'selected' : '' ?>>Cuentas Cobro</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Acción</label>
                <select name="accion" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    <option value="">Todas</option>
                    <option value="crear" <?= ($filtros['accion'] ?? '') === 'crear' ? 'selected' : '' ?>>Crear</option>
                    <option value="editar" <?= ($filtros['accion'] ?? '') === 'editar' ? 'selected' : '' ?>>Editar</option>
                    <option value="eliminar" <?= ($filtros['accion'] ?? '') === 'eliminar' ? 'selected' : '' ?>>Eliminar</option>
                    <option value="liquidar" <?= ($filtros['accion'] ?? '') === 'liquidar' ? 'selected' : '' ?>>Liquidar</option>
                    <option value="renovar" <?= ($filtros['accion'] ?? '') === 'renovar' ? 'selected' : '' ?>>Renovar</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Usuario</label>
                <select name="usuario_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    <option value="">Todos</option>
                    <?php foreach ($usuarios as $u): ?>
                        <option value="<?= $u['id'] ?>" <?= ($filtros['usuario_id'] ?? '') == $u['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($u['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Desde</label>
                <input type="date" name="fecha_desde" value="<?= htmlspecialchars($filtros['fecha_desde'] ?? '') ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Hasta</label>
                <input type="date" name="fecha_hasta" value="<?= htmlspecialchars($filtros['fecha_hasta'] ?? '') ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="bg-primary-500 hover:bg-primary-600 text-white px-4 py-2 rounded-lg font-semibold text-sm transition">
                    <i class="fas fa-search mr-1"></i>Filtrar
                </button>
                <a href="<?= APP_URL ?>/auditoria" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg font-semibold text-sm transition">
                    <i class="fas fa-times"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Tabla de actividad -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fecha</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Usuario</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Módulo</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Acción</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Descripción</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($registros)): ?>
                        <tr>
                            <td colspan="5" class="px-4 py-12 text-center text-gray-500">
                                <i class="fas fa-history text-4xl mb-3 opacity-50"></i>
                                <p class="text-lg">No hay registros de actividad</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($registros as $r): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600">
                                    <?= date('d/m/Y H:i', strtotime($r['created_at'])) ?>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">
                                    <?= htmlspecialchars($r['usuario_nombre'] ?? 'Sistema') ?>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-sm">
                                    <?php
                                    $moduloColor = match($r['modulo']) {
                                        'clientes' => 'bg-blue-100 text-blue-800',
                                        'contratos' => 'bg-purple-100 text-purple-800',
                                        'equipos' => 'bg-green-100 text-green-800',
                                        'cuentas_cobro' => 'bg-orange-100 text-orange-800',
                                        default => 'bg-gray-100 text-gray-800'
                                    };
                                    ?>
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full <?= $moduloColor ?>">
                                        <?= ucfirst($r['modulo']) ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-sm">
                                    <?php
                                    $accionColor = match($r['accion']) {
                                        'crear' => 'bg-green-100 text-green-800',
                                        'editar' => 'bg-yellow-100 text-yellow-800',
                                        'eliminar' => 'bg-red-100 text-red-800',
                                        'liquidar' => 'bg-orange-100 text-orange-800',
                                        'renovar' => 'bg-blue-100 text-blue-800',
                                        default => 'bg-gray-100 text-gray-800'
                                    };
                                    ?>
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full <?= $accionColor ?>">
                                        <?= ucfirst($r['accion']) ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700">
                                    <?= htmlspecialchars($r['descripcion']) ?>
                                    <?php if (!empty($r['datos_json'])): ?>
                                        <button onclick="verDetalles('<?= htmlspecialchars($r['datos_json'], ENT_QUOTES, 'UTF-8') ?>')"
                                                class="ml-2 text-primary-500 hover:text-primary-700 text-xs">
                                            <i class="fas fa-info-circle"></i>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Paginación -->
        <?php if ($total_paginas > 1): ?>
        <div class="bg-gray-50 px-4 py-3 border-t flex justify-between items-center">
            <span class="text-sm text-gray-600">
                Mostrando <?= (($pagina - 1) * $por_pagina) + 1 ?>-<?= min($pagina * $por_pagina, $total) ?> de <?= $total ?> registros
            </span>
            <div class="flex gap-1">
                <?php
                $queryParams = $_GET;
                for ($i = 1; $i <= $total_paginas; $i++):
                    $queryParams['pagina'] = $i;
                    $url = APP_URL . '/auditoria?' . http_build_query($queryParams);
                    $active = $i === $pagina ? 'bg-primary-500 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300';
                ?>
                    <a href="<?= $url ?>" class="px-3 py-1 text-sm rounded <?= $active ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Info -->
    <div class="mt-4 bg-white rounded-lg shadow-md px-6 py-4">
        <p class="text-sm text-gray-600">
            <i class="fas fa-shield-alt mr-2 text-primary-500"></i>
            Total de registros: <strong><?= $total ?></strong>
        </p>
    </div>
</div>

<script>
function verDetalles(datosJson) {
    let datos;
    try {
        datos = JSON.parse(datosJson);
    } catch(e) {
        datos = datosJson;
    }

    Swal.fire({
        title: 'Detalles del Registro',
        html: '<pre class="text-left text-sm bg-gray-50 p-3 rounded overflow-auto max-h-96">' +
              JSON.stringify(datos, null, 2) +
              '</pre>',
        confirmButtonColor: '#3085d6',
        confirmButtonText: 'Cerrar'
    });
}
</script>
