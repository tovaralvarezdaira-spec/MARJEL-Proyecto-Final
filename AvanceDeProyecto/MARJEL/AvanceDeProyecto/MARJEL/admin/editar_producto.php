<?php
require_once "proteger.php";
require_once "../conexionBD/conexion.php";

$error = "";
$idProducto = (int) ($_GET["id"] ?? $_POST["id_producto"] ?? 0);

// CONSULTAR PRODUCTO
$consulta = $conexion->prepare(
    "SELECT id_producto, id_categoria, nombre, descripcion, precio, precio_anterior, imagen
     FROM productos
     WHERE id_producto = ? AND activo = 1"
);
$consulta->bind_param("i", $idProducto);
$consulta->execute();
$resultado = $consulta->get_result();
$producto = $resultado->fetch_assoc();
$consulta->close();

if (!$producto) {
    exit("No se encontró el producto seleccionado.");
}

// CONSULTAR CATEGORIAS
$consultaCategorias = $conexion->query(
    "SELECT id_categoria, nombre
     FROM categorias
     ORDER BY nombre"
);

// CONSULTAR VARIANTES
$consultaVariantes = $conexion->prepare(
    "SELECT id_variante, talla, color, existencias
     FROM producto_variantes
     WHERE id_producto = ?
     ORDER BY id_variante"
);
$consultaVariantes->bind_param("i", $idProducto);
$consultaVariantes->execute();
$resultadoVariantes = $consultaVariantes->get_result();
$variantes = [];

while ($fila = $resultadoVariantes->fetch_assoc()) {
    $variantes[] = $fila;
}

$consultaVariantes->close();

// GUARDAR CAMBIOS
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = trim($_POST["nombre"] ?? "");
    $descripcion = trim($_POST["descripcion"] ?? "");
    $idCategoria = (int) ($_POST["id_categoria"] ?? 0);
    $precioNormal = (float) ($_POST["precio_normal"] ?? 0);
    $precioOferta = !empty($_POST["precio_oferta"])
        ? (float) $_POST["precio_oferta"]
        : 0;

    $idsVariantes = $_POST["id_variante"] ?? [];
    $tallas = $_POST["talla"] ?? [];
    $colores = $_POST["color"] ?? [];
    $existencias = $_POST["existencias"] ?? [];

    $nombreImagen = $producto["imagen"];
    $rutaImagenNueva = "";

    // VALIDAR DATOS
    if (
        $nombre === "" ||
        $idCategoria <= 0 ||
        $precioNormal <= 0 ||
        count($tallas) === 0
    ) {
        $error = "Completa los datos obligatorios.";
    } elseif (
        $precioOferta > 0 &&
        $precioOferta >= $precioNormal
    ) {
        $error = "El precio de oferta debe ser menor al precio normal.";
    } elseif (
        count($tallas) !== count($colores) ||
        count($tallas) !== count($existencias) ||
        count($tallas) !== count($idsVariantes)
    ) {
        $error = "Revisa las tallas, colores y existencias.";
    } else {
        // VALIDAR VARIANTES
        foreach ($tallas as $i => $talla) {
            if (
                trim($talla) === "" ||
                trim($colores[$i]) === "" ||
                (int) $existencias[$i] < 0
            ) {
                $error = "Revisa las tallas, colores y existencias.";
                break;
            }
        }

        // VALIDAR NUEVA FOTOGRAFIA
        if (
            $error === "" &&
            isset($_FILES["imagen"]) &&
            $_FILES["imagen"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {
            if ($_FILES["imagen"]["error"] !== UPLOAD_ERR_OK) {
                $error = "No se pudo cargar la fotografía.";
            } else {
                $extension = strtolower(
                    pathinfo($_FILES["imagen"]["name"], PATHINFO_EXTENSION)
                );

                $permitidas = ["jpg", "jpeg", "png", "webp"];

                if (!in_array($extension, $permitidas)) {
                    $error = "La imagen debe ser JPG, JPEG, PNG o WEBP.";
                } elseif ($_FILES["imagen"]["size"] > 5 * 1024 * 1024) {
                    $error = "La imagen no debe superar los 5 MB.";
                } else {
                    $nombreImagen = uniqid("prenda_") . "." . $extension;
                    $rutaImagenNueva = "../uploads/" . $nombreImagen;

                    if (!move_uploaded_file($_FILES["imagen"]["tmp_name"], $rutaImagenNueva)) {
                        $error = "No se pudo guardar la fotografía.";
                    }
                }
            }
        }

        // ACTUALIZAR PRODUCTO
        if ($error === "") {
            $precio = $precioOferta > 0
                ? $precioOferta
                : $precioNormal;

            $precioAnterior = $precioOferta > 0
                ? $precioNormal
                : null;

            try {
                $conexion->begin_transaction();

                $actualizar = $conexion->prepare(
                    "UPDATE productos
                     SET id_categoria = ?,
                         nombre = ?,
                         descripcion = ?,
                         precio = ?,
                         precio_anterior = ?,
                         imagen = ?
                     WHERE id_producto = ?"
                );

                $actualizar->bind_param(
                    "issddsi",
                    $idCategoria,
                    $nombre,
                    $descripcion,
                    $precio,
                    $precioAnterior,
                    $nombreImagen,
                    $idProducto
                );

                $actualizar->execute();
                $actualizar->close();

                // ACTUALIZAR O AGREGAR VARIANTES
                for ($i = 0; $i < count($tallas); $i++) {
                    $idVariante = (int) $idsVariantes[$i];
                    $talla = trim($tallas[$i]);
                    $color = trim($colores[$i]);
                    $cantidad = (int) $existencias[$i];

                    if ($idVariante > 0) {
                        // ACTUALIZAR VARIANTE EXISTENTE
                        $actualizarVariante = $conexion->prepare(
                            "UPDATE producto_variantes
                             SET talla = ?, color = ?, existencias = ?
                             WHERE id_variante = ? AND id_producto = ?"
                        );

                        $actualizarVariante->bind_param(
                            "ssiii",
                            $talla,
                            $color,
                            $cantidad,
                            $idVariante,
                            $idProducto
                        );

                        $actualizarVariante->execute();
                        $actualizarVariante->close();
                    } else {
                        // AGREGAR NUEVA VARIANTE
                        $agregarVariante = $conexion->prepare(
                            "INSERT INTO producto_variantes
                             (id_producto, talla, color, existencias)
                             VALUES (?, ?, ?, ?)"
                        );

                        $agregarVariante->bind_param(
                            "issi",
                            $idProducto,
                            $talla,
                            $color,
                            $cantidad
                        );

                        $agregarVariante->execute();
                        $agregarVariante->close();
                    }
                }

                $conexion->commit();
                header("Location: productos.php?modificado=1");
                exit();
            } catch (Exception $e) {
                $conexion->rollback();

                if ($rutaImagenNueva !== "" && file_exists($rutaImagenNueva)) {
                    unlink($rutaImagenNueva);
                }

                error_log("Error al modificar producto: " . $e->getMessage());
                $error = "No se pudieron guardar los cambios. Revisa los datos.";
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
    <title>Modificar prenda | MARJEL</title>
    <link rel="stylesheet" href="../css/style_privado.css">
    <link rel="stylesheet" href="../css/agregar_producto.css">
</head>
<body>
<div class="admin-layout">
    <aside class="panel-sidebar">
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

    <main class="admin-contenido">
        <header class="admin-encabezado">
            <div>
                <h1>Modificar prenda</h1>
                <p>Actualiza la información de tu inventario MARJEL.</p>
            </div>
        </header>

        <section class="admin-seccion">
            <?php if (isset($_GET["modificado"])) { ?>
                <p class="mensaje-exito">
                    La prenda se modificó correctamente.
                </p>
            <?php } ?>

            <h2>Información del producto</h2>

            <?php if ($error !== "") { ?>
                <p class="mensaje-error">
                    <?php echo htmlspecialchars($error); ?>
                </p>
            <?php } ?>

            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="id_producto" value="<?php echo $idProducto; ?>">

                <div class="formulario-producto">
                    <div class="campo-producto">
                        <label>Nombre de la prenda *</label>
                        <input
                            type="text"
                            name="nombre"
                            required
                            value="<?php echo htmlspecialchars($producto["nombre"]); ?>">
                    </div>

                    <div class="campo-producto">
                        <label>Categoría *</label>
                        <select name="id_categoria" required>
                            <?php while ($categoria = $consultaCategorias->fetch_assoc()) { ?>
                                <option
                                    value="<?php echo $categoria["id_categoria"]; ?>"
                                    <?php echo $producto["id_categoria"] == $categoria["id_categoria"] ? "selected" : ""; ?>>
                                    <?php echo htmlspecialchars($categoria["nombre"]); ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="campo-producto campo-completo">
                        <label>Descripción</label>
                        <textarea name="descripcion" rows="4"><?php echo htmlspecialchars($producto["descripcion"]); ?></textarea>
                    </div>

                    <div class="campo-producto">
                        <label>Precio normal *</label>
                        <input
                            type="number"
                            name="precio_normal"
                            min="0.01"
                            step="0.01"
                            required
                            value="<?php echo $producto["precio_anterior"] !== null ? $producto["precio_anterior"] : $producto["precio"]; ?>">
                    </div>

                    <div class="campo-producto">
                        <label>Precio de oferta</label>
                        <input
                            type="number"
                            name="precio_oferta"
                            min="0.01"
                            step="0.01"
                            value="<?php echo $producto["precio_anterior"] !== null ? $producto["precio"] : ""; ?>">
                    </div>

                    <div class="campo-producto campo-completo">
                        <label>Fotografía actual</label>
                        <?php if (!empty($producto["imagen"])) { ?>
                            <img
                                src="../uploads/<?php echo htmlspecialchars($producto["imagen"]); ?>"
                                alt="Fotografía actual"
                                width="120"
                                style="display:block; margin:10px 0; border-radius:8px;">
                        <?php } ?>

                        <label>Seleccionar otra fotografía</label>
                        <input type="file" name="imagen" accept=".jpg,.jpeg,.png,.webp">
                        <small>Si no seleccionas otra imagen, se conservará la actual.</small>
                    </div>
                </div>

                <div class="variantes-producto">
                    <h2>Tallas, colores y existencias</h2>
                    <p>Modifica las variantes actuales o agrega nuevas.</p>

                    <div id="contenedor-variantes">
                        <?php foreach ($variantes as $variante) { ?>
                            <div class="fila-variante">
                                <input
                                    type="hidden"
                                    name="id_variante[]"
                                    value="<?php echo $variante["id_variante"]; ?>">

                                <div>
                                    <label>Talla</label>
                                    <input
                                        type="text"
                                        name="talla[]"
                                        value="<?php echo htmlspecialchars($variante["talla"]); ?>"
                                        required>
                                </div>

                                <div>
                                    <label>Color</label>
                                    <input
                                        type="text"
                                        name="color[]"
                                        value="<?php echo htmlspecialchars($variante["color"]); ?>"
                                        required>
                                </div>

                                <div>
                                    <label>Existencias</label>
                                    <input
                                        type="number"
                                        name="existencias[]"
                                        min="0"
                                        value="<?php echo $variante["existencias"]; ?>"
                                        required>
                                </div>
                            </div>
                        <?php } ?>
                    </div>

                    <button
                        type="button"
                        class="boton-variante"
                        onclick="agregarVariante()">
                        + Agregar otra talla o color
                    </button>
                </div>

                <div class="acciones-producto">
                    <a href="productos.php" class="boton-cancelar">Cancelar</a>
                    <button type="submit" class="admin-boton">Guardar cambios</button>
                </div>
            </form>
        </section>
    </main>
</div>

<script>
function agregarVariante() {
    const contenedor = document.getElementById("contenedor-variantes");
    const nuevaFila = document.createElement("div");
    nuevaFila.className = "fila-variante";

    nuevaFila.innerHTML = `
        <input type="hidden" name="id_variante[]" value="0">
        <div>
            <label>Talla</label>
            <input type="text" name="talla[]" placeholder="Ej. M" required>
        </div>
        <div>
            <label>Color</label>
            <input type="text" name="color[]" placeholder="Ej. Negro" required>
        </div>
        <div>
            <label>Existencias</label>
            <input type="number" name="existencias[]" min="0" value="0" required>
        </div>
    `;

    contenedor.appendChild(nuevaFila);
}
</script>
</body>
</html>
