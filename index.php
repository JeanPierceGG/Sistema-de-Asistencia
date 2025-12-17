<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Asistencia NEFUSAC</title>
  <link rel="stylesheet" href="index.css">
  <link rel="icon" href="icononavegador.png" type="image/png">

</head>
<body>

  <!-- Pantalla principal -->
  <div class="container" id="dni-screen">
    <img src="logonf.png" alt="NEFUSAC" class="logo">
    <div class="datetime" id="datetime"></div>

    <div class="input-container">
      <input type="text" id="dni-input" placeholder="Ingresa tu DNI" readonly>
      <button class="clear-btn">×</button>
    </div>

    <div class="keypad">
      <button class="keypad-btn">1</button>
            <button class="keypad-btn">2</button>
            <button class="keypad-btn">3</button>
            
            <button class="keypad-btn">4</button>
            <button class="keypad-btn">5</button>
            <button class="keypad-btn">6</button>
            
            <button class="keypad-btn">7</button>
            <button class="keypad-btn">8</button>
            <button class="keypad-btn">9</button>
            
            <!-- BOTÓN BORRAR (Clase 'delete' mantenida) -->
            <button class="keypad-btn delete">
                <!-- SVG de Retroceso -->
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M22 3H7c-.69 0-1.23.35-1.59.88L0 12l5.41 8.11c.36.53.9.89 1.59.89h15c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-3 12.59L17.59 17 14 13.41 10.41 17 9 15.59 12.59 12 9 8.41 10.41 7 14 10.59 17.59 7 19 8.41 15.41 12 19 15.59z"/></svg>
            </button>
            
            <button class="keypad-btn zero">0</button>
            
            <!-- BOTÓN CONFIRMAR (Adaptado a 'check-btn' con ID) -->
            <button class="keypad-btn check-btn" id="check-btn">
                <!-- SVG de Checkmark -->
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
            </button>
    </div>

    
  </div>

  <!-- Pantalla de tipo de registro -->
  <div class="type-screen hidden" id="type-screen">
    <div id="saludo"></div>
    <h2>Selecciona el tipo de registro</h2>
    <div class="button-grid">
      <button class="type-btn ingreso" data-type="Ingreso">
        <svg viewBox="0 0 24 24"><path d="M15,4V6H5V18H15V20H5A2,2 0 0,1 3,18V6A2,2 0 0,1 5,4H15M10.1,15.9L11.5,14.5L8,11H21V9H8L11.5,5.5L10.1,4.1L4.2,10L10.1,15.9Z" transform="scale(-1,1) translate(-24,0)"/></svg>
        Ingreso
      </button>
                       
      <button class="type-btn ingreso-ref" data-type="Ingreso Refrigerio">
          <svg viewBox="0 0 24 24"><path d="M11,9H9V2H7V9H5V2H3V9C3,11.12 4.66,12.84 6.75,12.97V22H9.25V12.97C11.34,12.84 13,11.12 13,9V2H11V9M16,6V14H18.5V22H21V2C18.24,2 16,4.24 16,6Z"/></svg>
          Ingreso Refrigerio
      </button>

      <button class="type-btn salida" data-type="Salida">
        <svg viewBox="0 0 24 24"><path d="M15,4V6H5V18H15V20H5A2,2 0 0,1 3,18V6A2,2 0 0,1 5,4H15M10.1,15.9L11.5,14.5L8,11H21V9H8L11.5,5.5L10.1,4.1L4.2,10L10.1,15.9Z"/></svg>
        Salida
      </button>
            
      <button class="type-btn salida-ref" data-type="Salida Refrigerio">
        <svg viewBox="0 0 24 24"><path d="M18.06 22.99H16.29C16.14 21.05 14.5 19.5 12.5 19.5S8.86 21.05 8.71 22.99H6.94C7.1 20.04 9.47 17.74 12.5 17.74S17.9 20.04 18.06 22.99M12 11.5A5.5 5.5 0 1 0 12 22.5A5.5 5.5 0 1 0 12 11.5M12 15.5A1.5 1.5 0 1 1 13.5 17A1.5 1.5 0 0 1 12 15.5M12 2A9.91 9.91 0 0 0 2.22 10.63L3.72 11.38A8.44 8.44 0 0 1 12 3.5A8.5 8.5 0 0 1 12 20.5V22A10 10 0 0 0 12 2M13.75 8C13.75 7.17 13.08 6.5 12.25 6.5C11.66 6.5 11.16 6.84 10.92 7.33L12.3 8C12.34 7.93 12.42 7.88 12.5 7.88C12.57 7.88 12.63 7.94 12.63 8C12.63 8.08 12.56 8.13 12.5 8.13H11.75V10.25H12.25V9.5H13V10.25H13.75V8Z"/></svg>
        Salida Refrigerio
      </button>
    </div>
  </div>

  <div id="toast"></div>

  <footer>
    © 2025 NEFUSAC. Todos los derechos reservados.
  </footer>

  <script>
    const input = document.getElementById("dni-input");
    const dniScreen = document.getElementById("dni-screen");
    const typeScreen = document.getElementById("type-screen");
    const checkBtn = document.getElementById("check-btn");
    const typeButtons = document.querySelectorAll(".type-btn");
    const toast = document.getElementById("toast");
    const saludo = document.getElementById("saludo");
    const datetime = document.getElementById("datetime");

    // 🕒 Reloj en vivo
    setInterval(() => {
      const now = new Date();
      const fecha = now.toLocaleDateString('es-PE', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
      const hora = now.toLocaleTimeString('es-PE', { hour12: false });
      datetime.innerHTML = `<span class="clock">${hora}</span><br><span class="date">${fecha}</span>`;
    }, 1000);

    // ⌨️ Teclado numérico
    document.querySelectorAll(".keypad button").forEach(btn => {
      btn.addEventListener("click", () => {
        if (btn.classList.contains("delete")) {
          input.value = input.value.slice(0, -1);
        } else if (!btn.classList.contains("check-btn") && input.value.length < 8) {
          input.value += btn.textContent;
        }
      });
    });
    document.querySelector(".clear-btn").addEventListener("click", () => input.value = "");

    // ✅ Validar DNI con PHP
    checkBtn.addEventListener("click", async () => {
      const dni = input.value.trim();
      if (dni.length !== 8) {
        showToast("⚠️ DNI inválido", true);
        return;
      }

      const res = await fetch("validar_dni.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "dni=" + dni
      });

      const data = await res.json();
      if (data.existe) {
        saludo.textContent = `Hola, ${data.nombre}`;
        dniScreen.classList.add("hidden");
        typeScreen.classList.remove("hidden");
      } else {
        showToast("❌ DNI no encontrado", true);
      }
    });

    // 📝 Guardar registro con bloqueo de botones
    typeButtons.forEach(btn => {
    btn.addEventListener("click", async () => {
      // 1. Se deshabilitan los botones (esto está bien)
      typeButtons.forEach(b => b.disabled = true); 

      const tipo = btn.dataset.type;
      const dni = input.value;

      const formData = new URLSearchParams();
      formData.append('dni', dni);
      formData.append('tipo', tipo);

      // --- ¡AQUÍ ESTÁ LA SOLUCIÓN! ---
      try {
        const res = await fetch("registrar.php", {
          method: "POST",
          body: formData
        });

        // Si la respuesta no es OK (ej. error 404 o 500), lanza un error
        if (!res.ok) {
          throw new Error(`Error HTTP: ${res.status}`);
        }

        const data = await res.json(); // <-- Si esto falla, saltará al 'catch'

        // Cambio para que los mensajes tengan tiempos independientes

        const duration = data.duration || 2500;

        if (data.success) {
          showToast(data.message, false, duration);
          
          setTimeout(() => {
            typeScreen.classList.add("hidden");
            dniScreen.classList.remove("hidden");
            input.value = "";
            saludo.textContent = "";
            typeButtons.forEach(b => b.disabled = false); // <-- Se reactivan
            window.location.reload();
          }, duration);

        } else {
          // Si PHP devuelve {success: false, message: "..."}
          showToast(data.message || "⚠️ Error al registrar", true, 5000);
          typeButtons.forEach(b => b.disabled = false); // <-- Se reactivan
        }

      } catch (error) {
        // --- ESTE BLOQUE ES NUEVO Y MUY IMPORTANTE ---
        // Si 'fetch' falla (ej: sin conexión) 
        // o 'res.json()' falla (ej: error fatal en PHP)
        console.error("Error en el fetch de registro:", error);
        showToast("Error de conexión. Revisa la consola (F12).", true, 5000);
        typeButtons.forEach(b => b.disabled = false); // <-- Se reactivan
      }
      });
    });

    // 🌟 Mensaje flotante
    function showToast(msg, error = false, duration = 2500) {
      toast.innerHTML = msg;
      toast.className = "show";
      if (error) toast.classList.add("error");
      setTimeout(() => toast.className = "", duration - 100);
    }
  </script>
</body>
</html>
