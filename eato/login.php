<?php
session_start();
include 'includes/db.php';
if(isset($_SESSION['customer_id'])) header("Location: customer/dashboard.php");

$error = '';
if($_SERVER['REQUEST_METHOD']=='POST'){
    $email = trim($_POST['email']);
    $pass  = $_POST['password'];
    $res   = mysqli_query($conn,"SELECT * FROM customers WHERE email='".mysqli_real_escape_string($conn,$email)."'");
    $user  = mysqli_fetch_assoc($res);
    if(!$user||!password_verify($pass,$user['password'])) $error="Invalid email or password.";
    elseif($user['status']=='inactive') $error="Your account has been deactivated. Contact support.";
    else{
        $_SESSION['customer_id']   = $user['id'];
        $_SESSION['customer_name'] = $user['name'];
        header("Location: customer/dashboard.php"); exit;
    }
}
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Login — Eato</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--orange:#FF5A1F;--dark:#0D0D0D;--card:#161616;--text:#F5F0EB;--muted:#888;--border:rgba(255,255,255,.07);--grad:linear-gradient(135deg,#FF5A1F,#FF8C42)}
*{margin:0;padding:0;box-sizing:border-box}
body{background:var(--dark);color:var(--text);font-family:'DM Sans',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;overflow:hidden;position:relative}
.bg-orb{position:fixed;border-radius:50%;pointer-events:none}
.orb1{width:500px;height:500px;background:radial-gradient(circle,rgba(255,90,31,.15),transparent 70%);top:-200px;right:-200px}
.orb2{width:400px;height:400px;background:radial-gradient(circle,rgba(255,140,66,.1),transparent 70%);bottom:-150px;left:-150px}
.box{background:var(--card);border:1px solid var(--border);border-radius:24px;padding:48px 40px;width:100%;max-width:420px;position:relative;z-index:1}
.logo{font-family:'Syne',sans-serif;font-size:26px;font-weight:800;background:var(--grad);-webkit-background-clip:text;-webkit-text-fill-color:transparent;text-decoration:none;display:block;margin-bottom:8px}
h1{font-family:'Syne',sans-serif;font-size:28px;font-weight:800;margin-bottom:6px}
.sub{color:var(--muted);font-size:15px;margin-bottom:32px}
.field{margin-bottom:20px}
label{display:block;font-size:13px;font-weight:600;color:var(--muted);margin-bottom:8px;text-transform:uppercase;letter-spacing:.3px}
input{width:100%;padding:14px 16px;background:rgba(255,255,255,.05);border:1px solid var(--border);border-radius:12px;color:var(--text);font-size:15px;font-family:'DM Sans',sans-serif;outline:none;transition:.3s}
input:focus{border-color:var(--orange);background:rgba(255,90,31,.06)}
.btn{width:100%;padding:16px;background:var(--grad);border:none;border-radius:14px;color:#fff;font-size:16px;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;margin-top:8px;transition:.3s}
.btn:hover{transform:translateY(-2px);box-shadow:0 8px 30px rgba(255,90,31,.35)}
.error{background:rgba(220,50,50,.12);border:1px solid rgba(220,50,50,.3);color:#ff6b6b;padding:12px 16px;border-radius:12px;font-size:14px;margin-bottom:20px}
.link{text-align:center;margin-top:20px;color:var(--muted);font-size:14px}
.link a{color:var(--orange);text-decoration:none;font-weight:600}
.divider{text-align:center;color:var(--muted);font-size:13px;margin:20px 0;position:relative}
.divider::before,.divider::after{content:'';position:absolute;top:50%;width:40%;height:1px;background:var(--border)}
.divider::before{left:0}.divider::after{right:0}
.btn-outline{width:100%;padding:14px;background:transparent;border:1px solid var(--border);border-radius:14px;color:var(--muted);font-size:14px;cursor:pointer;font-family:'DM Sans',sans-serif;transition:.3s;text-decoration:none;display:block;text-align:center}
.btn-outline:hover{border-color:rgba(255,255,255,.2);color:var(--text)}
</style>
</head><body>
<div class="bg-orb orb1"></div><div class="bg-orb orb2"></div>
<div class="box">
  <a href="index.php" class="logo">🍽 Eato</a>
  <h1>Welcome Back</h1>
  <p class="sub">Sign in to order delicious food</p>
  <?php if($error): ?><div class="error">⚠️ <?= $error ?></div><?php endif; ?>
  <form method="POST">
    <div class="field"><label>Email Address</label><input type="email" name="email" placeholder="you@example.com" value="<?= htmlspecialchars($_POST['email']??'') ?>" required autofocus></div>
    <div class="field"><label>Password</label><input type="password" name="password" placeholder="Your password" required></div>
    <button class="btn" type="submit">Sign In →</button>
  </form>
  <div class="divider">or</div>
  <a href="restaurant/login.php" class="btn-outline">🍴 Restaurant Login</a>
  <a href="admin/login.php" class="btn-outline" style="margin-top:8px">🔒 Admin Login</a>
  <div class="link">Don't have an account? <a href="register.php">Sign Up Free</a></div>
</div>
</body></html>
