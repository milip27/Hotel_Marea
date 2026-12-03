<?php
require_once __DIR__ . '/verificar_admin.php';
require_once __DIR__ . '/../clases/Conexion.php';

// creacion de una instancia de la clase de conexion
$db = new Conexion();
$conn = $db->conectar();

// ---------- procedimiento: resumen_clientes ----------
// devuelve el total de clientes y cuantos son nuevos (ultimos 30 dias)
$stmt_Resumen = $conn->prepare("CALL resumen_clientes()");
$stmt_Resumen->execute();
$resumen = $stmt_Resumen->fetch(PDO::FETCH_ASSOC);
$stmt_Resumen->closeCursor();

// ---------- procedimiento: listar_clientes ----------
// devuelve todos los clientes con su total de reservas
$stmt_Listar = $conn->prepare("CALL listar_clientes()");
$stmt_Listar->execute();
$clientes = $stmt_Listar->fetchAll(PDO::FETCH_ASSOC);
$stmt_Listar->closeCursor();

// clientes que tienen al menos una reserva
$conReservas = 0;
foreach ($clientes as $c) {
    if ((int)$c['total_reservas'] > 0) {
        $conReservas++;
    }
}

// ---------- detalle de un cliente (boton "Ver") ----------
$detalle = null;
$reservasCliente = [];
$idVer = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($idVer) {
    // procedimiento: consultar_cliente
    $stmt_Consultar = $conn->prepare("CALL consultar_cliente(:id)");
    $stmt_Consultar->bindParam(':id', $idVer, PDO::PARAM_INT);
    $stmt_Consultar->execute();
    $detalle = $stmt_Consultar->fetch(PDO::FETCH_ASSOC);
    $stmt_Consultar->closeCursor();

    if ($detalle) {
        // procedimiento: reservas_de_cliente
        $stmt_Reservas = $conn->prepare("CALL reservas_de_cliente(:id)");
        $stmt_Reservas->bindParam(':id', $idVer, PDO::PARAM_INT);
        $stmt_Reservas->execute();
        $reservasCliente = $stmt_Reservas->fetchAll(PDO::FETCH_ASSOC);
        $stmt_Reservas->closeCursor();
    }
}

// funcion corta para escapar texto y evitar codigo malicioso en la pagina
function e($texto)
{
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clientes | MAREA Admin</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'DM Sans', sans-serif; background: #f8f6f1; }
        h1, h2, h3 { font-family: 'Playfair Display', serif; }
    </style>
</head>

<body class="min-h-screen text-[#263b49]">

<div class="min-h-screen md:flex">

    <?php require __DIR__ . '/menu.php'; ?>

    <!-- CONTENIDO -->
    <main class="flex-1 min-w-0">

        <!-- ENCABEZADO -->
        <header class="bg-white border-b border-[#e8e3d9] px-6 md:px-10 py-5 flex justify-between items-center">
            <div>
                <p class="text-xs uppercase tracking-widest text-[#b38b4b]">Administración</p>
                <h2 class="text-xl font-semibold mt-1">Clientes</h2>
            </div>

            <div class="text-right">
                <p class="text-sm font-semibold">Administrador</p>
                <p class="text-xs text-gray-400">Panel MAREA</p>
            </div>
        </header>

        <div class="p-6 md:p-10">

            <!-- TÍTULO -->
            <div class="mb-8">
                <h1 class="text-3xl md:text-4xl text-[#173044]">
                    Gestión de clientes
                </h1>
                <p class="text-gray-500 mt-2 text-sm">
                    Consulta la información de los huéspedes registrados en MAREA.
                </p>
            </div>

            <!-- ESTADÍSTICAS -->
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5 mb-8">

                <div class="bg-white rounded-xl p-6 border border-[#e8e3d9]">
                    <p class="text-sm text-gray-500">Total de clientes</p>
                    <h3 class="text-3xl text-[#173044] mt-3"><?= (int)$resumen['total'] ?></h3>
                    <p class="text-xs text-gray-400 mt-2">Usuarios registrados</p>
                </div>

                <div class="bg-white rounded-xl p-6 border border-[#e8e3d9]">
                    <p class="text-sm text-gray-500">Clientes con reservas</p>
                    <h3 class="text-3xl text-green-700 mt-3"><?= $conReservas ?></h3>
                    <p class="text-xs text-gray-400 mt-2">Han reservado al menos una vez</p>
                </div>

                <div class="bg-white rounded-xl p-6 border border-[#e8e3d9]">
                    <p class="text-sm text-gray-500">Nuevos clientes</p>
                    <h3 class="text-3xl text-[#b38b4b] mt-3"><?= (int)$resumen['nuevos'] ?></h3>
                    <p class="text-xs text-gray-400 mt-2">Registrados en los últimos 30 días</p>
                </div>

            </div>

            <?php if ($idVer): ?>
            <!-- DETALLE DEL CLIENTE -->
            <section class="bg-white rounded-xl border border-[#e8e3d9] overflow-hidden mb-8">

                <div class="p-6 border-b border-[#eee9df] flex justify-between items-center">
                    <h2 class="text-xl text-[#173044]">Detalle del cliente</h2>
                    <a href="clientes.php" class="text-sm text-[#b38b4b] font-semibold">Cerrar</a>
                </div>

                <?php if ($detalle): ?>
                <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <p><span class="text-gray-400">Nombre:</span> <span class="font-semibold"><?= e($detalle['name']) ?></span></p>
                    <p><span class="text-gray-400">Correo:</span> <?= e($detalle['email']) ?></p>
                    <p><span class="text-gray-400">Teléfono:</span> <?= e($detalle['telefono'] ?: 'Sin teléfono') ?></p>
                    <p><span class="text-gray-400">Registrado:</span> <?= e(date('d/m/Y', strtotime($detalle['created_at']))) ?></p>
                    <p><span class="text-gray-400">Total de reservas:</span> <?= (int)$detalle['total_reservas'] ?></p>
                </div>

                <div class="overflow-x-auto border-t border-[#eee9df]">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#f8f6f1] text-gray-500 uppercase text-xs tracking-wider">
                            <tr>
                                <th class="px-6 py-4">Habitación</th>
                                <th class="px-6 py-4">Tipo</th>
                                <th class="px-6 py-4">Entrada</th>
                                <th class="px-6 py-4">Salida</th>
                                <th class="px-6 py-4">Total</th>
                                <th class="px-6 py-4">Estado</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#eee9df]">
                            <?php foreach ($reservasCliente as $r): ?>
                            <tr>
                                <td class="px-6 py-4"><?= e($r['habitacion']) ?></td>
                                <td class="px-6 py-4"><?= e($r['tipo']) ?></td>
                                <td class="px-6 py-4"><?= e($r['fecha_entrada']) ?></td>
                                <td class="px-6 py-4"><?= e($r['fecha_salida']) ?></td>
                                <td class="px-6 py-4">$<?= e(number_format((float)$r['total'], 2)) ?></td>
                                <td class="px-6 py-4"><?= e($r['estado']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if (!$reservasCliente): ?>
                        <p class="p-8 text-center text-sm text-gray-400">Este cliente aún no tiene reservas.</p>
                    <?php endif; ?>
                </div>
                <?php else: ?>
                    <p class="p-8 text-center text-sm text-gray-400">No se encontró el cliente.</p>
                <?php endif; ?>

            </section>
            <?php endif; ?>

            <!-- TABLA -->
            <section class="bg-white rounded-xl border border-[#e8e3d9] overflow-hidden">

                <div class="p-6 border-b border-[#eee9df]">
                    <h2 class="text-xl text-[#173044]">Directorio de clientes</h2>
                    <p class="text-sm text-gray-400 mt-1">
                        Información general de los huéspedes registrados.
                    </p>
                </div>

                <!-- BUSCADOR -->
                <div class="p-5 flex flex-col sm:flex-row gap-3 justify-between">

                    <input
                        type="text"
                        id="buscarCliente"
                        placeholder="Buscar cliente por nombre o correo..."
                        class="border border-[#e8e3d9] rounded-lg px-4 py-2.5 text-sm w-full sm:max-w-md focus:outline-none focus:border-[#b38b4b]"
                    >

                    <select
                        id="filtroEstado"
                        class="border border-[#e8e3d9] rounded-lg px-4 py-2.5 text-sm text-gray-600 focus:outline-none"
                    >
                        <option value="todos">Todos los clientes</option>
                        <option value="con">Con reservas</option>
                        <option value="sin">Sin reservas</option>
                    </select>

                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">

                        <thead class="bg-[#f8f6f1] text-gray-500 uppercase text-xs tracking-wider">
                            <tr>
                                <th class="px-6 py-4">Cliente</th>
                                <th class="px-6 py-4">Correo electrónico</th>
                                <th class="px-6 py-4">Teléfono</th>
                                <th class="px-6 py-4">Reservas</th>
                                <th class="px-6 py-4">Registro</th>
                                <th class="px-6 py-4">Acciones</th>
                            </tr>
                        </thead>

                        <tbody id="tablaClientes" class="divide-y divide-[#eee9df]">

                            <?php foreach ($clientes as $c): ?>
                            <?php $tiene = (int)$c['total_reservas'] > 0; ?>
                            <tr class="fila-cliente hover:bg-[#faf9f6]" data-estado="<?= $tiene ? 'con' : 'sin' ?>">
                                <td class="px-6 py-5 font-semibold"><?= e($c['name']) ?></td>
                                <td class="px-6 py-5"><?= e($c['email']) ?></td>
                                <td class="px-6 py-5 whitespace-nowrap"><?= e($c['telefono'] ?: '—') ?></td>
                                <td class="px-6 py-5">
                                    <?php if ($tiene): ?>
                                        <span class="bg-green-100 text-green-700 px-3 py-1 rounded-full text-xs"><?= (int)$c['total_reservas'] ?></span>
                                    <?php else: ?>
                                        <span class="bg-gray-100 text-gray-500 px-3 py-1 rounded-full text-xs">0</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-5 whitespace-nowrap"><?= e(date('d/m/Y', strtotime($c['created_at']))) ?></td>
                                <td class="px-6 py-5">
                                    <a href="clientes.php?id=<?= (int)$c['id'] ?>" class="text-[#b38b4b] font-semibold">Ver</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>

                        </tbody>
                    </table>

                    <p id="sinResultados" class="<?= $clientes ? 'hidden ' : '' ?>p-8 text-center text-sm text-gray-400">
                        No se encontraron clientes.
                    </p>
                </div>

                <div class="p-5 border-t border-[#eee9df] flex justify-between items-center text-xs text-gray-400">
                    <span id="contadorClientes">Mostrando <?= count($clientes) ?> de <?= count($clientes) ?> clientes</span>
                </div>

            </section>

        </div>
    </main>
</div>

<script>
    const buscador = document.getElementById('buscarCliente');
    const filtroEstado = document.getElementById('filtroEstado');
    const filas = document.querySelectorAll('.fila-cliente');
    const sinResultados = document.getElementById('sinResultados');
    const contador = document.getElementById('contadorClientes');

    function filtrarClientes() {
        const busqueda = buscador.value.toLowerCase().trim();
        const estadoSeleccionado = filtroEstado.value;

        let visibles = 0;

        filas.forEach(fila => {
            const nombre = fila.cells[0].textContent.toLowerCase();
            const correo = fila.cells[1].textContent.toLowerCase();
            const estado = fila.dataset.estado;

            const coincideTexto =
                nombre.includes(busqueda) || correo.includes(busqueda);

            const coincideEstado =
                estadoSeleccionado === 'todos' || estado === estadoSeleccionado;

            const mostrar = coincideTexto && coincideEstado;

            fila.style.display = mostrar ? '' : 'none';

            if (mostrar) visibles++;
        });

        sinResultados.classList.toggle('hidden', visibles !== 0);
        contador.textContent = `Mostrando ${visibles} de ${filas.length} clientes`;
    }

    buscador.addEventListener('input', filtrarClientes);
    filtroEstado.addEventListener('change', filtrarClientes);
</script>

</body>
</html>