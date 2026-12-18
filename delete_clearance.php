<?php
session_start();
require_once __DIR__ . '/conn.php';
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$type = trim($_GET['type'] ?? '');
if ($id > 0) {
    try {
        $table = clearance_table_from_request($type);
        $tables = $table !== '' ? [$table] : ['business_clearances', 'locational_clearances'];
        foreach ($tables as $t) {
            $stmt = $conn->prepare("DELETE FROM {$t} WHERE id = ?");
            $stmt->execute([$id]);
            if ($stmt->rowCount() > 0) break;
        }
    } catch (Exception $e) {
        // Ignore delete errors and return to list.
    }
}
header('Location: clearances.php');
exit;
