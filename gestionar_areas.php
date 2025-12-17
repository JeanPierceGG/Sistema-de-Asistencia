<?php
include 'masterdash/admin_header.php'; 
require 'conexion.php';

// --- LÓGICA DEL FORMULARIO ---
$mensaje = "";
$tipo_mensaje = "";

// Variables para edición
$id_area_editar = "";
$nombre_editar = "";
$minutos_editar = 45; // Valor por defecto
$modo_edicion = false;

// A. CARGAR DATOS PARA EDICIÓN
if (isset($_GET['accion']) && $_GET['accion'] == 'editar' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM Areas WHERE id_area = ?");
    $stmt->execute([$_GET['id']]);
    $area_actual = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($area_actual) {
        $modo_edicion = true;
        $id_area_editar = $area_actual['id_area'];
        $nombre_editar = $area_actual['nombre_area'];
        $minutos_editar = $area_actual['minutos_refrigerio_permitidos'];
    }
}

// B. PROCESAR POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion_post = $_POST['accion_post'] ?? '';
    $nombre = trim($_POST['nombre'] ?? '');
    $minutos = (int)($_POST['minutos'] ?? 0);
    
    try {
        if ($accion_post === 'crear') {
            // Validar duplicados
            $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM Areas WHERE nombre_area = ?");
            $stmt_check->execute([$nombre]);
            if ($stmt_check->fetchColumn() > 0) {
                throw new Exception("Ya existe un área con ese nombre.");
            }

            $sql = "INSERT INTO Areas (nombre_area, minutos_refrigerio_permitidos) VALUES (?, ?)";
            $pdo->prepare($sql)->execute([$nombre, $minutos]);
            
            $mensaje = "Área creada correctamente.";
            $tipo_mensaje = "success";
        }
        elseif ($accion_post === 'actualizar') {
            $id_area = $_POST['id_area'];
            $sql = "UPDATE Areas SET nombre_area=?, minutos_refrigerio_permitidos=? WHERE id_area=?";
            $pdo->prepare($sql)->execute([$nombre, $minutos, $id_area]);
            
            $mensaje = "Área actualizada correctamente.";
            $tipo_mensaje = "success";
            $modo_edicion = false; 
            $nombre_editar = ""; $minutos_editar = 45;
        }
        elseif ($accion_post === 'eliminar') {
            $id_area = $_POST['id_area'];
            
            // Verificar si hay empleados en esta área antes de borrar
            $stmt_check_emp = $pdo->prepare("SELECT COUNT(*) FROM Empleados WHERE id_area = ?");
            $stmt_check_emp->execute([$id_area]);
            if ($stmt_check_emp->fetchColumn() > 0) {
                throw new Exception("No puedes eliminar esta área porque tiene empleados asignados.");
            }

            $pdo->prepare("DELETE FROM Areas WHERE id_area = ?")->execute([$id_area]);
            $mensaje = "Área eliminada.";
            $tipo_mensaje = "success";
        }

    } catch (Exception $e) {
        $mensaje = "Error: " . $e->getMessage();
        $tipo_mensaje = "error";
    }
}

// --- 2. LISTA DE ÁREAS ---
// Contamos cuántos empleados tiene cada área para mostrarlo en la tabla
$sql_lista = "
    SELECT A.*, 
    (SELECT COUNT(*) FROM Empleados E WHERE E.id_area = A.id_area) as total_empleados
    FROM Areas A 
    ORDER BY A.nombre_area ASC
";
$areas = $pdo->query($sql_lista)->fetchAll(PDO::FETCH_ASSOC);
?>

<h1>Gestión de Áreas</h1>

<?php if (!empty($mensaje)): ?>
    <div style="padding: 15px; margin-bottom: 20px; border-radius: 8px; 
         background-color: <?php echo ($tipo_mensaje == 'success') ? '#d4edda' : '#f8d7da'; ?>; 
         color: <?php echo ($tipo_mensaje == 'success') ? '#155724' : '#721c24'; ?>;">
        <?php echo htmlspecialchars($mensaje); ?>
    </div>
<?php endif; ?>

<!-- 1. FORMULARIO -->
<div class="report-container" id="formulario-area">
    <div style="padding: 20px; border-bottom: 1px solid #eee; display:flex; justify-content:space-between; align-items:center;">
        <h3 style="margin:0;">
            <?php echo $modo_edicion ? '✏️ Editando Área' : '➕ Nueva Área'; ?>
        </h3>
        <?php if ($modo_edicion): ?>
            <a href="gestionar_areas.php" class="btn btn-neutral" style="padding: 5px 10px;">Cancelar</a>
        <?php endif; ?>
    </div>

    <form action="gestionar_areas.php" method="POST" class="report-filters" style="align-items: flex-end;">
        <input type="hidden" name="accion_post" value="<?php echo $modo_edicion ? 'actualizar' : 'crear'; ?>">
        <?php if ($modo_edicion): ?>
            <input type="hidden" name="id_area" value="<?php echo $id_area_editar; ?>">
        <?php endif; ?>

        <div class="filter-group" style="flex-grow: 1;">
            <label>Nombre del Área</label>
            <input type="text" name="nombre" required placeholder="Ejemplo: PRODUCCION" 
                   value="<?php echo htmlspecialchars($nombre_editar); ?>" style="width: 100%;">
        </div>

        <div class="filter-group">
            <label>Refrigerio Permitido (min)</label>
            <input type="number" name="minutos" required min="0" max="180" 
                   value="<?php echo $minutos_editar; ?>" style="width: 150px;">
        </div>

        <button type="submit" class="btn btn-primary">
            <?php echo $modo_edicion ? 'Guardar Cambios' : 'Crear Área'; ?>
        </button>
    </form>
</div>

<!-- 2. LISTA -->
<div class="report-container report-section">
    <div class="report-actions">
        <h2>Áreas Registradas</h2>
    </div>
    <div class="report-table-wrapper">
        <table class="report-table">
            <thead>
                <tr>
                    <th>Nombre Área</th>
                    <th>Tiempo Refrigerio</th>
                    <th>Empleados Asignados</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($areas as $a): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($a['nombre_area']); ?></strong></td>
                        <td>
                            <span style="background: #e8f5e9; color: #2e7d32; padding: 4px 8px; border-radius: 4px; font-weight: 600; font-size: 0.9rem;">
                                <?php echo $a['minutos_refrigerio_permitidos']; ?> min
                            </span>
                        </td>
                        <td><?php echo $a['total_empleados']; ?> empleados</td>
                        
                        <td style="display: flex; gap: 5px;">
                            <a href="gestionar_areas.php?accion=editar&id=<?php echo $a['id_area']; ?>" 
                               class="btn btn-secondary" style="padding: 5px 10px; font-size: 0.8rem;">
                               ✏️
                            </a>

                            <!-- Solo permitir borrar si no tiene empleados -->
                            <?php if ($a['total_empleados'] == 0): ?>
                                <form action="gestionar_areas.php" method="POST" style="margin:0;" 
                                      onsubmit="return confirm('¿Eliminar esta área?');">
                                    <input type="hidden" name="accion_post" value="eliminar">
                                    <input type="hidden" name="id_area" value="<?php echo $a['id_area']; ?>">
                                    <button type="submit" class="btn btn-secondary" 
                                            style="padding: 5px 10px; font-size: 0.8rem; color: #c0392b; border-color: #f5c6cb;">
                                        🗑
                                    </button>
                                </form>
                            <?php else: ?>
                                <button disabled class="btn btn-secondary" 
                                        style="padding: 5px 10px; font-size: 0.8rem; opacity: 0.5; cursor: not-allowed;" 
                                        title="No se puede eliminar porque tiene empleados">
                                    🔒
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'masterdash/admin_footer.php'; ?>