<?php
session_start();
include '../includes/db.php';
$rid = intval($_GET['restaurant_id']??0);
$rest = mysqli_fetch_assoc(mysqli_query($conn,"SELECT r.*,COALESCE(AVG(rv.rating),0) AS avg_rating FROM restaurants r LEFT JOIN reviews rv ON rv.restaurant_id=r.id WHERE r.id=$rid AND r.status='approved' GROUP BY r.id"));
if(!$rest){ header("Location: ../index.php"); exit; }

// Cart logic
if($_SERVER['REQUEST_METHOD']=='POST' && isset($_POST['item_id'])){
    $iid = intval($_POST['item_id']);
    $qty = max(1,intval($_POST['qty']??1));
    if(!isset($_SESSION['cart'])) $_SESSION['cart']=[];
    if(!isset($_SESSION['cart_restaurant'])) $_SESSION['cart_restaurant']=$rid;
    if($_SESSION['cart_restaurant']!=$rid){ $_SESSION['cart']=[]; $_SESSION['cart_restaurant']=$rid; }
    $_SESSION['cart'][$iid] = ($_SESSION['cart'][$iid]??0) + $qty;
    header("Location: menu.php?restaurant_id=$rid&added=1"); exit;
}

// Fetch menu by category
$items_res = mysqli_query($conn,"SELECT * FROM menu_items WHERE restaurant_id=$rid AND is_available=1 ORDER BY category,name");
$menu=[];
while($i=mysqli_fetch_assoc($items_res)) $menu[$i['category']??'Other'][]=$i;
$cart_count = array_sum($_SESSION['cart']??[]);
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= htmlspecialchars($rest['name']) ?> — Eato</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--orange:#FF5A1F;--dark:#0D0D0D;--card:#161616;--text:#F5F0EB;--muted:#888;--border:rgba(255,255,255,.07);--grad:linear-gradient(135deg,#FF5A1F,#FF8C42)}
*{margin:0;padding:0;box-sizing:border-box}
body{background:var(--dark);color:var(--text);font-family:'DM Sans',sans-serif}
nav{position:fixed;top:0;left:0;right:0;z-index:100;padding:16px 5%;display:flex;align-items:center;justify-content:space-between;backdrop-filter:blur(20px);background:rgba(13,13,13,.9);border-bottom:1px solid var(--border)}
.logo{font-family:'Syne',sans-serif;font-size:22px;font-weight:800;background:var(--grad);-webkit-background-clip:text;-webkit-text-fill-color:transparent;text-decoration:none}
.nav-right{display:flex;gap:12px;align-items:center}
.nav-right a{color:var(--muted);text-decoration:none;font-size:14px;transition:.2s}
.nav-right a:hover{color:var(--text)}
.cart-btn{background:var(--grad);color:#fff!important;padding:8px 18px;border-radius:50px;font-weight:600;position:relative}
.cart-badge{position:absolute;top:-6px;right:-6px;background:#fff;color:var(--orange);border-radius:50%;width:18px;height:18px;font-size:11px;font-weight:700;display:flex;align-items:center;justify-content:center}
/* HERO */
.rest-hero{margin-top:60px;padding:40px 5%;background:linear-gradient(135deg,rgba(255,90,31,.12),rgba(255,140,66,.06));border-bottom:1px solid var(--border);display:flex;align-items:center;gap:28px}
.rest-logo{width:90px;height:90px;border-radius:18px;object-fit:cover;background:var(--card);border:2px solid var(--border);display:flex;align-items:center;justify-content:center;font-size:40px;flex-shrink:0}
.rest-name{font-family:'Syne',sans-serif;font-size:32px;font-weight:800;margin-bottom:6px}
.rest-meta{display:flex;gap:20px;color:var(--muted);font-size:14px;flex-wrap:wrap}
.rest-meta span{display:flex;align-items:center;gap:5px}
/* TOAST */
.toast{position:fixed;bottom:24px;right:24px;background:var(--grad);color:#fff;padding:14px 24px;border-radius:14px;font-weight:600;font-size:14px;z-index:999;animation:slideUp .3s ease;box-shadow:0 8px 30px rgba(255,90,31,.3)}
@keyframes slideUp{from{transform:translateY(20px);opacity:0}to{transform:translateY(0);opacity:1}}
/* MENU */
.menu-wrap{padding:40px 5%}
.category-title{font-family:'Syne',sans-serif;font-size:22px;font-weight:700;margin:32px 0 16px;padding-bottom:8px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px}
.items-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:18px}
.item-card{background:var(--card);border:1px solid var(--border);border-radius:18px;overflow:hidden;transition:.3s}
.item-card:hover{border-color:rgba(255,90,31,.25);transform:translateY(-4px)}
.item-img{width:100%;height:170px;object-fit:cover;display:block}
.item-img-ph{width:100%;height:170px;display:flex;align-items:center;justify-content:center;font-size:48px;background:linear-gradient(135deg,#1a1a1a,#252525)}
.item-body{padding:16px}
.item-name{font-family:'Syne',sans-serif;font-size:17px;font-weight:700;margin-bottom:4px}
.item-desc{font-size:13px;color:var(--muted);line-height:1.5;margin-bottom:12px;min-height:38px}
.item-footer{display:flex;align-items:center;justify-content:space-between}
.item-price{font-family:'Syne',sans-serif;font-size:20px;font-weight:800;background:var(--grad);-webkit-background-clip:text;-webkit-text-fill-color:transparent}
.add-form{display:flex;align-items:center;gap:8px}
.qty-input{width:52px;padding:8px;background:rgba(255,255,255,.06);border:1px solid var(--border);border-radius:10px;color:var(--text);font-size:14px;text-align:center;outline:none}
.btn-add{padding:8px 16px;background:var(--grad);border:none;border-radius:10px;color:#fff;font-size:13px;font-weight:600;cursor:pointer;font-family:'DM Sans',sans-serif;transition:.2s}
.btn-add:hover{transform:scale(1.05)}
.empty{text-align:center;padding:80px;color:var(--muted)}
</style>
</head><body>
<nav>
  <a href="../index.php" class="logo">🍽 Eato</a>
  <div class="nav-right">
    <a href="../index.php">← Back</a>
    <?php if(isset($_SESSION['customer_id'])): ?>
      <a href="cart.php" class="cart-btn">🛒 Cart <?php if($cart_count>0): ?><span class="cart-badge"><?= $cart_count ?></span><?php endif; ?></a>
    <?php else: ?>
      <a href="../login.php">Login to Order</a>
    <?php endif; ?>
  </div>
</nav>

<div class="rest-hero">
  <?php if($rest['logo']&&file_exists('../uploads/'.$rest['logo'])): ?>
    <img src="../uploads/<?= htmlspecialchars($rest['logo']) ?>" class="rest-logo" alt="">
  <?php else: ?><div class="rest-logo">🍽</div><?php endif; ?>
  <div>
    <div class="rest-name"><?= htmlspecialchars($rest['name']) ?></div>
    <div class="rest-meta">
      <span>📍 <?= htmlspecialchars($rest['city']) ?></span>
      <span>⭐ <?= number_format($rest['avg_rating'],1) ?> Rating</span>
      <span>📞 <?= htmlspecialchars($rest['contact']) ?></span>
      <span style="color:#4ade80">💵 Cash on Delivery</span>
    </div>
  </div>
</div>

<div class="menu-wrap">
  <?php if(empty($menu)): ?>
    <div class="empty">🍽 Menu not available yet</div>
  <?php else: foreach($menu as $cat=>$items): ?>
    <div class="category-title">🍴 <?= htmlspecialchars($cat) ?></div>
    <div class="items-grid">
      <?php foreach($items as $item): ?>
      <div class="item-card">
        <?php if($item['image']&&file_exists('../uploads/'.$item['image'])): ?>
          <img src="../uploads/<?= htmlspecialchars($item['image']) ?>" class="item-img" alt="">
        <?php else: ?><div class="item-img-ph">🍲</div><?php endif; ?>
        <div class="item-body">
          <div class="item-name"><?= htmlspecialchars($item['name']) ?></div>
          <div class="item-desc"><?= htmlspecialchars($item['description']?:'Fresh and delicious') ?></div>
          <div class="item-footer">
            <div class="item-price">Rs <?= number_format($item['price']) ?></div>
            <?php if(isset($_SESSION['customer_id'])): ?>
            <form class="add-form" method="POST">
              <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
              <input type="number" name="qty" value="1" min="1" max="10" class="qty-input">
              <button class="btn-add" type="submit">Add +</button>
            </form>
            <?php else: ?>
              <a href="../login.php" style="color:var(--orange);font-size:13px;font-weight:600;text-decoration:none">Login to Order</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; endif; ?>
</div>

<?php if(isset($_GET['added'])): ?>
<div class="toast" id="toast">✅ Item added to cart! <a href="cart.php" style="color:#fff;margin-left:8px">View Cart →</a></div>
<script>setTimeout(()=>document.getElementById('toast')?.remove(),3000)</script>
<?php endif; ?>
</body></html>
