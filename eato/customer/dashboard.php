<?php
session_start();
if(!isset($_SESSION['customer_id'])){ header("Location: ../login.php"); exit; }
include '../includes/db.php';
$cid = $_SESSION['customer_id'];

// Fetch orders
$orders = mysqli_query($conn,"SELECT o.*,r.name AS rname FROM orders o JOIN restaurants r ON o.restaurant_id=r.id WHERE o.customer_id=$cid ORDER BY o.created_at DESC LIMIT 10");
// Stats
$total_orders  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) AS c FROM orders WHERE customer_id=$cid"))['c'];
$pending_count = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) AS c FROM orders WHERE customer_id=$cid AND status='pending'"))['c'];
$delivered_c   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) AS c FROM orders WHERE customer_id=$cid AND status='delivered'"))['c'];
$total_spent   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COALESCE(SUM(total_amount),0) AS s FROM orders WHERE customer_id=$cid AND status='delivered'"))['s'];
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>My Dashboard — Eato</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--orange:#FF5A1F;--dark:#0D0D0D;--card:#161616;--card2:#1e1e1e;--text:#F5F0EB;--muted:#888;--border:rgba(255,255,255,.07);--grad:linear-gradient(135deg,#FF5A1F,#FF8C42)}
*{margin:0;padding:0;box-sizing:border-box}
body{background:var(--dark);color:var(--text);font-family:'DM Sans',sans-serif;display:flex;min-height:100vh}
/* SIDEBAR */
.sidebar{width:240px;min-height:100vh;background:var(--card);border-right:1px solid var(--border);padding:28px 20px;display:flex;flex-direction:column;gap:4px;position:fixed;top:0;left:0}
.logo{font-family:'Syne',sans-serif;font-size:22px;font-weight:800;background:var(--grad);-webkit-background-clip:text;-webkit-text-fill-color:transparent;text-decoration:none;display:block;margin-bottom:28px}
.user-info{background:rgba(255,90,31,.08);border:1px solid rgba(255,90,31,.15);border-radius:14px;padding:14px;margin-bottom:20px}
.user-avatar{width:40px;height:40px;border-radius:50%;background:var(--grad);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:16px;margin-bottom:8px}
.user-name{font-size:14px;font-weight:600}
.user-role{font-size:12px;color:var(--muted)}
.nav-item{display:flex;align-items:center;gap:10px;padding:12px 14px;border-radius:12px;color:var(--muted);text-decoration:none;font-size:14px;font-weight:500;transition:.2s}
.nav-item:hover,.nav-item.active{background:rgba(255,255,255,.06);color:var(--text)}
.nav-item.active{color:var(--orange)}
.nav-icon{font-size:18px;width:22px;text-align:center}
.sidebar-footer{margin-top:auto}
/* MAIN */
.main{margin-left:240px;flex:1;padding:40px}
.page-title{font-family:'Syne',sans-serif;font-size:28px;font-weight:800;margin-bottom:6px}
.page-sub{color:var(--muted);font-size:15px;margin-bottom:32px}
/* STATS */
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:32px}
.stat-card{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:20px 22px}
.stat-card:hover{border-color:rgba(255,90,31,.2)}
.stat-label{font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:10px}
.stat-value{font-family:'Syne',sans-serif;font-size:28px;font-weight:800}
.stat-value.orange{background:var(--grad);-webkit-background-clip:text;-webkit-text-fill-color:transparent}
/* TABLE */
.section-title{font-family:'Syne',sans-serif;font-size:20px;font-weight:700;margin-bottom:16px;display:flex;align-items:center;justify-content:space-between}
.table-wrap{background:var(--card);border:1px solid var(--border);border-radius:16px;overflow:hidden}
table{width:100%;border-collapse:collapse}
thead{background:rgba(255,255,255,.03)}
th{padding:14px 20px;text-align:left;font-size:12px;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);font-weight:600}
td{padding:14px 20px;font-size:14px;border-top:1px solid var(--border)}
tr:hover td{background:rgba(255,255,255,.02)}
.badge{padding:4px 12px;border-radius:50px;font-size:12px;font-weight:600;display:inline-block}
.badge-pending{background:rgba(255,180,0,.15);color:#FFB800}
.badge-accepted{background:rgba(59,130,246,.15);color:#60a5fa}
.badge-delivered{background:rgba(34,197,94,.15);color:#4ade80}
.badge-cancelled,.badge-rejected{background:rgba(239,68,68,.15);color:#f87171}
.btn-sm{padding:6px 14px;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;border:none;font-family:'DM Sans',sans-serif;text-decoration:none;display:inline-block;transition:.2s}
.btn-orange{background:var(--grad);color:#fff}
.btn-red{background:rgba(239,68,68,.15);color:#f87171;border:1px solid rgba(239,68,68,.3)}
.btn-red:hover{background:rgba(239,68,68,.25)}
.empty-row{text-align:center;padding:40px;color:var(--muted)}
a.order-link{color:var(--orange);text-decoration:none;font-weight:600}
</style>
</head><body>
<div class="sidebar">
  <a href="../index.php" class="logo">🍽 Eato</a>
  <div class="user-info">
    <div class="user-avatar"><?= strtoupper(substr($_SESSION['customer_name'],0,1)) ?></div>
    <div class="user-name"><?= htmlspecialchars($_SESSION['customer_name']) ?></div>
    <div class="user-role">Customer</div>
  </div>
  <a href="dashboard.php" class="nav-item active"><span class="nav-icon">📦</span> My Orders</a>
  <a href="../index.php" class="nav-item"><span class="nav-icon">🍽</span> Browse Food</a>
  <a href="profile.php" class="nav-item"><span class="nav-icon">👤</span> My Profile</a>
  <a href="cart.php" class="nav-item"><span class="nav-icon">🛒</span> Cart</a>
  <div class="sidebar-footer">
    <a href="logout.php" class="nav-item"><span class="nav-icon">🚪</span> Logout</a>
  </div>
</div>
<div class="main">
  <div class="page-title">My Dashboard</div>
  <div class="page-sub">Welcome back, <?= htmlspecialchars($_SESSION['customer_name']) ?>! 👋</div>
  <div class="stats-grid">
    <div class="stat-card"><div class="stat-label">Total Orders</div><div class="stat-value orange"><?= $total_orders ?></div></div>
    <div class="stat-card"><div class="stat-label">Pending</div><div class="stat-value" style="color:#FFB800"><?= $pending_count ?></div></div>
    <div class="stat-card"><div class="stat-label">Delivered</div><div class="stat-value" style="color:#4ade80"><?= $delivered_c ?></div></div>
    <div class="stat-card"><div class="stat-label">Total Spent</div><div class="stat-value orange">Rs <?= number_format($total_spent) ?></div></div>
  </div>
  <div class="section-title">
    Recent Orders
    <a href="../index.php" class="btn-sm btn-orange">+ New Order</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#ID</th><th>Restaurant</th><th>Amount</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
      <tbody>
        <?php if(mysqli_num_rows($orders)>0): while($o=mysqli_fetch_assoc($orders)): ?>
        <tr>
          <td><a href="order_detail.php?id=<?= $o['id'] ?>" class="order-link">#<?= $o['id'] ?></a></td>
          <td><?= htmlspecialchars($o['rname']) ?></td>
          <td>Rs <?= number_format($o['total_amount']) ?></td>
          <td><span class="badge badge-<?= $o['status'] ?>"><?= ucfirst($o['status']) ?></span></td>
          <td><?= date('d M Y',strtotime($o['created_at'])) ?></td>
          <td>
            <?php if($o['status']=='pending'): ?>
              <a href="cancel_order.php?id=<?= $o['id'] ?>" class="btn-sm btn-red" onclick="return confirm('Cancel this order?')">Cancel</a>
            <?php elseif($o['status']=='delivered'): ?>
              <a href="review.php?order_id=<?= $o['id'] ?>" class="btn-sm btn-orange">Rate</a>
            <?php else: ?>
              <span style="color:var(--muted);font-size:13px">—</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endwhile; else: ?>
        <tr><td colspan="6" class="empty-row">No orders yet. <a href="../index.php" style="color:var(--orange)">Order now!</a></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
</body></html>
