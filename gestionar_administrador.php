<?php
include 'masterdash/admin_header.php'; 
require 'conexion.php';

// --- LÓGICA DEL FORMULARIO ---
$mensaje = "";
$tipo_mensaje = "";

// Variables para el formulario
$id_admin_editar = "";
$usuario_editar = "";
$nombre_editar = "";
$pregunta_editar = ""; // Nueva variable
$modo_edicion = false;

// A. CARGAR DATOS PARA EDICIÓN
if (isset($_GET['accion']) && $_GET['accion'] == 'editar' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM Administrador WHERE id_admin = ?");
    $stmt->execute([$_GET['id']]);
    $admin_actual = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($admin_actual) {
        $modo_edicion = true;
        $id_admin_editar = $admin_actual['id_admin'];
        $usuario_editar = $admin_actual['usuario'];
        $nombre_editar = $admin_actual['nombre_completo'];
        $pregunta_editar = $admin_actual['pregunta_seguridad']; // Cargamos la pregunta
    }
}

// B. PROCESAR POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion_post = $_POST['accion_post'] ?? '';
    
    $usuario = trim($_POST['usuario'] ?? '');
    $nombre = trim($_POST['nombre'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Nuevos campos de seguridad
    $pregunta = trim($_POST['pregunta'] ?? '');
    $respuesta = trim($_POST['respuesta'] ?? '');
    
    try {
        if ($accion_post === 'crear') {
            // Validaciones básicas
            if (empty($usuario) || empty($nombre) || empty($password) || empty($pregunta) || empty($respuesta)) {
                throw new Exception("Todos los campos son obligatorios para crear un usuario.");
            }

            // Verificar usuario duplicado
            $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM Administrador WHERE usuario = ?");
            $stmt_check->execute([$usuario]);
            if ($stmt_check->fetchColumn() > 0) {
                throw new Exception("El nombre de usuario ya existe.");
            }

            // Hashear contraseña y respuesta de seguridad
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $respuesta_hash = password_hash($respuesta, PASSWORD_DEFAULT);

            // Insertar con los nuevos campos
            $sql = "INSERT INTO Administrador (usuario, nombre_completo, password_hash, pregunta_seguridad, respuesta_seguridad) VALUES (?, ?, ?, ?, ?)";
            $pdo->prepare($sql)->execute([$usuario, $nombre, $password_hash, $pregunta, $respuesta_hash]);
            
            $mensaje = "Administrador creado correctamente.";
            $tipo_mensaje = "success";
        }
        elseif ($accion_post === 'actualizar') {
            $id_admin = $_POST['id_admin'];
            
            // Construcción dinámica de la consulta UPDATE
            // Empezamos con los campos básicos
            $campos_update = "usuario=?, nombre_completo=?, pregunta_seguridad=?";
            $valores_update = [$usuario, $nombre, $pregunta];

            // Si hay nueva contraseña, la agregamos al update
            if (!empty($password)) {
                $campos_update .= ", password_hash=?";
                $valores_update[] = password_hash($password, PASSWORD_DEFAULT);
            }

            // Si hay nueva respuesta de seguridad, la agregamos al update
            if (!empty($respuesta)) {
                $campos_update .= ", respuesta_seguridad=?";
                $valores_update[] = password_hash($respuesta, PASSWORD_DEFAULT);
            }

            // Agregamos el ID al final para el WHERE
            $valores_update[] = $id_admin;

            $sql = "UPDATE Administrador SET $campos_update WHERE id_admin=?";
            $pdo->prepare($sql)->execute($valores_update);
            
            $mensaje = "Datos del administrador actualizados.";
            $tipo_mensaje = "success";
            
            // Limpiar modo edición tras guardar
            $modo_edicion = false; 
            $usuario_editar = ""; $nombre_editar = ""; $pregunta_editar = "";
        }
        elseif ($accion_post === 'eliminar') {
            $id_admin = $_POST['id_admin'];
            
            if ($id_admin == $_SESSION['admin_id']) {
                throw new Exception("No puedes eliminar tu propia cuenta mientras estás conectado.");
            }

            $pdo->prepare("DELETE FROM Administrador WHERE id_admin = ?")->execute([$id_admin]);
            $mensaje = "Administrador eliminado.";
            $tipo_mensaje = "success";
        }

    } catch (Exception $e) {
        $mensaje = "Error: " . $e->getMessage();
        $tipo_mensaje = "error";
    }
}

// --- 2. LISTA DE ADMINISTRADORES ---
$admins = $pdo->query("SELECT * FROM Administrador ORDER BY fecha_creacion DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<h1>Gestión de Administradores</h1>
<small style="color: #c0392b;"><b>Nota:</b> Estos usuarios tienen acceso total al sistema.</small>

<?php if (!empty($mensaje)): ?>
    <div style="padding: 15px; margin-bottom: 20px; border-radius: 8px; 
         background-color: <?php echo ($tipo_mensaje == 'success') ? '#d4edda' : '#f8d7da'; ?>; 
         color: <?php echo ($tipo_mensaje == 'success') ? '#155724' : '#721c24'; ?>;">
        <?php echo htmlspecialchars($mensaje); ?>
    </div>
<?php endif; ?>

<!-- 1. FORMULARIO -->
<div class="report-container" id="formulario-admin">
    <div style="padding: 20px; border-bottom: 1px solid #eee; display:flex; justify-content:space-between;">
        <h3 style="margin:0;">
            <?php echo $modo_edicion ? '✏️ Editando Admin' : '➕ Nuevo Administrador'; ?>
        </h3>
        <?php if ($modo_edicion): ?>
            <a href="gestionar_administrador.php" class="btn btn-neutral" style="padding: 5px 10px;">Cancelar</a>
        <?php endif; ?>
    </div>

    <form action="gestionar_administrador.php" method="POST" class="report-filters" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; align-items: end;">
        <input type="hidden" name="accion_post" value="<?php echo $modo_edicion ? 'actualizar' : 'crear'; ?>">
        <?php if ($modo_edicion): ?>
            <input type="hidden" name="id_admin" value="<?php echo $id_admin_editar; ?>">
        <?php endif; ?>

        <!-- Fila 1: Datos de Acceso -->
        <div class="filter-group">
            <label>Usuario (Login)</label>
            <input type="text" name="usuario" required placeholder="Ej: admin" 
                   value="<?php echo htmlspecialchars($usuario_editar); ?>" style="width: 100%;">
        </div>

        <div class="filter-group">
            <label>Nombre Completo</label>
            <input type="text" name="nombre" required placeholder="Nombre Apellido"
                   value="<?php echo htmlspecialchars($nombre_editar); ?>" style="width: 100%;">
        </div>

        <div class="filter-group">
            <label><?php echo $modo_edicion ? 'Nueva Contraseña (Opcional)' : 'Contraseña'; ?></label>
            <input type="text" name="password" 
                   placeholder="<?php echo $modo_edicion ? 'Vacío para mantener' : 'Contraseña segura'; ?>" 
                   <?php echo $modo_edicion ? '' : 'required'; ?> style="width: 100%;">
        </div>

        <!-- Fila 2: Seguridad (Nueva) -->
        <div class="filter-group">
            <label>Pregunta de Seguridad</label>
            <input type="text" name="pregunta" required placeholder="Ej: Nombre de primera mascota"
                   value="<?php echo htmlspecialchars($pregunta_editar); ?>" style="width: 100%;">
        </div>

        <div class="filter-group">
            <label><?php echo $modo_edicion ? 'Nueva Respuesta (Opcional)' : 'Respuesta de Seguridad'; ?></label>
            <input type="text" name="respuesta" 
                   placeholder="<?php echo $modo_edicion ? 'Vacío para mantener' : 'Respuesta secreta'; ?>" 
                   <?php echo $modo_edicion ? '' : 'required'; ?> style="width: 100%;">
        </div>

        <div class="filter-group" style="display: flex; align-items: flex-end;">
            <button type="submit" class="btn btn-primary" style="width: 100%;">
                <?php echo $modo_edicion ? 'Guardar Cambios' : 'Crear Usuario'; ?>
            </button>
        </div>
    </form>
</div>

<!-- 2. LISTA -->
<div class="report-container report-section">
    <div class="report-actions">
        <h2>Usuarios con Acceso</h2>
    </div>
    <div class="report-table-wrapper">
        <table class="report-table">
            <thead>
                <tr>
                    <th>Usuario</th>
                    <th>Nombre</th>
                    <th>Pregunta Seguridad</th> <!-- Columna Nueva -->
                    <th>Fecha Creación</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($admins as $a): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($a['usuario']); ?></strong></td>
                        <td><?php echo htmlspecialchars($a['nombre_completo']); ?></td>
                        
                        <!-- Mostramos la pregunta para referencia rápida -->
                        <td style="color: #555; font-style: italic;">
                            <?php echo !empty($a['pregunta_seguridad']) ? htmlspecialchars($a['pregunta_seguridad']) : '<span style="color:#ccc;">No configurada</span>'; ?>
                        </td>
                        
                        <td><?php echo date('d/m/Y', strtotime($a['fecha_creacion'])); ?></td>
                        
                        <td style="display: flex; gap: 5px;">
                            <a href="gestionar_administrador.php?accion=editar&id=<?php echo $a['id_admin']; ?>" 
                               class="btn btn-secondary" style="padding: 5px 10px; font-size: 0.8rem;">
                               ✏️
                            </a>

                            <?php if ($a['id_admin'] != $_SESSION['admin_id']): ?>
                                <form action="gestionar_administrador.php" method="POST" style="margin:0;" 
                                      onsubmit="return confirm('¿Eliminar acceso a este usuario?');">
                                    <input type="hidden" name="accion_post" value="eliminar">
                                    <input type="hidden" name="id_admin" value="<?php echo $a['id_admin']; ?>">
                                    <button type="submit" class="btn btn-secondary" 
                                            style="padding: 5px 10px; font-size: 0.8rem; color: #c0392b; border-color: #f5c6cb;">
                                            🗑
                                    </button>
                                </form>
                            <?php else: ?>
                                <span style="font-size: 0.8rem; color: #999; padding: 5px;">(Tú)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'masterdash/admin_footer.php'; ?>