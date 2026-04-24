<?php
// ============================================
// EATO - Cancel Order
// File: customer/cancel_order.php
// ============================================
require_once '../includes/db.php';
if (!isset($_SESSION['customer_id'])) { header("Location: ../login.php"); exit; }

$cid = $_SESSION['customer_id'];
$oid = intval($_GET['id'] ?? 0);

if ($oid) {
    // Only cancel if status is 'pending' and belongs to this customer
    $stmt = $pdo->prepare("UPDATE orders SET status='cancelled' WHERE id=? AND customer_id=? AND status='pending'");
    $stmt->execute([$oid, $cid]);
}

header("Location: orders.php?msg=cancelled");
exit;
