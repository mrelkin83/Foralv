
            </main><!-- Fin del main -->

        </div><!-- Fin del contenedor principal -->

    </div><!-- Fin del flex container -->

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
                title: mensaje,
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
