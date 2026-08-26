<!-- Detalle de Cuenta de Cobro -->

<div class="max-w-5xl mx-auto">

    <!-- Encabezado con acciones -->
    <div class="flex justify-between items-start mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Cuenta de Cobro <?= htmlspecialchars($cuenta['numero']) ?></h1>
            <p class="text-gray-600 mt-1">
                Cliente: <strong><?= htmlspecialchars($cuenta['cliente']['nombre']) ?></strong> |
                Contrato: <strong><?= htmlspecialchars($cuenta['contrato']['numero']) ?></strong>
            </p>
        </div>
        <div>
            <span class="inline-block px-4 py-2 text-sm font-bold rounded-full <?php
                echo $cuenta['estado'] === 'emitida' ? 'bg-yellow-100 text-yellow-800' : '';
                echo $cuenta['estado'] === 'pagada' ? 'bg-green-100 text-green-800' : '';
                echo $cuenta['estado'] === 'borrador' ? 'bg-gray-100 text-gray-800' : '';
            ?>">
                <?= strtoupper($cuenta['estado']) ?>
            </span>
        </div>
    </div>

    <!-- Preview de la Cuenta de Cobro -->
    <div class="bg-white rounded-xl shadow-md overflow-hidden mb-6">
        <div class="p-8">

            <!-- Encabezado -->
            <div class="mb-6">
                <p class="font-bold text-lg">Arauca, <?php 
                    $fEmision = strtotime($cuenta['fecha_emision']);
                    $formatter = new IntlDateFormatter('es_CO', IntlDateFormatter::LONG, IntlDateFormatter::NONE);
                    echo $formatter->format($fEmision);
                ?></p>
                <div class="mt-4">
                    <p class="font-bold text-lg"><?= strtoupper($cuenta['cliente']['nombre']) ?></p>
                    <p><?= $cuenta['cliente']['tipo_doc'] ?>: <?= $cuenta['cliente']['numero_doc'] ?></p>
                </div>
            </div>

            <!-- DEBE A -->
            <div class="mb-6">
                <p class="font-bold text-lg">DEBE A:</p>
                <p class="font-bold text-lg"><?= strtoupper(COBRADOR_NOMBRE) ?></p>
                <p>NIT. <?= COBRADOR_NIT ?></p>
            </div>

            <!-- Total en Letras -->
            <div class="mb-6">
                <p class="font-bold text-lg">LA SUMA DE: <?= strtoupper($cuenta['total_letras']) ?> ($ <?= number_format($cuenta['total'], 0, ',', '.') ?>).</p>
                <p class="font-bold text-lg mt-2">POR CONCEPTO DE ALQUILER DE:</p>
            </div>

            <!-- Tabla de Items -->
            <div class="overflow-x-auto mb-6">
                <table class="w-full text-sm border-collapse border border-gray-300">
                    <thead class="bg-primary-500 text-white">
                        <tr>
                            <th class="border border-gray-300 px-3 py-2">#</th>
                            <th class="border border-gray-300 px-3 py-2 text-left">DESCRIPCIÓN</th>
                            <th class="border border-gray-300 px-3 py-2 text-right">VALOR/DÍA</th>
                            <th class="border border-gray-300 px-3 py-2 text-center">CANT.</th>
                            <th class="border border-gray-300 px-3 py-2 text-center">FECHAS</th>
                            <th class="border border-gray-300 px-3 py-2 text-center">DÍAS</th>
                            <th class="border border-gray-300 px-3 py-2 text-right">VALOR TOTAL</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cuenta['items'] as $i => $item): ?>
                        <tr>
                            <td class="border border-gray-300 px-3 py-2 text-center"><?= $i + 1 ?></td>
                            <td class="border border-gray-300 px-3 py-2"><?= htmlspecialchars($item['descripcion']) ?></td>
                            <td class="border border-gray-300 px-3 py-2 text-right">$ <?= number_format($item['valor_dia'], 0, ',', '.') ?></td>
                            <td class="border border-gray-300 px-3 py-2 text-center"><?= $item['cantidad'] ?></td>
                            <td class="border border-gray-300 px-3 py-2 text-center text-xs">
                                <?= date('d/m', strtotime($item['fecha_desde'])) ?> al <?= date('d/m', strtotime($item['fecha_hasta'])) ?>
                            </td>
                            <td class="border border-gray-300 px-3 py-2 text-center"><?= $item['total_dias'] ?></td>
                            <td class="border border-gray-300 px-3 py-2 text-right font-semibold">$ <?= number_format($item['valor_total'], 0, ',', '.') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="bg-primary-500 text-white font-bold">
                        <tr>
                            <td colspan="6" class="border border-gray-300 px-3 py-2 text-right">VALOR TOTAL:</td>
                            <td class="border border-gray-300 px-3 py-2 text-right">$ <?= number_format($cuenta['total'], 0, ',', '.') ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Firma -->
            <div class="mt-12">
                <p>Atentamente,</p>
                <div class="mt-12 pt-4 border-t border-gray-300 inline-block w-64">
                    <p class="font-bold"><?= strtoupper(COBRADOR_NOMBRE) ?></p>
                    <p>NIT. <?= COBRADOR_NIT ?></p>
                </div>
            </div>

        </div>
    </div>

    <!-- Botones de Acción -->
    <div class="flex gap-4">
        <a href="<?= APP_URL ?>/cuentas-cobro"
           class="inline-flex items-center gap-2 px-6 py-3 bg-gray-300 hover:bg-gray-400 text-gray-700 font-semibold rounded-lg transition">
            <i class="fas fa-arrow-left"></i>
            Volver al Listado
        </a>

        <a href="<?= APP_URL ?>/cuentas-cobro/<?= $cuenta['id'] ?>/generar"
           target="_blank"
           class="inline-flex items-center gap-2 px-6 py-3 bg-primary-500 hover:bg-primary-600 text-white font-bold rounded-lg shadow-lg transition">
            <i class="fas fa-file-pdf"></i>
            Generar PDF (Cuenta + Adjuntos)
        </a>
    </div>

</div>
