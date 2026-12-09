
<?php

require_once __DIR__ . "/conexionBD/conexion.php";

// CONSULTAR PRODUCTOS QUE TIENEN OFERTA
$consultaOfertas = $conexion->query(
    "SELECT id_producto, nombre, descripcion, precio,
            precio_anterior, imagen
     FROM productos
     WHERE precio_anterior IS NOT NULL
     AND precio_anterior > precio
     AND activo = 1
     AND EXISTS (
         SELECT 1
         FROM producto_variantes pv
         WHERE pv.id_producto = productos.id_producto
         AND pv.existencias > 0
     )
     ORDER BY id_producto DESC"
);

// COMPROBAR SI LA CONSULTA FUNCIONO
if (!$consultaOfertas) {
    die("Error al consultar las ofertas: " . $conexion->error);
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="MARJEL: tienda de ropa y moda. Encuentra nuestras mejores ofertas.">

    <title>Ofertas | MARJEL</title>

    <link rel="stylesheet" href="css/normalize.css">
    <link rel="stylesheet" href="css/style.css">

</head>

<body>

    <!-- AVISO SUPERIOR -->

    <div class="aviso">
        MARJEL · ESTILO PARA CADA DÍA
    </div>


    <!-- ENCABEZADO -->

    <header class="contenedor">

        <div class="barra">

            <a class="logo" href="index.php">
                MARJEL
            </a>

            <nav class="navegacion" aria-label="Menú principal">

                <a href="index.php">Inicio</a>

                <a href="catalogo.php">Catálogo</a>

                <a href="ofertas.php" aria-current="page">Ofertas</a>

                <a href="ubicacion.html">Ubicación</a>

                <a href="contacto.html">Contacto</a>

                <a href="login.php">Iniciar sesión</a>

            </nav>

        </div>

    </header>


    <!-- CONTENIDO PRINCIPAL -->

    <main class="contenedor">

        <!-- TITULO DE LA PAGINA -->

        <div class="encabezado-pagina">

            <span class="etiqueta">
                Oportunidades especiales
            </span>

            <h1>Ofertas</h1>

            <p>
                Encuentra nuestras prendas con precios especiales.
            </p>

        </div>


        <!-- PRODUCTOS EN OFERTA -->

        <section class="seccion">

            <div class="grid">

                <?php if ($consultaOfertas->num_rows > 0) { ?>

                    <?php while ($producto = $consultaOfertas->fetch_assoc()) { ?>

                        <!-- ENLACE AL DETALLE DEL PRODUCTO -->

                        <a
                            href="detalle_producto.php?id=<?php echo (int)$producto['id_producto']; ?>"
                            style="display:block; color:inherit; text-decoration:none;">

                            <article class="tarjeta">

                                <!-- FOTOGRAFIA -->

                                <div class="foto">

                                    <img
                                        src="img/<?php echo htmlspecialchars($producto['imagen']); ?>"
                                        alt="<?php echo htmlspecialchars($producto['nombre']); ?>">

                                </div>


                                <!-- NOMBRE DEL PRODUCTO -->

                                <h3>
                                    <?php echo htmlspecialchars($producto['nombre']); ?>
                                </h3>


                                <!-- DESCRIPCION -->

                                <p>
                                    <?php echo htmlspecialchars($producto['descripcion'] ?? ""); ?>
                                </p>


                                <!-- PRECIOS -->

                                <p>

                                    <span class="precio-anterior">
                                        $<?php echo number_format($producto['precio_anterior'], 2); ?>
                                    </span>

                                    <span class="precio">
                                        $<?php echo number_format($producto['precio'], 2); ?> MXN
                                    </span>

                                </p>

                            </article>

                        </a>

                    <?php } ?>

                <?php } else { ?>

                    <!-- CUANDO NO EXISTEN OFERTAS -->

                    <div class="caja">

                        <h2>Por el momento no hay ofertas</h2>

                        <p>
                            Estamos preparando nuevas promociones.
                            Regresa pronto para conocer nuestros descuentos.
                        </p>

                        <a href="catalogo.php" class="boton">
                            Explorar catálogo
                        </a>

                    </div>

                <?php } ?>

            </div>

        </section>


        <!-- SECCION INFERIOR -->

        <section class="seccion">

            <div class="contenido-dos-columnas">

                <div class="caja">

                    <span class="etiqueta">
                        Tu estilo, tu elección
                    </span>

                    <h2>Conoce toda la colección</h2>

                    <p>
                        Además de nuestras ofertas, puedes consultar
                        el resto de las prendas disponibles en MARJEL.
                    </p>

                    <a class="boton" href="catalogo.php">
                        Ir al catálogo
                    </a>

                </div>

                <div class="foto foto--ancha">

                    <img
                        src="img/winter.png"
                        alt="Colección de ropa">

                </div>

            </div>

        </section>

    </main>


    <!-- PIE DE PAGINA -->

    <footer class="footer">

        <div class="contenedor barra">

            <a class="logo" href="index.php">
                MARJEL
            </a>

            <div>

                <p>
                    MARJEL · Estilo para cada día
                </p>

            </div>

        </div>

    </footer>

    <script src="js/script.js"></script>

</body>

</html>
