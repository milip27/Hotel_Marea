
<?php
$paginaActual = basename($_SERVER['PHP_SELF']);

$enlaces = [
    [
        'nombre' => 'Dashboard',
        'archivo' => 'dashboard.php'
    ],
    [
        'nombre' => 'Habitaciones',
        'archivo' => 'habitaciones.php'
    ],
    [
        'nombre' => 'Tipos de habitación',
        'archivo' => 'tipos_habitacion.php'
    ],
    [
        'nombre' => 'Reservaciones',
        'archivo' => 'reservas.php'
    ],
    [
        'nombre' => 'Clientes',
        'archivo' => 'clientes.php'
    ],
    [
        'nombre' => 'Pagos',
        'archivo' => 'pagos.php'
    ],
    [
        'nombre' => 'Reseñas',
        'archivo' => 'resenas.php'
    ]
];
?>

<aside class="w-full md:w-64 bg-[#173044] text-white min-h-screen flex flex-col">

    <div class="px-7 py-8 border-b border-white/10">

        <h1 class="text-3xl tracking-widest font-semibold"
            style="font-family: 'Playfair Display', serif;">
            MAREA
        </h1>

        <p class="text-xs text-[#d0ae70] tracking-[0.25em] mt-2">
            HOTEL & EXPERIENCIAS
        </p>

        <p class="text-xs text-gray-300 mt-6 uppercase tracking-widest">
            Panel administrativo
        </p>

    </div>

    <nav class="flex-1 px-4 py-6">

        <p class="text-xs text-gray-400 uppercase tracking-widest px-3 mb-4">
            Menú principal
        </p>

        <div class="space-y-2">

            <?php foreach ($enlaces as $enlace): ?>

                <?php $activo = $paginaActual === $enlace['archivo']; ?>

                <a
                    href="<?= htmlspecialchars($enlace['archivo'], ENT_QUOTES, 'UTF-8') ?>"
                    class="flex items-center px-4 py-3 rounded-lg text-sm transition
                    <?= $activo
                        ? 'bg-[#b38b4b] text-white font-semibold'
                        : 'text-gray-300 hover:bg-white/10 hover:text-white' ?>"
                >

                    <span>
                        <?= htmlspecialchars($enlace['nombre'], ENT_QUOTES, 'UTF-8') ?>
                    </span>

                    <?php if ($activo): ?>
                        <span class="ml-auto text-xs">●</span>
                    <?php endif; ?>

                </a>

            <?php endforeach; ?>

        </div>

    </nav>
    <!-- CERRAR SESION -->
    <div class="px-4 pb-4">
        <a
            href="../cerrar_sesion.php"
            class="flex items-center px-4 py-3 rounded-lg text-sm transition text-gray-300 hover:bg-white/10 hover:text-white"
        >
            <span>Cerrar sesión</span>
        </a>
    </div>
    <div class="px-6 py-5 border-t border-white/10">

        <p class="text-xs text-gray-400">
            MAREA Hotel
        </p>

        <p class="text-xs text-gray-500 mt-1">
            Panel de administración
        </p>

    </div>

</aside>
