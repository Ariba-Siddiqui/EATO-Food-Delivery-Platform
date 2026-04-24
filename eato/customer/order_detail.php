<?php
// ============================================
// EATO - Order Detail Page
// File: customer/order_detail.php
// ============================================
require_once '../includes/db.php';
if (!isset($_SESSION['customer_id'])) { header("Location: ../login.php"); exit; }

$cid = $_SESSION['customer_id'];
$oid = intval($_GET['id'] ?? 0);
if (!$oid) { header("Location: orders.php"); exit; }

$stmt = $pdo->prepare("SELECT o.*, r.name AS rname, r.phone AS rphone, r.address AS raddress 
    FROM orders o JOIN restaurants r ON o.restaurant_id = r.id 
    WHERE o.id=? AND o.customer_id=?");
$stmt->execute([$oid, $cid]);
$order = $stmt->fetch();
if (!$order) { header("Location: orders.php"); exit; }

$items = $pdo->prepare("SELECT * FROM order_items WHERE order_id=?");
$items->execute([$oid]); $items = $items->fetchAll();

$hasReview = $pdo->prepare("SELECT id FROM reviews WHERE order_id=? AND customer_id=?");
$hasReview->execute([$oid, $cid]); $hasReview = $hasReview->fetch();

$sc = ['pending'=>'#ffa502','accepted'=>'#2ed573','delivered'=>'#1e90ff','cancelled'=>'#ff4757','rejected'=>'#ff4757'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Order #<?= $oid ?> – Eato</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root{--primary:#ff4757;--accent:#ffa502;--bg:#0d0d0d;--card:rgba(255,255,255,0.04);--border:rgba(255,255,255,0.08);--text:#f0f0f0;--muted:#888;}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);min-height:100vh;}
nav{position:sticky;top:0;z-index:99;backdrop-filter:blur(20px);background:rgba(13,13,13,0.9);border-bottom:1px solid var(--border);padding:0 5%;display:flex;align-items:center;justify-content:space-between;height:65px;}
.nav-logo{font-family:'Syne',sans-serif;font-size:1.8rem;font-weight:800;background:linear-gradient(135deg,var(--primary),var(--accent));-webkit-background-clip:text;-webkit-text-fill-color:transparent;text-decoration:none;}
.main{max-width:780px;margin:40px auto;padding:0 5%;}
h1{font-family:'Syne',sans-serif;font-size:1.8rem;font-weight:800;margin-bottom:6px;}
.order-id{color:var(--muted);font-size:0.9rem;margin-bottom:28px;}
.card{background:var(--card);border:1px solid var(--border);border-radius:18px;padding:24px;margin-bottom:20px;}
.card h3{font-family:'Syne',sans-serif;font-size:1rem;font-weight:700;margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:8px;}
.info-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:0;}
.info-item small{font-size:0.75rem;color:var(--muted);display:block;margin-bottom:5px;}
.badge{display:inline-flex;align-items:center;gap:5px;padding:5px 14px;border-radius:50px;font-size:0.8rem;font-weight:500;}
table{width:100%;border-collapse:collapse;}
th{text-align:left;font-size:0.76rem;color:var(--muted);text-transform:uppercase;padding:8px 12px;border-bottom:1px solid var(--border);}
td{padding:12px;border-bottom:1px solid rgba(255,255,255,0.04);font-size:0.88rem;}
.total-row td{font-family:'Syne',sans-serif;font-size:1rem;font-weight:700;border-bottom:none;padding-top:16px;}
.btn-cancel{display:inline-flex;align-items:center;gap:6px;padding:10px 20px;background:rgba(255,71,87,0.1);color:var(--primary);border:1px solid rgba(255,71,87,0.2);border-radius:10px;text-decoration:none;font-size:0.85rem;transition:all 0.2s;}
.btn-cancel:hover{background:rgba(255,71,87,0.2);}
.btn-review{display:inline-flex;align-items:center;gap:6px;padding:10px 20px;background:linear-gradient(135deg,var(--primary),#c0392b);color:white;border:none;border-radius:10px;text-decoration:none;font-size:0.85rem;font-weight:600;transition:all 0.2s;box-shadow:0 5px 20px rgba(255,71,87,0.3);}
.btn-review:hover{transform:scale(1.04);}
.btn-back{color:var(--muted);text-decoration:none;font-size:0.85rem;display:flex;align-items:center;gap:6px;margin-bottom:20px;}
.btn-back:hover{color:var(--text);}
/* Status timeline */
.timeline{display:flex;align-items:center;justify-content:space-between;padding:10px 0;position:relative;}
.timeline::before{content:'';position:absolute;top:24px;left:10%;right:10%;height:2px;background:var(--border);z-index:0;}
.t-step{text-align:center;position:relative;z-index:1;}
.t-dot{width:36px;height:36px;border-radius:50%;background:rgba(255,255,255,0.06);border:2px solid var(--border);display:flex;align-items:center;justify-content:center;margin:0 auto 8px;font-size:0.9rem;transition:all 0.3s;}
.t-dot.done{background:rgba(46,213,115,0.15);border-color:#2ed573;color:#2ed573;}
.t-dot.active{background:rgba(255,165,2,0.15);border-color:var(--accent);color:var(--accent);}
.t-dot.current{background:rgba(30,144,255,0.15);border-color:#1e90ff;color:#1e90ff;}
.t-label{font-size:0.72rem;color:var(--muted);}
</style>
</head>
<body>
<nav>
  <a href="../index.php" class="nav-logo">eato</a>
  <a href="dashboard.php" style="color:var(--muted);text-decoration:none;font-size:0.88rem">← Dashboard</a>
</nav>
<div class="main">
  <a href="orders.php" class="btn-back"><i class="fas fa-arrow-left"></i> Back to Orders</a>

  <h1>Order Details</h1>
  <p class="order-id">Order #<?= $oid ?> · <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></p>

  <!-- Status Timeline -->
  <div class="card">
    <h3><i class="fas fa-route" style="color:var(--primary)"></i> Order Status</h3>
    <?php
      $steps = ['pending'=>0,'accepted'=>1,'delivered'=>2];
      $cancelStates = ['cancelled','rejected'];
      $currentStep = $steps[$order['status']] ?? -1;
      $isCancelled = in_array($order['status'], $cancelStates);
    ?>
    <?php if ($isCancelled): ?>
      <div style="text-align:center;padding:16px;color:var(--primary);font-size:0.9rem">
        <i class="fas fa-times-circle" style="font-size:2rem;display:block;margin-bottom:8px"></i>
        This order was <?= $order['status'] ?>.
      </div>
    <?php else: ?>
      <div class="timeline">
        <div class="t-step">
          <div class="t-dot <?= $currentStep >= 0 ? 'done' : '' ?>"><i class="fas fa-clock"></i></div>
          <div class="t-label">Placed</div>
        </div>
        <div class="t-step">
          <div class="t-dot <?= $currentStep >= 1 ? 'done' : ($currentStep === 0 ? 'active' : '') ?>"><i class="fas fa-check"></i></div>
          <div class="t-label">Accepted</div>
        </div>
        <div class="t-step">
          <div class="t-dot <?= $currentStep >= 2 ? 'done' : ($currentStep === 1 ? 'current' : '') ?>"><i class="fas fa-motorcycle"></i></div>
          <div class="t-label">Delivering</div>
        </div>
        <div class="t-step">
          <div class="t-dot <?= $currentStep >= 2 ? 'done' : '' ?>"><i class="fas fa-home"></i></div>
          <div class="t-label">Delivered</div>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <!-- Order Info -->
  <div class="card">
    <h3><i class="fas fa-info-circle" style="color:var(--accent)"></i> Order Information</h3>
    <div class="info-grid">
      <div class="info-item">
        <small>Status</small>
        <span class="badge" style="background:<?= $sc[$order['status']] ?>22;color:<?= $sc[$order['status']] ?>">
          <?= ucfirst($order['status']) ?>
        </span>
      </div>
      <div class="info-item">
        <small>Restaurant</small>
        <strong><?= htmlspecialchars($order['rname']) ?></strong>
      </div>
      <div class="info-item">
        <small>Payment</small>
        <span><i class="fas fa-money-bill-wave" style="color:var(--accent)"></i> Cash on Delivery</span>
      </div>
      <div class="info-item" style="grid-column:1/-1;margin-top:10px">
        <small>Delivery Address</small>
        <span><?= htmlspecialchars($order['delivery_address']) ?></span>
      </div>
      <?php if ($order['notes']): ?>
      <div class="info-item" style="grid-column:1/-1">
        <small>Your Notes</small>
        <span style="color:var(--muted)"><?= htmlspecialchars($order['notes']) ?></span>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Items -->
  <div class="card">
    <h3><i class="fas fa-utensils" style="color:var(--primary)"></i> Items Ordered</h3>
    <table>
      <thead><tr><th>Item</th><th>Qty</th><th>Price</th><th>Subtotal</th></tr></thead>
      <tbody>
        <?php foreach ($items as $i): ?>
          <tr>
            <td><?= htmlspecialchars($i['item_name']) ?></td>
            <td>×<?= $i['quantity'] ?></td>
            <td>Rs. <?= number_format($i['price']) ?></td>
            <td style="font-weight:600">Rs. <?= number_format($i['price'] * $i['quantity']) ?></td>
          </tr>
        <?php endforeach; ?>
        <tr class="total-row">
          <td colspan="3" style="text-align:right;color:var(--muted)">Total</td>
          <td style="color:var(--primary)">Rs. <?= number_format($order['total_amount']) ?></td>
        </tr>
      </tbody>
    </table>
  </div>

  <!-- Actions -->
  <div style="display:flex;gap:12px;flex-wrap:wrap">
    <?php if ($order['status'] === 'pending'): ?>
      <a href="cancel_order.php?id=<?= $oid ?>" class="btn-cancel"
         onclick="return confirm('Cancel this order?')">
        <i class="fas fa-times"></i> Cancel Order
      </a>
    <?php endif; ?>
    <?php if ($order['status'] === 'delivered' && !$hasReview): ?>
      <a href="review.php?order_id=<?= $oid ?>" class="btn-review">
        <i class="fas fa-star"></i> Rate This Order
      </a>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
