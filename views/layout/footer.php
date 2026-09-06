
            </main><!-- Fin del main -->

        </div><!-- Fin del contenedor principal -->

    </div><!-- Fin del flex container -->

    <!-- ════════════════════════════════════════════════════════ -->
    <!-- COMPONENTES MOBILE-FIRST (hijos directos de <body>:      -->
    <!-- position:fixed se rompe dentro de ancestros con          -->
    <!-- transform/filter/overflow del layout)                    -->
    <!-- ════════════════════════════════════════════════════════ -->

    <!-- Tab bar inferior (solo móvil) -->
    <nav id="fv-tabbar" aria-label="Navegación principal">
        <?php
        $fvTabs = [
            ['/dashboard', 'fa-home',          'Inicio'],
            ['/caja',      'fa-cash-register', 'Caja'],
            ['/contratos', 'fa-file-contract', 'Contratos'],
            ['/clientes',  'fa-users',         'Clientes'],
            ['/equipos',   'fa-tools',         'Equipos'],
        ];
        $fvUri = strtok($_SERVER['REQUEST_URI'], '?');
        foreach ($fvTabs as [$fvRuta, $fvIcono, $fvLabel]):
            $fvOn = ($fvRuta === '/dashboard')
                ? ($fvUri === '/dashboard' || $fvUri === '/')
                : (strpos($fvUri, $fvRuta) === 0);
        ?>
        <a href="<?= APP_URL . $fvRuta ?>" class="fv-tab <?= $fvOn ? 'fv-tab--on' : '' ?>">
            <i class="fas <?= $fvIcono ?>"></i>
            <span><?= $fvLabel ?></span>
        </a>
        <?php endforeach; ?>
    </nav>

    <!-- FAB contextual: acción primaria de creación de la página actual (solo móvil) -->
    <?php
    $fvFabMap = [
        '/contratos'     => ['/contratos/crear',     'Nuevo contrato'],
        '/clientes'      => ['/clientes/crear',      'Nuevo cliente'],
        '/equipos'       => ['/equipos/crear',       'Nuevo equipo'],
        '/cuentas-cobro' => ['/cuentas-cobro/crear', 'Nueva cuenta de cobro'],
        '/usuarios'      => ['/usuarios/crear',      'Nuevo usuario'],
    ];
    $fvFab = $fvFabMap[rtrim($fvUri, '/')] ?? null;
    ?>
    <?php if ($fvFab): ?>
    <a id="fv-fab" href="<?= APP_URL . $fvFab[0] ?>" aria-label="<?= $fvFab[1] ?>" title="<?= $fvFab[1] ?>">
        <i class="fas fa-plus"></i>
    </a>
    <?php endif; ?>

    <!-- Bottom sheet genérico de acciones (móvil y escritorio) -->
    <div id="fv-sheet-backdrop" onclick="fvCloseSheet()"></div>
    <div id="fv-sheet" role="dialog" aria-modal="true">
        <div class="fv-handle"></div>
        <div class="fv-sheet-head">
            <div class="fv-sheet-title" id="fv-sheet-title"></div>
            <div class="fv-sheet-sub" id="fv-sheet-sub"></div>
        </div>
        <div id="fv-sheet-actions"></div>
    </div>

    <script>
        // Constantes globales para los openers de sheets en las vistas.
        // FORALV_ROLE es solo para UI: la autorización real la valida el backend.
        const FORALV_URL = '<?= APP_URL ?>';
        const FORALV_ROLE = '<?= Auth::role() ?>';

        (function () {
            function el(id) { return document.getElementById(id); }
            window.fvShowSheet = function () {
                el('fv-sheet').style.display = 'block';
                el('fv-sheet-backdrop').style.display = 'block';
                document.body.style.overflow = 'hidden';
            };
            window.fvCloseSheet = function () {
                el('fv-sheet').style.display = 'none';
                el('fv-sheet-backdrop').style.display = 'none';
                document.body.style.overflow = '';
            };

            // API genérica: título, subtítulo y acciones [{label, icon, href|onClick, danger}]
            window.fvOpenSheet = function (title, sub, items) {
                el('fv-sheet-title').textContent = title || '';
                el('fv-sheet-sub').textContent = sub || '';
                var body = el('fv-sheet-actions');
                body.innerHTML = '';
                (items || []).forEach(function (it) {
                    var b = document.createElement('button');
                    b.type = 'button';
                    b.className = 'fv-item' + (it.danger ? ' fv-item--danger' : '');
                    if (it.icon) {
                        var ic = document.createElement('i');
                        ic.className = 'fas ' + it.icon;
                        b.appendChild(ic);
                    }
                    var sp = document.createElement('span');
                    sp.textContent = it.label; // texto siempre por textContent, nunca innerHTML
                    b.appendChild(sp);
                    b.addEventListener('click', function () {
                        fvCloseSheet(); // cerrar ANTES de ejecutar la acción
                        if (it.href) { window.location.href = it.href; } else if (it.onClick) { it.onClick(); }
                    });
                    body.appendChild(b);
                });
                fvShowSheet();
            };

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') fvCloseSheet();
            });
        })();
    </script>

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Mostrar mensajes flash como popups -->
    <script>
    if (window.foralvFlash) {
        var icons = { success: 'success', error: 'error', warning: 'warning', info: 'info' };
        Swal.fire({
            icon: icons[window.foralvFlash.type] || 'info',
            title: window.foralvFlash.type === 'error' ? 'Error' : (window.foralvFlash.type === 'success' ? 'Éxito' : 'Aviso'),
            text: window.foralvFlash.message,
            confirmButtonColor: window.foralvFlash.type === 'error' ? '#d33' : '#3085d6',
            confirmButtonText: 'Aceptar'
        });
    }
    </script>

    <!-- Menú móvil: abrir/cerrar el sidebar en pantallas pequeñas -->
    <script>
        (function () {
            var sidebar = document.getElementById('sidebar');
            var backdrop = document.getElementById('sidebarBackdrop');
            var openBtn = document.getElementById('sidebarToggle');
            var closeBtn = document.getElementById('sidebarClose');

            if (!sidebar || !backdrop) return;

            function abrirMenu() {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            }

            function cerrarMenu() {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }

            if (openBtn) openBtn.addEventListener('click', abrirMenu);
            if (closeBtn) closeBtn.addEventListener('click', cerrarMenu);
            backdrop.addEventListener('click', cerrarMenu);
        })();
    </script>

    <!-- Protección anti-CSRF: token de la sesión + inyección automática en formularios -->
    <script>
        function foralvCsrfToken() {
            const meta = document.querySelector('meta[name="csrf-token"]');
            return meta ? meta.content : '';
        }

        // Cubre los formularios estáticos del HTML (incluido el que se re-envía
        // programáticamente con requestSubmit()/this.submit() tras validarse a sí
        // mismo, ya que la fase de captura corre antes que ese handler).
        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (form.tagName === 'FORM'
                && form.method.toUpperCase() === 'POST'
                && !form.querySelector('input[name="_csrf_token"]')) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = '_csrf_token';
                input.value = foralvCsrfToken();
                form.appendChild(input);
            }
        }, true);
    </script>

    <!-- JavaScript general de la aplicación -->
    <script>
        /**
         * Funciones globales del sistema FORALV
         */

        /**
         * Formatea un número como moneda colombiana
         */
        function formatCOP(valor) {
            return new Intl.NumberFormat('es-CO', {
                style: 'currency',
                currency: 'COP',
                minimumFractionDigits: 0
            }).format(valor);
        }

        /**
         * Formatea un número sin símbolo de moneda
         */
        function formatNumber(valor) {
            return new Intl.NumberFormat('es-CO', {
                minimumFractionDigits: 0
            }).format(valor);
        }

        /**
         * Confirmación de eliminación con SEGUNDA CLAVE
         * @param {string} url - URL de la acción de eliminación
         * @param {string} mensaje - Mensaje personalizado
         */
        function confirmarEliminar(url, mensaje = '¿Está seguro de eliminar este registro?') {
            Swal.fire({
                titleText: mensaje,
                text: "Esta acción es irreversible y requiere su SEGUNDA CLAVE de seguridad.",
                icon: 'warning',
                input: 'password',
                inputAttributes: {
                    autocapitalize: 'off',
                    placeholder: 'Ingrese su Segunda Clave',
                    autocorrect: 'off'
                },
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: '<i class="fas fa-trash-alt mr-2"></i>Eliminar Registro',
                cancelButtonText: 'Cancelar',
                showLoaderOnConfirm: true,
                preConfirm: (segundaClave) => {
                    if (!segundaClave) {
                        Swal.showValidationMessage('Debe ingresar su segunda clave');
                        return false;
                    }
                    
                    // Verificar clave mediante AJAX
                    return fetch('<?= APP_URL ?>/usuarios/verificar-segunda-clave', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-Token': foralvCsrfToken()
                        },
                        body: 'segunda_clave=' + encodeURIComponent(segundaClave)
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (!data.success) {
                            throw new Error(data.message || 'Clave incorrecta');
                        }
                        return true;
                    })
                    .catch(error => {
                        Swal.showValidationMessage(`Error: ${error.message || 'Clave de seguridad incorrecta'}`);
                    });
                },
                allowOutsideClick: () => !Swal.isLoading()
            }).then((result) => {
                if (result.isConfirmed) {
                    // Si la clave fue correcta, procedemos con la eliminación
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = url;
                    const csrfInput = document.createElement('input');
                    csrfInput.type = 'hidden';
                    csrfInput.name = '_csrf_token';
                    csrfInput.value = foralvCsrfToken();
                    form.appendChild(csrfInput);
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }

        /**
         * Muestra una notificación toast temporal
         */
        function mostrarNotificacion(tipo, mensaje) {
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });

            Toast.fire({
                icon: tipo,
                title: mensaje
            });
        }

        /**
         * Convierte número a letras (pesos colombianos)
         */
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

    <!-- CSS para animaciones -->
    <style>
        @keyframes slide-in {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        .animate-slide-in {
            animation: slide-in 0.3s ease-out;
        }
    </style>

</body>
</html>
