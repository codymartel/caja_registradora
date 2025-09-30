<?php
// ============================================
// ARCHIVO: reports/caja_diaria.php
// ============================================
require_once "../db.php";

// Buscar la caja abierta (o la última cerrada)
$caja = fetchOne("SELECT * FROM cajas ORDER BY id DESC LIMIT 1");

if (!$caja) {
    die("No se encontró ninguna caja.");
}

// Obtener movimientos
$ventas = fetchAll("SELECT v.*, tp.nombre as tipo_pago, pv.nombre as punto_venta
                    FROM ventas v
                    INNER JOIN tipos_pago tp ON tp.id = v.tipo_pago_id
                    INNER JOIN puntos_venta pv ON pv.id = v.punto_venta_id
                    WHERE v.caja_id = ?
                    ORDER BY v.fecha ASC", [$caja['id']]);

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Caja - <?php echo formatDate($caja['fecha']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
    <h3>Reporte de Caja - <?php echo formatDate($caja['fecha']); ?></h3>
    <p><b>Saldo inicial:</b> <?php echo formatMoney($caja['saldo_inicial']); ?></p>

    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Hora</th>
                <th>Punto de venta</th>
                <th>Tipo de pago</th>
                <th>Descripción</th>
                <th>Cant.</th>
                <th>Entrada</th>
                <th>Salida</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($ventas as $v): ?>
            <tr>
                <td><?php echo date("H:i", strtotime($v['fecha'])); ?></td>
                <td><?php echo $v['punto_venta']; ?></td>
                <td><?php echo $v['tipo_pago']; ?></td>
                <td><?php echo $v['descripcion']; ?></td>
                <td><?php echo $v['cantidad']; ?></td>
                <td><?php echo formatMoney($v['total_entrada']); ?></td>
                <td><?php echo formatMoney($v['total_salida']); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
