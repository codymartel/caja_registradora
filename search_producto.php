<?php
// search_producto.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = "localhost";
$dbname = "sistema_caja";
$user = "root";
$pass = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die(json_encode(['error' => $e->getMessage()]));
}

// Obtener término de búsqueda
$term = trim($_GET['term'] ?? '');
$resultados = [];

if (strlen($term) >= 1) { // mínimo 1 letra
    // Separar palabras
    $palabras = explode(' ', $term);

    // Construir SQL dinámico
    $sql = "SELECT nombre, precio FROM productos WHERE activo = 1";
    $params = [];

    foreach ($palabras as $palabra) {
        $sql .= " AND nombre LIKE ?";
        $params[] = "%$palabra%";
    }

    $sql .= " LIMIT 10";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Devolver JSON
header('Content-Type: application/json');
echo json_encode($resultados);
