-- MySQL 8.0.16+; instalación alternativa. Preferir spark migrate. No ejecutar ambas.
CREATE DATABASE IF NOT EXISTS prestamos_equipos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE prestamos_equipos;

CREATE TABLE roles (
    id_rol INT AUTO_INCREMENT PRIMARY KEY,
    nombre_rol VARCHAR(50) NOT NULL UNIQUE,
    descripcion VARCHAR(150)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE carreras (
    id_carrera INT AUTO_INCREMENT PRIMARY KEY,
    nombre_carrera VARCHAR(100) NOT NULL UNIQUE,
    clave_carrera VARCHAR(20) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categorias_equipo (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY,
    nombre_categoria VARCHAR(60) NOT NULL UNIQUE,
    descripcion VARCHAR(150)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE marcas (
    id_marca INT AUTO_INCREMENT PRIMARY KEY,
    nombre_marca VARCHAR(60) NOT NULL UNIQUE,
    descripcion VARCHAR(150)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE estados_equipo (
    id_estado_equipo INT AUTO_INCREMENT PRIMARY KEY,
    nombre_estado VARCHAR(50) NOT NULL UNIQUE,
    descripcion VARCHAR(150)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tipos_incidencia (
    id_tipo_incidencia INT AUTO_INCREMENT PRIMARY KEY,
    nombre_tipo VARCHAR(60) NOT NULL UNIQUE,
    descripcion VARCHAR(150)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(60) NOT NULL,
    apellidos VARCHAR(80) NOT NULL,
    correo VARCHAR(100) NOT NULL UNIQUE,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    contrasena VARCHAR(255) NOT NULL,
    id_rol INT NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_rol) REFERENCES roles(id_rol) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CHECK (activo IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE alumnos (
    id_alumno INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL UNIQUE,
    numero_control VARCHAR(20) NOT NULL UNIQUE,
    id_carrera INT NOT NULL,
    semestre INT NOT NULL,
    grupo VARCHAR(20),
    telefono VARCHAR(20),
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE RESTRICT ON UPDATE RESTRICT,
    FOREIGN KEY (id_carrera) REFERENCES carreras(id_carrera) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CHECK (semestre BETWEEN 1 AND 20)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE docentes (
    id_docente INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL UNIQUE,
    departamento VARCHAR(100) NOT NULL,
    telefono VARCHAR(20),
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE equipos (
    id_equipo INT AUTO_INCREMENT PRIMARY KEY,
    numero_inventario VARCHAR(50) NOT NULL UNIQUE,
    nombre VARCHAR(100) NOT NULL,
    descripcion VARCHAR(200),
    id_categoria INT NOT NULL,
    id_marca INT NOT NULL,
    modelo VARCHAR(80),
    numero_serie VARCHAR(80) UNIQUE,
    id_estado_equipo INT NOT NULL DEFAULT 1,
    fecha_registro DATE NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY (id_categoria) REFERENCES categorias_equipo(id_categoria) ON DELETE RESTRICT ON UPDATE RESTRICT,
    FOREIGN KEY (id_marca) REFERENCES marcas(id_marca) ON DELETE RESTRICT ON UPDATE RESTRICT,
    FOREIGN KEY (id_estado_equipo) REFERENCES estados_equipo(id_estado_equipo) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CHECK (activo IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE solicitudes (
    id_solicitud INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    folio VARCHAR(40) NOT NULL UNIQUE,
    fecha_solicitud DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_requerida DATE NOT NULL,
    fecha_devolucion_estimada DATE NOT NULL,
    motivo VARCHAR(250) NOT NULL,
    estado ENUM('Pendiente','Autorizada','Rechazada','Atendida') NOT NULL DEFAULT 'Pendiente',
    observaciones VARCHAR(250),
    id_usuario_registro INT NOT NULL,
    id_usuario_resuelve INT,
    fecha_resolucion DATETIME,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE RESTRICT ON UPDATE RESTRICT,
    FOREIGN KEY (id_usuario_registro) REFERENCES usuarios(id_usuario) ON DELETE RESTRICT ON UPDATE RESTRICT,
    FOREIGN KEY (id_usuario_resuelve) REFERENCES usuarios(id_usuario) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CHECK (fecha_devolucion_estimada >= fecha_requerida),
    INDEX idx_solicitudes_periodo (estado,fecha_requerida,fecha_devolucion_estimada)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE detalle_solicitud (
    id_detalle_solicitud INT AUTO_INCREMENT PRIMARY KEY,
    id_solicitud INT NOT NULL,
    id_equipo INT NOT NULL,
    observaciones VARCHAR(200),
    FOREIGN KEY (id_solicitud) REFERENCES solicitudes(id_solicitud) ON DELETE RESTRICT ON UPDATE RESTRICT,
    FOREIGN KEY (id_equipo) REFERENCES equipos(id_equipo) ON DELETE RESTRICT ON UPDATE RESTRICT,
    UNIQUE KEY uq_detalle (id_solicitud,id_equipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE prestamos (
    id_prestamo INT AUTO_INCREMENT PRIMARY KEY,
    id_solicitud INT NOT NULL,
    id_equipo INT NOT NULL,
    id_usuario_entrega INT NOT NULL,
    fecha_entrega DATE NOT NULL,
    hora_entrega TIME NOT NULL,
    fecha_devolucion_estimada DATE NOT NULL,
    condicion_entrega VARCHAR(200),
    estado ENUM('Activo','Finalizado','Perdido') NOT NULL DEFAULT 'Activo',
    observaciones VARCHAR(250),
    activo_equipo INT GENERATED ALWAYS AS (CASE WHEN estado IN ('Activo','Perdido') THEN id_equipo ELSE NULL END) STORED UNIQUE,
    FOREIGN KEY (id_solicitud) REFERENCES solicitudes(id_solicitud) ON DELETE RESTRICT ON UPDATE RESTRICT,
    FOREIGN KEY (id_equipo) REFERENCES equipos(id_equipo) ON DELETE RESTRICT ON UPDATE RESTRICT,
    FOREIGN KEY (id_usuario_entrega) REFERENCES usuarios(id_usuario) ON DELETE RESTRICT ON UPDATE RESTRICT,
    UNIQUE KEY uq_prestamo_solicitud_equipo (id_solicitud,id_equipo),
    UNIQUE KEY uq_prestamo_equipo (id_prestamo,id_equipo),
    FOREIGN KEY (id_solicitud,id_equipo) REFERENCES detalle_solicitud(id_solicitud,id_equipo),
    CHECK (fecha_devolucion_estimada >= fecha_entrega)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE devoluciones (
    id_devolucion INT AUTO_INCREMENT PRIMARY KEY,
    id_prestamo INT NOT NULL UNIQUE,
    id_equipo INT NOT NULL,
    id_usuario_recepcion INT NOT NULL,
    fecha_devolucion DATE NOT NULL,
    hora_devolucion TIME NOT NULL,
    condicion_devolucion VARCHAR(200) NOT NULL,
    accesorios_devueltos VARCHAR(200),
    observaciones VARCHAR(250),
    FOREIGN KEY (id_prestamo) REFERENCES prestamos(id_prestamo) ON DELETE RESTRICT ON UPDATE RESTRICT,
    FOREIGN KEY (id_equipo) REFERENCES equipos(id_equipo) ON DELETE RESTRICT ON UPDATE RESTRICT,
    FOREIGN KEY (id_usuario_recepcion) REFERENCES usuarios(id_usuario) ON DELETE RESTRICT ON UPDATE RESTRICT,
    FOREIGN KEY (id_prestamo,id_equipo) REFERENCES prestamos(id_prestamo,id_equipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE incidencias (
    id_incidencia INT AUTO_INCREMENT PRIMARY KEY,
    id_prestamo INT NOT NULL,
    id_equipo INT NOT NULL,
    id_tipo_incidencia INT NOT NULL,
    fecha_incidencia DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    descripcion VARCHAR(250) NOT NULL,
    gravedad VARCHAR(30),
    estado ENUM('Abierta','En seguimiento','Resuelta') NOT NULL DEFAULT 'Abierta',
    observaciones VARCHAR(250),
    id_usuario_registro INT NOT NULL,
    FOREIGN KEY (id_prestamo) REFERENCES prestamos(id_prestamo) ON DELETE RESTRICT ON UPDATE RESTRICT,
    FOREIGN KEY (id_equipo) REFERENCES equipos(id_equipo) ON DELETE RESTRICT ON UPDATE RESTRICT,
    FOREIGN KEY (id_tipo_incidencia) REFERENCES tipos_incidencia(id_tipo_incidencia) ON DELETE RESTRICT ON UPDATE RESTRICT,
    FOREIGN KEY (id_usuario_registro) REFERENCES usuarios(id_usuario) ON DELETE RESTRICT ON UPDATE RESTRICT,
    FOREIGN KEY (id_prestamo,id_equipo) REFERENCES prestamos(id_prestamo,id_equipo),
    INDEX idx_incidencias_estado (estado,id_tipo_incidencia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE mantenimientos (
    id_mantenimiento INT AUTO_INCREMENT PRIMARY KEY,
    id_equipo INT NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE,
    descripcion_problema VARCHAR(250) NOT NULL,
    acciones_realizadas VARCHAR(250),
    responsable VARCHAR(100),
    costo DECIMAL(10,2),
    estado ENUM('En proceso','Finalizado') NOT NULL DEFAULT 'En proceso',
    resultado VARCHAR(250),
    id_usuario_registro INT NOT NULL,
    activo_equipo INT GENERATED ALWAYS AS (CASE WHEN estado = 'En proceso' THEN id_equipo ELSE NULL END) STORED UNIQUE,
    FOREIGN KEY (id_equipo) REFERENCES equipos(id_equipo) ON DELETE RESTRICT ON UPDATE RESTRICT,
    FOREIGN KEY (id_usuario_registro) REFERENCES usuarios(id_usuario) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CHECK (fecha_fin IS NULL OR fecha_fin >= fecha_inicio),
    CHECK (costo IS NULL OR costo >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sanciones (
    id_sancion INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    id_prestamo INT NOT NULL,
    motivo VARCHAR(150) NOT NULL,
    descripcion VARCHAR(250),
    fecha_sancion DATE NOT NULL,
    tipo_sancion VARCHAR(80) NOT NULL,
    fecha_inicio DATE,
    fecha_fin DATE,
    estado VARCHAR(30) NOT NULL DEFAULT 'Registrada',
    id_usuario_registro INT NOT NULL,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE RESTRICT ON UPDATE RESTRICT,
    FOREIGN KEY (id_prestamo) REFERENCES prestamos(id_prestamo) ON DELETE RESTRICT ON UPDATE RESTRICT,
    FOREIGN KEY (id_usuario_registro) REFERENCES usuarios(id_usuario) ON DELETE RESTRICT ON UPDATE RESTRICT,
    UNIQUE KEY uq_sancion (id_usuario,id_prestamo,tipo_sancion,motivo),
    CHECK (fecha_fin IS NULL OR fecha_inicio IS NULL OR fecha_fin >= fecha_inicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE evidencias (
    id_evidencia INT AUTO_INCREMENT PRIMARY KEY,
    id_incidencia INT NOT NULL,
    nombre_original VARCHAR(255) NOT NULL,
    archivo VARCHAR(255) NOT NULL UNIQUE,
    mime VARCHAR(100) NOT NULL,
    tamano INT NOT NULL,
    descripcion VARCHAR(200),
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_usuario_registro INT NOT NULL,
    FOREIGN KEY (id_incidencia) REFERENCES incidencias(id_incidencia) ON DELETE RESTRICT ON UPDATE RESTRICT,
    FOREIGN KEY (id_usuario_registro) REFERENCES usuarios(id_usuario) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CHECK (tamano BETWEEN 1 AND 5242880)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

