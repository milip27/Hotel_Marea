
<?php
require_once __DIR__ . '/verificar_admin.php';
require_once __DIR__ . '/../clases/Conexion.php';

function escapar($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

$mensaje = $_SESSION['mensaje_habitaciones'] ?? '';
$tipoMensaje = $_SESSION['tipo_mensaje_habitaciones'] ?? 'success';

unset($_SESSION['mensaje_habitaciones'], $_SESSION['tipo_mensaje_habitaciones']);

$error = null;
$habitaciones = [];
$tipos = [];
$estadisticas = [
    'total' => 0,
    'disponibles' => 0,
    'ocupadas' => 0,
    'mantenimiento' => 0
];

$habitacionEditar = null;

try {
    $conexion = (new Conexion())->conectar();

    // PROCESAR FORMULARIOS
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $accion = $_POST['accion'] ?? '';

        try {
            if ($accion === 'registrar' || $accion === 'actualizar') {

                $tipoId = (int) ($_POST['tipo_habitacion_id'] ?? 0);
                $numero = trim($_POST['numero'] ?? '');
                $capacidad = (int) ($_POST['capacidad'] ?? 0);
                $precio = (float) ($_POST['precio'] ?? 0);
                $descripcion = trim($_POST['descripcion'] ?? '');
                $estado = $_POST['estado'] ?? 'disponible';

                $estadosPermitidos = [
                    'disponible',
                    'ocupada',
                    'mantenimiento'
                ];

                if (
                    $tipoId <= 0 ||
                    $numero === '' ||
                    strlen($numero) > 20 ||
                    $capacidad <= 0 ||
                    $precio <= 0 ||
                    !in_array($estado, $estadosPermitidos, true)
                ) {
                    throw new Exception('Verifica los datos. Todos los campos obligatorios deben ser válidos.');
                }

                $descripcion = $descripcion !== '' ? $descripcion : null;

                if ($accion === 'registrar') {

                    $stmt = $conexion->prepare(
                        "CALL sp_registrar_habitacion(?, ?, ?, ?, ?, ?)"
                    );

                    $stmt->execute([
                        $tipoId,
                        $numero,
                        $capacidad,
                        $precio,
                        $descripcion,
                        $estado
                    ]);

                    $stmt->closeCursor();

                    $_SESSION['mensaje_habitaciones'] =
                        'La habitación se registró correctamente.';

                } else {

                    $id = (int) ($_POST['id'] ?? 0);

                    if ($id <= 0) {
                        throw new Exception('La habitación seleccionada no es válida.');
                    }

                    $stmt = $conexion->prepare(
                        "CALL sp_actualizar_habitacion(?, ?, ?, ?, ?, ?, ?)"
                    );

                    $stmt->execute([
                        $id,
                        $tipoId,
                        $numero,
                        $capacidad,
                        $precio,
                        $descripcion,
                        $estado
                    ]);

                    $stmt->closeCursor();

                    $_SESSION['mensaje_habitaciones'] =
                        'La habitación se actualizó correctamente.';
                }

                $_SESSION['tipo_mensaje_habitaciones'] = 'success';

            } elseif ($accion === 'eliminar') {

                $id = (int) ($_POST['id'] ?? 0);

                if ($id <= 0) {
                    throw new Exception('La habitación seleccionada no es válida.');
                }

                $stmt = $conexion->prepare(
                    "CALL sp_eliminar_habitacion(?)"
                );

                $stmt->execute([$id]);
                $stmt->closeCursor();

                $_SESSION['mensaje_habitaciones'] =
                    'La habitación se eliminó correctamente.';

                $_SESSION['tipo_mensaje_habitaciones'] = 'success';

            } else {
                throw new Exception('La acción solicitada no es válida.');
            }

        } catch (PDOException $e) {

            error_log($e->getMessage());

            if ($e->getCode() === '45000') {
                $_SESSION['mensaje_habitaciones'] =
                    'No se puede eliminar esta habitación porque tiene reservas asociadas.';
            } elseif ($e->getCode() === '23000') {
                $_SESSION['mensaje_habitaciones'] =
                    'El número de habitación ya está registrado o existe un dato relacionado inválido.';
            } else {
                $_SESSION['mensaje_habitaciones'] =
                    'Ocurrió un error al guardar los cambios.';
            }

            $_SESSION['tipo_mensaje_habitaciones'] = 'error';

        } catch (Throwable $e) {

            error_log($e->getMessage());

            $_SESSION['mensaje_habitaciones'] = $e->getMessage();
            $_SESSION['tipo_mensaje_habitaciones'] = 'error';
        }

        header('Location: habitaciones.php');
        exit();
    }

    // OBTENER TIPOS DE HABITACIÓN
    $consultaTipos = $conexion->query(
        "CALL sp_listar_tipos_habitacion()"
    );

    $tipos = $consultaTipos->fetchAll();
    $consultaTipos->closeCursor();

    // OBTENER HABITACIÓN PARA EDITAR
    if (isset($_GET['editar'])) {

        $idEditar = (int) $_GET['editar'];

        if ($idEditar > 0) {
            $stmt = $conexion->prepare(
                "CALL sp_obtener_habitacion(?)"
            );

            $stmt->execute([$idEditar]);
            $habitacionEditar = $stmt->fetch();
            $stmt->closeCursor();
        }

        if (!$habitacionEditar) {
            $_SESSION['mensaje_habitaciones'] =
                'No se encontró la habitación seleccionada.';

            $_SESSION['tipo_mensaje_habitaciones'] = 'error';

            header('Location: habitaciones.php');
            exit();
        }
    }

    // LISTAR HABITACIONES
    $consulta = $conexion->query(
        "CALL sp_listar_habitaciones()"
    );

    $habitaciones = $consulta->fetchAll();
    $consulta->closeCursor();

    // OBTENER ESTADÍSTICAS
    $consultaEstadisticas = $conexion->query(
        "CALL sp_estadisticas_habitaciones()"
    );

    $resultadoEstadisticas = $consultaEstadisticas->fetch();
    $consultaEstadisticas->closeCursor();

    if ($resultadoEstadisticas) {
        $estadisticas = $resultadoEstadisticas;
    }

} catch (Throwable $e) {

    error_log($e->getMessage());
    $error = 'No fue posible cargar la información de las habitaciones.';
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

                <h2 class="text-xl font-semibold mt-1">
                    Habitaciones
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
                    Gestión de habitaciones
                </h1>

                <p class="text-gray-500 mt-2 text-sm">
                    Consulta y administra las habitaciones del hotel.
                </p>
            </div>

            <?php if ($mensaje): ?>
                <div class="<?= $tipoMensaje === 'success'
                    ? 'bg-green-100 text-green-700'
                    : 'bg-red-100 text-red-700' ?> p-4 rounded-lg mb-6">

                    <?= escapar($mensaje) ?>

                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-red-100 text-red-700 p-4 rounded-lg mb-6">
                    <?= escapar($error) ?>
                </div>
            <?php endif; ?>

            <!-- ESTADÍSTICAS -->

            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-8">

                <div class="bg-white rounded-xl p-6 border border-[#e8e3d9]">
                    <p class="text-sm text-gray-500">Total de habitaciones</p>

                    <h3 class="text-3xl text-[#173044] mt-3">
                        <?= (int) $estadisticas['total'] ?>
                    </h3>

                    <p class="text-xs text-gray-400 mt-2">
                        Habitaciones registradas
                    </p>
                </div>

                <div class="bg-white rounded-xl p-6 border border-[#e8e3d9]">
                    <p class="text-sm text-gray-500">Disponibles</p>

                    <h3 class="text-3xl text-green-700 mt-3">
                        <?= (int) $estadisticas['disponibles'] ?>
                    </h3>

                    <p class="text-xs text-gray-400 mt-2">
                        Listas para reservar
                    </p>
                </div>

                <div class="bg-white rounded-xl p-6 border border-[#e8e3d9]">
                    <p class="text-sm text-gray-500">Ocupadas</p>

                    <h3 class="text-3xl text-[#b38b4b] mt-3">
                        <?= (int) $estadisticas['ocupadas'] ?>
                    </h3>

                    <p class="text-xs text-gray-400 mt-2">
                        Actualmente en uso
                    </p>
                </div>

                <div class="bg-white rounded-xl p-6 border border-[#e8e3d9]">
                    <p class="text-sm text-gray-500">Mantenimiento</p>

                    <h3 class="text-3xl text-red-700 mt-3">
                        <?= (int) $estadisticas['mantenimiento'] ?>
                    </h3>

                    <p class="text-xs text-gray-400 mt-2">
                        Fuera de servicio
                    </p>
                </div>

            </div>

            <!-- FORMULARIO -->

            <section class="bg-white rounded-xl border border-[#e8e3d9] p-6 mb-8">

                <h2 class="text-xl text-[#173044] mb-5">
                    <?= $habitacionEditar ? 'Editar habitación' : 'Registrar habitación' ?>
                </h2>

                <?php if (count($tipos) === 0): ?>

                    <p class="text-sm text-red-600">
                        Primero debes registrar al menos un tipo de habitación.
                    </p>

                <?php else: ?>

                    <form method="POST" action="habitaciones.php" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">

                        <input
                            type="hidden"
                            name="accion"
                            value="<?= $habitacionEditar ? 'actualizar' : 'registrar' ?>"
                        >

                        <?php if ($habitacionEditar): ?>
                            <input
                                type="hidden"
                                name="id"
                                value="<?= (int) $habitacionEditar['id'] ?>"
                            >
                        <?php endif; ?>

                        <div>
                            <label class="block text-sm font-medium mb-2">
                                Tipo de habitación
                            </label>

                            <select
                                name="tipo_habitacion_id"
                                required
                                class="w-full border border-[#e8e3d9] rounded-lg px-4 py-3 text-sm focus:outline-none focus:border-[#b38b4b]"
                            >
                                <option value="">Selecciona un tipo</option>

                                <?php foreach ($tipos as $tipo): ?>
                                    <option
                                        value="<?= (int) $tipo['id'] ?>"
                                        <?= $habitacionEditar && (int) $habitacionEditar['tipo_habitacion_id'] === (int) $tipo['id'] ? 'selected' : '' ?>
                                    >
                                        <?= escapar($tipo['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium mb-2">
                                Número de habitación
                            </label>

                            <input
                                type="text"
                                name="numero"
                                maxlength="20"
                                required
                                value="<?= escapar($habitacionEditar['numero'] ?? '') ?>"
                                placeholder="Ej. 101"
                                class="w-full border border-[#e8e3d9] rounded-lg px-4 py-3 text-sm focus:outline-none focus:border-[#b38b4b]"
                            >
                        </div>

                        <div>
                            <label class="block text-sm font-medium mb-2">
                                Capacidad de personas
                            </label>

                            <input
                                type="number"
                                name="capacidad"
                                min="1"
                                required
                                value="<?= escapar($habitacionEditar['capacidad'] ?? '') ?>"
                                placeholder="Ej. 2"
                                class="w-full border border-[#e8e3d9] rounded-lg px-4 py-3 text-sm focus:outline-none focus:border-[#b38b4b]"
                            >
                        </div>

                        <div>
                            <label class="block text-sm font-medium mb-2">
                                Precio por noche
                            </label>

                            <input
                                type="number"
                                name="precio"
                                min="0.01"
                                step="0.01"
                                required
                                value="<?= escapar($habitacionEditar['precio'] ?? '') ?>"
                                placeholder="Ej. 1500.00"
                                class="w-full border border-[#e8e3d9] rounded-lg px-4 py-3 text-sm focus:outline-none focus:border-[#b38b4b]"
                            >
                        </div>

                        <div>
                            <label class="block text-sm font-medium mb-2">
                                Estado
                            </label>

                            <select
                                name="estado"
                                required
                                class="w-full border border-[#e8e3d9] rounded-lg px-4 py-3 text-sm focus:outline-none focus:border-[#b38b4b]"
                            >
                                <?php
                                $estadoActual = $habitacionEditar['estado'] ?? 'disponible';
                                ?>

                                <option value="disponible" <?= $estadoActual === 'disponible' ? 'selected' : '' ?>>
                                    Disponible
                                </option>

                                <option value="ocupada" <?= $estadoActual === 'ocupada' ? 'selected' : '' ?>>
                                    Ocupada
                                </option>

                                <option value="mantenimiento" <?= $estadoActual === 'mantenimiento' ? 'selected' : '' ?>>
                                    Mantenimiento
                                </option>

                            </select>
                        </div>

                        <div class="md:col-span-2 xl:col-span-3">
                            <label class="block text-sm font-medium mb-2">
                                Descripción
                            </label>

                            <textarea
                                name="descripcion"
                                rows="3"
                                placeholder="Describe las características de la habitación..."
                                class="w-full border border-[#e8e3d9] rounded-lg px-4 py-3 text-sm focus:outline-none focus:border-[#b38b4b]"
                            ><?= escapar($habitacionEditar['descripcion'] ?? '') ?></textarea>
                        </div>

                        <div class="md:col-span-2 xl:col-span-3 flex flex-wrap gap-3">

                            <button
                                type="submit"
                                class="bg-[#173044] hover:bg-[#25485f] text-white px-6 py-3 rounded-lg text-sm font-medium transition"
                            >
                                <?= $habitacionEditar ? 'Guardar cambios' : 'Registrar habitación' ?>
                            </button>

                            <?php if ($habitacionEditar): ?>
                                <a
                                    href="habitaciones.php"
                                    class="border border-[#e8e3d9] hover:bg-gray-50 px-6 py-3 rounded-lg text-sm font-medium transition"
                                >
                                    Cancelar edición
                                </a>
                            <?php endif; ?>

                        </div>

                    </form>

                <?php endif; ?>

            </section>

            <!-- LISTADO -->

            <section class="bg-white rounded-xl border border-[#e8e3d9] overflow-hidden">

                <div class="p-6 border-b border-[#eee9df]">
                    <h2 class="text-xl text-[#173044]">
                        Listado de habitaciones
                    </h2>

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
                                <th class="px-6 py-4">Acciones</th>
                            </tr>

                        </thead>

                        <tbody id="tablaHabitaciones" class="divide-y divide-[#eee9df]">

                            <?php foreach ($habitaciones as $habitacion): ?>

                                <tr
                                    class="fila-habitacion hover:bg-[#faf9f6]"
                                    data-estado="<?= escapar(strtolower($habitacion['estado'])) ?>"
                                >

                                    <td class="px-6 py-5 font-semibold">
                                        <?= escapar($habitacion['numero']) ?>
                                    </td>

                                    <td class="px-6 py-5">
                                        <?= escapar($habitacion['tipo_habitacion']) ?>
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

                                    <td class="px-6 py-5">

                                        <div class="flex items-center gap-3">

                                            <a
                                                href="habitaciones.php?editar=<?= (int) $habitacion['id'] ?>"
                                                class="text-[#b38b4b] hover:underline font-medium"
                                            >
                                                Editar
                                            </a>

                                            <form
                                                method="POST"
                                                action="habitaciones.php"
                                                onsubmit="return confirm('¿Estás seguro de eliminar esta habitación?');"
                                            >

                                                <input type="hidden" name="accion" value="eliminar">

                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?= (int) $habitacion['id'] ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="text-red-600 hover:underline font-medium"
                                                >
                                                    Eliminar
                                                </button>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                    <p
                        id="sinResultados"
                        class="<?= count($habitaciones) > 0 ? 'hidden' : '' ?> p-8 text-center text-sm text-gray-400"
                    >
                        No hay habitaciones registradas.
                    </p>

                </div>

                <div class="p-5 border-t border-[#eee9df] text-xs text-gray-400">

                    <span id="contadorHabitaciones">
                        Mostrando <?= count($habitaciones) ?> habitaciones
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

            if (mostrar) {
                visibles++;
            }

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
