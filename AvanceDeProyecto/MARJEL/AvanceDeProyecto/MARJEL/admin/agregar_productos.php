
<?php
require_once "proteger.php";
require_once "../conexionBD/conexion.php";

$error = "";

// RUTA DE LA CARPETA DE FOTOGRAFIAS
$carpetaImagenes = __DIR__ . "/../img/";

// CONSULTAR CATEGORIAS
$consultaCategorias = $conexion->query(
    "SELECT id_categoria, nombre FROM categorias ORDER BY nombre"
);

// REGISTRAR PRODUCTO
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nombre = trim($_POST["nombre"] ?? "");
    $descripcion = trim($_POST["descripcion"] ?? "");
    $idCategoria = (int) ($_POST["id_categoria"] ?? 0);
    $precioNormal = (float) ($_POST["precio_normal"] ?? 0);

    // EL PRECIO DE OFERTA ES OPCIONAL
    $precioOferta = (
        isset($_POST["precio_oferta"]) &&
        $_POST["precio_oferta"] !== ""
    ) ? (float) $_POST["precio_oferta"] : 0;

    $tallas = $_POST["talla"] ?? [];
    $colores = $_POST["color"] ?? [];
    $existencias = $_POST["existencias"] ?? [];

    // VALIDAR DATOS
    if (
        $nombre == "" ||
        $idCategoria <= 0 ||
        $precioNormal <= 0 ||
        count($tallas) == 0
    ) {
        $error = "Completa los datos obligatorios.";

    } elseif (
        $precioOferta > 0 &&
        $precioOferta >= $precioNormal
    ) {
        $error = "El precio de oferta debe ser menor al normal.";

    } elseif (
        count($tallas) != count($colores) ||
        count($tallas) != count($existencias)
    ) {
        $error = "Revisa las tallas, colores y existencias.";

    } else {

        // VALIDAR FOTOGRAFIA
        if (
            !isset($_FILES["imagen"]) ||
            $_FILES["imagen"]["error"] != UPLOAD_ERR_OK
        ) {
            $error = "Selecciona una fotografía válida.";

        } else {

            $extension = strtolower(
                pathinfo($_FILES["imagen"]["name"], PATHINFO_EXTENSION)
            );

            $permitidas = ["jpg", "jpeg", "png", "webp"];

            if (!in_array($extension, $permitidas)) {
                $error = "Formato de imagen no permitido.";

            } elseif ($_FILES["imagen"]["size"] > 5 * 1024 * 1024) {
                $error = "La imagen no debe superar los 5 MB.";

            } elseif (!is_dir($carpetaImagenes)) {
                $error = "No existe la carpeta img.";

            } else {

                // GUARDAR FOTOGRAFIA EN IMG
                $nombreImagen = uniqid("prenda_") . "." . $extension;
                $rutaImagen = $carpetaImagenes . $nombreImagen;

                if (!move_uploaded_file(
                    $_FILES["imagen"]["tmp_name"],
                    $rutaImagen
                )) {
                    $error = "No se pudo guardar la fotografía.";

                } else {

                    // DEFINIR PRECIO ACTUAL Y ANTERIOR
                    $precio = $precioOferta > 0
                        ? $precioOferta
                        : $precioNormal;

                    $precioAnterior = $precioOferta > 0
                        ? $precioNormal
                        : null;

                    try {

                        // INICIAR TRANSACCION
                        $conexion->begin_transaction();

                        // INSERTAR PRODUCTO
                        $consulta = $conexion->prepare(
                            "INSERT INTO productos
                            (id_categoria, nombre, descripcion, precio,
                            precio_anterior, imagen, activo)
                            VALUES (?, ?, ?, ?, ?, ?, 1)"
                        );

                        $consulta->bind_param(
                            "issdds",
                            $idCategoria,
                            $nombre,
                            $descripcion,
                            $precio,
                            $precioAnterior,
                            $nombreImagen
                        );

                        $consulta->execute();

                        $idProducto = $conexion->insert_id;

                        // PREPARAR INSERCION DE VARIANTES
                        $consultaVariantes = $conexion->prepare(
                            "INSERT INTO producto_variantes
                            (id_producto, talla, color, existencias)
                            VALUES (?, ?, ?, ?)"
                        );

                        // INSERTAR TALLAS, COLORES Y EXISTENCIAS
                        for ($i = 0; $i < count($tallas); $i++) {

                            $talla = trim($tallas[$i]);
                            $color = trim($colores[$i]);
                            $cantidad = (int) $existencias[$i];

                            if (
                                $talla == "" ||
                                $color == "" ||
                                $cantidad < 0
                            ) {
                                throw new Exception(
                                    "Revisa los datos de las variantes."
                                );
                            }

                            $consultaVariantes->bind_param(
                                "issi",
                                $idProducto,
                                $talla,
                                $color,
                                $cantidad
                            );

                            $consultaVariantes->execute();
                        }

                        // CONFIRMAR REGISTRO
                        $conexion->commit();

                        header("Location: productos.php?registrado=1");
                        exit();

                    } catch (Exception $e) {

                        $conexion->rollback();

                        if (file_exists($rutaImagen)) {
                            unlink($rutaImagen);
                        }

                        $error = "Error al registrar: " . $e->getMessage();
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Agregar producto | MARJEL</title>

    <link rel="stylesheet" href="../css/style_privado.css">
    <link rel="stylesheet" href="../css/agregar_producto.css">
</head>

<body>

<div class="admin-layout">

    <!-- MENU LATERAL -->
    <aside class="panel-sidebar" id="sidebar">

        <div class="panel-logo">
            <span>MARJEL</span>
            <small>ADMINISTRACIÓN</small>
        </div>

        <nav class="panel-navegacion">

            <p class="menu-titulo">MENÚ PRINCIPAL</p>

            <a href="dashboard.php" class="menu-enlace">
                <span>⌂</span> Inicio
            </a>

            <a href="productos.php" class="menu-enlace seleccionado">
                <span>♧</span> Productos
            </a>

            <a href="ventas.php" class="menu-enlace">
                <span>▤</span> Ventas
            </a>

            <a href="clientes.php" class="menu-enlace">
                <span>♙</span> Clientes
            </a>

            <div class="cerrar-sesion">
                <a href="../index.php">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Cerrar sesión</span>
                </a>
            </div>

        </nav>

    </aside>

    <!-- CONTENIDO PRINCIPAL -->
    <main class="admin-contenido">

        <header class="producto-topbar">

            <div class="producto-ruta">
                <a href="dashboard.php">MARJEL</a>
                <span>/</span>
                <span>Agregar producto</span>
            </div>

            <div class="producto-sesion">
                <span class="sesion-punto"></span>
                Sesión activa
            </div>

        </header>

        <!-- TITULO -->
        <section class="producto-titulo">

            <div>
                <small>INVENTARIO / NUEVA PRENDA</small>

                <h1>Agregar producto</h1>

                <p>
                    Completa la información para registrar una nueva prenda.
                </p>
            </div>

        </section>

        <!-- MENSAJE DE ERROR -->
        <?php if ($error != "") { ?>

            <div class="mensaje-error">
                <?php echo htmlspecialchars($error); ?>
            </div>

        <?php } ?>

        <!-- FORMULARIO -->
        <form
            method="POST"
            enctype="multipart/form-data"
            id="formularioProducto">

            <div class="producto-distribucion">

                <!-- INFORMACION GENERAL -->
                <section class="producto-panel">

                    <h2>Información general</h2>

                    <div class="producto-campos">

                        <div class="campo-producto">

                            <label>Nombre de la prenda *</label>

                            <input
                                type="text"
                                name="nombre"
                                placeholder="Ej. Blusa básica"
                                value="<?php echo htmlspecialchars($_POST["nombre"] ?? ""); ?>"
                                required>

                        </div>

                        <div class="campo-producto">

                            <label>Precio normal *</label>

                            <input
                                type="number"
                                name="precio_normal"
                                min="0.01"
                                step="0.01"
                                placeholder="350.00"
                                value="<?php echo htmlspecialchars($_POST["precio_normal"] ?? ""); ?>"
                                required>

                        </div>

                        <div class="campo-producto">

                            <label>Precio de oferta (opcional)</label>

                            <input
                                type="number"
                                name="precio_oferta"
                                min="0.01"
                                step="0.01"
                                placeholder="Dejar vacío si no tiene descuento"
                                value="<?php echo htmlspecialchars($_POST["precio_oferta"] ?? ""); ?>">

                            <small>
                                Solo completa este campo si la prenda tendrá descuento.
                            </small>

                        </div>

                        <div class="campo-producto">

                            <label>Categoría *</label>

                            <select name="id_categoria" required>

                                <option value="">
                                    Selecciona una categoría
                                </option>

                                <?php while ($categoria = $consultaCategorias->fetch_assoc()) { ?>

                                    <option
                                        value="<?php echo $categoria["id_categoria"]; ?>"
                                        <?php echo (($_POST["id_categoria"] ?? "") == $categoria["id_categoria"]) ? "selected" : ""; ?>>

                                        <?php echo htmlspecialchars($categoria["nombre"]); ?>

                                    </option>

                                <?php } ?>

                            </select>

                        </div>

                        <div class="campo-producto campo-completo">

                            <label>Descripción de la prenda</label>

                            <textarea
                                name="descripcion"
                                rows="4"
                                placeholder="Describe las características de la prenda..."><?php
                                    echo htmlspecialchars($_POST["descripcion"] ?? "");
                                ?></textarea>

                        </div>

                    </div>

                    <!-- TALLAS Y COLORES -->
                    <div class="producto-variantes">

                        <h3>Tallas, colores y existencias</h3>

                        <p>Agrega cada combinación disponible.</p>

                        <div id="contenedor-variantes">

                            <div class="fila-variante">

                                <div>
                                    <label>Talla</label>

                                    <input
                                        type="text"
                                        name="talla[]"
                                        placeholder="Ej. M"
                                        required>
                                </div>

                                <div>
                                    <label>Color</label>

                                    <input
                                        type="text"
                                        name="color[]"
                                        placeholder="Ej. Negro"
                                        required>
                                </div>

                                <div>
                                    <label>Existencias</label>

                                    <input
                                        type="number"
                                        name="existencias[]"
                                        min="0"
                                        value="0"
                                        required>
                                </div>

                            </div>

                        </div>

                        <button
                            type="button"
                            class="boton-variante"
                            id="agregarVariante">

                            + Agregar otra talla o color

                        </button>

                        <small class="ayuda-variantes">
                            El inventario se controla por cada variante.
                        </small>

                    </div>

                </section>

                <!-- FOTOGRAFIA -->
                <section class="producto-panel panel-fotografia">

                    <h2>Fotografía del producto</h2>

                    <p>Sube una imagen clara de la prenda.</p>

                    <label for="imagen" class="zona-fotografia">

                        <span id="iconoSubida">

                            <span class="icono-subir">⇧</span>

                            <strong>Haz clic para subir una fotografía</strong>

                            <small>JPG, PNG o WEBP · Máximo 5 MB</small>

                        </span>

                        <img
                            id="vistaPrevia"
                            src=""
                            alt="Vista previa del producto"
                            style="display: none;">

                    </label>

                    <input
                        type="file"
                        name="imagen"
                        id="imagen"
                        accept=".jpg,.jpeg,.png,.webp"
                        required
                        hidden>

                    <div class="producto-nota">

                        <strong>Consejo para tu catálogo</strong>

                        <p>
                            Utiliza fotografías con buena iluminación
                            para mostrar los detalles de cada prenda.
                        </p>

                    </div>

                </section>

            </div>

            <!-- BOTONES -->
            <div class="producto-acciones">

                <a href="productos.php" class="producto-cancelar">
                    Cancelar
                </a>

                <button
                    type="submit"
                    class="producto-guardar">

                    Guardar producto

                </button>

            </div>

        </form>

    </main>

</div>

<!-- JAVASCRIPT DEL ADMINISTRADOR -->
<script src="../js/admin.js?v=4"></script>

</body>
</html>
