<?php
require_once "proteger.php";
require_once "../conexionBD/conexion.php";
$error = "";
$mensaje = "";
$idAdmin = (int) $_SESSION["id_usuario"];

// CONSULTAR CLIENTES
$consultaClientes = $conexion->query(
    "SELECT id_cliente, nombre
     FROM clientes
     ORDER BY nombre"
);
$clientes = [];
while ($fila = $consultaClientes->fetch_assoc()) {
    $clientes[] = $fila;
}

// CONSULTAR PRODUCTOS Y VARIANTES DISPONIBLES
$consultaProductos = $conexion->query(
    "SELECT
        p.id_producto,
        p.nombre,
        p.precio,
        p.imagen,
        pv.id_variante,
        pv.talla,
        pv.color,
        pv.existencias
     FROM productos p
     INNER JOIN producto_variantes pv
        ON p.id_producto = pv.id_producto
     WHERE p.activo = 1
     AND pv.existencias > 0
     ORDER BY p.nombre, pv.talla, pv.color"
);
$productos = [];
while ($fila = $consultaProductos->fetch_assoc()) {
    $id = (int) $fila["id_producto"];
    if (!isset($productos[$id])) {
        $productos[$id] = [
            "id" => $id,
            "nombre" => $fila["nombre"],
            "precio" => (float) $fila["precio"],
            "imagen" => $fila["imagen"],
            "variantes" => []
        ];
    }
    $productos[$id]["variantes"][] = [
        "id_variante" => (int) $fila["id_variante"],
        "talla" => $fila["talla"],
        "color" => $fila["color"],
        "existencias" => (int) $fila["existencias"]
    ];
}
$productos = array_values($productos);

// REGISTRAR VENTA
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $idCliente = (int) ($_POST["id_cliente"] ?? 0);
    $idVariantes = $_POST["id_variante"] ?? [];
    $cantidades = $_POST["cantidad"] ?? [];
    $abono = filter_var(
        $_POST["abono"] ?? 0,
        FILTER_VALIDATE_FLOAT
    );
    $metodoPago = $_POST["metodo_pago"] ?? "";

    // VALIDAR DATOS
    if (!is_array($idVariantes) || !is_array($cantidades)) {
        $error = "Los datos de las prendas no son válidos.";
    } elseif ($idCliente <= 0) {
        $error = "Selecciona un cliente.";
    } elseif (
        count($idVariantes) === 0 ||
        count($idVariantes) !== count($cantidades)
    ) {
        $error = "Agrega al menos una prenda y revisa sus cantidades.";
    } elseif ($abono === false || $abono < 0) {
        $error = "El abono debe ser un importe válido y no negativo.";
    } elseif (!in_array(
        $metodoPago,
        ["Efectivo", "Transferencia", "Tarjeta"],
        true
    )) {
        $error = "Selecciona un método de pago válido.";
    } else {
        // COMBINAR VARIANTES REPETIDAS
        $detalle = [];
        for ($i = 0; $i < count($idVariantes); $i++) {
            $idVariante = (int) $idVariantes[$i];
            $cantidad = filter_var(
                $cantidades[$i],
                FILTER_VALIDATE_INT
            );
            if ($idVariante <= 0 || $cantidad === false || $cantidad <= 0) {
                $error = "Revisa las tallas, colores y cantidades.";
                break;
            }
            if (!isset($detalle[$idVariante])) {
                $detalle[$idVariante] = 0;
            }
            $detalle[$idVariante] += $cantidad;
        }

        if ($error === "") {
            $transaccionIniciada = false;
            try {
                // INICIAR TRANSACCION
                $conexion->begin_transaction();
                $transaccionIniciada = true;

                // COMPROBAR CLIENTE
                $consultaCliente = $conexion->prepare(
                    "SELECT id_cliente
                     FROM clientes
                     WHERE id_cliente = ?"
                );
                $consultaCliente->bind_param("i", $idCliente);
                $consultaCliente->execute();
                if ($consultaCliente->get_result()->num_rows === 0) {
                    throw new Exception(
                        "El cliente seleccionado no existe."
                    );
                }

                // CONSULTAR Y BLOQUEAR EXISTENCIAS
                $consultaVariante = $conexion->prepare(
                    "SELECT
                        pv.existencias,
                        p.precio,
                        p.nombre,
                        pv.talla,
                        pv.color
                     FROM producto_variantes pv
                     INNER JOIN productos p
                        ON pv.id_producto = p.id_producto
                     WHERE pv.id_variante = ?
                     AND p.activo = 1
                     FOR UPDATE"
                );
                $total = 0;
                $detallesVenta = [];

                foreach ($detalle as $idVariante => $cantidad) {
                    $consultaVariante->bind_param(
                        "i",
                        $idVariante
                    );
                    $consultaVariante->execute();
                    $resultado = $consultaVariante->get_result();
                    if ($resultado->num_rows === 0) {
                        throw new Exception(
                            "Una de las prendas ya no está disponible."
                        );
                    }
                    $variante = $resultado->fetch_assoc();
                    if ((int) $variante["existencias"] < $cantidad) {
                        throw new Exception(
                            "Existencias insuficientes de " .
                            $variante["nombre"] .
                            ", talla " . $variante["talla"] .
                            ", color " . $variante["color"] . "."
                        );
                    }
                    $precio = (float) $variante["precio"];
                    $total += $precio * $cantidad;
                    $detallesVenta[] = [
                        "id_variante" => (int) $idVariante,
                        "cantidad" => $cantidad,
                        "precio" => $precio
                    ];
                }

                // VALIDAR ABONO
                if ($abono > $total) {
                    throw new Exception(
                        "El abono no puede superar el total de la venta."
                    );
                }

                // REGISTRAR VENTA
                $consultaVenta = $conexion->prepare(
                    "INSERT INTO ventas
                    (id_cliente, id_admin, total, metodo_pago)
                    VALUES (?, ?, ?, ?)"
                );
                $consultaVenta->bind_param(
                    "iids",
                    $idCliente,
                    $idAdmin,
                    $total,
                    $metodoPago
                );
                $consultaVenta->execute();
                $idVenta = $conexion->insert_id;

                // PREPARAR DETALLES
                $consultaDetalle = $conexion->prepare(
                    "INSERT INTO detalle_venta
                    (id_venta, id_variante, cantidad, precio_unitario)
                    VALUES (?, ?, ?, ?)"
                );

                // DESCONTAR EXISTENCIAS
                $consultaStock = $conexion->prepare(
                    "UPDATE producto_variantes
                     SET existencias = existencias - ?
                     WHERE id_variante = ?
                     AND existencias >= ?"
                );

                foreach ($detallesVenta as $producto) {
                    $idVariante = $producto["id_variante"];
                    $cantidad = $producto["cantidad"];
                    $precio = $producto["precio"];

                    // INSERTAR DETALLE
                    $consultaDetalle->bind_param(
                        "iiid",
                        $idVenta,
                        $idVariante,
                        $cantidad,
                        $precio
                    );
                    $consultaDetalle->execute();

                    // ACTUALIZAR EXISTENCIAS
                    $consultaStock->bind_param(
                        "iii",
                        $cantidad,
                        $idVariante,
                        $cantidad
                    );
                    $consultaStock->execute();
                    if ($consultaStock->affected_rows !== 1) {
                        throw new Exception(
                            "No fue posible actualizar las existencias."
                        );
                    }
                }

                // REGISTRAR ABONO INICIAL
                if ($abono > 0) {
                    $consultaAbono = $conexion->prepare(
                        "INSERT INTO abonos
                        (id_venta, monto, metodo_pago)
                        VALUES (?, ?, ?)"
                    );
                    $consultaAbono->bind_param(
                        "ids",
                        $idVenta,
                        $abono,
                        $metodoPago
                    );
                    $consultaAbono->execute();
                }

                // CONFIRMAR OPERACIONES
                $conexion->commit();
                $transaccionIniciada = false;

                // REDIRIGIR DESPUES DE REGISTRAR
                header(
                    "Location: ventas.php?registrada=1&id=" . $idVenta
                );
                exit();
            } catch (Throwable $e) {
                if ($transaccionIniciada) {
                    $conexion->rollback();
                }
                $error = $e->getMessage();
            }
        }
    }
}

// MENSAJE DE VENTA REGISTRADA
if (isset($_GET["registrada"], $_GET["id"])) {
    $mensaje = "La venta se registró correctamente. Número de venta: " .
        (int) $_GET["id"];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar venta | MARJEL</title>
    <link rel="stylesheet" href="../css/normalize.css">
    <link rel="stylesheet" href="../css/style_privado.css">
    <!-- ESTILOS DEL SELECTOR CON BUSQUEDA -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
</head>
<body>
<div class="venta-layout">
    <!-- MENU LATERAL -->
    <aside class="panel-sidebar" id="sidebar">
        <div class="panel-logo">
            <span>MARJEL</span>
            <small>ADMINISTRACIÓN</small>
        </div>
        <nav class="panel-navegacion">
            <p class="menu-titulo">MENÚ PRINCIPAL</p>
            <a href="dashboard.php" class="menu-enlace ">
                <span>⌂</span> Inicio
            </a>
            <a href="productos.php" class="menu-enlace ">
                <span>♧</span> Productos
            </a>
            <a href="ventas.php" class="menu-enlace seleccionado">
                <span>▤</span> Ventas
            </a>
            <a href="clientes.php" class="menu-enlace ">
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
    <main class="venta-contenido">
        <!-- BARRA SUPERIOR -->
        <header class="venta-topbar">
            <button class="menu-movil" id="menuMovil" type="button">
                ☰
            </button>
            <div>
                MARJEL
                <span>/</span>
                Administración
            </div>
            <div class="venta-sesion">
                <span></span>
                Sesión activa
            </div>
        </header>

        <!-- ENCABEZADO -->
        <section class="venta-encabezado">
            <small>VENTAS / NUEVA VENTA</small>
            <h1>Registrar venta</h1>
            <p>
                Selecciona un cliente y agrega las prendas que llevará.
            </p>
        </section>

        <!-- MENSAJE DE ERROR -->
        <?php if ($error !== "") { ?>
            <div class="venta-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php } ?>

        <!-- MENSAJE DE EXITO -->
        <?php if ($mensaje !== "") { ?>
            <div class="venta-exito">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php } ?>

        <!-- FORMULARIO -->
        <form method="POST" id="formularioVenta">
            <div class="venta-distribucion">
                <!-- COLUMNA IZQUIERDA -->
                <section class="venta-panel">
                    <h2>Cliente</h2>
                    <select
                        name="id_cliente"
                        id="id_cliente"
                        class="buscar-cliente"
                        required>
                        <option value=""></option>
                        <?php foreach ($clientes as $cliente) { ?>
                            <option value="<?php echo (int) $cliente["id_cliente"]; ?>">
                                <?php echo htmlspecialchars($cliente["nombre"]); ?>
                            </option>
                        <?php } ?>
                    </select>

                    <h2 class="titulo-prendas">
                        Prendas de la venta
                    </h2>

                    <!-- AQUI SE AGREGAN LAS PRENDAS -->
                    <div id="contenedorPrendas"></div>
                    <button
                        type="button"
                        id="agregarPrenda"
                        class="boton-agregar">
                        + Agregar otra prenda
                    </button>

                    <!-- DATOS ADICIONALES -->
                    <div class="venta-datos-extra">
                        <div>
                            <label>Fecha de venta</label>
                            <input
                                type="text"
                                value="<?php echo date('d/m/Y'); ?>"
                                readonly>
                        </div>
                        <div>
                            <label>Nota</label>
                            <input
                                type="text"
                                value="Venta presencial"
                                readonly>
                        </div>
                    </div>
                </section>

                <!-- COLUMNA DERECHA -->
                <aside class="venta-columna-resumen">
                    <!-- RESUMEN -->
                    <section class="venta-resumen">
                        <h2>Resumen</h2>
                        <div class="resumen-linea">
                            <span id="cantidadPrendas">
                                0 prendas
                            </span>
                            <span id="totalResumen">
                                $0.00
                            </span>
                        </div>
                        <div class="resumen-total">
                            <strong>
                                Total de la venta
                            </strong>
                            <strong id="totalVenta">
                                $0.00
                            </strong>
                        </div>

                        <!-- ABONO -->
                        <label for="abono">
                            Abono inicial (opcional)
                        </label>
                        <input
                            type="number"
                            id="abono"
                            name="abono"
                            min="0"
                            step="0.01"
                            value="0">

                        <!-- METODO DE PAGO -->
                        <label for="metodo_pago">
                            Método de pago
                        </label>
                        <select
                            name="metodo_pago"
                            id="metodo_pago"
                            required>
                            <option value="Efectivo">
                                Efectivo
                            </option>
                            <option value="Transferencia">
                                Transferencia
                            </option>
                            <option value="Tarjeta">
                                Tarjeta
                            </option>
                        </select>

                        <!-- SALDO -->
                        <div class="resumen-saldo">
                            <strong>
                                Saldo a cuenta
                            </strong>
                            <strong id="saldoVenta">
                                $0.00
                            </strong>
                        </div>
                    </section>

                    <!-- BOTON GUARDAR -->
                    <button
                        type="submit"
                        class="boton-guardar">
                        Guardar venta en cuenta
                    </button>

                    <!-- INFORMACION -->
                    <div class="venta-nota">
                        <strong>
                            Venta presencial
                        </strong>
                        <p>
                            La venta se registra en la cuenta del cliente
                            y las existencias se descuentan al confirmar.
                        </p>
                    </div>
                </aside>
            </div>
        </form>
    </main>
</div>

<!-- DATOS DE PRODUCTOS PARA JAVASCRIPT -->
<script>
const productosDisponibles = <?php
echo json_encode(
    $productos,
    JSON_UNESCAPED_UNICODE |
    JSON_HEX_TAG |
    JSON_HEX_APOS |
    JSON_HEX_QUOT |
    JSON_HEX_AMP
);
?>;
</script>

<!-- LIBRERIAS PARA EL SELECTOR BUSCABLE -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="../js/admin.js?v=5"></script>
</body>
</html>