<?php
// ============================================
// EATO - Admin Dashboard
// File: admin/dashboard.php
// ============================================
require_once '../includes/db.php';
if(!isset($_SESSION['admin_id'])){header("Location:../login.php");exit;}

// Stats
$customers=$pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$activeRest=$pdo->query("SELECT COUNT(*) FROM restaurants WHERE status='approved'")->fetchColumn();
$pendingRest=$pdo->query("SELECT COUNT(*) FROM restaurants WHERE status='pending'")->fetchColumn();
$totalOrders=$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$todayOrders=$pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at)=CURDATE()")->fetchColumn();
$totalRev=$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status='delivered'")->fetchColumn();

// Top selling items
$topItems=$pdo->query("SELECT mi.name, r.name AS rest_name, COUNT(oi.id) AS total_orders
    FROM order_items oi
    JOIN menu_items mi ON oi.item_id=mi.id
    JOIN restaurants r ON mi.restaurant_id=r.id
    GROUP BY oi.item_id ORDER BY total_orders DESC LIMIT 8")->fetchAll();

// Recent orders
$recentOrders=$pdo->query("SELECT o.*,c.name AS cname,r.name AS rname FROM orders o JOIN customers c ON o.customer_id=c.id JOIN restaurants r ON o.restaurant_id=r.id ORDER BY o.created_at DESC LIMIT 8")->fetchAll();

$sc=['pending'=>'#ffa502','accepted'=>'#2ed573','delivered'=>'#1e90ff','cancelled'=>'#ff4757','rejected'=>'#ff4757'];
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Dashboard – Eato</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root{--primary:#ff4757;--accent:#ffa502;--bg:#0d0d0d;--sidebar:#0a0a0a;--card:rgba(255,255,255,0.04);--border:rgba(255,255,255,0.08);--text:#f0f0f0;--muted:#888;}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);display:flex;min-height:100vh;}
.sidebar{width:240px;min-height:100vh;background:var(--sidebar);border-right:1px solid var(--border);position:fixed;left:0;top:0;bottom:0;padding:24px 0;display:flex;flex-direction:column;}
.sidebar-logo{padding:0 20px 24px;font-family:'Syne',sans-serif;font-size:1.8rem;font-weight:800;background:linear-gradient(135deg,var(--primary),var(--accent));-webkit-background-clip:text;-webkit-text-fill-color:transparent;border-bottom:1px solid var(--border);}
.admin-badge{padding:14px 20px;border-bottom:1px solid var(--border);font-size:0.82rem;color:var(--muted);}
.admin-badge strong{display:block;color:var(--text);font-size:0.9rem;}
nav.snav{flex:1;padding:14px 10px;}
.snav a{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;color:var(--muted);text-decoration:none;font-size:0.88rem;margin-bottom:3px;transition:all 0.2s;}
.snav a:hover,.snav a.active{background:rgba(255,71,87,0.12);color:var(--primary);}
.notif{background:var(--primary);color:white;border-radius:50px;padding:1px 7px;font-size:0.7rem;margin-left:auto;}
.sidebar-bottom{padding:14px 20px;border-top:1px solid var(--border);}
.sidebar-bottom a{color:var(--muted);font-size:0.83rem;text-decoration:none;display:flex;align-items:center;gap:7px;}
.main{margin-left:240px;flex:1;padding:32px 36px;}
h1{font-family:'Syne',sans-serif;font-size:1.8rem;font-weight:800;margin-bottom:6px;}
.sub{color:var(--muted);font-size:0.88rem;margin-bottom:28px;}
.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:28px;}
.stat-card{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:20px;position:relative;overflow:hidden;transition:transform 0.2s,box-shadow 0.2s;}
.stat-card:hover{transform:translateY(-4px);box-shadow:0 20px 50px rgba(0,0,0,0.4);}
.stat-icon{font-size:1.4rem;margin-bottom:10px;}
.stat-num{font-family:'Syne',sans-serif;font-size:2rem;font-weight:800;}
.stat-label{color:var(--muted);font-size:0.8rem;margin-top:4px;}
.stat-stripe{position:absolute;top:0;right:0;width:4px;height:100%;border-radius:0 16px 16px 0;}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;}
.card{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:20px;}
.card h3{font-family:'Syne',sans-serif;font-size:1rem;font-weight:700;margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:8px;}
table{width:100%;border-collapse:collapse;}
th{text-align:left;font-size:0.75rem;color:var(--muted);text-transform:uppercase;padding:8px 10px;border-bottom:1px solid var(--border);}
td{padding:10px;border-bottom:1px solid rgba(255,255,255,0.03);font-size:0.83rem;vertical-align:middle;}
.badge{display:inline-flex;align-items:center;padding:3px 10px;border-radius:50px;font-size:0.75rem;font-weight:500;}
.rank{font-family:'Syne',sans-serif;font-weight:800;color:var(--accent);}
a.view-all{display:block;text-align:right;margin-top:12px;color:var(--primary);font-size:0.82rem;text-decoration:none;}
</style>
</head><body>
<aside class="sidebar">
  <div class="sidebar-logo">eato</div>
  <div class="admin-badge"><strong><?=htmlspecialchars($_SESSION['admin_name']??'Admin')?></strong>Super Admin</div>
  <nav class="snav">
    <a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a>
    <a href="customers.php"><i class="fas fa-users"></i> Customers</a>
    <a href="restaurants.php"><i class="fas fa-store"></i> Restaurants <?php if($pendingRest>0):?><span class="notif"><?=$pendingRest?></span><?php endif;?></a>
    <a href="orders.php"><i class="fas fa-box"></i> All Orders</a>
  </nav>
  <div class="sidebar-bottom"><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></div>
</aside>
<main class="main">
  <h1>Admin Dashboard</h1>
  <p class="sub">Platform overview and management</p>

  <?php if($pendingRest>0): ?>
    <div style="background:rgba(255,165,2,0.1);border:1px solid rgba(255,165,2,0.3);color:var(--accent);padding:12px 18px;border-radius:10px;margin-bottom:22px;display:flex;align-items:center;gap:10px;font-size:0.88rem;">
      <i class="fas fa-bell"></i> <strong><?=$pendingRest?> restaurant(s)</strong> waiting for approval. <a href="restaurants.php" style="color:var(--accent);font-weight:600">Review now →</a>
    </div>
  <?php endif; ?>

  <!-- STATS -->
  <div class="stats">
    <div class="stat-card">
      <div class="stat-stripe" style="background:var(--primary)"></div>
      <div class="stat-icon">👥</div>
      <div class="stat-num"><?=$customers?></div>
      <div class="stat-label">Total Customers</div>
    </div>
    <div class="stat-card">
      <div class="stat-stripe" style="background:#2ed573"></div>
      <div class="stat-icon">🏪</div>
      <div class="stat-num"><?=$activeRest?></div>
      <div class="stat-label">Active Restaurants</div>
    </div>
    <div class="stat-card">
      <div class="stat-stripe" style="background:var(--accent)"></div>
      <div class="stat-icon">📦</div>
      <div class="stat-num"><?=$totalOrders?></div>
      <div class="stat-label">Total Orders</div>
    </div>
    <div class="stat-card">
      <div class="stat-stripe" style="background:#1e90ff"></div>
      <div class="stat-icon">🔔</div>
      <div class="stat-num" style="color:var(--accent)"><?=$todayOrders?></div>
      <div class="stat-label">Today's Orders</div>
    </div>
    <div class="stat-card">
      <div class="stat-stripe" style="background:#a29bfe"></div>
      <div class="stat-icon">💰</div>
      <div class="stat-num">Rs.<?=number_format($totalRev)?></div>
      <div class="stat-label">Total Revenue</div>
    </div>
    <div class="stat-card">
      <div class="stat-stripe" style="background:var(--primary)"></div>
      <div class="stat-icon">⏳</div>
      <div class="stat-num" style="color:var(--primary)"><?=$pendingRest?></div>
      <div class="stat-label">Pending Approvals</div>
    </div>
  </div>

  <div class="grid2">
    <!-- TOP ITEMS -->
    <div class="card">
      <h3><i class="fas fa-fire" style="color:var(--primary)"></i> Top Selling Items</h3>
      <?php if(empty($topItems)): ?>
        <p style="color:var(--muted);font-size:0.85rem;padding:10px">No sales data yet.</p>
      <?php else: ?>
        <table>
          <thead><tr><th>#</th><th>Item</th><th>Restaurant</th><th>Orders</th></tr></thead>
          <tbody>
            <?php foreach($topItems as $i=>$ti): ?>
              <tr>
                <td><span class="rank"><?=$i+1?></span></td>
                <td><?=htmlspecialchars($ti['name'])?></td>
                <td style="color:var(--muted)"><?=htmlspecialchars($ti['rest_name'])?></td>
                <td style="color:var(--primary);font-weight:600"><?=$ti['total_orders']?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

    <!-- RECENT ORDERS -->
    <div class="card">
      <h3><i class="fas fa-clock" style="color:var(--accent)"></i> Recent Orders</h3>
      <table>
        <thead><tr><th>#</th><th>Customer</th><th>Restaurant</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach($recentOrders as $o): ?>
            <tr>
              <td>#<?=$o['id']?></td>
              <td><?=htmlspecialchars($o['cname'])?></td>
              <td style="color:var(--muted)"><?=htmlspecialchars($o['rname'])?></td>
              <td><span class="badge" style="background:<?=$sc[$o['status']]?>20;color:<?=$sc[$o['status']]?>"><?=ucfirst($o['status'])?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <a href="orders.php" class="view-all">View all orders →</a>
    </div>
  </div>
</main>
</body></html>
