CREATE DATABASE IF NOT EXISTS sistema_caja;
USE sistema_caja;

-- Tabla de cajas
CREATE TABLE cajas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATE NOT NULL,
    saldo_inicial DECIMAL(10,2) NOT NULL,
    saldo_final DECIMAL(10,2) DEFAULT 0,
    estado ENUM('abierta','cerrada') DEFAULT 'abierta',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    closed_at TIMESTAMP NULL
);

-- Tipos de pago
CREATE TABLE tipos_pago (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL,
    activo TINYINT(1) DEFAULT 1
);

INSERT INTO tipos_pago (nombre) VALUES
('Efectivo'), ('Tarjeta'), ('Yape'), ('Plin'), ('Otros');

-- Puntos de venta
CREATE TABLE puntos_venta (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL,
    activo TINYINT(1) DEFAULT 1
);

INSERT INTO puntos_venta (nombre) VALUES
('Librería'), ('Golosinas'), ('Accesorios'), ('Apoyo Técnico'), ('Agente'), ('Comisión'), ('Gastos'), ('Otros');

-- Ventas
CREATE TABLE ventas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    caja_id INT NOT NULL,
    tipo_pago_id INT NOT NULL,
    punto_venta_id INT NOT NULL,
    descripcion VARCHAR(255) NOT NULL,
    cantidad INT DEFAULT 1,
    total_entrada DECIMAL(10,2) DEFAULT 0,
    total_salida DECIMAL(10,2) DEFAULT 0,
    saldo DECIMAL(10,2) GENERATED ALWAYS AS (total_entrada - total_salida) STORED,
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (caja_id) REFERENCES cajas(id),
    FOREIGN KEY (tipo_pago_id) REFERENCES tipos_pago(id),
    FOREIGN KEY (punto_venta_id) REFERENCES puntos_venta(id)
);
