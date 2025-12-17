<?php

include 'conexion.php';

$step = 1; // Controla qué parte del formulario mostramos
$mensaje = "";

// LÓGICA DEL FORMULARIO
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // PASO 1: El usuario ingresa su nombre de usuario para buscar su pregunta
    if (isset($_POST['buscar_usuario'])) {
        $usuario = $_POST['usuario'];
        $stmt = $pdo->prepare("SELECT id_admin, pregunta_seguridad FROM administrador WHERE usuario = ?");
        $stmt->execute([$usuario]);
        $row = $stmt->fetch();

        if ($row && !empty($row['pregunta_seguridad'])) {
            $step = 2; // Pasamos a preguntar la respuesta
            $pregunta_guardada = $row['pregunta_seguridad'];
            $usuario_encontrado = $usuario; // Guardamos para el siguiente paso
        } else {
            $mensaje = "Usuario no encontrado o no tiene configurada una pregunta de seguridad.";
        }
    }

    // PASO 2: El usuario responde la pregunta
    if (isset($_POST['verificar_respuesta'])) {
        $usuario = $_POST['usuario_hidden'];
        $respuesta_ingresada = $_POST['respuesta'];

        $stmt = $pdo->prepare("SELECT respuesta_seguridad FROM administrador WHERE usuario = ?");
        $stmt->execute([$usuario]);
        $row = $stmt->fetch();

        // Verificamos el hash (asumiendo que guardaste la respuesta con password_hash)
        // Si no las hasheaste en BD, sería: if ($row['respuesta_seguridad'] == $respuesta_ingresada)
        if ($row && password_verify($respuesta_ingresada, $row['respuesta_seguridad'])) {
            $step = 3; // Éxito, mostrar campos para nueva contraseña
            $usuario_final = $usuario;
        } else {
            $mensaje = "Respuesta incorrecta.";
            $step = 1; // Volver al inicio
        }
    }

    // PASO 3: Cambio de contraseña final
    if (isset($_POST['cambiar_password'])) {
        $usuario = $_POST['usuario_final'];
        $nueva_pass = $_POST['nueva_pass'];
        // Aquí debes hashear la nueva contraseña antes de guardar
        $nuevo_hash = password_hash($nueva_pass, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("UPDATE administrador SET password_hash = ? WHERE usuario = ?");
        $stmt->execute([$nuevo_hash, $usuario]);

        $mensaje = "¡Contraseña actualizada con éxito! <a href='login.php'>Ir al Login</a>";
        $step = 4; // Finalizado
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="icononavegador.png" type="image/png">
    <title>Recuperar Acceso</title>
    <link rel="stylesheet" href="login.css">
    
</head>
<body>

<div class="login-container">
    <h2>Recuperación de Cuenta</h2>
    
    <?php if ($mensaje): ?>
        <div class="error"><?php echo $mensaje; ?></div>
    <?php endif; ?>

    <!-- VISTA PASO 1: Pedir Usuario -->
    <?php if ($step == 1): ?>
        <form method="POST">
            <label>Ingresa tu usuario:</label>
            <input type="text" name="usuario" required placeholder="Ej: admin">
            <button type="submit" name="buscar_usuario">Continuar</button>
        </form>
    
    <!-- VISTA PASO 2: Responder Pregunta -->
    <?php elseif ($step == 2): ?>
        <form method="POST">
            <p style="margin-bottom:5px;"><strong>Pregunta de Seguridad:</strong></p>
            <p style="margin-bottom:20px; font-size: 1.1em; color:black;"><?php echo htmlspecialchars($pregunta_guardada); ?></p>
            
            <input type="hidden" name="usuario_hidden" value="<?php echo htmlspecialchars($usuario_encontrado); ?>">
            <input type="text" name="respuesta" required placeholder="Tu respuesta" autocomplete="off">
            <button type="submit" name="verificar_respuesta">Verificar</button>
        </form>

    <!-- VISTA PASO 3: Nueva Contraseña (CON OJO) -->
    <?php elseif ($step == 3): ?>
        <form method="POST">
            <h3>Hola, <?php echo htmlspecialchars($usuario_final); ?></h3>
            <label>Nueva Contraseña:</label>
            
            <div class="password-container">
                <input type="password" id="nueva_pass" name="nueva_pass" placeholder="Ingresa nueva contraseña" required>
                
                <button type="button" class="toggle-eye" onclick="togglePassword()" tabindex="-1">
                    <!-- SVG Ojo Abierto -->
                    <svg id="icon-show" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    <!-- SVG Ojo Cerrado -->
                    <svg id="icon-hide" style="display: none;" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                </button>
            </div>

            <input type="hidden" name="usuario_final" value="<?php echo htmlspecialchars($usuario_final); ?>">
            <button type="submit" name="cambiar_password">Guardar Cambios</button>
        </form>
    
    <?php endif; ?>
    
    <?php if ($step != 4): ?>
        <div class="footer-text">
            <a href="login.php">Cancelar y volver al Login</a>
        </div>
    <?php endif; ?>
</div>

<script>
    function togglePassword() {
        const passwordInput = document.getElementById('nueva_pass');
        const iconShow = document.getElementById('icon-show');
        const iconHide = document.getElementById('icon-hide');

        if (passwordInput && passwordInput.type === 'password') {
            passwordInput.type = 'text';
            iconShow.style.display = 'none';
            iconHide.style.display = 'block';
        } else if (passwordInput) {
            passwordInput.type = 'password';
            iconShow.style.display = 'block';
            iconHide.style.display = 'none';
        }
    }
</script>

</body>
</html>