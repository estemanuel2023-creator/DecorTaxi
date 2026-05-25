<?php
/**
 * Logout - Cerrar sesión
 */
require_once '../config/database.php';

// Destruir sesión
session_destroy();

// Redirigir al login
header('Location: login.php');
exit;
