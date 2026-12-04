<?php
session_start();
require_once __DIR__ . '/clases/conexion.php';

$userIdSession = (int)($_SESSION['user_id'] ?? $_SESSION['id'] ?? 0);

$reservaRegistrada = null;
$errorReserva = '';

$habitacionId = (int)($_POST['habitacion_id'] ?? $_GET['habitacion_id'] ?? 0);
$entrada      = trim($_POST['entrada'] ?? $_GET['entrada'] ?? '');
$salida       = trim($_POST['salida'] ?? $_GET['salida'] ?? '');
$adultos      = max(1, min(10, (int)($_POST['adultos'] ?? $_GET['adultos'] ?? 2)));
$ninos        = max(0, min(10, (int)($_POST['ninos'] ?? $_GET['ninos'] ?? 0)));
$clienteNombre = trim($_POST['cliente_nombre'] ?? ($_SESSION['name'] ?? ''));
$clienteEmail  = trim($_POST['cliente_email'] ?? ($_SESSION['email'] ?? ''));

$habitacionPreview = null;
$usuariosDisponibles = [];

try {
    $db = (new Conexion())->conectar();

    $stmtUsers = $db->query('SELECT id, name, email FROM users ORDER BY id ASC');
    $usuariosDisponibles = $stmtUsers->fetchAll();

    if ($habitacionId > 0) {
        $stmtHab = $db->prepare('
            SELECT h.id, h.numero, h.capacidad, h.precio, h.estado, th.nombre AS tipo_nombre
            FROM habitaciones h
            INNER JOIN tipos_habitacion th ON th.id = h.tipo_habitacion_id
            WHERE h.id = :id
            LIMIT 1
        ');
        $stmtHab->execute([':id' => $habitacionId]);
        $habitacionPreview = $stmtHab->fetch();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirmar_reserva'])) {
        $userIdFinal = $userIdSession > 0 ? $userIdSession : (int)($_POST['user_id'] ?? 0);

        if ($userIdFinal <= 0) {
            if ($clienteNombre === '' || !filter_var($clienteEmail, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Selecciona un usuario o ingresa nombre y correo válido del huésped.');
            }

            $stmtBuscaUser = $db->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $stmtBuscaUser->execute([':email' => $clienteEmail]);
            $userExistente = $stmtBuscaUser->fetch();

            if ($userExistente) {
                $userIdFinal = (int)$userExistente['id'];
            } else {
                $claveTemp = password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
                $stmtCrearUser = $db->prepare('
                    INSERT INTO users (name, email, password, rol, created_at, updated_at)
                    VALUES (:name, :email, :password, "cliente", NOW(), NOW())
                ');
                $stmtCrearUser->execute([
                    ':name'     => $clienteNombre,
                    ':email'    => $clienteEmail,
                    ':password' => $claveTemp,
                ]);
                $userIdFinal = (int)$db->lastInsertId();
            }
        }

        $stmt = $db->prepare('
            CALL sp_registrar_reserva(
                :user_id, :habitacion_id, :fecha_entrada, :fecha_salida, :adultos, :ninos
            )
        ');
        $stmt->execute([
            ':user_id'       => $userIdFinal,
            ':habitacion_id' => $habitacionId,
            ':fecha_entrada' => $entrada,
            ':fecha_salida'  => $salida,
            ':adultos'       => $adultos,
            ':ninos'         => $ninos,
        ]);
        $reservaRegistrada = $stmt->fetch();
        $stmt->closeCursor();
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    $errorReserva = $e->getMessage();
} catch (Throwable $e) {
    error_log($e->getMessage());
    $errorReserva = $e->getMessage();
}

$nochesPreview = 0;
$totalPreview  = 0.0;
if ($habitacionPreview && $entrada !== '' && $salida !== '' && $salida > $entrada) {
    $d1 = new DateTime($entrada);
    $d2 = new DateTime($salida);
    $nochesPreview = max(1, (int)$d1->diff($d2)->days);
    $totalPreview  = $nochesPreview * (float)$habitacionPreview['precio'];
}

function formatoFechaEs(string $fecha): string {
    $dt = DateTime::createFromFormat('Y-m-d', $fecha);
    if (!$dt) return $fecha;
    $meses = [
        1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
        5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
        9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre'
    ];
    $mes = $meses[(int)$dt->format('n')] ?? $dt->format('m');
    return (int)$dt->format('j') . ' de ' . $mes . ', ' . $dt->format('Y');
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

            <div class="flex items-center gap-6 text-sm">
                <a href="disponibilidad.php" class="transition hover:text-[#b38b4b]">Disponibilidad</a>
                <a href="habitaciones.php" class="transition hover:text-[#b38b4b]">Habitaciones</a>
            </div>
        </nav>
    </header>

    <main class="mx-auto max-w-4xl px-6 py-16">

        <section class="mb-10 text-center">
            <div class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-full border border-[#b38b4b] text-4xl text-[#b38b4b]">
                <?= $reservaRegistrada ? '✓' : '✦' ?>
            </div>

            <p class="mb-3 text-xs uppercase tracking-[0.3em] text-[#a68d63]">
                <?= $reservaRegistrada ? 'Reservación registrada' : 'Revisa y confirma tu estancia' ?>
            </p>

            <h1 class="text-4xl md:text-5xl">
                <?= $reservaRegistrada ? '¡Tu estancia comienza aquí!' : 'Confirmar reservación' ?>
            </h1>

            <p class="mx-auto mt-4 max-w-xl text-sm leading-7 text-stone-500">
                <?= $reservaRegistrada
                    ? 'Tu reservación quedó guardada en la base de datos MAREA.'
                    : 'Verifica los datos de tu estancia y confirma para registrar tu reservación.' ?>
            </p>
        </section>

        <?php if ($errorReserva !== ''): ?>
            <div class="mb-8 border-l-2 border-red-600 bg-red-50 p-5 text-sm text-red-800">
                <?= htmlspecialchars($errorReserva, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <section class="border border-[#e8e0d2] bg-white p-7 shadow-sm md:p-10">

            <?php if ($reservaRegistrada): ?>
                <div class="mb-7 flex flex-wrap items-center justify-between gap-4 border-b border-[#eee8de] pb-5">
                    <div>
                        <p class="text-xs uppercase tracking-widest text-stone-400">Folio de reservación</p>
                        <h2 class="mt-2 text-2xl">#<?= (int)$reservaRegistrada['id'] ?></h2>
                    </div>

                    <span class="border border-[#b38b4b] px-3 py-2 text-xs text-[#a68d63]">
                        Estado: <?= htmlspecialchars($reservaRegistrada['estado'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>

                <div class="grid gap-7 sm:grid-cols-2">
                    <div>
                        <p class="text-xs uppercase tracking-widest text-stone-400">Huésped</p>
                        <p class="mt-2 text-lg font-semibold"><?= htmlspecialchars($reservaRegistrada['cliente_nombre'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p class="mt-1 text-sm text-stone-500"><?= htmlspecialchars($reservaRegistrada['cliente_email'], ENT_QUOTES, 'UTF-8') ?></p>
                    </div>

                    <div>
                        <p class="text-xs uppercase tracking-widest text-stone-400">Habitación</p>
                        <p class="mt-2 text-lg font-semibold">
                            <?= htmlspecialchars($reservaRegistrada['tipo_habitacion'], ENT_QUOTES, 'UTF-8') ?>
                            (Hab. <?= htmlspecialchars($reservaRegistrada['habitacion_numero'], ENT_QUOTES, 'UTF-8') ?>)
                        </p>
                        <p class="mt-1 text-sm text-stone-500">$<?= number_format((float)$reservaRegistrada['precio'], 2) ?> MXN / noche</p>
                    </div>

                    <div>
                        <p class="text-xs uppercase tracking-widest text-stone-400">Huéspedes</p>
                        <p class="mt-2 text-lg font-semibold"><?= (int)$reservaRegistrada['adultos'] ?> adulto(s)</p>
                        <p class="mt-1 text-sm text-stone-500">
                            <?= (int)$reservaRegistrada['ninos'] > 0 ? (int)$reservaRegistrada['ninos'] . ' niño(s)' : 'Sin niños' ?>
                        </p>
                    </div>

                    <div>
                        <p class="text-xs uppercase tracking-widest text-stone-400">Fechas de estancia</p>
                        <p class="mt-2 text-base font-semibold">
                            <?= htmlspecialchars(formatoFechaEs($reservaRegistrada['fecha_entrada']), ENT_QUOTES, 'UTF-8') ?>
                            → <?= htmlspecialchars(formatoFechaEs($reservaRegistrada['fecha_salida']), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                        <p class="mt-1 text-sm text-stone-500">Check-in 15:00 h • Check-out 12:00 h</p>
                    </div>
                </div>

                <div class="mt-9 border-t border-[#eee8de] pt-6">
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-stone-500"><?= (int)$reservaRegistrada['noches'] ?> noche(s) de estancia</span>
                        <span class="text-sm">$<?= number_format((float)$reservaRegistrada['total'], 2) ?> MXN</span>
                    </div>

                    <div class="mt-4 flex items-center justify-between">
                        <span class="font-semibold">Total de la reservación</span>
                        <span class="text-2xl font-semibold">$<?= number_format((float)$reservaRegistrada['total'], 2) ?> MXN</span>
                    </div>
                </div>

            <?php elseif ($habitacionPreview && $nochesPreview > 0): ?>
                <div class="mb-7 flex items-center justify-between border-b border-[#eee8de] pb-5">
                    <div>
                        <p class="text-xs uppercase tracking-widest text-stone-400">Resumen de estancia</p>
                        <h2 class="mt-2 text-2xl"><?= htmlspecialchars($habitacionPreview['tipo_nombre'], ENT_QUOTES, 'UTF-8') ?></h2>
                    </div>

                    <span class="border border-[#b38b4b] px-3 py-2 text-xs text-[#a68d63]">
                        Hab. <?= htmlspecialchars($habitacionPreview['numero'], ENT_QUOTES, 'UTF-8') ?> • <?= $nochesPreview ?> noche(s)
                    </span>
                </div>

                <div class="grid gap-7 sm:grid-cols-2">
                    <div>
                        <p class="text-xs uppercase tracking-widest text-stone-400">Habitación</p>
                        <p class="mt-2 text-lg font-semibold"><?= htmlspecialchars($habitacionPreview['tipo_nombre'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p class="mt-1 text-sm text-stone-500">Habitación <?= htmlspecialchars($habitacionPreview['numero'], ENT_QUOTES, 'UTF-8') ?></p>
                    </div>

                    <div>
                        <p class="text-xs uppercase tracking-widest text-stone-400">Huéspedes</p>
                        <p class="mt-2 text-lg font-semibold"><?= $adultos ?> adulto(s)</p>
                        <p class="mt-1 text-sm text-stone-500"><?= $ninos > 0 ? $ninos . ' niño(s)' : 'Sin niños' ?></p>
                    </div>

                    <div>
                        <p class="text-xs uppercase tracking-widest text-stone-400">Fecha de entrada</p>
                        <p class="mt-2 text-lg font-semibold"><?= htmlspecialchars(formatoFechaEs($entrada), ENT_QUOTES, 'UTF-8') ?></p>
                        <p class="mt-1 text-sm text-stone-500">A partir de las 15:00 h</p>
                    </div>

                    <div>
                        <p class="text-xs uppercase tracking-widest text-stone-400">Fecha de salida</p>
                        <p class="mt-2 text-lg font-semibold"><?= htmlspecialchars(formatoFechaEs($salida), ENT_QUOTES, 'UTF-8') ?></p>
                        <p class="mt-1 text-sm text-stone-500">Antes de las 12:00 h</p>
                    </div>
                </div>

                <div class="mt-9 border-t border-[#eee8de] pt-6">
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-stone-500"><?= $nochesPreview ?> noche(s) × $<?= number_format((float)$habitacionPreview['precio'], 2) ?></span>
                        <span class="text-sm">$<?= number_format($totalPreview, 2) ?> MXN</span>
                    </div>

                    <div class="mt-4 flex items-center justify-between">
                        <span class="font-semibold">Total estimado</span>
                        <span class="text-2xl font-semibold">$<?= number_format($totalPreview, 2) ?> MXN</span>
                    </div>
                </div>

                <form method="POST" class="mt-8 space-y-5 border-t border-[#eee8de] pt-6">
                    <input type="hidden" name="habitacion_id" value="<?= (int)$habitacionId ?>">
                    <input type="hidden" name="entrada" value="<?= htmlspecialchars($entrada, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="salida" value="<?= htmlspecialchars($salida, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="adultos" value="<?= $adultos ?>">
                    <input type="hidden" name="ninos" value="<?= $ninos ?>">

                    <?php if ($userIdSession <= 0): ?>
                        <?php if (count($usuariosDisponibles) > 0): ?>
                            <div>
                                <label class="mb-2 block text-xs font-semibold uppercase tracking-wider">Cliente registrado (users)</label>
                                <select name="user_id" class="w-full border border-[#ddd5c8] bg-[#fdfcf9] px-4 py-3 text-sm">
                                    <option value="">-- Registrar nuevo huésped con correo --</option>
                                    <?php foreach ($usuariosDisponibles as $u): ?>
                                        <option value="<?= (int)$u['id'] ?>">
                                            <?= htmlspecialchars($u['name'] . ' (' . $u['email'] . ')', ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label class="mb-2 block text-xs font-semibold uppercase tracking-wider">Nombre del huésped</label>
                                <input type="text" name="cliente_nombre"
                                    value="<?= htmlspecialchars($clienteNombre, ENT_QUOTES, 'UTF-8') ?>"
                                    class="w-full border border-[#ddd5c8] bg-[#fdfcf9] px-4 py-3 text-sm">
                            </div>

                            <div>
                                <label class="mb-2 block text-xs font-semibold uppercase tracking-wider">Correo electrónico</label>
                                <input type="email" name="cliente_email"
                                    value="<?= htmlspecialchars($clienteEmail, ENT_QUOTES, 'UTF-8') ?>"
                                    class="w-full border border-[#ddd5c8] bg-[#fdfcf9] px-4 py-3 text-sm">
                            </div>
                        </div>
                    <?php endif; ?>

                    <button type="submit" name="confirmar_reserva" value="1"
                        class="w-full bg-[#173044] px-6 py-4 text-xs uppercase tracking-widest text-white transition hover:bg-[#b38b4b]">
                        Confirmar y registrar reservación
                    </button>
                </form>
            <?php else: ?>
                <div class="text-center py-6">
                    <p class="text-stone-600">No se recibieron datos de estancia para confirmar.</p>
                    <a href="disponibilidad.php"
                        class="mt-6 inline-block bg-[#173044] px-6 py-3 text-xs uppercase tracking-widest text-white transition hover:bg-[#b38b4b]">
                        Consultar disponibilidad
                    </a>
                </div>
            <?php endif; ?>

            <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                <a href="index.php"
                    class="flex-1 bg-[#173044] px-6 py-4 text-center text-xs uppercase tracking-widest text-white transition hover:bg-[#b38b4b]">
                    Volver al inicio
                </a>

                <a href="disponibilidad.php"
                    class="flex-1 border border-[#173044] px-6 py-4 text-center text-xs uppercase tracking-widest transition hover:bg-[#173044] hover:text-white">
                    Nueva consulta
                </a>
            </div>

        </section>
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