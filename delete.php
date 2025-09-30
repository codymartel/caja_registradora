<?php
// ============================================
// ARCHIVO: delete.php
// ============================================
require_once "db.php";

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    $sql = "DELETE FROM ventas WHERE id = ?";
    $ok = query($sql, [$id]);

    if ($ok) {
        header("Location: index.php?deleted=1");
    } else {
        header("Location: index.php?error=1");
    }
    exit;
}
