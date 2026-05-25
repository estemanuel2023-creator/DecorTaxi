<?php
/**
 * Dashboard - Panel de Administración
 */
require_once '../config/database.php';

// Verificar sesión
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

$usuario_id = $_SESSION['usuario_id'];
$usuario_nombre = $_SESSION['usuario_nombre'];
$usuario_rol = $_SESSION['usuario_rol'];
$usuario_ciudad_id = $_SESSION['usuario_ciudad_id'];

// Procesar decisiones (aprobar/rechazar)
$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['decision'])) {
    $solicitud_id = intval($_POST['solicitud_id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    $comentario = trim($_POST['comentario_decision'] ?? '');
    
    if ($solicitud_id > 0 && in_array($decision, ['aprobada', 'rechazada'])) {
        try {
            $db = getDB();
            
            $stmt = $db->prepare("
                UPDATE solicitudes 
                SET estado = ?, 
                    fecha_decision = NOW(), 
                    comentario_decision = ?,
                    aprobador_id = ?
                WHERE id = ?
            ");
            $stmt->execute([$decision, $comentario, $usuario_id, $solicitud_id]);
            
            $mensaje = $decision === 'aprobada' 
                ? 'Solicitud aprobada exitosamente.' 
                : 'Solicitud rechazada.';
            $tipo_mensaje = $decision === 'aprobada' ? 'success' : 'warning';
            
        } catch (Exception $e) {
            $mensaje = 'Error al procesar la solicitud.';
            $tipo_mensaje = 'danger';
        }
    }
}

// Obtener estadísticas y solicitudes según el rol
try {
    $db = getDB();
    
    // Construir WHERE según el rol
    $whereClause = "";
    $params = [];
    
    if ($usuario_rol === 'jefe') {
        // Los jefes solo ven solicitudes de su ciudad
        $whereClause = "WHERE s.jefe_id = ?";
        $params = [$usuario_id];
    }
    // Gerentes y administradores ven todo
    
    // Estadísticas
    $sqlStats = "
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN s.estado = 'pendiente' THEN 1 ELSE 0 END) as pendientes,
            SUM(CASE WHEN s.estado = 'aprobada' THEN 1 ELSE 0 END) as aprobadas,
            SUM(CASE WHEN s.estado = 'rechazada' THEN 1 ELSE 0 END) as rechazadas
        FROM solicitudes s
        $whereClause
    ";
    $stmt = $db->prepare($sqlStats);
    $stmt->execute($params);
    $stats = $stmt->fetch();
    
    // Solicitudes
    $filtroEstado = $_GET['estado'] ?? 'all';
    $sqlSolicitudes = "
        SELECT 
            s.*,
            c.nombre AS nombre_ciudad,
            j.nombre AS nombre_jefe,
            a.nombre AS nombre_aprobador
        FROM solicitudes s
        INNER JOIN ciudades c ON s.ciudad_id = c.id
        INNER JOIN usuarios j ON s.jefe_id = j.id
        LEFT JOIN usuarios a ON s.aprobador_id = a.id
        $whereClause
    ";
    
    if ($filtroEstado !== 'all') {
        $sqlSolicitudes .= $whereClause ? " AND s.estado = ?" : " WHERE s.estado = ?";
        $params[] = $filtroEstado;
    }
    
    $sqlSolicitudes .= " ORDER BY s.fecha_creacion DESC LIMIT 50";
    
    $stmt = $db->prepare($sqlSolicitudes);
    $stmt->execute($params);
    $solicitudes = $stmt->fetchAll();
    
} catch (Exception $e) {
    $stats = ['total' => 0, 'pendientes' => 0, 'aprobadas' => 0, 'rechazadas' => 0];
    $solicitudes = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - DecorTaxi</title>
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
                <a href="dashboard.php" class="sidebar-link active">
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
                <?php if ($usuario_rol === 'administrador'): ?>
                <hr style="border-color: rgba(255,255,255,0.1); margin: 1rem 0;">
                <a href="usuarios.php" class="sidebar-link">
                    <span>👥</span> Usuarios
                </a>
                <?php endif; ?>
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
                    <h1 style="font-size: 1.25rem; font-weight: 600;">
                        <?php 
                        if ($filtroEstado === 'pendiente') echo 'Solicitudes Pendientes';
                        elseif ($filtroEstado === 'aprobada') echo 'Solicitudes Aprobadas';
                        elseif ($filtroEstado === 'rechazada') echo 'Solicitudes Rechazadas';
                        else echo 'Dashboard';
                        ?>
                    </h1>
                </div>
                <div>
                    <a href="../index.php" class="btn btn-outline btn-sm" target="_blank">
                        + Nueva Solicitud
                    </a>
                </div>
            </header>
            
            <!-- Content -->
            <main class="admin-content">
                <?php if ($mensaje): ?>
                <div class="alert alert-<?php echo $tipo_mensaje; ?>" data-auto-dismiss>
                    <?php echo htmlspecialchars($mensaje); ?>
                </div>
                <?php endif; ?>
                
                <!-- Stats Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon blue">📋</div>
                        <div class="stat-info">
                            <h3><?php echo $stats['total']; ?></h3>
                            <p>Total Solicitudes</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon yellow">⏳</div>
                        <div class="stat-info">
                            <h3><?php echo $stats['pendientes']; ?></h3>
                            <p>Pendientes</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon green">✅</div>
                        <div class="stat-info">
                            <h3><?php echo $stats['aprobadas']; ?></h3>
                            <p>Aprobadas</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon red">❌</div>
                        <div class="stat-info">
                            <h3><?php echo $stats['rechazadas']; ?></h3>
                            <p>Rechazadas</p>
                        </div>
                    </div>
                </div>
                
                <!-- Solicitudes Table -->
                <div class="card">
                    <div class="card-header d-flex justify-between align-center" style="flex-wrap: wrap; gap: 1rem;">
                        <h2 class="card-title">Solicitudes de Taxi</h2>
                        <div class="d-flex gap-2">
                            <a href="dashboard.php" class="btn btn-sm <?php echo $filtroEstado === 'all' ? 'btn-primary' : 'btn-outline'; ?>">
                                Todas
                            </a>
                            <a href="dashboard.php?estado=pendiente" class="btn btn-sm <?php echo $filtroEstado === 'pendiente' ? 'btn-primary' : 'btn-outline'; ?>">
                                Pendientes
                            </a>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Solicitante</th>
                                    <th>Viaje</th>
                                    <th>Fecha</th>
                                    <th>Ciudad</th>
                                    <th>Estado</th>
                                    <th>Aprobador</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($solicitudes)): ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted" style="padding: 2rem;">
                                        No hay solicitudes para mostrar
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($solicitudes as $s): ?>
                                <tr>
                                    <td><strong>#<?php echo $s['id']; ?></strong></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($s['nombre_solicitante']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($s['area_solicitante']); ?></small>
                                    </td>
                                    <td>
                                        <small>
                                            <strong>De:</strong> <?php echo htmlspecialchars(substr($s['lugar_origen'], 0, 30)); ?>...<br>
                                            <strong>A:</strong> <?php echo htmlspecialchars(substr($s['lugar_destino'], 0, 30)); ?>...
                                        </small>
                                    </td>
                                    <td>
                                        <?php echo date('d/m/Y', strtotime($s['fecha_ida'])); ?><br>
                                        <small class="text-muted"><?php echo date('h:i A', strtotime($s['hora_ida'])); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($s['nombre_ciudad']); ?></td>
                                    <td>
                                        <?php
                                        $badgeClass = [
                                            'pendiente' => 'badge-pending',
                                            'aprobada' => 'badge-approved',
                                            'rechazada' => 'badge-rejected'
                                        ];
                                        ?>
                                        <span class="badge <?php echo $badgeClass[$s['estado']]; ?>">
                                            <?php echo $s['estado']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($s['nombre_aprobador']): ?>
                                            <?php echo htmlspecialchars($s['nombre_aprobador']); ?><br>
                                            <small class="text-muted"><?php echo $s['fecha_decision'] ? date('d/m/Y H:i', strtotime($s['fecha_decision'])) : ''; ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <button onclick="viewDetails(<?php echo $s['id']; ?>)" 
                                                    class="btn btn-sm btn-outline" title="Ver detalles">
                                                👁
                                            </button>
                                            <?php if ($s['estado'] === 'pendiente'): ?>
                                            <button onclick="handleDecision(<?php echo $s['id']; ?>, 'aprobada')" 
                                                    class="btn btn-sm btn-success" title="Aprobar">
                                                ✓
                                            </button>
                                            <button onclick="handleDecision(<?php echo $s['id']; ?>, 'rechazada')" 
                                                    class="btn btn-sm btn-danger" title="Rechazar">
                                                ✕
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Modal: Decisión (Aprobar/Rechazar) -->
    <div id="decision-modal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title" id="decision-title">Procesar Solicitud</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="" id="decision-form">
                <input type="hidden" name="solicitud_id" id="decision-solicitud">
                <input type="hidden" name="decision" id="decision-type">
                <div class="modal-body">
                    <div class="form-group" id="comentario-field">
                        <label class="form-label">Comentario</label>
                        <textarea name="comentario_decision" id="comentario_decision" class="form-control" rows="3" 
                                  placeholder="Escriba un comentario (opcional para aprobación, requerido para rechazo)"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline modal-close">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Confirmar</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal: Detalles -->
    <div id="details-modal" class="modal-overlay">
        <div class="modal" style="max-width: 600px;">
            <div class="modal-header">
                <h3 class="modal-title">Detalles de la Solicitud</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body" id="details-content">
                Cargando...
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline modal-close">Cerrar</button>
            </div>
        </div>
    </div>

    <script src="../js/app.js"></script>
</body>
</html>
