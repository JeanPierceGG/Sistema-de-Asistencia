<?php
// 1. Iniciar la sesión
// Esto DEBE ser lo primero en el script, antes de CUALQUIER HTML o echo.
session_start(); 

require 'conexion.php'; // Necesitamos $pdo

// 2. Obtener los datos del formulario
$usuario_form = $_POST['usuario'] ?? '';
$password_form = $_POST['password'] ?? '';

if (empty($usuario_form) || empty($password_form)) {
    // Redirige de vuelta con un error si los campos están vacíos
    header('Location: login.php?error=2');
    exit;
}

try {
    // 3. Buscar al usuario en la base de datos
    $sql = "SELECT * FROM Administrador WHERE usuario = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$usuario_form]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    // 4. Verificar si el usuario existe Y si la contraseña coincide
    if ($admin && password_verify($password_form, $admin['password_hash'])) {
        
        // ¡ÉXITO! La contraseña es correcta.
        
        // 5. Guardar los datos del admin en la sesión
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id'] = $admin['id_admin'];
        $_SESSION['admin_usuario'] = $admin['usuario'];
        $_SESSION['admin_nombre'] = $admin['nombre_completo'];
        
        // 6. Redirigir al panel de administración (dashboard)
        header('Location: dashboard.php');
        exit;

    } else {
        // Error: Usuario no encontrado o contraseña incorrecta
        header('Location: login.php?error=1');
        exit;
    }

} catch (PDOException $e) {
    // Error de base de datos
    header('Location: login.php?error=3');
    exit;
}
?>
