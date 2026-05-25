<?php
/**
 * API: Obtener detalle de una solicitud
 */
require_once '../config/database.php';

header('Content-Type: application/json');

// Verificar sesión de admin
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit;
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id === 0) {
    echo json_encode(['success' => false, 'error' => 'ID no válido']);
    exit;
}

try {
    $db = getDB();
    
    $stmt = $db->prepare("
        SELECT 
            s.*,
            c.nombre AS nombre_ciudad,
            j.nombre AS nombre_jefe,
            a.nombre AS nombre_aprobador
        FROM solicitudes s
        INNER JOIN ciudades c ON s.ciudad_id = c.id
        INNER JOIN usuarios j ON s.jefe_id = j.id
        LEFT JOIN usuarios a ON s.aprobador_id = a.id
        WHERE s.id = ?
    ");
    $stmt->execute([$id]);
    $solicitud = $stmt->fetch();
    
    if ($solicitud) {
        echo json_encode(['success' => true, 'solicitud' => $solicitud]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Solicitud no encontrada']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error al obtener solicitud']);
}
