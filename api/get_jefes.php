<?php
/**
 * API: Obtener jefes por ciudad
 */
require_once '../config/database.php';

header('Content-Type: application/json');

$ciudad_id = isset($_GET['ciudad_id']) ? intval($_GET['ciudad_id']) : 0;

if ($ciudad_id === 0) {
    echo json_encode([]);
    exit;
}

try {
    $db = getDB();
    
    $stmt = $db->prepare("
        SELECT id, nombre 
        FROM usuarios 
        WHERE rol = 'jefe' 
        AND ciudad_id = ? 
        AND activo = 1 
        ORDER BY nombre
    ");
    $stmt->execute([$ciudad_id]);
    $jefes = $stmt->fetchAll();
    
    echo json_encode($jefes);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error al obtener jefes']);
}
