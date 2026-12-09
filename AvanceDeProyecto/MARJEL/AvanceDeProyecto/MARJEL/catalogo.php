<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once "conexionBD/conexion.php";

// CLASIFICAR PRENDAS PARA LOS FILTROS DEL CATALOGO
function obtenerGrupoCatalogo($nombre, $categoria) {
    $texto = mb_strtolower($nombre . " " . $categoria, "UTF-8");
    if (preg_match('/vestido|conjunto|mono|enterizo/', $texto)) return "completo";
    if (preg_match('/pantal[oó]n|falda|short|jean|mezclilla|legging/', $texto)) return "inferior";
    if (preg_match('/blusa|camisa|playera|chamarra|sudadera|su[eé]ter|top|chaqueta/', $texto)) return "superior";
    return "otro";
}

$consultaProductos = null;
try {
    // CONSULTAR PRODUCTOS ACTIVOS CON EXISTENCIAS
    $consultaProductos = $conexion->query(
        "SELECT productos.id_producto,
                productos.nombre,
                productos.descripcion,
                productos.precio,
                productos.precio_anterior,
                productos.imagen,
                categorias.nombre AS categoria
         FROM productos
         LEFT JOIN categorias
         ON productos.id_categoria = categorias.id_categoria
         WHERE productos.activo = 1
         AND EXISTS (
             SELECT 1
             FROM producto_variantes
             WHERE producto_variantes.id_producto = productos.id_producto
             AND producto_variantes.existencias > 0
         )
         ORDER BY productos.id_producto DESC"
    );
} catch (mysqli_sql_exception $e) {
    error_log("Error en catálogo MARJEL: " . $e->getMessage());
    http_response_code(500);
    exit("No fue posible cargar el catálogo. Intenta más tarde.");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="MARJEL: tienda de ropa y moda.">
    <title>Catálogo | MARJEL</title>
    <link rel="stylesheet" href="css/normalize.css">
    <link rel="stylesheet" href="css/style.css?v=10">
</head>
<body>
    <div class="aviso">
        MARJEL · ESTILO PARA CADA DÍA
    </div>
    <header class="contenedor">
        <div class="barra">
            <a class="logo" href="index.php">
                MARJEL
            </a>
            <nav class="navegacion" aria-label="Menú principal">
                <a href="index.php">Inicio</a>
                <a href="catalogo.php" aria-current="page">Catálogo</a>
                <a href="ofertas.php">Ofertas</a>
                <a href="ubicacion.html">Ubicación</a>
                <a href="contacto.html">Contacto</a>
                <a href="login.php">Iniciar sesión</a>
            </nav>
        </div>
    </header>
    <main class="contenedor">
        <div class="encabezado-pagina">
            <span class="etiqueta">
                Conoce nuestras prendas
            </span>
            <h1>Catálogo</h1>
            <p>
                Una selección de básicos y prendas para cada ocasión.
            </p>
        </div>
        <section class="seccion">
            <div class="filtros">
                <div class="filtros__buscar">
                    <label for="buscador">Buscar prenda</label>
                    <input type="search" id="buscador" placeholder="Por ejemplo: vestido, negro, falda" autocomplete="off">
                </div>
                <div class="filtros__grupos" role="group" aria-label="Filtrar por tipo de prenda">
                    <button class="chip" type="button" data-filtro="todo" aria-pressed="true">Todo</button>
                    <button class="chip" type="button" data-filtro="superior" aria-pressed="false">Blusas y chamarras</button>
                    <button class="chip" type="button" data-filtro="inferior" aria-pressed="false">Pantalones y faldas</button>
                    <button class="chip" type="button" data-filtro="completo" aria-pressed="false">Vestidos y conjuntos</button>
                </div>
                <p class="filtros__estado" id="estado-filtros" aria-live="polite"></p>
            </div>
            <div class="grid">
                <?php if ($consultaProductos->num_rows > 0) { ?>
                    <?php while ($producto = $consultaProductos->fetch_assoc()) { ?>
                        <?php
                        // CONSULTAR TALLAS, COLORES Y EXISTENCIAS
                        $consultaVariantes = $conexion->prepare(
                            "SELECT talla, color, SUM(existencias) AS existencias
                             FROM producto_variantes
                             WHERE id_producto = ?
                             GROUP BY talla, color
                             ORDER BY talla"
                        );
                        $consultaVariantes->bind_param(
                            "i",
                            $producto["id_producto"]
                        );
                        $consultaVariantes->execute();
                        $resultadoVariantes = $consultaVariantes->get_result();
                        $tallas = [];
                        $colores = [];
                        $stock = 0;
                        while ($variante = $resultadoVariantes->fetch_assoc()) {
                            $tallas[] = $variante["talla"];
                            $colores[] = $variante["color"];
                            $stock += (int) $variante["existencias"];
                        }
                        $consultaVariantes->close();
                        $tallas = array_unique($tallas);
                        $colores = array_unique($colores);
                        $categoria = $producto["categoria"] ?? "Sin categoría";
                        $grupo = obtenerGrupoCatalogo($producto["nombre"], $categoria);
                        ?>
                        <article class="tarjeta" data-grupo="<?php echo htmlspecialchars($grupo, ENT_QUOTES, 'UTF-8'); ?>">
                            <a href="detalle_producto.php?id=<?php echo (int) $producto["id_producto"]; ?>" class="enlace-detalle">&#x20;
                                <div class="foto">
                                    <?php
                                    $imagen = basename((string) $producto["imagen"]);
                                    if (
                                        !empty($imagen) &&
                                        preg_match('/\A[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)\z/i', $imagen)
                                    ) {
                                    ?>
                                        <img
                                            src="img/<?php echo rawurlencode($imagen); ?>"
                                            alt="<?php echo htmlspecialchars($producto["nombre"], ENT_QUOTES, 'UTF-8'); ?>"
                                            loading="lazy"
                                            decoding="async">
                                    <?php } else { ?>
                                        <span>Sin fotografía</span>
                                    <?php } ?>
                                </div>
                                <h3>
                                    <?php echo htmlspecialchars($producto["nombre"], ENT_QUOTES, 'UTF-8'); ?>
                                </h3>
                                <p>
                                    <?php echo htmlspecialchars(
                                        $producto["categoria"] ?? "Sin categoría",
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>
                                    <?php if (count($colores) > 0) { ?>
                                        · Color:
                                        <?php echo htmlspecialchars(
                                            implode(", ", $colores),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>
                                    <?php } ?>
                                </p>
                                <p>
                                    Tallas:
                                    <?php if (count($tallas) > 0) { ?>
                                        <?php echo htmlspecialchars(
                                            implode(", ", $tallas),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>
                                    <?php } else { ?>
                                        No disponibles
                                    <?php } ?>
                                </p>
                                <p class="precio">
                                    <?php if ($producto["precio_anterior"] !== null) { ?>
                                        <span class="precio-anterior">
                                            $<?php echo number_format(
                                                (float) $producto["precio_anterior"],
                                                2
                                            ); ?>
                                        </span>
                                    <?php } ?>
                                    $<?php echo number_format(
                                        (float) $producto["precio"],
                                        2
                                    ); ?>
                                    MXN
                                </p>
                                <p class="disponibilidad">
                                    Disponible
                                </p>
                            </a>
                        </article>
                    <?php } ?>
                <?php } else { ?>
                    <div class="catalogo-vacio">
                        <h2>Próximamente nuevas prendas</h2>
                        <p>
                            Estamos preparando nuestro catálogo MARJEL.
                            Vuelve pronto para conocer nuestras prendas.
                        </p>
                    </div>
                <?php } ?>
            </div>
            <p class="sin-resultados" hidden>
                No encontramos nada con esa búsqueda. Prueba con otra palabra o
                <button class="limpiar-filtros" type="button">quita los filtros</button>.
            </p>
            <p class="aviso-formulario">
                Consulta la disponibilidad de nuestras prendas.
            </p>
        </section>
    </main>
    <footer class="footer">
        <div class="contenedor barra">
            <a class="logo" href="index.php">
                MARJEL
            </a>
            <div>
                <p>
                    Tienda de ropa MARJEL
                </p>
                <p>
                    Prendas y precios sujetos a disponibilidad.
                </p>
            </div>
        </div>
    </footer>
    <script src="js/script.js"></script>
</body>
</html>