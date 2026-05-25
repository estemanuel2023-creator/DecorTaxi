<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DecorTaxi - Solicitud de Taxi Corporativo</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-content">
            <a href="index.php" class="logo">
                <div class="logo-icon">🚕</div>
                <span>DecorTaxi</span>
            </a>
            <nav class="nav-links">
                <a href="index.php" class="nav-link active">Nueva Solicitud</a>
                <a href="admin/login.php" class="nav-link">Panel Admin</a>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container container-md">
        <?php
        require_once 'config/database.php';
        
        $mensaje = '';
        $tipo_mensaje = '';
        
        // formulario
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $db = getDB();
                
                // Recoger datos
                $nombre = trim($_POST['nombre_solicitante'] ?? '');
                $correo = trim($_POST['correo_solicitante'] ?? '');
                $telefono = trim($_POST['telefono_solicitante'] ?? '');
                $area = trim($_POST['area_solicitante'] ?? '');
                $origen = trim($_POST['lugar_origen'] ?? '');
                $destino = trim($_POST['lugar_destino'] ?? '');
                $fecha_ida = $_POST['fecha_ida'] ?? '';
                $hora_ida = $_POST['hora_ida'] ?? '';
                $requiere_regreso = isset($_POST['requiere_regreso']) ? 1 : 0;
                $fecha_regreso = $requiere_regreso ? ($_POST['fecha_regreso'] ?? null) : null;
                $hora_regreso = $requiere_regreso ? ($_POST['hora_regreso'] ?? null) : null;
                $num_pasajeros = intval($_POST['num_pasajeros'] ?? 1);
                $observaciones = trim($_POST['observaciones'] ?? '');
                $ciudad_id = intval($_POST['ciudad_id'] ?? 0);
                $jefe_id = intval($_POST['jefe_id'] ?? 0);
                
                // Validaciones
                if (empty($nombre) || empty($correo) || empty($telefono) || empty($area) ||
                    empty($origen) || empty($destino) || empty($fecha_ida) || empty($hora_ida) ||
                    $ciudad_id === 0 || $jefe_id === 0) {
                    throw new Exception('Por favor complete todos los campos obligatorios.');
                }
                
                if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception('El correo electrónico no es válido.');
                }
                
                // Insertar
                $sql = "INSERT INTO solicitudes (
                    nombre_solicitante, correo_solicitante, telefono_solicitante, area_solicitante,
                    lugar_origen, lugar_destino, fecha_ida, hora_ida,
                    requiere_regreso, fecha_regreso, hora_regreso,
                    num_pasajeros, observaciones, ciudad_id, jefe_id
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt = $db->prepare($sql);
                $stmt->execute([
                    $nombre, $correo, $telefono, $area,
                    $origen, $destino, $fecha_ida, $hora_ida,
                    $requiere_regreso, $fecha_regreso, $hora_regreso,
                    $num_pasajeros, $observaciones, $ciudad_id, $jefe_id
                ]);
                
                $mensaje = '¡Solicitud enviada exitosamente! Su jefe inmediato la revisará pronto.';
                $tipo_mensaje = 'success';
                
                // Limpiar POST para resetear formulario
                $_POST = [];
                
            } catch (Exception $e) {
                $mensaje = $e->getMessage();
                $tipo_mensaje = 'danger';
            }
        }
        
        // Obtener ciudades
        try {
            $db = getDB();
            $ciudades = $db->query("SELECT id, nombre FROM ciudades WHERE activo = 1 ORDER BY nombre")->fetchAll();
        } catch (Exception $e) {
            $ciudades = [];
        }
        ?>

        <?php if ($mensaje): ?>
        <div class="alert alert-<?php echo $tipo_mensaje; ?>" data-auto-dismiss>
            <?php if ($tipo_mensaje === 'success'): ?>
                <span>✓</span>
            <?php else: ?>
                <span>⚠

                </span>
            <?php endif; ?>
            <span><?php echo htmlspecialchars($mensaje); ?></span>
        </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h1 class="card-title">Nueva Solicitud de Taxi</h1>
                <p class="card-subtitle">Complete el formulario para solicitar un servicio de taxi corporativo</p>
            </div>
            <div class="card-body">
                <form method="POST" action="" data-validate>
                    <!-- Datos del Solicitante -->
                    <h3 class="mb-3" style="color: var(--primary); font-size: 1.1rem; border-bottom: 2px solid var(--primary); padding-bottom: 0.5rem;">
                        📋 Datos del Solicitante
                    </h3>
                    
                    <div class="form-row form-row-2">
                        <div class="form-group">
                            <label class="form-label required">Nombre Completo</label>
                            <input type="text" name="nombre_solicitante" class="form-control" 
                                   placeholder="Ej: Juan Pérez García"
                                   value="<?php echo htmlspecialchars($_POST['nombre_solicitante'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Correo Electrónico</label>
                            <input type="email" name="correo_solicitante" class="form-control" 
                                   placeholder="correo@decorceramicas.com"
                                   value="<?php echo htmlspecialchars($_POST['correo_solicitante'] ?? ''); ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row form-row-2">
                        <div class="form-group">
                            <label class="form-label required">Teléfono</label>
                            <input type="tel" name="telefono_solicitante" class="form-control" 
                                   placeholder="300 123 4567"
                                   value="<?php echo htmlspecialchars($_POST['telefono_solicitante'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Área / Departamento</label>
                            <input type="text" name="area_solicitante" class="form-control" 
                                   placeholder="Ej: Ventas, TI, Recursos Humanos"
                                   value="<?php echo htmlspecialchars($_POST['area_solicitante'] ?? ''); ?>" required>
                        </div>
                    </div>

                    <!-- Datos del Viaje -->
                    <h3 class="mb-3 mt-4" style="color: var(--primary); font-size: 1.1rem; border-bottom: 2px solid var(--primary); padding-bottom: 0.5rem;">
                        🚗 Datos del Viaje
                    </h3>
                    
                    <div class="form-group">
                        <label class="form-label required">Lugar de Encuentro (Origen)</label>
                        <input type="text" name="lugar_origen" class="form-control" 
                               placeholder="Dirección completa donde recogerán al pasajero"
                               value="<?php echo htmlspecialchars($_POST['lugar_origen'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label required">Lugar de Destino</label>
                        <input type="text" name="lugar_destino" class="form-control" 
                               placeholder="Dirección completa del destino"
                               value="<?php echo htmlspecialchars($_POST['lugar_destino'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-row form-row-3">
                        <div class="form-group">
                            <label class="form-label required">Fecha de Ida</label>
                            <input type="date" name="fecha_ida" class="form-control" 
                                   value="<?php echo htmlspecialchars($_POST['fecha_ida'] ?? ''); ?>" 
                                   min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Hora de Ida</label>
                            <input type="time" name="hora_ida" class="form-control" 
                                   value="<?php echo htmlspecialchars($_POST['hora_ida'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Número de Pasajeros</label>
                            <input type="number" name="num_pasajeros" class="form-control" 
                                   min="1" max="10" value="<?php echo htmlspecialchars($_POST['num_pasajeros'] ?? '1'); ?>" required>
                        </div>
                    </div>
                    
                    <!-- Viaje de Regreso -->
                    <div class="form-group">
                        <label class="form-check">
                            <input type="checkbox" name="requiere_regreso" id="requiere_regreso" 
                                   <?php echo isset($_POST['requiere_regreso']) ? 'checked' : ''; ?>>
                            <span>Requiere viaje de regreso</span>
                        </label>
                    </div>
                    
                    <div id="regreso-fields" class="<?php echo isset($_POST['requiere_regreso']) ? '' : 'hidden'; ?>">
                        <div class="form-row form-row-2">
                            <div class="form-group">
                                <label class="form-label">Fecha de Regreso</label>
                                <input type="date" name="fecha_regreso" class="form-control" 
                                       value="<?php echo htmlspecialchars($_POST['fecha_regreso'] ?? ''); ?>"
                                       min="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Hora de Regreso</label>
                                <input type="time" name="hora_regreso" class="form-control" 
                                       value="<?php echo htmlspecialchars($_POST['hora_regreso'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Observaciones</label>
                        <textarea name="observaciones" class="form-control" rows="3" 
                                  placeholder="Información adicional sobre el viaje (motivo, instrucciones especiales, etc.)"><?php echo htmlspecialchars($_POST['observaciones'] ?? ''); ?></textarea>
                    </div>

                    <!-- Autorización -->
                    <h3 class="mb-3 mt-4" style="color: var(--primary); font-size: 1.1rem; border-bottom: 2px solid var(--primary); padding-bottom: 0.5rem;">
                        ✅ Autorización
                    </h3>
                    
                    <div class="form-row form-row-2">
                        <div class="form-group">
                            <label class="form-label required">Ciudad</label>
                            <select name="ciudad_id" id="ciudad_id" class="form-control" required>
                                <option value="">Seleccione una ciudad</option>
                                <?php foreach ($ciudades as $ciudad): ?>
                                <option value="<?php echo $ciudad['id']; ?>" 
                                        <?php echo (($_POST['ciudad_id'] ?? '') == $ciudad['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($ciudad['nombre']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Jefe que debe autorizar</label>
                            <select name="jefe_id" id="jefe_id" class="form-control" required disabled>
                                <option value="">Primero seleccione una ciudad</option>
                            </select>
                            <p class="form-hint">Seleccione el jefe responsable de aprobar esta solicitud</p>
                        </div>
                    </div>

                    <!-- Botón de envío -->
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary btn-lg btn-block">
                            🚕 Enviar Solicitud
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Info Card -->
        <div class="card mt-4">
            <div class="card-body text-center">
                <p class="text-muted" style="font-size: 0.875rem;">
                    <strong>¿Necesita ayuda?</strong><br>
                    Contacte al departamento de TI o consulte con su jefe inmediato.
                </p>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer style="text-align: center; padding: 2rem; color: var(--text-light); font-size: 0.875rem;">
        <p>&copy; <?php echo date('Y'); ?> DecorCeramicas - Sistema de Solicitudes de Taxi</p>
    </footer>

    <script src="js/app.js"></script>
</body>
</html>
