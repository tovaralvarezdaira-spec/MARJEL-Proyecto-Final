
<?php

require_once('conexionBD/conexion.php');

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nombre = trim($_POST["nombre"]);
    $correo = trim($_POST["correo"]);
    $telefono = trim($_POST["telefono"]);
    $password = $_POST["password"];
    $confirmar = $_POST["confirmar"];

    if ($password != $confirmar) {

        $mensaje = "Las contraseñas no coinciden.";

    } else {

        $consulta = $conexion->prepare(
            "SELECT id_usuario FROM usuarios WHERE correo = ?"
        );

        $consulta->bind_param("s", $correo);
        $consulta->execute();
        $resultado = $consulta->get_result();

        if ($resultado->num_rows > 0) {

            $mensaje = "Este correo ya está registrado.";

        } else {

            $hash = password_hash($password, PASSWORD_DEFAULT);

            $insertar = $conexion->prepare(
                "INSERT INTO usuarios (nombre, correo, contrasena, telefono)
                 VALUES (?, ?, ?, ?)"
            );

            $insertar->bind_param(
                "ssss",
                $nombre,
                $correo,
                $hash,
                $telefono
            );

            if ($insertar->execute()) {

                header("Location: login.php?registro=exitoso");
                exit();

            } else {

                $mensaje = "No fue posible crear la cuenta.";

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
    <title>Registro | MARJEL</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/normalize.css">
</head>

<body>

    <div class="aviso">MARJEL · ESTILO PARA CADA DÍA</div>

    <main class="contenedor">

        <div class="encabezado-pagina">
            <span class="etiqueta">Únete a MARJEL</span>
            <h1>Crear cuenta</h1>
            <p>Regístrate para conocer nuestra colección.</p>
        </div>

        <section class="seccion">

            <form class="formulario" method="POST">

                <div class="campo">
                    <label for="nombre">Nombre completo</label>
                    <input type="text" id="nombre" name="nombre"
                           required maxlength="100">
                </div>

                <div class="campo">
                    <label for="correo">Correo electrónico</label>
                    <input type="email" id="correo" name="correo"
                           required maxlength="150">
                </div>

                <div class="campo">
                    <label for="telefono">Teléfono</label>
                    <input type="tel" id="telefono" name="telefono">
                </div>

                <div class="campo">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password"
                           name="password" required minlength="8">
                </div>

                <div class="campo">
                    <label for="confirmar">Confirmar contraseña</label>
                    <input type="password" id="confirmar"
                           name="confirmar" required>
                </div>

                <button class="boton" type="submit">
                    Registrarme
                </button>

                <p>¿Ya tienes cuenta?
                    <a href="login.php">Inicia sesión</a>
                </p>

                <p><?php echo htmlspecialchars($mensaje); ?></p>

            </form>

        </section>

    </main>

</body>
</html>
