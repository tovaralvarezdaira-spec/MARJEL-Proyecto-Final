<?php
require_once "proteger.php";
require_once "../conexionBD/conexion.php";

// CONSULTAR PRODUCTOS DISPONIBLES
$consultaProductos = $conexion->query(
    "SELECT
        p.id_producto,
        p.nombre,
        p.precio,
        p.precio_anterior,
        p.imagen,
        p.activo,
        c.nombre AS categoria,
        COALESCE(SUM(pv.existencias), 0) AS existencias
    FROM productos p
    LEFT JOIN categorias c ON p.id_categoria = c.id_categoria
    LEFT JOIN producto_variantes pv ON p.id_producto = pv.id_producto
    WHERE p.activo = 1
    GROUP BY p.id_producto, p.nombre, p.precio, p.precio_anterior, p.imagen, p.activo, c.nombre
    HAVING existencias > 0
    ORDER BY p.id_producto DESC"
);

// CONSULTAR PRENDAS AGOTADAS
$consultaAgotados = $conexion->query(
    "SELECT
        p.id_producto,
        p.nombre,
        p.imagen,
        p.fecha_agotado,
        c.nombre AS categoria
    FROM productos p
    LEFT JOIN categorias c ON p.id_categoria = c.id_categoria
    LEFT JOIN producto_variantes pv ON p.id_producto = pv.id_producto
    WHERE p.activo = 1
    GROUP BY p.id_producto, p.nombre, p.imagen, p.fecha_agotado, c.nombre
    HAVING COALESCE(SUM(pv.existencias), 0) = 0
    AND p.fecha_agotado >= NOW() - INTERVAL 14 DAY
    ORDER BY p.nombre"
);

// CONSULTAR PRODUCTOS DISPONIBLES PARA MODIFICAR
$consultaSeleccion = $conexion->query(
    "SELECT
        p.id_producto,
        p.nombre
    FROM productos p
    WHERE p.activo = 1
    AND EXISTS (
        SELECT 1
        FROM producto_variantes pv
        WHERE pv.id_producto = p.id_producto
        AND pv.existencias > 0
    )
    ORDER BY p.nombre"
);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Productos | MARJEL</title>
    <link rel="stylesheet" href="../css/style_privado.css?v=20">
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
        <header class="admin-encabezado">
            <button class="menu-movil" id="menuMovil" type="button">☰</button>
            <div>
                <h1>Administración de productos</h1>
                <p>Gestiona las prendas y sus existencias.</p>
            </div>
        </header>

        <section class="admin-seccion">
            <h2>Inventario de MARJEL</h2>

            <!-- ACCIONES DEL INVENTARIO -->
            <div class="acciones-inventario">
                <a href="agregar_productos.php" class="admin-boton">
                    + Agregar nueva prenda
                </a>
            </div>

            <!-- APARTADO DE PRENDAS AGOTADAS -->
            <details class="inventario-agotados">
                <summary>
                    Mostrar prendas sin existencias (<?php echo $consultaAgotados->num_rows; ?>)
                </summary>
                <div class="lista-agotados">
                    <?php if ($consultaAgotados->num_rows > 0) { ?>
                        <?php while ($agotado = $consultaAgotados->fetch_assoc()) { ?>
                            <div class="prenda-agotada">
                                <?php if (!empty($agotado["imagen"])) { ?>
                                    <img src="../img/<?php echo htmlspecialchars($agotado["imagen"]); ?>" alt="Prenda agotada">
                                <?php } ?>
                                <div class="prenda-agotada-datos">
                                    <strong><?php echo htmlspecialchars($agotado["nombre"]); ?></strong>
                                    <small><?php echo htmlspecialchars($agotado["categoria"] ?? "Sin categoría"); ?></small>
                                </div>
                                <span class="prenda-agotada-estado">Agotada</span>
                            </div>
                        <?php } ?>
                    <?php } else { ?>
                        <p class="agotados-vacio">No hay prendas agotadas.</p>
                    <?php } ?>
                </div>
            </details>

            <!-- TABLA DE PRODUCTOS DISPONIBLES -->
            <table class="admin-tabla">
                <thead>
                    <tr>
                        <th>Fotografía</th>
                        <th>Producto</th>
                        <th>Categoría</th>
                        <th>Precio</th>
                        <th>Existencias</th>
                        <th>Estado</th>
                        <th>Editar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($consultaProductos->num_rows > 0) { ?>
                        <?php while ($fila = $consultaProductos->fetch_assoc()) { ?>
                            <tr>
                                <!-- FOTOGRAFÍA -->
                                <td>
                                    <?php if (!empty($fila["imagen"])) { ?>
                                        <img
                                            src="../img/<?php echo htmlspecialchars($fila["imagen"]); ?>"
                                            width="65"
                                            height="75"
                                            style="object-fit: cover; border-radius: 6px;"
                                            alt="Fotografía del producto">
                                    <?php } else { ?>
                                        Sin fotografía
                                    <?php } ?>
                                </td>

                                <!-- PRODUCTO -->
                                <td><?php echo htmlspecialchars($fila["nombre"]); ?></td>

                                <!-- CATEGORÍA -->
                                <td><?php echo htmlspecialchars($fila["categoria"] ?? "Sin categoría"); ?></td>

                                <!-- PRECIO -->
                                <td>
                                    $<?php echo number_format($fila["precio"], 2); ?> MXN
                                    <?php if (!empty($fila["precio_anterior"])) { ?>
                                        <br>
                                        <small>Antes: $<?php echo number_format($fila["precio_anterior"], 2); ?></small>
                                    <?php } ?>
                                </td>

                                <!-- EXISTENCIAS -->
                                <td><?php echo (int) $fila["existencias"]; ?></td>

                                <!-- ESTADO -->
                                <td><?php echo $fila["activo"] ? "Disponible" : "Inactivo"; ?></td>

                                <!-- EDITAR -->
                                <td class="columna-accion">
                                    <a href="editar_producto.php?id=<?php echo (int) $fila["id_producto"]; ?>" class="boton-editar">Editar</a>
                                </td>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr>
                            <td colspan="7" class="sin-productos">
                                <div style="font-size: 45px;">👗</div>
                                <strong>No hay prendas disponibles</strong>
                                <p>Agrega nuevas prendas o revisa las prendas agotadas.</p>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </section>
    </main>
</div>

<script src="../js/admin.js"></script>
</body>
</html>
