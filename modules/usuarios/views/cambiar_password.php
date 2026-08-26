<!-- Cambiar Contraseña de Usuario -->
<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="bg-gradient-to-r from-yellow-500 to-yellow-600 px-6 py-4">
            <h2 class="text-xl font-bold text-white">
                <i class="fas fa-key mr-2"></i>
                Cambiar Contraseña
            </h2>
        </div>

        <form method="POST" action="<?= APP_URL ?>/usuarios/<?= $usuario['id'] ?>/update-password" class="p-6">

            <!-- Información del Usuario -->
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                <h3 class="font-semibold text-blue-900 mb-2">
                    <i class="fas fa-user mr-2"></i>Usuario
                </h3>
                <div class="space-y-1 text-sm text-blue-800">
                    <div><strong>Nombre:</strong> <?= htmlspecialchars($usuario['nombre']) ?></div>
                    <div><strong>Email:</strong> <?= htmlspecialchars($usuario['email']) ?></div>
                    <div><strong>Rol:</strong> <span class="font-semibold"><?= ucfirst($usuario['rol']) ?></span></div>
                    <?php if ($usuario['ultimo_cambio_password']): ?>
                    <div>
                        <strong>Último cambio:</strong>
                        <?= date('d/m/Y H:i', strtotime($usuario['ultimo_cambio_password'])) ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Advertencia -->
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                <div class="flex items-start gap-3">
                    <i class="fas fa-exclamation-triangle text-yellow-600 text-xl mt-1"></i>
                    <div class="flex-1">
                        <h4 class="font-semibold text-yellow-900 mb-2">Advertencia Importante</h4>
                        <ul class="text-sm text-yellow-800 space-y-1 list-disc list-inside">
                            <li>El usuario deberá usar esta nueva contraseña para iniciar sesión</li>
                            <li>Se recomienda informar al usuario sobre el cambio de contraseña</li>
                            <li>La contraseña debe tener al menos 6 caracteres</li>
                            <li>Este cambio se registrará en el sistema</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Formulario de Contraseña -->
            <h3 class="text-lg font-bold text-gray-900 mb-4 border-b pb-2">
                <i class="fas fa-lock mr-2 text-yellow-500"></i>Nueva Contraseña
            </h3>
            <div class="space-y-4 mb-6">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        Nueva Contraseña <span class="text-red-500">*</span>
                    </label>
                    <input type="password"
                           name="password"
                           required
                           minlength="6"
                           autocomplete="new-password"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-yellow-500">
                    <p class="text-xs text-gray-500 mt-1">Mínimo 6 caracteres</p>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        Confirmar Nueva Contraseña <span class="text-red-500">*</span>
                    </label>
                    <input type="password"
                           name="password_confirm"
                           required
                           minlength="6"
                           autocomplete="new-password"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-yellow-500">
                    <p class="text-xs text-gray-500 mt-1">Debe coincidir con la contraseña ingresada arriba</p>
                </div>
            </div>

            <!-- Botones -->
            <div class="flex items-center justify-between pt-6 border-t border-gray-200">
                <a href="<?= APP_URL ?>/usuarios"
                   class="inline-flex items-center gap-2 px-6 py-2 bg-gray-300 hover:bg-gray-400 text-gray-700 font-semibold rounded-lg transition">
                    <i class="fas fa-arrow-left"></i>Cancelar
                </a>
                <button type="submit"
                        class="inline-flex items-center gap-2 bg-yellow-500 hover:bg-yellow-600 text-white font-bold py-2 px-6 rounded-lg shadow-lg transition">
                    <i class="fas fa-key"></i>
                    Cambiar Contraseña
                </button>
            </div>
        </form>
    </div>
</div>
