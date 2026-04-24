<?php
session_start();
if(!isset($_SESSION['customer_id'])){ header("Location: ../login.php"); exit; }
include '../includes/db.php';
$cid = $_SESSION['customer_id'];
$customer = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM customers WHERE id=$cid"));
$msg='';
if($_SERVER['REQUEST_METHOD']=='POST'){
    $name=trim($_POST['name']); $phone=trim($_POST['phone']); $addr=trim($_POST['address']); $city=trim($_POST['city']);
    $sql="UPDATE customers SET name='".mysqli_real_escape_string($conn,$name)."',phone='".mysqli_real_escape_string($conn,$phone)."',address='".mysqli_real_escape_string($conn,$addr)."',city='".mysqli_real_escape_string($conn,$city)."' WHERE id=$cid";
    if(isset($_POST['new_pass'])&&$_POST['new_pass']!=''){
        if(!password_verify($_POST['curr_pass'],$customer['password'])){ $msg="<div class='error'>Current password is wrong.</div>"; }
        else{ $hp=password_hash($_POST['new_pass'],PASSWORD_DEFAULT); mysqli_query($conn,"UPDATE customers SET password='$hp' WHERE id=$cid"); }
    }
    if(!$msg){ mysqli_query($conn,$sql); $_SESSION['customer_name']=$name; $msg="<div class='success'>Profile updated!</div>"; $customer=mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM customers WHERE id=$cid")); }
}
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>My Profile — Eato</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--orange:#FF5A1F;--dark:#0D0D0D;--card:#161616;--text:#F5F0EB;--muted:#888;--border:rgba(255,255,255,.07);--grad:linear-gradient(135deg,#FF5A1F,#FF8C42)}
*{margin:0;padding:0;box-sizing:border-box}
body{background:var(--dark);color:var(--text);font-family:'DM Sans',sans-serif;display:flex;min-height:100vh}
.sidebar{width:240px;min-height:100vh;background:var(--card);border-right:1px solid var(--border);padding:28px 20px;display:flex;flex-direction:column;gap:4px;position:fixed;top:0;left:0}
.logo{font-family:'Syne',sans-serif;font-size:22px;font-weight:800;background:var(--grad);-webkit-background-clip:text;-webkit-text-fill-color:transparent;text-decoration:none;display:block;margin-bottom:28px}
.nav-item{display:flex;align-items:center;gap:10px;padding:12px 14px;border-radius:12px;color:var(--muted);text-decoration:none;font-size:14px;font-weight:500;transition:.2s}
.nav-item:hover,.nav-item.active{background:rgba(255,255,255,.06);color:var(--text)}
.nav-item.active{color:var(--orange)}
.main{margin-left:240px;flex:1;padding:40px;max-width:700px}
.page-title{font-family:'Syne',sans-serif;font-size:28px;font-weight:800;margin-bottom:24px}
.card{background:var(--card);border:1px solid var(--border);border-radius:18px;padding:28px;margin-bottom:18px}
.card h3{font-family:'Syne',sans-serif;font-size:18px;font-weight:700;margin-bottom:20px}
.row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.field{margin-bottom:18px}
label{display:block;font-size:12px;font-weight:600;color:var(--muted);margin-bottom:8px;text-transform:uppercase;letter-spacing:.3px}
input{width:100%;padding:13px 16px;background:rgba(255,255,255,.05);border:1px solid var(--border);border-radius:12px;color:var(--text);font-size:15px;font-family:'DM Sans',sans-serif;outline:none;transition:.3s}
input:focus{border-color:var(--orange)}
.btn{padding:14px 28px;background:var(--grad);border:none;border-radius:12px;color:#fff;font-size:15px;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;transition:.3s}
.success{background:rgba(74,222,128,.12);border:1px solid rgba(74,222,128,.3);color:#4ade80;padding:12px 16px;border-radius:12px;font-size:14px;margin-bottom:18px}
.error{background:rgba(220,50,50,.12);border:1px solid rgba(220,50,50,.3);color:#ff6b6b;padding:12px 16px;border-radius:12px;font-size:14px;margin-bottom:18px}
</style>
</head><body>
<div class="sidebar">
  <a href="../index.php" class="logo">🍽 Eato</a>
  <a href="dashboard.php" class="nav-item">📦 My Orders</a>
  <a href="../index.php" class="nav-item">🍽 Browse Food</a>
  <a href="profile.php" class="nav-item active">👤 My Profile</a>
  <a href="cart.php" class="nav-item">🛒 Cart</a>
  <a href="logout.php" class="nav-item" style="margin-top:auto">🚪 Logout</a>
</div>
<div class="main">
  <div class="page-title">My Profile</div>
  <?= $msg ?>
  <form method="POST">
  <div class="card">
    <h3>👤 Personal Info</h3>
    <div class="row">
      <div class="field"><label>Full Name</label><input type="text" name="name" value="<?= htmlspecialchars($customer['name']) ?>" required></div>
      <div class="field"><label>Phone</label><input type="tel" name="phone" value="<?= htmlspecialchars($customer['phone']) ?>"></div>
    </div>
    <div class="field"><label>Email (cannot change)</label><input type="email" value="<?= htmlspecialchars($customer['email']) ?>" disabled></div>
    <div class="row">
      <div class="field"><label>City</label><input type="text" name="city" value="<?= htmlspecialchars($customer['city']) ?>"></div>
      <div class="field"><label>Address</label><input type="text" name="address" value="<?= htmlspecialchars($customer['address']) ?>"></div>
    </div>
  </div>
  <div class="card">
    <h3>🔒 Change Password (optional)</h3>
    <div class="field"><label>Current Password</label><input type="password" name="curr_pass" placeholder="Leave blank if not changing"></div>
    <div class="row">
      <div class="field"><label>New Password</label><input type="password" name="new_pass" placeholder="Min 6 chars"></div>
      <div class="field"><label>Confirm New</label><input type="password" name="new_pass2" placeholder="Repeat new password"></div>
    </div>
  </div>
  <button class="btn" type="submit">Save Changes →</button>
  </form>
</div>
</body></html>
