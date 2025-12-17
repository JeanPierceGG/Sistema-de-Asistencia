<?php
include 'masterdash/admin_header.php'; 
require 'conexion.php';

// --- 1. LÓGICA PARA PROCESAR EL FORMULARIO (CREAR O ACTUALIZAR) ---
$mensaje = "";
$tipo_mensaje = "";

// Variables para el formulario (por defecto vacías)
$id_asignacion_editar = "";
$id_empleado_editar = "";
$id_horario_editar = "";
$fecha_inicio_editar = date('Y-m-d'); // Hoy
$fecha_fin_editar = date('Y-m-d', strtotime('next sunday')); // Hasta el domingo
$modo_edicion = false;

// A. SI EL USUARIO HIZO CLIC EN "EDITAR" O "ASIGNAR"
if (isset($_GET['accion'])) {
    
    if ($_GET['accion'] == 'editar' && isset($_GET['id'])) {
        // Cargar datos de una asignación existente
        $stmt = $pdo->prepare("SELECT * FROM Asignacion_Horario WHERE id_asignacion = ?");
        $stmt->execute([$_GET['id']]);
        $asignacion_actual = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($asignacion_actual) {
            $modo_edicion = true;
            $id_asignacion_editar = $asignacion_actual['id_asignacion'];
            $id_empleado_editar = $asignacion_actual['id_empleado'];
            $id_horario_editar = $asignacion_actual['id_horario'];
            $fecha_inicio_editar = $asignacion_actual['fecha_inicio'];
            $fecha_fin_editar = $asignacion_actual['fecha_fin'];
        }
    } 
    elseif ($_GET['accion'] == 'asignar' && isset($_GET['id_emp'])) {
        // Pre-seleccionar empleado para una NUEVA asignación
        $id_empleado_editar = $_GET['id_emp'];
    }
}

// B. PROCESAR EL ENVÍO DEL FORMULARIO (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $accion_post = $_POST['accion_post'] ?? ''; 
    $id_empleado = $_POST['id_empleado'] ?? '';
    $id_horario = $_POST['id_horario'] ?? '';
    $fecha_inicio = $_POST['fecha_inicio'] ?? '';
    $fecha_fin = $_POST['fecha_fin'] ?? '';
    $id_asignacion = $_POST['id_asignacion'] ?? ''; 

    // --- CAMBIO: Validación Silenciosa ---
    if (empty($accion_post)) {
        // Si no hay acción, NO hacemos nada y NO mostramos error.
        // Simplemente dejamos que la página se cargue normal.
    } 
    elseif ($fecha_inicio > $fecha_fin && $accion_post !== 'eliminar') {
        $mensaje = "Error: La fecha de inicio no puede ser mayor a la fecha fin.";
        $tipo_mensaje = "error";
    } else {
        try {
            if ($accion_post === 'crear') {
                $sql = "INSERT INTO Asignacion_Horario (id_empleado, id_horario, fecha_inicio, fecha_fin) 
                        VALUES (?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$id_empleado, $id_horario, $fecha_inicio, $fecha_fin]);
                $mensaje = "Turno asignado correctamente.";
            } 
            elseif ($accion_post === 'actualizar') {
                $sql = "UPDATE Asignacion_Horario 
                        SET id_empleado = ?, id_horario = ?, fecha_inicio = ?, fecha_fin = ? 
                        WHERE id_asignacion = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$id_empleado, $id_horario, $fecha_inicio, $fecha_fin, $id_asignacion]);
                $mensaje = "Asignación actualizada correctamente.";
                $modo_edicion = false; 
                $id_empleado_editar = ""; 
            }
            elseif ($accion_post === 'eliminar') {
                 $pdo->prepare("DELETE FROM Asignacion_Horario WHERE id_asignacion = ?")->execute([$id_asignacion]);
                 $mensaje = "Asignación eliminada.";
            }
            
            $tipo_mensaje = "success";

        } catch (PDOException $e) {
            if ($e->errorInfo[1] == 1062) {
                $mensaje = "Error: Este empleado ya tiene turno en esas fechas.";
            } else {
                $mensaje = "Error BD: " . $e->getMessage();
            }
            $tipo_mensaje = "error";
        }
    }
}

// --- 2. CONSULTAS CLAVE ---

// A. LISTA DE PERSONAL ROTATIVO
$sql_personal = "
    SELECT 
        E.id_empleado, E.nombre, E.dni,
        A.nombre_area,
        AH.id_asignacion AS id_asignacion_activa,
        H.nombre_horario AS nombre_horario_activo,
        AH.fecha_inicio, AH.fecha_fin
    FROM Empleados E
    LEFT JOIN Areas A ON E.id_area = A.id_area
    LEFT JOIN Asignacion_Horario AH ON E.id_empleado = AH.id_empleado 
        AND CURDATE() BETWEEN AH.fecha_inicio AND AH.fecha_fin
    LEFT JOIN Horarios H ON AH.id_horario = H.id_horario
    WHERE E.id_horario IS NULL 
    ORDER BY E.nombre ASC
";
$personal_rotativo = $pdo->query($sql_personal)->fetchAll(PDO::FETCH_ASSOC);

// B. LISTA DE ASIGNACIONES FUTURAS
$sql_futuras = "
    SELECT AH.*, E.nombre, H.nombre_horario 
    FROM Asignacion_Horario AH
    JOIN Empleados E ON AH.id_empleado = E.id_empleado
    JOIN Horarios H ON AH.id_horario = H.id_horario
    WHERE AH.fecha_inicio > CURDATE()
    ORDER BY AH.fecha_inicio ASC
";
$asignaciones_futuras = $pdo->query($sql_futuras)->fetchAll(PDO::FETCH_ASSOC);

// Datos para Dropdowns
$empleados_all = $pdo->query("SELECT id_empleado, nombre FROM Empleados WHERE id_horario IS NULL AND activo = TRUE ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);
$horarios_all = $pdo->query("SELECT id_horario, nombre_horario FROM Horarios ORDER BY nombre_horario ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<h1>Gestión de Turnos</h1>

<?php if (!empty($mensaje)): ?>
    <div style="padding: 15px; margin-bottom: 20px; border-radius: 8px; 
         background-color: <?php echo ($tipo_mensaje == 'success') ? '#d4edda' : '#f8d7da'; ?>; 
         color: <?php echo ($tipo_mensaje == 'success') ? '#155724' : '#721c24'; ?>;">
        <?php echo htmlspecialchars($mensaje); ?>
    </div>
<?php endif; ?>

<!-- 1. FORMULARIO DE GESTIÓN -->
<div class="report-container report-section" id="formulario-asignacion">
    <div style="padding: 20px; border-bottom: 1px solid #eee; display:flex; justify-content:space-between;">
        <h3 style="margin:0;">
            <?php echo $modo_edicion ? '✏️ Editando Asignación' : '➕ Nueva Asignación'; ?>
        </h3>
        <?php if ($modo_edicion || !empty($id_empleado_editar)): ?>
            <a href="gestionar_asignaciones.php" class="btn btn-neutral" style="padding: 5px 10px;">Cancelar</a>
        <?php endif; ?>
    </div>

    <form action="gestionar_asignaciones.php" method="POST" class="report-filters" style="align-items: flex-end;">
        <input type="hidden" name="accion_post" value="<?php echo $modo_edicion ? 'actualizar' : 'crear'; ?>">
        <?php if ($modo_edicion): ?>
            <input type="hidden" name="id_asignacion" value="<?php echo $id_asignacion_editar; ?>">
        <?php endif; ?>

        <div class="filter-group">
            <label>Empleado</label>
            <select name="id_empleado" required style="min-width: 250px;">
                <option value="">Seleccionar</option>
                <?php foreach ($empleados_all as $emp): ?>
                    <option value="<?php echo $emp['id_empleado']; ?>" 
                        <?php echo ($emp['id_empleado'] == $id_empleado_editar) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($emp['nombre']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-group">
            <label>Horario</label>
            <select name="id_horario" required style="min-width: 200px;">
                <option value="">Seleccionar</option>
                <?php foreach ($horarios_all as $h): ?>
                    <option value="<?php echo $h['id_horario']; ?>"
                        <?php echo ($h['id_horario'] == $id_horario_editar) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($h['nombre_horario']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-group">
            <label>Desde</label>
            <input type="date" name="fecha_inicio" required value="<?php echo $fecha_inicio_editar; ?>">
        </div>

        <div class="filter-group">
            <label>Hasta</label>
            <input type="date" name="fecha_fin" required value="<?php echo $fecha_fin_editar; ?>">
        </div>

        <button type="submit" class="btn btn-primary">
            <?php echo $modo_edicion ? 'Guardar Cambios' : 'Crear Asignación'; ?>
        </button>
        
        <?php if ($modo_edicion): ?>
            <button type="submit" name="accion_post" value="eliminar" 
                    class="btn btn-secondary" style="color: #c0392b; margin-left: 10px;"
                    onclick="return confirm('¿Seguro que deseas ELIMINAR este turno?');">
                🗑 Eliminar
            </button>
        <?php endif; ?>
    </form>
</div>

<!-- 2. TABLA PRINCIPAL: ESTADO DEL PERSONAL -->
<div class="report-container">
    <div class="report-actions">
        <h2>Estado Actual del Personal (Hoy: <?php echo date('d/m/Y'); ?>)</h2>
    </div>
    <div class="report-table-wrapper">
        <table class="report-table">
            <thead>
                <tr>
                    <th>Empleado</th>
                    <th>DNI</th>
                    <th>Área</th>
                    <th>Estado Actual</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($personal_rotativo as $p): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($p['nombre']); ?></td>
                        <td><?php echo htmlspecialchars($p['dni']); ?></td>
                        <td><?php echo htmlspecialchars($p['nombre_area']); ?></td>
                        <td>
                            <?php if ($p['id_asignacion_activa']): ?>
                                <span class="text-success" style="font-weight:bold;">
                                    ● <?php echo htmlspecialchars($p['nombre_horario_activo']); ?>
                                </span>
                                <br>
                                <small style="color:#666;">
                                    Hasta: <?php echo date('d/m', strtotime($p['fecha_fin'])); ?>
                                </small>
                            <?php else: ?>
                                <span style="color:#c0392b; font-weight:bold;">● Sin turno hoy</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($p['id_asignacion_activa']): ?>
                                <a href="gestionar_asignaciones.php?accion=editar&id=<?php echo $p['id_asignacion_activa']; ?>" 
                                   class="btn btn-secondary" style="padding: 5px 10px; font-size: 0.8rem;">
                                   ✏️ Corregir
                                </a>
                            <?php else: ?>
                                <a href="gestionar_asignaciones.php?accion=asignar&id_emp=<?php echo $p['id_empleado']; ?>" 
                                   class="btn btn-primary" style="padding: 5px 10px; font-size: 0.8rem;">
                                   ➕ Asignar
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- 3. TABLA FUTURA -->
<?php if (!empty($asignaciones_futuras)): ?>
<div class="report-container report-section">
    <div class="report-actions">
        <h2>📅 Próximas Asignaciones Programadas</h2>
    </div>
    <div class="report-table-wrapper">
        <table class="report-table">
            <thead>
                <tr>
                    <th>Empleado</th>
                    <th>Horario Futuro</th>
                    <th>Fecha Inicio</th>
                    <th>Fecha Fin</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($asignaciones_futuras as $fut): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($fut['nombre']); ?></td>
                        <td><?php echo htmlspecialchars($fut['nombre_horario']); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($fut['fecha_inicio'])); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($fut['fecha_fin'])); ?></td>
                        <td>
                            <a href="gestionar_asignaciones.php?accion=editar&id=<?php echo $fut['id_asignacion']; ?>" 
                               style="text-decoration: underline; color: var(--nefusac-verde-oscuro);">
                               Editar
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include 'masterdash/admin_footer.php'; ?>