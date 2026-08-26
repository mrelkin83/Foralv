<!-- Formulario de Equipo -->

<div class="max-w-4xl mx-auto">

    <div class="bg-white rounded-xl shadow-md overflow-hidden">

        <!-- Header -->
        <div class="bg-gradient-to-r from-primary-500 to-primary-600 px-6 py-4">
            <h2 class="text-xl font-bold text-white">
                <i class="fas fa-<?= $equipo ? 'edit' : 'plus-circle' ?> mr-2"></i>
                <?= $equipo ? 'Editar Equipo' : 'Nuevo Equipo' ?>
            </h2>
        </div>

        <!-- Formulario -->
        <form method="POST" action="<?= $equipo ? APP_URL . '/equipos/' . $equipo['id'] . '/update' : APP_URL . '/equipos/store' ?>" class="p-6">

            <!-- Información Básica -->
            <div class="mb-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4 border-b pb-2">
                    <i class="fas fa-info-circle mr-2 text-primary-500"></i>
                    Información Básica
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                    <!-- Nombre -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Nombre del Equipo <span class="text-red-500">*</span>
                        </label>
                        <input type="text"
                               name="nombre"
                               value="<?= htmlspecialchars($equipo['nombre'] ?? '') ?>"
                               required
                               placeholder="Ej: Planta eléctrica YAMAHA 5200"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    </div>

                    <!-- Descripción -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Descripción
                        </label>
                        <textarea name="descripcion"
                                  rows="3"
                                  placeholder="Descripción detallada del equipo..."
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"><?= htmlspecialchars($equipo['descripcion'] ?? '') ?></textarea>
                    </div>

                    <!-- Serial -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Serial / Código
                        </label>
                        <input type="text"
                               name="serial"
                               value="<?= htmlspecialchars($equipo['serial'] ?? '') ?>"
                               placeholder="Serial o código interno"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    </div>

                    <!-- Estado -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Estado
                        </label>
                        <select name="estado"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                            <option value="disponible" <?= ($equipo['estado'] ?? 'disponible') === 'disponible' ? 'selected' : '' ?>>Disponible</option>
                            <option value="arrendado" <?= ($equipo['estado'] ?? '') === 'arrendado' ? 'selected' : '' ?>>Arrendado</option>
                            <option value="mantenimiento" <?= ($equipo['estado'] ?? '') === 'mantenimiento' ? 'selected' : '' ?>>Mantenimiento</option>
                            <option value="dado_baja" <?= ($equipo['estado'] ?? '') === 'dado_baja' ? 'selected' : '' ?>>Dado de Baja</option>
                        </select>
                    </div>

                </div>
            </div>

            <!-- Control de Inventario/Stock -->
            <div class="mb-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4 border-b pb-2">
                    <i class="fas fa-boxes mr-2 text-primary-500"></i>
                    Control de Inventario
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

                    <!-- Stock Total -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Cantidad en Stock <span class="text-red-500">*</span>
                        </label>
                        <input type="number"
                               name="stock_total"
                               value="<?= $equipo['stock_total'] ?? 1 ?>"
                               min="0"
                               required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <p class="text-xs text-gray-500 mt-1">Unidades físicas disponibles</p>
                    </div>

                    <!-- Unidad de Medida -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Unidad de Medida
                        </label>
                        <select name="unidad_medida"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                            <option value="c/u" <?= ($equipo['unidad_medida'] ?? 'c/u') === 'c/u' ? 'selected' : '' ?>>c/u (Cada uno)</option>
                            <option value="unidad" <?= ($equipo['unidad_medida'] ?? '') === 'unidad' ? 'selected' : '' ?>>Unidad</option>
                            <option value="juego" <?= ($equipo['unidad_medida'] ?? '') === 'juego' ? 'selected' : '' ?>>Juego</option>
                            <option value="set" <?= ($equipo['unidad_medida'] ?? '') === 'set' ? 'selected' : '' ?>>Set</option>
                        </select>
                    </div>

                    <!-- Disponible (solo lectura) -->
                    <?php if ($equipo): ?>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Disponibles Ahora
                        </label>
                        <?php
                        // Calcular disponibles
                        $stmt = Database::getInstance()->query(
                            "SELECT COALESCE(SUM(ci.cantidad), 0) AS en_uso
                             FROM contrato_items ci
                             INNER JOIN contratos c ON c.id = ci.contrato_id
                             WHERE ci.equipo_id = ? AND c.estado = 'activo'",
                            [$equipo['id']]
                        );
                        $result = $stmt->fetch();
                        $enUso = $result['en_uso'] ?? 0;
                        $disponibles = ($equipo['stock_total'] ?? 0) - $enUso;
                        ?>
                        <div class="w-full px-4 py-2 border border-gray-200 rounded-lg bg-gray-50 text-lg font-bold <?= $disponibles <= 0 ? 'text-red-600' : 'text-green-600' ?>">
                            <?= $disponibles ?> / <?= $equipo['stock_total'] ?? 0 ?>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">
                            <?= $enUso ?> en uso, <?= $disponibles ?> libres
                        </p>
                    </div>
                    <?php endif; ?>

                </div>

                <?php if ($equipo): ?>
                <div class="mt-4 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                    <div class="flex items-start gap-3">
                        <i class="fas fa-info-circle text-blue-600 mt-1"></i>
                        <div class="text-sm text-blue-800">
                            <p class="font-semibold mb-1">💡 Ajustar Inventario</p>
                            <p>Modifica la <strong>Cantidad en Stock</strong> para reflejar compras nuevas, bajas por daño, o ajustes de inventario.</p>
                            <p class="mt-2"><strong>Ejemplo:</strong> Si compras 50 mezcladoras nuevas y actualmente tienes 1, cambia el stock a 51.</p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Valores de Alquiler -->
            <div class="mb-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4 border-b pb-2">
                    <i class="fas fa-dollar-sign mr-2 text-primary-500"></i>
                    Valores de Alquiler
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">

                    <!-- Valor Diario -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Valor Diario ($)
                        </label>
                        <input type="number"
                               name="valor_diario"
                               value="<?= $equipo['valor_diario'] ?? 0 ?>"
                               min="0"
                               step="0.01"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    </div>

                    <!-- Valor Semanal -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Valor Semanal ($)
                        </label>
                        <input type="number"
                               name="valor_semanal"
                               value="<?= $equipo['valor_semanal'] ?? 0 ?>"
                               min="0"
                               step="0.01"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    </div>

                    <!-- Valor Mensual -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Valor Mensual ($)
                        </label>
                        <input type="number"
                               name="valor_mensual"
                               value="<?= $equipo['valor_mensual'] ?? 0 ?>"
                               min="0"
                               step="0.01"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    </div>

                    <!-- Valor de Reposición -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Valor Reposición ($)
                        </label>
                        <input type="number"
                               name="valor_reposicion"
                               value="<?= $equipo['valor_reposicion'] ?? 0 ?>"
                               min="0"
                               step="0.01"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    </div>

                </div>
            </div>

            <!-- Características Adicionales -->
            <div class="mb-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4 border-b pb-2">
                    <i class="fas fa-list mr-2 text-primary-500"></i>
                    Características Adicionales
                </h3>

                <textarea name="caracteristicas"
                          rows="4"
                          placeholder="Características técnicas, especificaciones, accesorios incluidos, etc..."
                          class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"><?= htmlspecialchars($equipo['caracteristicas'] ?? '') ?></textarea>
            </div>

            <!-- Botones -->
            <div class="flex items-center justify-between pt-6 border-t border-gray-200">
                <a href="<?= APP_URL ?>/equipos"
                   class="inline-flex items-center gap-2 px-6 py-2 bg-gray-300 hover:bg-gray-400 text-gray-700 font-semibold rounded-lg transition">
                    <i class="fas fa-arrow-left"></i>
                    Cancelar
                </a>

                <button type="submit"
                        class="inline-flex items-center gap-2 bg-primary-500 hover:bg-primary-600 text-white font-bold py-2 px-6 rounded-lg shadow-lg transition">
                    <i class="fas fa-save"></i>
                    <?= $equipo ? 'Actualizar' : 'Guardar' ?> Equipo
                </button>
            </div>

        </form>

    </div>

</div>
