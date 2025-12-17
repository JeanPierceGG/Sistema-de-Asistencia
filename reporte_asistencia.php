<?php
include 'masterdash/admin_header.php'; // Carga el menú y la seguridad
require 'conexion.php'; // Sube un nivel para encontrar la conexión

// --- LÓGICA DE FILTROS (ACTUALIZADO) ---
$fecha_inicio_default = date('Y-m-d'); // Por defecto, muestra HOY
$fecha_fin_default = date('Y-m-d');

$fecha_inicio = $_GET['fecha_inicio'] ?? $fecha_inicio_default;
$fecha_fin = $_GET['fecha_fin'] ?? $fecha_fin_default;
// ¡NUEVOS FILTROS!
$dni_filtro = $_GET['dni'] ?? '';
$nombre_filtro = $_GET['nombre'] ?? '';

// --- LÓGICA DE LA CONSULTA SQL (ACTUALIZADO) ---
$reporte_data = [];
try {
    
    // 1. Construimos la consulta base
    $sql_base = "
        FROM Asistencia A
        JOIN Empleados E ON A.id_empleado = E.id_empleado
        WHERE
            DATE(A.fecha_hora_ingreso) BETWEEN ? AND ?
            AND A.tipo_registro IN ('Ingreso', 'Salida')
    ";
    
    // 2. Creamos el array de parámetros
    $params = [$fecha_inicio, $fecha_fin];
    
    // 3. Añadimos filtros dinámicamente
    if (!empty($dni_filtro)) {
        $sql_base .= " AND E.dni = ?";
        $params[] = $dni_filtro;
    }
    if (!empty($nombre_filtro)) {
        // Usamos LIKE para búsqueda parcial de nombre
        $sql_base .= " AND E.nombre LIKE ?";
        $params[] = '%' . $nombre_filtro . '%';
    }

    // 4. Construimos la consulta final
    $sql_final = "
        SELECT
            E.nombre, 
            E.dni, 
            DATE(A.fecha_hora_ingreso) as fecha_registro,
            TIME(A.fecha_hora_ingreso) as hora_registro,
            A.tipo_registro,
            A.hora_pautada, 
            A.minutos_tarde
        " . $sql_base . "
        ORDER BY A.fecha_hora_ingreso DESC;
    ";
    
    $stmt = $pdo->prepare($sql_final);
    $stmt->execute($params); // Ejecutamos con los parámetros dinámicos
    $reporte_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    echo '<p>Error al cargar el reporte: ' . $e->getMessage() . '</p>';
}
?>

<h1>Reporte de Asistencia (Ingreso y Salida)</h1>

<!-- Contenedor principal con fondo blanco -->
<div class="report-container">

    <!-- Formulario de Filtros (ACTUALIZADO) -->
    <form action="reporte_asistencia.php" method="GET" class="report-filters">
        <!-- Filtros de Fecha -->
        <div class="filter-group">
            <label for="fecha_inicio">Fecha Inicio</label>
            <input type="date" id="fecha_inicio" name="fecha_inicio" value="<?php echo htmlspecialchars($fecha_inicio); ?>">
        </div>
        <div class="filter-group">
            <label for="fecha_fin">Fecha Fin</label>
            <input type="date" id="fecha_fin" name="fecha_fin" value="<?php echo htmlspecialchars($fecha_fin); ?>">
        </div>

        <!-- ¡NUEVOS FILTROS! -->
        <div class="filter-group">
            <label for="dni">DNI</label>
            <input type="text" id="dni" name="dni" placeholder="Buscar por DNI" value="<?php echo htmlspecialchars($dni_filtro); ?>">
        </div>
        <div class="filter-group">
            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" placeholder="Buscar por Nombre" value="<?php echo htmlspecialchars($nombre_filtro); ?>">
        </div>
        
        <!-- Botones de Acción -->
        <button type="submit" class="btn btn-primary">Filtrar</button>
        <!-- ¡NUEVO BOTÓN LIMPIAR! -->
        <a href="reporte_asistencia.php" class="btn btn-neutral">Limpiar</a>
    </form>

    <!-- Botón de Exportar -->
    <div class="report-actions">
        <button id="btnExportar" class="btn btn-secondary">Exportar a Excel</button>
    </div>

    <!-- Wrapper de la Tabla (Sin cambios) -->
    <div class="report-table-wrapper">
        <table class="report-table" id="tablaReporteAsistencia">
            <!-- (El contenido de la tabla <thead> y <tbody> no cambia) -->
            <thead>
                <tr>
                    <th>Empleado</th>
                    <th>DNI</th>
                    <th>Fecha</th> <!-- Separado -->
                    <th>Hora</th>  <!-- Separado -->
                    <th>Tipo de Marcación</th>
                    <th>Hora Pautada</th>
                    <th>Minutos Tarde</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($reporte_data)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 20px;">No se encontraron marcaciones para estos filtros.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($reporte_data as $fila): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($fila['nombre']); ?></td>
                            <td><?php echo htmlspecialchars($fila['dni']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($fila['fecha_registro'])); ?></td>
                            <td><?php echo htmlspecialchars($fila['hora_registro']); ?></td>
                            <td><?php echo htmlspecialchars($fila['tipo_registro']); ?></td>
                            <td><?php echo htmlspecialchars($fila['hora_pautada']); ?></td>
                            <td class="<?php echo ($fila['minutos_tarde'] > 0) ? 'text-danger' : ''; ?>">
                                <?php echo $fila['minutos_tarde']; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>


<script>
document.getElementById('btnExportar').addEventListener('click', function() {
    // 1. Seleccionar la tabla
    var tabla = document.getElementById('tablaReporteAsistencia'); // Ojo: Asegúrate que el ID coincida (ej: tablaReporteAsistencia o tablaReporteRefrigerio)
    
    // 2. Convertir la tabla a un libro de Excel (SheetJS)
    var workbook = XLSX.utils.table_to_book(tabla, { sheet: "Reporte", raw: true });

    // 3. Obtener las fechas para el nombre del archivo
    var fechaInicio = document.getElementById('fecha_inicio').value;
    var nombreArchivo = `Reporte_Asistencia_${fechaInicio}.xlsx`; // ¡Extensión .xlsx!

    // 4. Descargar
    XLSX.writeFile(workbook, nombreArchivo);
});
</script>

<?php
include 'masterdash/admin_footer.php'; // Carga el final de la página
?>