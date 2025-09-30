<?php
// ============================================
// ARCHIVO: save.php
// UBICACIÓN: C:\xampp\htdocs\caja\save.php
// ============================================

require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // obtener la caja activa
    $caja = fetchOne("SELECT id FROM cajas WHERE estado = 'abierta' ORDER BY id DESC LIMIT 1");

    if ($caja && isset($_POST['descripcion']) && is_array($_POST['descripcion'])) {
        foreach ($_POST['descripcion'] as $i => $desc) {
            $desc          = trim($desc);
            $tipo_pago_id  = intval($_POST['tipo_pago_id'][$i]);
            $punto_venta_id= intval($_POST['punto_venta_id'][$i]);
            $cantidad      = intval($_POST['cantidad'][$i]);
            $total_entrada = floatval($_POST['total_entrada'][$i]);
            $total_salida  = floatval($_POST['total_salida'][$i]);
            $saldo         = $total_entrada - $total_salida;

            // insertar la transacción
            query(
                "INSERT INTO ventas (caja_id, tipo_pago_id, punto_venta_id, descripcion, cantidad, total_entrada, total_salida, saldo, fecha) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())",
                [$caja['id'], $tipo_pago_id, $punto_venta_id, $desc, $cantidad, $total_entrada, $total_salida, $saldo]
            );
        }
    }

    // redirigir de nuevo al dashboard
    header("Location: index.php");
    exit;
} else {
    header("Location: index.php");
    exit;
}
