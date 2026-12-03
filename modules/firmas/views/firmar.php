<?php
/**
 * Página pública de firma electrónica (sin layout, mobile-first).
 *
 * @var array $contrato
 * @var string $token
 * @var string|null $error
 * @var string $expiraEn
 * @var bool $aceptaTerminosPrevio
 * @var bool $aceptaDatosPrevio
 * @var string $firmaPrevia
 */
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$numero = $contrato['numero'];
$accion = APP_URL . '/firmar/' . $token;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>Firma electrónica | <?= $h(APP_NAME) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen">

    <header class="bg-gradient-to-r from-orange-500 to-orange-600 text-white py-4 px-4 text-center shadow">
        <div class="flex items-center justify-center gap-2 text-xl font-bold">
            <i class="fas fa-hard-hat"></i>
            <span><?= $h(APP_NAME) ?></span>
        </div>
        <p class="text-orange-100 text-sm">Firma electrónica de contrato</p>
    </header>

    <main class="max-w-lg mx-auto p-4 space-y-4">

        <?php if ($error): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 text-sm flex gap-2" role="alert">
                <i class="fas fa-circle-exclamation mt-0.5"></i>
                <span><?= $h($error) ?></span>
            </div>
        <?php endif; ?>

        <!-- Resumen -->
        <section class="bg-white rounded-xl shadow p-4">
            <h1 class="text-lg font-bold text-gray-900 mb-3 flex items-center gap-2">
                <i class="fas fa-file-contract text-orange-500"></i>
                Contrato N.° <?= $h($numero) ?>
            </h1>

            <dl class="text-sm space-y-2">
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-500">Fecha de inicio</dt>
                    <dd class="font-semibold text-gray-900"><?= $h(date('d/m/Y', strtotime($contrato['fecha_inicio']))) ?></dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-500">Canon</dt>
                    <dd class="font-semibold text-gray-900">$<?= $h(number_format((float) ($contrato['canon'] ?? 0), 0, ',', '.')) ?></dd>
                </div>
            </dl>

            <h2 class="text-sm font-semibold text-gray-700 mt-4 mb-2">Equipos</h2>
            <ul class="divide-y divide-gray-100 text-sm">
                <?php foreach ($contrato['items'] as $item): ?>
                    <li class="py-2 flex justify-between gap-3">
                        <span class="text-gray-800"><?= $h($item['descripcion']) ?></span>
                        <span class="text-gray-500 whitespace-nowrap">x <?= $h($item['cantidad']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>

            <a href="<?= $h($accion) ?>/documento" target="_blank" rel="noopener"
               class="mt-4 w-full flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 rounded-lg transition">
                <i class="fas fa-file-pdf"></i>
                Ver contrato y acta completos (PDF)
            </a>
        </section>

        <!-- Formulario de firma -->
        <form id="formFirma" method="POST" action="<?= $h($accion) ?>" class="bg-white rounded-xl shadow p-4 space-y-4" novalidate>
            <?= Csrf::field() ?>
            <input type="hidden" name="firma" id="firmaInput" value="">

            <label class="flex items-start gap-3 text-sm text-gray-700">
                <input type="checkbox" name="acepta_terminos" value="1" id="chkTerminos" class="mt-1 h-5 w-5 shrink-0 accent-orange-500"
                       <?= $aceptaTerminosPrevio ? 'checked' : '' ?>>
                <span>He leído y acepto el contrato de arrendamiento N.° <?= $h($numero) ?>, el acta de entrega técnica, el pagaré en blanco y la carta de instrucciones</span>
            </label>

            <label class="flex items-start gap-3 text-sm text-gray-700">
                <input type="checkbox" name="acepta_datos" value="1" id="chkDatos" class="mt-1 h-5 w-5 shrink-0 accent-orange-500"
                       <?= $aceptaDatosPrevio ? 'checked' : '' ?>>
                <span>Autorizo a FORALV el tratamiento de mis datos personales, incluidos mis datos biométricos (firma y huella), conforme a la Ley 1581 de 2012, para la celebración y ejecución de este contrato, incluida su transmisión a proveedores tecnológicos para la generación del documento electrónico</span>
            </label>

            <div>
                <div class="flex items-center justify-between mb-1">
                    <span class="text-sm font-semibold text-gray-700">Su firma</span>
                    <button type="button" id="btnBorrar" class="text-sm text-gray-600 hover:text-red-600 flex items-center gap-1 px-2 py-1">
                        <i class="fas fa-eraser"></i> Borrar
                    </button>
                </div>
                <div id="lienzo" class="relative border-2 border-dashed border-gray-300 rounded-lg bg-white" style="height:200px">
                    <canvas id="canvasFirma" class="absolute inset-0 w-full h-full rounded-lg" style="touch-action:none"></canvas>
                    <span id="pistaFirma" class="absolute inset-0 flex items-center justify-center text-gray-300 text-sm pointer-events-none select-none">
                        Dibuje su firma aquí
                    </span>
                </div>
            </div>

            <p id="errorCliente" class="hidden bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 text-sm"></p>

            <button type="submit" id="btnFirmar"
                    class="w-full bg-green-600 hover:bg-green-700 disabled:opacity-60 text-white font-bold py-3 rounded-lg transition flex items-center justify-center gap-2 text-lg">
                <i class="fas fa-signature"></i>
                Firmar
            </button>

            <p class="text-xs text-gray-400 text-center">
                Enlace válido hasta el <?= $h(date('d/m/Y H:i', strtotime($expiraEn))) ?>.
            </p>
        </form>
    </main>

    <footer class="text-center text-xs text-gray-400 py-6">
        &copy; <?= date('Y') ?> <?= $h(APP_NAME) ?>
    </footer>

<script>
(function () {
    'use strict';

    var canvas = document.getElementById('canvasFirma');
    var ctx = canvas.getContext('2d');
    var lienzo = document.getElementById('lienzo');
    var pista = document.getElementById('pistaFirma');
    var form = document.getElementById('formFirma');
    var errorCliente = document.getElementById('errorCliente');
    var firmaPrevia = <?= json_encode($firmaPrevia, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    var ANCHO_LINEA = 2.6;      // px CSS
    var MAX_EXPORT = 900;       // ancho máximo del PNG exportado, en px

    // Trazos en coordenadas normalizadas (x/ancho, y/alto) para poder redibujar al redimensionar
    var trazos = [];
    var trazoActual = null;
    var imagenPrevia = null;    // firma recuperada tras un error de envío
    var anchoCss = 0, altoCss = 0;

    function ajustarTamano() {
        var dpr = window.devicePixelRatio || 1;
        var rect = lienzo.getBoundingClientRect();
        anchoCss = Math.max(1, Math.round(rect.width));
        altoCss = Math.max(1, Math.round(rect.height));
        canvas.width = Math.round(anchoCss * dpr);
        canvas.height = Math.round(altoCss * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        redibujar();
    }

    function configurarPincel() {
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.lineWidth = ANCHO_LINEA;
        ctx.strokeStyle = '#111111';
        ctx.fillStyle = '#111111';
    }

    function aPantalla(p) { return { x: p.x * anchoCss, y: p.y * altoCss }; }

    // Dibuja un trazo suavizado con curvas cuadráticas entre puntos medios
    function dibujarTrazo(puntos) {
        if (!puntos.length) return;
        var p0 = aPantalla(puntos[0]);
        if (puntos.length === 1) {
            ctx.beginPath();
            ctx.arc(p0.x, p0.y, ANCHO_LINEA / 2, 0, Math.PI * 2);
            ctx.fill();
            return;
        }
        ctx.beginPath();
        ctx.moveTo(p0.x, p0.y);
        for (var i = 1; i < puntos.length - 1; i++) {
            var a = aPantalla(puntos[i]);
            var b = aPantalla(puntos[i + 1]);
            ctx.quadraticCurveTo(a.x, a.y, (a.x + b.x) / 2, (a.y + b.y) / 2);
        }
        var u = aPantalla(puntos[puntos.length - 1]);
        ctx.lineTo(u.x, u.y);
        ctx.stroke();
    }

    function redibujar() {
        ctx.clearRect(0, 0, anchoCss, altoCss);
        configurarPincel();
        if (imagenPrevia && trazos.length === 0 && !trazoActual) {
            ctx.drawImage(imagenPrevia, 0, 0, anchoCss, altoCss);
        }
        trazos.forEach(dibujarTrazo);
        if (trazoActual) dibujarTrazo(trazoActual);
        actualizarPista();
    }

    function estaVacio() {
        return trazos.length === 0 && !trazoActual && !imagenPrevia;
    }

    function actualizarPista() {
        pista.classList.toggle('hidden', !estaVacio());
    }

    function punto(e) {
        var rect = canvas.getBoundingClientRect();
        return {
            x: Math.min(1, Math.max(0, (e.clientX - rect.left) / rect.width)),
            y: Math.min(1, Math.max(0, (e.clientY - rect.top) / rect.height))
        };
    }

    canvas.addEventListener('pointerdown', function (e) {
        if (e.pointerType === 'mouse' && e.button !== 0) return;
        e.preventDefault();
        canvas.setPointerCapture(e.pointerId);
        if (imagenPrevia && trazos.length === 0) {
            // Se parte de una firma recuperada: se descarta al empezar una nueva
            imagenPrevia = null;
        }
        trazoActual = [punto(e)];
        redibujar();
    });

    canvas.addEventListener('pointermove', function (e) {
        if (!trazoActual) return;
        e.preventDefault();
        var eventos = (e.getCoalescedEvents && e.getCoalescedEvents().length) ? e.getCoalescedEvents() : [e];
        eventos.forEach(function (ev) { trazoActual.push(punto(ev)); });
        redibujar();
    });

    function terminar(e) {
        if (!trazoActual) return;
        trazos.push(trazoActual);
        trazoActual = null;
        try { canvas.releasePointerCapture(e.pointerId); } catch (err) { /* ya liberado */ }
        redibujar();
    }
    canvas.addEventListener('pointerup', terminar);
    canvas.addEventListener('pointercancel', terminar);

    // Evita el menú contextual y el scroll táctil sobre el lienzo
    canvas.addEventListener('contextmenu', function (e) { e.preventDefault(); });

    document.getElementById('btnBorrar').addEventListener('click', function () {
        trazos = [];
        trazoActual = null;
        imagenPrevia = null;
        redibujar();
    });

    // PNG con fondo transparente, limitado en tamaño
    function exportarPng() {
        var origen = canvas;
        if (canvas.width > MAX_EXPORT) {
            var escala = MAX_EXPORT / canvas.width;
            origen = document.createElement('canvas');
            origen.width = MAX_EXPORT;
            origen.height = Math.max(1, Math.round(canvas.height * escala));
            origen.getContext('2d').drawImage(canvas, 0, 0, origen.width, origen.height);
        }
        return origen.toDataURL('image/png');
    }

    function mostrarError(msg) {
        errorCliente.textContent = msg;
        errorCliente.classList.remove('hidden');
        errorCliente.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    form.addEventListener('submit', function (e) {
        errorCliente.classList.add('hidden');

        if (!document.getElementById('chkTerminos').checked || !document.getElementById('chkDatos').checked) {
            e.preventDefault();
            mostrarError('Debe aceptar el contrato y la autorización de tratamiento de datos.');
            return;
        }
        if (estaVacio()) { e.preventDefault(); mostrarError('Dibuje su firma en el recuadro.'); return; }

        document.getElementById('firmaInput').value = exportarPng();
        var btn = document.getElementById('btnFirmar');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando...';
    });

    window.addEventListener('resize', ajustarTamano);
    window.addEventListener('orientationchange', ajustarTamano);
    ajustarTamano();

    if (firmaPrevia) {
        var img = new Image();
        img.onload = function () { imagenPrevia = img; redibujar(); };
        img.src = firmaPrevia;
    }
})();
</script>
</body>
</html>
