<?php
session_start();
include 'includes/db.php';
if(isset($_SESSION['customer_id'])) header("Location: customer/dashboard.php");

$error = $success = '';
if($_SERVER['REQUEST_METHOD']=='POST'){
    $name  = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $addr  = trim($_POST['address']);
    $city  = trim($_POST['city']);
    $pass  = $_POST['password'];
    $cpass = $_POST['confirm_password'];
    if(!$name||!$email||!$pass) $error="All required fields must be filled.";
    elseif($pass!==$cpass)      $error="Passwords do not match.";
    elseif(strlen($pass)<6)     $error="Password must be at least 6 characters.";
    else{
        $check = mysqli_query($conn,"SELECT id FROM customers WHERE email='".mysqli_real_escape_string($conn,$email)."'");
        if(mysqli_num_rows($check)>0) $error="Email already registered. <a href='login.php'>Login instead</a>.";
        else{
            $hpass = password_hash($pass, PASSWORD_DEFAULT);
            $ins = "INSERT INTO customers (name,email,phone,password,address,city) VALUES ('".mysqli_real_escape_string($conn,$name)."','".mysqli_real_escape_string($conn,$email)."','".mysqli_real_escape_string($conn,$phone)."','$hpass','".mysqli_real_escape_string($conn,$addr)."','".mysqli_real_escape_string($conn,$city)."')";
            if(mysqli_query($conn,$ins)){
                $_SESSION['customer_id']=mysqli_insert_id($conn);
                $_SESSION['customer_name']=$name;
                header("Location: customer/dashboard.php"); exit;
            } else $error="Something went wrong. Try again.";
        }
    }
}
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Sign Up — Eato</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--orange:#FF5A1F;--dark:#0D0D0D;--card:#161616;--text:#F5F0EB;--muted:#888;--border:rgba(255,255,255,.07);--grad:linear-gradient(135deg,#FF5A1F,#FF8C42)}
*{margin:0;padding:0;box-sizing:border-box}
body{background:var(--dark);color:var(--text);font-family:'DM Sans',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;position:relative;overflow:hidden}
.bg-orb{position:fixed;border-radius:50%;pointer-events:none}
.orb1{width:500px;height:500px;background:radial-gradient(circle,rgba(255,90,31,.15),transparent 70%);top:-200px;left:-200px}
.orb2{width:400px;height:400px;background:radial-gradient(circle,rgba(255,140,66,.1),transparent 70%);bottom:-150px;right:-150px}
.box{background:var(--card);border:1px solid var(--border);border-radius:24px;padding:48px 40px;width:100%;max-width:480px;position:relative;z-index:1}
.logo{font-family:'Syne',sans-serif;font-size:26px;font-weight:800;background:var(--grad);-webkit-background-clip:text;-webkit-text-fill-color:transparent;text-decoration:none;display:block;margin-bottom:8px}
h1{font-family:'Syne',sans-serif;font-size:28px;font-weight:800;margin-bottom:6px}
.sub{color:var(--muted);font-size:15px;margin-bottom:32px}
.row{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.field{margin-bottom:18px}
label{display:block;font-size:13px;font-weight:600;color:var(--muted);margin-bottom:8px;letter-spacing:.3px;text-transform:uppercase}
input{width:100%;padding:14px 16px;background:rgba(255,255,255,.05);border:1px solid var(--border);border-radius:12px;color:var(--text);font-size:15px;font-family:'DM Sans',sans-serif;outline:none;transition:.3s}
input:focus{border-color:var(--orange);background:rgba(255,90,31,.06)}
.btn{width:100%;padding:16px;background:var(--grad);border:none;border-radius:14px;color:#fff;font-size:16px;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;margin-top:8px;transition:.3s;letter-spacing:.3px}
.btn:hover{transform:translateY(-2px);box-shadow:0 8px 30px rgba(255,90,31,.35)}
.error{background:rgba(220,50,50,.12);border:1px solid rgba(220,50,50,.3);color:#ff6b6b;padding:12px 16px;border-radius:12px;font-size:14px;margin-bottom:20px}
.link{text-align:center;margin-top:20px;color:var(--muted);font-size:14px}
.link a{color:var(--orange);text-decoration:none;font-weight:600}
</style>
</head><body>
<div class="bg-orb orb1"></div><div class="bg-orb orb2"></div>
<div class="box">
  <a href="index.php" class="logo">🍽 Eato</a>
  <h1>Create Account</h1>
  <p class="sub">Join thousands of food lovers today</p>
  <?php if($error): ?><div class="error">⚠️ <?= $error ?></div><?php endif; ?>
  <form method="POST">
    <div class="row">
      <div class="field"><label>Full Name *</label><input type="text" name="name" placeholder="Ali Khan" value="<?= htmlspecialchars($_POST['name']??'') ?>" required></div>
      <div class="field"><label>Phone</label><input type="tel" name="phone" placeholder="03xx-xxxxxxx" value="<?= htmlspecialchars($_POST['phone']??'') ?>"></div>
    </div>
    <div class="field"><label>Email Address *</label><input type="email" name="email" placeholder="you@example.com" value="<?= htmlspecialchars($_POST['email']??'') ?>" required></div>
    <div class="row">
      <div class="field"><label>City</label><input type="text" name="city" placeholder="Karachi" value="<?= htmlspecialchars($_POST['city']??'') ?>"></div>
      <div class="field"><label>Address</label><input type="text" name="address" placeholder="Street, Area" value="<?= htmlspecialchars($_POST['address']??'') ?>"></div>
    </div>
    <div class="row">
      <div class="field"><label>Password *</label><input type="password" name="password" placeholder="Min 6 chars" required></div>
      <div class="field"><label>Confirm *</label><input type="password" name="confirm_password" placeholder="Repeat password" required></div>
    </div>
    <button class="btn" type="submit">Create Account →</button>
  </form>
  <div class="link">Already have an account? <a href="login.php">Sign In</a></div>
</div>
</body></html>
