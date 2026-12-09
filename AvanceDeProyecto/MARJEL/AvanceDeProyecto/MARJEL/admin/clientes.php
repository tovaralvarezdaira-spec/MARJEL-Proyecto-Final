<?php

require_once "proteger.php";
require_once "../conexionBD/conexion.php";
$error = "";
$mensaje = "";
// REGISTRAR ABONO AUTOMATICO
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["accion"] ?? "") === "nuevo_abono"
) {
    $idClienteAbono = (int) ($_POST["id_cliente"] ?? 0);
    $monto = filter_var(
        $_POST["monto"] ?? "",
        FILTER_VALIDATE_FLOAT
    );
    $metodoPago = $_POST["metodo_pago"] ?? "";
    if (
        $idClienteAbono <= 0 ||
        $monto === false ||
        $monto <= 0 ||
        !in_array(
            $metodoPago,
            ["Efectivo", "Transferencia", "Tarjeta"],
            true
        )
    ) {
        $error = "Revisa los datos del abono.";
    } else {
        $transaccionIniciada = false;
        try {
            $conexion->begin_transaction();
            $transaccionIniciada = true;
            // CONSULTAR LAS VENTAS PENDIENTES DE LA MAS ANTIGUA A LA MAS RECIENTE
            $consultaVentas = $conexion->prepare(
                "SELECT id_venta, total
                 FROM ventas
                 WHERE id_cliente = ?
                 AND estado = 'completada'
                 ORDER BY fecha_venta ASC, id_venta ASC
                 FOR UPDATE"
            );
            $consultaVentas->bind_param("i", $idClienteAbono);
            $consultaVentas->execute();
            $resultadoVentas = $consultaVentas->get_result();
            $ventasPendientes = [];
            $totalPendienteCentavos = 0;

            // CONSULTAR CUANTO SE HA ABONADO A CADA VENTA
            $consultaAbonos = $conexion->prepare(
                "SELECT COALESCE(SUM(monto), 0) AS abonado
                 FROM abonos
                 WHERE id_venta = ?"
            );
            while ($venta = $resultadoVentas->fetch_assoc()) {
                $idVenta = (int) $venta["id_venta"];
                $consultaAbonos->bind_param("i", $idVenta);
                $consultaAbonos->execute();
                $resultadoAbonos = $consultaAbonos->get_result();
                $datosAbonos = $resultadoAbonos->fetch_assoc();
                $totalCentavos = (int) round(
                    (float) $venta["total"] * 100
                );
                $abonadoCentavos = (int) round(
                    (float) $datosAbonos["abonado"] * 100
                );
                $saldoCentavos = $totalCentavos - $abonadoCentavos;
                if ($saldoCentavos > 0) {
                    $ventasPendientes[] = [
                        "id_venta" => $idVenta,
                        "saldo" => $saldoCentavos
                    ];
                    $totalPendienteCentavos += $saldoCentavos;
                }
            }
            // VALIDAR EL IMPORTE DEL ABONO
            $montoCentavos = (int) round($monto * 100);
            if (count($ventasPendientes) === 0) {
                throw new Exception(
                    "Este cliente no tiene ventas pendientes."
                );
            }
            if ($montoCentavos > $totalPendienteCentavos) {
                throw new Exception(
                    "El abono no puede superar el saldo pendiente del cliente."
                );
            }
            // PREPARAR EL REGISTRO DE ABONOS
            $consultaGuardarAbono = $conexion->prepare(
                "INSERT INTO abonos
                (id_venta, monto, metodo_pago)
                VALUES (?, ?, ?)"
            );
            // DISTRIBUIR EL ABONO DESDE LA VENTA MAS ANTIGUA
            foreach ($ventasPendientes as $venta) {
                if ($montoCentavos <= 0) {
                    break;
                }
                $abonoVentaCentavos = min(
                    $montoCentavos,
                    $venta["saldo"]
                );
                $abonoVenta = $abonoVentaCentavos / 100;
                $consultaGuardarAbono->bind_param(
                    "ids",
                    $venta["id_venta"],
                    $abonoVenta,
                    $metodoPago
                );
                $consultaGuardarAbono->execute();
                $montoCentavos -= $abonoVentaCentavos;
            }
            // CONFIRMAR LOS ABONOS

            $conexion->commit();
            $transaccionIniciada = false;
            header(
                "Location: clientes.php?id=" .
                $idClienteAbono . "&abono=1"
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
// MENSAJES
if (isset($_GET["nuevo"])) {
    $mensaje = "El cliente se registró correctamente.";
}
if (isset($_GET["abono"])) {
    $mensaje = "El abono se registró correctamente.";
}
// BUSCAR CLIENTES

$busqueda = trim($_GET["buscar"] ?? "");
$textoBusqueda = "%" . $busqueda . "%";
$consultaClientes = $conexion->prepare(
    "SELECT
        c.id_cliente,
        c.nombre,
        c.correo,
        c.telefono,
        COALESCE((
            SELECT SUM(v.total)
            FROM ventas v
            WHERE v.id_cliente = c.id_cliente
        ), 0) AS total_vendido,
        COALESCE((
            SELECT SUM(a.monto)
            FROM abonos a
            INNER JOIN ventas v
                ON a.id_venta = v.id_venta
            WHERE v.id_cliente = c.id_cliente
        ), 0) AS total_abonado
     FROM clientes c
     WHERE 1=1
     AND (
        c.nombre LIKE ?
        OR c.telefono LIKE ?
     )
     ORDER BY c.nombre"
);
$consultaClientes->bind_param(
    "ss",
    $textoBusqueda,
    $textoBusqueda
);
$consultaClientes->execute();
$resultadoClientes = $consultaClientes->get_result();
$clientes = [];
while ($fila = $resultadoClientes->fetch_assoc()) {
    $clientes[] = $fila;
}
// OBTENER CLIENTE SELECCIONADO
$idCliente = (int) ($_GET["id"] ?? 0);
$clienteSeleccionado = null;
if ($idCliente > 0) {
    $consultaSeleccionado = $conexion->prepare(
        "SELECT
            c.id_cliente,
            c.nombre,
            c.correo,
            c.telefono,
            c.notas,

            COALESCE((
                SELECT SUM(v.total)
                FROM ventas v
                WHERE v.id_cliente = c.id_cliente
            ), 0) AS total_vendido,

            COALESCE((
                SELECT SUM(a.monto)
                FROM abonos a
                INNER JOIN ventas v
                    ON a.id_venta = v.id_venta
                WHERE v.id_cliente = c.id_cliente
            ), 0) AS total_abonado
         FROM clientes c
         WHERE c.id_cliente = ?
         "
    );
    $consultaSeleccionado->bind_param("i", $idCliente);
    $consultaSeleccionado->execute();
    $resultadoSeleccionado = $consultaSeleccionado->get_result();
    if ($resultadoSeleccionado->num_rows > 0) {
        $clienteSeleccionado = $resultadoSeleccionado->fetch_assoc();
    }
}
// SI NO SE SELECCIONO UN CLIENTE, MOSTRAR EL PRIMERO
if (!$clienteSeleccionado && count($clientes) > 0) {
    $clienteSeleccionado = $clientes[0];
    $idCliente = (int) $clienteSeleccionado["id_cliente"];
}

// CONSULTAR COMPRAS DEL CLIENTE
$compras = [];
if ($clienteSeleccionado) {
    $consultaCompras = $conexion->prepare(
        "SELECT
            v.id_venta,
            DATE_FORMAT(
                v.fecha_venta,
                '%d %b %Y'
            ) AS fecha,
            v.total,
            v.metodo_pago,

            GROUP_CONCAT(
                CONCAT(
                    p.nombre,
                    ' · ',
                    pv.talla,
                    ' · ',
                    pv.color,
                    ' (',
                    dv.cantidad,
                    ')'
                )
                SEPARATOR ', '
            ) AS productos,

            COALESCE((
                SELECT SUM(a.monto)
                FROM abonos a
                WHERE a.id_venta = v.id_venta
            ), 0) AS abonado

         FROM ventas v

         INNER JOIN detalle_venta dv
            ON v.id_venta = dv.id_venta

         INNER JOIN producto_variantes pv
            ON dv.id_variante = pv.id_variante

         INNER JOIN productos p
            ON pv.id_producto = p.id_producto

         WHERE v.id_cliente = ?

         GROUP BY
            v.id_venta,
            v.fecha_venta,
            v.total,
            v.metodo_pago

         ORDER BY v.fecha_venta DESC"
    );

    $consultaCompras->bind_param("i", $idCliente);
    $consultaCompras->execute();
    $resultadoCompras = $consultaCompras->get_result();
    while ($fila = $resultadoCompras->fetch_assoc()) {
        $compras[] = $fila;
    }

}
// CONSULTAR HISTORIAL DE ABONOS
$historialAbonos = [];
if ($clienteSeleccionado) {
    $consultaHistorialAbonos = $conexion->prepare(
        "SELECT
            a.monto,
            a.metodo_pago,
            DATE_FORMAT(a.fecha_abono, '%d/%m/%Y %H:%i') AS fecha
         FROM abonos a
         INNER JOIN ventas v
            ON a.id_venta = v.id_venta
         WHERE v.id_cliente = ?
         ORDER BY a.fecha_abono DESC, a.id_abono DESC"
    );
    $consultaHistorialAbonos->bind_param("i", $idCliente);
    $consultaHistorialAbonos->execute();
    $resultadoHistorialAbonos = $consultaHistorialAbonos->get_result();
    while ($fila = $resultadoHistorialAbonos->fetch_assoc()) {
        $historialAbonos[] = $fila;
    }
}
// CALCULAR TOTALES DEL CLIENTE
$totalVendido = 0;
$totalAbonado = 0;
$saldoPendiente = 0;
if ($clienteSeleccionado) {
    $totalVendido = (float) $clienteSeleccionado["total_vendido"];
    $totalAbonado = (float) $clienteSeleccionado["total_abonado"];
    $saldoPendiente = max(0, $totalVendido - $totalAbonado);

}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clientes | MARJEL</title>
    <link rel="stylesheet" href="../css/normalize.css">
    <link rel="stylesheet" href="../css/style_privado.css">
</head>
<body>
<div class="clientes-layout">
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
            <a href="ventas.php" class="menu-enlace ">
                <span>▤</span> Ventas
            </a>
            <a href="clientes.php" class="menu-enlace seleccionado">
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
    <main class="clientes-contenido">
        <!-- BARRA SUPERIOR -->
        <header class="clientes-topbar">
            <button class="menu-movil" id="menuMovil" type="button">
                ☰
            </button>
            <div>
                MARJEL
                <span>/</span>
                Clientes
            </div>

            <div class="clientes-sesion">
                <span></span>
                Sesión activa
            </div>
        </header>
        <!-- ENCABEZADO -->
        <section class="clientes-encabezado">
            <small>
                Compras, abonos y saldo por cliente
            </small>
            <div class="clientes-titulo">
                <div>
                    <h1>Clientes</h1>
                    <p>
                        Cuentas de venta a pagos y seguimiento de saldos.
                    </p>
                </div>
                <a
                    href="agregar_cliente.php"
                    class="clientes-boton">
                    + Nuevo cliente
                </a>
            </div>
        </section>
        <!-- MENSAJES -->
        <?php if ($error !== "") { ?>
            <div class="clientes-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php } ?>
        <?php if ($mensaje !== "") { ?>
            <div class="clientes-exito">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php } ?>
        <!-- LISTA Y DETALLE DE CLIENTES -->
        <section class="clientes-distribucion">
            <!-- LISTA DE CLIENTES -->
            <div class="clientes-lista">
                <h2>Mis clientes</h2>
                <!-- BUSCADOR -->
                <form method="GET" class="clientes-busqueda">
                    <input
                        type="text"
                        name="buscar"
                        placeholder="Buscar nombre o teléfono"
                        value="<?php echo htmlspecialchars($busqueda); ?>">
                    <button type="submit">
                        Buscar
                    </button>
                </form>
                <!-- CLIENTES -->
                <?php if (count($clientes) > 0) { ?>
                    <?php foreach ($clientes as $cliente) { ?>
                        <?php
                        $partesNombre = explode(
                            " ",
                            trim($cliente["nombre"])
                        );
                        $iniciales = strtoupper(
                            substr($partesNombre[0], 0, 1)
                        );
                        if (isset($partesNombre[1])) {
                            $iniciales .= strtoupper(
                                substr($partesNombre[1], 0, 1)
                            );
                        }
                        $saldoCliente = max(
                            0,
                            (float) $cliente["total_vendido"] -
                            (float) $cliente["total_abonado"]
                        );
                        ?>
                        <a
                            href="clientes.php?id=<?php echo (int) $cliente["id_cliente"]; ?>&buscar=<?php echo urlencode($busqueda); ?>"
                            class="cliente-elemento <?php echo ((int) $cliente["id_cliente"] === $idCliente) ? "activo" : ""; ?>">
                            <span class="cliente-iniciales">
                                <?php echo htmlspecialchars($iniciales); ?>
                            </span>
                            <span class="cliente-datos">
                                <strong>
                                    <?php echo htmlspecialchars(
                                        $cliente["nombre"]
                                    ); ?>
                                </strong>
                                <small>
                                    $<?php echo number_format(
                                        $saldoCliente,
                                        2
                                    ); ?>
                                    pendiente
                                </small>

                            </span>
                        </a>
                    <?php } ?>
                <?php } else { ?>
                    <p class="clientes-vacio">
                        No se encontraron clientes.
                    </p>
                <?php } ?>
            </div>

            <!-- DETALLE DEL CLIENTE -->
            <div class="clientes-detalle">
                <?php if ($clienteSeleccionado) { ?>
                    <!-- DATOS DEL CLIENTE -->
                    <?php
                    $partesNombre = explode(
                        " ",
                        trim($clienteSeleccionado["nombre"])
                    );
                    $inicialesCliente = strtoupper(
                        substr($partesNombre[0], 0, 1)
                    );
                    if (isset($partesNombre[1])) {
                        $inicialesCliente .= strtoupper(
                            substr($partesNombre[1], 0, 1)
                        );
                    }
                    ?>
                    <div class="cliente-detalle-encabezado">
                        <div class="cliente-iniciales grande">
                            <?php echo htmlspecialchars($inicialesCliente); ?>
                        </div>
                        <div class="cliente-identidad">
                            <h2>
                                <?php echo htmlspecialchars(
                                    $clienteSeleccionado["nombre"]
                                ); ?>
                            </h2>
                            <p>
                                <?php echo htmlspecialchars(
                                    $clienteSeleccionado["telefono"] ?? "Sin teléfono"
                                ); ?>
                            </p>
                            <small>
                                <?php echo htmlspecialchars(
                                    $clienteSeleccionado["correo"]
                                ); ?>
                            </small>
                        </div>
                        <a
                            href="ventas.php"
                            class="cliente-registrar-venta">
                            Registrar venta
                        </a>
                    </div>
                    <!-- NOTAS DEL CLIENTE -->
                    <?php if (!empty($clienteSeleccionado["notas"])) { ?>
                        <div class="cliente-notas">
                            <strong>Notas del cliente</strong>
                            <p>
                                <?php echo nl2br(
                                    htmlspecialchars($clienteSeleccionado["notas"])
                                ); ?>
                            </p>
                        </div>
                    <?php } ?>

                    <!-- RESUMEN DE CUENTA -->
                    <div class="cliente-resumen">
                        <div>
                            <small>
                                SALDO PENDIENTE
                            </small>
                            <strong>
                                $<?php echo number_format(
                                    $saldoPendiente,
                                    2
                                ); ?>
                            </strong>
                        </div>
                        <div>
                            <small>
                                Total vendido
                            </small>
                            <strong>
                                $<?php echo number_format(
                                    $totalVendido,
                                    2
                                ); ?>
                            </strong>
                        </div>
                    </div>

                    <!-- ABONAR A LA CUENTA -->
                    <details class="cliente-abonar">
                        <summary>
                            + Abonar a esta cuenta
                        </summary>
                        <form method="POST">
                            <input
                                type="hidden"
                                name="accion"
                                value="nuevo_abono">
                            <input
                                type="hidden"
                                name="id_cliente"
                                value="<?php echo $idCliente; ?>">

                            <div class="abono-automatico">
                                <strong>Aplicación automática del abono</strong>
                                <p>
                                    El importe se aplicará primero a la venta pendiente más antigua.
                                    Si sobra dinero, continuará con las siguientes ventas hasta completar el abono.
                                </p>
                            </div>
                            <label>
                                Importe del abono
                            </label>
                            <input
                                type="number"
                                name="monto"
                                min="0.01"
                                step="0.01"
                                max="<?php echo number_format(
                                    $saldoPendiente,
                                    2,
                                    ".",
                                    ""
                                ); ?>"
                                required>
                            <label>
                                Método de pago
                            </label>
                            <select name="metodo_pago" required>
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
                            <button
                                type="submit"
                                class="clientes-boton">
                                Guardar abono
                            </button>
                        </form>
                    </details>

                    <!-- HISTORIAL DE ABONOS -->
                    <details class="cliente-historial-abonos">
                        <summary>
                            Ver historial de abonos
                        </summary>
                        <div class="cliente-abonos-contenido">
                            <?php if (count($historialAbonos) > 0) { ?>
                                <?php foreach ($historialAbonos as $abono) { ?>
                                    <div class="cliente-abono-fila">
                                        <div>
                                            <strong>
                                                $<?php echo number_format(
                                                    (float) $abono["monto"],
                                                    2
                                                ); ?>
                                            </strong>
                                            <small>
                                                <?php echo htmlspecialchars($abono["fecha"]); ?>
                                            </small>
                                        </div>
                                        <span>
                                            <?php echo htmlspecialchars($abono["metodo_pago"]); ?>
                                        </span>
                                    </div>
                                <?php } ?>
                            <?php } else { ?>
                                <p class="cliente-abonos-vacio">
                                    Este cliente todavía no tiene abonos registrados.
                                </p>
                            <?php } ?>
                        </div>
                    </details>

                    <!-- HISTORIAL DE COMPRAS -->
                    <h2 class="titulo-compras">
                        Compras de <?php echo htmlspecialchars(
                            $partesNombre[0]
                        ); ?>
                    </h2>
                    <div class="tabla-compras">
                        <table>
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Producto</th>
                                    <th>Importe</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($compras) > 0) { ?>
                                    <?php foreach ($compras as $compra) { ?>
                                        <tr>
                                            <td>
                                                <?php echo htmlspecialchars(
                                                    $compra["fecha"]
                                                ); ?>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars(
                                                    $compra["productos"]
                                                ); ?>
                                            </td>
                                            <td>
                                                $<?php echo number_format(
                                                    (float) $compra["total"],
                                                    2
                                                ); ?>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                <?php } else { ?>
                                    <tr>
                                        <td colspan="3">
                                            Este cliente todavía no tiene compras.
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="clientes-pie">
                        Los cobros y entregas se realizan directamente en persona.
                    </p>
                <?php } else { ?>
                    <div class="clientes-sin-seleccion">
                        <h2>Selecciona un cliente</h2>
                        <p>
                            Elige un cliente de la lista para consultar sus compras y saldo.
                        </p>
                    </div>
                <?php } ?>
            </div>
        </section>
    </main>
</div>
<script src="../js/admin.js?v=5"></script>
</body>
</html>
