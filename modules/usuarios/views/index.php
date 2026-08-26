<!-- Listado de Usuarios -->

<div class="flex justify-between items-center mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Gestión de Usuarios</h1>
        <p class="text-gray-600 mt-1">Administración de usuarios del sistema</p>
    </div>
    <a href="<?= APP_URL ?>/usuarios/crear"
       class="inline-flex items-center gap-2 bg-primary-500 hover:bg-primary-600 text-white font-bold py-2 px-6 rounded-lg shadow-lg transition">
        <i class="fas fa-user-plus"></i>
        Nuevo Usuario
    </a>
</div>

<!-- Grid de Usuarios -->
<?php if (empty($usuarios)): ?>
    <div class="bg-white rounded-xl shadow-md p-12 text-center">
        <i class="fas fa-users text-6xl text-gray-300 mb-4"></i>
        <h3 class="text-xl font-semibold text-gray-700 mb-2">No hay usuarios registrados</h3>
        <p class="text-gray-500 mb-6">Comienza agregando el primer usuario</p>
        <a href="<?= APP_URL ?>/usuarios/crear"
           class="inline-flex items-center gap-2 bg-primary-500 hover:bg-primary-600 text-white font-bold py-2 px-6 rounded-lg transition">
            <i class="fas fa-user-plus"></i>
            Agregar Usuario
        </a>
    </div>
<?php else: ?>
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gradient-to-r from-primary-500 to-primary-600">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-bold text-white uppercase tracking-wider">Usuario</th>
                    <th class="px-6 py-3 text-left text-xs font-bold text-white uppercase tracking-wider">Email</th>
                    <th class="px-6 py-3 text-left text-xs font-bold text-white uppercase tracking-wider">Rol</th>
                    <th class="px-6 py-3 text-center text-xs font-bold text-white uppercase tracking-wider">Estado</th>
                    <th class="px-6 py-3 text-center text-xs font-bold text-white uppercase tracking-wider">Permisos</th>
                    <th class="px-6 py-3 text-center text-xs font-bold text-white uppercase tracking-wider">Último Cambio</th>
                    <th class="px-6 py-3 text-center text-xs font-bold text-white uppercase tracking-wider">Acciones</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php foreach ($usuarios as $usuario): ?>
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="flex-shrink-0 h-10 w-10">
                                    <div class="h-10 w-10 rounded-full bg-primary-100 flex items-center justify-center">
                                        <i class="fas fa-user text-primary-600"></i>
                                    </div>
                                </div>
                                <div class="ml-4">
                                    <div class="text-sm font-semibold text-gray-900"><?= htmlspecialchars($usuario['nombre']) ?></div>
                                    <div class="text-xs text-gray-500">ID: <?= $usuario['id'] ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm text-gray-900"><?= htmlspecialchars($usuario['email']) ?></div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold <?= $usuario['rol'] === 'admin' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800' ?>">
                                <i class="fas fa-<?= $usuario['rol'] === 'admin' ? 'crown' : 'user' ?> mr-1"></i>
                                <?= ucfirst($usuario['rol']) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <?php if ($usuario['activo']): ?>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                    <i class="fas fa-check-circle mr-1"></i>Activo
                                </span>
                            <?php else: ?>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                    <i class="fas fa-ban mr-1"></i>Inactivo
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex gap-2 justify-center flex-wrap">
                                <?php if ($usuario['puede_eliminar']): ?>
                                    <span class="inline-flex items-center px-2 py-1 rounded text-xs font-semibold bg-red-100 text-red-700" title="Puede eliminar registros">
                                        <i class="fas fa-trash-alt"></i>
                                    </span>
                                <?php endif; ?>
                                <?php if ($usuario['puede_gestionar_usuarios']): ?>
                                    <span class="inline-flex items-center px-2 py-1 rounded text-xs font-semibold bg-purple-100 text-purple-700" title="Puede gestionar usuarios">
                                        <i class="fas fa-users-cog"></i>
                                    </span>
                                <?php endif; ?>
                                <?php if ($usuario['segunda_clave']): ?>
                                    <span class="inline-flex items-center px-2 py-1 rounded text-xs font-semibold bg-yellow-100 text-yellow-700" title="Segunda clave configurada">
                                        <i class="fas fa-key"></i>
                                    </span>
                                <?php endif; ?>
                                <?php if (!$usuario['puede_eliminar'] && !$usuario['puede_gestionar_usuarios'] && !$usuario['segunda_clave']): ?>
                                    <span class="text-xs text-gray-400">Sin permisos especiales</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <?php if ($usuario['ultimo_cambio_password']): ?>
                                <div class="text-xs text-gray-600"><?= date('d/m/Y', strtotime($usuario['ultimo_cambio_password'])) ?></div>
                                <div class="text-xs text-gray-400"><?= date('H:i', strtotime($usuario['ultimo_cambio_password'])) ?></div>
                            <?php else: ?>
                                <span class="text-xs text-gray-400">Nunca</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <div class="flex gap-2 justify-center">
                                <a href="<?= APP_URL ?>/usuarios/<?= $usuario['id'] ?>/editar"
                                   class="inline-flex items-center px-3 py-1 bg-blue-500 hover:bg-blue-600 text-white text-xs font-semibold rounded transition"
                                   title="Editar usuario">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="<?= APP_URL ?>/usuarios/<?= $usuario['id'] ?>/cambiar-password"
                                   class="inline-flex items-center px-3 py-1 bg-yellow-500 hover:bg-yellow-600 text-white text-xs font-semibold rounded transition"
                                   title="Cambiar contraseña">
                                    <i class="fas fa-key"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="mt-6 bg-white rounded-xl shadow-md px-6 py-4">
        <div class="flex items-center justify-between">
            <p class="text-sm text-gray-600">
                <i class="fas fa-info-circle mr-2"></i>
                Total de usuarios: <strong><?= count($usuarios) ?></strong>
            </p>
            <div class="flex gap-4">
                <span class="text-xs text-gray-500">
                    <i class="fas fa-trash-alt text-red-500 mr-1"></i> Puede eliminar |
                </span>
                <span class="text-xs text-gray-500">
                    <i class="fas fa-users-cog text-purple-500 mr-1"></i> Gestionar usuarios |
                </span>
                <span class="text-xs text-gray-500">
                    <i class="fas fa-key text-yellow-500 mr-1"></i> Segunda clave
                </span>
            </div>
        </div>
    </div>
<?php endif; ?>
