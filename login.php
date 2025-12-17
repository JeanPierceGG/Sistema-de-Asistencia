<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Panel Administración</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="login.css">
  <link rel="icon" href="icononavegador.png" type="image/png">
</head>
<body>
  <img src="logonf.png" alt="Logo Nefusac" class="logo">
  
  <div class="login-container">
    <h2>Recursos Humanos</h2>

    <!-- INICIO BLOQUE MENSAJE DE ERROR -->
    <?php
    // Verifica si existe la variable "error" en la URL
    if (isset($_GET['error'])) {
        echo '<div class="error">Usuario o contraseña incorrectos</div>';
    }
    ?>
    <!-- FIN BLOQUE MENSAJE DE ERROR -->
     
    <form action="validar_login.php" method="POST">
      <label for="usuario">Usuario</label>
      <input type="text" id="usuario" name="usuario" placeholder="Ingresa tu usuario" required>

      <label for="password">Contraseña</label>

      <div class="password-container">
          <input type="password" id="password" name="password" placeholder="Ingresa tu contraseña" required>
          
          <!-- Botón del ojo -->
          <button type="button" class="toggle-eye" onclick="togglePassword()">
              <!-- Icono de Ojo Abierto (SVG) -->
              <svg id="icon-show" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
              
              <!-- Icono de Ojo Cerrado (SVG) - Oculto por defecto -->
              <svg id="icon-hide" style="display: none;" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
          </button>
      </div>

      <!-- Enlace de recuperación -->
      <div class="forgot-password">
          <a href="recuperar_password.php">¿Olvidaste tu contraseña?</a>
      </div>

      <button type="submit">Ingresar</button>
    </form>
  </div>

  <div class="footer-text">© 2025 NEFUSAC. Todos los derechos reservados.</div>

  <script>
      function togglePassword() {
          const passwordInput = document.getElementById('password');
          const iconShow = document.getElementById('icon-show');
          const iconHide = document.getElementById('icon-hide');

          if (passwordInput.type === 'password') {
              // Mostrar contraseña
              passwordInput.type = 'text';
              iconShow.style.display = 'none';
              iconHide.style.display = 'block';
          } else {
              // Ocultar contraseña
              passwordInput.type = 'password';
              iconShow.style.display = 'block';
              iconHide.style.display = 'none';
          }
      }
  </script>

</body>
</html>
