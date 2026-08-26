<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión | <?= APP_NAME ?></title>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        .bg-pattern {
            background-color: #1a1a1a;
            background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23f57c00' fill-opacity='0.1'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
    </style>
</head>
<body class="bg-pattern min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-md">

        <!-- Card de Login -->
        <div class="bg-white rounded-2xl shadow-2xl overflow-hidden">

            <!-- Header -->
            <div class="bg-gradient-to-r from-orange-500 to-orange-600 p-8 text-white text-center">
                <div class="mb-4">
                    <i class="fas fa-hard-hat text-6xl"></i>
                </div>
                <h1 class="text-3xl font-bold mb-2"><?= APP_NAME ?></h1>
                <p class="text-orange-100">Sistema de Gestión de Alquiler</p>
            </div>

            <!-- Mensajes Flash -->
            <?php
            $flash = null;
            if (isset($_SESSION['flash'])) {
                $flash = $_SESSION['flash'];
                unset($_SESSION['flash']);
            }
            ?>

            <?php if ($flash): ?>
            <div class="mx-8 mt-6">
                <div class="p-4 rounded-lg <?php
                    echo $flash['type'] === 'success' ? 'bg-green-50 text-green-800 border border-green-200' : '';
                    echo $flash['type'] === 'error' ? 'bg-red-50 text-red-800 border border-red-200' : '';
                ?>">
                    <div class="flex items-center gap-3">
                        <i class="fas <?php
                            echo $flash['type'] === 'success' ? 'fa-check-circle' : 'fa-times-circle';
                        ?> text-xl"></i>
                        <span class="font-medium"><?= htmlspecialchars($flash['message']) ?></span>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Formulario -->
            <form method="POST" action="<?= APP_URL ?>/login" class="p-8">
                <?= Csrf::field() ?>

                <!-- Identificador -->
                <div class="mb-6">
                    <label for="email" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-user-circle mr-2 text-orange-500"></i>
                        Usuario, Teléfono o Email
                    </label>
                    <input type="text"
                           id="email"
                           name="email"
                           required
                           autofocus
                           placeholder="Ingrese su identificador"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent transition">
                </div>

                <!-- Password -->
                <div class="mb-6">
                    <label for="password" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-lock mr-2 text-orange-500"></i>
                        Contraseña
                    </label>
                    <input type="password"
                           id="password"
                           name="password"
                           required
                           autocomplete="current-password"
                           placeholder="••••••••"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent transition">
                </div>

                <!-- Botón Submit -->
                <button type="submit"
                        class="w-full bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white font-bold py-3 rounded-lg shadow-lg hover:shadow-xl transition-all duration-200 transform hover:-translate-y-0.5">
                    <i class="fas fa-sign-in-alt mr-2"></i>
                    Iniciar Sesión
                </button>

            </form>

            <!-- Footer (Opcional, vacío para mayor limpieza) -->
            <div class="bg-gray-50 px-8 py-4 border-t border-gray-200 text-center">
                <p class="text-xs text-gray-500 italic">
                    Acceso restringido a personal autorizado de FORALV
                </p>
            </div>

        </div>

        <!-- Pie de página -->
        <div class="text-center mt-8 text-white">
            <p class="text-sm opacity-90">
                &copy; <?= date('Y') ?> <?= EMPRESA_NOMBRE ?> - Sistema de Gestión
            </p>
        </div>

    </div>

</body>
</html>
