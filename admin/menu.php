<?php
// Nombre del archivo que se está viendo (por ejemplo: habitaciones.php)
$paginaActual = basename($_SERVER['PHP_SELF']);

// archivo => [icono, texto del menu]
$opciones = [
    'dashboard.php'    => ['▦', 'Panel principal'],
    'habitaciones.php' => ['▣', 'Habitaciones'],
    'reservas.php'     => ['▤', 'Reservaciones'],
    'pagos.php'        => ['$', 'Pagos'],
    'clientes.php'     => ['♙', 'Clientes'],
    'resenas.php'      => ['★', 'Reseñas'],
    '../cerrar_sesion.php' => ['↩', 'Cerrar sesión'],

];
?>
    <!-- MENÚ LATERAL -->
    <aside class="w-full bg-[#173044] text-white md:min-h-screen md:w-64 md:shrink-0">

        <div class="border-b border-white/10 px-7 py-7">
            <a href="../index.php" class="text-3xl tracking-[0.22em]"
               style="font-family: 'Playfair Display', serif;">
                MAREA
            </a>
            <p class="mt-2 text-[10px] tracking-[0.25em] text-white/45">
                ADMINISTRACIÓN
            </p>
        </div>

        <nav class="flex gap-2 overflow-x-auto p-4 md:block md:space-y-2">

            <?php foreach ($opciones as $archivo => [$icono, $texto]): ?>
                <?php if ($archivo === $paginaActual): ?>
                    <a href="<?= $archivo ?>"
                       class="block shrink-0 bg-white/10 px-4 py-3 text-sm text-[#e4c58e]">
                        <?= $icono ?> &nbsp; <?= $texto ?>
                    </a>
                <?php else: ?>
                    <a href="<?= $archivo ?>"
                       class="block shrink-0 px-4 py-3 text-sm text-white/65 transition hover:bg-white/10 hover:text-white">
                        <?= $icono ?> &nbsp; <?= $texto ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>

        </nav>

        <div class="hidden border-t border-white/10 p-6 md:block">
            <a href="../index.php" class="text-xs text-white/50 transition hover:text-white">
                ← Volver al sitio web
            </a>
        </div>

    </aside>