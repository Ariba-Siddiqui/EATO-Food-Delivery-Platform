<?php
// ============================================
// EATO - Restaurant: Update Order Status
// File: restaurant/update_order.php
// ============================================
require_once '../includes/db.php';
if (!isset($_SESSION['restaurant_id'])) { header("Location: ../login.php"); exit; }

$rid    = $_SESSION['restaurant_id'];
$oid    = intval($_GET['id']     ?? 0);
$status = $_GET['status'] ?? '';
$from   = $_GET['from']   ?? 'dashboard.php';

$allowed = ['accepted', 'rejected', 'delivered'];

if ($oid && in_array($status, $allowed)) {
    $stmt = $pdo->prepare("UPDATE orders SET status=? WHERE id=? AND restaurant_id=?");
    $stmt->execute([$status, $oid, $rid]);
}

header("Location: " . basename($from));
exit;
