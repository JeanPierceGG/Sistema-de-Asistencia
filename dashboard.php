<?php
include 'masterdash/admin_header.php';
require 'conexion.php';

// --- CONSULTAS PARA KPI'S (Indicadores Clave de Desempeño) ---
$hoy = date('Y-m-d');

// 1. Total Empleados Activos
$total_emp = $pdo->query("SELECT COUNT(*) FROM Empleados WHERE activo = 1")->fetchColumn();

// 2. Asistencias de HOY (Cuántos han marcado ingreso)
$stmt_asist = $pdo->prepare("SELECT COUNT(*) FROM Asistencia WHERE tipo_registro = 'Ingreso' AND DATE(fecha_hora_ingreso) = ?");
$stmt_asist->execute([$hoy]);
$asistencias_hoy = $stmt_asist->fetchColumn();

// 3. Tardanzas de HOY (Cuántos llegaron tarde)
$stmt_tarde = $pdo->prepare("SELECT COUNT(*) FROM Asistencia WHERE tipo_registro = 'Ingreso' AND minutos_tarde > 0 AND DATE(fecha_hora_ingreso) = ?");
$stmt_tarde->execute([$hoy]);
$tardanzas_hoy = $stmt_tarde->fetchColumn();

// 4. Excesos de Refrigerio de HOY
$stmt_ref = $pdo->prepare("SELECT COUNT(*) FROM Asistencia WHERE tipo_registro = 'Salida Refrigerio' AND minutos_exceso_refrigerio > 0 AND DATE(fecha_hora_ingreso) = ?");
$stmt_ref->execute([$hoy]);
$excesos_hoy = $stmt_ref->fetchColumn();

?>

<h1>Tablero Principal</h1>
<p style="color: #666; margin-bottom: 30px;">Resumen de asistencia del día: <strong><?php echo date('d/m/Y'); ?></strong></p>

<!-- TARJETAS DE MÉTRICAS -->
<div class="kpi-grid">
    
    <!-- Tarjeta 1: Asistencia -->
    <div class="kpi-card">
        <div class="kpi-icon" style="background-color: #e8f5e9; color: #2e7d32;">👥</div>
        <div class="kpi-info">
            <h3>Asistencia Hoy</h3>
            <p class="kpi-number"><?php echo $asistencias_hoy; ?> <span style="font-size: 0.9rem; color: #777; font-weight: 400;">/ <?php echo $total_emp; ?></span></p>
            <small>Empleados registrados</small>
        </div>
    </div>

    <!-- Tarjeta 2: Tardanzas -->
    <div class="kpi-card">
        <div class="kpi-icon" style="background-color: #fceeee; color: #c0392b;">⏰</div>
        <div class="kpi-info">
            <h3>Llegadas Tarde</h3>
            <p class="kpi-number" style="color: #c0392b;"><?php echo $tardanzas_hoy; ?></p>
            <small>Fuera de hora hoy</small>
        </div>
    </div>

    <!-- Tarjeta 3: Excesos Refrigerio -->
    <div class="kpi-card">
        <div class="kpi-icon" style="background-color: #fff8e1; color: #f39c12;">🥪</div>
        <div class="kpi-info">
            <h3>Excesos Refrigerio</h3>
            <p class="kpi-number" style="color: #f39c12;"><?php echo $excesos_hoy; ?></p>
            <small>Superaron el tiempo límite</small>
        </div>
    </div>

    <!-- Tarjeta 4: Enlaces Rápidos -->
    <div class="kpi-card" style="display: block;">
        <h4 style="margin-top: 0; margin-bottom: 15px;">Accesos Rápidos</h4>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="reporte_asistencia.php" class="btn btn-secondary" style="font-size: 0.8rem; padding: 5px 10px;">Ver Reporte Diario</a>
            <a href="gestionar_asignaciones.php" class="btn btn-secondary" style="font-size: 0.8rem; padding: 5px 10px;">Asignar Turnos</a>
            <a href="gestionar_administrador.php" class="btn btn-secondary" style="font-size: 0.8rem; padding: 5px 10px;">Crear Administrador</a>
        </div>
    </div>

</div>

<!-- 3. CARRUSEL DE IMÁGENES -->
<!-- Las imágenes aquí dentro heredarán el estilo redondeado del contenedor -->
<div class="carousel-container">
    <div class="carousel-slide">
        <!-- Slide 1 -->
        <img src="ppttardanzas.jpg" alt="Slide 1">
        
        <!-- Slide 2 -->
        <img src="banner2.jpg" alt="Slide 2">
        
        <!-- Slide 3 -->
        <img src="banner3.jpg" alt="Slide 3">
    </div>
    
    <!-- Botones de navegación -->
    <button class="carousel-btn prev" onclick="moveSlide(-1)">&#10094;</button>
    <button class="carousel-btn next" onclick="moveSlide(1)">&#10095;</button>
</div>

<script>
    let slideIndex = 0;
    
    function showSlide(index) {
        const slides = document.querySelectorAll('.carousel-slide img');
        const totalSlides = slides.length;
        
        if (index >= totalSlides) slideIndex = 0;
        else if (index < 0) slideIndex = totalSlides - 1;
        else slideIndex = index;

        const offset = -slideIndex * 100; 
        document.querySelector('.carousel-slide').style.transform = `translateX(${offset}%)`;
    }

    function moveSlide(step) {
        showSlide(slideIndex + step);
    }

</script>

<?php include 'masterdash/admin_footer.php'; ?>