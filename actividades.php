<?php
session_start();
$logueado = isset($_SESSION['id']);
$esAdmin = ($_SESSION['rol'] ?? '') === 'administrador';

// Programa de actividades: cada día tiene título, subtítulo y su lista
// Cada actividad: [hora inicio, hora fin, nombre, descripción, lugar]
$dias = [
    'lunes' => [
        'titulo' => 'Lunes de diversión',
        'subtitulo' => 'Comienza la semana disfrutando de nuestras actividades.',
        'actividades' => [
            ['09:00 AM', '10:30 AM', 'Bingo mañanero', 'Participa, diviértete y gana premios sorpresa.', 'Salón recreativo'],
            ['11:00 AM', '12:00 PM', 'Voleibol de playa', 'Forma equipos y disfruta de un partido junto al mar.', 'Playa'],
            ['12:30 PM', '01:15 PM', 'Aquaeróbicos', 'Ejercítate al ritmo de la música en la alberca.', 'Alberca'],
            ['04:00 PM', '05:00 PM', 'Retos y juegos', 'Participa en dinámicas y competencias amistosas.', 'Área recreativa'],
            ['08:00 PM', '09:30 PM', 'Noche de karaoke', 'Demuestra tu talento y canta tus canciones favoritas.', 'Terraza'],
        ],
    ],
    'martes' => [
        'titulo' => 'Martes de aventura',
        'subtitulo' => 'Actívate y disfruta de nuevos retos.',
        'actividades' => [
            ['09:00 AM', '10:00 AM', 'Yoga frente al mar', 'Comienza el día con respiración y estiramientos.', 'Jardín'],
            ['11:00 AM', '12:00 PM', 'Voleibol de playa', 'Forma parte de un partido amistoso.', 'Playa'],
            ['12:30 PM', '01:15 PM', 'Juegos en la alberca', 'Participa en dinámicas acuáticas recreativas.', 'Alberca'],
            ['04:00 PM', '05:00 PM', 'Búsqueda del tesoro', 'Resuelve pistas y descubre el tesoro escondido.', 'Jardines'],
            ['08:00 PM', '09:30 PM', 'Noche de trivia', 'Pon a prueba tus conocimientos con otros huéspedes.', 'Salón recreativo'],
        ],
    ],
    'miercoles' => [
        'titulo' => 'Miércoles en familia',
        'subtitulo' => 'Actividades para compartir buenos momentos.',
        'actividades' => [
            ['09:00 AM', '10:30 AM', 'Bingo familiar', 'Una actividad para convivir y ganar pequeños premios.', 'Salón recreativo'],
            ['11:00 AM', '12:00 PM', 'Concurso de castillos de arena', 'Deja volar tu creatividad construyendo en la playa.', 'Playa'],
            ['12:30 PM', '01:15 PM', 'Aquaeróbicos', 'Muévete y refréscate con música en la alberca.', 'Alberca'],
            ['04:00 PM', '05:00 PM', 'Tarde de manualidades', 'Crea recuerdos y pequeños objetos decorativos.', 'Salón recreativo'],
            ['08:00 PM', '09:30 PM', 'Cine bajo las estrellas', 'Disfruta una película en un ambiente relajado.', 'Jardín'],
        ],
    ],
    'jueves' => [
        'titulo' => 'Jueves de bienestar',
        'subtitulo' => 'Un día para cuidar de ti y recargar energía.',
        'actividades' => [
            ['09:00 AM', '10:00 AM', 'Estiramientos y relajación', 'Dedica un momento a tu bienestar físico.', 'Jardín'],
            ['11:00 AM', '12:00 PM', 'Voleibol de playa', 'Disfruta de un partido recreativo.', 'Playa'],
            ['12:30 PM', '01:15 PM', 'Aquaeróbicos', 'Ejercicios acuáticos al ritmo de la música.', 'Alberca'],
            ['04:00 PM', '05:00 PM', 'Taller de pintura', 'Explora tu creatividad con una actividad artística.', 'Salón recreativo'],
            ['08:00 PM', '09:30 PM', 'Música en vivo', 'Relájate y disfruta de una velada musical.', 'Terraza'],
        ],
    ],
    'viernes' => [
        'titulo' => 'Viernes de celebración',
        'subtitulo' => 'Comienza el fin de semana con energía.',
        'actividades' => [
            ['09:00 AM', '10:30 AM', 'Bingo mañanero', 'Diviértete con rondas y premios sorpresa.', 'Salón recreativo'],
            ['11:00 AM', '12:00 PM', 'Miniolimpiadas de playa', 'Participa en retos deportivos por equipos.', 'Playa'],
            ['12:30 PM', '01:15 PM', 'Juegos acuáticos', 'Disfruta de dinámicas recreativas en la alberca.', 'Alberca'],
            ['04:00 PM', '05:00 PM', 'Concurso de talentos', 'Canta, baila o muestra una habilidad especial.', 'Terraza'],
            ['08:00 PM', '10:00 PM', 'Noche de baile', 'Disfruta de música y una noche llena de diversión.', 'Terraza'],
        ],
    ],
    'sabado' => [
        'titulo' => 'Sábado de diversión',
        'subtitulo' => 'Aprovecha el día con actividades para todos.',
        'actividades' => [
            ['09:00 AM', '10:00 AM', 'Yoga frente al mar', 'Comienza la mañana con calma y movimiento.', 'Jardín'],
            ['11:00 AM', '12:00 PM', 'Torneo de voleibol', 'Forma un equipo y participa por premios sorpresa.', 'Playa'],
            ['12:30 PM', '01:15 PM', 'Aquaeróbicos', 'Actívate y refréscate con una sesión musical.', 'Alberca'],
            ['04:00 PM', '05:00 PM', 'Juegos en equipo', 'Compite en retos recreativos y dinámicas grupales.', 'Área recreativa'],
            ['08:00 PM', '10:00 PM', 'Noche temática', 'Una velada con música, decoración y sorpresas.', 'Terraza'],
        ],
    ],
    'domingo' => [
        'titulo' => 'Domingo de relajación',
        'subtitulo' => 'Despide la semana disfrutando a tu ritmo.',
        'actividades' => [
            ['09:00 AM', '10:00 AM', 'Caminata junto al mar', 'Disfruta de la brisa y de un paseo matutino.', 'Playa'],
            ['11:00 AM', '12:00 PM', 'Bingo de despedida', 'Comparte una última actividad con otros huéspedes.', 'Salón recreativo'],
            ['12:30 PM', '01:15 PM', 'Juegos acuáticos', 'Disfruta de actividades recreativas en la alberca.', 'Alberca'],
            ['04:00 PM', '05:00 PM', 'Tarde de juegos de mesa', 'Relájate con juegos clásicos y buena compañía.', 'Salón recreativo'],
            ['08:00 PM', '09:00 PM', 'Despedida musical', 'Cierra el día con música en un ambiente tranquilo.', 'Terraza'],
        ],
    ],
];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Actividades | MAREA Hotel</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap"
          rel="stylesheet">
</head>

<body class="bg-[#faf8f3] text-[#173044]"
      style="font-family: 'DM Sans', sans-serif;">

    <!-- NAVEGACIÓN -->
    <header class="sticky top-0 z-50 border-b border-[#e8e2d7] bg-[#faf8f3]/95 backdrop-blur">
        <nav class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4 md:px-8">

            <a href="index.php" class="text-3xl tracking-[0.22em]"
               style="font-family: 'Playfair Display', serif;">
                MAREA
            </a>

            <div class="hidden items-center gap-7 text-sm md:flex">
                <a href="index.php" class="transition hover:text-[#b38b4b]">Inicio</a>
                <a href="habitaciones.php" class="transition hover:text-[#b38b4b]">Habitaciones</a>
                <a href="informacion.php" class="transition hover:text-[#b38b4b]">El hotel</a>
                <a href="actividades.php" class="border-b border-[#b38b4b] pb-1">Actividades</a>
            </div>

            <div class="flex items-center gap-3">
                <?php if ($logueado): ?>
                    <?php if ($esAdmin): ?>
                        <a href="admin/dashboard.php"
                           class="hidden border border-[#173044] px-4 py-3 text-xs tracking-wider transition hover:bg-[#173044] hover:text-white md:block">
                            PANEL
                        </a>
                    <?php endif; ?>
                    <a href="cerrar_sesion.php"
                       class="hidden border border-[#173044] px-4 py-3 text-xs tracking-wider transition hover:bg-[#173044] hover:text-white md:block">
                        CERRAR SESIÓN
                    </a>
                <?php else: ?>
                    <a href="login.php"
                       class="hidden border border-[#173044] px-4 py-3 text-xs tracking-wider transition hover:bg-[#173044] hover:text-white md:block">
                        INICIAR SESIÓN
                    </a>
                <?php endif; ?>

                <?php if (!$esAdmin): ?>
    <a href="habitaciones.php"
       class="bg-[#173044] px-5 py-3 text-xs tracking-wider text-white transition hover:bg-[#294b60]">
        RESERVAR
    </a>
<?php endif; ?>
            </div>

        </nav>
    </header>

    <!-- PORTADA -->
    <section class="relative flex min-h-[440px] items-center justify-center bg-cover bg-center text-center"
             style="background-image: linear-gradient(rgba(12,31,43,.4), rgba(12,31,43,.65)), url('https://images.unsplash.com/photo-1500375592092-40eb2168fd21?auto=format&fit=crop&w=2000&q=85');">

        <div class="max-w-3xl px-6 py-24 text-white">

            <p class="mb-5 text-xs tracking-[0.35em] text-[#e4c58e]">
                VIVE LA EXPERIENCIA MAREA
            </p>

            <h1 class="text-5xl leading-tight md:text-7xl"
                style="font-family: 'Playfair Display', serif;">
                Cada día,<br>algo diferente.
            </h1>

            <p class="mx-auto mt-6 max-w-xl text-sm leading-7 text-white/85 md:text-base">
                Disfruta de juegos, deportes, momentos de relajación
                y entretenimiento durante tu estancia.
            </p>

            <a href="#programa"
               class="mt-8 inline-block bg-[#faf8f3] px-8 py-4 text-xs tracking-widest text-[#173044] transition hover:bg-[#e9dfcf]">
                VER ACTIVIDADES
            </a>

        </div>
    </section>

    <!-- INTRODUCCIÓN -->
    <section class="mx-auto max-w-3xl px-6 py-16 text-center md:py-20">

        <p class="mb-4 text-xs tracking-[0.3em] text-[#b38b4b]">
            TU ESTANCIA, A TU MANERA
        </p>

        <h2 class="text-4xl leading-tight md:text-5xl"
            style="font-family: 'Playfair Display', serif;">
            Descansa, juega y disfruta.
        </h2>

        <p class="mt-6 text-sm leading-8 text-[#66747a]">
            En MAREA creemos que unas buenas vacaciones también se
            disfrutan fuera de la habitación. Por eso, nuestro programa
            de actividades incluye opciones para divertirte, conocer
            personas y crear recuerdos junto al mar.
        </p>

    </section>

    <!-- PROGRAMA DE ACTIVIDADES -->
    <section id="programa" class="bg-[#f0ece3] px-5 py-20 md:px-8 md:py-24">

        <div class="mx-auto max-w-4xl">

            <div class="mb-12 text-center">
                <p class="mb-4 text-xs tracking-[0.3em] text-[#b38b4b]">
                    PROGRAMA RECREATIVO
                </p>

                <h2 class="text-4xl md:text-5xl"
                    style="font-family: 'Playfair Display', serif;">
                    Tu día en MAREA
                </h2>

                <p class="mx-auto mt-5 max-w-xl text-sm leading-7 text-[#66747a]">
                    Elige un día para ver las actividades programadas,
                    desde las primeras horas hasta la noche.
                </p>
            </div>

            <!-- Un desplegable por día (HTML nativo, sin JavaScript) -->
            <div class="space-y-4">

                <?php $primero = true; ?>
                <?php foreach ($dias as $dia): ?>

                    <details name="dia" <?= $primero ? 'open' : '' ?>
                             class="group border border-[#e8e2d7] bg-[#faf8f3]">

                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-6 py-5 [&::-webkit-details-marker]:hidden">
                            <div>
                                <h3 class="text-2xl" style="font-family: 'Playfair Display', serif;">
                                    <?= htmlspecialchars($dia['titulo']) ?>
                                </h3>
                                <p class="mt-1 text-sm text-[#66747a]">
                                    <?= htmlspecialchars($dia['subtitulo']) ?>
                                </p>
                            </div>

                            <span class="text-3xl text-[#b38b4b] transition group-open:rotate-45">+</span>
                        </summary>

                        <div class="space-y-4 border-t border-[#e8e2d7] p-5 md:p-6">

                            <?php foreach ($dia['actividades'] as $a): ?>
                                <article class="flex flex-col items-start gap-3 border border-[#e8e2d7] bg-white p-5 transition hover:border-[#b38b4b] sm:flex-row sm:items-center sm:gap-6">

                                    <div class="flex min-w-[115px] flex-wrap items-center gap-2 text-[13px] font-bold sm:flex-col sm:items-start sm:gap-1.5">
                                        <?= $a[0] ?>
                                        <span class="text-xs font-medium text-[#b38b4b]"><?= $a[1] ?></span>
                                    </div>

                                    <div class="flex-1">
                                        <h4 class="text-xl" style="font-family: 'Playfair Display', serif;">
                                            <?= htmlspecialchars($a[2]) ?>
                                        </h4>
                                        <p class="mt-1.5 text-[13px] leading-7 text-[#66747a]">
                                            <?= htmlspecialchars($a[3]) ?>
                                        </p>
                                    </div>

                                    <span class="bg-[#f0ece3] px-3 py-2 text-[11px] text-[#66747a] sm:whitespace-nowrap">
                                        <?= htmlspecialchars($a[4]) ?>
                                    </span>

                                </article>
                            <?php endforeach; ?>

                        </div>
                    </details>

                    <?php $primero = false; ?>
                <?php endforeach; ?>

            </div>

            <p class="mt-8 text-center text-xs leading-6 text-[#929894]">
                Programa ilustrativo. Las actividades y los horarios pueden
                variar según la temporada, el clima y la disponibilidad.
            </p>

        </div>
    </section>

    <!-- INFORMACIÓN ADICIONAL -->
    <section class="mx-auto max-w-7xl px-6 py-20 md:py-24">

        <div class="grid gap-12 md:grid-cols-2 md:items-center">

            <div>
                <p class="mb-4 text-xs tracking-[0.3em] text-[#b38b4b]">
                    INFORMACIÓN PARA HUÉSPEDES
                </p>

                <h2 class="text-4xl leading-tight md:text-5xl"
                    style="font-family: 'Playfair Display', serif;">
                    Unas recomendaciones antes de participar.
                </h2>

                <div class="mt-8 space-y-6">

                    <div>
                        <h3 class="font-semibold">Llega unos minutos antes</h3>
                        <p class="mt-2 text-sm leading-7 text-[#66747a]">
                            Te recomendamos presentarte entre 5 y 10 minutos
                            antes del comienzo de cada actividad.
                        </p>
                    </div>

                    <div>
                        <h3 class="font-semibold">Usa ropa cómoda</h3>
                        <p class="mt-2 text-sm leading-7 text-[#66747a]">
                            Para las actividades deportivas, lleva ropa
                            adecuada, protector solar y agua.
                        </p>
                    </div>

                    <div>
                        <h3 class="font-semibold">Consulta al personal</h3>
                        <p class="mt-2 text-sm leading-7 text-[#66747a]">
                            Pregunta en recepción si una actividad requiere
                            inscripción previa o tiene cupo limitado.
                        </p>
                    </div>

                </div>
            </div>

            <div class="overflow-hidden">
                <img src="https://images.unsplash.com/photo-1502680390469-be75c86b636f?auto=format&fit=crop&w=1200&q=85"
                     alt="Actividades recreativas junto al mar"
                     class="h-[420px] w-full object-cover">
            </div>

        </div>
    </section>

    <!-- CIERRE -->
    <section class="relative bg-cover bg-center px-6 py-24 text-center text-white"
             style="background-image: linear-gradient(rgba(12,31,43,.65), rgba(12,31,43,.75)), url('https://images.unsplash.com/photo-1519046904884-53103b34b206?auto=format&fit=crop&w=1800&q=85');">

        <p class="mb-4 text-xs tracking-[0.3em] text-[#e4c58e]">
            TU ESTANCIA, UNA EXPERIENCIA
        </p>

        <h2 class="mx-auto max-w-2xl text-4xl md:text-5xl"
            style="font-family: 'Playfair Display', serif;">
            En MAREA, cada día tiene algo especial.
        </h2>

        <a href="habitaciones.php"
           class="mt-8 inline-block bg-[#faf8f3] px-8 py-4 text-xs tracking-widest text-[#173044] transition hover:bg-[#e9dfcf]">
            DESCUBRIR HABITACIONES
        </a>

    </section>

    <!-- FOOTER -->
    <footer class="bg-[#102633] px-6 py-10 text-white">

        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-6 md:flex-row">

            <a href="index.php" class="text-2xl tracking-[0.22em]"
               style="font-family: 'Playfair Display', serif;">
                MAREA
            </a>

            <p class="text-center text-xs text-white/50">
                Un espacio para descansar, descubrir y disfrutar.
            </p>

            <div class="flex flex-wrap justify-center gap-5 text-xs text-white/65">
                <a href="index.php" class="hover:text-white">Inicio</a>
                <a href="habitaciones.php" class="hover:text-white">Habitaciones</a>
                <a href="informacion.php" class="hover:text-white">El hotel</a>
                <a href="actividades.php" class="hover:text-white">Actividades</a>
            </div>

        </div>

        <div class="mx-auto mt-8 max-w-7xl border-t border-white/10 pt-6 text-center text-xs text-white/40">
            © <?= date('Y') ?> MAREA Hotel. Todos los derechos reservados.
        </div>

    </footer>

</body>
</html>