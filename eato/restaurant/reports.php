<?php
// ============================================
// EATO - Restaurant Sales Reports
// File: restaurant/reports.php
// ============================================
require_once '../includes/db.php';
if(!isset($_SESSION['restaurant_id'])){header("Location:../login.php");exit;}
$rid = $_SESSION['restaurant_id'];

$period = $_GET['period'] ?? 'today';

// Revenue queries based on period
$dateFilter = match($period) {
    'today'   => "DATE(created_at) = CURDATE()",
    'week'    => "YEARWEEK(created_at) = YEARWEEK(NOW())",
    'month'   => "MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())",
    'all'     => "1=1",
    default   => "DATE(created_at) = CURDATE()"
};

$revenue   = $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE restaurant_id=$rid AND status='delivered' AND $dateFilter")->fetchColumn();
$orderCount= $pdo->query("SELECT COUNT(*) FROM orders WHERE restaurant_id=$rid AND $dateFilter")->fetchColumn();
$delivered = $pdo->query("SELECT COUNT(*) FROM orders WHERE restaurant_id=$rid AND status='delivered' AND $dateFilter")->fetchColumn();
$cancelled = $pdo->query("SELECT COUNT(*) FROM orders WHERE restaurant_id=$rid AND status IN('cancelled','rejected') AND $dateFilter")->fetchColumn();

// Top items in period
$topItems = $pdo->query("SELECT oi.item_name, SUM(oi.quantity) AS total_qty, SUM(oi.quantity*oi.price) AS total_revenue
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    WHERE o.restaurant_id=$rid AND o.status='delivered' AND $dateFilter
    GROUP BY oi.item_name ORDER BY total_qty DESC LIMIT 10")->fetchAll();

// Orders in period
$orders = $pdo->query("SELECT o.*,c.name AS cname FROM orders o JOIN customers c ON o.customer_id=c.id WHERE o.restaurant_id=$rid AND $dateFilter ORDER BY o.created_at DESC LIMIT 20")->fetchAll();

// Daily revenue for chart (last 7 days)
$chartData = $pdo->query("SELECT DATE(created_at) as day, COALESCE(SUM(total_amount),0) as rev
    FROM orders WHERE restaurant_id=$rid AND status='delivered'
    AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at) ORDER BY day ASC")->fetchAll();

$chartLabels = json_encode(array_column($chartData, 'day'));
$chartValues = json_encode(array_column($chartData, 'rev'));

$sc=['pending'=>'#ffa502','accepted'=>'#2ed573','delivered'=>'#1e90ff','cancelled'=>'#ff4757','rejected'=>'#ff4757'];
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Sales Reports – Eato</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
:root{--primary:#ff4757;--accent:#ffa502;--bg:#0d0d0d;--sidebar:#111;--card:rgba(255,255,255,0.04);--border:rgba(255,255,255,0.08);--text:#f0f0f0;--muted:#888;}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);display:flex;min-height:100vh;}
.sidebar{width:240px;min-height:100vh;background:var(--sidebar);border-right:1px solid var(--border);position:fixed;left:0;top:0;bottom:0;padding:24px 0;display:flex;flex-direction:column;}
.sidebar-logo{padding:0 20px 24px;font-family:'Syne',sans-serif;font-size:1.8rem;font-weight:800;background:linear-gradient(135deg,var(--primary),var(--accent));-webkit-background-clip:text;-webkit-text-fill-color:transparent;border-bottom:1px solid var(--border);}
nav.snav{flex:1;padding:14px 10px;}
.snav a{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;color:var(--muted);text-decoration:none;font-size:0.88rem;margin-bottom:3px;transition:all 0.2s;}
.snav a:hover,.snav a.active{background:rgba(255,71,87,0.12);color:var(--primary);}
.sidebar-bottom{padding:14px 20px;border-top:1px solid var(--border);}
.sidebar-bottom a{color:var(--muted);font-size:0.83rem;text-decoration:none;display:flex;align-items:center;gap:7px;}
.main{margin-left:240px;flex:1;padding:32px 36px;}
h1{font-family:'Syne',sans-serif;font-size:1.8rem;font-weight:800;margin-bottom:22px;}
.period-tabs{display:flex;gap:6px;margin-bottom:24px;flex-wrap:wrap;}
.ptab{padding:8px 20px;border-radius:50px;text-decoration:none;font-size:0.85rem;border:1px solid var(--border);color:var(--muted);transition:all 0.2s;}
.ptab:hover,.ptab.active{background:var(--primary);color:white;border-color:var(--primary);}
.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:24px;}
.stat-card{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:20px;transition:transform 0.2s;}
.stat-card:hover{transform:translateY(-4px);}
.stat-icon{font-size:1.4rem;margin-bottom:10px;}
.stat-num{font-family:'Syne',sans-serif;font-size:1.9rem;font-weight:800;}
.stat-label{color:var(--muted);font-size:0.8rem;margin-top:4px;}
.grid2{display:grid;grid-template-columns:1.5fr 1fr;gap:20px;margin-bottom:20px;}
.card{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:20px;}
.card h3{font-family:'Syne',sans-serif;font-size:1rem;font-weight:700;margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid var(--border);}
table{width:100%;border-collapse:collapse;}
th{text-align:left;font-size:0.74rem;color:var(--muted);text-transform:uppercase;padding:8px 10px;border-bottom:1px solid var(--border);}
td{padding:10px;border-bottom:1px solid rgba(255,255,255,0.03);font-size:0.84rem;vertical-align:middle;}
.badge{display:inline-block;padding:3px 10px;border-radius:50px;font-size:0.75rem;font-weight:500;}
.chart-wrap{position:relative;height:220px;}
.top-rank{font-family:'Syne',sans-serif;font-weight:800;font-size:1.1rem;color:var(--accent);}
</style>
</head><body>
<aside class="sidebar">
  <div class="sidebar-logo">eato</div>
  <nav class="snav">
    <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
    <a href="menu_manage.php"><i class="fas fa-utensils"></i> Menu Management</a>
    <a href="orders.php"><i class="fas fa-box"></i> All Orders</a>
    <a href="reports.php" class="active"><i class="fas fa-chart-bar"></i> Sales Reports</a>
    <a href="profile.php"><i class="fas fa-store"></i> Profile</a>
  </nav>
  <div class="sidebar-bottom"><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></div>
</aside>
<main class="main">
  <h1>Sales Reports 📊</h1>

  <!-- Period Tabs -->
  <div class="period-tabs">
    <a href="reports.php?period=today"  class="ptab <?=$period==='today'?'active':''?>"><i class="fas fa-sun"></i> Today</a>
    <a href="reports.php?period=week"   class="ptab <?=$period==='week'?'active':''?>"><i class="fas fa-calendar-week"></i> This Week</a>
    <a href="reports.php?period=month"  class="ptab <?=$period==='month'?'active':''?>"><i class="fas fa-calendar-alt"></i> This Month</a>
    <a href="reports.php?period=all"    class="ptab <?=$period==='all'?'active':''?>"><i class="fas fa-infinity"></i> All Time</a>
  </div>

  <!-- Stats -->
  <div class="stats">
    <div class="stat-card">
      <div class="stat-icon">💰</div>
      <div class="stat-num" style="color:var(--primary)">Rs.<?=number_format($revenue)?></div>
      <div class="stat-label">Total Revenue</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">📦</div>
      <div class="stat-num"><?=$orderCount?></div>
      <div class="stat-label">Total Orders</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">✅</div>
      <div class="stat-num" style="color:#2ed573"><?=$delivered?></div>
      <div class="stat-label">Delivered</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">❌</div>
      <div class="stat-num" style="color:var(--primary)"><?=$cancelled?></div>
      <div class="stat-label">Cancelled/Rejected</div>
    </div>
  </div>

  <div class="grid2">
    <!-- CHART -->
    <div class="card">
      <h3><i class="fas fa-chart-line" style="color:var(--primary)"></i> Revenue – Last 7 Days</h3>
      <div class="chart-wrap">
        <canvas id="revenueChart"></canvas>
      </div>
    </div>

    <!-- TOP ITEMS -->
    <div class="card">
      <h3><i class="fas fa-fire" style="color:var(--accent)"></i> Top Selling Items</h3>
      <?php if(empty($topItems)): ?>
        <p style="color:var(--muted);font-size:0.85rem;padding:10px 0">No sales data for this period.</p>
      <?php else: ?>
        <table>
          <thead><tr><th>#</th><th>Item</th><th>Qty</th><th>Revenue</th></tr></thead>
          <tbody>
            <?php foreach($topItems as $i=>$ti): ?>
              <tr>
                <td><span class="top-rank"><?=$i+1?></span></td>
                <td><?=htmlspecialchars($ti['item_name'])?></td>
                <td style="color:var(--accent);font-weight:600"><?=$ti['total_qty']?></td>
                <td style="color:var(--primary);font-weight:600">Rs.<?=number_format($ti['total_revenue'])?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>

  <!-- RECENT ORDERS TABLE -->
  <div class="card">
    <h3><i class="fas fa-list" style="color:var(--muted)"></i> Orders in this Period</h3>
    <?php if(empty($orders)): ?>
      <p style="text-align:center;color:var(--muted);padding:20px">No orders in this period.</p>
    <?php else: ?>
      <table>
        <thead><tr><th>#ID</th><th>Customer</th><th>Amount</th><th>Status</th><th>Date & Time</th></tr></thead>
        <tbody>
          <?php foreach($orders as $o): ?>
            <tr>
              <td>#<?=$o['id']?></td>
              <td><?=htmlspecialchars($o['cname'])?></td>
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

<script>
const labels = <?= $chartLabels ?: '[]' ?>;
const values = <?= $chartValues ?: '[]' ?>;

const ctx = document.getElementById('revenueChart').getContext('2d');
new Chart(ctx, {
  type: 'line',
  data: {
    labels: labels.length ? labels : ['No data'],
    datasets: [{
      label: 'Revenue (Rs.)',
      data: values.length ? values : [0],
      borderColor: '#ff4757',
      backgroundColor: 'rgba(255,71,87,0.08)',
      borderWidth: 2.5,
      pointBackgroundColor: '#ff4757',
      pointRadius: 5,
      tension: 0.4,
      fill: true
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      x: { ticks: { color: '#888', font:{size:11} }, grid: { color: 'rgba(255,255,255,0.04)' } },
      y: { ticks: { color: '#888', font:{size:11}, callback: v => 'Rs.'+v }, grid: { color: 'rgba(255,255,255,0.06)' } }
    }
  }
});
</script>
</body></html>
