-- ============================================================================
-- BASE DE DATOS - DecorTaxi
-- Sistema de Solicitudes de Taxi Corporativo - DecorCeramicas
-- MODIFICADA CON SISTEMA DE AUTENTICACIÓN
-- ============================================================================

-- Crear la base de datos
CREATE DATABASE IF NOT EXISTS decortaxi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE decortaxi;

-- =============================================================================
-- TABLA: usuarios
-- Descripcion: Usuarios del sistema (jefes, gerentes, administradores)
-- =============================================================================
CREATE TABLE IF NOT EXISTS usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    correo VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rol ENUM('jefe', 'gerente', 'administrador') NOT NULL,
    ciudad_id INT UNSIGNED NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLA: ciudades
-- =============================================================================
CREATE TABLE IF NOT EXISTS ciudades (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    codigo VARCHAR(10) NOT NULL UNIQUE,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLA: solicitudes
-- =============================================================================
CREATE TABLE IF NOT EXISTS solicitudes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    
    -- Datos del solicitante
    nombre_solicitante VARCHAR(150) NOT NULL,
    correo_solicitante VARCHAR(150) NOT NULL,
    telefono_solicitante VARCHAR(20) NOT NULL,
    area_solicitante VARCHAR(100) NOT NULL,
    
    -- Datos del viaje
    lugar_origen VARCHAR(255) NOT NULL,
    lugar_destino VARCHAR(255) NOT NULL,
    fecha_ida DATE NOT NULL,
    hora_ida TIME NOT NULL,
    requiere_regreso TINYINT(1) NOT NULL DEFAULT 0,
    fecha_regreso DATE NULL,
    hora_regreso TIME NULL,
    num_pasajeros INT UNSIGNED NOT NULL DEFAULT 1,
    observaciones TEXT NULL,
    
    -- Ciudad y jefe asignado
    ciudad_id INT UNSIGNED NOT NULL,
    jefe_id INT UNSIGNED NOT NULL,
    
    -- Estado y aprobación
    estado ENUM('pendiente', 'aprobada', 'rechazada') NOT NULL DEFAULT 'pendiente',
    fecha_decision DATETIME NULL,
    comentario_decision TEXT NULL,
    aprobador_id INT UNSIGNED NULL,
    
    -- Auditoría
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    CONSTRAINT fk_solicitudes_ciudad FOREIGN KEY (ciudad_id) REFERENCES ciudades(id),
    CONSTRAINT fk_solicitudes_jefe FOREIGN KEY (jefe_id) REFERENCES usuarios(id),
    CONSTRAINT fk_solicitudes_aprobador FOREIGN KEY (aprobador_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- DATOS INICIALES
-- =============================================================================

-- Ciudades
INSERT INTO ciudades (nombre, codigo) VALUES
    ('Cali', 'CAL'),
    ('Bogota', 'BOG'),
    ('Medellin', 'MED'),
    ('Barranquilla', 'BAQ'),
    ('Cartagena', 'CTG'),
    ('Bucaramanga', 'BUC'),
    ('Pereira', 'PER');

-- Usuarios (contraseñas: admin123, jefe123, gerente123)
-- Las contraseñas están hasheadas con password_hash()
INSERT INTO usuarios (nombre, correo, password, rol, ciudad_id) VALUES
    -- Administrador
    ('Administrador Sistema', 'admin@decorceramicas.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'administrador', NULL),
    
    -- Gerente
    ('Gerente General', 'gerente@decorceramicas.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'gerente', NULL),
    
    -- Jefes por ciudad
    ('Jefe Cali', 'jefe.cali@decorceramicas.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'jefe', 1),
    ('Jefe Bogota', 'jefe.bogota@decorceramicas.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'jefe', 2),
    ('Jefe Medellin', 'jefe.medellin@decorceramicas.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'jefe', 3),
    ('Jefe Barranquilla', 'jefe.barranquilla@decorceramicas.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'jefe', 4),
    ('Jefe Cartagena', 'jefe.cartagena@decorceramicas.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'jefe', 5),
    ('Jefe Bucaramanga', 'jefe.bucaramanga@decorceramicas.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'jefe', 6),
    ('Jefe Pereira', 'jefe.pereira@decorceramicas.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'jefe', 7);

-- NOTA: La contraseña por defecto para todos los usuarios es: password
-- Cambiar en producción
