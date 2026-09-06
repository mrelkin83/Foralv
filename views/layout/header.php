<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
    <title><?= $title ?? 'Dashboard' ?> | <?= APP_NAME ?></title>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Font Awesome para iconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Configuración de Tailwind personalizada -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#fff7ed',
                            100: '#ffedd5',
                            200: '#fed7aa',
                            300: '#fdba74',
                            400: '#fb923c',
                            500: '#f57c00',  // Naranja construcción FORALV
                            600: '#ea580c',
                            700: '#c2410c',
                            800: '#9a3412',
                            900: '#7c2d12',
                        }
                    }
                }
            }
        }
    </script>

    <!-- CSS personalizado -->
    <style>
        /* Animación de carga */
        .loader {
            border-top-color: #f57c00;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Estilo para el sidebar activo */
        .sidebar-link.active {
            background-color: #f57c00;
            color: white;
        }

        /* ══════════════════════════════════════════════════════════
           Componentes mobile-first FORALV (.fv-*)
           Tab bar inferior, FAB y bottom sheet de acciones.
           Solo se muestran en móvil (<768px); el sheet vale para
           escritorio también (max-width y centrado).
           ══════════════════════════════════════════════════════════ */

        /* ── Kebab (⋮) de acciones por fila — visible en todos los tamaños ── */
        .fv-kebab {
            background: none; border: none; cursor: pointer;
            font-size: 20px; line-height: 1; padding: 2px 12px;
            border-radius: 8px; color: #6b7280; font-weight: 700;
        }
        .fv-kebab:hover { background: #f3f4f6; color: #111827; }
        .fv-kebab:active { transform: scale(.94); }
        /* Variante para cabeceras oscuras o con gradiente */
        .fv-kebab--light { color: #fff; }
        .fv-kebab--light:hover { background: rgba(255,255,255,.2); color: #fff; }

        /* ── Bottom sheet genérico ── */
        #fv-sheet-backdrop {
            display: none; position: fixed; inset: 0;
            background: rgba(15,23,42,.5); z-index: 120;
        }
        #fv-sheet {
            display: none; position: fixed; left: 0; right: 0; bottom: 0; z-index: 121;
            background: #fff; border-radius: 20px 20px 0 0;
            box-shadow: 0 -12px 40px rgba(0,0,0,.25);
            padding: 10px 12px calc(12px + env(safe-area-inset-bottom, 0px));
            animation: fvSheetUp .22s ease-out; max-width: 520px; margin: 0 auto;
        }
        @keyframes fvSheetUp { from { transform: translateY(100%); } to { transform: translateY(0); } }
        .fv-handle { width: 40px; height: 4px; border-radius: 99px; background: #e5e7eb; margin: 4px auto 10px; }
        .fv-sheet-head { padding: 0 8px 10px; border-bottom: 1px solid #f1f5f9; margin-bottom: 6px; }
        .fv-sheet-title { font-weight: 800; font-size: 16px; color: #111827; }
        .fv-sheet-sub { font-size: 12px; color: #6b7280; margin-top: 2px; }
        .fv-item {
            display: flex; align-items: center; gap: 12px; width: 100%; text-align: left;
            background: none; border: none; cursor: pointer; padding: 14px 10px;
            border-radius: 12px; font-size: 15px; font-weight: 600; color: #111827;
        }
        .fv-item:hover { background: #f3f4f6; }
        .fv-item--danger { color: #dc2626; }
        .fv-item i { width: 20px; text-align: center; }

        /* ── Tab bar y FAB: ocultos por defecto, visibles solo en móvil ── */
        #fv-fab, #fv-tabbar { display: none; }

        @media (max-width: 767px) {
            main { padding-bottom: 84px !important; }

            #fv-tabbar {
                display: flex; position: fixed; left: 0; right: 0; bottom: 0; z-index: 90;
                background: #111827; border-top: 1px solid #1f2937;
                padding: 6px 4px calc(6px + env(safe-area-inset-bottom, 0px));
                box-shadow: 0 -6px 20px rgba(0,0,0,.25);
            }
            .fv-tab {
                flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center;
                gap: 3px; padding: 6px 2px; text-decoration: none;
                color: #9ca3af; font-size: 11px; font-weight: 600; border-radius: 12px;
            }
            .fv-tab i { font-size: 19px; }
            .fv-tab--on { color: #f57c00; }

            #fv-fab {
                display: flex; align-items: center; justify-content: center;
                position: fixed; right: 18px; bottom: 90px; z-index: 91;
                width: 58px; height: 58px; border-radius: 50%; font-size: 20px;
                background: linear-gradient(135deg, #f57c00, #c2410c);
                color: #fff; box-shadow: 0 10px 25px rgba(0,0,0,.35); text-decoration: none;
            }
            #fv-fab:active { transform: scale(.94); }
        }
    </style>
</head>
<body class="bg-gray-100 font-sans">

    <div class="flex h-screen overflow-hidden">

        <!-- Fondo oscuro para cerrar el menú móvil al tocar fuera -->
        <div id="sidebarBackdrop" class="hidden fixed inset-0 bg-black/50 z-30 md:hidden"></div>

        <!-- ════════════════════════════════════════════════════════ -->
        <!-- SIDEBAR -->
        <!-- ════════════════════════════════════════════════════════ -->
        <aside id="sidebar"
               class="w-64 bg-gray-900 text-white flex-shrink-0 flex flex-col
                      fixed inset-y-0 left-0 z-40 -translate-x-full transition-transform duration-300 ease-in-out
                      md:static md:translate-x-0">

            <!-- Logo -->
            <div class="p-6 bg-gray-800 border-b border-gray-700 flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-primary-500">
                        <i class="fas fa-hard-hat mr-2"></i>
                        <?= APP_NAME ?>
                    </h1>
                    <p class="text-xs text-gray-400 mt-1">Gestión de Alquiler</p>
                </div>
                <button id="sidebarClose" type="button" aria-label="Cerrar menú" class="md:hidden text-gray-400 hover:text-white text-xl p-1">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <!-- Navegación -->
            <nav class="flex-1 overflow-y-auto py-4">
                <ul class="space-y-1 px-3">

                    <li>
                        <a href="<?= APP_URL ?>/dashboard"
                           class="sidebar-link flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-gray-800 transition <?= ($_SERVER['REQUEST_URI'] == '/dashboard' || $_SERVER['REQUEST_URI'] == '/') ? 'active' : '' ?>">
                            <i class="fas fa-home w-5"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>

                    <li>
                        <a href="<?= APP_URL ?>/caja"
                           class="sidebar-link flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-gray-800 transition <?= strpos($_SERVER['REQUEST_URI'], '/caja') !== false ? 'active' : '' ?>">
                            <i class="fas fa-cash-register w-5"></i>
                            <span>Caja</span>
                        </a>
                    </li>

                    <li>
                        <a href="<?= APP_URL ?>/contratos"
                           class="sidebar-link flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-gray-800 transition <?= strpos($_SERVER['REQUEST_URI'], '/contratos') !== false ? 'active' : '' ?>">
                            <i class="fas fa-file-contract w-5"></i>
                            <span>Contratos</span>
                        </a>
                    </li>

                    <li>
                        <a href="<?= APP_URL ?>/clientes"
                           class="sidebar-link flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-gray-800 transition <?= strpos($_SERVER['REQUEST_URI'], '/clientes') !== false ? 'active' : '' ?>">
                            <i class="fas fa-users w-5"></i>
                            <span>Clientes</span>
                        </a>
                    </li>

                    <li>
                        <a href="<?= APP_URL ?>/equipos"
                           class="sidebar-link flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-gray-800 transition <?= strpos($_SERVER['REQUEST_URI'], '/equipos') !== false ? 'active' : '' ?>">
                            <i class="fas fa-tools w-5"></i>
                            <span>Equipos</span>
                        </a>
                    </li>

                    <li>
                        <a href="<?= APP_URL ?>/cuentas-cobro"
                           class="sidebar-link flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-gray-800 transition <?= strpos($_SERVER['REQUEST_URI'], '/cuentas-cobro') !== false ? 'active' : '' ?>">
                            <i class="fas fa-file-invoice-dollar w-5"></i>
                            <span>Cuentas de Cobro</span>
                        </a>
                    </li>

                    <li>
                        <a href="<?= APP_URL ?>/documentos"
                           class="sidebar-link flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-gray-800 transition <?= strpos($_SERVER['REQUEST_URI'], '/documentos') !== false ? 'active' : '' ?>">
                            <i class="fas fa-file-pdf w-5"></i>
                            <span>Documentos</span>
                        </a>
                    </li>

                    <li>
                        <a href="<?= APP_URL ?>/reportes"
                           class="sidebar-link flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-gray-800 transition <?= strpos($_SERVER['REQUEST_URI'], '/reportes') !== false ? 'active' : '' ?>">
                            <i class="fas fa-chart-bar w-5"></i>
                            <span>Reportes</span>
                        </a>
                    </li>

                    <!-- Separador -->
                    <?php if (Auth::role() === 'admin'): ?>
                    <li class="my-3 border-t border-gray-700"></li>

                    <!-- ADMINISTRACIÓN (Solo Admin) -->
                    <li>
                        <div class="px-4 py-2 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                            Administración
                        </div>
                    </li>

                    <li>
                        <a href="<?= APP_URL ?>/usuarios"
                           class="sidebar-link flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-gray-800 transition <?= strpos($_SERVER['REQUEST_URI'], '/usuarios') !== false ? 'active' : '' ?>">
                            <i class="fas fa-users-cog w-5"></i>
                            <span>Usuarios</span>
                        </a>
                    </li>

                    <li>
                        <a href="<?= APP_URL ?>/auditoria"
                           class="sidebar-link flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-gray-800 transition <?= strpos($_SERVER['REQUEST_URI'], '/auditoria') !== false ? 'active' : '' ?>">
                            <i class="fas fa-history w-5"></i>
                            <span>Auditoría</span>
                        </a>
                    </li>
                    <?php endif; ?>

                </ul>
            </nav>

            <!-- Usuario -->
            <div class="p-4 bg-gray-800 border-t border-gray-700">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 rounded-full bg-primary-500 flex items-center justify-center text-white font-bold shadow-inner">
                        <?= strtoupper(substr(Auth::name() ?? 'U', 0, 1)) ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-bold truncate text-white"><?= Auth::name() ?></p>
                        <p class="text-[10px] text-gray-400 uppercase tracking-widest font-bold"><?= Auth::role() ?></p>
                    </div>
                </div>
                
                <div class="grid grid-cols-2 gap-2">
                    <a href="<?= APP_URL ?>/perfil"
                       class="flex items-center justify-center gap-1.5 px-3 py-2 bg-gray-700 hover:bg-gray-600 text-gray-200 rounded-lg transition text-xs font-bold border border-gray-600 shadow-sm"
                       title="Configuración de Perfil y Seguridad">
                        <i class="fas fa-cog"></i>
                        <span>Ajustes</span>
                    </a>
                    <a href="<?= APP_URL ?>/logout"
                       class="flex items-center justify-center gap-1.5 px-3 py-2 bg-red-600/20 hover:bg-red-600 text-red-500 hover:text-white rounded-lg transition text-xs font-bold border border-red-900/30 shadow-sm">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Salir</span>
                    </a>
                </div>
            </div>

        </aside>

        <!-- ════════════════════════════════════════════════════════ -->
        <!-- CONTENIDO PRINCIPAL -->
        <!-- ════════════════════════════════════════════════════════ -->
        <div class="flex-1 flex flex-col overflow-hidden">

            <!-- Header superior -->
            <header class="bg-white shadow-sm border-b border-gray-200 px-4 md:px-6 py-4">
                <div class="flex items-center justify-between">

                    <div class="flex items-center gap-3 min-w-0">
                        <!-- Botón menú móvil -->
                        <button id="sidebarToggle" type="button" aria-label="Abrir menú"
                                class="md:hidden text-gray-600 hover:text-gray-900 text-xl p-1 flex-shrink-0">
                            <i class="fas fa-bars"></i>
                        </button>

                        <!-- Breadcrumbs -->
                        <div class="min-w-0">
                            <h2 class="text-xl md:text-2xl font-bold text-gray-800 truncate">
                                <?= $title ?? 'Dashboard' ?>
                            </h2>
                        <?php if (isset($breadcrumbs) && is_array($breadcrumbs)): ?>
                        <nav class="text-sm text-gray-600 mt-1">
                            <?php foreach ($breadcrumbs as $i => $crumb): ?>
                                <?php if ($i > 0): ?><span class="mx-2">/</span><?php endif; ?>
                                <?php if (isset($crumb['url'])): ?>
                                    <a href="<?= $crumb['url'] ?>" class="hover:text-primary-500"><?= $crumb['label'] ?></a>
                                <?php else: ?>
                                    <span><?= $crumb['label'] ?></span>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </nav>
                        <?php endif; ?>
                        </div>
                    </div>

                    <!-- Acciones rápidas -->
                    <div class="flex items-center gap-3">
                        <span class="hidden sm:inline text-sm text-gray-600">
                            <i class="fas fa-calendar-alt mr-1"></i>
                            <?php 
                            $formatter = new IntlDateFormatter('es_CO', IntlDateFormatter::LONG, IntlDateFormatter::NONE);
                            echo $formatter->format(new DateTime());
                            ?>
                        </span>
                    </div>

                </div>
            </header>

            <!-- Contenido scrolleable -->
            <main class="flex-1 overflow-y-auto bg-gray-50 p-6">

                <!-- Mensajes Flash -->
                <?php
                $flash = null;
                if (isset($_SESSION['flash'])) {
                    $flash = $_SESSION['flash'];
                    unset($_SESSION['flash']);
                }
                ?>

                <?php if ($flash): ?>
                <script>
                window.foralvFlash = <?= json_encode($flash, JSON_UNESCAPED_UNICODE) ?>;
                </script>
                <?php endif; ?>

                <!-- Aquí va el contenido de cada vista -->
