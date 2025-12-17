<?php
// 1. Iniciar la sesión y comprobar la seguridad
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php'); // Redirige a la página de login
    exit;
}

// 2. Obtener datos del admin (para la barra superior)
$nombre_admin = $_SESSION['admin_nombre'] ?? 'Admin';

// 3. (NUEVO) Detectar la página actual para el menú "activo"
$pagina_actual = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel de Administración</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="masterdash/admin_styles.css">
    <link rel="icon" href="icononavegador.png" type="image/png">
    <script src="/NefusacMarcacion/masterdash/xlsx.full.min.js"></script>
</head>
<body>

    <!-- ======== 1. MENÚ LATERAL (SIDEBAR) ======== -->
    <aside class="admin-sidebar">
        
        <div class="sidebar-header">
            <img src="logodash.jpg" alt="Logo Nefusac" class="logo">
        </div>

        <ul class="sidebar-nav">
            <!-- 
                (NUEVO) Usamos PHP para comparar la página actual y añadir la clase '.active'
            -->
            <li><a href="dashboard.php" class="<?php echo ($pagina_actual == 'dashboard.php') ? 'active' : ''; ?>">
                <span class="icon">🏠</span> Dashboard
            </a></li>
            
            <li><a href="reporte_asistencia.php" class="<?php echo ($pagina_actual == 'reporte_asistencia.php') ? 'active' : ''; ?>">
                <span class="icon">📋</span> Reporte Asistencia
            </a></li>

            <li><a href="reporte_refrigerios.php" class="<?php echo ($pagina_actual == 'reporte_refrigerios.php') ? 'active' : ''; ?>">
                <span class="icon">🥪</span> Reporte Refrigerios
            </a></li>
            
            <!-- AQUI ESTÁ EL CAMBIO: MENÚ DESPLEGABLE -->
            <?php 
                // Verificamos si estamos en alguna de las páginas del submenú para dejarlo abierto
                $en_submenu_turnos = in_array($pagina_actual, ['gestionar_asignaciones.php', 'historial_asignaciones.php']);
            ?>
            <li class="has-submenu <?php echo $en_submenu_turnos ? 'open' : ''; ?>">
                <a href="#" class="submenu-toggle <?php echo $en_submenu_turnos ? 'active' : ''; ?>">
                    <div><span class="icon">🔄</span> Asignar Turnos</div>
                    <span class="arrow-icon">▼</span>
                </a>
                <ul class="submenu">
                    <li><a href="gestionar_asignaciones.php" class="<?php echo ($pagina_actual == 'gestionar_asignaciones.php') ? 'active' : ''; ?>">
                        ➕ Nueva Asignación
                    </a></li>
                    <li><a href="historial_asignaciones.php" class="<?php echo ($pagina_actual == 'historial_asignaciones.php') ? 'active' : ''; ?>">
                        📋 Historial Asignaciones
                    </a></li>
                </ul>
            </li>
            <!-- FIN CAMBIO -->
            
            <li><a href="gestionar_empleados.php" class="<?php echo ($pagina_actual == 'gestionar_empleados.php') ? 'active' : ''; ?>">
                <span class="icon">👥</span> Empleados
            </a></li>
            
            <li><a href="gestionar_horarios.php" class="<?php echo ($pagina_actual == 'gestionar_horarios.php') ? 'active' : ''; ?>">
                <span class="icon">⏰</span> Horarios
            </a></li>

            <li><a href="gestionar_areas.php" class="<?php echo ($pagina_actual == 'gestionar_areas.php') ? 'active' : ''; ?>">
                <span class="icon">🏢</span> Áreas
            </a></li>
            
            <li><a href="gestionar_backups.php" class="<?php echo ($pagina_actual == 'gestionar_backups.php') ? 'active' : ''; ?>">
                <span class="icon">💾</span> Backups
            </a></li>

            <li><a href="gestionar_administrador.php" class="<?php echo ($pagina_actual == 'gestionar_administrador.php') ? 'active' : ''; ?>">
                <span class="icon">🔑</span> Administradores
            </a></li>
        </ul>

        <div class="sidebar-footer">
            <a href="logout.php" class="logout-btn">
                <span class="icon">🚪</span> Cerrar Sesión
            </a>
        </div>

    </aside>

    <!-- ======== 2. CONTENIDO PRINCIPAL ======== -->
    <main class="admin-main-content">

        <!-- ======== 3. BARRA SUPERIOR (HEADER) ======== -->
        <header class="admin-header">
            <div class="admin-user-info">
                <span><?php echo htmlspecialchars($nombre_admin); ?></span>
            </div>
        </header>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            var toggles = document.querySelectorAll(".submenu-toggle");
            
            toggles.forEach(function(toggle) {
                toggle.addEventListener("click", function(e) {
                    e.preventDefault(); // Evita que recargue la página al hacer click
                    var parentLi = this.parentElement;
                    parentLi.classList.toggle("open");
                });
            });
        });
    </script>

        <!-- ======== 4. PÁGINA (CONTENIDO) ======== -->
        <section class="admin-page-content">
            <!-- El contenido específico de la página (ej: reportes.php) irá aquí -->