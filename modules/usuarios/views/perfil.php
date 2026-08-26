<!-- Vista de Perfil de Usuario -->
<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        
        <!-- Cabecera del Perfil -->
        <div class="bg-gradient-to-r from-gray-800 to-gray-900 px-8 py-10 text-white relative">
            <div class="flex flex-col md:flex-row items-center gap-6">
                <div class="w-24 h-24 rounded-full bg-primary-500 flex items-center justify-center text-4xl font-bold shadow-lg border-4 border-gray-700">
                    <?= strtoupper(substr($usuario['nombre'], 0, 1)) ?>
                </div>
                <div class="text-center md:text-left">
                    <h2 class="text-3xl font-bold"><?= htmlspecialchars($usuario['nombre']) ?></h2>
                    <p class="text-gray-400 mt-1 flex items-center justify-center md:justify-start gap-2">
                        <i class="fas fa-envelope"></i>
                        <?= htmlspecialchars($usuario['email']) ?>
                    </p>
                    <div class="mt-3 inline-flex items-center px-3 py-1 rounded-full bg-primary-500 text-xs font-bold uppercase tracking-wider">
                        <?= ucfirst($usuario['rol']) ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="p-8">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                
                <!-- Información de la Cuenta -->
                <div>
                    <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <i class="fas fa-user-circle text-primary-500"></i>
                        Información de la Cuenta
                    </h3>
                    <div class="space-y-4">
                        <div class="flex justify-between py-2 border-b border-gray-100">
                            <span class="text-gray-500 font-medium">ID de Usuario:</span>
                            <span class="text-gray-900 font-bold">#<?= $usuario['id'] ?></span>
                        </div>
                        <div class="flex justify-between py-2 border-b border-gray-100">
                            <span class="text-gray-500 font-medium">Estado:</span>
                            <span class="<?= $usuario['activo'] ? 'text-green-600' : 'text-red-600' ?> font-bold">
                                <?= $usuario['activo'] ? 'Activo' : 'Inactivo' ?>
                            </span>
                        </div>
                        <div class="flex justify-between py-2 border-b border-gray-100">
                            <span class="text-gray-500 font-medium">Miembro desde:</span>
                            <span class="text-gray-900 font-bold"><?= date('d/m/Y', strtotime($usuario['created_at'])) ?></span>
                        </div>
                        <div class="flex justify-between py-2 border-b border-gray-100">
                            <span class="text-gray-500 font-medium">Permiso de Eliminación:</span>
                            <span class="<?= $usuario['puede_eliminar'] ? 'text-blue-600' : 'text-gray-400' ?> font-bold">
                                <?= $usuario['puede_eliminar'] ? 'Habilitado' : 'Restringido' ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Seguridad y Ajustes -->
                <div>
                    <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <i class="fas fa-shield-alt text-primary-500"></i>
                        Seguridad
                    </h3>
                    <div class="space-y-3">
                        <a href="<?= APP_URL ?>/usuarios/<?= $usuario['id'] ?>/cambiar-password" 
                           class="flex items-center gap-3 w-full p-4 bg-gray-50 hover:bg-gray-100 rounded-lg transition border border-gray-200">
                            <div class="w-10 h-10 rounded bg-blue-100 text-blue-600 flex items-center justify-center">
                                <i class="fas fa-key"></i>
                            </div>
                            <div class="text-left">
                                <p class="font-bold text-gray-900">Cambiar Contraseña</p>
                                <p class="text-xs text-gray-500">Actualiza tu clave de acceso principal</p>
                            </div>
                        </a>

                        <?php if (Auth::role() === 'admin'): ?>
                        <a href="<?= APP_URL ?>/usuarios/segunda-clave" 
                           class="flex items-center gap-3 w-full p-4 bg-gray-50 hover:bg-gray-100 rounded-lg transition border border-gray-200">
                            <div class="w-10 h-10 rounded bg-orange-100 text-orange-600 flex items-center justify-center">
                                <i class="fas fa-lock"></i>
                            </div>
                            <div class="text-left">
                                <p class="font-bold text-gray-900">Configurar Segunda Clave</p>
                                <p class="text-xs text-gray-500">
                                    <?= empty($usuario['segunda_clave']) ? 'Aún no configurada' : 'Ya tienes una clave activa' ?>
                                </p>
                            </div>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>

        <div class="bg-gray-50 px-8 py-4 border-t border-gray-200 flex justify-between items-center">
            <p class="text-xs text-gray-500 italic">
                Último acceso registrado desde la IP: <?= htmlspecialchars($_SERVER['REMOTE_ADDR'] ?? '', ENT_QUOTES, 'UTF-8') ?>
            </p>
            <a href="<?= APP_URL ?>/dashboard" class="text-sm font-bold text-primary-600 hover:text-primary-700">
                Volver al Inicio <i class="fas fa-chevron-right ml-1 text-xs"></i>
            </a>
        </div>
    </div>
</div>
