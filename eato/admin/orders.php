<?php
// ============================================
// EATO - Admin: All Orders View
// File: admin/orders.php
// ============================================
require_once '../includes/db.php';
if(!isset($_SESSION['admin_id'])){header("Location:../login.php");exit;}

$filter=$_GET['filter']??'all';
$sql="SELECT o.*,c.name AS cname,r.name AS rname FROM orders o JOIN customers c ON o.customer_id=c.id JOIN restaurants r ON o.restaurant_id=r.id";
if($filter!=='all') $sql.=" WHERE o.status='$filter'";
$sql.=" ORDER BY o.created_at DESC LIMIT 100";
$orders=$pdo->query($sql)->fetchAll();
$sc=['pending'=>'#ffa502','accepted'=>'#2ed573','delivered'=>'#1e90ff','cancelled'=>'#ff4757','rejected'=>'#ff4757'];
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>All Orders – Admin Eato</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root{--primary:#ff4757;--accent:#ffa502;--bg:#0d0d0d;--card:rgba(255,255,255,0.04);--border:rgba(255,255,255,0.08);--text:#f0f0f0;--muted:#888;}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);display:flex;min-height:100vh;}
.sidebar{width:240px;min-height:100vh;background:#0a0a0a;border-right:1px solid var(--border);position:fixed;left:0;top:0;bottom:0;padding:24px 0;display:flex;flex-direction:column;}
.sidebar-logo{padding:0 20px 24px;font-family:'Syne',sans-serif;font-size:1.8rem;font-weight:800;background:linear-gradient(135deg,var(--primary),var(--accent));-webkit-background-clip:text;-webkit-text-fill-color:transparent;border-bottom:1px solid var(--border);}
nav.snav{flex:1;padding:14px 10px;}
.snav a{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;color:var(--muted);text-decoration:none;font-size:0.88rem;margin-bottom:3px;transition:all 0.2s;}
.snav a:hover,.snav a.active{background:rgba(255,71,87,0.12);color:var(--primary);}
.sidebar-bottom{padding:14px 20px;border-top:1px solid var(--border);}
.sidebar-bottom a{color:var(--muted);font-size:0.83rem;text-decoration:none;display:flex;align-items:center;gap:7px;}
.main{margin-left:240px;flex:1;padding:32px 36px;}
h1{font-family:'Syne',sans-serif;font-size:1.8rem;font-weight:800;margin-bottom:22px;}
.filters{display:flex;gap:6px;margin-bottom:20px;flex-wrap:wrap;}
.filter-btn{padding:7px 16px;border-radius:50px;text-decoration:none;font-size:0.83rem;border:1px solid var(--border);color:var(--muted);transition:all 0.2s;}
.filter-btn:hover,.filter-btn.active{background:var(--primary);color:white;border-color:var(--primary);}
.card{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:20px;}
table{width:100%;border-collapse:collapse;}
th{text-align:left;font-size:0.74rem;color:var(--muted);text-transform:uppercase;padding:9px 12px;border-bottom:1px solid var(--border);}
td{padding:12px;border-bottom:1px solid rgba(255,255,255,0.03);font-size:0.84rem;vertical-align:middle;}
tr:hover td{background:rgba(255,255,255,0.02);}
.badge{display:inline-block;padding:3px 11px;border-radius:50px;font-size:0.76rem;font-weight:500;}
</style>
</head><body>
<aside class="sidebar">
  <div class="sidebar-logo">eato</div>
  <nav class="snav">
    <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
    <a href="customers.php"><i class="fas fa-users"></i> Customers</a>
    <a href="restaurants.php"><i class="fas fa-store"></i> Restaurants</a>
    <a href="orders.php" class="active"><i class="fas fa-box"></i> All Orders</a>
  </nav>
  <div class="sidebar-bottom"><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></div>
</aside>
<main class="main">
  <h1>All Orders 📦 <span style="font-size:1rem;color:var(--muted);font-family:'DM Sans'">(<?=count($orders)?>)</span></h1>
  <div class="filters">
    <a href="orders.php" class="filter-btn <?=$filter==='all'?'active':''?>">All</a>
    <a href="orders.php?filter=pending" class="filter-btn <?=$filter==='pending'?'active':''?>">⏳ Pending</a>
    <a href="orders.php?filter=accepted" class="filter-btn <?=$filter==='accepted'?'active':''?>">✅ Accepted</a>
    <a href="orders.php?filter=delivered" class="filter-btn <?=$filter==='delivered'?'active':''?>">🚀 Delivered</a>
    <a href="orders.php?filter=cancelled" class="filter-btn <?=$filter==='cancelled'?'active':''?>">❌ Cancelled</a>
  </div>
  <div class="card">
    <?php if(empty($orders)): ?>
      <p style="text-align:center;color:var(--muted);padding:30px">No orders found.</p>
    <?php else: ?>
      <table>
        <thead><tr><th>#ID</th><th>Customer</th><th>Restaurant</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
        <tbody>
          <?php foreach($orders as $o): ?>
            <tr>
              <td>#<?=$o['id']?></td>
              <td><?=htmlspecialchars($o['cname'])?></td>
              <td style="color:var(--muted)"><?=htmlspecialchars($o['rname'])?></td>
              <td style="color:var(--primary);font-weight:600">Rs.<?=number_format($o['total_amount'])?></td>
              <td><span class="badge" style="background:<?=$sc[$o['status']]?>20;color:<?=$sc[$o['status']]?>"><?=ucfirst($o['status'])?></span></td>
              <td style="color:var(--muted)"><?=date('d M Y, h:i A',strtotime($o['created_at']))?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</main>
</body></html>
