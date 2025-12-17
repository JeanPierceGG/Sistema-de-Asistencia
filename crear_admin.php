<?php
/**
 * =========================================================================
 * ¡¡¡IMPORTANTE!!! SCRIPT DE USO ÚNICO
 * =========================================================================
 * 1. Sube este archivo a tu servidor (junto a conexion.php).
 * 2. Ábrelo en tu navegador (ej: http://.../crear_admin.php).
 * 3. Verás un mensaje de "¡Administrador creado!".
 * 4. ¡¡BORRA ESTE ARCHIVO INMEDIATAMENTE!!
 * Dejarlo en tu servidor es un riesgo de seguridad gigantesco.
 * =========================================================================
 */

require 'conexion.php'; // Necesitamos la conexión $pdo

// --- CONFIGURA TU PRIMER ADMIN AQUÍ ---
$usuario = "admin";
$nombre = "Administrador Principal";
$password_plano = "Nefusac2025"; // Pon una contraseña fuerte
$pregunta_seguridad = "Nombre de tu primera mascota";
$respuesta_plano = "Luna";
// ------------------------------------

try {
    // 1. Hashear la contraseña (¡NUNCA guardarla en texto plano!)
    // PASSWORD_DEFAULT es el algoritmo más fuerte que tu PHP soporta (usualmente bcrypt)
    $hash_seguro = password_hash($password_plano, PASSWORD_DEFAULT);
    $respuesta_hash = password_hash($respuesta_plano, PASSWORD_DEFAULT);

    // 2. Insertar el usuario en la nueva tabla 'Admins'
    $sql = "INSERT INTO Administrador (usuario, nombre_completo, password_hash, pregunta_seguridad, respuesta_seguridad) VALUES (?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute([$usuario, $nombre, $hash_seguro, $pregunta_seguridad, $respuesta_hash])) {
        echo "<h1>¡ÉXITO!</h1>";
        echo "Administrador '<b>{$usuario}</b>' creado con la contraseña '<b>{$password_plano}</b>'.<br>";
        echo "<h2 style='color:red;'>¡POR FAVOR, BORRA ESTE ARCHIVO (crear_admin.php) AHORA MISMO!</h2>";
    } else {
        echo "Error al crear el admin.";
    }

} catch (PDOException $e) {
    if ($e->errorInfo[1] == 1062) {
        // Error 1062 = "Duplicate entry" (Usuario ya existe)
        echo "<h1>ERROR</h1>";
        echo "El usuario '<b>{$usuario}</b>' ya existe en la base de datos.";
    } else {
        echo "Error de base de datos: " . $e->getMessage();
    }
}
?>