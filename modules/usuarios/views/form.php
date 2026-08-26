<!-- Formulario de Usuario -->
<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="bg-gradient-to-r from-primary-500 to-primary-600 px-6 py-4">
            <h2 class="text-xl font-bold text-white">
                <i class="fas fa-<?= $usuario ? 'edit' : 'user-plus' ?> mr-2"></i>
                <?= $usuario ? 'Editar Usuario' : 'Nuevo Usuario' ?>
            </h2>
        </div>

        <form method="POST" action="<?= $usuario ? APP_URL . '/usuarios/' . $usuario['id'] . '/update' : APP_URL . '/usuarios/store' ?>" class="p-6">

            <!-- Información Básica -->
            <h3 class="text-lg font-bold text-gray-900 mb-4 border-b pb-2">
                <i class="fas fa-user mr-2 text-primary-500"></i>Información Básica
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        Nombre Completo <span class="text-red-500">*</span>
                    </label>
                    <input type="text"
                           name="nombre"
                           value="<?= htmlspecialchars($usuario['nombre'] ?? '') ?>"
                           required
                           placeholder="Ej: Juan Perez"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        Nombre de Usuario <span class="text-red-500">*</span>
                    </label>
                    <input type="text"
                           name="nombre_usuario"
                           value="<?= htmlspecialchars($usuario['nombre_usuario'] ?? '') ?>"
                           required
                           placeholder="Ej: juan.perez"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                    <p class="text-xs text-gray-500 mt-1">Se usa para iniciar sesión</p>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        Teléfono <span class="text-red-500">*</span>
                    </label>
                    <input type="text"
                           name="telefono"
                           value="<?= htmlspecialchars($usuario['telefono'] ?? '') ?>"
                           required
                           placeholder="Ej: 3001234567"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                    <p class="text-xs text-gray-500 mt-1">Se usa para iniciar sesión</p>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        Email <span class="text-red-500">*</span>
                    </label>
                    <input type="email"
                           name="email"
                           value="<?= htmlspecialchars($usuario['email'] ?? '') ?>"
                           required
                           placeholder="Ej: usuario@foralv.co"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                    <p class="text-xs text-gray-500 mt-1">Se usa para iniciar sesión</p>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        Rol <span class="text-red-500">*</span>
                    </label>
                    <select name="rol"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        <option value="operador" <?= ($usuario['rol'] ?? 'operador') === 'operador' ? 'selected' : '' ?>>
                            Operador
                        </option>
                        <option value="admin" <?= ($usuario['rol'] ?? '') === 'admin' ? 'selected' : '' ?>>
                            Administrador
                        </option>
                    </select>
                </div>
            </div>

            <?php if (!$usuario): ?>
            <!-- Contraseña (solo al crear) -->
            <h3 class="text-lg font-bold text-gray-900 mb-4 border-b pb-2">
                <i class="fas fa-lock mr-2 text-primary-500"></i>Contraseña Inicial
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        Contraseña <span class="text-red-500">*</span>
                    </label>
                    <input type="password"
                           name="password"
                           required
                           minlength="6"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                    <p class="text-xs text-gray-500 mt-1">Mínimo 6 caracteres</p>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        Confirmar Contraseña <span class="text-red-500">*</span>
                    </label>
                    <input type="password"
                           name="password_confirm"
                           required
                           minlength="6"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                </div>
            </div>
            <?php endif; ?>

            <!-- Permisos Especiales -->
            <h3 class="text-lg font-bold text-gray-900 mb-4 border-b pb-2">
                <i class="fas fa-shield-alt mr-2 text-primary-500"></i>Permisos Especiales
            </h3>
            <div class="space-y-3 mb-6">
                <label class="flex items-start gap-3 p-4 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer">
                    <input type="checkbox"
                           name="puede_eliminar"
                           value="1"
                           <?= ($usuario['puede_eliminar'] ?? 0) ? 'checked' : '' ?>
                           class="mt-1 w-5 h-5 text-primary-600 border-gray-300 rounded focus:ring-primary-500">
                    <div class="flex-1">
                        <div class="font-semibold text-gray-900">
                            <i class="fas fa-trash-alt text-red-500 mr-2"></i>Puede Eliminar Registros
                        </div>
                        <p class="text-sm text-gray-600">Permite eliminar contratos, clientes, equipos, etc. (requiere segunda clave)</p>
                    </div>
                </label>

                <label class="flex items-start gap-3 p-4 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer">
                    <input type="checkbox"
                           name="puede_gestionar_usuarios"
                           value="1"
                           <?= ($usuario['puede_gestionar_usuarios'] ?? 0) ? 'checked' : '' ?>
                           class="mt-1 w-5 h-5 text-primary-600 border-gray-300 rounded focus:ring-primary-500">
                    <div class="flex-1">
                        <div class="font-semibold text-gray-900">
                            <i class="fas fa-users-cog text-purple-500 mr-2"></i>Puede Gestionar Usuarios
                        </div>
                        <p class="text-sm text-gray-600">Permite crear, editar y eliminar usuarios del sistema</p>
                    </div>
                </label>

                <label class="flex items-start gap-3 p-4 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer">
                    <input type="checkbox"
                           name="activo"
                           value="1"
                           <?= ($usuario['activo'] ?? 1) ? 'checked' : '' ?>
                           class="mt-1 w-5 h-5 text-primary-600 border-gray-300 rounded focus:ring-primary-500">
                    <div class="flex-1">
                        <div class="font-semibold text-gray-900">
                            <i class="fas fa-check-circle text-green-500 mr-2"></i>Usuario Activo
                        </div>
                        <p class="text-sm text-gray-600">Si está desactivado, el usuario no podrá iniciar sesión</p>
                    </div>
                </label>
            </div>

            <?php if ($usuario): ?>
            <!-- Información adicional al editar -->
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                <h4 class="font-semibold text-blue-900 mb-2">
                    <i class="fas fa-info-circle mr-2"></i>Información del Usuario
                </h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-2 text-sm text-blue-800">
                    <div>
                        <strong>Cuenta creada:</strong> <?= date('d/m/Y H:i', strtotime($usuario['created_at'])) ?>
                    </div>
                    <?php if ($usuario['ultimo_cambio_password']): ?>
                    <div>
                        <strong>Último cambio de contraseña:</strong>
                        <?= date('d/m/Y H:i', strtotime($usuario['ultimo_cambio_password'])) ?>
                    </div>
                    <?php endif; ?>
                    <?php if ($usuario['segunda_clave']): ?>
                    <div class="md:col-span-2">
                        <i class="fas fa-key text-yellow-600 mr-1"></i>
                        <strong>Segunda clave configurada</strong>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                <p class="text-sm text-yellow-800">
                    <i class="fas fa-exclamation-triangle mr-2"></i>
                    <strong>Nota:</strong> Para cambiar la contraseña de este usuario, usa el botón
                    <a href="<?= APP_URL ?>/usuarios/<?= $usuario['id'] ?>/cambiar-password"
                       class="text-primary-600 hover:underline font-semibold">
                        "Cambiar Contraseña"
                    </a>
                </p>
            </div>
            <?php endif; ?>

            <!-- Botones -->
            <div class="flex items-center justify-between pt-6 border-t border-gray-200">
                <a href="<?= APP_URL ?>/usuarios"
                   class="inline-flex items-center gap-2 px-6 py-2 bg-gray-300 hover:bg-gray-400 text-gray-700 font-semibold rounded-lg transition">
                    <i class="fas fa-arrow-left"></i>Cancelar
                </a>
                <button type="submit"
                        class="inline-flex items-center gap-2 bg-primary-500 hover:bg-primary-600 text-white font-bold py-2 px-6 rounded-lg shadow-lg transition">
                    <i class="fas fa-save"></i>
                    <?= $usuario ? 'Actualizar Usuario' : 'Crear Usuario' ?>
                </button>
            </div>
        </form>
    </div>
</div>
