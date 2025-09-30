<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?php echo $pageTitle ?? "Sistema de Caja"; ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/styles.css" rel="stylesheet">
</head>
<body>
<div class="container-fluid my-4">
<script>
document.addEventListener("DOMContentLoaded", () => {
    const entrada = document.getElementById("entrada");
    const salida = document.getElementById("salida");
    const saldo = document.getElementById("saldoCalculado");

    function calcular() {
        const e = parseFloat(entrada.value) || 0;
        const s = parseFloat(salida.value) || 0;
        saldo.textContent = "S/. " + (e - s).toFixed(2);
    }

    entrada.addEventListener("input", calcular);
    salida.addEventListener("input", calcular);
    calcular();
});
</script>
