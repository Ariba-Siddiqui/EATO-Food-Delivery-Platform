<?php
// ============================================
// EATO - Submit Review
// File: customer/review.php
// ============================================
require_once '../includes/db.php';
if (!isset($_SESSION['customer_id'])) { header("Location: ../login.php"); exit; }

$cid = $_SESSION['customer_id'];
$oid = intval($_GET['order_id'] ?? 0);

// Verify order: must be delivered and belong to this customer
$stmt = $pdo->prepare("SELECT o.*, r.name AS rname FROM orders o 
    JOIN restaurants r ON o.restaurant_id = r.id 
    WHERE o.id=? AND o.customer_id=? AND o.status='delivered'");
$stmt->execute([$oid, $cid]);
$order = $stmt->fetch();

if (!$order) { header("Location: orders.php"); exit; }

// Check existing review
$chk = $pdo->prepare("SELECT id FROM reviews WHERE order_id=? AND customer_id=?");
$chk->execute([$oid, $cid]);
$existing = $chk->fetch();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$existing) {
    $rating  = intval($_POST['rating']  ?? 0);
    $comment = trim($_POST['comment']   ?? '');
    if ($rating < 1 || $rating > 5) {
        $error = 'Please select a star rating.';
    } else {
        $ins = $pdo->prepare("INSERT INTO reviews (customer_id, restaurant_id, order_id, rating, comment) VALUES (?,?,?,?,?)");
        $ins->execute([$cid, $order['restaurant_id'], $oid, $rating, $comment]);
        header("Location: orders.php?msg=reviewed"); exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Rate Your Order – Eato</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root{--primary:#ff4757;--accent:#ffa502;--bg:#0d0d0d;--card:rgba(255,255,255,0.05);--border:rgba(255,255,255,0.08);--text:#f0f0f0;--muted:#888;}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;}
body::before{content:'';position:fixed;inset:0;z-index:-1;background:radial-gradient(ellipse 60% 60% at 50% 50%,rgba(255,71,87,0.07),transparent),#0d0d0d;}
.box{background:var(--card);border:1px solid var(--border);border-radius:24px;padding:44px 40px;width:100%;max-width:480px;text-align:center;backdrop-filter:blur(20px);box-shadow:0 30px 80px rgba(0,0,0,0.5);animation:fadeUp 0.5s ease both;}
.logo{font-family:'Syne',sans-serif;font-size:2rem;font-weight:800;background:linear-gradient(135deg,var(--primary),var(--accent));-webkit-background-clip:text;-webkit-text-fill-color:transparent;text-decoration:none;display:block;margin-bottom:24px;}
h1{font-family:'Syne',sans-serif;font-size:1.6rem;font-weight:800;margin-bottom:6px;}
.rest-name{color:var(--muted);font-size:0.9rem;margin-bottom:28px;}
.rest-name strong{color:var(--text);}
/* Star Rating */
.stars-wrap{display:flex;justify-content:center;gap:10px;margin-bottom:24px;flex-direction:row-reverse;}
.stars-wrap input[type=radio]{display:none;}
.stars-wrap label{font-size:2.8rem;cursor:pointer;transition:all 0.2s;opacity:0.3;filter:grayscale(1);}
.stars-wrap input[type=radio]:checked ~ label,
.stars-wrap label:hover,
.stars-wrap label:hover ~ label{opacity:1;filter:grayscale(0);transform:scale(1.15);}
textarea{width:100%;padding:14px 16px;background:rgba(255,255,255,0.06);border:1px solid var(--border);border-radius:12px;color:var(--text);font-size:0.92rem;font-family:'DM Sans',sans-serif;outline:none;resize:vertical;min-height:100px;transition:border-color 0.3s;text-align:left;}
textarea:focus{border-color:rgba(255,71,87,0.5);}
.btn{width:100%;padding:14px;background:linear-gradient(135deg,var(--primary),#c0392b);color:white;border:none;border-radius:12px;font-size:0.95rem;font-weight:600;cursor:pointer;font-family:'DM Sans',sans-serif;margin-top:14px;transition:all 0.3s;box-shadow:0 8px 25px rgba(255,71,87,0.3);}
.btn:hover{transform:translateY(-2px);box-shadow:0 12px 35px rgba(255,71,87,0.5);}
.skip{display:block;margin-top:14px;color:var(--muted);font-size:0.85rem;text-decoration:none;}
.skip:hover{color:var(--text);}
.error{background:rgba(255,71,87,0.12);border:1px solid rgba(255,71,87,0.3);color:#ff6b7a;padding:10px 14px;border-radius:10px;font-size:0.85rem;margin-bottom:14px;}
.already{background:rgba(46,213,115,0.1);border:1px solid rgba(46,213,115,0.3);color:#2ed573;padding:14px;border-radius:12px;margin-bottom:16px;}
@keyframes fadeUp{from{opacity:0;transform:translateY(30px)}to{opacity:1;transform:translateY(0)}}
</style>
</head>
<body>
<div class="box">
  <a href="../index.php" class="logo">eato</a>
  <h1>Rate Your Experience ⭐</h1>
  <p class="rest-name">Order #<?= $oid ?> from <strong><?= htmlspecialchars($order['rname']) ?></strong></p>

  <?php if ($existing): ?>
    <div class="already">
      <i class="fas fa-check-circle"></i> You have already reviewed this order. Thank you!
    </div>
    <a href="orders.php" class="btn" style="display:block;text-decoration:none">← Back to Orders</a>
  <?php else: ?>
    <?php if ($error): ?>
      <div class="error"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
    <?php endif; ?>

    <form method="POST">
      <!-- Star Rating (reverse order for CSS trick) -->
      <div class="stars-wrap">
        <input type="radio" name="rating" id="s5" value="5"><label for="s5">⭐</label>
        <input type="radio" name="rating" id="s4" value="4"><label for="s4">⭐</label>
        <input type="radio" name="rating" id="s3" value="3"><label for="s3">⭐</label>
        <input type="radio" name="rating" id="s2" value="2"><label for="s2">⭐</label>
        <input type="radio" name="rating" id="s1" value="1"><label for="s1">⭐</label>
      </div>

      <textarea name="comment" placeholder="Share your experience... (optional)"></textarea>
      <button type="submit" class="btn">
        <i class="fas fa-paper-plane"></i> Submit Review
      </button>
    </form>
    <a href="orders.php" class="skip">Skip for now →</a>
  <?php endif; ?>
</div>
</body>
</html>
