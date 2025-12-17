<?php
include 'masterdash/admin_header.php'; 
require 'conexion.php';

// --- 1. LÓGICA DEL FORMULARIO (CREAR / ACTUALIZAR / CAMBIAR ESTADO) ---
$mensaje = "";
$tipo_mensaje = "";

// Variables para el formulario (edición)
$id_empleado_editar = "";
$dni_editar = "";
$nombre_editar = "";
$id_area_editar = "";
$id_horario_editar = ""; // Puede ser NULL (Rotativo)
$modo_edicion = false;

// A. CARGAR DATOS PARA EDICIÓN
if (isset($_GET['accion']) && $_GET['accion'] == 'editar' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM Empleados WHERE id_empleado = ?");
    $stmt->execute([$_GET['id']]);
    $emp_actual = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($emp_actual) {
        $modo_edicion = true;
        $id_empleado_editar = $emp_actual['id_empleado'];
        $dni_editar = $emp_actual['dni'];
        $nombre_editar = $emp_actual['nombre'];
        $id_area_editar = $emp_actual['id_area'];
        $id_horario_editar = $emp_actual['id_horario'];
    }
}

// B. PROCESAR POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion_post = $_POST['accion_post'] ?? '';
    
    // Datos del formulario
    $dni = trim($_POST['dni'] ?? '');
    $nombre = trim($_POST['nombre'] ?? '');
    $id_area = $_POST['id_area'] ?? '';
    // Si el horario es vacío "", lo convertimos a NULL para la BD
    $id_horario = !empty($_POST['id_horario']) ? $_POST['id_horario'] : NULL;
    
    try {
        if ($accion_post === 'crear') {
            // Verificar DNI duplicado
            $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM Empleados WHERE dni = ?");
            $stmt_check->execute([$dni]);
            if ($stmt_check->fetchColumn() > 0) {
                throw new Exception("El DNI ingresado ya existe en el sistema.");
            }

            $sql = "INSERT INTO Empleados (dni, nombre, id_area, id_horario, activo) VALUES (?, ?, ?, ?, 1)";
            $pdo->prepare($sql)->execute([$dni, $nombre, $id_area, $id_horario]);
            $mensaje = "Empleado registrado correctamente.";
            $tipo_mensaje = "success";
        }
        elseif ($accion_post === 'actualizar') {
            $id_empleado = $_POST['id_empleado'];
            $sql = "UPDATE Empleados SET dni=?, nombre=?, id_area=?, id_horario=? WHERE id_empleado=?";
            $pdo->prepare($sql)->execute([$dni, $nombre, $id_area, $id_horario, $id_empleado]);
            
            $mensaje = "Datos actualizados correctamente.";
            $tipo_mensaje = "success";
            $modo_edicion = false; // Salir de edición
            $dni_editar = ""; $nombre_editar = ""; // Limpiar
        }
        elseif ($accion_post === 'cambiar_estado') {
            $id_empleado = $_POST['id_empleado'];
            $nuevo_estado = $_POST['nuevo_estado']; // 1 o 0
            $pdo->prepare("UPDATE Empleados SET activo=? WHERE id_empleado=?")->execute([$nuevo_estado, $id_empleado]);
            
            $mensaje = "Estado del empleado actualizado.";
            $tipo_mensaje = "success";
        }

    } catch (Exception $e) {
        $mensaje = "Error: " . $e->getMessage();
        $tipo_mensaje = "error";
    }
}

// --- 2. LÓGICA DE BÚSQUEDA Y LISTADO ---

// Capturar el término de búsqueda si existe
$busqueda = $_GET['busqueda'] ?? '';

// Construir la consulta SQL dinámica
$sql_lista = "
    SELECT 
        E.id_empleado, E.dni, E.nombre, E.activo,
        A.nombre_area,
        H.nombre_horario
    FROM Empleados E
    LEFT JOIN Areas A ON E.id_area = A.id_area
    LEFT JOIN Horarios H ON E.id_horario = H.id_horario
";

// Si hay búsqueda, añadimos el WHERE
$params_busqueda = [];
if (!empty($busqueda)) {
    $sql_lista .= " WHERE E.nombre LIKE ? OR E.dni LIKE ? ";
    $params_busqueda[] = "%$busqueda%";
    $params_busqueda[] = "%$busqueda%";
}

$sql_lista .= " ORDER BY E.nombre ASC";

// Ejecutar la consulta con o sin parámetros
$stmt_lista = $pdo->prepare($sql_lista);
$stmt_lista->execute($params_busqueda);
$empleados = $stmt_lista->fetchAll(PDO::FETCH_ASSOC);

// Dropdowns
$areas = $pdo->query("SELECT * FROM Areas ORDER BY nombre_area ASC")->fetchAll(PDO::FETCH_ASSOC);
$horarios = $pdo->query("SELECT * FROM Horarios ORDER BY nombre_horario ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<h1>Gestión de Empleados</h1>

<?php if (!empty($mensaje)): ?>
    <div style="padding: 15px; margin-bottom: 20px; border-radius: 8px; 
         background-color: <?php echo ($tipo_mensaje == 'success') ? '#d4edda' : '#f8d7da'; ?>; 
         color: <?php echo ($tipo_mensaje == 'success') ? '#155724' : '#721c24'; ?>;">
        <?php echo htmlspecialchars($mensaje); ?>
    </div>
<?php endif; ?>

<!-- ========================================== -->
<!-- 1. FORMULARIO DE GESTIÓN (CREAR/EDITAR) -->
<!-- ========================================== -->
<div class="report-container" id="formulario-empleado">
    <div style="padding: 20px; border-bottom: 1px solid #eee; display:flex; justify-content:space-between; align-items:center;">
        <h3 style="margin:0;">
            <?php echo $modo_edicion ? '✏️ Editando: ' . htmlspecialchars($nombre_editar) : '➕ Nuevo Empleado'; ?>
        </h3>
        <?php if ($modo_edicion): ?>
            <a href="gestionar_empleados.php" class="btn btn-neutral" style="padding: 5px 10px;">Cancelar</a>
        <?php endif; ?>
    </div>

    <form action="gestionar_empleados.php" method="POST" class="report-filters" style="align-items: flex-end;">
        <input type="hidden" name="accion_post" value="<?php echo $modo_edicion ? 'actualizar' : 'crear'; ?>">
        <?php if ($modo_edicion): ?>
            <input type="hidden" name="id_empleado" value="<?php echo $id_empleado_editar; ?>">
        <?php endif; ?>

        <div class="filter-group">
            <label>DNI</label>
            <input type="text" name="dni" required pattern="[0-9]+" minlength="8" maxlength="15" 
                   value="<?php echo htmlspecialchars($dni_editar); ?>">
        </div>

        <div class="filter-group" style="flex-grow: 1;">
            <label>Nombre Completo</label>
            <input type="text" name="nombre" required style="width: 100%;" 
                   value="<?php echo htmlspecialchars($nombre_editar); ?>">
        </div>

        <div class="filter-group">
            <label>Área</label>
            <select name="id_area" required>
                <option value="">Selecciona</option>
                <?php foreach ($areas as $a): ?>
                    <option value="<?php echo $a['id_area']; ?>" 
                        <?php echo ($a['id_area'] == $id_area_editar) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($a['nombre_area']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-group">
            <label>Horario Fijo</label>
            <select name="id_horario">
                <option value="">ROTATIVO</option>
                <?php foreach ($horarios as $h): ?>
                    <option value="<?php echo $h['id_horario']; ?>"
                        <?php echo ($h['id_horario'] == $id_horario_editar) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($h['nombre_horario']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn btn-primary">
            <?php echo $modo_edicion ? 'Guardar Cambios' : 'Registrar Empleado'; ?>
        </button>
    </form>
</div>

<!-- ========================================== -->
<!-- 2. LISTA DE EMPLEADOS (CON BUSCADOR)    -->
<!-- ========================================== -->
<div class="report-container report-section">
    
    <!-- BARRA DE BÚSQUEDA Y TÍTULO -->
    <div style="padding: 20px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 15px;">
        <h2 style="margin: 0;">Lista de Personal</h2>
        
        <form action="gestionar_empleados.php" method="GET" style="display: flex; gap: 10px;">
            <input type="text" name="busqueda" placeholder="Buscar por DNI o Nombre..." 
                   value="<?php echo htmlspecialchars($busqueda); ?>"
                   style="padding: 8px; border: 1px solid #ddd; border-radius: 6px; width: 250px;">
            
            <button type="submit" class="btn btn-secondary" style="padding: 8px 15px;">🔍 Buscar</button>
            
            <?php if (!empty($busqueda)): ?>
                <a href="gestionar_empleados.php" class="btn btn-neutral" style="padding: 8px 15px;">Limpiar</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="report-table-wrapper">
        <table class="report-table">
            <thead>
                <tr>
                    <th>DNI</th>
                    <th>Nombre</th>
                    <th>Área</th>
                    <th>Horario</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($empleados)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 20px; color: #666;">
                            No se encontraron empleados que coincidan con "<strong><?php echo htmlspecialchars($busqueda); ?></strong>".
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($empleados as $emp): ?>
                        <tr style="<?php echo (!$emp['activo']) ? 'background-color: #f9f9f9; color: #999;' : ''; ?>">
                            <td><?php echo htmlspecialchars($emp['dni']); ?></td>
                            <td><strong><?php echo htmlspecialchars($emp['nombre']); ?></strong></td>
                            <td><?php echo htmlspecialchars($emp['nombre_area']); ?></td>
                            
                            <td>
                                <?php if ($emp['nombre_horario']): ?>
                                    <?php echo htmlspecialchars($emp['nombre_horario']); ?>
                                <?php else: ?>
                                    <span style="color: var(--nefusac-verde-oscuro); font-weight:600; font-size:0.85rem; border: 1px solid var(--nefusac-verde); padding: 2px 6px; border-radius:4px;">
                                        🔄 ROTATIVO
                                    </span>
                                <?php endif; ?>
                            </td>

                            <!-- Estado (Activo/Inactivo) -->
                            <td>
                                <?php if ($emp['activo']): ?>
                                    <span class="text-success">Activo</span>
                                <?php else: ?>
                                    <span class="text-danger">Inactivo</span>
                                <?php endif; ?>
                            </td>

                            <!-- Acciones -->
                            <td style="display: flex; gap: 5px;">
                                <!-- Editar -->
                                <a href="gestionar_empleados.php?accion=editar&id=<?php echo $emp['id_empleado']; ?>" 
                                   class="btn btn-secondary" style="padding: 5px 10px; font-size: 0.8rem;">
                                   ✏️
                                </a>

                                <!-- Activar/Desactivar -->
                                <form action="gestionar_empleados.php" method="POST" style="margin:0;">
                                    <input type="hidden" name="accion_post" value="cambiar_estado">
                                    <input type="hidden" name="id_empleado" value="<?php echo $emp['id_empleado']; ?>">
                                    
                                    <?php if ($emp['activo']): ?>
                                        <input type="hidden" name="nuevo_estado" value="0">
                                        <button type="submit" class="btn btn-secondary" style="padding: 5px 10px; font-size: 0.8rem; color: #c0392b; border-color: #f5c6cb;" title="Dar de baja">
                                            🚫
                                        </button>
                                    <?php else: ?>
                                        <input type="hidden" name="nuevo_estado" value="1">
                                        <button type="submit" class="btn btn-secondary" style="padding: 5px 10px; font-size: 0.8rem; color: #27ae60; border-color: #c3e6cb;" title="Reactivar">
                                            ✅
                                        </button>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'masterdash/admin_footer.php'; ?>