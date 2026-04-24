<?php
// ============================================
// EATO - Restaurant Profile
// File: restaurant/profile.php
// ============================================
require_once '../includes/db.php';
if(!isset($_SESSION['restaurant_id'])){header("Location:../login.php");exit;}
$rid=$_SESSION['restaurant_id'];
$rest=$pdo->prepare("SELECT * FROM restaurants WHERE id=?");$rest->execute([$rid]);$rest=$rest->fetch();
$msg='';$error='';

if($_SERVER['REQUEST_METHOD']==='POST'){
    $name=trim($_POST['name']??'');$phone=trim($_POST['phone']??'');
    $address=trim($_POST['address']??'');$city=trim($_POST['city']??'');
    $desc=trim($_POST['description']??'');
    $newpw=trim($_POST['new_password']??'');$curpw=trim($_POST['current_password']??'');

    if(empty($name)||empty($phone)){$error='Name and phone are required.';}
    else{
        $logo=$rest['logo'];
        if(!empty($_FILES['logo']['name'])){
            $ext=strtolower(pathinfo($_FILES['logo']['name'],PATHINFO_EXTENSION));
            if(in_array($ext,['jpg','jpeg','png','gif','webp'])){
                $newname='rest_'.time().'.'.$ext;
                if(move_uploaded_file($_FILES['logo']['tmp_name'],'../uploads/'.$newname)) $logo=$newname;
            }
        }
        if($newpw!==''){
            if($rest['password']!==MD5($curpw)){$error='Current password is incorrect.';}
            elseif(strlen($newpw)<6){$error='New password must be at least 6 chars.';}
            else{
                $pdo->prepare("UPDATE restaurants SET name=?,phone=?,address=?,city=?,description=?,logo=?,password=? WHERE id=?")->execute([$name,$phone,$address,$city,$desc,$logo,MD5($newpw),$rid]);
                $_SESSION['restaurant_name']=$name;$msg='Profile updated!';
            }
        }else{
            $pdo->prepare("UPDATE restaurants SET name=?,phone=?,address=?,city=?,description=?,logo=? WHERE id=?")->execute([$name,$phone,$address,$city,$desc,$logo,$rid]);
            $_SESSION['restaurant_name']=$name;$msg='Profile updated!';
        }
        if(!$error){$rest=$pdo->query("SELECT * FROM restaurants WHERE id=$rid")->fetch();}
    }
}
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Restaurant Profile – Eato</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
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
.main{margin-left:240px;flex:1;padding:32px 36px;max-width:700px;}
h1{font-family:'Syne',sans-serif;font-size:1.8rem;font-weight:800;margin-bottom:24px;}
.card{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:24px;}
.card h3{font-family:'Syne',sans-serif;font-size:1rem;font-weight:700;margin-bottom:16px;padding-bottom:10px;border-bottom:1px solid var(--border);}
.row{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
.form-group{margin-bottom:13px;}
label{font-size:0.82rem;color:var(--muted);display:block;margin-bottom:6px;}
.iw{position:relative;}
.iw i{position:absolute;left:13px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:0.85rem;}
input,textarea{width:100%;background:rgba(255,255,255,0.06);border:1px solid var(--border);border-radius:10px;padding:11px 13px 11px 38px;color:var(--text);font-size:0.9rem;font-family:'DM Sans',sans-serif;outline:none;transition:border-color 0.3s;}
input[type=file]{padding:10px 13px;}
textarea{padding:11px 13px;min-height:80px;resize:vertical;}
input:focus,textarea:focus{border-color:rgba(255,71,87,0.5);}
.btn{padding:12px 28px;background:linear-gradient(135deg,var(--primary),#c0392b);color:white;border:none;border-radius:10px;font-size:0.92rem;font-weight:600;cursor:pointer;transition:all 0.3s;box-shadow:0 6px 20px rgba(255,71,87,0.3);}
.btn:hover{transform:translateY(-2px);}
.msg{background:rgba(46,213,115,0.12);border:1px solid rgba(46,213,115,0.3);color:#2ed573;padding:11px 16px;border-radius:10px;margin-bottom:18px;font-size:0.88rem;}
.err{background:rgba(255,71,87,0.12);border:1px solid rgba(255,71,87,0.3);color:#ff6b7a;padding:11px 16px;border-radius:10px;margin-bottom:18px;font-size:0.88rem;}
hr{border:none;border-top:1px solid var(--border);margin:18px 0;}
</style>
</head><body>
<aside class="sidebar">
  <div class="sidebar-logo">eato</div>
  <nav class="snav">
    <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
    <a href="menu_manage.php"><i class="fas fa-utensils"></i> Menu Management</a>
    <a href="orders.php"><i class="fas fa-box"></i> All Orders</a>
    <a href="reports.php"><i class="fas fa-chart-bar"></i> Sales Reports</a>
    <a href="profile.php" class="active"><i class="fas fa-store"></i> Profile</a>
  </nav>
  <div class="sidebar-bottom"><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></div>
</aside>
<main class="main">
  <h1>Restaurant Profile 🏪</h1>
  <?php if($msg):?><div class="msg"><i class="fas fa-check-circle"></i> <?=$msg?></div><?php endif;?>
  <?php if($error):?><div class="err"><?=$error?></div><?php endif;?>
  <div class="card">
    <h3>Business Information</h3>
    <form method="POST" enctype="multipart/form-data">
      <div class="row">
        <div class="form-group">
          <label>Restaurant Name *</label>
          <div class="iw"><i class="fas fa-store"></i>
            <input type="text" name="name" value="<?=htmlspecialchars($rest['name'])?>" required>
          </div>
        </div>
        <div class="form-group">
          <label>Phone *</label>
          <div class="iw"><i class="fas fa-phone"></i>
            <input type="text" name="phone" value="<?=htmlspecialchars($rest['phone'])?>">
          </div>
        </div>
      </div>
      <div class="row">
        <div class="form-group">
          <label>City</label>
          <div class="iw"><i class="fas fa-city"></i>
            <input type="text" name="city" value="<?=htmlspecialchars($rest['city'])?>">
          </div>
        </div>
        <div class="form-group">
          <label>Address</label>
          <div class="iw"><i class="fas fa-map-marker-alt"></i>
            <input type="text" name="address" value="<?=htmlspecialchars($rest['address'])?>">
          </div>
        </div>
      </div>
      <div class="form-group">
        <label>Description</label>
        <textarea name="description"><?=htmlspecialchars($rest['description']??'')?></textarea>
      </div>
      <div class="form-group">
        <label>Logo (leave blank to keep current)</label>
        <input type="file" name="logo" accept="image/*">
      </div>
      <hr>
      <h3 style="margin-top:0">Change Password (optional)</h3>
      <div class="row">
        <div class="form-group">
          <label>Current Password</label>
          <div class="iw"><i class="fas fa-lock"></i>
            <input type="password" name="current_password" placeholder="Current password">
          </div>
        </div>
        <div class="form-group">
          <label>New Password</label>
          <div class="iw"><i class="fas fa-lock"></i>
            <input type="password" name="new_password" placeholder="Min 6 chars">
          </div>
        </div>
      </div>
      <button type="submit" class="btn"><i class="fas fa-save"></i> Save Changes</button>
    </form>
  </div>
</main>
</body></html>
