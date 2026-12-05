
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar que el usuario haya iniciado sesión
if (!isset($_SESSION['id'])) {
    $_SESSION['volver_a'] = 'mis_reservas.php';
    header('Location: login.php');
    exit;
}

// Impedir que un administrador entre a esta página
if (($_SESSION['rol'] ?? '') !== 'cliente') {
    header('Location: admin/dashboard.php');
    exit;
}

require_once __DIR__ . '/clases/Conexion.php';

if (empty($_SESSION['csrf_resenas'])) {
    $_SESSION['csrf_resenas'] = bin2hex(random_bytes(32));
}

$reservas = [];
$mensajeError = '';
$mensajeExito = '';

// Recuperar mensajes después de redireccionar
if (isset($_SESSION['mensaje_resena'])) {
    $mensajeExito = $_SESSION['mensaje_resena'];
    unset($_SESSION['mensaje_resena']);
}

if (isset($_SESSION['error_resena'])) {
    $mensajeError = $_SESSION['error_resena'];
    unset($_SESSION['error_resena']);
}

try {
    $db = (new Conexion())->conectar();

    // Procesar el formulario de reseña
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enviar_resena'])) {

        if (
            !isset($_POST['csrf_token']) ||
            !hash_equals($_SESSION['csrf_resenas'], $_POST['csrf_token'])
        ) {
            throw new RuntimeException('La solicitud no es válida. Recarga la página e inténtalo nuevamente.');
        }

        $reservaId = filter_input(INPUT_POST, 'reserva_id', FILTER_VALIDATE_INT);
        $calificacion = filter_input(INPUT_POST, 'calificacion', FILTER_VALIDATE_INT);
        $comentario = trim($_POST['comentario'] ?? '');

        if (!$reservaId || $reservaId < 1) {
            throw new RuntimeException('La reservación seleccionada no es válida.');
        }

        if (!$calificacion || $calificacion < 1 || $calificacion > 5) {
            throw new RuntimeException('Selecciona una calificación de 1 a 5 estrellas.');
        }

        if (mb_strlen($comentario) < 5 || mb_strlen($comentario) > 1000) {
            throw new RuntimeException('El comentario debe tener entre 5 y 1000 caracteres.');
        }

        // El procedimiento comprueba que la reserva sea del cliente,
        // esté confirmada y todavía no tenga una reseña.
        $stmtResena = $db->prepare(
            'CALL insertar_resena(?, ?, ?, ?)'
        );

        $stmtResena->execute([
            (int) $_SESSION['id'],
            $reservaId,
            $calificacion,
            $comentario
        ]);

        $resultado = $stmtResena->fetch(PDO::FETCH_ASSOC);
        $stmtResena->closeCursor();

        if (($resultado['resultado'] ?? '') === 'ok') {
            $_SESSION['mensaje_resena'] = $resultado['mensaje'] ?? 'Tu reseña se registró correctamente.';
        } else {
            $_SESSION['error_resena'] = $resultado['mensaje'] ?? 'No fue posible registrar tu reseña.';
        }

        header('Location: mis_reservas.php');
        exit;
    }

    // Consultar únicamente las reservas del cliente actual
    $stmt = $db->prepare(
        'CALL sp_listar_reservas_cliente(:user_id)'
    );

    $stmt->execute([
        ':user_id' => (int) $_SESSION['id']
    ]);

    $reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt->closeCursor();

} catch (Throwable $e) {
    error_log($e->getMessage());

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $mensajeError = $e instanceof RuntimeException
            ? $e->getMessage()
            : 'No fue posible registrar tu reseña. Inténtalo nuevamente.';
    } else {
        $mensajeError = 'No fue posible consultar tus reservaciones.';
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Mis reservaciones | MAREA</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'DM Sans', sans-serif;
            background: #f8f6f1;
        }

        h1, h2, h3 {
            font-family: 'Playfair Display', serif;
        }
    </style>
</head>

<body class="min-h-screen text-[#263b49]">

    <header class="bg-[#173044] text-white">
        <nav class="mx-auto flex max-w-7xl items-center justify-between px-6 py-6">

            <a href="index.php" class="text-2xl font-semibold tracking-[0.25em]">
                MAREA
            </a>

            <div class="flex items-center gap-5 text-sm">
                <a href="index.php" class="hover:text-[#d0ae70]">
                    Inicio
                </a>

                <a href="cerrar_sesion.php" class="hover:text-[#d0ae70]">
                    Cerrar sesión
                </a>
            </div>

        </nav>
    </header>

    <main class="mx-auto max-w-7xl px-6 py-12 md:py-16">

        <div class="mb-10">
            <p class="mb-3 text-xs font-semibold uppercase tracking-[0.3em] text-[#b38b4b]">
                Área de cliente
            </p>

            <h1 class="text-4xl text-[#173044]">
                Mis reservaciones
            </h1>

            <p class="mt-3 text-sm text-gray-500">
                Hola, <?= htmlspecialchars($_SESSION['nombre'], ENT_QUOTES, 'UTF-8') ?>.
                Aquí puedes consultar tus reservaciones.
            </p>
        </div>

        <?php if ($mensajeExito !== ''): ?>
            <div class="mb-6 rounded-lg border-l-4 border-green-600 bg-green-50 p-4 text-sm text-green-800">
                <?= htmlspecialchars($mensajeExito, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if ($mensajeError !== ''): ?>
            <div class="mb-6 rounded-lg border-l-4 border-red-600 bg-red-50 p-4 text-sm text-red-800">
                <?= htmlspecialchars($mensajeError, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if (count($reservas) === 0 && $mensajeError === ''): ?>

            <section class="rounded-xl border border-[#e8e3d9] bg-white px-6 py-16 text-center">

                <h2 class="text-2xl text-[#173044]">
                    Aún no tienes reservaciones
                </h2>

                <p class="mt-3 text-sm text-gray-500">
                    Cuando realices una reservación, aparecerá aquí.
                </p>

                <a href="disponibilidad.php"
                    class="mt-7 inline-block bg-[#173044] px-7 py-3 text-sm text-white transition hover:bg-[#b38b4b]">
                    Buscar habitaciones
                </a>

            </section>

        <?php elseif (count($reservas) > 0): ?>

            <div class="grid gap-6">

                <?php foreach ($reservas as $res): ?>

                    <?php
                    $estado = strtolower((string) $res['estado']);

                    $badgeClass = match ($estado) {
                        'confirmada' => 'bg-green-100 text-green-700',
                        'pendiente' => 'bg-yellow-100 text-yellow-700',
                        'cancelada' => 'bg-red-100 text-red-700',
                        default => 'bg-gray-100 text-gray-700',
                    };
                    ?>

                    <article class="overflow-hidden rounded-xl border border-[#e8e3d9] bg-white">

                        <div class="flex flex-col gap-4 border-b border-[#eee9df] p-6 sm:flex-row sm:items-center sm:justify-between">

                            <div>
                                <p class="text-xs uppercase tracking-widest text-gray-400">
                                    Folio de reservación
                                </p>

                                <h2 class="mt-1 text-2xl text-[#173044]">
                                    #<?= (int) $res['id'] ?>
                                </h2>
                            </div>

                            <span class="<?= $badgeClass ?> rounded-full px-4 py-2 text-xs font-semibold">
                                <?= htmlspecialchars(ucfirst($estado), ENT_QUOTES, 'UTF-8') ?>
                            </span>

                        </div>

                        <div class="grid gap-6 p-6 sm:grid-cols-2 lg:grid-cols-4">

                            <div>
                                <p class="text-xs uppercase tracking-wider text-gray-400">
                                    Habitación
                                </p>

                                <p class="mt-2 font-semibold text-[#173044]">
                                    <?= htmlspecialchars($res['habitacion_numero'], ENT_QUOTES, 'UTF-8') ?>
                                </p>

                                <p class="text-sm text-gray-500">
                                    <?= htmlspecialchars($res['tipo_habitacion'], ENT_QUOTES, 'UTF-8') ?>
                                </p>
                            </div>

                            <div>
                                <p class="text-xs uppercase tracking-wider text-gray-400">
                                    Entrada
                                </p>

                                <p class="mt-2 font-semibold">
                                    <?= htmlspecialchars(date('d/m/Y', strtotime($res['fecha_entrada'])), ENT_QUOTES, 'UTF-8') ?>
                                </p>
                            </div>

                            <div>
                                <p class="text-xs uppercase tracking-wider text-gray-400">
                                    Salida
                                </p>

                                <p class="mt-2 font-semibold">
                                    <?= htmlspecialchars(date('d/m/Y', strtotime($res['fecha_salida'])), ENT_QUOTES, 'UTF-8') ?>
                                </p>
                            </div>

                            <div>
                                <p class="text-xs uppercase tracking-wider text-gray-400">
                                    Total
                                </p>

                                <p class="mt-2 text-xl font-semibold text-[#b38b4b]">
                                    $<?= number_format((float) $res['total'], 2) ?>
                                </p>
                            </div>

                        </div>

                        <div class="flex flex-wrap gap-6 border-t border-[#eee9df] bg-[#faf9f6] px-6 py-4 text-sm text-gray-500">

                            <span>Adultos: <?= (int) $res['adultos'] ?></span>

                            <span>Niños: <?= (int) $res['ninos'] ?></span>

                            <span>Noches: <?= (int) $res['noches'] ?></span>

                            <span>
                                <?php if (!empty($res['resena_id'])): ?>
                                    Reseña registrada
                                <?php elseif ($estado === 'confirmada'): ?>
                                    Pendiente de reseña
                                <?php else: ?>
                                    Sin reseña
                                <?php endif; ?>
                            </span>

                        </div>

                        <?php if ($estado === 'confirmada' && empty($res['resena_id'])): ?>

                            <div class="border-t border-[#eee9df] p-6">

                                <h3 class="text-xl text-[#173044]">
                                    Comparte tu experiencia
                                </h3>

                                <p class="mt-2 text-sm text-gray-500">
                                    Cuéntanos cómo fue tu estancia en MAREA.
                                </p>

                                <form method="POST" action="mis_reservas.php" class="mt-5 space-y-5">

                                    <input type="hidden" name="csrf_token"
                                        value="<?= htmlspecialchars($_SESSION['csrf_resenas'], ENT_QUOTES, 'UTF-8') ?>">

                                    <input type="hidden" name="reserva_id"
                                        value="<?= (int) $res['id'] ?>">

                                    <div>
                                        <label for="calificacion_<?= (int) $res['id'] ?>"
                                            class="mb-2 block text-sm font-semibold text-[#173044]">
                                            Calificación
                                        </label>

                                        <select
                                            id="calificacion_<?= (int) $res['id'] ?>"
                                            name="calificacion"
                                            required
                                            class="w-full max-w-xs rounded-lg border border-[#ded8cc] bg-white px-4 py-3 text-sm outline-none focus:border-[#b38b4b]">

                                            <option value="">Selecciona las estrellas</option>
                                            <option value="5">5 estrellas - Excelente</option>
                                            <option value="4">4 estrellas - Muy bueno</option>
                                            <option value="3">3 estrellas - Bueno</option>
                                            <option value="2">2 estrellas - Regular</option>
                                            <option value="1">1 estrella - Malo</option>

                                        </select>
                                    </div>

                                    <div>
                                        <label for="comentario_<?= (int) $res['id'] ?>"
                                            class="mb-2 block text-sm font-semibold text-[#173044]">
                                            Tu comentario
                                        </label>

                                        <textarea
                                            id="comentario_<?= (int) $res['id'] ?>"
                                            name="comentario"
                                            rows="4"
                                            minlength="5"
                                            maxlength="1000"
                                            required
                                            placeholder="Escribe aquí tu experiencia..."
                                            class="w-full rounded-lg border border-[#ded8cc] bg-white px-4 py-3 text-sm outline-none focus:border-[#b38b4b]"></textarea>
                                    </div>

                                    <button
                                        type="submit"
                                        name="enviar_resena"
                                        value="1"
                                        class="bg-[#173044] px-7 py-3 text-sm font-medium text-white transition hover:bg-[#b38b4b]">
                                        Enviar reseña
                                    </button>

                                </form>

                            </div>

                        <?php endif; ?>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

        <div class="mt-10 text-center">
            <a href="index.php"
                class="text-sm font-medium text-[#173044] underline underline-offset-4 hover:text-[#b38b4b]">
                Volver al inicio
            </a>
        </div>

    </main>

    <footer class="mt-12 bg-[#173044] px-6 py-8 text-center text-sm text-white/60">
        © <?= date('Y') ?> MAREA Hotel. Todos los derechos reservados.
    </footer>

</body>
</html>
