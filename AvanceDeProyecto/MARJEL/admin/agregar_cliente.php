<?php

require_once "proteger.php";
require_once "../conexionBD/conexion.php";
$error = "";
$mensaje = "";
$nombre = "";
$telefono = "";
$correo = "";
$notas = "";

// GUARDAR CLIENTE

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = trim($_POST["nombre"] ?? "");
    $telefono = trim($_POST["telefono"] ?? "");
    $correo = trim($_POST["correo"] ?? "");
    $notas = trim($_POST["notas"] ?? "");
    if ($nombre === "" || $correo === "") {
        $error = "Es necesario ingresar el nombre y el correo electrónico.";
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = "Ingresa un correo electrónico válido.";
    } else {
        $consulta = $conexion->prepare(
            "INSERT INTO clientes
            (nombre, correo, telefono, notas)
            VALUES (?, ?, ?, ?)"
        );
        $consulta->bind_param(
            "ssss",
            $nombre,
            $correo,
            $telefono,
            $notas
        );
        if ($consulta->execute()) {
            $idCliente = $conexion->insert_id;
            header(
                "Location: clientes.php?id=" .
                $idCliente . "&nuevo=1"
            );
            exit();
        } else {
            $error = "No se pudo guardar el cliente: " . $conexion->error;
        }
        $consulta->close();
    }
}

// DATOS DEL ADMINISTRADOR

$nombreAdmin = $_SESSION["nombre"] ?? "Administración";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agregar cliente | MARJEL</title>
    <link rel="stylesheet" href="../css/normalize.css?v=2">
    <link rel="stylesheet" href="../css/style_privado.css?v=3">
</head>
<body>
<div class="agregar-cliente-layout">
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
        </nav>
    </aside>
    <main class="agregar-cliente-contenido">
        <header class="agregar-cliente-topbar">
            <div>MARJEL <span>/</span> Clientes</div>
            <div class="agregar-cliente-sesion"><span></span> Sesión activa</div>
        </header>
        <section class="agregar-cliente-encabezado">
            <small>Agregar un cliente para vincular sus compras</small>
            <h1>Agregar cliente</h1>
            <p>Registra datos de contacto para asociar las ventas a su información.</p>
        </section>
        <?php if ($error !== "") { ?>
            <div class="agregar-cliente-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php } ?>
        <section class="agregar-cliente-distribucion">
            <div class="agregar-cliente-panel">
                <h2>Datos del cliente</h2>
                <form method="POST">
                    <div class="agregar-cliente-campos">
                        <div class="agregar-cliente-campo">
                            <label for="nombre">Nombre completo</label>
                            <input
                                type="text"
                                id="nombre"
                                name="nombre"
                                maxlength="100"
                                placeholder="Nombre del cliente"
                                value="<?php echo htmlspecialchars($nombre); ?>"
                                required>
                        </div>
                        <div class="agregar-cliente-campo">
                            <label for="telefono">Teléfono de contacto</label>
                            <input
                                type="text"
                                id="telefono"
                                name="telefono"
                                maxlength="20"
                                placeholder="Ej. 786 136 26 69"
                                value="<?php echo htmlspecialchars($telefono); ?>">
                        </div>
                        <div class="agregar-cliente-campo campo-completo">
                            <label for="correo">Correo electrónico</label>
                            <input
                                type="email"
                                id="correo"
                                name="correo"
                                maxlength="150"
                                placeholder="correo@ejemplo.com"
                                value="<?php echo htmlspecialchars($correo); ?>"
                                required>
                        </div>
                        <div class="agregar-cliente-campo campo-completo">
                            <label for="notas">Notas (opcional)</label>
                            <textarea
                                id="notas"
                                name="notas"
                                rows="3"
                                placeholder="Preferencias de contacto o tallas"><?php echo htmlspecialchars($notas); ?></textarea>
                        </div>
                    </div>
                    <div class="agregar-cliente-aviso">
                        <strong>Registro de cliente</strong>
                        <p>Sus compras, abonos y saldo pendiente aparecerán en su historial.</p>
                    </div>
                    <div class="agregar-cliente-botones">
                        <a href="clientes.php" class="boton-cancelar">Cancelar</a>
                        <button type="submit" class="boton-guardar-cliente">Guardar cliente</button>
                    </div>
                </form>
            </div>
            <aside class="agregar-cliente-informacion">
                <h2>Cada cliente, claro y ordenado</h2>
                <p>Consulta después sus compras, abonos y saldo pendiente.</p>
            </aside>
        </section>
    </main>
</div>
</body>
</html>
