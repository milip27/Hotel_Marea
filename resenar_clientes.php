<?php
session_start();

// Incluir el archivo de Conexion.php
require __DIR__ . '/clases/Conexion.php';

// funcion corta para escapar texto y evitar codigo malicioso en la pagina
function e($texto)
{
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

// reserva que se quiere reseñar (llega por la direccion: resenar_clientes.php?reserva=5)
$idReserva = filter_input(INPUT_GET, 'reserva', FILTER_VALIDATE_INT);

// si no ha iniciado sesion, lo mandamos al login y despues regresa aqui
if (!isset($_SESSION['id'])) {
    $_SESSION['volver_a'] = $idReserva ? 'resenar_clientes.php?reserva=' . $idReserva : 'index.php';
    header("Location: login.php");
    exit;
}

// mensajes que llegan desde validar_resena.php (se muestran una sola vez)
$errores = $_SESSION['errores'] ?? [];
$viejo = $_SESSION['viejo'] ?? [];
$exito = $_SESSION['exito'] ?? '';
unset($_SESSION['errores'], $_SESSION['viejo'], $_SESSION['exito']);

// creacion de una instancia de la clase de conexion
$db = new Conexion();
$conn = $db->conectar();
$idUsuario = (int)$_SESSION['id'];

$reserva = null;
$resena = null;

if ($idReserva) {
    // procedimiento almacenado: solo trae las reservas de este cliente
    $stmt_Reservas = $conn->prepare("CALL reservas_de_cliente(:id)");
    $stmt_Reservas->bindParam(':id', $idUsuario, PDO::PARAM_INT);
    $stmt_Reservas->execute();
    foreach ($stmt_Reservas->fetchAll(PDO::FETCH_ASSOC) as $r) {
        if ((int)$r['id'] === $idReserva) {
            $reserva = $r;
        }
    }
    $stmt_Reservas->closeCursor();

    // solo se pueden reseñar reservas confirmadas
    if ($reserva && strtolower($reserva['estado']) !== 'confirmada') {
        $reserva = null;
    }
}

if ($reserva) {
    // procedimiento almacenado: resenas que ya escribio este cliente
    $stmt_Resenas = $conn->prepare("CALL resenas_de_cliente(:id)");
    $stmt_Resenas->bindParam(':id', $idUsuario, PDO::PARAM_INT);
    $stmt_Resenas->execute();
    foreach ($stmt_Resenas->fetchAll(PDO::FETCH_ASSOC) as $r) {
        if ((int)$r['reserva_id'] === $idReserva) {
            $resena = $r;
        }
    }
    $stmt_Resenas->closeCursor();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dejar reseña | MAREA</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        .estrellas { display: flex; flex-direction: row-reverse; justify-content: flex-end; gap: .25rem; }
        .estrellas input { position: absolute; opacity: 0; pointer-events: none; }
        .estrellas label { font-size: 2.4rem; color: #d9d9d2; cursor: pointer; line-height: 1; transition: color .15s; }
        .estrellas input:checked ~ label,
        .estrellas label:hover,
        .estrellas label:hover ~ label { color: #a68d63; }
        .estrellas input:focus-visible + label { outline: 2px solid #173044; outline-offset: 2px; }
    </style>
</head>

<body class="min-h-screen bg-[#f8f6f0] text-[#173044]">

    <main class="grid min-h-screen lg:grid-cols-2">

        <!-- Panel de imagen -->
        <section class="relative hidden min-h-screen overflow-hidden lg:block">

            <img
                src="https://images.unsplash.com/photo-1571896349842-33c89424de2d?auto=format&fit=crop&w=1400&q=85"
                alt="Hotel junto al mar"
                class="absolute inset-0 h-full w-full object-cover"
            >

            <div class="absolute inset-0 bg-gradient-to-t from-[#102b3d]/90 via-[#102b3d]/20 to-[#102b3d]/30"></div>

            <div class="relative flex min-h-screen flex-col justify-between p-12 xl:p-16">

                <a href="index.php"
                   class="font-serif text-4xl tracking-[0.2em] text-white">
                    MAREA
                </a>

                <div class="max-w-lg pb-8 text-white">
                    <p class="mb-5 text-xs uppercase tracking-[0.35em] text-[#e7d5b2]">
                        Tu opinión importa
                    </p>

                    <h1 class="mb-6 font-serif text-5xl leading-tight xl:text-6xl">
                        Cuéntanos
                        <span class="italic text-[#e7d5b2]">cómo fue tu estancia.</span>
                    </h1>

                    <p class="max-w-md text-base leading-8 text-white/85">
                        Tus comentarios nos ayudan a mejorar y a que otros
                        huéspedes descubran lo que MAREA tiene para ofrecer.
                    </p>
                </div>

                <p class="text-xs tracking-wide text-white/70">
                    MAREA HOTEL · Una experiencia para recordar
                </p>

            </div>
        </section>


        <!-- Formulario de reseña -->
        <section class="flex items-center justify-center px-6 py-12 sm:px-12">

            <div class="w-full max-w-md">

                <a href="index.php"
                   class="mb-8 block text-center font-serif text-3xl tracking-[0.2em] lg:hidden">
                    MAREA
                </a>

                <a href="index.php"
                   class="mb-8 inline-block text-sm text-[#7a817f] transition hover:text-[#173044]">
                    ← Volver al inicio
                </a>

                <?php if (!$reserva): ?>

                    <!-- Reserva no valida -->
                    <div class="mb-8">
                        <p class="mb-3 text-xs uppercase tracking-[0.25em] text-[#a68d63]">
                            Reseñas
                        </p>

                        <h2 class="mb-3 font-serif text-4xl sm:text-5xl">
                            No se puede reseñar
                        </h2>

                        <p class="text-sm leading-7 text-[#737d80]">
                            No encontramos una reserva confirmada tuya con ese número.
                            Solo puedes reseñar las estancias que ya están confirmadas.
                        </p>
                    </div>

                <?php elseif ($resena): ?>

                    <!-- Ya hay resena de esta reserva -->
                    <div class="mb-8">
                        <p class="mb-3 text-xs uppercase tracking-[0.25em] text-[#a68d63]">
                            Tu reseña
                        </p>

                        <h2 class="mb-3 font-serif text-4xl sm:text-5xl">
                            <?= $exito ? '¡Gracias!' : 'Ya opinaste' ?>
                        </h2>

                        <?php if ($exito): ?>
                            <div class="mb-5 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700">
                                <?= e($exito) ?>
                            </div>
                        <?php endif; ?>

                        <p class="text-2xl tracking-widest text-[#a68d63]">
                            <?= str_repeat('★', (int)$resena['calificacion']) . str_repeat('☆', 5 - (int)$resena['calificacion']) ?>
                        </p>

                        <p class="mt-3 text-sm leading-7 text-[#737d80]">
                            <?= e($resena['comentario'] ?: 'Sin comentario.') ?>
                        </p>
                    </div>

                <?php else: ?>

                    <div class="mb-8">
                        <p class="mb-3 text-xs uppercase tracking-[0.25em] text-[#a68d63]">
                            Habitación <?= e($reserva['habitacion']) ?> · <?= e($reserva['tipo']) ?>
                        </p>

                        <h2 class="mb-3 font-serif text-4xl sm:text-5xl">
                            Dejar reseña
                        </h2>

                        <p class="text-sm leading-7 text-[#737d80]">
                            Estancia del <?= e($reserva['fecha_entrada']) ?> al <?= e($reserva['fecha_salida']) ?>.
                        </p>
                    </div>

                    <?php if ($errores): ?>
                        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                            <?php foreach ($errores as $error): ?>
                                <p><?= e($error) ?></p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form action="validar_resena.php" method="POST" class="space-y-5">

                        <input type="hidden" name="reserva_id" value="<?= (int)$reserva['id'] ?>">

                        <!-- Calificacion -->
                        <div>
                            <p class="mb-2 block text-sm font-medium">
                                Calificación
                            </p>

                            <div class="estrellas">
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <input
                                        type="radio"
                                        id="estrella<?= $i ?>"
                                        name="calificacion"
                                        value="<?= $i ?>"
                                        <?= ((int)($viejo['calificacion'] ?? 0) === $i) ? 'checked' : '' ?>
                                        required
                                    >
                                    <label for="estrella<?= $i ?>" title="<?= $i ?> de 5">★</label>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <!-- Comentario -->
                        <div>
                            <label for="comentario" class="mb-2 block text-sm font-medium">
                                Comentario <span class="font-normal text-[#929894]">(opcional)</span>
                            </label>

                            <textarea
                                id="comentario"
                                name="comentario"
                                rows="5"
                                maxlength="1000"
                                placeholder="¿Qué te pareció tu estancia?"
                                class="w-full rounded-lg border border-[#d9d9d2] bg-white px-4 py-3.5 text-sm outline-none transition placeholder:text-[#a5aaa7] focus:border-[#244b63] focus:ring-2 focus:ring-[#244b63]/10"
                            ><?= e($viejo['comentario'] ?? '') ?></textarea>
                        </div>

                        <!-- Boton -->
                        <button
                            type="submit"
                            class="w-full rounded-lg bg-[#173044] px-5 py-4 text-sm tracking-wide text-white transition hover:bg-[#244b63] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#173044]"
                        >
                            Enviar reseña
                        </button>

                    </form>

                <?php endif; ?>

                <div class="mt-8 border-t border-[#e3e0d7] pt-5 text-center">
                    <a href="index.php"
                       class="text-xs text-[#929894] transition hover:text-[#173044]">
                        Volver a MAREA Hotel
                    </a>
                </div>

            </div>
        </section>

    </main>

</body>
</html>