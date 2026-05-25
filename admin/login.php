<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Panel de Administración | DecorTaxi</title>
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body class="login-page">
    <?php
    require_once '../config/database.php';
    
    $error = '';
    
    // Si ya hay sesión, redirigir al dashboard
    if (isset($_SESSION['usuario_id'])) {
        header('Location: dashboard.php');
        exit;
    }
    
    // Procesar login
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $correo = trim($_POST['correo'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($correo) || empty($password)) {
            $error = 'Por favor ingrese correo y contraseña.';
        } else {
            try {
                $db = getDB();
                
                $stmt = $db->prepare("
                    SELECT u.*, c.nombre AS nombre_ciudad 
                    FROM usuarios u 
                    LEFT JOIN ciudades c ON u.ciudad_id = c.id
                    WHERE u.correo = ? AND u.activo = 1
                ");
                $stmt->execute([$correo]);
                $usuario = $stmt->fetch();
                
                if ($usuario && password_verify($password, $usuario['password'])) {
                    // Login exitoso
                    $_SESSION['usuario_id'] = $usuario['id'];
                    $_SESSION['usuario_nombre'] = $usuario['nombre'];
                    $_SESSION['usuario_correo'] = $usuario['correo'];
                    $_SESSION['usuario_rol'] = $usuario['rol'];
                    $_SESSION['usuario_ciudad_id'] = $usuario['ciudad_id'];
                    $_SESSION['usuario_ciudad'] = $usuario['nombre_ciudad'];
                    
                    header('Location: dashboard.php');
                    exit;
                } else {
                    $error = 'Correo o contraseña incorrectos.';
                }
                
            } catch (Exception $e) {
                $error = 'Error de conexión. Intente nuevamente.';
            }
        }
    }
    ?>

    <div class="login-card">
        <div class="login-header">
            <div class="logo-icon">🚕</div>
            <h1>DecorTaxi</h1>
            <p>Panel de Administración</p>
        </div>
        <div class="login-body">
            <?php if ($error): ?>
            <div class="alert alert-danger">
                <span>⚠</span>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label">Correo Electrónico</label>
                    <input type="email" name="correo" class="form-control" 
                           placeholder="correo@decorceramicas.com"
                           value="<?php echo htmlspecialchars($_POST['correo'] ?? ''); ?>" 
                           required autofocus>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Contraseña</label>
                    <input type="password" name="password" class="form-control" 
                           placeholder="••••••••" required>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        Iniciar Sesión
                    </button>
                </div>
            </form>
            
            <div class="text-center mt-4">
                <a href="../index.php" style="color: var(--text-light); text-decoration: none;">
                    ← Volver al formulario de solicitud
                </a>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener("DOMContentLoaded", () => {
        const card = document.getElementById("login-card");
        const logo = document.getElementById("logo-img");

        // Efecto Parallax interactivo
        card.addEventListener("mousemove", (e) => {
            const rect = card.getBoundingClientRect();
            
            // Calcular el centro de la tarjeta
            const centerX = rect.left + rect.width / 2;
            const centerY = rect.top + rect.height / 2;
            
            // Posición del ratón respecto al centro
            const mouseX = e.clientX - centerX;
            const mouseY = e.clientY - centerY;
            
            // Factor de movimiento (menor número = movimiento más sutil)
            const moveX = (mouseX * 0.05);
            const moveY = (mouseY * 0.05);
            
            // Aplicar la transformación al logo
            logo.style.transform = `translate(${moveX}px, ${moveY}px) scale(1.05)`;
        });

        // Restaurar posición cuando el ratón sale de la tarjeta
        card.addEventListener("mouseleave", () => {
            logo.style.transform = `translate(0px, 0px) scale(1)`;
        });
        });
    </script>
</body>
</html>
