<!-- Formulario de Cuenta de Cobro Mejorado -->
<div class="max-w-7xl mx-auto">
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="bg-gradient-to-r from-primary-500 to-primary-600 px-6 py-4">
            <h2 class="text-xl font-bold text-white">
                <i class="fas fa-file-invoice-dollar mr-2"></i>Nueva Cuenta de Cobro
            </h2>
        </div>

        <form method="POST" action="<?= APP_URL ?>/cuentas-cobro/store" id="formCuenta" class="p-6">

            <!-- Datos del Encabezado -->
            <div class="bg-gray-50 p-4 rounded-lg mb-6 border border-gray-200">
                <h3 class="text-lg font-bold text-gray-900 border-b pb-2 mb-4">
                    <i class="fas fa-info-circle mr-2 text-primary-500"></i>Datos del Encabezado
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- Contrato -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Contrato (Lista o Manual)</label>
                        <div class="space-y-2">
                            <select name="contrato_id" id="contrato_id" 
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                                <option value="">-- Seleccionar de la lista --</option>
                                <?php foreach ($contratos as $c): ?>
                                    <option value="<?= $c['id'] ?>" data-cliente-id="<?= $c['cliente_id'] ?>">
                                        <?= htmlspecialchars($c['numero']) ?> - <?= htmlspecialchars($c['cliente_nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="flex items-center gap-2">
                                <span class="text-xs text-gray-500 font-medium">O ingresarlo manualmente:</span>
                                <input type="text" name="contrato_numero_manual" id="contrato_numero_manual" 
                                       placeholder="Ej: FORALV-2026-XXX"
                                       class="flex-1 px-3 py-1 text-sm border border-gray-300 rounded focus:ring-1 focus:ring-primary-500">
                            </div>
                        </div>
                    </div>

                    <!-- Cliente (Obligatorio) -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Cliente <span class="text-red-500">*</span></label>
                        <select name="cliente_id" id="cliente_id" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                            <option value="">-- Seleccione el cliente --</option>
                            <?php foreach ($clientes as $cl): ?>
                                <option value="<?= $cl['id'] ?>"><?= htmlspecialchars($cl['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="text-xs text-gray-500 mt-1 italic">Se autoselecciona si elige un contrato de la lista</p>
                    </div>

                    <!-- Ciudad y Fecha -->
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Ciudad</label>
                            <input type="text" name="ciudad" id="ciudad" value="Arauca" required
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Fecha Emisión</label>
                            <input type="date" name="fecha_emision" id="fecha_emision" value="<?= date('Y-m-d') ?>" required
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Items de la Cuenta de Cobro -->
            <div class="mb-6">
                <h3 class="text-lg font-bold text-gray-900 border-b pb-2 mb-4">
                    <i class="fas fa-list mr-2 text-primary-500"></i>Items de la Cuenta de Cobro
                </h3>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm border-collapse" id="tablaItems">
                        <thead class="bg-gray-100 border-b">
                            <tr>
                                <th class="px-2 py-3 text-left w-10">#</th>
                                <th class="px-2 py-3 text-left">Descripción del Equipo/Servicio</th>
                                <th class="px-2 py-3 text-right w-32">Valor/Día</th>
                                <th class="px-2 py-3 text-center w-20">Cant.</th>
                                <th class="px-2 py-3 text-center w-40">Desde</th>
                                <th class="px-2 py-3 text-center w-40">Hasta</th>
                                <th class="px-2 py-3 text-center w-20">Días</th>
                                <th class="px-2 py-3 text-right w-32">Total</th>
                                <th class="px-2 py-3 w-10"></th>
                            </tr>
                        </thead>
                        <tbody id="itemsBody" class="divide-y">
                            <!-- Los items se agregan dinámicamente con JS -->
                        </tbody>
                        <tfoot class="bg-primary-500 text-white font-bold">
                            <tr>
                                <td colspan="7" class="px-4 py-3 text-right text-lg">VALOR TOTAL:</td>
                                <td class="px-2 py-3 text-right text-lg" id="totalGeneral">$ 0</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="flex justify-between items-start mt-4">
                    <button type="button" onclick="agregarItem()" 
                            class="bg-green-500 hover:bg-green-600 text-white font-semibold py-2 px-6 rounded-lg transition flex items-center gap-2">
                        <i class="fas fa-plus-circle"></i> Agregar Item
                    </button>
                    
                    <div class="w-full max-w-md space-y-3">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Total en Letras</label>
                            <input type="text" name="total_letras" id="total_letras" readonly
                                   class="w-full px-4 py-2 bg-gray-100 border border-gray-300 rounded-lg font-bold text-sm text-primary-700">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Concepto Adicional (Opcional)</label>
                            <textarea name="concepto_adicional" rows="2" placeholder="Notas que aparecerán en el documento..."
                                      class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 text-sm"></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Campo oculto para enviar los items como JSON -->
            <input type="hidden" name="items_json" id="items_json">

            <!-- Botones de Acción -->
            <div class="flex items-center justify-between pt-6 border-t border-gray-200">
                <a href="<?= APP_URL ?>/cuentas-cobro"
                   class="inline-flex items-center gap-2 px-6 py-2 bg-gray-300 hover:bg-gray-400 text-gray-700 font-semibold rounded-lg transition">
                    <i class="fas fa-arrow-left"></i> Volver al listado
                </a>
                <button type="submit"
                        class="inline-flex items-center gap-2 bg-primary-600 hover:bg-primary-700 text-white font-bold py-3 px-8 rounded-lg shadow-lg transition transform hover:scale-105">
                    <i class="fas fa-save"></i> Generar Cuenta de Cobro
                </button>
            </div>

        </form>
    </div>
</div>

<script>
let itemCounter = 0;

// Sincronizar contrato y cliente
document.getElementById('contrato_id').addEventListener('change', function() {
    const option = this.options[this.selectedIndex];
    if (option.value) {
        const clienteId = option.getAttribute('data-cliente-id');
        document.getElementById('cliente_id').value = clienteId;
        // Limpiar el manual si se elige de la lista
        document.getElementById('contrato_numero_manual').value = '';
    }
});

document.getElementById('contrato_numero_manual').addEventListener('input', function() {
    if (this.value.trim() !== '') {
        // Deseleccionar el combo si se escribe manualmente
        document.getElementById('contrato_id').value = '';
    }
});

function agregarItem() {
    itemCounter++;
    const tr = document.createElement('tr');
    tr.id = 'item-' + itemCounter;
    tr.className = "hover:bg-gray-50 transition";
    tr.innerHTML = `
        <td class="px-2 py-3 text-gray-500 font-medium">${itemCounter}</td>
        <td class="px-2 py-3">
            <input type="text" class="w-full px-3 py-2 border border-gray-300 rounded focus:ring-1 focus:ring-primary-500" 
                   placeholder="Descripción del equipo o servicio" required data-field="descripcion">
        </td>
        <td class="px-2 py-3">
            <input type="number" class="w-full px-3 py-2 border border-gray-300 rounded text-right font-semibold" 
                   value="0" min="0" step="0.01" data-field="valor_dia" oninput="calcularFila(${itemCounter})">
        </td>
        <td class="px-2 py-3">
            <input type="number" class="w-full px-3 py-2 border border-gray-300 rounded text-center" 
                   value="1" min="1" data-field="cantidad" oninput="calcularFila(${itemCounter})">
        </td>
        <td class="px-2 py-3">
            <input type="date" class="w-full px-3 py-2 border border-gray-300 rounded text-xs" 
                   data-field="fecha_desde" onchange="calcularFila(${itemCounter})">
        </td>
        <td class="px-2 py-3">
            <input type="date" class="w-full px-3 py-2 border border-gray-300 rounded text-xs" 
                   data-field="fecha_hasta" onchange="calcularFila(${itemCounter})">
        </td>
        <td class="px-2 py-3 text-center font-bold text-primary-600" data-dias>0</td>
        <td class="px-2 py-3 text-right font-bold text-gray-900" data-total>$ 0</td>
        <td class="px-2 py-3 text-center">
            <button type="button" onclick="eliminarItem(${itemCounter})" class="text-red-500 hover:text-red-700 transition">
                <i class="fas fa-times-circle text-lg"></i>
            </button>
        </td>
    `;
    document.getElementById('itemsBody').appendChild(tr);
}

function calcularFila(id) {
    const row = document.getElementById('item-' + id);
    if (!row) return;

    const valorDia = parseFloat(row.querySelector('[data-field="valor_dia"]').value) || 0;
    const cantidad = parseInt(row.querySelector('[data-field="cantidad"]').value) || 1;
    const desde = row.querySelector('[data-field="fecha_desde"]').value;
    const hasta = row.querySelector('[data-field="fecha_hasta"]').value;

    let dias = 0;
    if (desde && hasta) {
        const d1 = new Date(desde);
        const d2 = new Date(hasta);
        const diff = d2.getTime() - d1.getTime();
        dias = Math.max(0, Math.ceil(diff / (1000 * 3600 * 24)) + 1); // +1 para incluir ambos días
        row.querySelector('[data-dias]').textContent = dias;
    }

    const total = valorDia * cantidad * (dias || 1);
    row.querySelector('[data-total]').textContent = '$ ' + new Intl.NumberFormat('es-CO').format(total);

    calcularTotal();
}

function eliminarItem(id) {
    const row = document.getElementById('item-' + id);
    if (row) {
        row.remove();
        calcularTotal();
        // Renumerar
        document.querySelectorAll('#itemsBody tr').forEach((r, i) => {
            r.querySelector('td:first-child').textContent = i + 1;
        });
    }
}

function calcularTotal() {
    let total = 0;
    document.querySelectorAll('#itemsBody tr').forEach(row => {
        const valorDia = parseFloat(row.querySelector('[data-field="valor_dia"]').value) || 0;
        const cantidad = parseInt(row.querySelector('[data-field="cantidad"]').value) || 1;
        const desde = row.querySelector('[data-field="fecha_desde"]').value;
        const hasta = row.querySelector('[data-field="fecha_hasta"]').value;
        
        let dias = 1;
        if (desde && hasta) {
            const d1 = new Date(desde);
            const d2 = new Date(hasta);
            const diff = d2.getTime() - d1.getTime();
            dias = Math.max(0, Math.ceil(diff / (1000 * 3600 * 24)) + 1);
        }
        
        total += valorDia * cantidad * (dias || 1);
    });

    document.getElementById('totalGeneral').textContent = '$ ' + new Intl.NumberFormat('es-CO').format(total);
    document.getElementById('total_letras').value = numeroALetras(total).toUpperCase();
}

document.getElementById('formCuenta').addEventListener('submit', function(e) {
    const items = [];
    document.querySelectorAll('#itemsBody tr').forEach((row) => {
        const valorDia = parseFloat(row.querySelector('[data-field="valor_dia"]').value) || 0;
        const cantidad = parseInt(row.querySelector('[data-field="cantidad"]').value) || 1;
        const desde = row.querySelector('[data-field="fecha_desde"]').value;
        const hasta = row.querySelector('[data-field="fecha_hasta"]').value;
        const dias = parseInt(row.querySelector('[data-dias]').textContent) || 0;
        
        const total = valorDia * cantidad * (dias || 1);

        items.push({
            descripcion: row.querySelector('[data-field="descripcion"]').value,
            valor_dia: valorDia,
            cantidad: cantidad,
            fecha_desde: desde,
            fecha_hasta: hasta,
            total_dias: dias,
            valor_total: total
        });
    });

    if (items.length === 0) {
        e.preventDefault();
        alert('Debe agregar al menos un item');
        return false;
    }

    document.getElementById('items_json').value = JSON.stringify(items);
});

// Cargar un item inicial
window.addEventListener('load', () => {
    agregarItem();
});

// Función auxiliar para formateo (ya existe en el layout global usualmente, pero por si acaso)
function formatNumber(num) {
    return new Intl.NumberFormat('es-CO').format(num);
}

// Función numeroALetras (simplificada para el ejemplo)
function numeroALetras(num) {
    const unidades = ['', 'UN', 'DOS', 'TRES', 'CUATRO', 'CINCO', 'SEIS', 'SIETE', 'OCHO', 'NUEVE'];
    const decenas = ['', 'DIEZ', 'VEINTE', 'TREINTA', 'CUARENTA', 'CINCUENTA', 'SESENTA', 'SETENTA', 'OCHENTA', 'NOVENTA'];
    const especiales = {
        11: 'ONCE', 12: 'DOCE', 13: 'TRECE', 14: 'CATORCE', 15: 'QUINCE',
        16: 'DIECISEIS', 17: 'DIECISIETE', 18: 'DIECIOCHO', 19: 'DIECINUEVE',
        21: 'VEINTIUNO', 22: 'VEINTIDOS', 23: 'VEINTITRES', 24: 'VEINTICUATRO', 25: 'VEINTICINCO',
        26: 'VEINTISEIS', 27: 'VEINTISIETE', 28: 'VEINTIOCHO', 29: 'VEINTINUEVE'
    };
    const centenas = ['', 'CIENTO', 'DOSCIENTOS', 'TRESCIENTOS', 'CUATROCIENTOS', 'QUINIENTOS', 'SEISCIENTOS', 'SETECIENTOS', 'OCHOCIENTOS', 'NOVECIENTOS'];

    if (num === 0) return 'CERO PESOS';
    if (num === 100) return 'CIEN PESOS';

    function convertir(n) {
        if (n < 10) return unidades[n];
        if (especiales[n]) return especiales[n];
        if (n < 30) return 'VEINTI' + unidades[n - 20];
        if (n < 100) {
            let u = n % 10;
            return decenas[Math.floor(n / 10)] + (u > 0 ? ' Y ' + unidades[u] : '');
        }
        if (n < 1000) {
            let r = n % 100;
            return centenas[Math.floor(n / 100)] + (r > 0 ? ' ' + convertir(r) : '');
        }
        if (n < 1000000) {
            let miles = Math.floor(n / 1000);
            let resto = n % 1000;
            let m = miles === 1 ? 'MIL' : convertir(miles) + ' MIL';
            return m + (resto > 0 ? ' ' + convertir(resto) : '');
        }
        if (n < 1000000000) {
            let millones = Math.floor(n / 1000000);
            let resto = n % 1000000;
            let mill = millones === 1 ? 'UN MILLON' : convertir(millones) + ' MILLONES';
            return mill + (resto > 0 ? ' ' + convertir(resto) : '');
        }
        return 'NUMERO DEMASIADO GRANDE';
    }

    return convertir(Math.floor(num)) + ' PESOS M/CTE';
}
</script>
