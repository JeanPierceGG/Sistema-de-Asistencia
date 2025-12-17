<?php
require 'conexion.php'; 
header('Content-Type: application/json');

$dni = $_POST['dni'] ?? '';
$response = ['existe' => false];

if (strlen($dni) == 8) {
    $stmt = $pdo->prepare("SELECT id_empleado, nombre FROM Empleados WHERE dni = ? AND activo = TRUE");
    $stmt->execute([$dni]);
    $empleado = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($empleado) {
        $response['existe'] = true;
        $response['nombre'] = $empleado['nombre'];
    }
}

echo json_encode($response);
?>