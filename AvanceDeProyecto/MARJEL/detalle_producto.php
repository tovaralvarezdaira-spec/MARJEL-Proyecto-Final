<?php

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_once "conexionBD/conexion.php";

// OBTENER ID DEL PRODUCTO
$idProducto = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$idProducto || $idProducto <= 0) {
    http_response_code(404);
    exit("Producto no encontrado.");
}

// CONSULTAR PRODUCTO
$consulta = $conexion->prepare(
    "SELECT
        p.id_producto,
        p.nombre,
        p.descripcion,
        p.precio,
        p.precio_anterior,
        p.imagen,
        c.nombre AS categoria
     FROM productos p
     LEFT JOIN categorias c
        ON p.id_categoria = c.id_categoria
     WHERE p.id_producto = ?
     AND p.activo = 1
     LIMIT 1"
);

$consulta->bind_param("i", $idProducto);
$consulta->execute();
$resultado = $consulta->get_result();
$producto = $resultado->fetch_assoc();
$consulta->close();

if (!$producto) {
    http_response_code(404);
    exit("La prenda no está disponible.");
}

// CONSULTAR SOLAMENTE VARIANTES CON EXISTENCIAS
$consultaVariantes = $conexion->prepare(
    "SELECT talla, color, existencias
     FROM producto_variantes
     WHERE id_producto = ?
     AND existencias > 0
     ORDER BY color, talla"
);

$consultaVariantes->bind_param("i", $idProducto);
$consultaVariantes->execute();
$resultadoVariantes = $consultaVariantes->get_result();

$variantes = [];

while ($fila = $resultadoVariantes->fetch_assoc()) {
    $variantes[] = $fila;
}

$consultaVariantes->close();

// OBTENER COLORES DISPONIBLES
$colores = [];

foreach ($variantes as $variante) {
    if (!in_array($variante["color"], $colores, true)) {
        $colores[] = $variante["color"];
    }
}

// VALIDAR FOTOGRAFIA
$imagen = basename((string) $producto["imagen"]);
$imagenValida = !empty($imagen) &&
    preg_match('/\A[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)\z/i', $imagen);

// COLORES PARA LOS CIRCULOS

function colorVisual($color) {
    $nombre = str_replace("\xC2\xA0", " ", $color);
    $nombre = strtolower(trim($nombre));
    $nombre = preg_replace('/\s+/', ' ', $nombre);

    $coloresVisuales = [
    // Básicos
    "negro" => "#303033",
    "negra" => "#303033",
    "blanco" => "#ffffff",
    "blanca" => "#ffffff",
    "gris" => "#858585",
    "gris claro" => "#d3d3d3",
    "gris oscuro" => "#555555",
    "plata" => "#c0c0c0",

    // Rojos
    "rojo" => "#a8323e",
    "roja" => "#a8323e",
    "rojo oscuro" => "#800020",
    "vino" => "#713047",
    "borgoña" => "#713047",
    "guinda" => "#800020",
    "cereza" => "#b22222",
    "coral" => "#ff7f50",

    // Rosas
    "rosa" => "#d99cae",
    "rosa palo" => "#d8a0a8",
    "rosa pastel" => "#f4c2c2",
    "rosa mexicano" => "#e4007c",
    "fucsia" => "#ff00ff",
    "magenta" => "#c71585",

    // Azules
    "azul" => "#344f79",
    "azul marino" => "#202d46",
    "azul cielo" => "#87ceeb",
    "azul rey" => "#4169e1",
    "azul pastel" => "#aec6cf",
    "azul turquesa" => "#40e0d0",
    "celeste" => "#87ceeb",
    "turquesa" => "#40e0d0",
    "mezclilla" => "#718da9",
    "denim" => "#718da9",

    // Verdes
    "verde" => "#55785c",
    "verde olivo" => "#808000",
    "verde militar" => "#4b5320",
    "verde botella" => "#006a4e",
    "verde esmeralda" => "#50c878",
    "verde menta" => "#98ff98",
    "verde pastel" => "#b7d7b0",
    "verde limón" => "#bfff00",
    "verde oscuro" => "#006400",

    // Amarillos y naranjas
    "amarillo" => "#e1c45e",
    "amarillo pastel" => "#fdfd96",
    "mostaza" => "#c9a227",
    "dorado" => "#d4af37",
    "oro" => "#d4af37",
    "naranja" => "#ed8b23",
    "naranja quemado" => "#cc5500",
    "durazno" => "#ffcba4",
    "melón" => "#f4a460",

    // Cafés y neutros
    "cafe" => "#76513d",
    "café" => "#76513d",
    "chocolate" => "#5c3317",
    "marrón" => "#76513d",
    "camel" => "#c19a6b",
    "caramelo" => "#b87333",
    "beige" => "#c2b18b",
    "arena" => "#c2b18b",
    "crema" => "#fffdd0",
    "marfil" => "#fffff0",
    "hueso" => "#e8e3d5",
    "champagne" => "#f7e7ce",
    "taupe" => "#483c32",

    // Morados y lilas
    "morado" => "#800080",
    "morado oscuro" => "#4b0082",
    "lila" => "#a99abb",
    "lavanda" => "#e6e6fa",
    "violeta" => "#8f00ff",
    "purpura" => "#800080",
    "púrpura" => "#800080",
    "ciruela" => "#8e4585",

    // Otros
    "transparente" => "#eeeeee"
    ];

    return $coloresVisuales[$nombre] ?? "#b7aaa0";
}


$nombreSeguro = htmlspecialchars($producto["nombre"], ENT_QUOTES, "UTF-8");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="Detalle de producto MARJEL.">
    <title><?php echo $nombreSeguro; ?> | MARJEL</title>

    <link rel="stylesheet" href="css/normalize.css?v=3">
    <link rel="stylesheet" href="css/style.css?v=3">
    <link rel="stylesheet" href="css/detalle_producto.css?v=3">
</head>

<body class="pagina-detalle">

    <main class="detalle-marco">

        <section class="detalle-tarjeta">

            <!-- ENCABEZADO DE LA FICHA -->
            <header class="detalle-cabecera">
                <a href="catalogo.php" class="detalle-volver" aria-label="Volver al catálogo">
                    ‹
                </a>

                <a href="index.php" class="detalle-logo">MARJEL</a>

                <button class="detalle-favorito" type="button" aria-label="Agregar a favoritos">
                    ♡
                </button>
            </header>

            <!-- FOTOGRAFÍA -->
            <div class="detalle-foto">
                <?php if ($imagenValida) { ?>
                    <img
                        src="img/<?php echo rawurlencode($imagen); ?>"
                        alt="<?php echo $nombreSeguro; ?>">
                <?php } else { ?>
                    <div class="detalle-sin-foto">Sin fotografía disponible</div>
                <?php } ?>

                <?php if (count($variantes) > 0) { ?>
                    <span class="detalle-etiqueta-disponible">DISPONIBLE</span>
                <?php } else { ?>
                    <span class="detalle-etiqueta-agotada">AGOTADA</span>
                <?php } ?>
            </div>

            <!-- INFORMACIÓN DEL PRODUCTO -->
            <div class="detalle-contenido">

                <span class="detalle-categoria">
                    <?php echo htmlspecialchars($producto["categoria"] ?? "MARJEL", ENT_QUOTES, "UTF-8"); ?>
                </span>

                <h1><?php echo $nombreSeguro; ?></h1>

                <div class="detalle-precio">
                    <?php if ($producto["precio_anterior"] !== null && (float)$producto["precio_anterior"] > (float)$producto["precio"]) { ?>
                        <span class="detalle-precio-anterior">
                            $<?php echo number_format((float)$producto["precio_anterior"], 2); ?>
                        </span>
                    <?php } ?>

                    <strong>
                        $<?php echo number_format((float)$producto["precio"], 2); ?> MXN
                    </strong>
                </div>

                <p class="detalle-descripcion">
                    <?php
                    echo !empty($producto["descripcion"])
                        ? nl2br(htmlspecialchars($producto["descripcion"], ENT_QUOTES, "UTF-8"))
                        : "Conoce esta prenda de nuestra colección MARJEL.";
                    ?>
                </p>

                <?php if (count($variantes) > 0) { ?>

                    <!-- SELECCIÓN DE COLOR -->
                    <div class="detalle-grupo">
                        <span class="detalle-etiqueta-opcion">
                            COLOR <span id="nombreColor"></span>
                        </span>

                        <div class="detalle-colores" id="coloresProducto">
                            <?php foreach ($colores as $indice => $color) { ?>
                                <button
                                    type="button"
                                    class="detalle-color <?php echo $indice === 0 ? "activo" : ""; ?>"
                                    data-color="<?php echo htmlspecialchars($color, ENT_QUOTES, "UTF-8"); ?>"
                                    style="--color-prenda: <?php echo colorVisual($color); ?>;"
                                    aria-label="<?php echo htmlspecialchars($color, ENT_QUOTES, "UTF-8"); ?>"
                                    title="<?php echo htmlspecialchars($color, ENT_QUOTES, "UTF-8"); ?>">
                                </button>
                            <?php } ?>
                        </div>
                    </div>

                    <!-- SELECCIÓN DE TALLA -->
                    <div class="detalle-grupo">
                        <span class="detalle-etiqueta-opcion">TALLAS DISPONIBLES</span>
                        <div class="detalle-tallas" id="tallasProducto"></div>
                    </div>

                    <a href="https://wa.me/527861362669?text=<?= urlencode('Hola, MARJEL. Me interesa el producto ' . $producto['nombre'] . '. ¿Podrían confirmarme su disponibilidad en tienda?') ?>"
                    class="detalle-boton"
                    target="_blank">
                        Preguntar por disponibilidad en tienda
                    </a>


                <?php } else { ?>

                    <p class="detalle-agotado">
                        Actualmente no hay existencias de esta prenda.
                    </p>

                <?php } ?>

                <p class="detalle-nota">
                    Venta y entrega en persona. MARJEL no realiza envíos.
                </p>

            </div>
        </section>

    </main>

    <script>
        const variantes = <?php echo json_encode(
            $variantes,
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
        ); ?>;

        const nombreProducto = <?php echo json_encode(
            $producto["nombre"],
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
        ); ?>;

        const botonesColor = document.querySelectorAll(".detalle-color");
        const contenedorTallas = document.getElementById("tallasProducto");
        const nombreColor = document.getElementById("nombreColor");
        const stockProducto = document.getElementById("stockProducto");
        const botonContacto = document.getElementById("botonContacto");

        let colorSeleccionado = "";
        let tallaSeleccionada = "";

        function actualizarTallas() {
            if (!contenedorTallas) {
                return;
            }

            contenedorTallas.innerHTML = "";

            const disponibles = variantes.filter(function(variante) {
                return variante.color === colorSeleccionado &&
                    Number(variante.existencias) > 0;
            });

            disponibles.forEach(function(variante, indice) {
                const boton = document.createElement("button");
                boton.type = "button";
                boton.className = "detalle-talla" + (indice === 0 ? " activo" : "");
                boton.textContent = variante.talla;
                boton.dataset.talla = variante.talla;

                boton.addEventListener("click", function() {
                    document.querySelectorAll(".detalle-talla").forEach(function(item) {
                        item.classList.remove("activo");
                    });

                    boton.classList.add("activo");
                    tallaSeleccionada = variante.talla;
                    actualizarStock();
                });

                contenedorTallas.appendChild(boton);
            });

            tallaSeleccionada = disponibles.length > 0 ? disponibles[0].talla : "";
            actualizarStock();
        }

        function actualizarStock() {
            if (!stockProducto || !botonContacto) {
                return;
            }

            const variante = variantes.find(function(item) {
                return item.color === colorSeleccionado &&
                    item.talla === tallaSeleccionada;
            });

            if (variante) {
                stockProducto.textContent =
                    "Disponible · " + variante.existencias + " piezas";

                botonContacto.href =
                    "contacto.html?producto=" + encodeURIComponent(nombreProducto) +
                    "&color=" + encodeURIComponent(colorSeleccionado) +
                    "&talla=" + encodeURIComponent(tallaSeleccionada);
            } else {
                stockProducto.textContent = "No hay existencias para esta combinación.";
                botonContacto.href = "contacto.html";
            }
        }

        botonesColor.forEach(function(boton, indice) {
            boton.addEventListener("click", function() {
                botonesColor.forEach(function(item) {
                    item.classList.remove("activo");
                });

                boton.classList.add("activo");
                colorSeleccionado = boton.dataset.color;
                nombreColor.textContent = "· " + colorSeleccionado;
                actualizarTallas();
            });

            if (indice === 0) {
                colorSeleccionado = boton.dataset.color;
                nombreColor.textContent = "· " + colorSeleccionado;
            }
        });

        if (botonesColor.length > 0) {
            actualizarTallas();
        }

        const favorito = document.querySelector(".detalle-favorito");

        if (favorito) {
            favorito.addEventListener("click", function() {
                favorito.classList.toggle("seleccionado");
                favorito.textContent = favorito.classList.contains("seleccionado") ? "♥" : "♡";
            });
        }
    </script>

</body>
</html>
