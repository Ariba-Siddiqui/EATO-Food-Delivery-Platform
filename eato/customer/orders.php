<?php
// ============================================
// EATO - Customer Orders Page
// File: customer/orders.php
// ============================================
require_once '../includes/db.php';
if(!isset($_SESSION['customer_id'])){header("Location:../login.php");exit;}
$cid=$_SESSION['customer_id'];

// Cancel order
if(isset($_GET['cancel'])){
    $oid=intval($_GET['cancel']);
    $upd=$pdo->prepare("UPDATE orders SET status='cancelled' WHERE id=? AND customer_id=? AND status='pending'");
    $upd->execute([$oid,$cid]);
    header("Location:orders.php?msg=cancelled");exit;
}

// Submit review
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['submit_review'])){
    $oid=intval($_POST['order_id']); $rid=intval($_POST['restaurant_id']);
    $rating=intval($_POST['rating']); $comment=trim($_POST['comment']??'');
    if($rating>=1&&$rating<=5){
        $ins=$pdo->prepare("INSERT IGNORE INTO reviews(customer_id,restaurant_id,order_id,rating,comment) VALUES(?,?,?,?,?)");
        $ins->execute([$cid,$rid,$oid,$rating,$comment]);
    }
    header("Location:orders.php?msg=reviewed");exit;
}

// Fetch orders
$orders=$pdo->prepare("SELECT o.*,r.name AS rest_name FROM orders o JOIN restaurants r ON o.restaurant_id=r.id WHERE o.customer_id=? ORDER BY o.created_at DESC");
$orders->execute([$cid]);$orders=$orders->fetchAll();

// View specific order
$viewOrder=null;$orderItems=[];$hasReview=false;
if(isset($_GET['id'])){
    $oid=intval($_GET['id']);
    $vo=$pdo->prepare("SELECT o.*,r.name AS rest_name FROM orders o JOIN restaurants r ON o.restaurant_id=r.id WHERE o.id=? AND o.customer_id=?");
    $vo->execute([$oid,$cid]);$viewOrder=$vo->fetch();
    if($viewOrder){
        $oi=$pdo->prepare("SELECT * FROM order_items WHERE order_id=?");
        $oi->execute([$oid]);$orderItems=$oi->fetchAll();
        $hr=$pdo->prepare("SELECT id FROM reviews WHERE order_id=? AND customer_id=?");
        $hr->execute([$oid,$cid]);$hasReview=(bool)$hr->fetch();
    }
}

$sc=['pending'=>'#ffa502','accepted'=>'#2ed573','delivered'=>'#1e90ff','cancelled'=>'#ff4757','rejected'=>'#ff4757'];
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Orders – Eato</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root{--primary:#ff4757;--accent:#ffa502;--bg:#0d0d0d;--sidebar:#111;--card:rgba(255,255,255,0.04);--border:rgba(255,255,255,0.08);--text:#f0f0f0;--muted:#888;}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);display:flex;min-height:100vh;}
.sidebar{width:250px;min-height:100vh;background:var(--sidebar);border-right:1px solid var(--border);display:flex;flex-direction:column;position:fixed;left:0;top:0;bottom:0;padding:28px 0;z-index:100;}
.sidebar-logo{padding:0 24px 28px;font-family:'Syne',sans-serif;font-size:2rem;font-weight:800;background:linear-gradient(135deg,var(--primary),var(--accent));-webkit-background-clip:text;-webkit-text-fill-color:transparent;border-bottom:1px solid var(--border);}
nav.snav{flex:1;padding:16px 12px;}
.snav a{display:flex;align-items:center;gap:12px;padding:11px 14px;border-radius:12px;color:var(--muted);text-decoration:none;font-size:0.9rem;margin-bottom:4px;transition:all 0.2s;}
.snav a:hover,.snav a.active{background:rgba(255,71,87,0.12);color:var(--primary);}
.snav a i{width:18px;text-align:center;}
.sidebar-bottom{padding:16px 24px;border-top:1px solid var(--border);}
.sidebar-bottom a{color:var(--muted);font-size:0.85rem;text-decoration:none;display:flex;align-items:center;gap:8px;}
.main{margin-left:250px;flex:1;padding:36px 40px;}
h1{font-family:'Syne',sans-serif;font-size:1.9rem;font-weight:800;margin-bottom:28px;}
.msg-bar{background:rgba(46,213,115,0.12);border:1px solid rgba(46,213,115,0.3);color:#2ed573;padding:12px 18px;border-radius:10px;margin-bottom:20px;display:flex;align-items:center;gap:8px;font-size:0.9rem;}
table{width:100%;border-collapse:collapse;}
th{text-align:left;font-size:0.78rem;color:var(--muted);text-transform:uppercase;letter-spacing:0.5px;padding:10px 14px;border-bottom:1px solid var(--border);}
td{padding:13px 14px;border-bottom:1px solid rgba(255,255,255,0.04);font-size:0.88rem;vertical-align:middle;}
tr:hover td{background:rgba(255,255,255,0.02);}
.badge{display:inline-flex;align-items:center;gap:5px;padding:4px 12px;border-radius:50px;font-size:0.78rem;font-weight:500;}
.card{background:var(--card);border:1px solid var(--border);border-radius:18px;padding:24px;margin-bottom:24px;}
.card h3{font-family:'Syne',sans-serif;font-size:1.1rem;font-weight:700;margin-bottom:16px;padding-bottom:10px;border-bottom:1px solid var(--border);}
.btn-sm{background:rgba(255,71,87,0.12);color:var(--primary);border:none;padding:6px 14px;border-radius:8px;font-size:0.8rem;cursor:pointer;text-decoration:none;transition:all 0.2s;display:inline-block;}
.btn-sm:hover{background:rgba(255,71,87,0.25);}
.btn-cancel{background:rgba(255,71,87,0.08);color:#ff6b7a;border:1px solid rgba(255,71,87,0.2);}
.btn-cancel:hover{background:rgba(255,71,87,0.2);}
/* Stars rating */
.star-group{display:flex;gap:6px;margin:8px 0;}
.star-label{cursor:pointer;font-size:1.5rem;color:#333;transition:color 0.2s;}
.star-radio{display:none;}
.star-radio:checked ~ .star-label,.star-label:hover,.star-label:hover ~ .star-label{color:var(--accent);}
.star-group:hover .star-label{color:var(--accent);}
.star-group .star-label:hover ~ .star-label{color:#333;}
input[type=text],textarea{width:100%;background:rgba(255,255,255,0.06);border:1px solid var(--border);border-radius:10px;padding:11px 14px;color:var(--text);font-size:0.92rem;font-family:'DM Sans',sans-serif;outline:none;}
textarea{min-height:80px;}
</style>
</head><body>
<aside class="sidebar">
  <div class="sidebar-logo">eato</div>
  <nav class="snav">
    <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
    <a href="../index.php"><i class="fas fa-utensils"></i> Browse</a>
    <a href="orders.php" class="active"><i class="fas fa-box"></i> My Orders</a>
    <a href="profile.php"><i class="fas fa-user-edit"></i> Profile</a>
  </nav>
  <div class="sidebar-bottom"><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></div>
</aside>
<main class="main">
  <h1>My Orders 📦</h1>
  <?php if(isset($_GET['msg'])): ?>
    <div class="msg-bar">
      <i class="fas fa-check-circle"></i>
      <?= $_GET['msg']==='cancelled'?'Order cancelled successfully.':($_GET['msg']==='reviewed'?'Review submitted! Thank you.':'Order placed successfully!') ?>
    </div>
  <?php endif; ?>
  <?php if(isset($_GET['success'])): ?>
    <div class="msg-bar"><i class="fas fa-check-circle"></i> Order #<?=intval($_GET['order_id'])?> placed successfully! Restaurant will accept it shortly.</div>
  <?php endif; ?>

  <!-- ORDER DETAIL VIEW -->
  <?php if($viewOrder): ?>
    <div class="card">
      <h3>Order #<?=$viewOrder['id']?> – <?=htmlspecialchars($viewOrder['rest_name'])?></h3>
      <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:18px;">
        <div><small style="color:var(--muted)">Status</small><br>
          <span class="badge" style="background:<?=$sc[$viewOrder['status']]?>22;color:<?=$sc[$viewOrder['status']]?>;margin-top:4px"><?=ucfirst($viewOrder['status'])?></span></div>
        <div><small style="color:var(--muted)">Date</small><br><?=date('d M Y, h:i A',strtotime($viewOrder['created_at']))?></div>
        <div><small style="color:var(--muted)">Payment</small><br>Cash on Delivery</div>
      </div>
      <div style="margin-bottom:12px"><small style="color:var(--muted)">Delivery Address</small><br><?=htmlspecialchars($viewOrder['delivery_address'])?></div>
      <table style="margin-top:14px">
        <thead><tr><th>Item</th><th>Qty</th><th>Price</th><th>Subtotal</th></tr></thead>
        <tbody>
          <?php foreach($orderItems as $oi): ?>
            <tr><td><?=htmlspecialchars($oi['item_name'])?></td><td>×<?=$oi['quantity']?></td><td>Rs.<?=number_format($oi['price'])?></td><td>Rs.<?=number_format($oi['price']*$oi['quantity'])?></td></tr>
          <?php endforeach; ?>
          <tr><td colspan="3" style="text-align:right;font-weight:700;font-family:'Syne',sans-serif">Total</td><td style="color:var(--primary);font-weight:700;font-family:'Syne',sans-serif">Rs.<?=number_format($viewOrder['total_amount'])?></td></tr>
        </tbody>
      </table>
      <?php if($viewOrder['status']==='pending'): ?>
        <a href="orders.php?cancel=<?=$viewOrder['id']?>" class="btn-sm btn-cancel" style="margin-top:16px" onclick="return confirm('Cancel this order?')"><i class="fas fa-times"></i> Cancel Order</a>
      <?php endif; ?>
      <?php if($viewOrder['status']==='delivered' && !$hasReview): ?>
        <div style="margin-top:22px;padding-top:18px;border-top:1px solid var(--border)">
          <h4 style="font-family:'Syne',sans-serif;margin-bottom:14px">Rate Your Experience ⭐</h4>
          <form method="POST">
            <input type="hidden" name="order_id" value="<?=$viewOrder['id']?>">
            <input type="hidden" name="restaurant_id" value="<?=$viewOrder['restaurant_id']?>">
            <div class="star-group" id="stars">
              <?php for($i=5;$i>=1;$i--): ?>
                <input type="radio" name="rating" value="<?=$i?>" id="s<?=$i?>" class="star-radio" required>
                <label for="s<?=$i?>" class="star-label">★</label>
              <?php endfor; ?>
            </div>
            <textarea name="comment" placeholder="Share your experience..." style="margin-top:10px"></textarea>
            <button type="submit" name="submit_review" class="btn-sm" style="margin-top:12px">Submit Review</button>
          </form>
        </div>
      <?php elseif($viewOrder['status']==='delivered' && $hasReview): ?>
        <p style="color:var(--muted);margin-top:16px;font-size:0.85rem"><i class="fas fa-check-circle" style="color:#2ed573"></i> You've already reviewed this order.</p>
      <?php endif; ?>
      <div style="margin-top:18px"><a href="orders.php" class="btn-sm">← Back to all orders</a></div>
    </div>
  <?php endif; ?>

  <!-- ALL ORDERS -->
  <div class="card">
    <h3>All Orders</h3>
    <?php if(empty($orders)): ?>
      <p style="text-align:center;color:var(--muted);padding:30px">No orders yet. <a href="../index.php" style="color:var(--primary)">Browse restaurants!</a></p>
    <?php else: ?>
      <table>
        <thead><tr><th>#</th><th>Restaurant</th><th>Total</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach($orders as $o): ?>
            <tr>
              <td>#<?=$o['id']?></td>
              <td><?=htmlspecialchars($o['rest_name'])?></td>
              <td>Rs.<?=number_format($o['total_amount'])?></td>
              <td><span class="badge" style="background:<?=$sc[$o['status']]?>22;color:<?=$sc[$o['status']]?>"><?=ucfirst($o['status'])?></span></td>
              <td><?=date('d M Y',strtotime($o['created_at']))?></td>
              <td>
                <a href="orders.php?id=<?=$o['id']?>" class="btn-sm">View</a>
                <?php if($o['status']==='pending'): ?>
                  <a href="orders.php?cancel=<?=$o['id']?>" class="btn-sm btn-cancel" onclick="return confirm('Cancel?')" style="margin-left:6px">Cancel</a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</main>
</body></html>
