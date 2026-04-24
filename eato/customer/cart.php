<?php
// ============================================
// EATO - Cart Page
// File: customer/cart.php
// ============================================
require_once '../includes/db.php';
if (!isset($_SESSION['customer_id'])) { header("Location: ../login.php"); exit; }

// Remove single item
if (isset($_GET['remove'])) {
    unset($_SESSION['cart'][intval($_GET['remove'])]);
    if (empty($_SESSION['cart'])) unset($_SESSION['cart_restaurant']);
    header("Location: cart.php"); exit;
}
// Update quantities
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    foreach ($_POST['qty'] as $iid => $qty) {
        $qty = intval($qty);
        if ($qty <= 0) unset($_SESSION['cart'][intval($iid)]);
        else $_SESSION['cart'][intval($iid)] = $qty;
    }
    if (empty($_SESSION['cart'])) unset($_SESSION['cart_restaurant']);
    header("Location: cart.php"); exit;
}
// Clear cart
if (isset($_GET['clear'])) {
    unset($_SESSION['cart'], $_SESSION['cart_restaurant']);
    header("Location: cart.php"); exit;
}

$cart  = $_SESSION['cart'] ?? [];
$rid   = $_SESSION['cart_restaurant'] ?? 0;
$items = [];
$total = 0;

if (!empty($cart) && $rid) {
    foreach ($cart as $iid => $qty) {
        $stmt = $pdo->prepare("SELECT * FROM menu_items WHERE id = ? AND is_deleted = 0");
        $stmt->execute([$iid]);
        $item = $stmt->fetch();
        if ($item) {
            $item['qty']      = $qty;
            $item['subtotal'] = $item['price'] * $qty;
            $total           += $item['subtotal'];
            $items[]          = $item;
        }
    }
}

$rest = null;
if ($rid) {
    $rs = $pdo->prepare("SELECT * FROM restaurants WHERE id = ?");
    $rs->execute([$rid]); $rest = $rs->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Your Cart – Eato</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root{--primary:#ff4757;--accent:#ffa502;--bg:#0d0d0d;--card:rgba(255,255,255,0.04);--border:rgba(255,255,255,0.08);--text:#f0f0f0;--muted:#888;}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);min-height:100vh;}
body::before{content:'';position:fixed;inset:0;z-index:-1;background:radial-gradient(ellipse 60% 40% at 30% 0%,rgba(255,71,87,0.08),transparent),#0d0d0d;}
nav{position:sticky;top:0;z-index:99;backdrop-filter:blur(20px);background:rgba(13,13,13,0.9);border-bottom:1px solid var(--border);padding:0 5%;display:flex;align-items:center;justify-content:space-between;height:65px;}
.nav-logo{font-family:'Syne',sans-serif;font-size:1.8rem;font-weight:800;background:linear-gradient(135deg,var(--primary),var(--accent));-webkit-background-clip:text;-webkit-text-fill-color:transparent;text-decoration:none;}
.nav-link{color:var(--muted);text-decoration:none;font-size:0.88rem;transition:color 0.2s;}
.nav-link:hover{color:var(--text);}
.main{max-width:1000px;margin:40px auto;padding:0 5%;}
h1{font-family:'Syne',sans-serif;font-size:2rem;font-weight:800;margin-bottom:28px;}
.layout{display:grid;grid-template-columns:1fr 340px;gap:24px;}
/* Cart Box */
.cart-box{background:var(--card);border:1px solid var(--border);border-radius:20px;overflow:hidden;}
.cart-head{padding:18px 22px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;}
.cart-head h3{font-family:'Syne',sans-serif;font-size:1rem;font-weight:700;}
.clear-btn{color:rgba(255,71,87,0.7);font-size:0.82rem;text-decoration:none;transition:color 0.2s;}
.clear-btn:hover{color:var(--primary);}
.cart-item{padding:16px 22px;display:flex;align-items:center;gap:16px;border-bottom:1px solid rgba(255,255,255,0.04);transition:background 0.2s;}
.cart-item:hover{background:rgba(255,255,255,0.02);}
.item-img{width:60px;height:60px;border-radius:12px;background:linear-gradient(135deg,#1a1a1a,#252525);display:flex;align-items:center;justify-content:center;font-size:1.6rem;flex-shrink:0;}
.item-info{flex:1;}
.item-name{font-weight:600;font-size:0.95rem;margin-bottom:4px;}
.item-price{font-size:0.82rem;color:var(--muted);}
.qty-wrap{display:flex;align-items:center;gap:8px;}
.qty-btn{width:28px;height:28px;background:rgba(255,255,255,0.08);border:1px solid var(--border);border-radius:6px;color:var(--text);font-size:0.9rem;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all 0.2s;text-decoration:none;}
.qty-btn:hover{background:rgba(255,71,87,0.2);border-color:var(--primary);color:var(--primary);}
.qty-input{width:44px;text-align:center;background:rgba(255,255,255,0.06);border:1px solid var(--border);border-radius:8px;padding:4px;color:var(--text);font-size:0.9rem;font-family:'DM Sans',sans-serif;}
.item-subtotal{font-family:'Syne',sans-serif;font-size:1rem;font-weight:700;color:var(--primary);white-space:nowrap;}
.remove-link{color:rgba(255,71,87,0.5);font-size:0.78rem;text-decoration:none;display:block;margin-top:5px;transition:color 0.2s;}
.remove-link:hover{color:var(--primary);}
.update-btn{width:100%;padding:12px;background:rgba(255,255,255,0.06);border:1px solid var(--border);border-radius:0;color:var(--muted);font-size:0.85rem;cursor:pointer;font-family:'DM Sans',sans-serif;transition:all 0.2s;}
.update-btn:hover{background:rgba(255,255,255,0.1);color:var(--text);}
/* Summary */
.summary{background:var(--card);border:1px solid var(--border);border-radius:20px;padding:24px;position:sticky;top:80px;}
.summary h3{font-family:'Syne',sans-serif;font-size:1.1rem;font-weight:700;margin-bottom:18px;padding-bottom:12px;border-bottom:1px solid var(--border);}
.sum-row{display:flex;justify-content:space-between;font-size:0.85rem;color:var(--muted);margin-bottom:10px;}
.sum-row span:last-child{color:var(--text);}
.sum-total{display:flex;justify-content:space-between;font-family:'Syne',sans-serif;font-size:1.2rem;font-weight:800;padding-top:14px;margin-top:6px;border-top:2px solid var(--border);}
.sum-total .price{color:var(--primary);}
.cod-note{background:rgba(255,165,2,0.1);border:1px solid rgba(255,165,2,0.25);color:var(--accent);padding:10px 14px;border-radius:10px;font-size:0.82rem;margin:16px 0;display:flex;align-items:center;gap:8px;}
.btn-checkout{display:block;width:100%;padding:14px;background:linear-gradient(135deg,var(--primary),#c0392b);color:white;border:none;border-radius:12px;font-size:0.95rem;font-weight:600;cursor:pointer;text-decoration:none;text-align:center;margin-top:14px;transition:all 0.3s;box-shadow:0 8px 25px rgba(255,71,87,0.3);}
.btn-checkout:hover{transform:translateY(-2px);box-shadow:0 12px 35px rgba(255,71,87,0.5);}
.add-more{display:block;text-align:center;margin-top:12px;color:var(--muted);font-size:0.83rem;text-decoration:none;}
.add-more:hover{color:var(--primary);}
/* Empty state */
.empty{text-align:center;padding:80px 20px;}
.empty-icon{font-size:5rem;display:block;margin-bottom:16px;opacity:0.5;}
.empty h2{font-family:'Syne',sans-serif;font-size:1.5rem;margin-bottom:8px;}
.empty p{color:var(--muted);margin-bottom:24px;}
.btn-browse{display:inline-block;padding:12px 28px;background:linear-gradient(135deg,var(--primary),#c0392b);color:white;border-radius:50px;text-decoration:none;font-weight:600;transition:all 0.3s;}
.btn-browse:hover{transform:scale(1.05);}
@media(max-width:680px){.layout{grid-template-columns:1fr;}.summary{position:static;}}
</style>
</head>
<body>
<nav>
  <a href="../index.php" class="nav-logo">eato</a>
  <a href="dashboard.php" class="nav-link"><i class="fas fa-home"></i> Dashboard</a>
</nav>

<div class="main">
  <h1>Your Cart 🛒</h1>

  <?php if (empty($items)): ?>
    <div class="empty">
      <span class="empty-icon">🛒</span>
      <h2>Your cart is empty</h2>
      <p>Add some delicious items from a restaurant to get started!</p>
      <a href="../index.php" class="btn-browse">Browse Restaurants</a>
    </div>

  <?php else: ?>
    <div class="layout">
      <!-- CART ITEMS -->
      <div>
        <form method="POST">
          <div class="cart-box">
            <div class="cart-head">
              <h3>
                <i class="fas fa-store" style="color:var(--primary)"></i>
                <?= $rest ? htmlspecialchars($rest['name']) : 'Your Order' ?>
              </h3>
              <a href="cart.php?clear=1" class="clear-btn" onclick="return confirm('Clear entire cart?')">
                <i class="fas fa-trash"></i> Clear All
              </a>
            </div>

            <?php foreach ($items as $item): ?>
              <div class="cart-item">
                <div class="item-img">🍲</div>
                <div class="item-info">
                  <div class="item-name"><?= htmlspecialchars($item['name']) ?></div>
                  <div class="item-price">Rs. <?= number_format($item['price']) ?> each</div>
                  <a href="cart.php?remove=<?= $item['id'] ?>" class="remove-link">
                    <i class="fas fa-times"></i> Remove
                  </a>
                </div>
                <div class="qty-wrap">
                  <input type="number" name="qty[<?= $item['id'] ?>]"
                         value="<?= $item['qty'] ?>" min="0" max="20"
                         class="qty-input">
                </div>
                <div class="item-subtotal">Rs. <?= number_format($item['subtotal']) ?></div>
              </div>
            <?php endforeach; ?>

            <button type="submit" name="update_cart" class="update-btn">
              <i class="fas fa-sync-alt"></i> Update Cart
            </button>
          </div>
        </form>
      </div>

      <!-- ORDER SUMMARY -->
      <div>
        <div class="summary">
          <h3>Order Summary</h3>
          <?php foreach ($items as $item): ?>
            <div class="sum-row">
              <span><?= htmlspecialchars($item['name']) ?> ×<?= $item['qty'] ?></span>
              <span>Rs. <?= number_format($item['subtotal']) ?></span>
            </div>
          <?php endforeach; ?>
          <div class="sum-total">
            <span>Total</span>
            <span class="price">Rs. <?= number_format($total) ?></span>
          </div>
          <div class="cod-note">
            <i class="fas fa-money-bill-wave"></i> Cash on Delivery only
          </div>
          <a href="checkout.php" class="btn-checkout">
            Proceed to Checkout <i class="fas fa-arrow-right"></i>
          </a>
          <a href="<?= $rid ? "menu.php?restaurant_id=$rid" : '../index.php' ?>" class="add-more">
            + Add more items
          </a>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>
</body>
</html>
