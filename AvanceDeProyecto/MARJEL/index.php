
<?php

require_once __DIR__ . "/conexionBD/conexion.php";

// CONSULTAR CATEGORIAS QUE TIENEN PRODUCTOS ACTIVOS
$consultaCategorias = $conexion->query(
    "SELECT DISTINCT c.id_categoria, c.nombre
     FROM categorias c
     INNER JOIN productos p
     ON c.id_categoria = p.id_categoria
     WHERE p.activo = 1
     AND EXISTS (
         SELECT 1
         FROM producto_variantes pv
         WHERE pv.id_producto = p.id_producto
         AND pv.existencias > 0
     )
     ORDER BY c.nombre"
);

if (!$consultaCategorias) {
    die("Error al consultar categorias: " . $conexion->error);
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="MARJEL: tienda de ropa y moda.">

    <title>Inicio | MARJEL</title>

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


            <!-- LOGO -->

            <a class="logo" href="index.php">
                MARJEL
            </a>


            <!-- NAVEGACION -->

            <nav class="navegacion" aria-label="Menú principal">

                <a href="index.php" aria-current="page">Inicio</a>

                <a href="catalogo.php">Catálogo</a>

                <a href="ofertas.php">Ofertas</a>

                <a href="ubicacion.html">Ubicación</a>

                <a href="contacto.html">Contacto</a>

                <a href="login.php">Iniciar sesión</a>

            </nav>

        </div>

    </header>


    <!-- FONDO OSCURO -->

    <div
        class="fondo-filtros"
        id="fondoFiltros">
    </div>


    <!-- MENU DESPLEGABLE SUPERIOR IZQUIERDO -->

    <aside
        class="menu-filtros"
        id="menuFiltros"
        aria-label="Filtros por categoría">

        <div class="filtros-encabezado">

            <h2>Filtrar prendas</h2>

            <button
                type="button"
                id="cerrarFiltros"
                aria-label="Cerrar filtros">

                ✕

            </button>

        </div>


        <p>
            Selecciona una categoría para explorar nuestras prendas.
        </p>


        <!-- CATEGORIAS DINAMICAS DE MARIA DB -->

        <div class="lista-filtros">

            <?php

            if ($consultaCategorias->num_rows > 0) {

                while ($categoria = $consultaCategorias->fetch_assoc()) {

            ?>

                <a href="#categoria-<?php echo (int)$categoria['id_categoria']; ?>">

                    <?php echo htmlspecialchars($categoria['nombre']); ?>

                    <span>›</span>

                </a>

            <?php

                }

            } else {

            ?>

                <p>Actualmente no hay categorías disponibles.</p>

            <?php

            }

            ?>

        </div>


        <div class="filtros-pie">

            <p>MARJEL · Estilo para cada día</p>

        </div>

    </aside>


    <!-- CONTENIDO PRINCIPAL -->

    <main>


        <!-- PORTADA -->

        <section class="portada">

            <div class="portada__texto">

                <span class="etiqueta">
                    Nueva temporada
                </span>

                <h1>
                    Viste como te gusta sentirte
                </h1>

                <p>
                    Prendas sencillas, cómodas y con estilo
                    para acompañarte todos los días.
                </p>

                <a href="catalogo.php" class="boton">
                    Ver catálogo
                </a>

            </div>


            <div class="foto foto--portada">

                <img
                    src="img/ropa1.png"
                    alt="Portada MARJEL">

            </div>

        </section>



        <!-- CATEGORIAS Y PRODUCTOS DINAMICOS -->

        <section class="contenedor seccion">

            <div class="titulo-seccion">

                <span class="etiqueta">
                    Descubre MARJEL
                </span>

                <h2>Nuestras categorías</h2>

                <p>
                    Encuentra las prendas que van contigo.
                </p>

            </div>


            <?php

            // CONSULTAR NUEVAMENTE LAS CATEGORIAS

            $consultaCategorias = $conexion->query(
                "SELECT DISTINCT c.id_categoria, c.nombre
                 FROM categorias c
                 INNER JOIN productos p
                 ON c.id_categoria = p.id_categoria
                 WHERE p.activo = 1
                 AND EXISTS (
                     SELECT 1
                     FROM producto_variantes pv
                     WHERE pv.id_producto = p.id_producto
                     AND pv.existencias > 0
                 )
                 ORDER BY c.nombre"
            );

            if (!$consultaCategorias) {
                die("Error al consultar categorias: " . $conexion->error);
            }


            if ($consultaCategorias->num_rows > 0) {

                while ($categoria = $consultaCategorias->fetch_assoc()) {

                    $idCategoria = (int)$categoria['id_categoria'];


                    // CONSULTAR PRODUCTOS DE CADA CATEGORIA

                    $consultaProductos = $conexion->query(
                        "SELECT id_producto, nombre, descripcion, precio,
                                precio_anterior, imagen
                         FROM productos
                         WHERE id_categoria = $idCategoria
                         AND activo = 1
                         AND EXISTS (
                             SELECT 1
                             FROM producto_variantes pv
                             WHERE pv.id_producto = productos.id_producto
                             AND pv.existencias > 0
                         )
                         ORDER BY id_producto DESC"
                    );


                    if (!$consultaProductos) {
                        die("Error al consultar productos: " . $conexion->error);
                    }

            ?>


                <!-- SECCION DE CATEGORIA -->

                <section
                    class="seccion categoria-inicio"
                    id="categoria-<?php echo $idCategoria; ?>">


                    <div class="titulo-seccion">

                        <h2>
                            <?php echo htmlspecialchars($categoria['nombre']); ?>
                        </h2>

                    </div>


                    <div class="grid">


                        <?php while ($producto = $consultaProductos->fetch_assoc()) { ?>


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


                                    <!-- NOMBRE -->

                                    <h3>
                                        <?php echo htmlspecialchars($producto['nombre']); ?>
                                    </h3>


                                    <!-- DESCRIPCION -->

                                    <p>
                                        <?php echo htmlspecialchars($producto['descripcion'] ?? ""); ?>
                                    </p>


                                    <!-- PRECIOS -->

                                    <p>

                                        <?php if ($producto['precio_anterior'] !== null) { ?>

                                            <span class="precio-anterior">

                                                $<?php echo number_format($producto['precio_anterior'], 2); ?>

                                            </span>

                                        <?php } ?>


                                        <span class="precio">

                                            $<?php echo number_format($producto['precio'], 2); ?> MXN

                                        </span>

                                    </p>


                                </article>


                            </a>


                        <?php } ?>


                    </div>

                </section>


            <?php

                }

            } else {

            ?>


                <div class="caja">

                    <h2>Aún no hay productos disponibles</h2>

                    <p>
                        Estamos preparando nuestra colección.
                        Regresa pronto para conocer las prendas de MARJEL.
                    </p>

                </div>


            <?php

            }

            ?>

        </section>



        <!-- SECCION DE OFERTAS -->

        <section class="contenedor seccion">

            <div class="contenido-dos-columnas">

                <div class="foto foto--ancha">

                    <img
                        src="img/winter.png"
                        alt="Colección MARJEL">

                </div>


                <div>

                    <span class="etiqueta">
                        Selección especial
                    </span>

                    <h2>
                        Encuentra tu próximo favorito
                    </h2>

                    <p>
                        Conoce nuestras piezas seleccionadas
                        y aprovecha las ofertas de temporada.
                    </p>

                    <a
                        href="ofertas.php"
                        class="boton boton--claro">

                        Ver ofertas

                    </a>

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

                <p>MARJEL</p>

                <p>
                    Las prendas y los precios pueden variar por temporada.
                </p>

            </div>

        </div>

    </footer>



    <!-- JAVASCRIPT -->

    <script src="js/script.js"></script>

</body>

</html>
