
<?php
require_once __DIR__ . '/verificar_admin.php';
require_once __DIR__ . '/../clases/Conexion.php';

function escapar($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

$conexion = null;
$tipos = [];
$tipoEditar = null;
$error = null;

$mensaje = $_SESSION['mensaje_tipos'] ?? '';
unset($_SESSION['mensaje_tipos']);

// Procesar formularios
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {
        $conexion = (new Conexion())->conectar();

        $accion = $_POST['accion'] ?? '';

        if ($accion === 'registrar') {

            $nombre = trim($_POST['nombre'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');

            if ($nombre === '') {
                throw new Exception('El nombre del tipo de habitación es obligatorio.');
            }

            $consulta = $conexion->prepare(
                "CALL sp_registrar_tipo_habitacion(?, ?)"
            );

            $consulta->execute([
                $nombre,
                $descripcion !== '' ? $descripcion : null
            ]);

            $consulta->closeCursor();

            $_SESSION['mensaje_tipos'] = 'Tipo de habitación registrado correctamente.';

        } elseif ($accion === 'actualizar') {

            $id = (int) ($_POST['id'] ?? 0);
            $nombre = trim($_POST['nombre'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');

            if ($id <= 0 || $nombre === '') {
                throw new Exception('Verifica los datos del formulario.');
            }

            $consulta = $conexion->prepare(
                "CALL sp_actualizar_tipo_habitacion(?, ?, ?)"
            );

            $consulta->execute([
                $id,
                $nombre,
                $descripcion !== '' ? $descripcion : null
            ]);

            $consulta->closeCursor();

            $_SESSION['mensaje_tipos'] = 'Tipo de habitación actualizado correctamente.';

        } elseif ($accion === 'eliminar') {

            $id = (int) ($_POST['id'] ?? 0);

            if ($id <= 0) {
                throw new Exception('El tipo de habitación seleccionado no es válido.');
            }

            $consulta = $conexion->prepare(
                "CALL sp_eliminar_tipo_habitacion(?)"
            );

            $consulta->execute([$id]);
            $consulta->closeCursor();

            $_SESSION['mensaje_tipos'] = 'Tipo de habitación eliminado correctamente.';

        }

        header('Location: tipos_habitacion.php');
        exit();

    } catch (PDOException $e) {

        error_log('Error en tipos de habitación: ' . $e->getMessage());

        if ($e->getCode() === '45000') {
            $_SESSION['mensaje_tipos'] = 'No se puede eliminar este tipo porque tiene habitaciones asociadas.';
        } else {
            $_SESSION['mensaje_tipos'] = 'Ocurrió un error al procesar la operación.';
        }

        header('Location: tipos_habitacion.php');
        exit();

    } catch (Throwable $e) {

        error_log('Error en tipos de habitación: ' . $e->getMessage());

        $_SESSION['mensaje_tipos'] = $e->getMessage();

        header('Location: tipos_habitacion.php');
        exit();
    }
}

// Consultar un tipo para editar
try {

    $conexion = (new Conexion())->conectar();

    if (isset($_GET['editar'])) {

        $idEditar = (int) $_GET['editar'];

        if ($idEditar > 0) {

            $consulta = $conexion->prepare(
                "CALL sp_obtener_tipo_habitacion(?)"
            );

            $consulta->execute([$idEditar]);

            $tipoEditar = $consulta->fetch();

            $consulta->closeCursor();

            if (!$tipoEditar) {
                $error = 'No se encontró el tipo de habitación seleccionado.';
            }
        }
    }

    // Listar tipos de habitación
    $consulta = $conexion->query(
        "CALL sp_listar_tipos_habitacion()"
    );

    $tipos = $consulta->fetchAll();

    $consulta->closeCursor();

} catch (Throwable $e) {

    error_log('Error al consultar tipos de habitación: ' . $e->getMessage());

    $error = 'No fue posible cargar los tipos de habitación.';
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tipos de habitación | MAREA Admin</title>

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
                    Tipos de habitación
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
                    Gestión de tipos de habitación
                </h1>

                <p class="text-gray-500 mt-2 text-sm">
                    Registra y administra las categorías de habitaciones del hotel.
                </p>
            </div>

            <?php if ($mensaje): ?>
                <div class="bg-green-100 text-green-700 p-4 rounded-lg mb-6">
                    <?= escapar($mensaje) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-red-100 text-red-700 p-4 rounded-lg mb-6">
                    <?= escapar($error) ?>
                </div>
            <?php endif; ?>

            <!-- Formulario -->
            <section class="bg-white rounded-xl border border-[#e8e3d9] p-6 mb-8">

                <h2 class="text-xl text-[#173044] mb-5">
                    <?= $tipoEditar ? 'Editar tipo de habitación' : 'Registrar nuevo tipo' ?>
                </h2>

                <form method="POST" action="tipos_habitacion.php">

                    <input
                        type="hidden"
                        name="accion"
                        value="<?= $tipoEditar ? 'actualizar' : 'registrar' ?>"
                    >

                    <?php if ($tipoEditar): ?>
                        <input
                            type="hidden"
                            name="id"
                            value="<?= (int) $tipoEditar['id'] ?>"
                        >
                    <?php endif; ?>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                        <div>
                            <label class="block text-sm font-semibold mb-2">
                                Nombre del tipo
                            </label>

                            <input
                                type="text"
                                name="nombre"
                                maxlength="100"
                                required
                                value="<?= escapar($tipoEditar['nombre'] ?? '') ?>"
                                placeholder="Ej. Suite, Doble, Sencilla..."
                                class="w-full border border-[#e8e3d9] rounded-lg px-4 py-3 text-sm focus:outline-none focus:border-[#b38b4b]"
                            >
                        </div>

                        <div>
                            <label class="block text-sm font-semibold mb-2">
                                Descripción
                            </label>

                            <textarea
                                name="descripcion"
                                rows="3"
                                placeholder="Describe las características del tipo de habitación..."
                                class="w-full border border-[#e8e3d9] rounded-lg px-4 py-3 text-sm focus:outline-none focus:border-[#b38b4b]"
                            ><?= escapar($tipoEditar['descripcion'] ?? '') ?></textarea>
                        </div>

                    </div>

                    <div class="flex flex-wrap gap-3 mt-6">

                        <button
                            type="submit"
                            class="bg-[#173044] text-white px-6 py-3 rounded-lg text-sm font-semibold hover:bg-[#24465e] transition"
                        >
                            <?= $tipoEditar ? 'Guardar cambios' : 'Registrar tipo' ?>
                        </button>

                        <?php if ($tipoEditar): ?>
                            <a
                                href="tipos_habitacion.php"
                                class="border border-[#e8e3d9] px-6 py-3 rounded-lg text-sm font-semibold hover:bg-gray-50"
                            >
                                Cancelar
                            </a>
                        <?php endif; ?>

                    </div>

                </form>

            </section>

            <!-- Estadísticas -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 mb-8">

                <div class="bg-white rounded-xl p-6 border border-[#e8e3d9]">
                    <p class="text-sm text-gray-500">
                        Total de tipos registrados
                    </p>

                    <h3 class="text-3xl text-[#173044] mt-3">
                        <?= count($tipos) ?>
                    </h3>

                    <p class="text-xs text-gray-400 mt-2">
                        Categorías disponibles en el sistema
                    </p>
                </div>

                <div class="bg-white rounded-xl p-6 border border-[#e8e3d9]">
                    <p class="text-sm text-gray-500">
                        Administración
                    </p>

                    <h3 class="text-xl text-[#b38b4b] mt-3">
                        Tipos de habitación
                    </h3>

                    <p class="text-xs text-gray-400 mt-2">
                        Gestión de categorías del hotel
                    </p>
                </div>

            </div>

            <!-- Tabla -->
            <section class="bg-white rounded-xl border border-[#e8e3d9] overflow-hidden">

                <div class="p-6 border-b border-[#eee9df]">

                    <h2 class="text-xl text-[#173044]">
                        Listado de tipos de habitación
                    </h2>

                    <p class="text-sm text-gray-400 mt-1">
                        Información obtenida de la base de datos.
                    </p>

                </div>

                <div class="p-5">

                    <input
                        type="text"
                        id="buscarTipo"
                        placeholder="Buscar tipo de habitación..."
                        class="border border-[#e8e3d9] rounded-lg px-4 py-2.5 text-sm w-full sm:max-w-xs focus:outline-none focus:border-[#b38b4b]"
                    >

                </div>

                <div class="overflow-x-auto">

                    <table class="w-full text-sm text-left">

                        <thead class="bg-[#f8f6f1] text-gray-500 uppercase text-xs tracking-wider">

                            <tr>
                                <th class="px-6 py-4">ID</th>
                                <th class="px-6 py-4">Nombre</th>
                                <th class="px-6 py-4">Descripción</th>
                                <th class="px-6 py-4">Acciones</th>
                            </tr>

                        </thead>

                        <tbody id="tablaTipos" class="divide-y divide-[#eee9df]">

                            <?php foreach ($tipos as $tipo): ?>

                                <tr class="fila-tipo hover:bg-[#faf9f6]">

                                    <td class="px-6 py-5 text-gray-500">
                                        <?= (int) $tipo['id'] ?>
                                    </td>

                                    <td class="px-6 py-5 font-semibold">
                                        <?= escapar($tipo['nombre']) ?>
                                    </td>

                                    <td class="px-6 py-5 text-gray-500">
                                        <?= escapar($tipo['descripcion'] ?? 'Sin descripción') ?>
                                    </td>

                                    <td class="px-6 py-5">

                                        <div class="flex flex-wrap gap-3">

                                            <a
                                                href="tipos_habitacion.php?editar=<?= (int) $tipo['id'] ?>"
                                                class="text-[#b38b4b] font-semibold hover:underline"
                                            >
                                                Editar
                                            </a>

                                            <form
                                                method="POST"
                                                action="tipos_habitacion.php"
                                                onsubmit="return confirm('¿Estás seguro de eliminar este tipo de habitación?');"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="accion"
                                                    value="eliminar"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?= (int) $tipo['id'] ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="text-red-600 font-semibold hover:underline"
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
                        class="<?= count($tipos) > 0 ? 'hidden' : '' ?> p-8 text-center text-sm text-gray-400"
                    >
                        No hay tipos de habitación registrados.
                    </p>

                </div>

                <div class="p-5 border-t border-[#eee9df] text-xs text-gray-400">

                    <span id="contadorTipos">
                        Mostrando <?= count($tipos) ?> tipos de habitación
                    </span>

                </div>

            </section>

        </div>

    </main>

</div>

<script>

    const buscador = document.getElementById('buscarTipo');
    const filas = document.querySelectorAll('.fila-tipo');
    const sinResultados = document.getElementById('sinResultados');
    const contador = document.getElementById('contadorTipos');

    function filtrarTipos() {

        const busqueda = buscador.value.toLowerCase().trim();

        let visibles = 0;

        filas.forEach(fila => {

            const contenido = fila.textContent.toLowerCase();

            const mostrar = contenido.includes(busqueda);

            fila.style.display = mostrar ? '' : 'none';

            if (mostrar) {
                visibles++;
            }

        });

        sinResultados.classList.toggle('hidden', visibles !== 0);

        contador.textContent =
            `Mostrando ${visibles} de ${filas.length} tipos de habitación`;

    }

    buscador.addEventListener('input', filtrarTipos);

</script>

</body>
</html>
