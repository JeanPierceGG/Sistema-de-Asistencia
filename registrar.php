<?php
header('Content-Type: application/json');
require 'conexion.php';

$response = [
    'success' => false, 
    'message' => 'Error desconocido.',
    'duration' => 2500 // Duración por defecto (3 segundos)
];

try {  
    // --- 1. Recibimos DNI (como lo envía tu JS) ---
    $dni = $_POST['dni'] ?? ''; 
    $tipo_registro = $_POST['tipo'] ?? '';

    if (empty($dni) || empty($tipo_registro)) {
        $response['message'] = 'Faltan datos (DNI o tipo).';
        echo json_encode($response);
        exit;
    }

    // --- 2. NUEVO PASO: Buscamos al empleado con el DNI ---
    // Obtenemos su 'id_empleado' para usarlo internamente.
    $stmt_empleado = $pdo->prepare("SELECT id_empleado, id_area FROM Empleados WHERE dni = ? AND activo = TRUE");
    $stmt_empleado->execute([$dni]);
    $empleado = $stmt_empleado->fetch(PDO::FETCH_ASSOC);

    if (!$empleado) {
        $response['message'] = 'DNI no encontrado o in  activo.';
        echo json_encode($response);
        exit;
    }
    
    // --- ¡Aquí está! Tenemos el ID interno para que el resto del script sea rápido ---
    $id_empleado = $empleado['id_empleado'];
    $id_area_empleado = $empleado['id_area'];

    // --- LÓGICA DE NEGOCIO (Esta parte ya no cambia) ---
    
    if ($tipo_registro == 'Ingreso') {
        
        // 1. Obtener Horario y Tolerancia (Usa $id_empleado)
        // (Esta es la consulta mágica para horarios fijos + rotativos)
        $sql_horario = "
            SELECT 
                COALESCE(a.id_horario, e.id_horario) AS id_horario_final,
                h.tolerancia_semanal_min,
                hd.hora_entrada
            FROM Empleados e
            LEFT JOIN Asignacion_Horario a 
                ON e.id_empleado = a.id_empleado AND CURDATE() BETWEEN a.fecha_inicio AND a.fecha_fin
            JOIN Horarios h 
                ON h.id_horario = COALESCE(a.id_horario, e.id_horario)
            JOIN Horario_Detalle hd 
                ON hd.id_horario = h.id_horario AND hd.dia_semana = WEEKDAY(NOW())
            WHERE e.id_empleado = ?  -- <-- Sigue usando id_empleado
        ";
        
        $stmt = $pdo->prepare($sql_horario);
        $stmt->execute([$id_empleado]); // <-- Pasa el ID que encontramos
        $regla_horario = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$regla_horario) {
             $response['message'] = 'No tiene un horario (fijo o rotativo) definido para hoy.';
             echo json_encode($response);
             exit;
        }
        
        $hora_pautada = $regla_horario['hora_entrada'];
        $tolerancia_asignada = (int)$regla_horario['tolerancia_semanal_min']; 

        // 2. Calcular Tardanza del Día (Modificado)
        // Primero, calculamos la diferencia REAL (puede ser negativa si llega temprano)
        $stmt_diff = $pdo->prepare("SELECT ROUND(TIME_TO_SEC(TIMEDIFF(TIME(NOW()), ?)) / 60)");
        $stmt_diff->execute([$hora_pautada]);
        $minutos_diferencia_real = (int)$stmt_diff->fetchColumn(); // Ej: -10 (llegó 10 min temprano)

        // Segundo, calculamos la tardanza para la BD (nunca negativa)
        $minutos_tarde_hoy = max(0, $minutos_diferencia_real); // Ej: 0

        // 3. Insertar Asistencia (Sin cambios, pero $minutos_tarde_hoy es 0 si llegó temprano)
        $sql_insert = "INSERT INTO Asistencia (id_empleado, fecha_hora_ingreso, hora_pautada, minutos_tarde, tolerancia_aplicada, tipo_registro)
                       VALUES (?, NOW(), ?, ?, ?, ?)";
        $pdo->prepare($sql_insert)->execute([$id_empleado, $hora_pautada, $minutos_tarde_hoy, $tolerancia_asignada, $tipo_registro]);

        // 4. Calcular Bolsa de Minutos Semanal (Usa $id_empleado)
        $sql_bolsa = "SELECT SUM(minutos_tarde) FROM Asistencia
                      WHERE id_empleado = ? AND YEARWEEK(fecha_hora_ingreso, 1) = YEARWEEK(NOW(), 1)";
        $stmt = $pdo->prepare($sql_bolsa);
        $stmt->execute([$id_empleado]);
        $total_tarde_semana = (int) $stmt->fetchColumn();

        // 5. Preparar Mensaje Específico (Modificado)
        $tolerancia_restante = $tolerancia_asignada - $total_tarde_semana;
        $response['success'] = true;
        $msg_advertencia_temprano = ""; // Variable para el nuevo mensaje

        if ($minutos_diferencia_real < 0) {
            // --- LLEGÓ TEMPRANO ---
            $msg_hoy = "✔️ Ingreso registrado. ";
            $msg_advertencia_temprano = "<br><b>Recuerda que llegar temprano no genera horas extra</b>";
        
        } elseif ($minutos_tarde_hoy > 0) {
            // --- LLEGÓ TARDE ---
            $msg_hoy = "✔️ Ingreso registrado. Hoy: {$minutos_tarde_hoy} min tarde. ";
        
        } else {
            // --- LLEGÓ JUSTO A TIEMPO (diferencia = 0) ---
            $msg_hoy = "✔️ Ingreso registrado. ";
        }

        // Construimos el mensaje de tolerancia
        if ($tolerancia_restante < 0) {
            $response['message'] = " {$msg_hoy} <b>(Excediste tu tolerancia por " . abs($tolerancia_restante) . " min)</b>";
        } else {
            $response['message'] = " {$msg_hoy} <b>(Te quedan {$tolerancia_restante} min de tolerancia)</b>";
        }

        // Añadimos el mensaje de advertencia (si aplica)
        $response['message'] .= $msg_advertencia_temprano;

        $response['duration'] = 4500;


    } else {
        
        // Esta sección maneja "Salida", "Salida Refrigerio" e "Ingreso Refrigerio"
        
        if ($tipo_registro == 'Ingreso Refrigerio') {
            // --- ES EL INICIO DEL REFRIGERIO (Según tu lógica) ---
            // Simplemente registramos el inicio.
            
            $sql_insert = "INSERT INTO Asistencia (id_empleado, fecha_hora_ingreso, tipo_registro)
                           VALUES (?, NOW(), ?)";
            $pdo->prepare($sql_insert)->execute([$id_empleado, $tipo_registro]);
            
            $response['success'] = true;
            $response['message'] = "✔️ Inicio de Refrigerio. ¡Buen provecho!"; // Mensaje corregido

        } elseif ($tipo_registro == 'Salida Refrigerio') {
            // --- ES EL FIN DEL REFRIGERIO (Según tu lógica) ---
            // ¡Aquí ocurre la magia!
            
            // 1. Buscamos el tiempo de refrigerio permitido para el área del empleado
            $stmt_allowance = $pdo->prepare("SELECT minutos_refrigerio_permitidos FROM Areas WHERE id_area = ?");
            $stmt_allowance->execute([$id_area_empleado]);
            $allowance = (int)($stmt_allowance->fetchColumn() ?? 60); // 60 min por defecto

            // 2. Buscamos la hora en que marcó "Ingreso Refrigerio" HOY
            $stmt_start = $pdo->prepare("
                SELECT fecha_hora_ingreso 
                FROM Asistencia
                WHERE id_empleado = ? 
                  AND tipo_registro = 'Ingreso Refrigerio' -- <-- Corregido
                  AND DATE(fecha_hora_ingreso) = CURDATE()
                ORDER BY fecha_hora_ingreso DESC
                LIMIT 1
            ");
            $stmt_start->execute([$id_empleado]);
            $start_time = $stmt_start->fetchColumn();

            $total_minutes_taken = 0;
            $excess_minutes = 0;
            $message_break_time = "";

            if ($start_time) {
                // 3. Calculamos el tiempo total que estuvo fuera (en minutos)
                $stmt_diff = $pdo->prepare("SELECT TIMESTAMPDIFF(MINUTE, ?, NOW())");
                $stmt_diff->execute([$start_time]);
                $total_minutes_taken = (int)$stmt_diff->fetchColumn();

                // 4. Calculamos el excedente (si es negativo, se vuelve 0)
                $excess_minutes = max(0, $total_minutes_taken - $allowance);
                $message_break_time = " (Tiempo total: {$total_minutes_taken} min)";
            } else {
                // Si marca "Salida Refrigerio" sin haber marcado "Ingreso Refrigerio" hoy
                $message_break_time = " (Error: No se encontró inicio de refrigerio)";
            }

            // 5. Insertamos el registro "Salida Refrigerio" CON el excedente
            $sql_insert = "INSERT INTO Asistencia (id_empleado, fecha_hora_ingreso, tipo_registro, minutos_exceso_refrigerio)
                           VALUES (?, NOW(), ?, ?)";
            $pdo->prepare($sql_insert)->execute([$id_empleado, $tipo_registro, $excess_minutes]);

            // 6. Preparamos el mensaje
            $response['success'] = true;
            if ($excess_minutes > 0) {
                $response['message'] = "✔️ Fin de Refrigerio.{$message_break_time} <b>¡Te excediste por {$excess_minutes} min!</b>"; // Mensaje corregido
            } else {
                $response['message'] = "✔️ Fin de Refrigerio."; // Mensaje corregido
            }

        } else {
            // --- ES CUALQUIER OTRA MARCACIÓN (EJ: "Salida" del día) ---
            $sql_insert = "INSERT INTO Asistencia (id_empleado, fecha_hora_ingreso, tipo_registro)
                           VALUES (?, NOW(), ?)";
            $pdo->prepare($sql_insert)->execute([$id_empleado, $tipo_registro]);
            
            $response['success'] = true;
            $response['message'] = "✔️ {$tipo_registro} registrado correctamente.";
        }
        // ######################################################################
    }

} catch (PDOException $e) {
    $response['message'] = 'Error en BD: ' . $e->getMessage();
}

echo json_encode($response);
?>
