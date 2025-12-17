<?php
// 1. Iniciar la sesión (OBLIGATORIO para poder destruirla)
session_start();

// 2. "Vaciar" todas las variables de sesión
// Esto borra los datos guardados como $_SESSION['admin_id'], etc.
$_SESSION = array();

// 3. Destruir la cookie de sesión
// Esto le dice al navegador que "olvide" esta sesión.
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 4. Finalmente, destruir la sesión en el servidor.
session_destroy();

// 5. Redirigir al usuario de vuelta a la página de login
header('Location: login.php');
exit;
?>