<?php
session_start();
if(!isset($_SESSION['customer_id'])){ header("Location: ../login.php"); exit; }
include '../includes/db.php';
$cid = $_SESSION['customer_id'];
$cart = $_SESSION['cart']??[];
if(empty($cart)){ header("Location: cart.php"); exit; }

$rid = $_SESSION['cart_restaurant']??0;
$ids = implode(',',array_keys($cart));
$res = mysqli_query($conn,"SELECT * FROM menu_items WHERE id IN ($ids)");
$items=[]; $total=0;
while($i=mysqli_fetch_assoc($res)){ $i['qty']=$cart[$i['id']]; $i['subtotal']=$i['price']*$i['qty']; $total+=$i['subtotal']; $items[]=$i; }

$customer = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM customers WHERE id=$cid"));
$error='';

if($_SERVER['REQUEST_METHOD']=='POST'){
    $daddr = trim($_POST['delivery_address']);
    if(!$daddr){ $error="Please enter delivery address."; }
    else{
        $ins = "INSERT INTO orders (customer_id,restaurant_id,total_amount,delivery_address,status,payment_method) VALUES ($cid,$rid,$total,'".mysqli_real_escape_string($conn,$daddr)."','pending','Cash on Delivery')";
        if(mysqli_query($conn,$ins)){
            $oid=mysqli_insert_id($conn);
            foreach($items as $i){
                mysqli_query($conn,"INSERT INTO order_items (order_id,item_id,quantity,price) VALUES ($oid,{$i['id']},{$i['qty']},{$i['price']})");
            }
            unset($_SESSION['cart'],$_SESSION['cart_restaurant']);
            header("Location: order_detail.php?id=$oid&placed=1"); exit;
        } else $error="Failed to place order. Try again.";
    }
}
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Checkout — Eato</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--orange:#FF5A1F;--dark:#0D0D0D;--card:#161616;--text:#F5F0EB;--muted:#888;--border:rgba(255,255,255,.07);--grad:linear-gradient(135deg,#FF5A1F,#FF8C42)}
*{margin:0;padding:0;box-sizing:border-box}
body{background:var(--dark);color:var(--text);font-family:'DM Sans',sans-serif}
nav{padding:18px 5%;display:flex;align-items:center;justify-content:space-between;background:var(--card);border-bottom:1px solid var(--border)}
.logo{font-family:'Syne',sans-serif;font-size:22px;font-weight:800;background:var(--grad);-webkit-background-clip:text;-webkit-text-fill-color:transparent;text-decoration:none}
.wrap{max-width:900px;margin:40px auto;padding:0 5%;display:grid;grid-template-columns:1fr 340px;gap:24px}
.page-title{font-family:'Syne',sans-serif;font-size:28px;font-weight:800;margin-bottom:24px;grid-column:1/-1}
.card{background:var(--card);border:1px solid var(--border);border-radius:18px;padding:24px}
.card h3{font-family:'Syne',sans-serif;font-size:18px;font-weight:700;margin-bottom:18px;display:flex;align-items:center;gap:8px}
.field{margin-bottom:18px}
label{display:block;font-size:13px;font-weight:600;color:var(--muted);margin-bottom:8px;text-transform:uppercase;letter-spacing:.3px}
input,textarea{width:100%;padding:14px 16px;background:rgba(255,255,255,.05);border:1px solid var(--border);border-radius:12px;color:var(--text);font-size:15px;font-family:'DM Sans',sans-serif;outline:none;transition:.3s;resize:vertical}
input:focus,textarea:focus{border-color:var(--orange)}
.payment-box{background:rgba(255,90,31,.08);border:1px solid rgba(255,90,31,.2);border-radius:12px;padding:16px;display:flex;align-items:center;gap:12px;margin-bottom:18px}
.payment-box .icon{font-size:28px}
.payment-box .info .title{font-weight:600;font-size:15px}
.payment-box .info .sub{font-size:13px;color:var(--muted)}
/* SUMMARY */
.sum-item{display:flex;justify-content:space-between;font-size:14px;color:var(--muted);padding:6px 0}
.sum-total{display:flex;justify-content:space-between;font-family:'Syne',sans-serif;font-size:22px;font-weight:800;padding-top:14px;border-top:1px solid var(--border);margin-top:8px}
.sum-total span{background:var(--grad);-webkit-background-clip:text;-webkit-text-fill-color:transparent}
.btn{width:100%;padding:16px;background:var(--grad);border:none;border-radius:14px;color:#fff;font-size:16px;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;margin-top:18px;transition:.3s}
.btn:hover{transform:translateY(-2px);box-shadow:0 8px 30px rgba(255,90,31,.35)}
.error{background:rgba(220,50,50,.12);border:1px solid rgba(220,50,50,.3);color:#ff6b6b;padding:12px 16px;border-radius:12px;font-size:14px;margin-bottom:16px;grid-column:1/-1}
</style>
</head><body>
<nav><a href="../index.php" class="logo">🍽 Eato</a><a href="cart.php" style="color:var(--muted);text-decoration:none;font-size:14px">← Back to Cart</a></nav>
<form method="POST">
<div class="wrap">
  <h1 class="page-title">🚀 Checkout</h1>
  <?php if($error): ?><div class="error">⚠️ <?= $error ?></div><?php endif; ?>
  <div>
    <div class="card" style="margin-bottom:18px">
      <h3>📍 Delivery Details</h3>
      <div class="field"><label>Full Name</label><input type="text" value="<?= htmlspecialchars($customer['name']) ?>" disabled></div>
      <div class="field"><label>Phone Number</label><input type="text" value="<?= htmlspecialchars($customer['phone']) ?>" disabled></div>
      <div class="field"><label>Delivery Address *</label><textarea name="delivery_address" rows="3" placeholder="Enter complete delivery address (House #, Street, Area, City)"><?= htmlspecialchars($customer['address']??'') ?></textarea></div>
    </div>
    <div class="card">
      <h3>💵 Payment Method</h3>
      <div class="payment-box"><div class="icon">💵</div><div class="info"><div class="title">Cash on Delivery (COD)</div><div class="sub">Pay when your order arrives at your door</div></div></div>
      <p style="color:var(--muted);font-size:13px">Please keep exact change ready to speed up delivery.</p>
    </div>
  </div>
  <div>
    <div class="card">
      <h3>🧾 Order Summary</h3>
      <?php foreach($items as $i): ?>
      <div class="sum-item"><span><?= htmlspecialchars($i['name']) ?> ×<?= $i['qty'] ?></span><span style="color:var(--text)">Rs <?= number_format($i['subtotal']) ?></span></div>
      <?php endforeach; ?>
      <div class="sum-total"><span>Total</span><span>Rs <?= number_format($total) ?></span></div>
      <button class="btn" type="submit">Place Order 🎉</button>
      <p style="text-align:center;color:var(--muted);font-size:12px;margin-top:12px">By placing order you agree to pay via Cash on Delivery</p>
    </div>
  </div>
</div>
</form>
</body></html>
