
<?php

ini_set('session.use_strict_mode', 1);
ini_set('session.use_only_cookies', 1);

$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $https,
    'httponly' => true,
    'samesite' => 'Strict'
]);

session_start();

header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Cache-Control: no-store, no-cache, must-revalidate");

require_once('conexionBD/conexion.php');

$mensaje = "";
$correo = "";

// Token de seguridad CSRF
if (empty($_SESSION["token"])) {
    $_SESSION["token"] = bin2hex(random_bytes(32));
}

// Limitar intentos de inicio de sesión
if (!isset($_SESSION["intentos"])) {
    $_SESSION["intentos"] = 0;
    $_SESSION["ultimo_intento"] = time();
}

if (time() - $_SESSION["ultimo_intento"] > 900) {
    $_SESSION["intentos"] = 0;
    $_SESSION["ultimo_intento"] = time();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $correo = trim($_POST["correo"] ?? "");
    $password = $_POST["password"] ?? "";
    $token = $_POST["token"] ?? "";

    if (!hash_equals($_SESSION["token"], $token)) {

        $mensaje = "Solicitud no válida. Actualiza la página.";

    } elseif ($_SESSION["intentos"] >= 5) {

        $mensaje = "Demasiados intentos. Espera 15 minutos.";

    } elseif (
        !filter_var($correo, FILTER_VALIDATE_EMAIL) ||
        strlen($correo) > 254 ||
        strlen($password) > 1024
    ) {

        $_SESSION["intentos"]++;
        $mensaje = "Correo o contraseña incorrectos.";

    } else {

        try {

            // Consultar únicamente los datos necesarios
            $consulta = $conexion->prepare(
                "SELECT id_usuario, nombre, correo, contrasena, rol
                 FROM usuarios
                 WHERE correo = ?
                 LIMIT 1"
            );

            // Enviar el correo como parámetro seguro
            $consulta->bind_param("s", $correo);

            $consulta->execute();

            $resultado = $consulta->get_result();

            if ($resultado->num_rows === 1) {

                $usuario = $resultado->fetch_assoc();

                if (password_verify($password, $usuario["contrasena"])) {

                    // Evitar fijación de sesión
                    session_regenerate_id(true);

                    // Reiniciar intentos
                    $_SESSION["intentos"] = 0;
                    $_SESSION["ultimo_intento"] = time();

                    // Crear nueva sesión
                    $_SESSION["id_usuario"] = $usuario["id_usuario"];
                    $_SESSION["nombre"] = $usuario["nombre"];
                    $_SESSION["rol"] = $usuario["rol"];

                    // Renovar token CSRF
                    $_SESSION["token"] = bin2hex(random_bytes(32));

                    $consulta->close();

                    if ($usuario["rol"] === "admin") {

                        header("Location: admin/dashboard.php");
                        exit();

                    } else {

                        header("Location: index.php");
                        exit();

                    }

                }

            }

            // Mensaje genérico para no revelar usuarios existentes
            $_SESSION["intentos"]++;
            $mensaje = "Correo o contraseña incorrectos.";

            $consulta->close();

        } catch (mysqli_sql_exception $e) {

            // No mostrar errores internos ni datos de la BD
            error_log("Error en inicio de sesión: " . $e->getMessage());

            $mensaje = "No fue posible iniciar sesión. Intenta más tarde.";

        }

    }

}

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Iniciar sesión | MARJEL</title>

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/normalize.css">
</head>

<body>

    <div class="aviso">MARJEL · ESTILO PARA CADA DÍA</div>
    
    <!-- MENU DE NAVEGACION -->
    <header class="contenedor">

        <div class="barra">

            <nav class="navegacion" aria-label="Menú principal">

                <a href="index.php">Inicio</a>

                <a href="catalogo.php">Catálogo</a>

                <a href="ofertas.php">Ofertas</a>

                <a href="ubicacion.html">Ubicación</a>

                <a href="contacto.html">Contacto</a>

                <a href="login.php" aria-current="page">Iniciar sesión</a>

            </nav>

        </div>

    </header>

    <main class="contenedor">

        <div class="encabezado-pagina">
            <span class="etiqueta">Bienvenido de nuevo</span>
            <h1>Iniciar sesión</h1>
            <p>Ingresa a tu cuenta MARJEL.</p>
        </div>

        <section class="seccion">

            <form class="formulario" method="POST" action="">

                <input type="hidden" name="token"
                       value="<?php echo htmlspecialchars($_SESSION["token"], ENT_QUOTES, 'UTF-8'); ?>">

                <div class="campo">
                    <label for="correo">Correo electrónico</label>

                    <input
                        type="email"
                        id="correo"
                        name="correo"
                        maxlength="254"
                        value="<?php echo htmlspecialchars($correo, ENT_QUOTES, 'UTF-8'); ?>"
                        autocomplete="username"
                        required
                    >
                </div>

                <div class="campo">
                    <label for="password">Contraseña</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        maxlength="1024"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button class="boton" type="submit">
                    Iniciar sesión
                </button>

                <p>
                    ¿Todavía no tienes cuenta?
                    <a href="registro.php">Regístrate aquí</a>
                </p>

                <?php if (isset($_GET["registro"])) { ?>
                    <p>Tu cuenta fue creada correctamente. Inicia sesión.</p>
                <?php } ?>

                <?php if (!empty($mensaje)) { ?>
                    <p role="alert">
                        <?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                <?php } ?>

            </form>

        </section>

    </main>

</body>
</html>
