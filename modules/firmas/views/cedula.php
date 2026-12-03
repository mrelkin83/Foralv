<?php
/**
 * Paso previo (público): solo logo, número de contrato y cédula.
 * No muestra ningún otro dato hasta verificar la cédula.
 *
 * @var string $numero
 * @var string $modo   firma|copia
 * @var string $accion URL del POST de verificación
 * @var string|null $error
 */
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$esCopia = $modo === 'copia';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title><?= $esCopia ? 'Copia del contrato' : 'Firma electrónica' ?> | <?= $h(APP_NAME) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen flex flex-col">
    <header class="bg-gradient-to-r from-orange-500 to-orange-600 text-white py-4 px-4 text-center shadow">
        <div class="flex items-center justify-center gap-2 text-xl font-bold">
            <i class="fas fa-hard-hat"></i>
            <span><?= $h(APP_NAME) ?></span>
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center p-4">
        <form method="POST" action="<?= $h($accion) ?>" class="w-full max-w-md bg-white rounded-2xl shadow-lg p-6 space-y-4">
            <?= Csrf::field() ?>

            <div class="text-center">
                <div class="mx-auto w-16 h-16 rounded-full bg-orange-50 flex items-center justify-center mb-3">
                    <i class="fas fa-file-contract text-3xl text-orange-500"></i>
                </div>
                <h1 class="text-xl font-bold text-gray-900">
                    Contrato N.° <?= $h($numero) ?> <?= $esCopia ? 'firmado' : 'para firma' ?>
                </h1>
                <p class="text-sm text-gray-500 mt-1">Para continuar, confirme su identidad.</p>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 text-sm flex gap-2" role="alert">
                    <i class="fas fa-circle-exclamation mt-0.5"></i>
                    <span><?= $h($error) ?></span>
                </div>
            <?php endif; ?>

            <div>
                <label for="cedula" class="block text-sm font-semibold text-gray-700 mb-1">Número de cédula</label>
                <input type="text" id="cedula" name="cedula" inputmode="numeric" autocomplete="off" required autofocus
                       class="w-full border border-gray-300 rounded-lg px-3 py-3 text-lg focus:outline-none focus:ring-2 focus:ring-orange-500"
                       placeholder="Solo números">
            </div>

            <button type="submit"
                    class="w-full bg-orange-500 hover:bg-orange-600 text-white font-bold py-3 rounded-lg transition flex items-center justify-center gap-2 text-lg">
                Continuar <i class="fas fa-arrow-right"></i>
            </button>
        </form>
    </main>

    <footer class="text-center text-xs text-gray-400 py-4">
        &copy; <?= date('Y') ?> <?= $h(APP_NAME) ?>
    </footer>
</body>
</html>
