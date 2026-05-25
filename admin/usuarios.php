<?php
/**
 * Gestión de Usuarios (Solo Administrador)
 */
require_once '../config/database.php';

// Verificar sesión y rol
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SESSION['usuario_rol'] !== 'administrador') {
    header('Location: dashboard.php');
    exit;
}

$usuario_id = $_SESSION['usuario_id'];
$usuario_nombre = $_SESSION['usuario_nombre'];
$usuario_rol = $_SESSION['usuario_rol'];

$mensaje = '';
$tipo_mensaje = '';

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    
    try {
        $db = getDB();
        
        if ($accion === 'crear') {
            $nombre = trim($_POST['nombre'] ?? '');
            $correo = trim($_POST['correo'] ?? '');
            $password = $_POST['password'] ?? '';
            $rol = $_POST['rol'] ?? 'jefe';
            $ciudad_id = !empty($_POST['ciudad_id']) ? intval($_POST['ciudad_id']) : null;
            
            if (empty($nombre) || empty($correo) || empty($password)) {
                throw new Exception('Todos los campos son obligatorios.');
            }
            
            // Verificar correo único
            $stmt = $db->prepare("SELECT id FROM usuarios WHERE correo = ?");
            $stmt->execute([$correo]);
            if ($stmt->fetch()) {
                throw new Exception('Ya existe un usuario con ese correo.');
            }
            
            $stmt = $db->prepare("
                INSERT INTO usuarios (nombre, correo, password, rol, ciudad_id) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $nombre, 
                $correo, 
                password_hash($password, PASSWORD_DEFAULT),
                $rol,
                $ciudad_id
            ]);
            
            $mensaje = 'Usuario creado exitosamente.';
            $tipo_mensaje = 'success';
            
        } elseif ($accion === 'eliminar') {
            $id = intval($_POST['id'] ?? 0);
            
            if ($id === $usuario_id) {
                throw new Exception('No puede eliminar su propio usuario.');
            }
            
            $stmt = $db->prepare("DELETE FROM usuarios WHERE id = ?");
            $stmt->execute([$id]);
            
            $mensaje = 'Usuario eliminado.';
            $tipo_mensaje = 'success';
            
        } elseif ($accion === 'toggle') {
            $id = intval($_POST['id'] ?? 0);
            
            $stmt = $db->prepare("UPDATE usuarios SET activo = NOT activo WHERE id = ?");
            $stmt->execute([$id]);
            
            $mensaje = 'Estado del usuario actualizado.';
            $tipo_mensaje = 'success';
        }
        
    } catch (Exception $e) {
        $mensaje = $e->getMessage();
        $tipo_mensaje = 'danger';
    }
}

// Obtener usuarios y ciudades
try {
    $db = getDB();
    
    $usuarios = $db->query("
        SELECT u.*, c.nombre AS nombre_ciudad 
        FROM usuarios u 
        LEFT JOIN ciudades c ON u.ciudad_id = c.id 
        ORDER BY u.rol, u.nombre
    ")->fetchAll();
    
    $ciudades = $db->query("SELECT id, nombre FROM ciudades WHERE activo = 1 ORDER BY nombre")->fetchAll();
    
} catch (Exception $e) {
    $usuarios = [];
    $ciudades = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios - DecorTaxi</title>
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar Overlay (mobile) -->
        <div class="sidebar-overlay"></div>
        
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <a href="dashboard.php" class="logo" style="color: white; font-size: 1.25rem;">
                    <div class="logo-icon" style="width: 36px; height: 36px;">🚕</div>
                    <span>DecorTaxi</span>
                </a>
            </div>
            
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="sidebar-link">
                    <span>📊</span> Dashboard
                </a>
                <a href="dashboard.php?estado=pendiente" class="sidebar-link">
                    <span>⏳</span> Pendientes
                </a>
                <a href="dashboard.php?estado=aprobada" class="sidebar-link">
                    <span>✅</span> Aprobadas
                </a>
                <a href="dashboard.php?estado=rechazada" class="sidebar-link">
                    <span>❌</span> Rechazadas
                </a>
                <hr style="border-color: rgba(255,255,255,0.1); margin: 1rem 0;">
                <a href="usuarios.php" class="sidebar-link active">
                    <span>👥</span> Usuarios
                </a>
            </nav>
            
            <div class="sidebar-footer">
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($usuario_nombre, 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <div class="user-name"><?php echo htmlspecialchars($usuario_nombre); ?></div>
                        <div class="user-role"><?php echo htmlspecialchars($usuario_rol); ?></div>
                    </div>
                </div>
                <a href="logout.php" class="btn btn-outline btn-sm btn-block mt-3" style="color: white; border-color: rgba(255,255,255,0.3);">
                    Cerrar Sesión
                </a>
            </div>
        </aside>
        
        <!-- Main Content -->
        <div class="admin-main">
            <!-- Header -->
            <header class="admin-header">
                <div class="d-flex align-center gap-3">
                    <button class="sidebar-toggle">☰</button>
                    <h1 style="font-size: 1.25rem; font-weight: 600;">Gestión de Usuarios</h1>
                </div>
                <div>
                    <button data-modal-target="crear-usuario-modal" class="btn btn-primary btn-sm">
                        + Nuevo Usuario
                    </button>
                </div>
            </header>
            
            <!-- Content -->
            <main class="admin-content">
                <?php if ($mensaje): ?>
                <div class="alert alert-<?php echo $tipo_mensaje; ?>" data-auto-dismiss>
                    <?php echo htmlspecialchars($mensaje); ?>
                </div>
                <?php endif; ?>
                
                <!-- Usuarios Table -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Usuarios del Sistema</h2>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>Correo</th>
                                    <th>Rol</th>
                                    <th>Ciudad</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($usuarios as $u): ?>
                                <tr>
                                    <td><?php echo $u['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($u['nombre']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($u['correo']); ?></td>
                                    <td>
                                        <?php
                                        $rolBadges = [
                                            'administrador' => 'badge-primary',
                                            'gerente' => 'badge-approved',
                                            'jefe' => 'badge-pending'
                                        ];
                                        ?>
                                        <span class="badge <?php echo $rolBadges[$u['rol']] ?? ''; ?>">
                                            <?php echo ucfirst($u['rol']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $u['nombre_ciudad'] ?? 'Todas'; ?></td>
                                    <td>
                                        <span class="badge <?php echo $u['activo'] ? 'badge-approved' : 'badge-rejected'; ?>">
                                            <?php echo $u['activo'] ? 'Activo' : 'Inactivo'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($u['id'] != $usuario_id): ?>
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="accion" value="toggle">
                                            <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline" title="<?php echo $u['activo'] ? 'Desactivar' : 'Activar'; ?>">
                                                <?php echo $u['activo'] ? '🔒' : '🔓'; ?>
                                            </button>
                                        </form>
                                        <form method="POST" action="" style="display: inline;" 
                                              onsubmit="return confirm('¿Eliminar este usuario?');">
                                            <input type="hidden" name="accion" value="eliminar">
                                            <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger" title="Eliminar">
                                                🗑
                                            </button>
                                        </form>
                                        <?php else: ?>
                                        <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Modal: Crear Usuario -->
    <div id="crear-usuario-modal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Nuevo Usuario</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="accion" value="crear">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label required">Nombre Completo</label>
                        <input type="text" name="nombre" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Correo Electrónico</label>
                        <input type="email" name="correo" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Contraseña</label>
                        <input type="password" name="password" class="form-control" required minlength="6">
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Rol</label>
                        <select name="rol" class="form-control" required>
                            <option value="jefe">Jefe Inmediato</option>
                            <option value="gerente">Gerente</option>
                            <option value="administrador">Administrador</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Ciudad (solo para Jefes)</label>
                        <select name="ciudad_id" class="form-control">
                            <option value="">Todas las ciudades</option>
                            <?php foreach ($ciudades as $c): ?>
                            <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['nombre']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="form-hint">Los jefes solo verán solicitudes de su ciudad asignada</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline modal-close">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Crear Usuario</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../js/app.js"></script>
</body>
</html>
