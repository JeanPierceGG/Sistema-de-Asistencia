<?php
include 'masterdash/admin_header.php'; 
require 'conexion.php'; 

// --- LÓGICA DE FILTROS ---
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01'); // Primer día del mes actual
$fecha_fin    = $_GET['fecha_fin'] ?? date('Y-m-30');
$dni_filtro   = $_GET['dni'] ?? '';
$nombre_filtro = $_GET['nombre'] ?? '';

// --- CONSULTA SQL ---
// Consultamos Asignacion_Horario y hacemos JOIN con Horarios para ver el nombre
$sql = "
    SELECT 
        AH.id_asignacion,
        E.nombre,
        E.dni,
        H.nombre_horario, 
        AH.fecha_inicio,
        AH.fecha_fin
    FROM Asignacion_Horario AH
    JOIN Empleados E ON AH.id_empleado = E.id_empleado
    JOIN Horarios H ON AH.id_horario = H.id_horario
    WHERE AH.fecha_inicio BETWEEN ? AND ?
";

$params = [$fecha_inicio, $fecha_fin];

if (!empty($dni_filtro)) {
    $sql .= " AND E.dni LIKE ?";
    $params[] = "%$dni_filtro%";
}

if (!empty($nombre_filtro)) {
    $sql .= " AND E.nombre LIKE ?";
    $params[] = "%$nombre_filtro%";
}

$sql .= " ORDER BY AH.fecha_inicio DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$historial = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h1>Historial de Asignaciones</h1>

<div class="report-container">
    <h3 style="margin-top:10px; margin-left:10px; color:#333; border-bottom: 1px solid #eee; padding-bottom: 10px;">
        Filtros de Búsqueda
    </h3>

    <!-- FORMULARIO DE FILTROS -->
    <form action="historial_asignaciones.php" method="GET" class="report-filters" style="margin-bottom: 20px; margin-top: 20px;">
        <div class="filter-group">
            <label>Fecha Inicio (Asignación)</label>
            <input type="date" name="fecha_inicio" value="<?php echo $fecha_inicio; ?>">
        </div>
        <div class="filter-group">
            <label>Fecha Fin</label>
            <input type="date" name="fecha_fin" value="<?php echo $fecha_fin; ?>">
        </div>
        <div class="filter-group">
            <label>DNI</label>
            <input type="text" name="dni" placeholder="Buscar por DNI" value="<?php echo htmlspecialchars($dni_filtro); ?>">
        </div>
        <div class="filter-group">
            <label>Nombre</label>
            <input type="text" name="nombre" placeholder="Buscar por Nombre" value="<?php echo htmlspecialchars($nombre_filtro); ?>">
        </div>
        
        <button type="submit" class="btn btn-primary">Filtrar</button>
        <a href="historial_asignaciones.php" class="btn btn-neutral">Limpiar</a>
    </form>

    <div class="report-actions">
        <button id="btnExportarHistorial" class="btn btn-secondary">Exportar a Excel</button>
    </div>

    <div class="report-table-wrapper">
        <table class="report-table" id="tablaHistorialReporte">
            <thead>
                <tr>
                    <th>Empleado</th>
                    <th>DNI</th>
                    <th>Horario Asignado</th>
                    <th>Fecha Inicio</th>
                    <th>Fecha Fin</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($historial)): ?>
                    <tr><td colspan="5" style="text-align:center; padding:20px;">No se encontraron registros.</td></tr>
                <?php else: ?>
                    <?php foreach ($historial as $fila): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($fila['nombre']); ?></strong></td>
                            <td><?php echo htmlspecialchars($fila['dni']); ?></td>
                            <td style="color:#2c3e50; font-weight:bold;">
                                <?php echo htmlspecialchars($fila['nombre_horario']); ?>
                            </td>
                            <td><?php echo date('d/m/Y', strtotime($fila['fecha_inicio'])); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($fila['fecha_fin'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    var btnExportar = document.getElementById('btnExportarHistorial');
    if (btnExportar) {
        btnExportar.addEventListener('click', function() {
            var tabla = document.getElementById('tablaHistorialReporte');
            // raw: true mantiene el texto tal cual
            var ws = XLSX.utils.table_to_sheet(tabla, { raw: true });
            var wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, "Historial");
            XLSX.writeFile(wb, "Historial_Asignaciones.xlsx");
        });
    }
</script>

<?php include 'masterdash/admin_footer.php'; ?>