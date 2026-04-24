<?php
session_start();
if(!isset($_SESSION['restaurant_id'])){ header("Location: login.php"); exit; }
include '../includes/db.php';
$rid=intval($_SESSION['restaurant_id']);
$filter=$_GET['status']??'all';
$sql="SELECT o.*,c.name AS cname,c.phone FROM orders o JOIN customers c ON o.customer_id=c.id WHERE o.restaurant_id=$rid";
if($filter!='all') $sql.=" AND o.status='".mysqli_real_escape_string($conn,$filter)."'";
$sql.=" ORDER BY o.created_at DESC";
$orders=mysqli_query($conn,$sql);
$sc=['pending'=>'#FFB800','accepted'=>'#60a5fa','delivered'=>'#4ade80','cancelled'=>'#f87171','rejected'=>'#f87171'];
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>All Orders — Eato</title>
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
.page-title{font-family:'Syne',sans-serif;font-size:24px;font-weight:800;margin-bottom:20px}
.filters{display:flex;gap:8px;margin-bottom:24px;flex-wrap:wrap}
.filter-btn{padding:8px 18px;border-radius:50px;font-size:13px;font-weight:600;text-decoration:none;border:1px solid var(--border);color:var(--muted);transition:.2s}
.filter-btn:hover,.filter-btn.active{background:rgba(255,90,31,.12);color:var(--orange);border-color:rgba(255,90,31,.3)}
.table-wrap{background:var(--card);border:1px solid var(--border);border-radius:16px;overflow:hidden}
table{width:100%;border-collapse:collapse}
th{padding:13px 18px;text-align:left;font-size:11px;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);font-weight:600;background:rgba(255,255,255,.02)}
td{padding:13px 18px;font-size:14px;border-top:1px solid var(--border)}
.badge{padding:4px 12px;border-radius:50px;font-size:12px;font-weight:600;display:inline-block}
.btn-sm{padding:6px 12px;border-radius:8px;font-size:12px;font-weight:600;text-decoration:none;display:inline-block;border:none;cursor:pointer;font-family:'DM Sans',sans-serif;transition:.2s}
.btn-delivered{background:rgba(74,222,128,.12);color:#4ade80;border:1px solid rgba(74,222,128,.2)}
.btn-view{background:rgba(255,255,255,.06);color:var(--muted)}
.btn-view:hover{color:var(--text)}
</style>
</head><body>
<div class="sidebar">
  <a href="../index.php" class="logo">🍽 Eato</a>
  <div class="rest-badge">🍴 <?= htmlspecialchars($_SESSION['restaurant_name']) ?></div>
  <a href="dashboard.php" class="nav-item">📊 Dashboard</a>
  <a href="orders.php" class="nav-item active">📦 All Orders</a>
  <a href="menu_manage.php" class="nav-item">🍲 Menu</a>
  <a href="reports.php" class="nav-item">📈 Reports</a>
  <a href="profile.php" class="nav-item">⚙️ Profile</a>
  <a href="logout.php" class="nav-item" style="margin-top:auto">🚪 Logout</a>
</div>
<div class="main">
  <div class="page-title">📦 All Orders</div>
  <div class="filters">
    <?php foreach(['all'=>'All','pending'=>'Pending','accepted'=>'Accepted','delivered'=>'Delivered','cancelled'=>'Cancelled','rejected'=>'Rejected'] as $k=>$v): ?>
    <a href="orders.php?status=<?= $k ?>" class="filter-btn <?= ($filter==$k)?'active':'' ?>"><?= $v ?></a>
    <?php endforeach; ?>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#ID</th><th>Customer</th><th>Amount</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
      <tbody>
        <?php if(mysqli_num_rows($orders)>0): while($o=mysqli_fetch_assoc($orders)): ?>
        <tr>
          <td style="font-weight:600">#<?= $o['id'] ?></td>
          <td><?= htmlspecialchars($o['cname']) ?><div style="font-size:12px;color:var(--muted)"><?= htmlspecialchars($o['phone']) ?></div></td>
          <td style="font-family:'Syne',sans-serif;font-weight:700;color:var(--orange)">Rs <?= number_format($o['total_amount']) ?></td>
          <td><span class="badge" style="background:<?= $sc[$o['status']] ?>22;color:<?= $sc[$o['status']] ?>"><?= ucfirst($o['status']) ?></span></td>
          <td style="color:var(--muted)"><?= date('d M, g:i A',strtotime($o['created_at'])) ?></td>
          <td>
            <?php if($o['status']=='accepted'): ?>
              <a href="update_order.php?id=<?= $o['id'] ?>&status=delivered&from=orders.php" class="btn-sm btn-delivered" onclick="return confirm('Mark as delivered?')">✓ Delivered</a>
            <?php else: ?>
              <a href="order_detail.php?id=<?= $o['id'] ?>" class="btn-sm btn-view">View</a>
            <?php endif; ?>
          </td>
        </tr>
        <?php endwhile; else: ?>
        <tr><td colspan="6" style="text-align:center;padding:40px;color:var(--muted)">No orders found</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
</body></html>
