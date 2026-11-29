<?php
session_start();

// Para reservar hay que haber iniciado sesión
if (!isset($_SESSION['id'])) {
    // guardamos a dónde iba, para regresarlo después de iniciar sesión
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $_SESSION['volver_a'] = $_SERVER['REQUEST_URI'];
    }
    header('Location: login.php');
    exit;
}

$esAdmin = ($_SESSION['rol'] ?? '') === 'administrador';

// El administrador no reserva, solo el cliente
if ($esAdmin) {
    header('Location: index.php');
    exit;
}

$idUsuario = (int)$_SESSION['id'];

require './clases/Conexion.php';

$db = new Conexion();
$conn = $db->conectar();
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio',
          'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

function fechaLarga($fecha, $meses) {
    $d = new DateTime($fecha);
    return $d->format('j') . ' de ' . $meses[(int)$d->format('n') - 1] . ', ' . $d->format('Y');
}

$vista = 'error';   // error  resumen exito
$error = '';
$habId = 0;
$tipo = $numero = $estado = '';
$entrada = $salida = '';
$adultos = 2;
$ninos = 0;
$noches = 0;
$total = 0;
$idReserva = 0;

if (isset($_GET['ok'])) {

    # Reserva ya guardada ----------
    $idReserva = (int)$_GET['ok'];

    $sql = "SELECT r.fecha_entrada, r.fecha_salida, r.adultos, r.ninos, r.total, r.estado,
                   h.numero, t.nombre AS tipo
            FROM reservas r
            JOIN habitaciones h ON h.id = r.habitacion_id
            JOIN tipos_habitacion t ON t.id = h.tipo_habitacion_id
            WHERE r.id = :id AND r.user_id = :usuario";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':id', $idReserva, PDO::PARAM_INT);
    $stmt->bindParam(':usuario', $idUsuario, PDO::PARAM_INT);
    $stmt->execute();
    $r = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($r) {
        $tipo = $r['tipo'];
        $numero = $r['numero'];
        $estado = $r['estado'];
        $entrada = $r['fecha_entrada'];
        $salida = $r['fecha_salida'];
        $adultos = (int)$r['adultos'];
        $ninos = (int)$r['ninos'];
        $total = $r['total'];
        $noches = (new DateTime($entrada))->diff(new DateTime($salida))->days;
        $vista = 'exito';
    } else {
        $error = 'No encontramos esa reserva.';
    }

} else {

    # ---------- Resumen o guardado ----------
    $esPost = $_SERVER['REQUEST_METHOD'] === 'POST';
    $datos = $esPost ? $_POST : $_GET;

    $habId = (int)($datos['habitacion'] ?? 0);
    $entrada = $datos['entrada'] ?? '';
    $salida = $datos['salida'] ?? '';
    $adultos = max(1, min(10, (int)($datos['adultos'] ?? 2)));
    $ninos = max(0, min(10, (int)($datos['ninos'] ?? 0)));

    $fe = DateTime::createFromFormat('Y-m-d', $entrada);
    $fs = DateTime::createFromFormat('Y-m-d', $salida);

    if ($habId <= 0) {
        $error = 'No se eligió ninguna habitación.';
    } elseif (!$fe || $fe->format('Y-m-d') !== $entrada || !$fs || $fs->format('Y-m-d') !== $salida) {
        $error = 'Las fechas no son válidas.';
    } else {
        $fe->setTime(0, 0);
        $fs->setTime(0, 0);

        if ($fs <= $fe) {
            $error = 'La fecha de salida debe ser posterior a la de entrada.';
        } elseif ($fe < new DateTime('today')) {
            $error = 'La fecha de entrada no puede ser anterior a hoy.';
        }
    }

    if ($error === '') {
        // La habitación y su precio se leen de la base de datos, no de la dirección
        $sql = "SELECT h.numero, h.capacidad, h.precio, t.nombre AS tipo
                FROM habitaciones h
                JOIN tipos_habitacion t ON t.id = h.tipo_habitacion_id
                WHERE h.id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':id', $habId, PDO::PARAM_INT);
        $stmt->execute();
        $hab = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$hab) {
            $error = 'La habitación no existe.';
        } elseif ($adultos + $ninos > (int)$hab['capacidad']) {
            $error = 'La habitación no tiene capacidad para ' . ($adultos + $ninos) . ' huéspedes.';
        } else {
            // ¿Hay una reserva activa que se cruce con esas fechas?
            $sql = "SELECT COUNT(*) FROM reservas
                    WHERE habitacion_id = :hab
                      AND estado <> 'cancelada'
                      AND fecha_entrada < :salida
                      AND fecha_salida > :entrada";
            $stmt = $conn->prepare($sql);
            $stmt->bindParam(':hab', $habId, PDO::PARAM_INT);
            $stmt->bindParam(':salida', $salida, PDO::PARAM_STR);
            $stmt->bindParam(':entrada', $entrada, PDO::PARAM_STR);
            $stmt->execute();

            if ((int)$stmt->fetchColumn() > 0) {
                $error = 'Lo sentimos, esa habitación ya no está disponible en esas fechas.';
            } else {
                $tipo = $hab['tipo'];
                $numero = $hab['numero'];
                $noches = $fe->diff($fs)->days;
                $total = $hab['precio'] * $noches;
                $vista = 'resumen';
            }
        }
    }

    // Guardar la reserva
    if ($vista === 'resumen' && $esPost) {
        try {
            $sql = "INSERT INTO reservas
                        (user_id, habitacion_id, fecha_entrada, fecha_salida,
                         adultos, ninos, total, estado, created_at, updated_at)
                    VALUES
                        (:usuario, :hab, :entrada, :salida,
                         :adultos, :ninos, :total, 'pendiente', NOW(), NOW())";
            $stmt = $conn->prepare($sql);
            $stmt->bindParam(':usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->bindParam(':hab', $habId, PDO::PARAM_INT);
            $stmt->bindParam(':entrada', $entrada, PDO::PARAM_STR);
            $stmt->bindParam(':salida', $salida, PDO::PARAM_STR);
            $stmt->bindParam(':adultos', $adultos, PDO::PARAM_INT);
            $stmt->bindParam(':ninos', $ninos, PDO::PARAM_INT);
            $stmt->bindParam(':total', $total);
            $stmt->execute();

            // Redirigir evita que al recargar la página se guarde dos veces
            header('Location: confirmacion.php?ok=' . (int)$conn->lastInsertId());
            exit;
        } catch (Exception $e) {
            $vista = 'error';
            $error = 'No pudimos guardar la reserva. Inténtalo de nuevo.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmación | MAREA</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=Playfair+Display:wght@400;500;600&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'DM Sans', sans-serif; background: #f8f6f1; }
        h1, h2, h3 { font-family: 'Playfair Display', serif; }
    </style>
</head>

<body class="min-h-screen text-[#173044]">

    <header class="border-b border-[#e8e0d2]">
        <nav class="mx-auto flex max-w-7xl items-center justify-between px-6 py-6">
            <a href="index.php" class="font-serif text-3xl tracking-[0.18em]">MAREA</a>

            <div class="flex items-center gap-5">
                <a href="habitaciones.php" class="text-sm transition hover:text-[#b38b4b]">Habitaciones</a>

                <?php if ($esAdmin): ?>
                    <a href="admin/dashboard.php"
                       class="border border-[#173044] px-5 py-3 text-xs tracking-wide transition hover:bg-[#173044] hover:text-white">
                        Panel
                    </a>
                <?php endif; ?>

                <a href="cerrar_sesion.php"
                   class="border border-[#173044] px-5 py-3 text-xs tracking-wide transition hover:bg-[#173044] hover:text-white">
                    Cerrar sesión
                </a>
            </div>
        </nav>
    </header>

    <main class="mx-auto max-w-4xl px-6 py-16">

<?php if ($vista === 'error'): ?>

        <section class="border border-[#e8e0d2] bg-white p-7 text-center shadow-sm md:p-10">
            <h1 class="text-3xl md:text-4xl">No se pudo continuar</h1>

            <p class="mt-5 border-l-2 border-red-700 bg-[#f8f6f1] p-4 text-left text-sm text-red-700">
                <?= htmlspecialchars($error) ?>
            </p>

            <a href="disponibilidad.php"
               class="mt-8 inline-block bg-[#173044] px-8 py-4 text-xs uppercase tracking-widest text-white transition hover:bg-[#b38b4b]">
                Buscar otra habitación
            </a>
        </section>

<?php else: ?>

        <section class="mb-10 text-center">
            <p class="mb-3 text-xs uppercase tracking-[0.3em] text-[#a68d63]">
                <?= $vista === 'exito' ? 'Gracias por elegirnos' : 'Último paso' ?>
            </p>

            <h1 class="text-4xl md:text-5xl">
                <?= $vista === 'exito' ? '¡Tu estancia comienza aquí!' : 'Revisa tu reserva' ?>
            </h1>

            <p class="mx-auto mt-4 max-w-xl text-sm leading-7 text-stone-500">
                <?php if ($vista === 'exito'): ?>
                    Tu reserva quedó registrada. Esperamos que disfrutes tu experiencia en MAREA.
                <?php else: ?>
                    Confirma que los datos son correctos. Se guardará a nombre de
                    <?= htmlspecialchars($_SESSION['nombre'] ?? '') ?>.
                <?php endif; ?>
            </p>
        </section>

        <section class="border border-[#e8e0d2] bg-white p-7 shadow-sm md:p-10">

            <div class="mb-7 flex items-center justify-between border-b border-[#eee8de] pb-5">
                <div>
                    <p class="text-xs uppercase tracking-widest text-stone-400">
                        <?= $vista === 'exito' ? 'Reserva' : 'Resumen de estancia' ?>
                    </p>
                    <h2 class="mt-2 text-2xl">
                        <?= $vista === 'exito' ? '#' . str_pad($idReserva, 3, '0', STR_PAD_LEFT) : 'MAREA Hotel' ?>
                    </h2>
                </div>

                <?php if ($vista === 'exito'): ?>
                    <span class="border border-[#b38b4b] px-3 py-2 text-xs text-[#a68d63]">
                        <?= ucfirst(htmlspecialchars($estado)) ?>
                    </span>
                <?php endif; ?>
            </div>

            <div class="grid gap-7 sm:grid-cols-2">

                <div>
                    <p class="text-xs uppercase tracking-widest text-stone-400">Habitación</p>
                    <p class="mt-2 text-lg font-semibold"><?= htmlspecialchars($tipo) ?></p>
                    <p class="mt-1 text-sm text-stone-500">Habitación <?= htmlspecialchars($numero) ?></p>
                </div>

                <div>
                    <p class="text-xs uppercase tracking-widest text-stone-400">Huéspedes</p>
                    <p class="mt-2 text-lg font-semibold"><?= $adultos ?> adulto(s)</p>
                    <p class="mt-1 text-sm text-stone-500"><?= $ninos > 0 ? $ninos . ' niño(s)' : 'Sin niños' ?></p>
                </div>

                <div>
                    <p class="text-xs uppercase tracking-widest text-stone-400">Fecha de entrada</p>
                    <p class="mt-2 text-lg font-semibold"><?= fechaLarga($entrada, $meses) ?></p>
                    <p class="mt-1 text-sm text-stone-500">A partir de las 15:00 h</p>
                </div>

                <div>
                    <p class="text-xs uppercase tracking-widest text-stone-400">Fecha de salida</p>
                    <p class="mt-2 text-lg font-semibold"><?= fechaLarga($salida, $meses) ?></p>
                    <p class="mt-1 text-sm text-stone-500">Antes de las 12:00 h</p>
                </div>

            </div>

            <div class="mt-9 border-t border-[#eee8de] pt-6">
                <div class="flex items-center justify-between">
                    <span class="text-sm text-stone-500"><?= $noches ?> noche(s) de estancia</span>
                    <span class="text-sm">$<?= number_format($total, 2) ?> MXN</span>
                </div>

                <div class="mt-4 flex items-center justify-between">
                    <span class="font-semibold">Total</span>
                    <span class="text-2xl font-semibold">$<?= number_format($total, 2) ?> MXN</span>
                </div>
            </div>

            <?php if ($vista === 'resumen'): ?>

                <form action="confirmacion.php" method="POST" class="mt-8 flex flex-col gap-3 sm:flex-row">

                    <input type="hidden" name="habitacion" value="<?= $habId ?>">
                    <input type="hidden" name="entrada" value="<?= htmlspecialchars($entrada) ?>">
                    <input type="hidden" name="salida" value="<?= htmlspecialchars($salida) ?>">
                    <input type="hidden" name="adultos" value="<?= $adultos ?>">
                    <input type="hidden" name="ninos" value="<?= $ninos ?>">

                    <button type="submit"
                        class="flex-1 bg-[#173044] px-6 py-4 text-xs uppercase tracking-widest text-white transition hover:bg-[#b38b4b]">
                        Confirmar reserva
                    </button>

                    <a href="disponibilidad.php?<?= htmlspecialchars(http_build_query(['entrada' => $entrada, 'salida' => $salida, 'adultos' => $adultos, 'ninos' => $ninos])) ?>"
                        class="flex-1 border border-[#173044] px-6 py-4 text-center text-xs uppercase tracking-widest transition hover:bg-[#173044] hover:text-white">
                        Cambiar
                    </a>

                </form>

            <?php else: ?>

                <div class="mt-8 border-l-2 border-[#b38b4b] bg-[#f8f6f1] p-5">
                    <p class="text-sm font-semibold">Importante</p>
                    <p class="mt-2 text-sm leading-6 text-stone-500">
                        Tu reserva está pendiente de confirmación por parte del hotel.
                    </p>
                </div>

                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    <a href="index.php"
                        class="flex-1 bg-[#173044] px-6 py-4 text-center text-xs uppercase tracking-widest text-white transition hover:bg-[#b38b4b]">
                        Volver al inicio
                    </a>

                    <a href="habitaciones.php"
                        class="flex-1 border border-[#173044] px-6 py-4 text-center text-xs uppercase tracking-widest transition hover:bg-[#173044] hover:text-white">
                        Ver habitaciones
                    </a>
                </div>

            <?php endif; ?>

        </section>

<?php endif; ?>

    </main>

    <footer class="mt-10 bg-[#173044] px-6 py-10 text-center text-white">
        <p class="font-serif text-2xl tracking-[0.18em]">MAREA</p>
        <p class="mt-3 text-xs text-white/50">Un lugar para desconectar y volver a ti.</p>
        <p class="mt-5 text-xs text-white/40">
            © <?= date('Y') ?> MAREA. Todos los derechos reservados.
        </p>
    </footer>

</body>
</html>