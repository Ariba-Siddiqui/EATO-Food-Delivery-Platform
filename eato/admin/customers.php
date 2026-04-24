<?php
// ============================================
// EATO - Admin: Manage Customers
// File: admin/customers.php
// ============================================
require_once '../includes/db.php';
if(!isset($_SESSION['admin_id'])){header("Location:../login.php");exit;}

// Toggle status
if(isset($_GET['toggle'])&&isset($_GET['id'])){
    $id=intval($_GET['id']); $s=$_GET['toggle']==='active'?'active':'inactive';
    $pdo->prepare("UPDATE customers SET status=? WHERE id=?")->execute([$s,$id]);
    header("Location:customers.php");exit;
}

$search=$_GET['s']??'';
$sql="SELECT c.*,(SELECT COUNT(*) FROM orders WHERE customer_id=c.id) AS order_count FROM customers c";
if($search) $sql.=" WHERE c.name LIKE '%".addslashes($search)."%' OR c.email LIKE '%".addslashes($search)."%'";
$sql.=" ORDER BY c.created_at DESC";
$customers=$pdo->query($sql)->fetchAll();
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Customers – Admin Eato</title>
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
.search-bar{display:flex;gap:10px;margin-bottom:20px;}
.search-bar input{flex:1;background:rgba(255,255,255,0.06);border:1px solid var(--border);border-radius:10px;padding:10px 16px;color:var(--text);font-size:0.9rem;outline:none;}
.search-bar button{background:var(--primary);color:white;border:none;border-radius:10px;padding:10px 20px;cursor:pointer;font-size:0.9rem;}
.card{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:20px;}
table{width:100%;border-collapse:collapse;}
th{text-align:left;font-size:0.75rem;color:var(--muted);text-transform:uppercase;padding:9px 12px;border-bottom:1px solid var(--border);}
td{padding:12px;border-bottom:1px solid rgba(255,255,255,0.03);font-size:0.85rem;vertical-align:middle;}
tr:hover td{background:rgba(255,255,255,0.02);}
.badge{display:inline-block;padding:3px 11px;border-radius:50px;font-size:0.76rem;font-weight:500;}
.act{background:rgba(46,213,115,0.12);color:#2ed573;}
.inact{background:rgba(136,136,136,0.1);color:#888;}
.avatar{width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--accent));display:inline-flex;align-items:center;justify-content:center;font-weight:700;font-size:0.8rem;margin-right:8px;vertical-align:middle;}
.btn-toggle{background:transparent;border:1px solid var(--border);border-radius:6px;padding:5px 12px;font-size:0.78rem;cursor:pointer;transition:all 0.2s;color:var(--muted);}
.btn-toggle:hover{border-color:var(--primary);color:var(--primary);}
</style>
</head><body>
<aside class="sidebar">
  <div class="sidebar-logo">eato</div>
  <nav class="snav">
    <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
    <a href="customers.php" class="active"><i class="fas fa-users"></i> Customers</a>
    <a href="restaurants.php"><i class="fas fa-store"></i> Restaurants</a>
    <a href="orders.php"><i class="fas fa-box"></i> All Orders</a>
  </nav>
  <div class="sidebar-bottom"><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></div>
</aside>
<main class="main">
  <h1>Manage Customers 👥 <span style="font-size:1rem;color:var(--muted);font-family:'DM Sans'">(<?=count($customers)?>)</span></h1>
  <form method="GET" class="search-bar">
    <input type="text" name="s" placeholder="Search by name or email..." value="<?=htmlspecialchars($search)?>">
    <button type="submit"><i class="fas fa-search"></i></button>
  </form>
  <div class="card">
    <table>
      <thead><tr><th>Customer</th><th>Email</th><th>Phone</th><th>City</th><th>Orders</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach($customers as $c): ?>
          <tr>
            <td><span class="avatar"><?=strtoupper(substr($c['name'],0,1))?></span><?=htmlspecialchars($c['name'])?></td>
            <td style="color:var(--muted)"><?=htmlspecialchars($c['email'])?></td>
            <td style="color:var(--muted)"><?=htmlspecialchars($c['phone'])?></td>
            <td style="color:var(--muted)"><?=htmlspecialchars($c['city']??'—')?></td>
            <td style="text-align:center;font-weight:600;color:var(--primary)"><?=$c['order_count']?></td>
            <td><span class="badge <?=$c['status']==='active'?'act':'inact'?>"><?=ucfirst($c['status'])?></span></td>
            <td>
              <?php if($c['status']==='active'): ?>
                <a href="customers.php?toggle=inactive&id=<?=$c['id']?>" class="btn-toggle" onclick="return confirm('Deactivate this customer?')">Deactivate</a>
              <?php else: ?>
                <a href="customers.php?toggle=active&id=<?=$c['id']?>" class="btn-toggle" style="border-color:rgba(46,213,115,0.4);color:#2ed573" onclick="return confirm('Activate this customer?')">Activate</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</main>
</body></html>
