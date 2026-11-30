
<?php
require_once __DIR__ . '/verificar_admin.php';
require_once __DIR__ . '/../clases/Conexion.php';

function escapar($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

try {
    $conexion = (new Conexion())->conectar();

    // Obtener habitaciones y sus tipos
    $consulta = $conexion->query("
        SELECT
            h.id,
            h.numero,
            h.capacidad,
            h.precio,
            h.descripcion,
            h.estado,
            t.nombre AS tipo
        FROM habitaciones h
        INNER JOIN tipos_habitacion t
            ON h.tipo_habitacion_id = t.id
        ORDER BY h.numero ASC
    ");

    $habitaciones = $consulta->fetchAll();

    // Calcular estadísticas
    $total = count($habitaciones);
    $disponibles = 0;
    $ocupadas = 0;
    $mantenimiento = 0;

    foreach ($habitaciones as $habitacion) {
        switch (strtolower($habitacion['estado'])) {
            case 'disponible':
                $disponibles++;
                break;

            case 'ocupada':
                $ocupadas++;
                break;

            case 'mantenimiento':
                $mantenimiento++;
                break;
        }
    }

    $error = null;

} catch (Throwable $e) {
    error_log($e->getMessage());
    $habitaciones = [];
    $total = $disponibles = $ocupadas = $mantenimiento = 0;
    $error = 'No fue posible cargar las habitaciones.';
}

function mostrarEstado($estado)
{
    $estado = strtolower($estado);

    $estilos = [
        'disponible' => 'bg-green-100 text-green-700',
        'ocupada' => 'bg-red-100 text-red-700',
        'mantenimiento' => 'bg-yellow-100 text-yellow-700'
    ];

    $clase = $estilos[$estado] ?? 'bg-gray-100 text-gray-700';

    return '<span class="' . $clase . ' px-3 py-1 rounded-full text-xs">'
        . escapar(ucfirst($estado)) .
        '</span>';
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Habitaciones | MAREA Admin</title>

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

<div class="min-h-screen md:flex">

    <?php require __DIR__ . '/menu.php'; ?>

    <main class="flex-1 min-w-0">

        <header class="bg-white border-b border-[#e8e3d9] px-6 md:px-10 py-5 flex justify-between items-center">
            <div>
                <p class="text-xs uppercase tracking-widest text-[#b38b4b]">
                    Administración
                </p>
                <h2 class="text-xl font-semibold mt-1">Habitaciones</h2>
            </div>

            <div class="text-right">
                <p class="text-sm font-semibold">Administrador</p>
                <p class="text-xs text-gray-400">Panel MAREA</p>
            </div>
        </header>

        <div class="p-6 md:p-10">

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
                <div>
                    <h1 class="text-3xl md:text-4xl text-[#173044]">
                        Gestión de habitaciones
                    </h1>
                    <p class="text-gray-500 mt-2 text-sm">
                        Consulta y administra las habitaciones del hotel.
                    </p>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-100 text-red-700 p-4 rounded-lg mb-6">
                    <?= escapar($error) ?>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-8">

                <div class="bg-white rounded-xl p-6 border border-[#e8e3d9]">
                    <p class="text-sm text-gray-500">Total de habitaciones</p>
                    <h3 class="text-3xl text-[#173044] mt-3"><?= $total ?></h3>
                    <p class="text-xs text-gray-400 mt-2">Habitaciones registradas</p>
                </div>

                <div class="bg-white rounded-xl p-6 border border-[#e8e3d9]">
                    <p class="text-sm text-gray-500">Disponibles</p>
                    <h3 class="text-3xl text-green-700 mt-3"><?= $disponibles ?></h3>
                    <p class="text-xs text-gray-400 mt-2">Listas para reservar</p>
                </div>

                <div class="bg-white rounded-xl p-6 border border-[#e8e3d9]">
                    <p class="text-sm text-gray-500">Ocupadas</p>
                    <h3 class="text-3xl text-[#b38b4b] mt-3"><?= $ocupadas ?></h3>
                    <p class="text-xs text-gray-400 mt-2">Actualmente en uso</p>
                </div>

                <div class="bg-white rounded-xl p-6 border border-[#e8e3d9]">
                    <p class="text-sm text-gray-500">Mantenimiento</p>
                    <h3 class="text-3xl text-red-700 mt-3"><?= $mantenimiento ?></h3>
                    <p class="text-xs text-gray-400 mt-2">Fuera de servicio</p>
                </div>

            </div>

            <section class="bg-white rounded-xl border border-[#e8e3d9] overflow-hidden">

                <div class="p-6 border-b border-[#eee9df]">
                    <h2 class="text-xl text-[#173044]">Listado de habitaciones</h2>
                    <p class="text-sm text-gray-400 mt-1">
                        Información obtenida de la base de datos.
                    </p>
                </div>

                <div class="p-5 flex flex-col sm:flex-row gap-3 justify-between">

                    <input
                        type="text"
                        id="buscarHabitacion"
                        placeholder="Buscar habitación..."
                        class="border border-[#e8e3d9] rounded-lg px-4 py-2.5 text-sm w-full sm:max-w-xs focus:outline-none focus:border-[#b38b4b]"
                    >

                    <select
                        id="filtroEstado"
                        class="border border-[#e8e3d9] rounded-lg px-4 py-2.5 text-sm text-gray-600"
                    >
                        <option value="todos">Todos los estados</option>
                        <option value="disponible">Disponible</option>
                        <option value="ocupada">Ocupada</option>
                        <option value="mantenimiento">Mantenimiento</option>
                    </select>

                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">

                        <thead class="bg-[#f8f6f1] text-gray-500 uppercase text-xs tracking-wider">
                            <tr>
                                <th class="px-6 py-4">Habitación</th>
                                <th class="px-6 py-4">Tipo</th>
                                <th class="px-6 py-4">Capacidad</th>
                                <th class="px-6 py-4">Precio por noche</th>
                                <th class="px-6 py-4">Estado</th>
                            </tr>
                        </thead>

                        <tbody id="tablaHabitaciones" class="divide-y divide-[#eee9df]">

                            <?php foreach ($habitaciones as $habitacion): ?>
                                <tr class="fila-habitacion hover:bg-[#faf9f6]"
                                    data-estado="<?= escapar(strtolower($habitacion['estado'])) ?>">

                                    <td class="px-6 py-5 font-semibold">
                                        <?= escapar($habitacion['numero']) ?>
                                    </td>

                                    <td class="px-6 py-5">
                                        <?= escapar($habitacion['tipo']) ?>
                                    </td>

                                    <td class="px-6 py-5">
                                        <?= (int) $habitacion['capacidad'] ?> personas
                                    </td>

                                    <td class="px-6 py-5">
                                        $<?= number_format((float) $habitacion['precio'], 2) ?>
                                    </td>

                                    <td class="px-6 py-5">
                                        <?= mostrarEstado($habitacion['estado']) ?>
                                    </td>

                                </tr>
                            <?php endforeach; ?>

                        </tbody>
                    </table>

                    <p id="sinResultados"
                       class="<?= count($habitaciones) > 0 ? 'hidden' : '' ?> p-8 text-center text-sm text-gray-400">
                        No hay habitaciones registradas.
                    </p>
                </div>

                <div class="p-5 border-t border-[#eee9df] text-xs text-gray-400">
                    <span id="contadorHabitaciones">
                        Mostrando <?= $total ?> habitaciones
                    </span>
                </div>

            </section>

        </div>
    </main>
</div>

<script>
    const buscador = document.getElementById('buscarHabitacion');
    const filtroEstado = document.getElementById('filtroEstado');
    const filas = document.querySelectorAll('.fila-habitacion');
    const sinResultados = document.getElementById('sinResultados');
    const contador = document.getElementById('contadorHabitaciones');

    function filtrarHabitaciones() {
        const busqueda = buscador.value.toLowerCase().trim();
        const estadoSeleccionado = filtroEstado.value;

        let visibles = 0;

        filas.forEach(fila => {
            const contenido = fila.textContent.toLowerCase();
            const estado = fila.dataset.estado;

            const coincideTexto = contenido.includes(busqueda);
            const coincideEstado =
                estadoSeleccionado === 'todos' ||
                estado === estadoSeleccionado;

            const mostrar = coincideTexto && coincideEstado;

            fila.style.display = mostrar ? '' : 'none';

            if (mostrar) visibles++;
        });

        sinResultados.classList.toggle('hidden', visibles !== 0);

        contador.textContent =
            `Mostrando ${visibles} de ${filas.length} habitaciones`;
    }

    buscador.addEventListener('input', filtrarHabitaciones);
    filtroEstado.addEventListener('change', filtrarHabitaciones);
</script>

</body>
</html>
