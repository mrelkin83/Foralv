<?php
/** @var string $titulo */
/** @var string $texto */
/** @var string $tipo ok|warning|error */
$icono = match ($tipo) {
    'ok' => ['fa-circle-check', 'text-green-500', 'bg-green-50'],
    'warning' => ['fa-clock', 'text-yellow-500', 'bg-yellow-50'],
    default => ['fa-circle-xmark', 'text-red-500', 'bg-red-50'],
};
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?> | <?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen flex flex-col">
    <header class="bg-gradient-to-r from-orange-500 to-orange-600 text-white py-4 px-4 text-center shadow">
        <div class="flex items-center justify-center gap-2 text-xl font-bold">
            <i class="fas fa-hard-hat"></i>
            <span><?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center p-4">
        <div class="w-full max-w-md bg-white rounded-2xl shadow-lg p-6 text-center">
            <div class="mx-auto w-20 h-20 rounded-full <?= $icono[2] ?> flex items-center justify-center mb-4">
                <i class="fa-solid <?= $icono[0] ?> text-5xl <?= $icono[1] ?>"></i>
            </div>
            <h1 class="text-2xl font-bold text-gray-900 mb-2"><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="text-gray-600"><?= htmlspecialchars($texto, ENT_QUOTES, 'UTF-8') ?></p>
            <button type="button" id="btn-finalizar"
                    class="mt-6 w-full min-h-[52px] bg-orange-500 hover:bg-orange-600 text-white text-lg font-bold py-3 px-4 rounded-xl transition">
                Finalizar
            </button>
        </div>
    </main>

    <footer class="text-center text-xs text-gray-400 py-4">
        &copy; <?= date('Y') ?> <?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?>
    </footer>
    <script>
    (function () {
        var btn = document.getElementById('btn-finalizar');
        if (!btn) return;
        btn.addEventListener('click', function () {
            // Evita volver con el botón Atrás a pantallas con datos
            try { history.replaceState(null, '', location.pathname); } catch (e) {}
            window.close();
            // Si la ventana sigue abierta (no la abrió un script): mensaje final limpio
            setTimeout(function () {
                var wrap = document.querySelector('main > div');
                if (!wrap) return;
                wrap.textContent = '';
                var p = document.createElement('p');
                p.className = 'text-xl font-bold text-gray-900 mb-6';
                p.textContent = '✔ Proceso terminado. Ya puede cerrar esta ventana.';
                var a = document.createElement('a');
                a.href = 'https://wa.me/';
                a.className = 'block w-full min-h-[52px] bg-green-500 hover:bg-green-600 text-white text-lg font-bold py-3 px-4 rounded-xl transition';
                a.textContent = 'Volver a WhatsApp';
                wrap.appendChild(p);
                wrap.appendChild(a);
                try { history.replaceState(null, '', location.pathname); history.pushState(null, '', location.pathname); window.addEventListener('popstate', function () { history.pushState(null, '', location.pathname); }); } catch (e) {}
            }, 300);
        });
    })();
    </script>
</body>
</html>
