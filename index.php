<?php
session_start();

$archivoUsuarios = "datos/usuarios.json";
$usuarios = json_decode(file_get_contents($archivoUsuarios), true);

$error = "";

if ($_POST) {

    foreach ($usuarios as $u) {

        if (
            $u["usuario"] == $_POST["usuario"] &&
            password_verify($_POST["clave"], $u["clave"])
        ) {

            if ($u["estado"] == "activo") {

                $_SESSION["usuario"] = $u["usuario"];
                $_SESSION["rol"]     = $u["rol"];
                $_SESSION["nombre"]  = $u["nombre"] ?? $u["usuario"];

                header("Location: panel.php");
                exit;
            } else {
                $error = "Usuario inactivo";
            }
        }
    }

    if ($error == "") {
        $error = "Usuario o clave incorrectos";
    }
}

if (isset($_SESSION["usuario"])) {
    header("Location: panel.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>El Inmejorable | Acceso</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>

<body>

    <div class="caja-login">

        <h2>El Inmejorable</h2>

        <?php if ($error != ""): ?>
            <p style="color:red;"><?php echo $error; ?></p>
        <?php endif; ?>

        <form method="POST">

            <input type="text" name="usuario" placeholder="Usuario" required>

            <input type="password" name="clave" placeholder="Clave" required>

            <button type="submit">Ingresar</button>

        </form>

    </div>

</body>

</html>