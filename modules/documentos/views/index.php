<div class="container mx-auto px-4 py-6">
    <!-- Header -->
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900">Generación de Documentos</h1>
        <p class="text-gray-600 mt-1">
            Genere contratos, actas de entrega y pagarés en formato PDF
        </p>
    </div>

    <!-- Filtros Avanzados -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-6 border border-gray-100">
        <form method="GET" action="<?= APP_URL ?>/documentos" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <!-- Búsqueda General -->
            <div class="md:col-span-1">
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Buscar</label>
                <div class="relative">
                    <input type="text" name="buscar" value="<?= htmlspecialchars($buscar ?? '') ?>"
                           placeholder="Número o cliente..."
                           class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-primary-500 focus:border-primary-500 text-sm">
                    <div class="absolute left-3 top-2.5 text-gray-400 text-sm">
                        <i class="fas fa-search"></i>
                    </div>
                </div>
            </div>

            <!-- Por Fecha -->
            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Fecha Creación</label>
                <input type="date" name="fecha" value="<?= htmlspecialchars($fecha ?? '') ?>"
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-primary-500 focus:border-primary-500 text-sm">
            </div>

            <!-- Por Jornada -->
            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Jornada</label>
                <select name="jornada" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-primary-500 focus:border-primary-500 text-sm">
                    <option value="">Cualquier jornada</option>
                    <option value="mañana" <?= ($jornada ?? '') === 'mañana' ? 'selected' : '' ?>>Mañana (06:00 - 12:00)</option>
                    <option value="tarde" <?= ($jornada ?? '') === 'tarde' ? 'selected' : '' ?>>Tarde (12:00 - 18:00)</option>
                    <option value="noche" <?= ($jornada ?? '') === 'noche' ? 'selected' : '' ?>>Noche (18:00 - 06:00)</option>
                </select>
            </div>

            <!-- Por Creador -->
            <div class="flex items-end gap-2">
                <div class="flex-1">
                    <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Creado por</label>
                    <select name="creador_rol" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-primary-500 focus:border-primary-500 text-sm">
                        <option value="">Cualquier rol</option>
                        <option value="admin" <?= ($creador_rol ?? '') === 'admin' ? 'selected' : '' ?>>Administrador</option>
                        <option value="operador" <?= ($creador_rol ?? '') === 'operador' ? 'selected' : '' ?>>Operador</option>
                    </select>
                </div>
                <button type="submit" class="bg-primary-500 hover:bg-primary-600 text-white px-4 py-2 rounded-lg font-bold transition h-[38px]">
                    Filtrar
                </button>
                <a href="<?= APP_URL ?>/documentos" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg font-bold transition h-[38px] flex items-center">
                    <i class="fas fa-redo-alt"></i>
                </a>
            </div>
        </form>
    </div>

    <div class="grid grid-cols-1 gap-6">

        <!-- ════════════════════════════════════════════════════════════ -->
        <!-- CONTRATOS Y ACTAS -->
        <!-- ════════════════════════════════════════════════════════════ -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center gap-2">
                <i class="fas fa-file-contract text-primary-500"></i>
                Listado de Contratos Activos
                <span class="text-xs font-normal text-gray-400 ml-2 italic">(Ordenados por más recientes)</span>
            </h2>

            <?php if (empty($contratos)): ?>
                <div class="text-center py-12 text-gray-500 border-2 border-dashed border-gray-100 rounded-xl">
                    <i class="fas fa-search text-5xl mb-4 opacity-20"></i>
                    <p class="text-lg">No se encontraron contratos con los criterios seleccionados</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 max-h-[700px] overflow-y-auto p-1">
                    <?php foreach ($contratos as $contrato): ?>
                        <div class="contrato-item border border-gray-200 rounded-lg p-4 hover:border-primary-300 transition shadow-sm bg-gray-50">
                            <div class="flex justify-between items-start mb-3">
                                <div>
                                    <h3 class="font-bold text-gray-900 contrato-numero"><?= htmlspecialchars($contrato['numero']) ?></h3>
                                    <p class="text-sm text-gray-600 contrato-cliente font-medium"><?= htmlspecialchars($contrato['cliente_nombre']) ?></p>
                                    
                                    <div class="mt-2 space-y-1">
                                        <div class="flex items-center gap-2">
                                            <span class="text-[10px] bg-gray-200 text-gray-600 px-1.5 py-0.5 rounded font-bold uppercase">
                                                <?= htmlspecialchars($contrato['creador_rol'] ?? 'S/R') ?>
                                            </span>
                                            <span class="text-[10px] text-gray-400">
                                                Por: <?= htmlspecialchars($contrato['creador_nombre'] ?? 'Sistema') ?>
                                            </span>
                                        </div>
                                        <p class="text-[10px] text-gray-500 font-bold uppercase tracking-tighter">
                                            <i class="far fa-clock mr-1"></i>
                                            <?= date('d/m/Y h:i A', strtotime($contrato['created_at'])) ?>
                                        </p>
                                    </div>
                                </div>
                                <span class="text-sm font-semibold text-primary-600">
                                    $<?= number_format($contrato['valor_total'], 0, ',', '.') ?>
                                </span>
                            </div>

                            <div class="grid grid-cols-2 gap-2 mt-4">
                                <!-- Generar Contrato -->
                                <form method="POST" action="<?= APP_URL ?>/documentos/generar-contrato" target="_blank">
                                    <input type="hidden" name="contrato_id" value="<?= $contrato['id'] ?>">
                                    <button type="submit"
                                            class="w-full bg-blue-500 hover:bg-blue-600 text-white text-xs font-semibold py-2 px-2 rounded transition flex items-center justify-center gap-1">
                                        <i class="fas fa-file-contract"></i>
                                        Contrato
                                    </button>
                                </form>

                                <!-- Generar Acta -->
                                <form method="POST" action="<?= APP_URL ?>/documentos/generar-acta" target="_blank">
                                    <input type="hidden" name="contrato_id" value="<?= $contrato['id'] ?>">
                                    <button type="submit"
                                            class="w-full bg-green-500 hover:bg-green-600 text-white text-xs font-semibold py-2 px-2 rounded transition flex items-center justify-center gap-1">
                                        <i class="fas fa-clipboard-check"></i>
                                        Acta
                                    </button>
                                </form>

                                <!-- Generar Pagaré -->
                                <form method="POST" action="<?= APP_URL ?>/documentos/generar-pagare" target="_blank">
                                    <input type="hidden" name="contrato_id" value="<?= $contrato['id'] ?>">
                                    <button type="submit"
                                            class="w-full bg-purple-500 hover:bg-purple-600 text-white text-xs font-semibold py-2 px-2 rounded transition flex items-center justify-center gap-1">
                                        <i class="fas fa-money-check-alt"></i>
                                        Pagaré
                                    </button>
                                </form>

                                <!-- Generar Carta de Instrucciones -->
                                <form method="POST" action="<?= APP_URL ?>/documentos/generar-carta" target="_blank">
                                    <input type="hidden" name="contrato_id" value="<?= $contrato['id'] ?>">
                                    <button type="submit"
                                            class="w-full bg-orange-500 hover:bg-orange-600 text-white text-xs font-semibold py-2 px-2 rounded transition flex items-center justify-center gap-1">
                                        <i class="fas fa-file-signature"></i>
                                        Carta
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- ════════════════════════════════════════════════════════════ -->
    <!-- INFORMACIÓN ADICIONAL -->
    <!-- ════════════════════════════════════════════════════════════ -->
    <div class="mt-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">

        <!-- Info: Contratos -->
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
            <div class="flex items-start gap-3">
                <i class="fas fa-file-contract text-blue-600 text-2xl"></i>
                <div>
                    <h3 class="font-bold text-blue-900">Contratos</h3>
                    <p class="text-sm text-blue-800 mt-1">
                        Establece los términos legales del arrendamiento entre FORALV y el cliente.
                    </p>
                </div>
            </div>
        </div>

        <!-- Info: Actas -->
        <div class="bg-green-50 border border-green-200 rounded-lg p-4">
            <div class="flex items-start gap-3">
                <i class="fas fa-clipboard-check text-green-600 text-2xl"></i>
                <div>
                    <h3 class="font-bold text-green-900">Actas de Entrega</h3>
                    <p class="text-sm text-green-800 mt-1">
                        Certifica el estado físico de los equipos al momento de la entrega al cliente.
                    </p>
                </div>
            </div>
        </div>

        <!-- Info: Pagarés -->
        <div class="bg-purple-50 border border-purple-200 rounded-lg p-4">
            <div class="flex items-start gap-3">
                <i class="fas fa-money-check-alt text-purple-600 text-2xl"></i>
                <div>
                    <h3 class="font-bold text-purple-900">Pagarés</h3>
                    <p class="text-sm text-purple-800 mt-1">
                        Título valor que sirve como respaldo económico y garantía de pago del contrato.
                    </p>
                </div>
            </div>
        </div>

        <!-- Info: Cartas -->
        <div class="bg-orange-50 border border-orange-200 rounded-lg p-4">
            <div class="flex items-start gap-3">
                <i class="fas fa-file-signature text-orange-600 text-2xl"></i>
                <div>
                    <h3 class="font-bold text-orange-900">Cartas de Instrucciones</h3>
                    <p class="text-sm text-orange-800 mt-1">
                        Documento que detalla cómo debe ser diligenciado y hecho efectivo el pagaré adjunto.
                    </p>
                </div>
            </div>
        </div>

    </div>
</div>
