<?php
// index.php (reemplazar el antiguo)
// ============================================

if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'db.php'; // tu conexión y helpers (fetchOne, fetchAll, query, $pdo, etc.)

// helpers por si no existen (evitan errores)
if (!function_exists('formatMoney')) {
    function formatMoney($v) { return 'S/. ' . number_format(floatval($v), 2); }
}
if (!function_exists('formatDate')) {
    function formatDate($d) { return date('d/m/Y', strtotime($d)); }
}

// Variables y lógica
$pageTitle = 'Dashboard - Sistema de Caja';
$mensaje = '';
$tipoMensaje = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['abrir_caja'])) {
        $saldo_inicial = floatval($_POST['saldo_inicial']);
        $fecha = date('Y-m-d');

        $cajaExiste = fetchOne("SELECT id FROM cajas WHERE fecha = ? AND estado = 'abierta'", [$fecha]);

        if ($cajaExiste) {
            $mensaje = "Ya existe una caja abierta para hoy";
            $tipoMensaje = 'warning';
        } else {
            query("INSERT INTO cajas (fecha, saldo_inicial, estado) VALUES (?, ?, 'abierta')", [$fecha, $saldo_inicial]);
            // guarda id en sesión si $pdo existe
            if (isset($pdo)) $_SESSION['caja_id'] = $pdo->lastInsertId();
            $mensaje = "Caja abierta correctamente con " . formatMoney($saldo_inicial);
            $tipoMensaje = 'success';
        }
    }

    if (isset($_POST['cerrar_caja'])) {
        $caja_id = $_SESSION['caja_id'] ?? null;
        if ($caja_id) {
            $totales = fetchOne("SELECT SUM(saldo) as saldo_final FROM ventas WHERE caja_id = ?", [$caja_id]);
            $saldo_final = $totales['saldo_final'] ?? 0;
            query("UPDATE cajas SET estado = 'cerrada', saldo_final = ?, closed_at = NOW() WHERE id = ?", [$saldo_final, $caja_id]);
            unset($_SESSION['caja_id']);
            $mensaje = "Caja cerrada correctamente. Saldo final: " . formatMoney($saldo_final);
            $tipoMensaje = 'success';
        }
    }
}

// Obtener caja activa y datos relacionados (si existen)
// Obtener caja activa y datos relacionados (si existen) – versión persistente
$caja_activa = null;

// Primero intenta por sesión
if (isset($_SESSION['caja_id'])) {
    $caja_activa = fetchOne("SELECT * FROM cajas WHERE id = ? AND estado = 'abierta'", [$_SESSION['caja_id']]);
}

// Si no hay caja en sesión, busca la caja abierta del día actual
if (!$caja_activa) {
    $hoy = date('Y-m-d');
    $caja_activa = fetchOne("SELECT * FROM cajas WHERE fecha = ? AND estado = 'abierta' ORDER BY id DESC LIMIT 1", [$hoy]);
    if ($caja_activa) $_SESSION['caja_id'] = $caja_activa['id'];
}

$stats = ['total_entrada'=>0,'total_salida'=>0,'num_transacciones'=>0,'saldo_total'=>0];
if ($caja_activa) {
    $stats = fetchOne(
        "SELECT 
            COUNT(*) as num_transacciones,
            COALESCE(SUM(total_entrada), 0) as total_entrada,
            COALESCE(SUM(total_salida), 0) as total_salida,
            COALESCE(SUM(saldo), 0) as saldo_total
         FROM ventas WHERE caja_id = ?",
        [$caja_activa['id']]
    ) ?: $stats;
}
$saldo_efectivo = $caja_activa ? ($caja_activa['saldo_inicial'] + $stats['saldo_total']) : 0;

$totales_tipo_pago = $caja_activa ? fetchAll(
    "SELECT tp.nombre, COALESCE(SUM(v.saldo),0) as saldo
     FROM tipos_pago tp
     LEFT JOIN ventas v ON tp.id = v.tipo_pago_id AND v.caja_id = ?
     WHERE tp.activo = 1
     GROUP BY tp.id, tp.nombre
     ORDER BY tp.nombre", [$caja_activa['id']]) : [];

$totales_punto_venta = $caja_activa ? fetchAll(
    "SELECT pv.nombre, COALESCE(SUM(v.saldo),0) as saldo
     FROM puntos_venta pv
     LEFT JOIN ventas v ON pv.id = v.punto_venta_id AND v.caja_id = ?
     WHERE pv.activo = 1
     GROUP BY pv.id, pv.nombre
     ORDER BY pv.nombre", [$caja_activa['id']]) : [];

$transacciones = $caja_activa ? fetchAll(
    "SELECT v.*, tp.nombre as tipo_pago, pv.nombre as punto_venta
     FROM ventas v
     JOIN tipos_pago tp ON v.tipo_pago_id = tp.id
     JOIN puntos_venta pv ON v.punto_venta_id = pv.id
     WHERE v.caja_id = ?
     ORDER BY v.fecha DESC
     LIMIT 20", [$caja_activa['id']]) : [];

// datos para selects (si existen tablas)
$tipos_pago = fetchAll("SELECT * FROM tipos_pago WHERE activo = 1 ORDER BY nombre");
$puntos_venta = fetchAll("SELECT * FROM puntos_venta WHERE activo = 1 ORDER BY nombre");

?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title><?php echo htmlspecialchars($pageTitle); ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    /* pequeños ajustes visuales */
    .text-money { font-variant-numeric: tabular-nums; }
    .no-print { }
  </style>
</head>
<body>
<div class="container-fluid my-4">

  <!-- Mensaje principal (si hay) -->
  <?php if (!empty($mensaje)): ?>
    <div id="mainAlert" class="alert alert-<?php echo $tipoMensaje;?> alert-dismissible fade show">
      <?php echo $mensaje; ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <!-- Aqui sigue todo tu layout (simplificado para claridad) -->
  <div class="row">
    <!-- Panel de control -->
    <div class="col-lg-3 col-md-6 mb-4">
      <div class="card shadow-sm h-100">
        <div class="card-header bg-primary text-white">
          <h5 class="mb-0"><i class="bi bi-gear-fill"></i> Control de Caja</h5>
        </div>
        <div class="card-body">
          <?php if (!$caja_activa): ?>
            <form method="POST" class="needs-validation" novalidate>
              <div class="mb-3">
                <label class="form-label fw-bold">Saldo Inicial</label>
                <div class="input-group">
                  <span class="input-group-text">S/.</span>
                  <input type="number" name="saldo_inicial" class="form-control" step="0.01" value="20.00" required>
                </div>
              </div>
              <button type="submit" name="abrir_caja" class="btn btn-success w-100">
                <i class="bi bi-unlock"></i> Abrir Caja
              </button>
            </form>
          <?php else: ?>
            <div class="alert alert-success mb-3">
              <strong><i class="bi bi-check-circle"></i> Caja Abierta</strong><br>
              <small>Fecha: <?php echo formatDate($caja_activa['fecha']); ?></small><br>
              <small>Inicial: <?php echo formatMoney($caja_activa['saldo_inicial']); ?></small>
            </div>
            <form method="POST">
              <button type="submit" name="cerrar_caja" class="btn btn-danger w-100 mb-2">
                <i class="bi bi-lock"></i> Cerrar Caja
              </button>
            </form>

            <!-- botón Nueva Venta (habilitado solo si hay caja activa) -->
            <button type="button" class="btn btn-success w-100" data-bs-toggle="modal" data-bs-target="#modalNuevaVenta">
              <i class="bi bi-plus-circle"></i> Nueva Venta
            </button>
          <?php endif; ?>
        </div>
      </div>

      <!-- totales por tipo de pago -->
      <?php if ($caja_activa && count($totales_tipo_pago)): ?>
      <div class="card shadow-sm mt-3">
        <div class="card-header bg-info text-white"><h6 class="mb-0"><i class="bi bi-credit-card"></i> Por Tipo de Pago</h6></div>
        <div class="card-body p-2">
          <table class="table table-sm table-borderless mb-0">
            <?php foreach ($totales_tipo_pago as $tp): ?>
            <tr>
              <td><small><?php echo $tp['nombre']; ?></small></td>
              <td class="text-end"><strong><?php echo formatMoney($tp['saldo']); ?></strong></td>
            </tr>
            <?php endforeach; ?>
          </table>
        </div>
      </div>
      <?php endif; ?>

      <!-- totales por punto de venta -->
      <?php if ($caja_activa && count($totales_punto_venta)): ?>
      <div class="card shadow-sm mt-3">
        <div class="card-header bg-secondary text-white"><h6 class="mb-0"><i class="bi bi-shop"></i> Por Punto de Venta</h6></div>
        <div class="card-body p-2">
          <table class="table table-sm table-borderless mb-0">
            <?php foreach ($totales_punto_venta as $pv): ?>
            <tr>
              <td><small><?php echo $pv['nombre']; ?></small></td>
              <td class="text-end"><strong><?php echo formatMoney($pv['saldo']); ?></strong></td>
            </tr>
            <?php endforeach; ?>
          </table>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <!-- Estadísticas y tabla transacciones -->
    <div class="col-lg-6 col-md-12 mb-4">
      <div class="row">
        <div class="col-md-6 mb-3">
          <div class="card shadow-sm">
            <div class="card-body">
              <h6 class="text-muted mb-2"><i class="bi bi-arrow-down-circle"></i> Total Entrada</h6>
              <h3 class="text-success text-money"><?php echo formatMoney($stats['total_entrada']); ?></h3>
            </div>
          </div>
        </div>
        <div class="col-md-6 mb-3">
          <div class="card shadow-sm">
            <div class="card-body">
              <h6 class="text-muted mb-2"><i class="bi bi-arrow-up-circle"></i> Total Salida</h6>
              <h3 class="text-danger text-money"><?php echo formatMoney($stats['total_salida']); ?></h3>
            </div>
          </div>
        </div>
        <div class="col-md-6 mb-3">
          <div class="card shadow-sm">
            <div class="card-body">
              <h6 class="text-muted mb-2"><i class="bi bi-wallet2"></i> Saldo en Caja</h6>
              <h3 class="text-primary text-money"><?php echo formatMoney($saldo_efectivo); ?></h3>
            </div>
          </div>
        </div>
        <div class="col-md-6 mb-3">
          <div class="card shadow-sm">
            <div class="card-body">
              <h6 class="text-muted mb-2"><i class="bi bi-graph-up"></i> Balance</h6>
              <h3 class="<?php echo $stats['saldo_total'] >= 0 ? 'text-success':'text-danger'; ?> text-money"><?php echo formatMoney($stats['saldo_total']); ?></h3>
            </div>
          </div>
        </div>
      </div>

 <table class="table table-hover mb-0">
  <thead class="table-light">
    <tr>
      <th width="80">Hora</th>
      <th>Descripción</th>
      <th width="80">Tipo Pago</th>
      <th width="120">Punto Venta</th>
      <th width="60">Cant.</th>
      <th width="100">Precio Unit.</th>
      <th width="100">Entrada</th>
      <th width="100">Salida</th>
      <th width="100">Saldo</th>
      <th width="100" class="text-center no-print">Acciones</th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($transacciones as $t): ?>
      <tr>
        <td><small><?php echo date('H:i', strtotime($t['fecha'])); ?></small></td>
        <td><?php echo htmlspecialchars($t['descripcion']); ?></td>
        <td><small><span class="badge bg-secondary"><?php echo $t['tipo_pago']; ?></span></small></td>
        <td><small><?php echo $t['punto_venta']; ?></small></td>
        <td class="text-end"><?php echo $t['cantidad']; ?></td>
        <td class="text-end"><?php echo number_format($t['total_entrada'] / $t['cantidad'],2); ?></td>
        <td class="text-end text-success"><?php echo number_format($t['total_entrada'],2); ?></td>
        <td class="text-end text-danger"><?php echo number_format($t['total_salida'],2); ?></td>
        <td class="text-end"><?php echo number_format($t['saldo'],2); ?></td>
        <td class="text-center no-print">
          <a href="edit.php?id=<?php echo $t['id']; ?>" class="btn btn-sm btn-warning" title="Editar"><i class="bi bi-pencil"></i></a>
          <a href="delete.php?id=<?php echo $t['id']; ?>" class="btn btn-sm btn-danger btn-delete" title="Eliminar"><i class="bi bi-trash"></i></a>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>



<!-- Modal Nueva Venta -->
<div class="modal fade" id="modalNuevaVenta" tabindex="-1">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title"><i class="bi bi-cart-plus"></i> Nueva Venta</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>

      <form id="formNuevaVenta" action="save.php" method="POST" class="needs-validation" novalidate>
        <div class="modal-body">
          <?php if ($caja_activa): ?>
          <div class="table-responsive">
            <table class="table table-bordered table-sm" id="tablaVentas">
              <thead class="table-light">
                <tr>
                  <th>Descripción</th>
                  <th>Tipo Pago</th>
                  <th>Punto Venta</th>
                  <th width="60">Cant.</th>
                  <th width="100">Precio Unit.</th>
                  <th width="100">Entrada</th>
                  <th width="100">Salida</th>
                  <th width="100">Saldo</th>
                  <th width="40"></th>
                </tr>
              </thead>
              <tbody>
                <tr class="filaVenta">
             <td><input type="text" name="descripcion[]" class="form-control producto" required></td>

                  <td>
                    <select name="tipo_pago_id[]" class="form-select" required>
                      <option value="">Seleccionar...</option>
                      <?php foreach($tipos_pago as $tp): ?>
                        <option value="<?= $tp['id']; ?>"><?= $tp['nombre']; ?></option>
                      <?php endforeach; ?>
                    </select>
                  </td>
                  <td>
                    <select name="punto_venta_id[]" class="form-select" required>
                      <option value="">Seleccionar...</option>
                      <?php foreach($puntos_venta as $pv): ?>
                        <option value="<?= $pv['id']; ?>"><?= $pv['nombre']; ?></option>
                      <?php endforeach; ?>
                    </select>
                  </td>
                  <td><input type="number" name="cantidad[]" class="form-control cantidad" value="1" min="1" required></td>
                  <td><input type="number" name="precio_unitario[]" class="form-control precio" step="0.01" value="0.00" required></td>
                  <td><input type="number" name="total_entrada[]" class="form-control entrada" step="0.01" value="0.00" readonly></td>
                  <td><input type="number" name="total_salida[]" class="form-control salida" step="0.01" value="0.00" required></td>
                  <td class="saldo text-end">0.00</td>
                  <td class="text-center"><button type="button" class="btn btn-danger btn-sm btn-remove"><i class="bi bi-trash"></i></button></td>
                </tr>
              </tbody>
            </table>
          </div>
          <div class="d-flex justify-content-between mt-2">
            <button type="button" class="btn btn-primary" id="btnAgregarFila"><i class="bi bi-plus-circle"></i> Agregar Producto</button>
            <h5>Saldo Total: S/. <span id="saldoTotal">0.00</span></h5>
          </div>
          <?php else: ?>
            <div class="alert alert-warning">Debes abrir la caja antes de registrar una transacción.</div>
          <?php endif; ?>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Cerrar</button>
          <?php if ($caja_activa): ?>
          <button type="submit" class="btn btn-success"><i class="bi bi-check-circle"></i> Guardar Transacciones</button>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>
</div>




<!-- SCRIPTS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const tablaElement = document.getElementById('tablaVentas');
  if (!tablaElement) return;

  const tabla = tablaElement.querySelector('tbody');
  const saldoTotalSpan = document.getElementById('saldoTotal');

  // ====== Función para recalcular totales ======
  function recalcular() {
    let saldoTotal = 0;
    tabla.querySelectorAll('tr.filaVenta').forEach(fila => {
      const cantidad = parseFloat(fila.querySelector('.cantidad').value) || 0;
      const precio = parseFloat(fila.querySelector('.precio').value) || 0;
      const salida = parseFloat(fila.querySelector('.salida').value) || 0;

      const entradaTotal = cantidad * precio;
      fila.querySelector('.entrada').value = entradaTotal.toFixed(2);

      const saldoFila = entradaTotal - salida;
      fila.querySelector('.saldo').textContent = saldoFila.toFixed(2);

      saldoTotal += saldoFila;
    });
    saldoTotalSpan.textContent = saldoTotal.toFixed(2);
  }

 function setupAutocomplete(fila) {
    const inputDesc = fila.querySelector('input.producto');
    const inputPrecio = fila.querySelector('.precio');

    // Crear datalist único por fila
    let dataList = fila.querySelector('datalist');
    if (!dataList) {
        dataList = document.createElement('datalist');
        dataList.id = 'productosList_' + Math.random().toString(36).substr(2, 5);
        inputDesc.setAttribute('list', dataList.id);
        fila.appendChild(dataList);
    }

    // Llenar datalist al escribir
    inputDesc.addEventListener('input', function () {
        const valor = this.value;
        if (valor.length < 1) return;

        fetch('search_producto.php?term=' + encodeURIComponent(valor))
            .then(res => res.json())
            .then(data => {
                dataList.innerHTML = '';
                data.forEach(p => {
                    const option = document.createElement('option');
                    option.value = p.nombre;
                    option.dataset.precio = p.precio;
                    dataList.appendChild(option);
                });
            });
    });

    // Al seleccionar opción, actualizar precio
    inputDesc.addEventListener('change', function () {
        const selectedOption = Array.from(dataList.options)
                                   .find(opt => opt.value === this.value);
        if (selectedOption) {
            inputPrecio.value = parseFloat(selectedOption.dataset.precio).toFixed(2);
            const event = new Event('input');
            fila.querySelector('.cantidad').dispatchEvent(event);
        }
    });
}

  // ====== Inicializar autocomplete en filas existentes ======
  tabla.querySelectorAll('tr.filaVenta').forEach(fila => setupAutocomplete(fila));

  // ====== Manejo de eventos tabla ======
  tabla.addEventListener('input', function(e){
    if(e.target.classList.contains('cantidad') || e.target.classList.contains('precio') || e.target.classList.contains('salida')){
      recalcular();
    }
  });

  tabla.addEventListener('click', function(e){
    if(e.target.closest('.btn-remove')){
      const fila = e.target.closest('tr');
      if(tabla.querySelectorAll('tr').length > 1){
        fila.remove();
        recalcular();
      } else {
        alert('Debe quedar al menos una fila.');
      }
    }
  });

  // ====== Botón agregar fila ======
  document.getElementById('btnAgregarFila').addEventListener('click', function(){
    const filaOriginal = tabla.querySelector('tr.filaVenta');
    const nuevaFila = filaOriginal.cloneNode(true);
    nuevaFila.querySelectorAll('input').forEach(inp => inp.value = inp.classList.contains('cantidad') ? 1 : '0.00');
    nuevaFila.querySelectorAll('select').forEach(sel => sel.selectedIndex = 0);
    nuevaFila.querySelector('.saldo').textContent = '0.00';
    tabla.appendChild(nuevaFila);
    setupAutocomplete(nuevaFila); // <-- autocomplete en la nueva fila
    recalcular();
  });

  // ====== Validación formulario ======
  document.getElementById('formNuevaVenta').addEventListener('submit', function(e){
    let valid = true;
    tabla.querySelectorAll('tr.filaVenta').forEach(fila => {
      if(!fila.querySelector('select[name^="tipo_pago_id"]').value ||
         !fila.querySelector('select[name^="punto_venta_id"]').value){
        valid = false;
      }
    });
    if(!valid){
      alert('Debes seleccionar Tipo de Pago y Punto de Venta en todas las filas.');
      e.preventDefault();
    }
  });

  // ====== Inicial recalculo ======
  recalcular();
});
</script>

</script>
</body>
</html>
