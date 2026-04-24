<?php
// ============================================
// EATO - Admin: Manage Restaurants
// File: admin/restaurants.php
// ============================================
require_once '../includes/db.php';
if(!isset($_SESSION['admin_id'])){header("Location:../login.php");exit;}

// Approve / Reject / Remove
if(isset($_GET['action'])&&isset($_GET['id'])){
    $id=intval($_GET['id']); $action=$_GET['action'];
    $allowed=['approved','rejected','inactive','pending'];
    if(in_array($action,$allowed)){
        $pdo->prepare("UPDATE restaurants SET status=? WHERE id=?")->execute([$action,$id]);
    }
    header("Location:restaurants.php");exit;
}

$filter=$_GET['filter']??'all';
$sql="SELECT * FROM restaurants";
if($filter!=='all') $sql.=" WHERE status='$filter'";
$sql.=" ORDER BY created_at DESC";
$restaurants=$pdo->query($sql)->fetchAll();
$sc=['approved'=>'#2ed573','pending'=>'#ffa502','rejected'=>'#ff4757','inactive'=>'#888'];
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Restaurants – Admin Eato</title>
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
.filters{display:flex;gap:8px;margin-bottom:22px;flex-wrap:wrap;}
.filter-btn{padding:7px 18px;border-radius:50px;text-decoration:none;font-size:0.85rem;transition:all 0.2s;border:1px solid var(--border);color:var(--muted);}
.filter-btn:hover,.filter-btn.active{background:var(--primary);color:white;border-color:var(--primary);}
.card{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:20px;}
table{width:100%;border-collapse:collapse;}
th{text-align:left;font-size:0.75rem;color:var(--muted);text-transform:uppercase;padding:9px 12px;border-bottom:1px solid var(--border);}
td{padding:12px;border-bottom:1px solid rgba(255,255,255,0.03);font-size:0.85rem;vertical-align:middle;}
tr:hover td{background:rgba(255,255,255,0.02);}
.badge{display:inline-block;padding:3px 12px;border-radius:50px;font-size:0.78rem;font-weight:500;}
.action-btns{display:flex;gap:5px;flex-wrap:wrap;}
.btn-a{padding:5px 11px;border-radius:6px;font-size:0.75rem;border:none;cursor:pointer;text-decoration:none;}
.btn-approve{background:rgba(46,213,115,0.15);color:#2ed573;}
.btn-approve:hover{background:rgba(46,213,115,0.3);}
.btn-reject{background:rgba(255,71,87,0.1);color:#ff6b7a;}
.btn-reject:hover{background:rgba(255,71,87,0.2);}
.btn-deact{background:rgba(136,136,136,0.1);color:#888;}
.btn-deact:hover{background:rgba(136,136,136,0.2);}
</style>
</head><body>
<aside class="sidebar">
  <div class="sidebar-logo">eato</div>
  <nav class="snav">
    <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
    <a href="customers.php"><i class="fas fa-users"></i> Customers</a>
    <a href="restaurants.php" class="active"><i class="fas fa-store"></i> Restaurants</a>
    <a href="orders.php"><i class="fas fa-box"></i> All Orders</a>
  </nav>
  <div class="sidebar-bottom"><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></div>
</aside>
<main class="main">
  <h1>Manage Restaurants 🏪</h1>
  <div class="filters">
    <a href="restaurants.php" class="filter-btn <?=$filter==='all'?'active':''?>">All</a>
    <a href="restaurants.php?filter=pending" class="filter-btn <?=$filter==='pending'?'active':''?>">⏳ Pending</a>
    <a href="restaurants.php?filter=approved" class="filter-btn <?=$filter==='approved'?'active':''?>">✅ Approved</a>
    <a href="restaurants.php?filter=rejected" class="filter-btn <?=$filter==='rejected'?'active':''?>">❌ Rejected</a>
    <a href="restaurants.php?filter=inactive" class="filter-btn <?=$filter==='inactive'?'active':''?>">🔒 Inactive</a>
  </div>
  <div class="card">
    <?php if(empty($restaurants)): ?>
      <p style="text-align:center;color:var(--muted);padding:30px">No restaurants found.</p>
    <?php else: ?>
      <table>
        <thead><tr><th>Restaurant</th><th>Owner</th><th>City</th><th>Email</th><th>Status</th><th>Registered</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach($restaurants as $r): ?>
            <tr>
              <td><strong><?=htmlspecialchars($r['name'])?></strong></td>
              <td><?=htmlspecialchars($r['owner_name'])?></td>
              <td style="color:var(--muted)"><?=htmlspecialchars($r['city'])?></td>
              <td style="color:var(--muted)"><?=htmlspecialchars($r['email'])?></td>
              <td><span class="badge" style="background:<?=$sc[$r['status']]?>20;color:<?=$sc[$r['status']]?>"><?=ucfirst($r['status'])?></span></td>
              <td style="color:var(--muted)"><?=date('d M Y',strtotime($r['created_at']))?></td>
              <td>
                <div class="action-btns">
                  <?php if($r['status']!=='approved'): ?>
                    <a href="restaurants.php?action=approved&id=<?=$r['id']?>" class="btn-a btn-approve"><i class="fas fa-check"></i> Approve</a>
                  <?php endif; ?>
                  <?php if($r['status']==='approved'): ?>
                    <a href="restaurants.php?action=inactive&id=<?=$r['id']?>" class="btn-a btn-deact" onclick="return confirm('Deactivate?')">Deactivate</a>
                  <?php endif; ?>
                  <?php if($r['status']==='pending'): ?>
                    <a href="restaurants.php?action=rejected&id=<?=$r['id']?>" class="btn-a btn-reject" onclick="return confirm('Reject?')"><i class="fas fa-times"></i> Reject</a>
                  <?php endif; ?>
                  <?php if($r['status']==='inactive'): ?>
                    <a href="restaurants.php?action=approved&id=<?=$r['id']?>" class="btn-a btn-approve">Reactivate</a>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</main>
</body></html>
