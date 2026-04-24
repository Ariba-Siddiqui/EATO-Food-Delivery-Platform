<?php
// ============================================
// EATO - Restaurant Registration
// File: restaurant_register.php
// ============================================
require_once 'includes/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name       = trim($_POST['name']       ?? '');
    $owner_name = trim($_POST['owner_name'] ?? '');
    $email      = trim($_POST['email']      ?? '');
    $phone      = trim($_POST['phone']      ?? '');
    $address    = trim($_POST['address']    ?? '');
    $city       = trim($_POST['city']       ?? '');
    $desc       = trim($_POST['description']?? '');
    $password   = trim($_POST['password']   ?? '');
    $confirm    = trim($_POST['confirm']    ?? '');

    if (empty($name)||empty($owner_name)||empty($email)||empty($phone)||empty($address)||empty($password)) {
        $error = 'Please fill all required fields.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $chk = $pdo->prepare("SELECT id FROM restaurants WHERE email = ?");
        $chk->execute([$email]);
        if ($chk->fetch()) {
            $error = 'This email is already registered.';
        } else {
            $logo = 'default_restaurant.png';
            // Handle logo upload
            if (!empty($_FILES['logo']['name'])) {
                $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
                    $newname = 'rest_' . time() . '.' . $ext;
                    if (move_uploaded_file($_FILES['logo']['tmp_name'], 'uploads/' . $newname)) {
                        $logo = $newname;
                    }
                }
            }
            $ins = $pdo->prepare("INSERT INTO restaurants (name,owner_name,email,password,phone,address,city,description,logo,status) VALUES (?,?,?,?,?,?,?,?,?,'pending')");
            $ins->execute([$name,$owner_name,$email,MD5($password),$phone,$address,$city,$desc,$logo]);
            header("Location: login.php?registered=1");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Restaurant Registration – Eato</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root{--primary:#ff4757;--accent:#ffa502;--bg:#0d0d0d;--border:rgba(255,255,255,0.08);--text:#f0f0f0;--muted:#888;}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:40px 20px;}
body::before{content:'';position:fixed;inset:0;z-index:-1;background:radial-gradient(ellipse 70% 50% at 80% 20%,rgba(255,71,87,0.1),transparent),radial-gradient(ellipse 50% 50% at 20% 80%,rgba(255,165,2,0.07),transparent),#0d0d0d;}
.container{width:100%;max-width:600px;}
.logo{text-align:center;margin-bottom:24px;font-family:'Syne',sans-serif;font-size:2.8rem;font-weight:800;background:linear-gradient(135deg,var(--primary),var(--accent));-webkit-background-clip:text;-webkit-text-fill-color:transparent;letter-spacing:-2px;}
.card{background:rgba(255,255,255,0.04);border:1px solid var(--border);border-radius:24px;padding:36px;backdrop-filter:blur(20px);box-shadow:0 30px 80px rgba(0,0,0,0.5);}
.card h2{font-family:'Syne',sans-serif;font-size:1.6rem;font-weight:800;margin-bottom:4px;}
.card p{color:var(--muted);font-size:0.88rem;margin-bottom:24px;}
.pending-note{background:rgba(255,165,2,0.1);border:1px solid rgba(255,165,2,0.25);color:var(--accent);padding:10px 16px;border-radius:10px;font-size:0.83rem;margin-bottom:22px;display:flex;align-items:center;gap:8px;}
.row{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
.form-group{margin-bottom:14px;}
label{font-size:0.82rem;color:var(--muted);display:block;margin-bottom:7px;}
.iw{position:relative;}
.iw i{position:absolute;left:13px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:0.85rem;}
input,textarea{width:100%;background:rgba(255,255,255,0.06);border:1px solid var(--border);border-radius:10px;padding:11px 13px 11px 38px;color:var(--text);font-size:0.9rem;font-family:'DM Sans',sans-serif;outline:none;transition:border-color 0.3s;}
input[type=file]{padding:10px 13px;}
textarea{padding:11px 13px;min-height:75px;resize:vertical;}
input:focus,textarea:focus{border-color:rgba(255,71,87,0.5);box-shadow:0 0 0 3px rgba(255,71,87,0.08);}
.btn{width:100%;padding:13px;background:linear-gradient(135deg,var(--primary),#c0392b);color:white;border:none;border-radius:11px;font-size:0.95rem;font-weight:600;font-family:'DM Sans',sans-serif;cursor:pointer;margin-top:6px;transition:all 0.3s;box-shadow:0 7px 25px rgba(255,71,87,0.35);}
.btn:hover{transform:translateY(-2px);box-shadow:0 12px 35px rgba(255,71,87,0.5);}
.error{background:rgba(255,71,87,0.12);border:1px solid rgba(255,71,87,0.3);color:#ff6b7a;padding:11px 16px;border-radius:10px;font-size:0.88rem;margin-bottom:16px;}
.bottom{text-align:center;margin-top:20px;font-size:0.87rem;color:var(--muted);}
.bottom a{color:var(--primary);text-decoration:none;font-weight:500;}
.divider{border:none;border-top:1px solid var(--border);margin:18px 0;}
</style>
</head>
<body>
<div class="container">
  <div class="logo">eato</div>
  <div class="card">
    <h2>Register Your Restaurant 🏪</h2>
    <p>Join Eato's network and start receiving online orders</p>

    <div class="pending-note">
      <i class="fas fa-info-circle"></i>
      Your account will be reviewed by admin before going live.
    </div>

    <?php if($error): ?>
      <div class="error"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

      <!-- Business Info -->
      <div class="row">
        <div class="form-group">
          <label>Restaurant Name *</label>
          <div class="iw"><i class="fas fa-store"></i>
            <input type="text" name="name" placeholder="e.g. Bundoo Khan" required
                   value="<?= htmlspecialchars($_POST['name']??'') ?>">
          </div>
        </div>
        <div class="form-group">
          <label>Owner Name *</label>
          <div class="iw"><i class="fas fa-user"></i>
            <input type="text" name="owner_name" placeholder="Your full name" required
                   value="<?= htmlspecialchars($_POST['owner_name']??'') ?>">
          </div>
        </div>
      </div>

      <div class="row">
        <div class="form-group">
          <label>Email Address *</label>
          <div class="iw"><i class="fas fa-envelope"></i>
            <input type="email" name="email" placeholder="restaurant@email.com" required
                   value="<?= htmlspecialchars($_POST['email']??'') ?>">
          </div>
        </div>
        <div class="form-group">
          <label>Phone Number *</label>
          <div class="iw"><i class="fas fa-phone"></i>
            <input type="text" name="phone" placeholder="021-XXXXXXXX" required
                   value="<?= htmlspecialchars($_POST['phone']??'') ?>">
          </div>
        </div>
      </div>

      <div class="row">
        <div class="form-group">
          <label>City *</label>
          <div class="iw"><i class="fas fa-city"></i>
            <input type="text" name="city" placeholder="Karachi" required
                   value="<?= htmlspecialchars($_POST['city']??'') ?>">
          </div>
        </div>
        <div class="form-group">
          <label>Full Address *</label>
          <div class="iw"><i class="fas fa-map-marker-alt"></i>
            <input type="text" name="address" placeholder="Street, Area" required
                   value="<?= htmlspecialchars($_POST['address']??'') ?>">
          </div>
        </div>
      </div>

      <div class="form-group">
        <label>Restaurant Description</label>
        <textarea name="description" placeholder="Tell customers what makes your restaurant special..."><?= htmlspecialchars($_POST['description']??'') ?></textarea>
      </div>

      <div class="form-group">
        <label>Restaurant Logo</label>
        <input type="file" name="logo" accept="image/*" style="padding:10px 13px;">
      </div>

      <hr class="divider">

      <div class="row">
        <div class="form-group">
          <label>Password *</label>
          <div class="iw"><i class="fas fa-lock"></i>
            <input type="password" name="password" placeholder="Min 6 characters" required>
          </div>
        </div>
        <div class="form-group">
          <label>Confirm Password *</label>
          <div class="iw"><i class="fas fa-lock"></i>
            <input type="password" name="confirm" placeholder="Re-enter password" required>
          </div>
        </div>
      </div>

      <button type="submit" class="btn">
        <i class="fas fa-paper-plane"></i> Submit Registration
      </button>
    </form>

    <div class="bottom">
      Already registered? <a href="login.php">Login here</a>
      &nbsp;|&nbsp; <a href="index.php">← Back to Home</a>
    </div>
  </div>
</div>
</body>
</html>
