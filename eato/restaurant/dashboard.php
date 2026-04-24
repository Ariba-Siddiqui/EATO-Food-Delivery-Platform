<?php
session_start();
if(!isset($_SESSION['restaurant_id'])){ header("Location: login.php"); exit; }
include '../includes/db.php';
$rid = $_SESSION['restaurant_id'];
// Stats
$total_orders   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) AS c FROM orders WHERE restaurant_id=$rid"))['c'];
$pending_orders = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) AS c FROM orders WHERE restaurant_id=$rid AND status='pending'"))['c'];
$today_revenue  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COALESCE(SUM(total_amount),0) AS s FROM orders WHERE restaurant_id=$rid AND status='delivered' AND DATE(created_at)=CURDATE()"))['s'];
$total_revenue  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COALESCE(SUM(total_amount),0) AS s FROM orders WHERE restaurant_id=$rid AND status='delivered'"))['s'];
$new_orders     = mysqli_query($conn,"SELECT o.*,c.name AS cname,c.phone FROM orders o JOIN customers c ON o.customer_id=c.id WHERE o.restaurant_id=$rid AND o.status='pending' ORDER BY o.created_at DESC");
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Restaurant Dashboard — Eato</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--orange:#FF5A1F;--dark:#0D0D0D;--card:#161616;--text:#F5F0EB;--muted:#888;--border:rgba(255,255,255,.07);--grad:linear-gradient(135deg,#FF5A1F,#FF8C42)}
*{margin:0;padding:0;box-sizing:border-box}
body{background:var(--dark);color:var(--text);font-family:'DM Sans',sans-serif;display:flex;min-height:100vh}
.sidebar{width:240px;min-height:100vh;background:var(--card);border-right:1px solid var(--border);padding:28px 20px;display:flex;flex-direction:column;gap:4px;position:fixed;top:0;left:0}
.logo{font-family:'Syne',sans-serif;font-size:22px;font-weight:800;background:var(--grad);-webkit-background-clip:text;-webkit-text-fill-color:transparent;text-decoration:none;display:block;margin-bottom:8px}
.rest-badge{background:rgba(255,90,31,.1);border:1px solid rgba(255,90,31,.2);border-radius:12px;padding:10px 14px;margin-bottom:20px;font-size:13px;font-weight:600;color:var(--orange)}
.nav-item{display:flex;align-items:center;gap:10px;padding:12px 14px;border-radius:12px;color:var(--muted);text-decoration:none;font-size:14px;font-weight:500;transition:.2s}
.nav-item:hover,.nav-item.active{background:rgba(255,255,255,.06);color:var(--text)}
.nav-item.active{color:var(--orange)}
.main{margin-left:240px;flex:1;padding:40px}
.page-title{font-family:'Syne',sans-serif;font-size:26px;font-weight:800;margin-bottom:6px}
.page-sub{color:var(--muted);font-size:14px;margin-bottom:28px}
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:32px}
.stat-card{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:20px}
.stat-label{font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px}
.stat-value{font-family:'Syne',sans-serif;font-size:26px;font-weight:800}
.stat-value.orange{background:var(--grad);-webkit-background-clip:text;-webkit-text-fill-color:transparent}
.section-title{font-family:'Syne',sans-serif;font-size:18px;font-weight:700;margin-bottom:14px;display:flex;align-items:center;gap:8px}
.pulse{display:inline-block;width:8px;height:8px;border-radius:50%;background:#ff5a1f;animation:blink 1.5s ease-in-out infinite}
@keyframes blink{0%,100%{opacity:1}50%{opacity:.3}}
.order-card{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:18px 20px;margin-bottom:14px;display:flex;align-items:flex-start;justify-content:space-between;gap:16px}
.order-card:hover{border-color:rgba(255,90,31,.2)}
.order-info .id{font-family:'Syne',sans-serif;font-size:18px;font-weight:700;margin-bottom:4px}
.order-info .meta{font-size:13px;color:var(--muted);line-height:1.6}
.order-info .amount{font-size:17px;font-weight:700;color:var(--orange);margin-top:6px}
.action-btns{display:flex;gap:8px;flex-wrap:wrap}
.btn-accept{padding:10px 18px;background:rgba(74,222,128,.15);color:#4ade80;border:1px solid rgba(74,222,128,.3);border-radius:10px;font-size:13px;font-weight:700;cursor:pointer;text-decoration:none;transition:.2s}
.btn-reject{padding:10px 18px;background:rgba(239,68,68,.1);color:#f87171;border:1px solid rgba(239,68,68,.25);border-radius:10px;font-size:13px;font-weight:700;cursor:pointer;text-decoration:none;transition:.2s}
.btn-view{padding:10px 18px;background:rgba(255,255,255,.06);color:var(--muted);border:1px solid var(--border);border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;text-decoration:none;transition:.2s}
.btn-view:hover{color:var(--text)}
.empty{text-align:center;padding:40px;color:var(--muted);font-size:14px}
</style>
</head><body>
<div class="sidebar">
  <a href="../index.php" class="logo">🍽 Eato</a>
  <div class="rest-badge">🍴 <?= htmlspecialchars($_SESSION['restaurant_name']) ?></div>
  <a href="dashboard.php" class="nav-item active">📊 Dashboard</a>
  <a href="orders.php" class="nav-item">📦 All Orders</a>
  <a href="menu_manage.php" class="nav-item">🍲 Menu</a>
  <a href="reports.php" class="nav-item">📈 Reports</a>
  <a href="profile.php" class="nav-item">⚙️ Profile</a>
  <a href="logout.php" class="nav-item" style="margin-top:auto">🚪 Logout</a>
</div>
<div class="main">
  <div class="page-title">Restaurant Dashboard</div>
  <div class="page-sub">Welcome back! Manage your orders and menu here.</div>
  <div class="stats-grid">
    <div class="stat-card"><div class="stat-label">Total Orders</div><div class="stat-value orange"><?= $total_orders ?></div></div>
    <div class="stat-card"><div class="stat-label">Pending Now</div><div class="stat-value" style="color:#FFB800"><?= $pending_orders ?></div></div>
    <div class="stat-card"><div class="stat-label">Today's Revenue</div><div class="stat-value orange">Rs <?= number_format($today_revenue) ?></div></div>
    <div class="stat-card"><div class="stat-label">Total Revenue</div><div class="stat-value orange">Rs <?= number_format($total_revenue) ?></div></div>
  </div>
  <div class="section-title"><span class="pulse"></span> Incoming Orders (<?= mysqli_num_rows($new_orders) ?>)</div>
  <?php if(mysqli_num_rows($new_orders)>0): while($o=mysqli_fetch_assoc($new_orders)): ?>
  <div class="order-card">
    <div class="order-info">
      <div class="id">Order #<?= $o['id'] ?></div>
      <div class="meta">👤 <?= htmlspecialchars($o['cname']) ?> · 📞 <?= htmlspecialchars($o['phone']) ?><br>📍 <?= htmlspecialchars(substr($o['delivery_address'],0,60)) ?>...<br>🕐 <?= date('d M, g:i A',strtotime($o['created_at'])) ?></div>
      <div class="amount">Rs <?= number_format($o['total_amount']) ?></div>
    </div>
    <div class="action-btns">
      <a href="update_order.php?id=<?= $o['id'] ?>&status=accepted" class="btn-accept" onclick="return confirm('Accept order?')">✓ Accept</a>
      <a href="update_order.php?id=<?= $o['id'] ?>&status=rejected" class="btn-reject" onclick="return confirm('Reject order?')">✕ Reject</a>
      <a href="order_detail.php?id=<?= $o['id'] ?>" class="btn-view">👁 View</a>
    </div>
  </div>
  <?php endwhile; else: ?>
  <div class="empty">🎉 No pending orders right now. <a href="orders.php" style="color:var(--orange)">View all orders →</a></div>
  <?php endif; ?>
</div>
<script>setTimeout(()=>location.reload(),30000)</script>
</body></html>
