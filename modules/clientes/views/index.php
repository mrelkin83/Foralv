<!-- Listado de Clientes -->

<div class="flex justify-between items-center mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Clientes / Arrendatarios</h1>
        <p class="text-gray-600 mt-1">Gestión de clientes y codeudores solidarios</p>
    </div>
    <a href="<?= APP_URL ?>/clientes/crear"
       class="inline-flex items-center gap-2 bg-primary-500 hover:bg-primary-600 text-white font-bold py-2 px-6 rounded-lg shadow-lg transition">
        <i class="fas fa-user-plus"></i>
        Nuevo Cliente
    </a>
</div>

<!-- Búsqueda -->
<div class="bg-white rounded-xl shadow-md p-6 mb-6">
    <form method="GET" action="<?= APP_URL ?>/clientes" class="flex gap-4">
        <div class="flex-1">
            <input type="text"
                   name="buscar"
                   value="<?= htmlspecialchars($buscar ?? '') ?>"
                   placeholder="Buscar por nombre, documento o email..."
                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
        </div>
        <button type="submit"
                class="bg-gray-700 hover:bg-gray-800 text-white font-semibold py-2 px-6 rounded-lg transition">
            <i class="fas fa-search mr-2"></i>Buscar
        </button>
        <a href="<?= APP_URL ?>/clientes"
           class="bg-gray-300 hover:bg-gray-400 text-gray-700 font-semibold py-2 px-4 rounded-lg transition">
            <i class="fas fa-times"></i>
        </a>
    </form>
</div>

<!-- Grid de Clientes -->
<?php if (empty($clientes)): ?>
    <div class="bg-white rounded-xl shadow-md p-12 text-center">
        <i class="fas fa-users text-6xl text-gray-300 mb-4"></i>
        <h3 class="text-xl font-semibold text-gray-700 mb-2">No hay clientes registrados</h3>
        <p class="text-gray-500 mb-6">Comienza agregando el primer cliente</p>
        <a href="<?= APP_URL ?>/clientes/crear"
           class="inline-flex items-center gap-2 bg-primary-500 hover:bg-primary-600 text-white font-bold py-2 px-6 rounded-lg transition">
            <i class="fas fa-user-plus"></i>
            Agregar Cliente
        </a>
    </div>
<?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($clientes as $cliente): ?>
            <div class="bg-white rounded-xl shadow-md hover:shadow-xl transition overflow-hidden">
                <!-- Header -->
                <div class="bg-gradient-to-r from-primary-500 to-primary-600 p-4">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 bg-white rounded-full flex items-center justify-center">
                            <i class="fas fa-user text-2xl text-primary-500"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h3 class="font-bold text-white truncate"><?= htmlspecialchars($cliente['nombre']) ?></h3>
                            <p class="text-xs text-primary-100"><?= $cliente['tipo_doc'] ?>: <?= htmlspecialchars($cliente['numero_doc']) ?></p>
                        </div>
                    </div>
                </div>

                <!-- Contenido -->
                <div class="p-4 space-y-2">
                    <?php if ($cliente['telefono']): ?>
                        <p class="text-sm text-gray-600">
                            <i class="fas fa-phone w-5 text-primary-500"></i>
                            <?= htmlspecialchars($cliente['telefono']) ?>
                        </p>
                    <?php endif; ?>
                    <?php if ($cliente['email']): ?>
                        <p class="text-sm text-gray-600 truncate">
                            <i class="fas fa-envelope w-5 text-primary-500"></i>
                            <?= htmlspecialchars($cliente['email']) ?>
                        </p>
                    <?php endif; ?>
                    <p class="text-sm text-gray-600">
                        <i class="fas fa-map-marker-alt w-5 text-primary-500"></i>
                        <?= htmlspecialchars($cliente['ciudad']) ?>
                    </p>
                    <?php if ($cliente['codeudor_nombre']): ?>
                        <p class="text-sm text-blue-600 font-semibold">
                            <i class="fas fa-user-shield w-5"></i>
                            Codeudor: <?= htmlspecialchars($cliente['codeudor_nombre']) ?>
                        </p>
                    <?php endif; ?>
                </div>

                <!-- Footer con acciones -->
                <div class="bg-gray-50 px-4 py-3 border-t border-gray-200 flex flex-wrap gap-2">
                    <a href="<?= APP_URL ?>/clientes/<?= $cliente['id'] ?>"
                       class="flex-1 text-center bg-blue-500 hover:bg-blue-600 text-white text-sm font-semibold py-2 rounded-lg transition">
                        <i class="fas fa-eye mr-1"></i>Ver
                    </a>
                    <?php if (Auth::role() === 'admin'): ?>
                    <a href="<?= APP_URL ?>/clientes/<?= $cliente['id'] ?>/editar"
                       class="flex-1 text-center bg-gray-600 hover:bg-gray-700 text-white text-sm font-semibold py-2 rounded-lg transition">
                        <i class="fas fa-edit mr-1"></i>Editar
                    </a>
                    <button type="button" 
                            onclick="eliminarCliente(<?= $cliente['id'] ?>, '<?= htmlspecialchars(addslashes($cliente['nombre']), ENT_QUOTES, 'UTF-8') ?>', <?= $cliente['total_contratos'] ?>)"
                            class="w-full mt-1 bg-red-500 hover:bg-red-600 text-white text-sm font-semibold py-2 rounded-lg transition">
                        <i class="fas fa-trash-alt mr-1"></i>Eliminar
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="mt-6 bg-white rounded-xl shadow-md px-6 py-4">
        <p class="text-sm text-gray-600">
            <i class="fas fa-info-circle mr-2"></i>
            Total de clientes activos: <strong><?= count($clientes) ?></strong>
        </p>
    </div>
<?php endif; ?>

<script>
function eliminarCliente(clienteId, nombre, totalContratos) {
    Swal.fire({
        title: '¿Eliminar cliente ' + nombre + '?',
        text: "Esta acción requiere su SEGUNDA CLAVE de seguridad.",
        icon: 'warning',
        input: 'password',
        inputAttributes: {
            autocapitalize: 'off',
            placeholder: 'Ingrese su Segunda Clave'
        },
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: '<i class="fas fa-trash-alt mr-2"></i>Continuar',
        cancelButtonText: 'Cancelar',
        showLoaderOnConfirm: true,
        preConfirm: (segundaClave) => {
            if (!segundaClave) {
                Swal.showValidationMessage('Debe ingresar su segunda clave');
                return false;
            }
            return fetch('<?= APP_URL ?>/usuarios/verificar-segunda-clave', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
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
                Swal.showValidationMessage('Error: ' + (error.message || 'Clave incorrecta'));
            });
        },
        allowOutsideClick: () => !Swal.isLoading()
    }).then((result) => {
        if (!result.isConfirmed) return;

        if (totalContratos > 0) {
            Swal.fire({
                title: 'El cliente tiene ' + totalContratos + ' contrato(s)',
                text: '¿Qué desea hacer con los documentos del cliente?',
                icon: 'question',
                showCancelButton: true,
                showDenyButton: true,
                confirmButtonColor: '#2563eb',
                denyButtonColor: '#dc2626',
                cancelButtonColor: '#6b7280',
                confirmButtonText: '<i class="fas fa-user-slash"></i> Solo el cliente',
                denyButtonText: '<i class="fas fa-trash-alt"></i> Cliente y documentos',
                cancelButtonText: 'Cancelar'
            }).then((opcion) => {
                let modo = '';
                if (opcion.isConfirmed) {
                    modo = 'solo_cliente';
                } else if (opcion.isDenied) {
                    modo = 'con_documentos';
                } else {
                    return;
                }
                enviarEliminacion(clienteId, modo);
            });
        } else {
            enviarEliminacion(clienteId, 'solo_cliente');
        }
    });
}

function enviarEliminacion(clienteId, modo) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '<?= APP_URL ?>/clientes/' + clienteId + '/delete';

    const inputModo = document.createElement('input');
    inputModo.type = 'hidden';
    inputModo.name = 'modo';
    inputModo.value = modo;
    form.appendChild(inputModo);

    const csrfInput = document.createElement('input');
    csrfInput.type = 'hidden';
    csrfInput.name = '_csrf_token';
    csrfInput.value = foralvCsrfToken();
    form.appendChild(csrfInput);

    document.body.appendChild(form);
    form.submit();
}
</script>
