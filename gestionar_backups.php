<?php
include 'masterdash/admin_header.php'; 
require 'conexion.php';

$mensaje = "";
$tipo_mensaje = "";
$carpeta_backups = __DIR__ . '/backups_automaticos/';

// Asegurar que la carpeta existe
if (!file_exists($carpeta_backups)) {
    mkdir($carpeta_backups, 0777, true);
}

// --- LIMPIEZA AUTOMÁTICA (Borrar backups > 365 días) ---
// Esta sección se ejecuta cada vez que cargas la página.
$dias_para_borrar = 365; //
$archivos_en_carpeta = glob($carpeta_backups . "*.sql");
$ahora = time();
$contador_borrados = 0;

foreach ($archivos_en_carpeta as $archivo) {
    if (is_file($archivo)) {
        // filemtime obtiene la fecha de última modificación del archivo
        // 60*60*24*30 = Segundos en 30 días
        if ($ahora - filemtime($archivo) >= 60 * 60 * 24 * $dias_para_borrar) {
            unlink($archivo); // Borra el archivo
            $contador_borrados++;
        }
    }
}

// Opcional: Avisar si se hizo limpieza
if ($contador_borrados > 0) {
    $mensaje = "Mantenimiento Automático: Se han eliminado $contador_borrados respaldos antiguos (más de $dias_para_borrar días).";
    $tipo_mensaje = "success"; 
}

// --- LÓGICA DE ACCIONES ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    // GENERAR CONTENIDO SQL (Común para ambas opciones)
    if ($accion == 'download_now' || $accion == 'save_server') {
        $fecha = date('Y-m-d_H-i-s');
        
        // 1. Obtener tablas
        $tablas = [];
        $stmt = $pdo->query("SHOW TABLES");
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            $tablas[] = $row[0];
        }

        // 2. Construir SQL
        $sql_content = "-- RESPALDO SISTEMA NEFUSAC\n";
        $sql_content .= "-- Fecha: " . date('d/m/Y H:i:s') . "\n";
        $sql_content .= "-- Generado por: " . ($_SESSION['admin_nombre'] ?? 'Sistema') . "\n\n";
        $sql_content .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tablas as $tabla) {
            $row2 = $pdo->query("SHOW CREATE TABLE $tabla")->fetch(PDO::FETCH_NUM);
            $sql_content .= "\n\n" . $row2[1] . ";\n\n";
            $stmt_data = $pdo->query("SELECT * FROM $tabla");
            while ($row = $stmt_data->fetch(PDO::FETCH_ASSOC)) {
                $valores = array_map(function($val) use ($pdo) {
                    return ($val === null) ? "NULL" : $pdo->quote($val);
                }, array_values($row));
                $sql_content .= "INSERT INTO $tabla VALUES (" . implode(", ", $valores) . ");\n";
            }
        }
        $sql_content .= "\nSET FOREIGN_KEY_CHECKS=1;";

        // OPCIÓN A: DESCARGAR AHORA (Stream)
        if ($accion == 'download_now') {
            $nombre_archivo = "Respaldo_Nefusac_{$fecha}.sql";
            header('Content-Type: application/octet-stream');
            header("Content-Transfer-Encoding: Binary");
            header("Content-disposition: attachment; filename=\"" . $nombre_archivo . "\"");
            echo $sql_content;
            exit;
        }

        // OPCIÓN B: GUARDAR EN SERVIDOR
        elseif ($accion == 'save_server') {
            $nombre_archivo = "Backup_Nefusac_{$fecha}.sql";
            if (file_put_contents($carpeta_backups . $nombre_archivo, $sql_content)) {
                $mensaje = "Respaldo guardado exitosamente en el servidor.";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al guardar el archivo en la carpeta de backups.";
                $tipo_mensaje = "error";
            }
        }
    }

    // ACCIÓN: ELIMINAR ARCHIVO DEL SERVIDOR
    if ($accion == 'delete_file') {
        $archivo_a_borrar = $_POST['archivo_nombre'] ?? '';
        // Validación de seguridad básica para evitar borrar cosas fuera de la carpeta
        $ruta_segura = realpath($carpeta_backups . $archivo_a_borrar);
        if ($ruta_segura && strpos($ruta_segura, realpath($carpeta_backups)) === 0 && file_exists($ruta_segura)) {
            unlink($ruta_segura);
            $mensaje = "Archivo eliminado correctamente.";
            $tipo_mensaje = "success";
        } else {
            $mensaje = "Error: Archivo no válido.";
            $tipo_mensaje = "error";
        }
    }
}

// --- LISTAR ARCHIVOS EXISTENTES ---
$archivos_sql = glob($carpeta_backups . "*.sql");
// Ordenar por fecha (más reciente primero)
usort($archivos_sql, function($a, $b) {
    return filemtime($b) - filemtime($a);
});
?>

<h1>Centro de Respaldos y Copias de Seguridad</h1>

<?php if (!empty($mensaje)): ?>
    <div style="padding: 15px; margin-bottom: 20px; border-radius: 8px; 
         background-color: <?php echo ($tipo_mensaje == 'success') ? '#d4edda' : '#f8d7da'; ?>; 
         color: <?php echo ($tipo_mensaje == 'success') ? '#155724' : '#721c24'; ?>;">
        <?php echo htmlspecialchars($mensaje); ?>
    </div>
<?php endif; ?>

<!-- 1. ACCIONES RÁPIDAS -->
<div class="report-container" style="padding: 30px; display: flex; gap: 20px; flex-wrap: wrap; align-items: center; justify-content: center;">
    
    <!-- Opción 1: Descargar -->
    <form action="gestionar_backups.php" method="POST" style="text-align: center;">
        <input type="hidden" name="accion" value="download_now">
        <div style="font-size: 2rem; margin-bottom: 10px;">📥</div>
        <button type="submit" class="btn btn-primary">
            Descargar en mi PC
        </button>
        <p style="font-size: 0.8rem; color: #666; margin-top: 5px;">Guarda el archivo .sql en tu equipo</p>
    </form>

    <div style="width: 1px; background: #ddd; height: 100px; margin: 0 20px;"></div>

    <!-- Opción 2: Guardar en Servidor -->
    <form action="gestionar_backups.php" method="POST" style="text-align: center;">
        <input type="hidden" name="accion" value="save_server">
        <div style="font-size: 2rem; margin-bottom: 10px;">☁️</div>
        <button type="submit" class="btn btn-secondary">
            Guardar en Servidor
        </button>
        <p style="font-size: 0.8rem; color: #666; margin-top: 5px;">Crea una copia en la carpeta interna</p>
    </form>

</div>

<!-- 2. HISTORIAL DE BACKUPS EN SERVIDOR -->
<div class="report-container report-section">
    <div class="report-actions">
        <h2>Historial en Servidor (<?php echo count($archivos_sql); ?>)</h2>
    </div>
    
    <div class="report-table-wrapper">
        <table class="report-table">
            <thead>
                <tr>
                    <th>Nombre del Archivo</th>
                    <th>Fecha de Creación</th>
                    <th>Tamaño</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($archivos_sql)): ?>
                    <tr>
                        <td colspan="4" style="text-align: center; padding: 20px;">No hay respaldos guardados en el servidor.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($archivos_sql as $ruta): 
                        $nombre = basename($ruta);
                        $fecha = date("d/m/Y H:i:s", filemtime($ruta));
                        $size = round(filesize($ruta) / 1024, 2) . " KB";
                    ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($nombre); ?></strong></td>
                            <td><?php echo $fecha; ?></td>
                            <td><?php echo $size; ?></td>
                            <td style="display: flex; gap: 5px;">
                                <!-- Descargar uno específico -->
                                <a href="backups_automaticos/<?php echo $nombre; ?>" download class="btn btn-secondary" style="padding: 5px 10px; font-size: 0.8rem;">
                                    ⬇️ Descargar
                                </a>

                                <!-- Eliminar -->
                                <form action="gestionar_backups.php" method="POST" style="margin:0;" onsubmit="return confirm('¿Borrar este respaldo permanentemente?');">
                                    <input type="hidden" name="accion" value="delete_file">
                                    <input type="hidden" name="archivo_nombre" value="<?php echo $nombre; ?>">
                                    <button type="submit" class="btn btn-secondary" style="padding: 5px 10px; font-size: 0.8rem; color: #c0392b; border-color: #f5c6cb;">
                                        🗑
                                    </button>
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