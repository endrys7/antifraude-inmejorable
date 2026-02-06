<?php
session_start();

/* ===============================
   VALIDAR SESIÓN
================================ */
if (!isset($_SESSION["usuario"])) {
    header("Location: index.php");
    exit;
}

/* ===============================
   ARCHIVOS JSON
================================ */
$archivoUsuarios = "datos/usuarios.json";
$archivoCuentas  = "datos/cuentas.json";

/* ===============================
   CARGAR DATOS
================================ */
$usuarios = json_decode(file_get_contents($archivoUsuarios), true);
$cuentas  = json_decode(file_get_contents($archivoCuentas), true);

/* ===============================
   BUSCADOR GLOBAL
================================ */
$busqueda = $_GET["busqueda"] ?? "";
$resultados = [];

if ($busqueda != "") {
    foreach ($cuentas as $c) {
        foreach ($c as $valor) {
            if (stripos($valor, $busqueda) !== false) {
                $resultados[] = $c;
                break;
            }
        }
    }
} else {
    $resultados = $cuentas;
}


/* ===============================
   SEGURIDAD BÁSICA
================================ */
if (!is_array($usuarios)) {
    $usuarios = [];
}

if (!is_array($cuentas)) {
    $cuentas = [];
}

/* ===============================
   ADVERTENCIAS DE DUPLICADOS
================================ */
$advertencias = [];

/* ===============================
   GUARDAR CUENTA FRAUDULENTA
================================ */
if (isset($_POST["guardar_cuenta"])) {

    foreach ($cuentas as $c) {

        if ($c["cedula"] == $_POST["cedula"]) {
            $advertencias[] = "⚠️ La cédula ya está asociada a otra cuenta.";
        }

        if ($c["correo"] != "" && $c["correo"] == $_POST["correo"]) {
            $advertencias[] = "⚠️ El correo ya está asociado a otra cuenta.";
        }

        if ($c["telefono"] != "" && $c["telefono"] == $_POST["telefono"]) {
            $advertencias[] = "⚠️ El teléfono ya está asociado a otra cuenta.";
        }
    }

    $nuevaCuenta = [
        "id" => time(),
        "cuenta" => $_POST["cuenta"],
        "fecha_registro" => $_POST["fecha_registro"],
        "cedula" => $_POST["cedula"],
        "correo" => $_POST["correo"],
        "telefono" => $_POST["telefono"],
        "direccion" => $_POST["direccion"],
        "kyc" => $_POST["kyc"],
        "estatus" => $_POST["estatus"],
        "nivel" => $_POST["nivel"],
        "observacion" => $_POST["observacion"],
        "creado_por" => $_SESSION["usuario"],
        "historial" => []
    ];

    $cuentas[] = $nuevaCuenta;

    file_put_contents($archivoCuentas, json_encode($cuentas, JSON_PRETTY_PRINT));

    $_SESSION["advertencias"] = $advertencias;

    header("Location: panel.php");
    exit;
}


/* ===============================
   CREAR USUARIO
================================ */
if (isset($_POST["crear_usuario"])) {

    $nuevoUsuario = [
        "id" => time(),
        "nombre" => $_POST["nombre"],
        "usuario" => $_POST["nuevo_usuario"],
        "clave" => password_hash($_POST["nueva_clave"], PASSWORD_DEFAULT),
        "rol" => $_POST["rol"],
        "estado" => "activo"
    ];

    $usuarios[] = $nuevoUsuario;

    file_put_contents($archivoUsuarios, json_encode($usuarios, JSON_PRETTY_PRINT));

    header("Location: panel.php");
    exit;
}

/* ===============================
   CAMBIAR ESTADO DE USUARIO
================================ */
if (isset($_GET["cambiar_estado"]) && ($_SESSION["rol"] == "superadmin" || $_SESSION["rol"] == "admin")) {

    $id = $_GET["cambiar_estado"];

    foreach ($usuarios as &$u) {
        if ($u["id"] == $id) {
            $u["estado"] = ($u["estado"] == "activo") ? "inactivo" : "activo";
        }
    }

    file_put_contents($archivoUsuarios, json_encode($usuarios, JSON_PRETTY_PRINT));

    header("Location: panel.php");
    exit;
}

/* ===============================
   ELIMINAR CUENTA
================================ */
if (
    isset($_GET["eliminar_cuenta"]) &&
    ($_SESSION["rol"] == "admin" || $_SESSION["rol"] == "superadmin")
) {

    $idEliminar = $_GET["eliminar_cuenta"];

    foreach ($cuentas as $i => $c) {
        if ($c["id"] == $idEliminar) {
            unset($cuentas[$i]);
        }
    }

    $cuentas = array_values($cuentas);

    file_put_contents($archivoCuentas, json_encode($cuentas, JSON_PRETTY_PRINT));

    header("Location: panel.php");
    exit;
}

$cuentaEditar = null;

if (
    isset($_GET["editar_cuenta"]) &&
    in_array($_SESSION["rol"], ["operador", "admin", "superadmin"])
) {
    foreach ($cuentas as $c) {
        if ($c["id"] == $_GET["editar_cuenta"]) {
            $cuentaEditar = $c;
        }
    }
}

if (
    isset($_POST["actualizar_cuenta"]) &&
    in_array($_SESSION["rol"], ["operador", "admin", "superadmin"])
) {

    foreach ($cuentas as &$c) {

        if ($c["id"] == $_POST["id_editar"]) {

            $campos = [
                "cuenta",
                "fecha_registro",
                "cedula",
                "correo",
                "telefono",
                "direccion",
                "kyc",
                "estatus",
                "nivel",
                "observacion"
            ];

            foreach ($campos as $campo) {
                if ($c[$campo] != $_POST[$campo]) {

                    $c["historial"][] = [
                        "fecha" => date("Y-m-d H:i"),
                        "usuario" => $_SESSION["usuario"],
                        "nombre" => $_SESSION["nombre"] ?? $_SESSION["usuario"],
                        "campo" => $campo,
                        "antes" => $c[$campo],
                        "despues" => $_POST[$campo]
                    ];

                    $c[$campo] = $_POST[$campo];
                }
            }
        }
    }

    file_put_contents($archivoCuentas, json_encode($cuentas, JSON_PRETTY_PRINT));
    header("Location: panel.php");
    exit;
}

/* ===============================
   VER HISTORIAL
================================ */
if (isset($_GET["ver_historial"])) {

    $id = $_GET["ver_historial"];

    foreach ($cuentas as $c) {
        if ($c["id"] == $id) {

            if (empty($c["historial"])) {

                echo "<p>No hay cambios registrados.</p>";
            } else {

                foreach ($c["historial"] as $h) {

                    $nombreMostrar = "Desconocido";

                    // 1️⃣ Si el historial ya trae nombre
                    if (!empty($h["nombre"])) {
                        $nombreMostrar = $h["nombre"];
                    }
                    // 2️⃣ Si no, buscar el nombre real en usuarios.json
                    else {
                        foreach ($usuarios as $u) {
                            if (
                                trim(strtolower($u["usuario"])) ===
                                trim(strtolower($h["usuario"]))
                            ) {
                                $nombreMostrar = $u["nombre"];
                                break;
                            }
                        }
                    }

                    echo "<p>
        <strong>{$h['fecha']}</strong> — {$nombreMostrar}<br>
        Campo: <b>{$h['campo']}</b><br>
        Antes: {$h['antes']}<br>
        Después: {$h['despues']}
    </p><hr>";
                }
            }
        }
    }

    exit;
}


?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Panel | El Inmejorable</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>

<body>

    <header class="barra-superior">
        <strong>El Inmejorable</strong>
        <span>
            Usuario: <?php echo $_SESSION["usuario"]; ?>
            (<?php echo $_SESSION["rol"]; ?>)
        </span>
        <a href="salir.php">Salir</a>
    </header>

    <main class="contenedor">

        <?php if ($_SESSION["rol"] == "superadmin" || $_SESSION["rol"] == "admin"): ?>

            <section class="bloque">
                <h3>Crear usuario</h3>

                <form method="POST">

                    <input type="text" name="nombre"
                        placeholder="Nombre completo"
                        required>

                    <input type="text" name="nuevo_usuario"
                        placeholder="Usuario"
                        required>

                    <input type="password" name="nueva_clave"
                        placeholder="Clave"
                        required>

                    <select name="rol">
                        <option value="operador">Operador</option>
                        <option value="admin">Admin</option>
                    </select>

                    <button type="submit" name="crear_usuario">
                        Crear usuario
                    </button>

                </form>

            </section>

        <?php endif; ?>

        <?php if (isset($_SESSION["advertencias"]) && count($_SESSION["advertencias"]) > 0): ?>

            <section class="bloque advertencia">

                <?php foreach ($_SESSION["advertencias"] as $a): ?>
                    <p><?php echo $a; ?></p>
                <?php endforeach; ?>

            </section>

        <?php unset($_SESSION["advertencias"]);
        endif; ?>


        <section class="bloque">
            <h3>Buscar cuentas</h3>

            <form method="GET">

                <input type="text" name="busqueda" placeholder="Buscar por cualquier dato..."
                    value="<?php echo $_GET["busqueda"] ?? ""; ?>">

                <button type="submit">Buscar</button>

            </form>
        </section>

        <section class="bloque">
            <h3>Resultados</h3>

            <div class="grid">

                <?php if (count($resultados) == 0): ?>
                    <p>No se encontraron resultados</p>
                <?php endif; ?>

                <?php foreach ($resultados as $c): ?>

                    <div class="tarjeta cuenta">

                        <p><strong>Cuenta:</strong> <?php echo $c["cuenta"]; ?></p>
                        <p><strong>Fecha:</strong> <?php echo $c["fecha_registro"]; ?></p>
                        <p><strong>Cédula:</strong> <?php echo $c["cedula"]; ?></p>
                        <p><strong>Correo:</strong> <?php echo $c["correo"]; ?></p>
                        <p><strong>Teléfono:</strong> <?php echo $c["telefono"]; ?></p>
                        <p><strong>Dirección:</strong> <?php echo $c["direccion"]; ?></p>
                        <p><strong>KYC:</strong> <?php echo $c["kyc"]; ?></p>
                        <p><strong>Estatus:</strong> <?php echo $c["estatus"]; ?></p>
                        <p><strong>Nivel:</strong> <?php echo $c["nivel"]; ?></p>

                        <?php if ($c["observacion"] != ""): ?>
                            <p><strong>Obs:</strong> <?php echo $c["observacion"]; ?></p>
                        <?php endif; ?>

                        <p class="creado">
                            Registrado por: <?php echo $c["creado_por"]; ?>
                        </p>

                        <?php if (!empty($c["historial"])): ?>
                            <p class="creado">
                                Última edición: <?php echo end($c["historial"])["usuario"]; ?>
                            </p>
                        <?php endif; ?>

                        <div class="acciones">

                            <!-- EDITAR: OPERADOR / ADMIN / SUPERADMIN -->
                            <a class="boton"
                                href="panel.php?editar_cuenta=<?php echo $c["id"]; ?>">
                                Editar
                            </a>

                            <!-- HISTORIAL: TODOS -->
                            <a class="boton"
                                href="#"
                                onclick="verHistorial(<?php echo $c['id']; ?>); return false;">
                                Historial
                            </a>

                            <!-- ELIMINAR: SOLO ADMIN / SUPERADMIN -->
                            <?php if ($_SESSION["rol"] == "admin" || $_SESSION["rol"] == "superadmin"): ?>

                                <a class="boton boton-rojo"
                                    href="panel.php?eliminar_cuenta=<?php echo $c["id"]; ?>"
                                    onclick="return confirm('¿Seguro que deseas eliminar esta cuenta?');">
                                    Eliminar
                                </a>

                            <?php endif; ?>

                        </div>


                    </div>

                <?php endforeach; ?>


            </div>
        </section>

        <section class="bloque">

            <?php if ($cuentaEditar): ?>

                <h3>Editar cuenta fraudulenta</h3>

                <form method="POST">

                    <input type="hidden" name="id_editar"
                        value="<?php echo $cuentaEditar["id"]; ?>">

                    <input type="text" name="cuenta"
                        value="<?php echo $cuentaEditar["cuenta"]; ?>" required>

                    <input type="date" name="fecha_registro"
                        value="<?php echo $cuentaEditar["fecha_registro"]; ?>" required>

                    <input type="text" name="cedula"
                        value="<?php echo $cuentaEditar["cedula"]; ?>" required>

                    <input type="email" name="correo"
                        value="<?php echo $cuentaEditar["correo"]; ?>">

                    <input type="text" name="telefono"
                        value="<?php echo $cuentaEditar["telefono"]; ?>">

                    <input type="text" name="direccion"
                        value="<?php echo $cuentaEditar["direccion"]; ?>">

                    <!-- KYC -->
                    <select name="kyc" required>
                        <option value="">KYC</option>
                        <option value="Si" <?php if ($cuentaEditar["kyc"] == "Si") echo "selected"; ?>>Sí</option>
                        <option value="No" <?php if ($cuentaEditar["kyc"] == "No") echo "selected"; ?>>No</option>
                        <option value="En proceso" <?php if ($cuentaEditar["kyc"] == "En proceso") echo "selected"; ?>>En proceso</option>
                    </select>

                    <!-- Estatus -->
                    <select name="estatus" required>
                        <option value="">Estatus de la cuenta</option>
                        <option value="Activa" <?php if ($cuentaEditar["estatus"] == "Activa") echo "selected"; ?>>Activa</option>
                        <option value="Bloqueada" <?php if ($cuentaEditar["estatus"] == "Bloqueada") echo "selected"; ?>>Bloqueada</option>
                    </select>

                    <!-- Nivel -->
                    <select name="nivel" required>
                        <option value="">Nivel</option>
                        <option value="Nivel 1" <?php if ($cuentaEditar["nivel"] == "Nivel 1") echo "selected"; ?>>Nivel 1 - Hobby</option>
                        <option value="Nivel 2" <?php if ($cuentaEditar["nivel"] == "Nivel 2") echo "selected"; ?>>Nivel 2 - No bono</option>
                        <option value="Nivel 3" <?php if ($cuentaEditar["nivel"] == "Nivel 3") echo "selected"; ?>>Nivel 3 - Sure bets</option>
                        <option value="Nivel 4" <?php if ($cuentaEditar["nivel"] == "Nivel 4") echo "selected"; ?>>Nivel 4 - VIP</option>
                        <option value="Nivel 5" <?php if ($cuentaEditar["nivel"] == "Nivel 5") echo "selected"; ?>>Nivel 5 - Peligroso</option>
                        <option value="Nivel 6" <?php if ($cuentaEditar["nivel"] == "Nivel 6") echo "selected"; ?>>Nivel 6 - Muy peligroso</option>
                    </select>

                    <textarea name="observacion"><?php echo $cuentaEditar["observacion"]; ?></textarea>

                    <button type="submit" name="actualizar_cuenta">
                        Actualizar cuenta
                    </button>

                    <a class="boton" href="panel.php" style="margin-left:10px;">
                        Cancelar
                    </a>

                </form>


            <?php endif; ?>

        </section>



        <?php if ($_SESSION["rol"] == "superadmin" || $_SESSION["rol"] == "admin"): ?>

            <section class="bloque">
                <h3>Usuarios registrados</h3>

                <?php foreach ($usuarios as $u): ?>

                    <div class="tarjeta">

                        <p><strong>
                                <?php echo isset($u["nombre"]) && $u["nombre"] !== ""
                                    ? $u["nombre"]
                                    : $u["usuario"]; ?>
                            </strong></p>
                        <p>Usuario: <?php echo $u["usuario"]; ?></p>
                        <p>Rol: <?php echo $u["rol"]; ?></p>
                        <p>Estado: <?php echo $u["estado"]; ?></p>

                        <?php if ($u["usuario"] != $_SESSION["usuario"]): ?>

                            <a class="boton"
                                href="panel.php?cambiar_estado=<?php echo $u["id"]; ?>">
                                <?php echo ($u["estado"] == "activo") ? "Desactivar" : "Activar"; ?>
                            </a>

                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

            </section>

        <?php endif; ?>


    </main>

    <div id="modalHistorial" class="modal">
        <div class="modal-contenido">
            <h3>Historial de cambios</h3>
            <div id="contenidoHistorial"></div>
            <button onclick="cerrarHistorial()">Cerrar</button>
        </div>
    </div>

    <script src="js/app.js"></script>

</body>

</html>