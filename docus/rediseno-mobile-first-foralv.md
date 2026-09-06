# Rediseño Mobile-First del Panel FORALV

> **Uso**: incluye este documento en el contexto del proyecto (o pégalo como instrucción) cuando quieras aplicar al panel de FORALV el sistema de rediseño móvil probado en MisRifas, **adaptado a la arquitectura real de este proyecto**: PHP multi-página con MVC propio (`core/Router.php`, módulos en `modules/*/views/*.php`), layout compartido (`views/layout/header.php` + `footer.php`), Tailwind por CDN, Font Awesome 6 y SweetAlert2. Los snippets son plantillas: adapta nombres, no la estructura.

---

## Rol y objetivo

Eres un desarrollador frontend aplicando un rediseño **mobile-first** al panel administrativo de FORALV (gestión de alquiler de maquinaria). El objetivo es que el panel se sienta como una **app nativa en el teléfono** sin degradar la experiencia de escritorio ni romper ninguna función existente. No es una reescritura: es una capa de patrones sobre lo que ya funciona.

**Diferencia clave con el sistema original**: FORALV **no es una SPA**. No hay router JS de secciones (`switchTo`); cada módulo es una página completa renderizada por PHP y la navegación es por URL. Por lo tanto:

- El estado activo de la navegación se resuelve **en PHP con `$_SERVER['REQUEST_URI']`**, igual que ya lo hace el sidebar — no con hooks JS.
- El refresco tras mutación ya funciona por el patrón **POST → redirect → flash** (SweetAlert vía `window.foralvFlash`). No hay que inventar refresco selectivo de secciones.
- Los componentes globales (tab bar, FAB, sheet) viven en el **layout** (`header.php`/`footer.php`) para existir en todas las páginas con un solo markup.

## Principios innegociables

1. **Una sola base de código.** Nada de "versión móvil" aparte: los componentes móviles (tab bar, FAB, sheets) se ocultan/muestran con media queries (o `md:hidden` de Tailwind) sobre el mismo HTML.
2. **El escritorio no se toca salvo para mejorar.** El sidebar (que ya tiene toggle móvil funcional con backdrop), las tablas y los flujos de escritorio siguen funcionando igual; los componentes nuevos conviven.
3. **Paridad entre roles.** FORALV tiene un solo panel con dos roles (`admin` y `empleado` vía `Auth::role()`). Todo patrón se verifica con AMBOS roles: el admin ve acciones extra (Editar, Eliminar, Usuarios, Auditoría) que deben aparecer condicionalmente también en los componentes nuevos, con el mismo `<?php if (Auth::role() === 'admin'): ?>` que ya usan las vistas.
4. **Tailwind por CDN = todas las clases existen.** Este proyecto carga `cdn.tailwindcss.com` (runtime, sin purgado), así que cualquier clase de Tailwind funciona, incluida la paleta `primary` personalizada (naranja construcción `#f57c00`). Aun así, los componentes nuevos usan **CSS propio con prefijo `.fv-`** en el `<style>` del header — así sobreviven si algún día se migra a Tailwind compilado, y no dependen de clases arbitrarias del CDN.
5. **Todo dato de usuario se escapa.** En PHP, todo lo que se interpola en HTML pasa por `htmlspecialchars()` (varias vistas ya lo hacen, otras no — ciérralo al tocar cada lista). **Cuidado especial con interpolaciones dentro de atributos `onclick`** (p. ej. `confirmarEliminar('...', '¿Eliminar contrato <?= $contrato['numero'] ?>?')` interpola sin escapar): pásalas a `data-*` attributes leídos desde JS, o escápalas con `htmlspecialchars(..., ENT_QUOTES)`.
6. **Toda lista tiene estado vacío con CTA.** Las listas son server-rendered, así que no hay estado "cargando": los dos estados obligatorios son vacío (mensaje + icono + botón "Crear el primero", como ya hace `contratos/views/index.php`) y contenido. El estado "cargando" solo aplica a las partes AJAX (verificación de segunda clave, sincronizar datos).
7. **Verificación real, no fe.** Cada pieza se prueba en navegador real a ~390 px de ancho Y en escritorio, con clicks reales, con ambos roles. Verifica en local (Laragon) antes de empaquetar para producción (Hostinger).

```js
// Escapador estándar para lo poco que se renderiza por JS:
function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, c =>
        ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}
```

---

## 1. Tab bar inferior (navegación móvil)

**Qué es**: barra fija al fondo de la pantalla con las 4-5 secciones más usadas, solo visible en móvil (≤768 px, breakpoint `md` que ya usa el sidebar). El sidebar de escritorio y el hamburguesa móvil quedan intactos: la tab bar es el acceso rápido; el hamburguesa sigue dando acceso a todo (Cuentas de Cobro, Documentos, Reportes, Usuarios, Auditoría, Perfil).

**Tabs elegidas por frecuencia de uso** (no por jerarquía del menú):
Dashboard · Caja · Contratos · Clientes · Equipos

**Reglas**:
- Vive en `views/layout/footer.php` (antes de cerrar `</body>`) para existir en todas las páginas.
- Cada tab: icono Font Awesome (ya cargado — no agregues SVGs nuevos) + etiqueta corta de una palabra.
- La tab activa se resuelve **en PHP** con el mismo patrón del sidebar: `strpos($_SERVER['REQUEST_URI'], '/caja') !== false`.
- `env(safe-area-inset-bottom)` para teléfonos con notch/gesto.
- El `<main>` recibe `padding-bottom` en móvil para que el contenido no quede debajo de la barra.

```php
<!-- footer.php, solo móvil -->
<nav id="fv-tabbar" aria-label="Navegación principal">
    <?php
    $fvTabs = [
        ['/dashboard', 'fa-home',          'Inicio'],
        ['/caja',      'fa-cash-register', 'Caja'],
        ['/contratos', 'fa-file-contract', 'Contratos'],
        ['/clientes',  'fa-users',         'Clientes'],
        ['/equipos',   'fa-tools',         'Equipos'],
    ];
    $uri = $_SERVER['REQUEST_URI'];
    foreach ($fvTabs as [$ruta, $icono, $label]):
        $on = ($ruta === '/dashboard')
            ? ($uri === '/dashboard' || $uri === '/')
            : (strpos($uri, $ruta) !== false);
    ?>
    <a href="<?= APP_URL . $ruta ?>" class="fv-tab <?= $on ? 'fv-tab--on' : '' ?>">
        <i class="fas <?= $icono ?>"></i>
        <span><?= $label ?></span>
    </a>
    <?php endforeach; ?>
</nav>
```

```css
#fv-fab, #fv-tabbar { display: none; }
@media (max-width: 767px) {
    main { padding-bottom: 78px !important; }
    #fv-tabbar {
        display: flex; position: fixed; left: 0; right: 0; bottom: 0; z-index: 90;
        background: #111827; border-top: 1px solid #1f2937;   /* gray-900 / gray-800, como el sidebar */
        padding: 6px 4px calc(6px + env(safe-area-inset-bottom, 0px));
        box-shadow: 0 -6px 20px rgba(0,0,0,.25);
    }
    .fv-tab {
        flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center;
        gap: 3px; padding: 6px 2px; text-decoration: none;
        color: #9ca3af; font-size: 11px; font-weight: 600; border-radius: 12px;
    }
    .fv-tab i { font-size: 19px; }
    .fv-tab--on { color: #f57c00; }   /* naranja FORALV */
}
```

## 2. FAB (botón de acción flotante)

**Qué es**: botón circular flotante para LA acción primaria de creación **de la página actual** (una sola). Solo móvil; se posiciona encima de la tab bar. Como FORALV es multi-página, el FAB es **contextual por módulo** y se define en el layout con un mapa URL → acción:

```php
<?php
$fvFabMap = [
    '/contratos' => ['/contratos/crear', 'Nuevo contrato'],
    '/clientes'  => ['/clientes/crear',  'Nuevo cliente'],
    '/equipos'   => ['/equipos/crear',   'Nuevo equipo'],
    '/caja'      => ['/caja/crear',      'Nuevo movimiento'],
];
$fvFab = null;
foreach ($fvFabMap as $ruta => $def) {
    // Solo en el index del módulo, no en /crear ni /editar (ahí estorba al formulario)
    if (rtrim($_SERVER['REQUEST_URI'], '/') === $ruta) { $fvFab = $def; break; }
}
?>
<?php if ($fvFab): ?>
<a id="fv-fab" href="<?= APP_URL . $fvFab[0] ?>" aria-label="<?= $fvFab[1] ?>" title="<?= $fvFab[1] ?>">
    <i class="fas fa-plus"></i>
</a>
<?php endif; ?>
```

```css
@media (max-width: 767px) {
    #fv-fab {
        display: flex; align-items: center; justify-content: center;
        position: fixed; right: 18px; bottom: 84px; z-index: 91;
        width: 58px; height: 58px; border-radius: 50%; font-size: 20px;
        background: linear-gradient(135deg, #f57c00, #c2410c);
        color: #fff; box-shadow: 0 10px 25px rgba(0,0,0,.35); text-decoration: none;
    }
    #fv-fab:active { transform: scale(.94); }
}
```

Verifica antes las rutas reales de creación en `core/Router.php` — no asumas que todas siguen el patrón `/crear`.

## 3. Menú de usuario

FORALV ya tiene el bloque de usuario (avatar con inicial, nombre, rol, Ajustes, Salir) **al pie del sidebar**, y en móvil el sidebar completo se abre con el hamburguesa. Ese patrón ya cumple la regla de "un solo menú": **no agregues un segundo menú de avatar en el header**. Mejoras permitidas:

- Asegúrate de que el bloque de usuario sea visible sin scroll al abrir el menú móvil (el `<nav>` tiene `overflow-y-auto`; el bloque de usuario está fuera y fijo abajo — correcto, consérvalo).
- "Salir" ya está en color de peligro. El logout redirige al **login** (`/login`): correcto para FORALV, que es un sistema interno sin página pública — no apliques la regla "logout → home pública" del sistema original.

## 4. Menú de 3 puntos (⋮) + bottom sheet de acciones

**El patrón central del rediseño.** Toda fila de tabla que tenga iconos de acción en línea (👁️ Ver / ✏️ Editar / 🗑️ Eliminar, como `contratos/views/index.php:120-137`) los reemplaza por **un solo botón ⋮** que abre una **hoja inferior (bottom sheet)** estilo app nativa. Vale para escritorio también (la hoja tiene `max-width` y se centra).

**Componente genérico**, uno solo, en `footer.php`, reutilizado por todas las listas:

```html
<div id="fv-sheet-backdrop" onclick="fvCloseSheet()"></div>
<div id="fv-sheet" role="dialog" aria-modal="true">
    <div class="fv-handle"></div>
    <div class="fv-sheet-head">
        <div class="fv-sheet-title" id="fv-sheet-title"></div>
        <div class="fv-sheet-sub" id="fv-sheet-sub"></div>
    </div>
    <div id="fv-sheet-actions"></div>
</div>
```

```css
#fv-sheet-backdrop { display:none; position:fixed; inset:0; background:rgba(15,23,42,.5); z-index:120; }
#fv-sheet {
    display:none; position:fixed; left:0; right:0; bottom:0; z-index:121;
    background:#fff; border-radius:20px 20px 0 0; box-shadow:0 -12px 40px rgba(0,0,0,.25);
    padding:10px 12px calc(12px + env(safe-area-inset-bottom,0px));
    animation:fvSheetUp .22s ease-out; max-width:520px; margin:0 auto;
}
@keyframes fvSheetUp { from{transform:translateY(100%);} to{transform:translateY(0);} }
.fv-handle { width:40px; height:4px; border-radius:99px; background:#e5e7eb; margin:4px auto 10px; }
.fv-sheet-head { padding:0 8px 10px; border-bottom:1px solid #f1f5f9; margin-bottom:6px; }
.fv-sheet-title { font-weight:800; font-size:16px; }
.fv-sheet-sub { font-size:12px; color:#6b7280; margin-top:2px; }
.fv-item { display:flex; align-items:center; gap:12px; width:100%; text-align:left; background:none;
           border:none; cursor:pointer; padding:14px 10px; border-radius:12px; font-size:15px; font-weight:600; }
.fv-item:hover { background:#f3f4f6; }
.fv-item--danger { color:#dc2626; }
```

```js
(function () {
    function el(id){ return document.getElementById(id); }
    window.fvShowSheet  = function(){ el('fv-sheet').style.display='block'; el('fv-sheet-backdrop').style.display='block'; document.body.style.overflow='hidden'; };
    window.fvCloseSheet = function(){ el('fv-sheet').style.display='none';  el('fv-sheet-backdrop').style.display='none';  document.body.style.overflow=''; };

    // API genérica: título, subtítulo y acciones [{label, icon, onClick|href, danger}]
    window.fvOpenSheet = function(title, sub, items){
        el('fv-sheet-title').textContent = title || '';
        el('fv-sheet-sub').textContent = sub || '';
        var body = el('fv-sheet-actions');
        body.innerHTML = '';
        (items || []).forEach(function(it){
            var b = document.createElement('button');
            b.className = 'fv-item' + (it.danger ? ' fv-item--danger' : '');
            b.innerHTML = (it.icon ? '<i class="fas ' + it.icon + '" style="width:20px;text-align:center;"></i>' : '') +
                          '<span></span>';
            b.querySelector('span').textContent = it.label;   // texto siempre por textContent, nunca innerHTML
            b.addEventListener('click', function(){
                fvCloseSheet();                                // cerrar ANTES de ejecutar
                if (it.href) { window.location.href = it.href; } else { it.onClick(); }
            });
            body.appendChild(b);
        });
        fvShowSheet();
    };
    document.addEventListener('keydown', function(e){ if (e.key === 'Escape') fvCloseSheet(); });
})();
```

**Cómo lo consume una lista server-rendered** (sin datasets `window.__*` — los datos van en `data-*` de la fila):

```php
<td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
    <button type="button" class="fv-kebab" aria-label="Acciones" title="Acciones"
            data-id="<?= (int)$contrato['id'] ?>"
            data-numero="<?= htmlspecialchars($contrato['numero'], ENT_QUOTES) ?>"
            data-cliente="<?= htmlspecialchars($contrato['cliente_nombre'], ENT_QUOTES) ?>"
            data-estado="<?= htmlspecialchars($contrato['estado'], ENT_QUOTES) ?>"
            onclick="abrirSheetContrato(this)">⋮</button>
</td>
```

```js
function abrirSheetContrato(btn) {
    var d = btn.dataset;
    var base = FORALV_URL + '/contratos/' + d.id;
    var items = [{ label: 'Ver detalles', icon: 'fa-eye', href: base }];
    if (FORALV_ROLE === 'admin') {
        if (d.estado !== 'finalizado' && d.estado !== 'cancelado') {
            items.push({ label: 'Editar', icon: 'fa-edit', href: base + '/editar' });
        }
        items.push({ label: 'Eliminar', icon: 'fa-trash', danger: true,
                     onClick: function(){ confirmarEliminar(base + '/delete', '¿Eliminar contrato ' + d.numero + '?'); } });
    }
    fvOpenSheet('Contrato ' + d.numero, d.cliente, items);
}
```

**Reglas del patrón**:
- `FORALV_URL` y `FORALV_ROLE` se exponen una sola vez en el layout: `<script>const FORALV_URL = '<?= APP_URL ?>'; const FORALV_ROLE = '<?= Auth::role() ?>';</script>`. Ojo: el rol en JS es solo para UI — la autorización real sigue siendo del backend, que ya la valida.
- Las acciones del sheet son **condicionales al estado** del ítem y al rol, replicando exactamente las condiciones PHP existentes (p. ej. no "Editar" si finalizado/cancelado; "Eliminar" y "Editar" solo admin).
- La acción destructiva va al final, marcada `danger`, y conserva `confirmarEliminar()` **con su verificación de SEGUNDA CLAVE** — ese flujo con SweetAlert no se toca.
- El wrapper cierra el sheet ANTES de ejecutar la acción.
- No dejes los iconos de acción en fila Y el ⋮ a la vez: el ⋮ los reemplaza (en móvil y escritorio).
- En vistas de detalle como `contratos/views/show.php` (sección "Documentos a Imprimir"), los botones grandes y de un solo propósito NO se convierten a sheet — el patrón es para filas repetidas con múltiples acciones.

```css
.fv-kebab { background:none; border:none; cursor:pointer; font-size:20px; line-height:1;
            padding:2px 12px; border-radius:8px; color:#6b7280; font-weight:700; }
.fv-kebab:hover { background:#f3f4f6; color:#111827; }
.fv-kebab:active { transform:scale(.94); }
```

## 5. Tarjetas en móvil (listas de entidades)

Las tablas de FORALV (contratos, clientes, equipos, caja) son anchas: en móvil, la tabla con `overflow-x-auto` funciona pero se siente a web vieja. Para las listas principales, agrega una **vista de tarjetas solo-móvil** renderizada por el MISMO loop PHP (un `<div class="md:hidden">` con tarjetas + la tabla existente con `hidden md:block` — mismo dato, mismo loop, dos presentaciones; esta es la excepción permitida al principio 1 porque el contenido sale del mismo foreach, sin duplicar lógica).

Anatomía de la tarjeta (ejemplo contratos):

1. **Fila superior**: número del contrato (bold) + badge de estado (reutiliza el mismo `match()` de clases que la tabla) + botón ⋮ a la derecha.
2. **Cliente** en texto tenue.
3. **Fila de datos**: fechas (con el caso `∞ Indefinido` que ya maneja la tabla) + valor total (o "Por liquidar" en amarillo para indefinidos sin liquidar).

```php
<!-- Móvil: tarjetas (mismo foreach que la tabla) -->
<div class="md:hidden space-y-3">
    <?php foreach ($contratos as $contrato): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 contrato-row"
         data-search="<?= htmlspecialchars(strtolower($contrato['numero'] . ' ' . $contrato['cliente_nombre']), ENT_QUOTES) ?>"
         data-estado="<?= htmlspecialchars($contrato['estado'], ENT_QUOTES) ?>">
        <!-- fila superior: número + badge + ⋮ ... -->
    </div>
    <?php endforeach; ?>
</div>
```

**Importante**: los filtros JS existentes (`filtrarContratos()`) seleccionan por clase `.contrato-row` — dale la misma clase y los mismos `data-*` a la tarjeta y el filtro/búsqueda funcionan en ambas vistas sin tocar el JS. Los equipos no tienen fotos en el sistema: usa icono Font Awesome temático sobre fondo con gradiente en lugar de imagen 16:9.

## 6. Formularios en móvil

Los formularios de FORALV (crear contrato con múltiples equipos, clientes, etc.) son páginas completas — no los muevas a sheets. Reglas móviles para formularios:

- Grids de campos: `grid-cols-1 md:grid-cols-2` (nunca 2 columnas en móvil).
- Botones de submit de ancho completo en móvil (`w-full md:w-auto`).
- **Gotcha crítico de CSS**: `position:fixed` (sheet, FAB, tab bar) se rompe si un ancestro tiene `backdrop-filter`, `transform` o `filter`. El layout de FORALV usa `overflow-hidden` en el contenedor flex principal: los componentes fijos **deben ser hijos directos de `<body>`** (por eso viven en footer.php después del cierre del contenedor, no dentro de `<main>`).

## 7. Estados, refresco y datos

- **Estado vacío con CTA** en toda lista: icono FA grande + mensaje + link "Crear el primero" (patrón ya presente en contratos — replícalo en las listas que no lo tengan). Aplícalo también a la vista de tarjetas móvil.
- **Refresco tras mutación**: ya resuelto por POST → redirect → flash (`$_SESSION['flash']` → `window.foralvFlash` → SweetAlert). No agregues AJAX de refresco; conserva el patrón.
- Fechas con `date('d/m/Y', ...)` en PHP (patrón existente); dinero con `number_format($v, 0, ',', '.')` en PHP o `formatCOP()` en JS — nunca formateos ad-hoc nuevos.

## 8. Accesibilidad y detalles

- Todo botón icónico lleva `aria-label` y `title` (los kebabs, el FAB, los toggles del sidebar ya los tienen — mantén el estándar).
- El sheet: `role="dialog" aria-modal="true"`, cierra con backdrop y con Escape.
- `:active { transform: scale(.94) }` en FAB y kebabs — feedback táctil barato.
- Tablas que se conserven en móvil: ya tienen wrapper `overflow-x-auto`; agrega `-webkit-overflow-scrolling:touch`. Nunca scroll horizontal del body.
- Stat-cards del dashboard: `min-width:0` en la tarjeta y su contenido, `word-break:break-word` en cifras grandes (los valores COP largos como $12.345.678 desbordan los grids).
- El breakpoint del proyecto es **`md` (768px)** — el mismo que ya usa el sidebar. No introduzcas breakpoints nuevos.

## 9. Orden de implementación probado

Aplica en este orden; cada paso se verifica en navegador (≈390 px y escritorio, ambos roles) antes del siguiente:

1. **Auditoría**: mapa de rutas reales en `core/Router.php` (especialmente las de creación para el FAB), inventario de listas con acciones en fila (contratos, clientes, equipos, caja, cuentas de cobro, usuarios), y qué vistas ya escapan con `htmlspecialchars` y cuáles no. *Limpieza previa detectada: `views/layout/footer.php` tiene un bloque `</body></html>` + estilos duplicado al final (líneas posteriores al primer `</html>`) — elimínalo antes de agregar componentes al footer.*
2. **Tab bar + FAB** en `footer.php`, CSS `.fv-*` en `header.php`, activo por `REQUEST_URI`.
3. **Componente sheet genérico** en `footer.php` + conversión de la primera lista (contratos, la más usada) al patrón ⋮, moviendo las interpolaciones de `onclick` a `data-*` escapados.
4. **Conversión del resto de listas**, una a una (clientes → equipos → caja → cuentas de cobro → usuarios), cerrando los escapes faltantes por el camino.
5. **Tarjetas móviles** para las listas principales (contratos primero), compartiendo loop, clases de filtro y `data-*` con la tabla.
6. **Refinamiento**: chips de estado/tiempo en tarjetas, stat-cards del dashboard a prueba de cifras largas.
7. **Paridad de roles**: pasada completa como `empleado` verificando que no aparezca ninguna acción de admin en sheets/tarjetas, y que el backend siga rechazando las acciones aunque se fuercen.
8. **Empaquetado a producción**: la app corre en Laragon (local) y Hostinger (producción) — verifica que los cambios sean solo de vistas/layout (sin migraciones) y arma el ZIP de despliegue como en entregas anteriores.

## 10. Qué NO hacer

- No dupliques lógica "solo móvil" / "solo escritorio": tarjetas y tabla salen del **mismo foreach**; los componentes globales son un solo markup con media queries.
- No agregues un menú de avatar en el header: el bloque de usuario del sidebar ya cumple ese rol.
- No dejes iconos de acción en fila Y ⋮ a la vez: el ⋮ los reemplaza.
- No toques el flujo de eliminación con segunda clave ni el CSRF automático de formularios — el sheet solo los invoca.
- No interpoles texto de usuario en `onclick`/`innerHTML` sin escapar; usa `data-*` + `dataset` + `textContent`.
- No conviertas a sheet los botones de las vistas de detalle (documentos a imprimir, acciones de show.php): son botones únicos, no filas repetidas.
- No cambies el logout: en FORALV va al login (sistema interno, sin home pública).
- No pruebes solo el camino feliz: abre el sheet, ejecuta una eliminación real con segunda clave, verifica BD, redirect y flash — con ambos roles.
