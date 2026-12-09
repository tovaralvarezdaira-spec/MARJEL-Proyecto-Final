<?php
require_once "proteger.php";
require_once "../conexionBD/conexion.php";
// TOTAL DE CLIENTES
$consulta = $conexion->query(
    "SELECT COUNT(*) AS total FROM usuarios WHERE rol = 'cliente'"
);
$clientes = $consulta->fetch_assoc()["total"];

// TOTAL DE PRODUCTOS ACTIVOS CON EXISTENCIAS
$consulta = $conexion->query(
    "SELECT COUNT(*) AS total
    FROM productos
    WHERE activo = 1
    AND id_producto IN (
        SELECT id_producto
        FROM producto_variantes
        GROUP BY id_producto
        HAVING SUM(existencias) >= 1
    )"
);
$productos = $consulta->fetch_assoc()["total"];
// TOTAL DE VENTAS COMPLETADAS
$consulta = $conexion->query(
    "SELECT COUNT(*) AS total
    FROM ventas
    WHERE estado = 'completada'"
);
$ventas = $consulta->fetch_assoc()["total"];
// INGRESOS DEL MES ACTUAL
$consulta = $conexion->query(
    "SELECT COALESCE(SUM(total), 0) AS total
    FROM ventas
    WHERE estado = 'completada'
    AND fecha_venta >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
    AND fecha_venta < DATE_FORMAT(CURDATE() + INTERVAL 1 MONTH, '%Y-%m-01')"
);
$ingresos = $consulta->fetch_assoc()["total"];

// INGRESOS ACUMULADOS DE TODAS LAS VENTAS

$consulta = $conexion->query(
    "SELECT COALESCE(SUM(total), 0) AS total
    FROM ventas
    WHERE estado = 'completada'"
);

$ingresosAcumulados = $consulta->fetch_assoc()["total"];

// NOMBRES DE LOS MESES
$meses = [
    1 => "Enero",
    2 => "Febrero",
    3 => "Marzo",
    4 => "Abril",
    5 => "Mayo",
    6 => "Junio",
    7 => "Julio",
    8 => "Agosto",
    9 => "Septiembre",
    10 => "Octubre",
    11 => "Noviembre",
    12 => "Diciembre"
];
$mesActual = $meses[(int) date("n")];
// HISTORIAL DE INGRESOS POR MES
$consulta = $conexion->query(
    "SELECT
        YEAR(fecha_venta) AS anio,
        MONTH(fecha_venta) AS mes,
        SUM(total) AS ingresos
    FROM ventas
    WHERE estado = 'completada'
    GROUP BY YEAR(fecha_venta), MONTH(fecha_venta)
    ORDER BY anio DESC, mes DESC"
);
$ingresosMensuales = [];
while ($fila = $consulta->fetch_assoc()) {
    $ingresosMensuales[] = $fila;
}

// PRODUCTOS CON POCO INVENTARIO
$consulta = $conexion->query(
    "SELECT
        productos.nombre,
        productos.imagen,
        COALESCE(SUM(producto_variantes.existencias), 0) AS existencias
    FROM productos
    LEFT JOIN producto_variantes
        ON productos.id_producto = producto_variantes.id_producto
    WHERE productos.activo = 1
    GROUP BY productos.id_producto, productos.nombre, productos.imagen
    HAVING existencias BETWEEN 1 AND 5
    ORDER BY existencias ASC
    LIMIT 5"
);
$productosBajos = [];
while ($fila = $consulta->fetch_assoc()) {
    $productosBajos[] = $fila;
}
// MES SELECCIONADO
$mesSeleccionado = $_GET["mes"] ?? date("Y-m");

if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mesSeleccionado)) {
    $mesSeleccionado = date("Y-m");
}
$fechaInicio = $mesSeleccionado . "-01";
$fechaFin = date(
    "Y-m-d",
    strtotime($fechaInicio . " +1 month")
);
$fechaMes = strtotime($fechaInicio);
$mesActual = $meses[(int) date("n", $fechaMes)];
$anioGrafica = date("Y", $fechaMes);
// VENTAS DEL MES DIVIDIDAS EN CUATRO SEMANAS
$consulta = $conexion->prepare(
    "SELECT
        CASE
            WHEN DAY(fecha_venta) BETWEEN 1 AND 7 THEN 1
            WHEN DAY(fecha_venta) BETWEEN 8 AND 14 THEN 2
            WHEN DAY(fecha_venta) BETWEEN 15 AND 21 THEN 3
            ELSE 4
        END AS semana,
        SUM(total) AS total
    FROM ventas
    WHERE estado = 'completada'
    AND fecha_venta >= ?
    AND fecha_venta < ?
    GROUP BY semana
    ORDER BY semana"
);
$consulta->bind_param("ss", $fechaInicio, $fechaFin);
$consulta->execute();
$resultado = $consulta->get_result();
$ventasPorSemana = [
    1 => 0,
    2 => 0,
    3 => 0,
    4 => 0
];
while ($fila = $resultado->fetch_assoc()) {
    $ventasPorSemana[(int) $fila["semana"]] =
        (float) $fila["total"];
}
// CALCULAR ESCALA DE LA GRAFICA
$maximoVentasSemana = max($ventasPorSemana);
$pasoGrafica = max(
    100,
    (int) (ceil(($maximoVentasSemana ?: 100) / 4 / 100) * 100)
);
$limiteGrafica = $pasoGrafica * 4;
// VENTAS RECIENTES
$consulta = $conexion->query(
    "SELECT
        ventas.id_venta,
        ventas.fecha_venta,
        ventas.total,
        clientes.nombre
    FROM ventas
    LEFT JOIN clientes
        ON ventas.id_cliente = clientes.id_cliente
    WHERE ventas.estado = 'completada'
    ORDER BY ventas.id_venta DESC
    LIMIT 5"
);
$ventasRecientes = [];
while ($fila = $consulta->fetch_assoc()) {
    $ventasRecientes[] = $fila;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel principal | MARJEL</title>
    <link rel="stylesheet" href="../css/style_privado.css?v=marjel-grafica-20261207">
</head>
<body>
<div class="panel-admin">
    <!-- BARRA LATERAL -->
    <aside class="panel-sidebar" id="sidebar">
        <div class="panel-logo">
            <span>MARJEL</span>
            <small>ADMINISTRACIÓN</small>
        </div>
        <nav class="panel-navegacion">
            <p class="menu-titulo">MENÚ PRINCIPAL</p>
            <a href="dashboard.php" class="menu-enlace seleccionado">
                <span>⌂</span> Inicio
            </a>
            <a href="productos.php" class="menu-enlace">
                <span>♧</span> Productos
            </a>
            <a href="ventas.php" class="menu-enlace">
                <span>▤</span> Ventas
            </a>
            <a href="clientes.php" class="menu-enlace">
                <span>♙</span> Clientes
            </a>
        </nav>
        <div class="cerrar-sesion">
            <a href="../index.php">
                <i class="fas fa-sign-out-alt"></i>
                <span>Cerrar sesión</span>
            </a>
        </div>
    </aside>
    <!-- CONTENIDO PRINCIPAL -->
    <main class="panel-contenido">
        <header class="panel-topbar">
            <button class="menu-movil" id="menuMovil" type="button">
                ☰
            </button>
            <div>
                <span class="topbar-subtitulo">
                    MARJEL / ADMINISTRACIÓN
                </span>
                <h1>Panel principal</h1>
            </div>
            <div class="topbar-fecha" id="fechaActual"></div>
        </header>
        <!-- BIENVENIDA -->
        <section class="bienvenida">
            <div>
                <span class="bienvenida-etiqueta">
                    PANEL DE CONTROL
                </span>
                <h2>
                    ¡Hola,
                    <?php echo htmlspecialchars($_SESSION["nombre"]); ?>!
                </h2>
                <p>
                    Este es el resumen general de tu tienda.
                    Administra tus productos, clientes y ventas desde aquí.
                </p>
            </div>
            <a href="agregar_productos.php" class="boton-nuevo">
                + Agregar producto
            </a>
        </section>
        <!-- INDICADORES PRINCIPALES -->
        <section class="indicadores indicadores-resumen">
            <!-- INGRESOS DEL MES -->
            <article class="indicador-card indicador-resumen-card">
                <span class="indicador-punto"></span>
                <div class="indicador-contenido">
                    <p>
                        Ingresos de <?php echo strtolower($mesActual); ?>
                    </p>
                    <strong>
                        $<?php echo number_format($ingresos, 2); ?>
                    </strong>
                    <small>Pesos mexicanos</small>
                    <details class="historial-ingresos">
                        <summary>Ver ingresos por mes</summary>
                        <div class="lista-ingresos">
                            <?php if (count($ingresosMensuales) > 0) { ?>
                                <?php foreach ($ingresosMensuales as $ingreso) { ?>
                                    <div class="ingreso-mes">
                                        <span>
                                           <?php
                                            echo $meses[(int) $ingreso["mes"]]
                                                . " " . $ingreso["anio"];
                                            ?>
                                        </span>
                                        <strong>
                                            $<?php echo number_format(
                                                $ingreso["ingresos"],
                                                2
                                            ); ?>
                                        </strong>
                                    </div>
                                <?php } ?>
                            <?php } else { ?>
                                <p>No hay ingresos registrados.</p>
                            <?php } ?>
                        </div>
                    </details>
                </div>
            </article>
            <!-- VENTAS COMPLETADAS -->
            <article class="indicador-card indicador-resumen-card">
                <span class="indicador-punto"></span>
                <div class="indicador-contenido">
                    <p>Ventas completadas</p>
                    <strong>
                        <?php echo $ventas; ?>
                    </strong>
 <small>Operaciones registradas</small>
</div>
</article>

<!-- INGRESOS ACUMULADOS -->
<article class="indicador-card indicador-resumen-card">
    <span class="indicador-punto"></span>
    <div class="indicador-contenido">
        <p>Ingresos acumulados</p>
        <strong>$<?php echo number_format($ingresosAcumulados, 2); ?></strong>
        <small>Pesos mexicanos</small>
    </div>
</article>
</section>

<!-- GRAFICA E INVENTARIO -->
<section class="panel-columnas">
    <article class="panel-bloque grafica-bloque">
        <div class="bloque-encabezado">
            <div>
                <h3>Ventas por semana</h3>
                <p>Total de ventas registradas en <?php echo strtolower($mesActual); ?></p>
            </div>
            <form method="GET" class="selector-mes-grafica">
                <input type="month" name="mes" value="<?php echo htmlspecialchars($mesSeleccionado); ?>" onchange="this.form.submit()">
            </form>
        </div>
        <div class="marjel-chart">
            <div class="marjel-axis">
                <?php for ($i = 4; $i >= 0; $i--) { ?>
                    <span>$<?php echo number_format($pasoGrafica * $i); ?></span>
                <?php } ?>
            </div>
            <div class="marjel-plot">
                <div class="marjel-grid">
                    <?php for ($i = 0; $i < 5; $i++) { ?>
                        <span></span>
                    <?php } ?>
                </div>
                <div class="marjel-bars">
                    <?php foreach ($ventasPorSemana as $numeroSemana => $montoSemana) { ?>
                        <?php
                        $altura = ($montoSemana / $limiteGrafica) * 100;
                        $altura = $montoSemana > 0 ? max(2, $altura) : 0;
                        ?>
                        <div class="marjel-bar-column">
                            <strong class="marjel-bar-value">$<?php echo number_format($montoSemana, 2); ?></strong>
                            <div class="marjel-bar-space">
                                <div class="marjel-bar-fill marjel-bar-<?php echo $numeroSemana; ?>" style="height: <?php echo $altura; ?>%;"></div>
                            </div>
                            <span class="marjel-bar-label">Sem <?php echo $numeroSemana; ?></span>
                        </div>
                    <?php } ?>
                </div>
            </div>
        </div>
    </article>

    <!-- INVENTARIO BAJO -->
    <article class="panel-bloque inventario-bloque">
        <div class="bloque-encabezado">
            <div>
                <h3>Inventario bajo</h3>
                <p>Prendas con cinco o menos unidades</p>
            </div>
            <span class="alerta-inventario">!</span>
        </div>

        <?php if (count($productosBajos) > 0) { ?>
            <div class="lista-inventario">
                <?php foreach ($productosBajos as $producto) { ?>
                    <div class="inventario-fila">
                        <div class="inventario-prenda">
                            <?php if (!empty($producto["imagen"])) { ?>
                                <img class="inventario-foto" src="../img/<?php echo rawurlencode($producto["imagen"]); ?>" alt="<?php echo htmlspecialchars($producto["nombre"]); ?>" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <span class="prenda-icono" style="display:none;">♧</span>
                            <?php } else { ?>
                                <span class="prenda-icono">♧</span>
                            <?php } ?>
                            <strong><?php echo htmlspecialchars($producto["nombre"]); ?></strong>
                        </div>
                        <span class="existencias-bajas"><?php echo $producto["existencias"]; ?> unidades</span>
                    </div>
                <?php } ?>
            </div>
        <?php } else { ?>
            <div class="inventario-vacio">
                <span>✓</span>
                <p>No hay productos con inventario bajo.</p>
            </div>
        <?php } ?>

        <a href="productos.php" class="enlace-ver">Ver inventario →</a>
    </article>
</section>

<!-- VENTAS RECIENTES -->
<section class="panel-bloque ventas-bloque">
    <div class="bloque-encabezado">
        <div>
            <h3>Ventas recientes</h3>
            <p>Últimas operaciones registradas</p>
        </div>
        <a href="ventas.php" class="enlace-ver">Agregar nueva →</a>
    </div>

    <div class="tabla-contenedor">
        <table class="tabla-panel">
            <thead>
                <tr>
                    <th>VENTA</th>
                    <th>CLIENTE</th>
                    <th>FECHA</th>
                    <th>TOTAL</th>
                    <th>ESTADO</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($ventasRecientes) > 0) { ?>
                    <?php
                    $numeroVenta = count($ventasRecientes);
                    foreach ($ventasRecientes as $venta) {
                    ?>
                        <tr>
                            <td>#<?php echo $numeroVenta--; ?></td>
                            <td><?php echo htmlspecialchars($venta["nombre"] ?? "Venta sin cliente"); ?></td>
                            <td><?php echo date("d/m/Y", strtotime($venta["fecha_venta"])); ?></td>
                            <td>$<?php echo number_format($venta["total"], 2); ?></td>
                            <td><span class="estado-completado">Completada</span></td>
                        </tr>
                    <?php } ?>
                <?php } else { ?>
                    <tr>
                        <td colspan="5" class="tabla-vacia">Todavía no hay ventas registradas.</td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</section>

<!-- PIE DE PAGINA -->
<footer class="panel-footer">
    MARJEL · Sistema de administración
</footer>
</main>
</div>

<script src="../js/admin.js"></script>
</body>
</html>