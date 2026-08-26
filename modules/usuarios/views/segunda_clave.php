<!-- Configurar Segunda Clave -->
<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="bg-gradient-to-r from-purple-500 to-purple-600 px-6 py-4">
            <h2 class="text-xl font-bold text-white">
                <i class="fas fa-shield-alt mr-2"></i>
                Configurar Segunda Clave
            </h2>
        </div>

        <form method="POST" action="<?= APP_URL ?>/usuarios/guardar-segunda-clave" class="p-6">

            <!-- ¿Qué es la Segunda Clave? -->
            <div class="bg-purple-50 border border-purple-200 rounded-lg p-5 mb-6">
                <h3 class="font-bold text-purple-900 mb-3 text-lg">
                    <i class="fas fa-info-circle mr-2"></i>¿Qué es la Segunda Clave?
                </h3>
                <p class="text-sm text-purple-800 mb-3">
                    La <strong>segunda clave</strong> es una capa adicional de seguridad que se requiere para realizar
                    operaciones críticas en el sistema, como:
                </p>
                <ul class="text-sm text-purple-800 space-y-1 list-disc list-inside pl-2">
                    <li><strong>Eliminar contratos</strong> (borrado permanente de registros)</li>
                    <li><strong>Eliminar clientes</strong> y otros datos importantes</li>
                    <li><strong>Eliminar equipos</strong> del inventario</li>
                    <li><strong>Operaciones irreversibles</strong> que afectan datos críticos</li>
                </ul>
                <p class="text-sm text-purple-800 mt-3">
                    Esta clave es <strong>diferente a tu contraseña principal</strong> y proporciona
                    protección adicional contra eliminaciones accidentales o no autorizadas.
                </p>
            </div>

            <!-- Estado Actual -->
            <?php if ($usuario['segunda_clave']): ?>
            <div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-6">
                <div class="flex items-center gap-3">
                    <i class="fas fa-check-circle text-green-600 text-2xl"></i>
                    <div class="flex-1">
                        <h4 class="font-semibold text-green-900">Segunda Clave Ya Configurada</h4>
                        <p class="text-sm text-green-800 mt-1">
                            Actualmente tienes una segunda clave activa. Si deseas cambiarla,
                            completa el formulario a continuación.
                        </p>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                <div class="flex items-center gap-3">
                    <i class="fas fa-exclamation-triangle text-yellow-600 text-2xl"></i>
                    <div class="flex-1">
                        <h4 class="font-semibold text-yellow-900">Segunda Clave No Configurada</h4>
                        <p class="text-sm text-yellow-800 mt-1">
                            No podrás eliminar registros hasta que configures tu segunda clave.
                        </p>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Formulario -->
            <h3 class="text-lg font-bold text-gray-900 mb-4 border-b pb-2">
                <i class="fas fa-key mr-2 text-purple-500"></i>
                <?= $usuario['segunda_clave'] ? 'Cambiar' : 'Configurar' ?> Segunda Clave
            </h3>

            <div class="space-y-4 mb-6">
                <!-- Contraseña Actual -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        Contraseña Actual (Principal) <span class="text-red-500">*</span>
                    </label>
                    <input type="password"
                           name="password_actual"
                           required
                           autocomplete="current-password"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500">
                    <p class="text-xs text-gray-500 mt-1">
                        Por seguridad, debes ingresar tu contraseña principal actual
                    </p>
                </div>

                <div class="border-t border-gray-200 my-6"></div>

                <!-- Segunda Clave -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        Nueva Segunda Clave <span class="text-red-500">*</span>
                    </label>
                    <input type="password"
                           name="segunda_clave"
                           required
                           minlength="6"
                           autocomplete="new-password"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500">
                    <p class="text-xs text-gray-500 mt-1">
                        Mínimo 6 caracteres. <strong>Debe ser diferente a tu contraseña principal</strong>
                    </p>
                </div>

                <!-- Confirmar Segunda Clave -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        Confirmar Segunda Clave <span class="text-red-500">*</span>
                    </label>
                    <input type="password"
                           name="segunda_clave_confirm"
                           required
                           minlength="6"
                           autocomplete="new-password"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500">
                </div>
            </div>

            <!-- Recomendaciones de Seguridad -->
            <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 mb-6">
                <h4 class="font-semibold text-gray-900 mb-2">
                    <i class="fas fa-lightbulb text-yellow-500 mr-2"></i>Recomendaciones
                </h4>
                <ul class="text-sm text-gray-700 space-y-1 list-disc list-inside">
                    <li>Usa una segunda clave <strong>diferente</strong> a tu contraseña principal</li>
                    <li>Memoriza bien esta clave, la necesitarás frecuentemente para eliminar registros</li>
                    <li>No compartas tu segunda clave con nadie</li>
                    <li>Combina letras, números y símbolos para mayor seguridad</li>
                </ul>
            </div>

            <!-- Botones -->
            <div class="flex items-center justify-between pt-6 border-t border-gray-200">
                <a href="<?= APP_URL ?>/perfil"
                   class="inline-flex items-center gap-2 px-6 py-2 bg-gray-300 hover:bg-gray-400 text-gray-700 font-semibold rounded-lg transition">
                    <i class="fas fa-arrow-left"></i>Cancelar
                </a>
                <button type="submit"
                        class="inline-flex items-center gap-2 bg-purple-500 hover:bg-purple-600 text-white font-bold py-2 px-6 rounded-lg shadow-lg transition">
                    <i class="fas fa-shield-alt"></i>
                    <?= $usuario['segunda_clave'] ? 'Actualizar' : 'Configurar' ?> Segunda Clave
                </button>
            </div>
        </form>
    </div>

    <!-- Información Adicional -->
    <div class="mt-6 bg-white rounded-xl shadow-md p-6">
        <h3 class="font-bold text-gray-900 mb-3">
            <i class="fas fa-question-circle text-blue-500 mr-2"></i>
            Preguntas Frecuentes
        </h3>
        <div class="space-y-4 text-sm text-gray-700">
            <div>
                <strong class="text-gray-900">¿Puedo usar la misma clave para ambas?</strong>
                <p class="mt-1">No, el sistema requiere que la segunda clave sea diferente a tu contraseña principal por motivos de seguridad.</p>
            </div>
            <div>
                <strong class="text-gray-900">¿Qué pasa si olvido mi segunda clave?</strong>
                <p class="mt-1">Deberás contactar a otro administrador con permisos para que restablezca tu segunda clave desde la gestión de usuarios.</p>
            </div>
            <div>
                <strong class="text-gray-900">¿Se registran los intentos de uso?</strong>
                <p class="mt-1">Sí, todos los intentos de verificación de la segunda clave se registran en el sistema para auditoría.</p>
            </div>
        </div>
    </div>
</div>
