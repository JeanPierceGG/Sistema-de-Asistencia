<?php
include 'masterdash/admin_header.php'; 
require 'conexion.php';

// --- LÓGICA DEL FORMULARIO ---
$mensaje = "";
$tipo_mensaje = "";

$id_horario_editar = "";
$nombre_editar = "";
$tolerancia_editar = 15;
// Array para guardar las horas por día (0=Lunes, 6=Domingo)
$dias_editar = array_fill(0, 7, ['activo' => false, 'hora' => '07:00']); 
$modo_edicion = false;

// A. CARGAR DATOS PARA EDICIÓN
if (isset($_GET['accion']) && $_GET['accion'] == 'editar' && isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // 1. Cargar el Maestro (Horarios)
    $stmt = $pdo->prepare("SELECT * FROM Horarios WHERE id_horario = ?");
    $stmt->execute([$id]);
    $horario_actual = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($horario_actual) {
        $modo_edicion = true;
        $id_horario_editar = $horario_actual['id_horario'];
        $nombre_editar = $horario_actual['nombre_horario'];
        $tolerancia_editar = $horario_actual['tolerancia_semanal_min'];
        
        // 2. Cargar los Detalles (Días)
        $stmt_det = $pdo->prepare("SELECT * FROM Horario_Detalle WHERE id_horario = ?");
        $stmt_det->execute([$id]);
        $detalles = $stmt_det->fetchAll(PDO::FETCH_ASSOC);
        
        // Mapear los detalles al array de días
        foreach ($detalles as $d) {
            $dia_idx = $d['dia_semana']; // 0 a 6
            if (isset($dias_editar[$dia_idx])) {
                $dias_editar[$dia_idx]['activo'] = true;
                $dias_editar[$dia_idx]['hora'] = substr($d['hora_entrada'], 0, 5); // HH:MM
            }
        }
    }
}

// B. PROCESAR POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion_post = $_POST['accion_post'] ?? '';
    $nombre = trim($_POST['nombre'] ?? '');
    $tolerancia = (int)($_POST['tolerancia'] ?? 0);
    $dias_form = $_POST['dias'] ?? []; // Array de días seleccionados
    $horas_form = $_POST['horas'] ?? []; // Array de horas
    
    try {
        $pdo->beginTransaction(); // ¡Transacción para asegurar integridad!

        if ($accion_post === 'crear') {
            // 1. Insertar Maestro
            $sql = "INSERT INTO Horarios (nombre_horario, tolerancia_semanal_min) VALUES (?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nombre, $tolerancia]);
            $id_horario = $pdo->lastInsertId();
            
            // 2. Insertar Detalles
            $sql_det = "INSERT INTO Horario_Detalle (id_horario, dia_semana, hora_entrada) VALUES (?, ?, ?)";
            $stmt_det = $pdo->prepare($sql_det);
            
            foreach ($dias_form as $dia_semana => $valor) {
                // Solo si el checkbox fue marcado
                $hora = $horas_form[$dia_semana] ?? '00:00';
                $stmt_det->execute([$id_horario, $dia_semana, $hora]);
            }
            
            $mensaje = "Horario creado correctamente.";
            $tipo_mensaje = "success";
        }
        elseif ($accion_post === 'actualizar') {
            $id_horario = $_POST['id_horario'];
            
            // 1. Actualizar Maestro
            $sql = "UPDATE Horarios SET nombre_horario=?, tolerancia_semanal_min=? WHERE id_horario=?";
            $pdo->prepare($sql)->execute([$nombre, $tolerancia, $id_horario]);
            
            // 2. Borrar Detalles Viejos (Estrategia: Borrón y Cuenta Nueva)
            $pdo->prepare("DELETE FROM Horario_Detalle WHERE id_horario=?")->execute([$id_horario]);
            
            // 3. Insertar Detalles Nuevos
            $sql_det = "INSERT INTO Horario_Detalle (id_horario, dia_semana, hora_entrada) VALUES (?, ?, ?)";
            $stmt_det = $pdo->prepare($sql_det);
            
            foreach ($dias_form as $dia_semana => $valor) {
                $hora = $horas_form[$dia_semana] ?? '00:00';
                $stmt_det->execute([$id_horario, $dia_semana, $hora]);
            }
            
            $mensaje = "Horario actualizado correctamente.";
            $tipo_mensaje = "success";
            $modo_edicion = false;
            $nombre_editar = "";
            $dias_editar = array_fill(0, 7, ['activo' => false, 'hora' => '07:00']);
        }
        elseif ($accion_post === 'eliminar') {
            $id_horario = $_POST['id_horario'];
            // El DELETE CASCADE de la base de datos borrará los detalles automáticamente
            $pdo->prepare("DELETE FROM Horarios WHERE id_horario = ?")->execute([$id_horario]);
            $mensaje = "Horario eliminado.";
            $tipo_mensaje = "success";
        }

        $pdo->commit(); // Guardar cambios

    } catch (Exception $e) {
        $pdo->rollBack(); // Deshacer si hay error
        $mensaje = "Error: " . $e->getMessage();
        $tipo_mensaje = "error";
    }
}

// --- 2. LISTA DE HORARIOS ---
$horarios = $pdo->query("
    SELECT h.*, 
    (SELECT COUNT(*) FROM Horario_Detalle hd WHERE hd.id_horario = h.id_horario) as dias_trabajo
    FROM Horarios h ORDER BY h.nombre_horario ASC
")->fetchAll(PDO::FETCH_ASSOC);

$nombres_dias = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
?>

<h1>Gestión de Horarios</h1>

<?php if (!empty($mensaje)): ?>
    <div style="padding: 15px; margin-bottom: 20px; border-radius: 8px; 
         background-color: <?php echo ($tipo_mensaje == 'success') ? '#d4edda' : '#f8d7da'; ?>; 
         color: <?php echo ($tipo_mensaje == 'success') ? '#155724' : '#721c24'; ?>;">
        <?php echo htmlspecialchars($mensaje); ?>
    </div>
<?php endif; ?>

<!-- 1. FORMULARIO MAESTRO-DETALLE -->
<div class="report-container" id="formulario-horario">
    <div style="padding: 20px; border-bottom: 1px solid #eee; display:flex; justify-content:space-between; align-items:center;">
        <h3 style="margin:0;">
            <?php echo $modo_edicion ? '✏️ Editando: ' . htmlspecialchars($nombre_editar) : '➕ Nuevo Horario'; ?>
        </h3>
        <?php if ($modo_edicion): ?>
            <a href="gestionar_horarios.php" class="btn btn-neutral" style="padding: 5px 10px;">Cancelar</a>
        <?php endif; ?>
    </div>

    <form action="gestionar_horarios.php" method="POST" class="report-filters" style="display:block;">
        <input type="hidden" name="accion_post" value="<?php echo $modo_edicion ? 'actualizar' : 'crear'; ?>">
        <?php if ($modo_edicion): ?>
            <input type="hidden" name="id_horario" value="<?php echo $id_horario_editar; ?>">
        <?php endif; ?>

        <!-- PARTE A: DATOS GENERALES -->
        <div style="display:flex; gap: 20px; margin-bottom: 20px;">
            <div class="filter-group" style="flex-grow: 1;">
                <label>Nombre del Horario</label>
                <input type="text" name="nombre" required style="width: 100%;" 
                       placeholder="Ejemplo: ADM (07:00)" value="<?php echo htmlspecialchars($nombre_editar); ?>">
            </div>
            <div class="filter-group">
                <label>Tolerancia Semanal (min)</label>
                <input type="number" name="tolerancia" required style="width: 150px;" 
                       value="<?php echo $tolerancia_editar; ?>">
            </div>
        </div>

        <!-- PARTE B: GRILLA DE DÍAS -->
        <label style="font-weight:600; font-size:0.9rem; display:block; margin-bottom:10px;">Días Laborables y Horas de Entrada (Marcar la casilla los días que se laboran y configurar la hora):</label>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 10px; margin-bottom: 20px;">
            
            <?php foreach ($nombres_dias as $idx => $nombre_dia): ?>
                <div style="background: #fafafa; border: 1px solid #e0e0e0; padding: 10px; border-radius: 8px; text-align: center;">
                    
                    <!-- Checkbox Día -->
                    <div style="margin-bottom: 5px;">
                        <input type="checkbox" id="dia_<?php echo $idx; ?>" name="dias[<?php echo $idx; ?>]" value="1"
                               <?php echo ($dias_editar[$idx]['activo']) ? 'checked' : ''; ?>>
                        <label for="dia_<?php echo $idx; ?>" style="cursor:pointer;"><?php echo $nombre_dia; ?></label>
                    </div>

                    <!-- Input Hora -->
                    <input type="time" name="horas[<?php echo $idx; ?>]" 
                           value="<?php echo $dias_editar[$idx]['hora']; ?>"
                           style="width: 100%; padding: 5px; border: 1px solid #ccc; border-radius: 4px;">
                </div>
            <?php endforeach; ?>

        </div>

        <button type="submit" class="btn btn-primary">
            <?php echo $modo_edicion ? 'Guardar Cambios' : 'Crear Horario'; ?>
        </button>
    </form>
</div>

<!-- 2. LISTA DE HORARIOS -->
<div class="report-container report-section">
    <div class="report-actions">
        <h2>Horarios Configurados</h2>
    </div>
    <div class="report-table-wrapper">
        <table class="report-table">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Tolerancia</th>
                    <th>Días Laborables</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($horarios as $h): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($h['nombre_horario']); ?></strong></td>
                        <td><?php echo $h['tolerancia_semanal_min']; ?> min</td>
                        <td><?php echo $h['dias_trabajo']; ?> días/sem</td>
                        
                        <td style="display: flex; gap: 5px;">
                            <a href="gestionar_horarios.php?accion=editar&id=<?php echo $h['id_horario']; ?>" 
                               class="btn btn-secondary" style="padding: 5px 10px; font-size: 0.8rem;">
                               ✏️
                            </a>

                            <form action="gestionar_horarios.php" method="POST" style="margin:0;" 
                                  onsubmit="return confirm('¿Seguro? Si borras esto, los empleados con este horario quedarán sin configuración.');">
                                <input type="hidden" name="accion_post" value="eliminar">
                                <input type="hidden" name="id_horario" value="<?php echo $h['id_horario']; ?>">
                                <button type="submit" class="btn btn-secondary" 
                                        style="padding: 5px 10px; font-size: 0.8rem; color: #c0392b; border-color: #f5c6cb;">
                                    🗑
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'masterdash/admin_footer.php'; ?>