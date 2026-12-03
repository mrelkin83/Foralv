<?php
/**
 * Captura de la huella dactilar del firmante (usuario autenticado, layout normal).
 *
 * @var array $contrato
 * @var array $firma     Solicitud vigente (estado firmado)
 * @var string $lector   'ninguno' | 'digitalpersona'
 */
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$tieneHuella = !empty($firma['huella_path']);
$lectorActivo = $lector !== 'ninguno';
?>
<div class="container mx-auto px-4 py-6 max-w-2xl">
    <div class="flex items-center justify-between mb-4 gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Registrar huella</h1>
            <p class="text-gray-600 text-sm">
                Contrato <?= $h($contrato['numero']) ?> &middot; <?= $h($contrato['cliente']['nombre']) ?>
            </p>
        </div>
        <a href="<?= APP_URL ?>/contratos/<?= (int) $contrato['id'] ?>"
           class="bg-gray-500 hover:bg-gray-600 text-white px-3 py-2 rounded-lg text-sm font-semibold flex items-center gap-2">
            <i class="fas fa-arrow-left"></i> Volver
        </a>
    </div>

    <?php if ($tieneHuella): ?>
        <div class="bg-yellow-50 border border-yellow-300 text-yellow-800 rounded-lg p-3 text-sm mb-4 flex gap-2">
            <i class="fas fa-triangle-exclamation mt-0.5"></i>
            <span>Este contrato ya tiene una huella registrada. Si guarda una nueva, reemplazará la anterior y se volverá a generar el PDF firmado.</span>
        </div>
    <?php endif; ?>

    <form id="formHuella" method="POST" action="<?= APP_URL ?>/contratos/<?= (int) $contrato['id'] ?>/huella"
          class="bg-white rounded-lg shadow-md p-4 sm:p-6">
        <?= Csrf::field() ?>
        <input type="hidden" name="imagen" id="imagenInput" value="">
        <input type="hidden" name="origen" id="origenInput" value="foto">

        <!-- Pestañas -->
        <div class="flex border-b border-gray-200 mb-4" role="tablist">
            <button type="button" id="tabFoto" data-tab="foto" role="tab"
                    class="tab-btn flex-1 py-3 text-sm font-semibold border-b-2 border-primary-500 text-primary-600">
                <i class="fas fa-camera"></i> Foto (almohadilla)
            </button>
            <button type="button" id="tabLector" data-tab="lector" role="tab"
                    class="tab-btn flex-1 py-3 text-sm font-semibold border-b-2 border-transparent text-gray-500">
                <i class="fas fa-fingerprint"></i> Lector de huella
            </button>
        </div>

        <!-- Pestaña FOTO -->
        <div id="panelFoto" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Tome o suba la foto de la huella en la almohadilla</label>
                <input type="file" id="archivoFoto" accept="image/*" capture="environment"
                       class="block w-full text-sm text-gray-700 border border-gray-300 rounded-lg cursor-pointer bg-gray-50 p-2">
            </div>

            <div id="zonaRecorte" class="hidden space-y-3">
                <p class="text-xs text-gray-500">Arrastre la imagen para centrar la huella dentro del marco y use el zoom.</p>
                <div class="mx-auto border-2 border-primary-500 rounded-lg overflow-hidden bg-white" style="width:100%;max-width:280px;aspect-ratio:7/9">
                    <canvas id="canvasRecorte" class="w-full h-full block" style="touch-action:none;cursor:grab"></canvas>
                </div>
                <div class="flex items-center gap-3 max-w-xs mx-auto">
                    <i class="fas fa-magnifying-glass-minus text-gray-400"></i>
                    <input type="range" id="zoom" min="1" max="6" step="0.01" value="1" class="flex-1 accent-orange-500">
                    <i class="fas fa-magnifying-glass-plus text-gray-400"></i>
                </div>
                <div class="text-center">
                    <button type="button" id="btnRotar"
                            class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-semibold text-gray-700 hover:bg-gray-50">
                        <i class="fas fa-rotate-right"></i> Rotar 90°
                    </button>
                </div>
                <div class="text-center">
                    <p class="text-xs font-semibold text-gray-600 mb-1">Vista previa</p>
                    <img id="previaFoto" alt="Vista previa" class="mx-auto border border-gray-200 rounded" style="width:140px;aspect-ratio:7/9">
                </div>
            </div>
        </div>

        <!-- Pestaña LECTOR -->
        <div id="panelLector" class="hidden space-y-4">
            <?php if (!$lectorActivo): ?>
                <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 text-sm text-gray-600 text-center">
                    Lector de huella no configurado. Use la opción Foto.
                </div>
                <button type="button" disabled
                        class="w-full min-h-[44px] bg-gray-300 text-gray-500 font-semibold py-2 rounded-lg cursor-not-allowed">
                    <i class="fas fa-fingerprint"></i> Capturar huella
                </button>
            <?php else: ?>
                <button type="button" id="btnCapturar"
                        class="w-full min-h-[44px] bg-primary-500 hover:bg-primary-600 text-white font-semibold py-2 rounded-lg">
                    <i class="fas fa-fingerprint"></i> Capturar huella
                </button>
                <p id="estadoLector" class="text-center text-sm text-gray-600"></p>
                <div class="text-center">
                    <img id="previaLector" alt="Huella capturada" class="hidden mx-auto border border-gray-200 rounded bg-white" style="width:140px">
                </div>
            <?php endif; ?>
        </div>

        <p id="errorHuella" class="hidden mt-4 bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 text-sm"></p>

        <button type="submit" id="btnGuardar" disabled
                class="mt-6 w-full min-h-[48px] bg-green-600 hover:bg-green-700 disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold py-3 rounded-lg flex items-center justify-center gap-2">
            <i class="fas fa-save"></i> Guardar huella
        </button>
    </form>
</div>

<script>
(function () {
    'use strict';

    // ───────── Interfaz de driver del lector ─────────
    // window.HuellaLector = { disponible(): Promise<bool>, capturar(): Promise<dataURL PNG>, cancelar() }
    var DRIVER = <?= json_encode($lector) ?>;
    var BASE = <?= json_encode(APP_URL . '/assets/vendor/digitalpersona/') ?>;

    function cargarScript(src) {
        return new Promise(function (resolve, reject) {
            var s = document.createElement('script');
            s.src = src;
            s.onload = resolve;
            s.onerror = function () { reject(new Error('No se pudo cargar ' + src)); };
            document.head.appendChild(s);
        });
    }

    // Driver DigitalPersona (WebSDK). NO PROBADO con el aparato real: ver docus/LECTOR_HUELLA.md
    var driverDigitalPersona = (function () {
        var api = null;
        var timer = null;
        var rechazo = null;

        function sdkListo() {
            if (window.Fingerprint && window.Fingerprint.WebApi) return Promise.resolve(true);
            return cargarScript(BASE + 'websdk.client.bundle.min.js')
                .then(function () { return cargarScript(BASE + 'fingerprint.sdk.min.js'); })
                .then(function () { return !!(window.Fingerprint && window.Fingerprint.WebApi); })
                .catch(function () { return false; });
        }

        function terminar() {
            clearTimeout(timer);
            timer = null;
            rechazo = null;
            if (api) { try { api.stopAcquisition(); } catch (e) { /* ya detenida */ } }
        }

        return {
            disponible: function () { return sdkListo(); },
            capturar: function () {
                return sdkListo().then(function (ok) {
                    if (!ok) throw new Error('No se pudo cargar el SDK del lector. Verifique la instalación o use la opción Foto.');
                    return new Promise(function (resolve, reject) {
                        rechazo = reject;
                        api = new Fingerprint.WebApi();

                        api.onDeviceDisconnected = function () {
                            terminar(); reject(new Error('El lector de huella se desconectó.'));
                        };
                        api.onErrorOccurred = function () {
                            terminar(); reject(new Error('Ocurrió un error con el lector de huella. Intente de nuevo.'));
                        };
                        api.onSamplesAcquired = function (e) {
                            try {
                                var muestras = JSON.parse(e.samples);
                                var b64 = Fingerprint.b64UrlTo64(muestras[0]);
                                terminar();
                                resolve('data:image/png;base64,' + b64);
                            } catch (err) {
                                terminar(); reject(new Error('No se pudo leer la muestra del lector.'));
                            }
                        };

                        api.enumerateDevices().then(function (dispositivos) {
                            if (!dispositivos || !dispositivos.length) {
                                terminar(); reject(new Error('No se detectó ningún lector de huella conectado.'));
                                return;
                            }
                            timer = setTimeout(function () {
                                terminar(); reject(new Error('Tiempo de espera agotado (30 s). Intente de nuevo.'));
                            }, 30000);
                            return api.startAcquisition(Fingerprint.SampleFormat.PngImage, dispositivos[0]);
                        }).catch(function () {
                            terminar(); reject(new Error('No se pudo iniciar el lector. ¿Está instalado el DigitalPersona Lite Client?'));
                        });
                    });
                });
            },
            cancelar: function () {
                var r = rechazo;
                terminar();
                if (r) r(new Error('Captura cancelada.'));
            }
        };
    })();

    var driverNinguno = {
        disponible: function () { return Promise.resolve(false); },
        capturar: function () { return Promise.reject(new Error('Lector de huella no configurado. Use la opción Foto.')); },
        cancelar: function () {}
    };

    window.HuellaLector = DRIVER === 'digitalpersona' ? driverDigitalPersona : driverNinguno;

    // ───────── Estado de la página ─────────
    var form = document.getElementById('formHuella');
    var btnGuardar = document.getElementById('btnGuardar');
    var imagenInput = document.getElementById('imagenInput');
    var origenInput = document.getElementById('origenInput');
    var errorBox = document.getElementById('errorHuella');
    var tab = 'foto';
    var imagenFoto = '';    // dataURL del recorte
    var imagenLector = '';  // dataURL capturada

    function error(msg) {
        if (!msg) { errorBox.classList.add('hidden'); return; }
        errorBox.textContent = msg;
        errorBox.classList.remove('hidden');
    }

    function actualizarGuardar() {
        var img = tab === 'foto' ? imagenFoto : imagenLector;
        imagenInput.value = img;
        origenInput.value = tab;
        btnGuardar.disabled = !img;
    }

    document.querySelectorAll('.tab-btn').forEach(function (b) {
        b.addEventListener('click', function () {
            tab = b.getAttribute('data-tab');
            document.querySelectorAll('.tab-btn').forEach(function (x) {
                var activo = x === b;
                x.classList.toggle('border-primary-500', activo);
                x.classList.toggle('text-primary-600', activo);
                x.classList.toggle('border-transparent', !activo);
                x.classList.toggle('text-gray-500', !activo);
            });
            document.getElementById('panelFoto').classList.toggle('hidden', tab !== 'foto');
            document.getElementById('panelLector').classList.toggle('hidden', tab !== 'lector');
            error('');
            actualizarGuardar();
        });
    });

    // ───────── Recortador (foto) ─────────
    var SALIDA_W = 560, SALIDA_H = 720;     // 7:9
    var canvas = document.getElementById('canvasRecorte');
    var ctx = canvas.getContext('2d');
    var fuente = null;                      // canvas con la imagen (ya rotada)
    var zoom = document.getElementById('zoom');
    var cx = 0, cy = 0;                     // centro del marco, en coordenadas de la imagen
    var arrastre = null;

    function baseEscala(fw, fh) { return Math.min(fw / fuente.width, fh / fuente.height); }
    function escalaActual(fw, fh) { return baseEscala(fw, fh) * parseFloat(zoom.value); }

    function dibujar(c, fw, fh) {
        var g = c.getContext('2d');
        g.fillStyle = '#fff';
        g.fillRect(0, 0, fw, fh);
        if (!fuente) return;
        var e = escalaActual(fw, fh);
        g.drawImage(fuente, fw / 2 - cx * e, fh / 2 - cy * e, fuente.width * e, fuente.height * e);
    }

    function ajustarCanvas() {
        var r = canvas.getBoundingClientRect();
        var dpr = window.devicePixelRatio || 1;
        canvas.width = Math.max(1, Math.round(r.width * dpr));
        canvas.height = Math.max(1, Math.round(r.height * dpr));
        pintar();
    }

    function pintar() { dibujar(canvas, canvas.width, canvas.height); }

    function limitar() {
        if (!fuente) return;
        cx = Math.max(0, Math.min(fuente.width, cx));
        cy = Math.max(0, Math.min(fuente.height, cy));
    }

    var previaTimer = null;
    function actualizarPrevia() {
        if (!fuente) return;
        var out = document.createElement('canvas');
        out.width = SALIDA_W; out.height = SALIDA_H;
        dibujar(out, SALIDA_W, SALIDA_H);
        imagenFoto = out.toDataURL('image/png');
        document.getElementById('previaFoto').src = imagenFoto;
        actualizarGuardar();
    }
    function programarPrevia() { clearTimeout(previaTimer); previaTimer = setTimeout(actualizarPrevia, 120); }

    function cargarImagen(img) {
        // Se limita el tamaño de trabajo para no consumir memoria con fotos de 12 MP
        var max = 1600, esc = Math.min(1, max / Math.max(img.width, img.height));
        fuente = document.createElement('canvas');
        fuente.width = Math.round(img.width * esc);
        fuente.height = Math.round(img.height * esc);
        fuente.getContext('2d').drawImage(img, 0, 0, fuente.width, fuente.height);
        cx = fuente.width / 2; cy = fuente.height / 2;
        zoom.value = 1;
        document.getElementById('zonaRecorte').classList.remove('hidden');
        ajustarCanvas();
        actualizarPrevia();
    }

    document.getElementById('archivoFoto').addEventListener('change', function (e) {
        var f = e.target.files && e.target.files[0];
        error('');
        if (!f) return;
        if (!/^image\//.test(f.type)) { error('El archivo debe ser una imagen.'); return; }
        var url = URL.createObjectURL(f);
        var img = new Image();
        img.onload = function () { URL.revokeObjectURL(url); cargarImagen(img); };
        img.onerror = function () { URL.revokeObjectURL(url); error('No se pudo leer la imagen.'); };
        img.src = url;
    });

    canvas.addEventListener('pointerdown', function (e) {
        if (!fuente) return;
        e.preventDefault();
        canvas.setPointerCapture(e.pointerId);
        canvas.style.cursor = 'grabbing';
        arrastre = { x: e.clientX, y: e.clientY };
    });
    canvas.addEventListener('pointermove', function (e) {
        if (!arrastre) return;
        e.preventDefault();
        var r = canvas.getBoundingClientRect();
        var k = canvas.width / r.width;                       // px de canvas por px CSS
        var es = escalaActual(canvas.width, canvas.height);
        cx -= (e.clientX - arrastre.x) * k / es;
        cy -= (e.clientY - arrastre.y) * k / es;
        arrastre = { x: e.clientX, y: e.clientY };
        limitar();
        pintar();
    });
    function soltar(e) {
        if (!arrastre) return;
        arrastre = null;
        canvas.style.cursor = 'grab';
        try { canvas.releasePointerCapture(e.pointerId); } catch (err) { /* ya liberado */ }
        programarPrevia();
    }
    canvas.addEventListener('pointerup', soltar);
    canvas.addEventListener('pointercancel', soltar);

    zoom.addEventListener('input', function () { pintar(); programarPrevia(); });

    document.getElementById('btnRotar').addEventListener('click', function () {
        if (!fuente) return;
        var rot = document.createElement('canvas');
        rot.width = fuente.height; rot.height = fuente.width;
        var g = rot.getContext('2d');
        g.translate(rot.width, 0);
        g.rotate(Math.PI / 2);
        g.drawImage(fuente, 0, 0);
        fuente = rot;
        cx = fuente.width / 2; cy = fuente.height / 2;
        pintar();
        actualizarPrevia();
    });

    window.addEventListener('resize', function () { if (fuente) ajustarCanvas(); });

    // ───────── Lector ─────────
    var btnCapturar = document.getElementById('btnCapturar');
    if (btnCapturar) {
        var estado = document.getElementById('estadoLector');
        var previaLector = document.getElementById('previaLector');
        btnCapturar.addEventListener('click', function () {
            error('');
            imagenLector = ''; previaLector.classList.add('hidden'); actualizarGuardar();
            btnCapturar.disabled = true;
            estado.textContent = 'Coloque el dedo en el lector…';
            window.HuellaLector.capturar().then(function (dataUrl) {
                imagenLector = dataUrl;
                previaLector.src = dataUrl;
                previaLector.classList.remove('hidden');
                estado.textContent = 'Huella capturada.';
            }).catch(function (err) {
                estado.textContent = '';
                error(err.message);
            }).then(function () {
                btnCapturar.disabled = false;
                actualizarGuardar();
            });
        });
    }

    // ───────── Envío ─────────
    var yaTiene = <?= $tieneHuella ? 'true' : 'false' ?>;
    form.addEventListener('submit', function (e) {
        if (!imagenInput.value) { e.preventDefault(); error('Capture o cargue la huella primero.'); return; }
        if (yaTiene && !form.dataset.confirmado) {
            e.preventDefault();
            Swal.fire({
                icon: 'warning',
                title: 'Reemplazar huella',
                text: 'Ya existe una huella registrada. Se reemplazará y se regenerará el PDF firmado.',
                showCancelButton: true,
                confirmButtonColor: '#f59e0b',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Sí, reemplazar',
                cancelButtonText: 'Cancelar'
            }).then(function (r) {
                if (r.isConfirmed) { form.dataset.confirmado = '1'; form.requestSubmit(); }
            });
            return;
        }
        btnGuardar.disabled = true;
        btnGuardar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando y generando el PDF...';
    });
})();
</script>
