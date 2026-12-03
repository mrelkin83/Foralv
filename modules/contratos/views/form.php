<?php
$isEdit = isset($contrato['id']);
$formAction = $isEdit
    ? APP_URL . '/contratos/' . $contrato['id'] . '/update'
    : APP_URL . '/contratos/store';
?>

<div class="container mx-auto px-4 py-6">
    <!-- Header -->
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900">
            <?= $isEdit ? 'Editar Contrato' : 'Nuevo Contrato' ?>
        </h1>
        <p class="text-gray-600 mt-1">
            Complete los datos del contrato de arrendamiento
        </p>
    </div>

    <form method="POST" action="<?= $formAction ?>" id="contratoForm">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Columna Principal (2/3) -->
            <div class="lg:col-span-2 space-y-6">

                <!-- Datos del Contrato -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <i class="fas fa-file-contract text-primary-500"></i>
                        Datos del Contrato
                    </h2>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Número de Contrato -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Número de Contrato <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="numero" required
                                   value="<?= htmlspecialchars($contrato['numero'] ?? '') ?>"
                                   <?= $isEdit ? 'readonly' : '' ?>
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent <?= $isEdit ? 'bg-gray-100' : '' ?>">
                        </div>

                        <!-- Cliente -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Cliente <span class="text-red-500">*</span>
                            </label>
                            <select name="cliente_id" id="cliente_id" required
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="">Seleccione un cliente</option>
                                <?php foreach ($clientes as $cliente): ?>
                                    <option value="<?= $cliente['id'] ?>"
                                        <?= ($contrato['cliente_id'] ?? 0) == $cliente['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cliente['nombre']) ?> - <?= htmlspecialchars($cliente['numero_doc']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Fecha Inicio -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Fecha de Inicio <span class="text-red-500">*</span>
                            </label>
                            <input type="date" name="fecha_inicio" id="fecha_inicio" required
                                   value="<?= htmlspecialchars($contrato['fecha_inicio'] ?? date('Y-m-d')) ?>"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        </div>

                        <!-- Fecha Fin -->
                        <div id="fechaFinContainer">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Fecha de Fin <span class="text-red-500">*</span>
                            </label>
                            <input type="date" name="fecha_fin" id="fecha_fin" required
                                   value="<?= htmlspecialchars($contrato['fecha_fin'] ?? date('Y-m-d', strtotime('+8 days'))) ?>"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        </div>

                        <!-- Tipo de Duración -->
                        <div class="md:col-span-2">
                            <div class="flex items-center gap-3 bg-yellow-50 border border-yellow-200 rounded-lg p-3">
                                <input type="hidden" name="tipo_duracion" id="tipoDuracion" value="<?= htmlspecialchars($contrato['tipo_duracion'] ?? 'fijo') ?>">
                                <input type="checkbox" id="contratoIndefinido"
                                       class="w-5 h-5 text-primary-600 border-gray-300 rounded focus:ring-primary-500"
                                       <?= ($contrato['tipo_duracion'] ?? 'fijo') === 'indefinido' ? 'checked' : '' ?>
                                       onchange="toggleContratoIndefinido(this.checked)">
                                <label for="contratoIndefinido" class="text-sm font-medium text-yellow-800 cursor-pointer">
                                    <i class="fas fa-infinity mr-1"></i> Contrato Abierto / Indefinido
                                </label>
                            </div>
                            <p class="text-xs text-gray-500 mt-1" id="infoIndefinido" style="display: <?= ($contrato['tipo_duracion'] ?? 'fijo') === 'indefinido' ? 'block' : 'none' ?>">
                                <i class="fas fa-info-circle"></i> No se conoce la fecha exacta de devolución. Sobre los días estimados se cobra un abono inicial; al liquidar se cobra el excedente o se reembolsa la diferencia según los días reales de uso.
                            </p>
                        </div>

                        <!-- Días del contrato: fijo = calculado por fechas, indefinido = estimado por el cliente -->
                        <div class="md:col-span-2" id="duracionContainer">
                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-calendar-alt text-blue-600"></i>
                                    <span class="text-sm text-blue-900" id="duracionTexto">
                                        <span id="duracionLabel">Duración del contrato:</span> <strong id="diasContrato">8</strong> días
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="md:col-span-2 hidden" id="diasEstimadosContainer">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Días estimados por el cliente (para calcular el abono) <span class="text-red-500">*</span>
                            </label>
                            <input type="number" name="dias_estimados" id="diasEstimadosInput" min="1" step="1"
                                   value="<?= htmlspecialchars((string) ($contrato['dias_estimados'] ?? 10)) ?>"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   oninput="actualizarDiasContrato()">
                            <p class="text-xs text-gray-500 mt-1">
                                Ej.: "aprox. 10 días fundiendo vigas". El abono se calcula con este número; si al devolver se usaron más o menos días, se ajusta en la liquidación.
                            </p>
                        </div>

                        <!-- Observaciones -->
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Observaciones
                            </label>
                            <textarea name="observaciones" rows="3"
                                      class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"><?= htmlspecialchars($contrato['observaciones'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Equipos del Contrato -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                            <i class="fas fa-boxes text-primary-500"></i>
                            Equipos del Contrato
                        </h2>
                        <button type="button" onclick="agregarItem()"
                                class="bg-primary-500 hover:bg-primary-600 text-white px-4 py-2 rounded-lg font-semibold text-sm flex items-center gap-2 transition">
                            <i class="fas fa-plus"></i>
                            Agregar Equipo
                        </button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full" id="itemsTable">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Equipo</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Cant.</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Serial/Código</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Valor Unit.</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Total</th>
                                    <th class="px-3 py-2 text-center text-xs font-medium text-gray-500 uppercase">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="itemsBody">
                                <!-- Los items se agregan dinámicamente con JS -->
                            </tbody>
                            <tfoot class="bg-gray-50">
                                <tr>
                                    <td colspan="4" class="px-3 py-3 text-right font-bold text-gray-900">VALOR TOTAL:</td>
                                    <td class="px-3 py-3 font-bold text-primary-600 text-lg" id="valorTotal">$0</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <input type="hidden" name="items" id="itemsData">
                    <input type="hidden" name="valor_total" id="valorTotalInput">
                </div>

            </div>

            <!-- Sidebar (1/3) -->
            <div class="lg:col-span-1 space-y-6">
                <!-- Resumen -->
                <div class="bg-white rounded-lg shadow-md p-6 sticky top-6">
                    <h3 class="text-lg font-bold text-gray-900 mb-4">Resumen</h3>

                    <div class="space-y-3 mb-4">
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">Estado:</span>
                            <select name="estado" class="text-sm font-semibold px-2 py-1 rounded border border-gray-300">
                                <option value="activo" <?= ($contrato['estado'] ?? 'activo') === 'activo' ? 'selected' : '' ?>>Activo</option>
                                <option value="borrador" <?= ($contrato['estado'] ?? '') === 'borrador' ? 'selected' : '' ?>>Borrador</option>
                                <option value="finalizado" <?= ($contrato['estado'] ?? '') === 'finalizado' ? 'selected' : '' ?>>Finalizado</option>
                                <option value="cancelado" <?= ($contrato['estado'] ?? '') === 'cancelado' ? 'selected' : '' ?>>Cancelado</option>
                            </select>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">Total equipos:</span>
                            <span class="font-semibold" id="totalEquipos">0</span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">Total unidades:</span>
                            <span class="font-semibold" id="totalUnidades">0</span>
                        </div>
                    </div>

                    <div class="border-t pt-4">
                        <div class="flex justify-between items-center mb-4">
                            <span class="text-gray-900 font-bold">Valor Total:</span>
                            <span class="text-2xl font-bold text-primary-600" id="valorTotalSidebar">$0</span>
                        </div>

                        <?php if (!$isEdit): ?>
                        <!-- Forma de pago -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Forma de pago <span class="text-red-500">*</span>
                            </label>
                            <div class="grid grid-cols-1 gap-2" id="modalidadPago">
                                <?php foreach ([
                                    'completo' => ['Pago completo', 'fa-check-circle', 'Cobra el valor total ahora'],
                                    'abono' => ['Abono parcial', 'fa-hand-holding-usd', 'Cobra una parte, el resto queda como saldo'],
                                    'sin_anticipo' => ['Sin anticipo', 'fa-clock', 'Crédito: no cobra nada ahora'],
                                ] as $val => [$lbl, $ico, $desc]): ?>
                                <label class="flex items-center gap-3 p-3 border-2 border-gray-200 rounded-lg cursor-pointer min-h-[52px] has-[:checked]:border-primary-500 has-[:checked]:bg-primary-50">
                                    <input type="radio" name="modalidad_pago" value="<?= $val ?>" <?= $val === 'completo' ? 'checked' : '' ?>
                                           class="w-5 h-5 text-primary-500" onchange="actualizarModalidad()">
                                    <i class="fas <?= $ico ?> text-primary-500"></i>
                                    <span class="text-sm">
                                        <span class="block font-semibold text-gray-900"><?= $lbl ?></span>
                                        <span class="block text-xs text-gray-500"><?= $desc ?></span>
                                    </span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                            <p class="text-xs text-gray-500 mt-2" id="avisoAutorizacion" style="display:none">
                                <i class="fas fa-user-check"></i> Quedará registrado que usted autorizó esta forma de pago.
                            </p>
                        </div>

                        <!-- Valor del abono (solo abono parcial) -->
                        <div class="mb-4" id="abonoWrap" style="display:none">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Valor del abono (COP) <span class="text-red-500">*</span>
                            </label>
                            <input type="number" name="valor_abono" id="valorAbonoInput" min="1" step="1" inputmode="numeric"
                                   placeholder="Ej: 100000"
                                   class="w-full px-3 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 text-base"
                                   oninput="actualizarModalidad()">
                            <div class="flex justify-between text-sm mt-2">
                                <span class="text-gray-600">Saldo resultante:</span>
                                <span class="font-bold text-red-600" id="saldoResultante">$0</span>
                            </div>
                            <p class="text-xs text-red-600 mt-1" id="abonoError" style="display:none"></p>
                        </div>

                        <!-- Método de Pago (solo si hay dinero: completo o abono) -->
                        <div class="mb-4" id="metodoPagoWrap">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Método de Pago <span class="text-red-500">*</span>
                            </label>
                            <select name="metodo_pago" id="metodoPagoSelect" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 text-sm">
                                <option value="efectivo">Efectivo</option>
                                <option value="nequi">Nequi</option>
                                <option value="daviplata">Daviplata</option>
                                <option value="bre-b">Bre-B (Llaves de Bre-B)</option>
                                <option value="transferencia">Transferencia</option>
                                <option value="cheque">Cheque</option>
                                <option value="otro">Otro</option>
                            </select>
                        </div>
                        <?php endif; ?>

                        <button type="submit"
                                class="w-full bg-primary-500 hover:bg-primary-600 text-white py-3 rounded-lg font-bold transition flex items-center justify-center gap-2">
                            <i class="fas fa-save"></i>
                            <?= $isEdit ? 'Actualizar Contrato' : 'Guardar Contrato' ?>
                        </button>

                        <a href="<?= APP_URL ?>/contratos"
                           class="w-full mt-2 bg-gray-500 hover:bg-gray-600 text-white py-3 rounded-lg font-bold transition flex items-center justify-center gap-2">
                            <i class="fas fa-times"></i>
                            Cancelar
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
// Datos de equipos disponibles
const equiposDisponibles = <?= json_encode($equipos) ?>;
let itemCounter = 0;
const items = [];
let contratoIndefinido = <?= ($contrato['tipo_duracion'] ?? 'fijo') === 'indefinido' ? 'true' : 'false' ?>;

// Toggle contrato indefinido
function toggleContratoIndefinido(checked) {
    contratoIndefinido = checked;
    document.getElementById('tipoDuracion').value = checked ? 'indefinido' : 'fijo';

    const fechaFinContainer = document.getElementById('fechaFinContainer');
    const infoIndefinido = document.getElementById('infoIndefinido');
    const fechaFinInput = document.getElementById('fecha_fin');
    const diasEstimadosContainer = document.getElementById('diasEstimadosContainer');
    const diasEstimadosInput = document.getElementById('diasEstimadosInput');

    if (checked) {
        fechaFinContainer.style.display = 'none';
        infoIndefinido.style.display = 'block';
        diasEstimadosContainer.classList.remove('hidden');
        fechaFinInput.removeAttribute('required');
        fechaFinInput.value = '';
        diasEstimadosInput.setAttribute('required', 'required');
        document.getElementById('duracionLabel').textContent = 'Días estimados (abono inicial):';
    } else {
        fechaFinContainer.style.display = '';
        infoIndefinido.style.display = 'none';
        diasEstimadosContainer.classList.add('hidden');
        fechaFinInput.setAttribute('required', 'required');
        diasEstimadosInput.removeAttribute('required');
        document.getElementById('duracionLabel').textContent = 'Duración del contrato:';
        if (!fechaFinInput.value) {
            const def = new Date();
            def.setDate(def.getDate() + 8);
            fechaFinInput.value = def.toISOString().split('T')[0];
        }
    }

    actualizarDiasContrato();
}

// Recalcula todos los items (útil cuando cambia el tipo)
function recalcularTodosLosItems() {
    Object.keys(items).forEach(itemId => {
        if (items[itemId]) {
            calcularTotalItem(itemId);
        }
    });
}

// Agregar item
function agregarItem() {
    const itemId = ++itemCounter;

    const row = document.createElement('tr');
    row.id = `item-${itemId}`;
    row.className = 'border-b';
    row.innerHTML = `
        <td class="px-3 py-2">
            <div class="relative">
                <input type="text"
                       id="equipo-search-${itemId}"
                       placeholder="🔍 Buscar equipo..."
                       class="w-full px-3 py-2 border border-gray-300 rounded text-sm focus:ring-2 focus:ring-primary-500"
                       autocomplete="off"
                       oninput="buscarEquipo(${itemId}, this.value)"
                       onfocus="mostrarResultados(${itemId})">
                <div id="resultados-${itemId}" class="hidden fixed bg-white border border-gray-300 rounded-lg shadow-xl overflow-y-auto" style="z-index:100"></div>
            </div>
            <input type="text"
                   id="descripcion-manual-${itemId}"
                   placeholder="O escriba descripción manual..."
                   class="w-full px-2 py-1 border border-gray-300 rounded text-sm mt-1"
                   onchange="actualizarDescripcion(${itemId}, this.value)">
        </td>
        <td class="px-3 py-2">
            <input type="number" value="1" min="1"
                   id="cantidad-${itemId}"
                   class="w-20 px-2 py-1 border border-gray-300 rounded text-sm"
                   onchange="actualizarCantidad(${itemId}, this.value)">
        </td>
        <td class="px-3 py-2">
            <input type="text"
                   id="serial-${itemId}"
                   class="w-full px-2 py-1 border border-gray-300 rounded text-sm"
                   onchange="actualizarSerial(${itemId}, this.value)">
        </td>
        <td class="px-3 py-2">
            <input type="number" step="0.01"
                   id="valor-unitario-${itemId}"
                   class="w-24 px-2 py-1 border border-gray-300 rounded text-sm"
                   onchange="actualizarValorUnitario(${itemId}, this.value)">
        </td>
        <td class="px-3 py-2">
            <span class="font-semibold text-sm" id="total-${itemId}">$0</span>
        </td>
        <td class="px-3 py-2 text-center">
            <button type="button" onclick="eliminarItem(${itemId})"
                    class="text-red-600 hover:text-red-800">
                <i class="fas fa-trash"></i>
            </button>
        </td>
    `;

    document.getElementById('itemsBody').appendChild(row);

    // Inicializar item
    items[itemId] = {
        id: itemId,
        equipo_id: null,
        descripcion: '',
        cantidad: 1,
        serial_codigo: '',
        valor_unitario: 0,
        valor_total: 0
    };
}

// Buscar equipos en tiempo real
function buscarEquipo(itemId, query) {
    const resultadosDiv = document.getElementById(`resultados-${itemId}`);

    if (!query || query.length < 2) {
        resultadosDiv.classList.add('hidden');
        return;
    }

    const queryLower = query.toLowerCase();
    const resultados = equiposDisponibles.filter(e =>
        e.nombre.toLowerCase().includes(queryLower)
    );

    if (resultados.length === 0) {
        resultadosDiv.innerHTML = '<div class="px-4 py-3 text-base text-gray-500">No se encontraron equipos</div>';
        resultadosDiv.classList.remove('hidden');
        posicionarResultados(itemId);
        return;
    }

    resultadosDiv.innerHTML = resultados.map(equipo => {
        const disponible = (equipo.stock_total || 0) - (equipo.en_uso || 0);
        const stockColor = disponible <= 0 ? 'text-red-600' : disponible <= 5 ? 'text-yellow-600' : 'text-green-600';
        return `
        <div class="px-4 py-3 min-h-[48px] hover:bg-primary-50 cursor-pointer border-b"
             onclick="seleccionarEquipo(${itemId}, ${equipo.id})">
            <div class="font-semibold text-base break-words">${equipo.nombre}</div>
            <div class="text-sm text-gray-600">
                <span class="text-primary-600 font-bold">$${parseFloat(equipo.valor_diario || 0).toLocaleString('es-CO')}/día</span>
                <span class="${stockColor} ml-2">• Disponible: ${Math.max(0, disponible)} / ${equipo.stock_total || 0}</span>
            </div>
        </div>
    `}).join('');

    resultadosDiv.classList.remove('hidden');
    posicionarResultados(itemId);
}

function mostrarResultados(itemId) {
    const input = document.getElementById(`equipo-search-${itemId}`);
    if (input.value.length >= 2) {
        buscarEquipo(itemId, input.value);
    }
}

function seleccionarEquipo(itemId, equipoId) {
    const equipo = equiposDisponibles.find(e => e.id == equipoId);
    if (!equipo) return;

    // Actualizar input de búsqueda
    document.getElementById(`equipo-search-${itemId}`).value = equipo.nombre;

    // Ocultar resultados
    document.getElementById(`resultados-${itemId}`).classList.add('hidden');

    // Cargar datos del equipo
    items[itemId].equipo_id = equipo.id;
    items[itemId].descripcion = equipo.nombre;
    items[itemId].valor_unitario = parseFloat(equipo.valor_diario || 0);

    // Actualizar campo de valor unitario
    document.getElementById(`valor-unitario-${itemId}`).value = equipo.valor_diario || 0;

    calcularTotalItem(itemId);
}

// Cerrar resultados al hacer clic fuera
document.addEventListener('click', function(e) {
    const target = e.target;
    if (!target.closest('[id^="equipo-search-"]') && !target.closest('[id^="resultados-"]')) {
        document.querySelectorAll('[id^="resultados-"]').forEach(div => {
            div.classList.add('hidden');
        });
    }
});

// Posicionar el desplegable con position:fixed para escapar del overflow-x-auto
function posicionarResultados(itemId) {
    const input = document.getElementById(`equipo-search-${itemId}`);
    const div = document.getElementById(`resultados-${itemId}`);
    if (!input || !div) return;

    const vw = window.innerWidth;
    const vh = window.innerHeight;
    const movil = vw < 640;
    const rect = input.getBoundingClientRect();

    // Ancho y posición horizontal
    let left, width;
    if (movil) {
        left = 8;
        width = vw - 16;
    } else {
        width = Math.min(Math.max(rect.width, 420), vw - 16);
        left = rect.left;
        if (left + width > vw - 8) left = vw - 8 - width;
        if (left < 8) left = 8;
    }

    // Espacio vertical disponible (descontando la tab bar móvil si es visible)
    const tabbar = document.getElementById('fv-tabbar');
    const tabbarAlto = (tabbar && getComputedStyle(tabbar).display !== 'none')
        ? tabbar.getBoundingClientRect().height : 0;
    const abajo = vh - tabbarAlto - rect.bottom - 8;
    const arriba = rect.top - 8;
    const hacerArriba = abajo < 220 && arriba > abajo;

    const tope = movil ? vh * 0.6 : 420;
    const espacio = hacerArriba ? arriba : abajo;
    const maxH = Math.max(120, Math.min(espacio, tope));

    div.style.position = 'fixed';
    div.style.left = `${left}px`;
    div.style.width = `${width}px`;
    div.style.maxHeight = `${maxH}px`;
    div.style.zIndex = '100';
    if (hacerArriba) {
        div.style.top = 'auto';
        div.style.bottom = `${vh - rect.top + 4}px`;
    } else {
        div.style.bottom = 'auto';
        div.style.top = `${rect.bottom + 4}px`;
    }
}

function reposicionarVisibles() {
    document.querySelectorAll('[id^="resultados-"]:not(.hidden)').forEach(div => {
        posicionarResultados(div.id.replace('resultados-', ''));
    });
}

window.addEventListener('resize', reposicionarVisibles);
window.addEventListener('scroll', reposicionarVisibles, true);

// Escape cierra los desplegables
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('[id^="resultados-"]').forEach(div => div.classList.add('hidden'));
    }
});

function actualizarDescripcion(itemId, valor) {
    items[itemId].descripcion = valor;
}

function actualizarCantidad(itemId, valor) {
    items[itemId].cantidad = parseInt(valor) || 1;
    calcularTotalItem(itemId);
}

function actualizarSerial(itemId, valor) {
    items[itemId].serial_codigo = valor;
}

function actualizarValorUnitario(itemId, valor) {
    items[itemId].valor_unitario = parseFloat(valor) || 0;
    calcularTotalItem(itemId);
}

function calcularTotalItem(itemId) {
    const item = items[itemId];
    const diasContrato = calcularDiasContrato();

    // Para indefinido, este total es el ABONO estimado (se ajusta al liquidar
    // según los días reales de uso). Para fijo, es el valor final.
    item.valor_total = item.cantidad * item.valor_unitario * diasContrato;
    document.getElementById(`total-${itemId}`).textContent =
        `$${item.valor_total.toLocaleString('es-CO', {minimumFractionDigits: 0})}` + (contratoIndefinido ? ' (abono)' : '');

    calcularTotales();
}

// Días a usar para el cálculo: estimados (indefinido) o entre fechas (fijo)
function calcularDiasContrato() {
    if (contratoIndefinido) {
        const input = document.getElementById('diasEstimadosInput');
        const dias = parseInt(input ? input.value : '', 10);
        return (dias > 0) ? dias : 1;
    }

    const fechaInicio = document.getElementById('fecha_inicio').value;
    const fechaFin = document.getElementById('fecha_fin').value;

    if (!fechaInicio || !fechaFin) return 8;

    const inicio = new Date(fechaInicio);
    const fin = new Date(fechaFin);

    const diferencia = fin - inicio;
    const dias = Math.ceil(diferencia / (1000 * 60 * 60 * 24)) + 1;

    return dias > 0 ? dias : 1;
}

// Actualizar días del contrato cuando cambian las fechas o los días estimados
function actualizarDiasContrato() {
    const dias = calcularDiasContrato();
    document.getElementById('diasContrato').textContent = dias;
    recalcularTodosLosItems();
}

function calcularTotales() {
    let totalGeneral = 0;
    let totalEquipos = 0;
    let totalUnidades = 0;

    Object.values(items).forEach(item => {
        if (item) {
            totalGeneral += item.valor_total || 0;
            totalEquipos++;
            totalUnidades += item.cantidad;
        }
    });

    const sufijo = contratoIndefinido ? ' (abono inicial)' : '';
    document.getElementById('valorTotal').textContent =
        `$${totalGeneral.toLocaleString('es-CO', {minimumFractionDigits: 0})}` + sufijo;
    document.getElementById('valorTotalSidebar').textContent =
        `$${totalGeneral.toLocaleString('es-CO', {minimumFractionDigits: 0})}` + sufijo;
    document.getElementById('totalEquipos').textContent = totalEquipos;
    document.getElementById('totalUnidades').textContent = totalUnidades;
    document.getElementById('valorTotalInput').value = totalGeneral;
    actualizarModalidad();
}

// ── Forma de pago (solo al crear) ──
function formatoCOP(n) {
    return '$' + (n || 0).toLocaleString('es-CO', {maximumFractionDigits: 0});
}

// Devuelve true si la forma de pago es válida; actualiza la UI en vivo
function actualizarModalidad() {
    const radio = document.querySelector('input[name="modalidad_pago"]:checked');
    if (!radio) return true; // modo edición: no hay selector
    const modalidad = radio.value;
    const total = parseFloat(document.getElementById('valorTotalInput').value) || 0;
    const abonoInput = document.getElementById('valorAbonoInput');
    const metodo = document.getElementById('metodoPagoSelect');
    const err = document.getElementById('abonoError');
    let ok = true;

    document.getElementById('abonoWrap').style.display = modalidad === 'abono' ? '' : 'none';
    document.getElementById('avisoAutorizacion').style.display = modalidad === 'completo' ? 'none' : '';
    document.getElementById('metodoPagoWrap').style.display = modalidad === 'sin_anticipo' ? 'none' : '';
    // Sin dinero no se envía ni se exige el método de pago
    metodo.disabled = modalidad === 'sin_anticipo';
    abonoInput.disabled = modalidad !== 'abono';

    err.style.display = 'none';
    if (modalidad === 'abono') {
        const abono = parseFloat(abonoInput.value) || 0;
        document.getElementById('saldoResultante').textContent = formatoCOP(Math.max(total - abono, 0));
        if (abonoInput.value !== '' && (abono <= 0 || abono >= total)) {
            err.textContent = 'El abono debe ser mayor a $0 y menor al valor total (' + formatoCOP(total) + ').';
            err.style.display = '';
        }
        ok = abono > 0 && abono < total;
    }
    return ok;
}


function eliminarItem(itemId) {
    if (confirm('¿Eliminar este equipo del contrato?')) {
        document.getElementById(`item-${itemId}`).remove();
        delete items[itemId];
        calcularTotales();
    }
}

// Validar y enviar formulario
document.getElementById('contratoForm').addEventListener('submit', function(e) {
    e.preventDefault();

    // Validar que haya al menos un item
    const itemsValidos = Object.values(items).filter(item =>
        item && (item.descripcion || item.equipo_id)
    );

    if (itemsValidos.length === 0) {
        alert('Debe agregar al menos un equipo al contrato');
        return;
    }

    if (!actualizarModalidad()) {
        alert('Revise el valor del abono: debe ser mayor a $0 y menor al valor total.');
        return;
    }

    // Serializar items
    document.getElementById('itemsData').value = JSON.stringify(itemsValidos);

    // Enviar formulario
    this.submit();
});

// Agregar listeners a las fechas para recalcular cuando cambien
document.getElementById('fecha_inicio').addEventListener('change', actualizarDiasContrato);
document.getElementById('fecha_fin').addEventListener('change', actualizarDiasContrato);

// Inicializar estado según tipo de duración
if (contratoIndefinido) {
    toggleContratoIndefinido(true);
} else {
    actualizarDiasContrato();
}

// Agregar primer item automáticamente
agregarItem();
</script>
