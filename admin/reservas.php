<?php
session_start();
if (file_exists(__DIR__ . '/verificar_admin.php')) {
    require_once __DIR__ . '/verificar_admin.php';
}
require_once __DIR__ . '/../clases/conexion.php';

$mensajeExito = '';
$mensajeError = '';

$busqueda = trim($_GET['buscar'] ?? '');
$estado   = trim($_GET['estado'] ?? '');

$resumen = [
    'total_reservas' => 0,
    'confirmadas'    => 0,
    'pendientes'     => 0,
    'canceladas'     => 0,
];
$reservas = [];

try {
    $db = (new Conexion())->conectar();

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancelar_reserva'])) {
        $reservaIdCancelar = (int)($_POST['reserva_id'] ?? 0);
        if ($reservaIdCancelar > 0) {
            try {
                $stmtCancel = $db->prepare('CALL sp_cancelar_reserva(:reserva_id)');
                $stmtCancel->execute([':reserva_id' => $reservaIdCancelar]);
                $stmtCancel->closeCursor();
                $mensajeExito = 'Reservación cancelada correctamente.';
            } catch (PDOException $e) {
                $mensajeError = $e->getMessage();
            }
        }
    }

    $stmtResumen = $db->prepare('CALL sp_resumen_reservas()');
    $stmtResumen->execute();
    $filaResumen = $stmtResumen->fetch();
    $stmtResumen->closeCursor();

    if ($filaResumen) {
        $resumen = [
            'total_reservas' => (int)($filaResumen['total_reservas'] ?? 0),
            'confirmadas'    => (int)($filaResumen['confirmadas'] ?? 0),
            'pendientes'     => (int)($filaResumen['pendientes'] ?? 0),
            'canceladas'     => (int)($filaResumen['canceladas'] ?? 0),
        ];
    }

    $stmtLista = $db->prepare('CALL sp_listar_reservas(:busqueda, :estado)');
    $stmtLista->execute([
        ':busqueda' => $busqueda,
        ':estado'   => $estado,
    ]);
    $reservas = $stmtLista->fetchAll();
    $stmtLista->closeCursor();
} catch (Throwable $e) {
    error_log($e->getMessage());
    $mensajeError = 'Ocurrió un error al consultar las reservaciones.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservas | MAREA Admin</title>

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

<div class="min-h-screen flex">

    <aside class="w-64 bg-[#173044] text-white hidden md:flex flex-col">

        <div class="px-7 py-8 border-b border-white/10">
            <h1 class="text-3xl tracking-widest">MAREA</h1>

            <p class="text-xs text-white/50 mt-2 tracking-widest uppercase">
                Panel administrativo
            </p>
        </div>

        <nav class="flex-1 px-4 py-7 space-y-2">

            <a href="dashboard.php"
                class="flex items-center gap-3 px-4 py-3 rounded-lg text-white/70 hover:bg-white/10 transition">
                <span>▦</span> Dashboard
            </a>

            <a href="habitaciones.php"
                class="flex items-center gap-3 px-4 py-3 rounded-lg text-white/70 hover:bg-white/10 transition">
                <span>▣</span> Habitaciones
            </a>

            <a href="reservas.php"
                class="flex items-center gap-3 px-4 py-3 rounded-lg bg-[#b38b4b] text-white">
                <span>▤</span> Reservas
            </a>

            <a href="pagos.php"
                class="flex items-center gap-3 px-4 py-3 rounded-lg text-white/70 hover:bg-white/10 transition">
                <span>＄</span> Pagos
            </a>

            <a href="clientes.php"
                class="flex items-center gap-3 px-4 py-3 rounded-lg text-white/70 hover:bg-white/10 transition">
                <span>♙</span> Clientes
            </a>

            <a href="resenas.php"
                class="block shrink-0 px-4 py-3 text-sm text-white/65 transition hover:bg-white/10 hover:text-white">
                ★ &nbsp; Reseñas
            </a>

        </nav>

        <div class="p-5 border-t border-white/10">
            <a href="../index.php" class="text-sm text-white/60 hover:text-white transition">
                ← Volver al sitio
            </a>
        </div>

    </aside>

    <main class="flex-1 min-w-0">

        <header class="bg-white border-b border-[#e8e3d9] px-6 md:px-10 py-5 flex justify-between items-center">

            <div>
                <p class="text-xs uppercase tracking-widest text-[#b38b4b]">
                    Administración
                </p>

                <h2 class="text-xl font-semibold mt-1">
                    Reservas
                </h2>
            </div>

            <div class="text-right">
                <p class="text-sm font-semibold">Administrador</p>
                <p class="text-xs text-gray-400">Panel MAREA</p>
            </div>

        </header>

        <div class="p-6 md:p-10">

            <div class="mb-8">
                <h1 class="text-3xl md:text-4xl text-[#173044]">
                    Gestión de reservas
                </h1>

                <p class="text-gray-500 mt-2 text-sm">
                    Consulta y administra las reservaciones de los huéspedes.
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

            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-8">

                <div class="bg-white rounded-xl p-6 border border-[#e8e3d9]">
                    <p class="text-sm text-gray-500">Total de reservas</p>
                    <h3 class="text-3xl text-[#173044] mt-3"><?= $resumen['total_reservas'] ?></h3>
                    <p class="text-xs text-gray-400 mt-2">Reservaciones registradas</p>
                </div>

                <div class="bg-white rounded-xl p-6 border border-[#e8e3d9]">
                    <p class="text-sm text-gray-500">Confirmadas</p>
                    <h3 class="text-3xl text-green-700 mt-3"><?= $resumen['confirmadas'] ?></h3>
                    <p class="text-xs text-gray-400 mt-2">Reservas confirmadas</p>
                </div>

                <div class="bg-white rounded-xl p-6 border border-[#e8e3d9]">
                    <p class="text-sm text-gray-500">Pendientes</p>
                    <h3 class="text-3xl text-[#b38b4b] mt-3"><?= $resumen['pendientes'] ?></h3>
                    <p class="text-xs text-gray-400 mt-2">Esperando confirmación</p>
                </div>

                <div class="bg-white rounded-xl p-6 border border-[#e8e3d9]">
                    <p class="text-sm text-gray-500">Canceladas</p>
                    <h3 class="text-3xl text-red-700 mt-3"><?= $resumen['canceladas'] ?></h3>
                    <p class="text-xs text-gray-400 mt-2">Reservas canceladas</p>
                </div>

            </div>

            <section class="bg-white rounded-xl border border-[#e8e3d9] overflow-hidden">

                <div class="p-6 border-b border-[#eee9df]">
                    <h2 class="text-xl text-[#173044]">
                        Listado de reservas
                    </h2>

                    <p class="text-sm text-gray-400 mt-1">
                        Información de las reservaciones de los huéspedes.
                    </p>
                </div>

                <form method="GET" class="p-5 flex flex-col sm:flex-row gap-3 justify-between">

                    <input
                        id="buscarReserva"
                        name="buscar"
                        type="text"
                        value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Buscar por cliente, folio o habitación..."
                        class="border border-[#e8e3d9] rounded-lg px-4 py-2.5 text-sm w-full sm:max-w-xs focus:outline-none focus:border-[#b38b4b]"
                    >

                    <div class="flex gap-2">
                        <select
                            id="filtroEstado"
                            name="estado"
                            class="border border-[#e8e3d9] rounded-lg px-4 py-2.5 text-sm text-gray-600 focus:outline-none"
                        >
                            <option value="">Todos los estados</option>
                            <option value="pendiente" <?= strtolower($estado) === 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
                            <option value="confirmada" <?= strtolower($estado) === 'confirmada' ? 'selected' : '' ?>>Confirmada</option>
                            <option value="cancelada" <?= strtolower($estado) === 'cancelada' ? 'selected' : '' ?>>Cancelada</option>
                        </select>

                        <button type="submit"
                            class="rounded-lg bg-[#173044] px-4 py-2.5 text-xs uppercase tracking-wider text-white hover:bg-[#b38b4b]">
                            Filtrar
                        </button>
                    </div>

                </form>

                <div class="overflow-x-auto">

                    <table class="w-full text-sm text-left">

                        <thead class="bg-[#f8f6f1] text-gray-500 uppercase text-xs tracking-wider">
                            <tr>
                                <th class="px-6 py-4">Reserva</th>
                                <th class="px-6 py-4">Cliente</th>
                                <th class="px-6 py-4">Habitación</th>
                                <th class="px-6 py-4">Entrada</th>
                                <th class="px-6 py-4">Salida</th>
                                <th class="px-6 py-4">Total</th>
                                <th class="px-6 py-4">Estado</th>
                                <th class="px-6 py-4">Acciones</th>
                            </tr>
                        </thead>

                        <tbody id="tablaReservas" class="divide-y divide-[#eee9df]">
                            <?php if (count($reservas) === 0): ?>
                                <tr>
                                    <td colspan="8" class="px-6 py-8 text-center text-sm text-gray-400">
                                        No se encontraron reservas.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($reservas as $res): ?>
                                    <?php
                                        $estadoLower = strtolower((string)$res['estado']);
                                        $badgeClass = match ($estadoLower) {
                                            'confirmada' => 'bg-green-100 text-green-700',
                                            'pendiente'  => 'bg-yellow-100 text-yellow-700',
                                            'cancelada'  => 'bg-red-100 text-red-700',
                                            default      => 'bg-gray-100 text-gray-700',
                                        };
                                    ?>
                                    <tr class="hover:bg-[#faf9f6]">
                                        <td class="px-6 py-5 font-semibold">
                                            #<?= (int)$res['id'] ?>
                                        </td>
                                        <td class="px-6 py-5">
                                            <div class="font-medium"><?= htmlspecialchars($res['cliente_nombre'], ENT_QUOTES, 'UTF-8') ?></div>
                                            <div class="text-xs text-gray-400"><?= htmlspecialchars($res['cliente_email'], ENT_QUOTES, 'UTF-8') ?></div>
                                        </td>
                                        <td class="px-6 py-5">
                                            <?= htmlspecialchars($res['habitacion_numero'], ENT_QUOTES, 'UTF-8') ?> —
                                            <?= htmlspecialchars($res['tipo_habitacion'], ENT_QUOTES, 'UTF-8') ?>
                                        </td>
                                        <td class="px-6 py-5 whitespace-nowrap">
                                            <?= htmlspecialchars(date('d/m/Y', strtotime($res['fecha_entrada'])), ENT_QUOTES, 'UTF-8') ?>
                                        </td>
                                        <td class="px-6 py-5 whitespace-nowrap">
                                            <?= htmlspecialchars(date('d/m/Y', strtotime($res['fecha_salida'])), ENT_QUOTES, 'UTF-8') ?>
                                        </td>
                                        <td class="px-6 py-5 whitespace-nowrap">
                                            $<?= number_format((float)$res['total'], 2) ?>
                                        </td>
                                        <td class="px-6 py-5">
                                            <span class="<?= $badgeClass ?> px-3 py-1 rounded-full text-xs">
                                                <?= htmlspecialchars(ucfirst($estadoLower), ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-5 whitespace-nowrap">
                                            <?php if ($estadoLower !== 'cancelada'): ?>
                                                <form method="POST" onsubmit="return confirm('¿Cancelar esta reservación?');" class="inline">
                                                    <input type="hidden" name="reserva_id" value="<?= (int)$res['id'] ?>">
                                                    <button type="submit" name="cancelar_reserva" value="1"
                                                        class="text-red-600 hover:underline font-semibold text-xs uppercase tracking-wider">
                                                        Cancelar
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-xs text-gray-400">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>

                    </table>

                </div>

                <div class="p-5 border-t border-[#eee9df] flex justify-between items-center text-xs text-gray-400">
                    <span>Mostrando <?= count($reservas) ?> reserva(s)</span>
                    <span>Módulo Reservaciones — MAREA</span>
                </div>

            </section>

        </div>
    </main>

</div>

</body>
</html>