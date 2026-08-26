<!-- Formulario de Cliente -->
<div class="max-w-5xl mx-auto">
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="bg-gradient-to-r from-primary-500 to-primary-600 px-6 py-4">
            <h2 class="text-xl font-bold text-white">
                <i class="fas fa-<?= $cliente ? 'edit' : 'user-plus' ?> mr-2"></i>
                <?= $cliente ? 'Editar Cliente' : 'Nuevo Cliente' ?>
            </h2>
        </div>

        <form method="POST" action="<?= $cliente ? APP_URL . '/clientes/' . $cliente['id'] . '/update' : APP_URL . '/clientes/store' ?>" class="p-6">

            <!-- Datos del Cliente -->
            <h3 class="text-lg font-bold text-gray-900 mb-4 border-b pb-2">
                <i class="fas fa-user mr-2 text-primary-500"></i>Datos del Cliente
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Nombre Completo / Razón Social <span class="text-red-500">*</span></label>
                    <input type="text" name="nombre" value="<?= htmlspecialchars($cliente['nombre'] ?? '') ?>" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Tipo de Documento</label>
                    <select name="tipo_doc" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        <option value="CC" <?= ($cliente['tipo_doc'] ?? 'CC') === 'CC' ? 'selected' : '' ?>>Cédula de Ciudadanía (CC)</option>
                        <option value="NIT" <?= ($cliente['tipo_doc'] ?? '') === 'NIT' ? 'selected' : '' ?>>NIT</option>
                        <option value="CE" <?= ($cliente['tipo_doc'] ?? '') === 'CE' ? 'selected' : '' ?>>Cédula de Extranjería (CE)</option>
                        <option value="PPT" <?= ($cliente['tipo_doc'] ?? '') === 'PPT' ? 'selected' : '' ?>>Pasaporte (PPT)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Número de Documento <span class="text-red-500">*</span></label>
                    <input type="text" name="numero_doc" value="<?= htmlspecialchars($cliente['numero_doc'] ?? '') ?>" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Teléfono</label>
                    <input type="text" name="telefono" value="<?= htmlspecialchars($cliente['telefono'] ?? '') ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($cliente['email'] ?? '') ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Dirección</label>
                    <input type="text" name="direccion" value="<?= htmlspecialchars($cliente['direccion'] ?? '') ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Ciudad</label>
                    <input type="text" name="ciudad" value="<?= htmlspecialchars($cliente['ciudad'] ?? 'Arauca') ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                </div>
            </div>

            <!-- Codeudor Solidario -->
            <h3 class="text-lg font-bold text-gray-900 mb-4 border-b pb-2">
                <i class="fas fa-user-shield mr-2 text-primary-500"></i>Codeudor Solidario (Opcional)
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Nombre del Codeudor</label>
                    <input type="text" name="codeudor_nombre" value="<?= htmlspecialchars($cliente['codeudor_nombre'] ?? '') ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">C.C. del Codeudor</label>
                    <input type="text" name="codeudor_doc" value="<?= htmlspecialchars($cliente['codeudor_doc'] ?? '') ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Teléfono del Codeudor</label>
                    <input type="text" name="codeudor_telefono" value="<?= htmlspecialchars($cliente['codeudor_telefono'] ?? '') ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                </div>
            </div>

            <!-- Notas -->
            <h3 class="text-lg font-bold text-gray-900 mb-4 border-b pb-2">
                <i class="fas fa-sticky-note mr-2 text-primary-500"></i>Notas Adicionales
            </h3>
            <textarea name="notas" rows="3" placeholder="Observaciones, comentarios adicionales..." class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 mb-6"><?= htmlspecialchars($cliente['notas'] ?? '') ?></textarea>

            <!-- Botones -->
            <div class="flex items-center justify-between pt-6 border-t border-gray-200">
                <a href="<?= APP_URL ?>/clientes" class="inline-flex items-center gap-2 px-6 py-2 bg-gray-300 hover:bg-gray-400 text-gray-700 font-semibold rounded-lg transition">
                    <i class="fas fa-arrow-left"></i>Cancelar
                </a>
                <button type="submit" class="inline-flex items-center gap-2 bg-primary-500 hover:bg-primary-600 text-white font-bold py-2 px-6 rounded-lg shadow-lg transition">
                    <i class="fas fa-save"></i><?= $cliente ? 'Actualizar' : 'Guardar' ?> Cliente
                </button>
            </div>
        </form>
    </div>
</div>
