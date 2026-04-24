<?php
session_start();
include 'includes/db.php';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$city   = isset($_GET['city'])   ? trim($_GET['city'])   : '';
$sql = "SELECT r.*, COALESCE(AVG(rv.rating),0) AS avg_rating, COUNT(DISTINCT rv.id) AS total_reviews
        FROM restaurants r LEFT JOIN reviews rv ON rv.restaurant_id = r.id
        WHERE r.status = 'approved'";
if ($search) $sql .= " AND r.name LIKE '%" . mysqli_real_escape_string($conn, $search) . "%'";
if ($city)   $sql .= " AND r.city LIKE '%" . mysqli_real_escape_string($conn, $city) . "%'";
$sql .= " GROUP BY r.id ORDER BY avg_rating DESC";
$result = mysqli_query($conn, $sql);
$cities_res = mysqli_query($conn, "SELECT DISTINCT city FROM restaurants WHERE status='approved' ORDER BY city");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Eato — Food Delivered Fast</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--orange:#FF5A1F;--orange2:#FF8C42;--dark:#0D0D0D;--card:#161616;--text:#F5F0EB;--muted:#888;--border:rgba(255,255,255,.07);--radius:18px;--grad:linear-gradient(135deg,#FF5A1F,#FF8C42)}
*{margin:0;padding:0;box-sizing:border-box}
body{background:var(--dark);color:var(--text);font-family:'DM Sans',sans-serif;overflow-x:hidden}
nav{position:fixed;top:0;left:0;right:0;z-index:100;padding:18px 5%;display:flex;align-items:center;justify-content:space-between;backdrop-filter:blur(20px);background:rgba(13,13,13,.85);border-bottom:1px solid var(--border)}
.logo{font-family:'Syne',sans-serif;font-size:28px;font-weight:800;background:var(--grad);-webkit-background-clip:text;-webkit-text-fill-color:transparent}
.nav-links{display:flex;gap:8px;align-items:center}
.nav-links a{color:var(--muted);text-decoration:none;font-size:15px;padding:8px 16px;border-radius:50px;transition:.3s}
.nav-links a:hover{color:var(--text);background:rgba(255,255,255,.06)}
.btn-nav{background:var(--grad)!important;color:#fff!important;font-weight:600}
.hero{min-height:100vh;display:flex;align-items:center;justify-content:center;position:relative;padding:120px 5% 80px;overflow:hidden}
.hero-bg{position:absolute;inset:0;background:radial-gradient(ellipse 80% 60% at 50% 0%,rgba(255,90,31,.18),transparent 70%)}
.hero-orb{position:absolute;width:600px;height:600px;border-radius:50%;background:radial-gradient(circle,rgba(255,90,31,.12),transparent 70%);top:-100px;right:-100px;animation:pulse 6s ease-in-out infinite}
@keyframes pulse{0%,100%{transform:scale(1)}50%{transform:scale(1.1)}}
.hero-content{text-align:center;max-width:800px;position:relative;z-index:1}
.hero-badge{display:inline-block;background:rgba(255,90,31,.15);border:1px solid rgba(255,90,31,.3);color:var(--orange);font-size:13px;font-weight:600;padding:6px 18px;border-radius:50px;margin-bottom:28px;letter-spacing:.5px}
.hero h1{font-family:'Syne',sans-serif;font-size:clamp(48px,7vw,88px);font-weight:800;line-height:1.05;margin-bottom:24px}
.hero h1 span{background:var(--grad);-webkit-background-clip:text;-webkit-text-fill-color:transparent}
.hero p{font-size:18px;color:var(--muted);max-width:480px;margin:0 auto 40px;line-height:1.7}
.search-form{display:flex;gap:10px;max-width:640px;margin:0 auto;flex-wrap:wrap;justify-content:center}
.search-wrap{flex:1;min-width:200px;position:relative}
.search-wrap input,.search-wrap select{width:100%;padding:16px 20px 16px 50px;background:rgba(255,255,255,.06);border:1px solid var(--border);border-radius:14px;color:var(--text);font-size:15px;font-family:'DM Sans',sans-serif;outline:none;transition:.3s}
.search-wrap input:focus,.search-wrap select:focus{border-color:var(--orange);background:rgba(255,90,31,.08)}
.search-wrap select option{background:#1a1a1a;color:var(--text)}
.search-icon{position:absolute;left:16px;top:50%;transform:translateY(-50%);font-size:18px;opacity:.5}
.btn-search{padding:16px 32px;background:var(--grad);border:none;border-radius:14px;color:#fff;font-size:16px;font-weight:600;cursor:pointer;transition:.3s;white-space:nowrap;font-family:'DM Sans',sans-serif}
.btn-search:hover{transform:translateY(-2px);box-shadow:0 8px 30px rgba(255,90,31,.35)}
.stats{display:flex;justify-content:center;gap:48px;margin-top:60px;flex-wrap:wrap}
.stat{text-align:center}
.stat-num{font-family:'Syne',sans-serif;font-size:32px;font-weight:800;background:var(--grad);-webkit-background-clip:text;-webkit-text-fill-color:transparent}
.stat-lbl{font-size:13px;color:var(--muted);margin-top:2px}
.section{padding:80px 5%}
.section-title{font-family:'Syne',sans-serif;font-size:36px;font-weight:800;margin-bottom:8px}
.section-sub{color:var(--muted);margin-bottom:40px;font-size:16px}
.cards-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:24px}
.card{background:var(--card);border-radius:var(--radius);border:1px solid var(--border);overflow:hidden;transition:.4s;cursor:pointer;text-decoration:none;color:var(--text);display:block}
.card:hover{transform:translateY(-8px) scale(1.01);border-color:rgba(255,90,31,.3);box-shadow:0 24px 60px rgba(0,0,0,.5)}
.card-img{width:100%;height:200px;object-fit:cover;display:block}
.card-img-placeholder{width:100%;height:200px;display:flex;align-items:center;justify-content:center;font-size:64px;background:linear-gradient(135deg,#1a1a1a,#2a2a2a)}
.card-body{padding:20px}
.card-name{font-family:'Syne',sans-serif;font-size:20px;font-weight:700;margin-bottom:6px}
.card-city{font-size:14px;color:var(--muted);margin-bottom:14px}
.card-footer{display:flex;align-items:center;justify-content:space-between}
.stars{color:#FFB800;font-size:14px;font-weight:600}
.badge-free{background:rgba(255,90,31,.15);color:var(--orange);font-size:12px;font-weight:600;padding:4px 12px;border-radius:50px;border:1px solid rgba(255,90,31,.25)}
.floaties{position:absolute;inset:0;pointer-events:none;overflow:hidden}
.floaty{position:absolute;border-radius:50%;opacity:.06;animation:floatUp linear infinite}
@keyframes floatUp{0%{transform:translateY(100vh) rotate(0deg)}100%{transform:translateY(-200px) rotate(360deg)}}
.steps{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:24px}
.step{background:var(--card);border:1px solid var(--border);border-radius:var(--radius);padding:32px 24px;position:relative;overflow:hidden;transition:.3s}
.step:hover{border-color:rgba(255,90,31,.3);transform:translateY(-4px)}
.step-num{font-family:'Syne',sans-serif;font-size:72px;font-weight:800;color:rgba(255,90,31,.08);position:absolute;top:-8px;right:16px;line-height:1}
.step-icon{font-size:36px;margin-bottom:16px;display:block}
.step-title{font-family:'Syne',sans-serif;font-size:18px;font-weight:700;margin-bottom:8px}
.step-desc{font-size:14px;color:var(--muted);line-height:1.6}
.empty{text-align:center;padding:80px 20px;color:var(--muted)}
.empty-icon{font-size:64px;display:block;margin-bottom:16px;opacity:.4}
.empty h3{font-family:'Syne',sans-serif;font-size:24px;color:var(--text);margin-bottom:8px}
footer{border-top:1px solid var(--border);padding:40px 5%;text-align:center;color:var(--muted);font-size:14px}
footer .logo-f{font-family:'Syne',sans-serif;font-size:22px;font-weight:800;background:var(--grad);-webkit-background-clip:text;-webkit-text-fill-color:transparent;display:block;margin-bottom:8px}
</style>
</head>
<body>
<nav>
  <div class="logo">🍽 Eato</div>
  <div class="nav-links">
    <a href="index.php">Home</a>
    <?php if(isset($_SESSION['customer_id'])): ?>
      <a href="customer/dashboard.php">My Orders</a>
      <a href="customer/logout.php">Logout</a>
    <?php else: ?>
      <a href="login.php">Login</a>
      <a href="register.php" class="btn-nav">Sign Up</a>
    <?php endif; ?>
    <a href="restaurant/login.php" style="font-size:13px;color:var(--muted)">Restaurant Login</a>
  </div>
</nav>
<section class="hero">
  <div class="hero-bg"></div>
  <div class="hero-orb"></div>
  <div class="floaties">
    <div class="floaty" style="width:80px;height:80px;background:#FF5A1F;left:10%;animation-duration:15s"></div>
    <div class="floaty" style="width:120px;height:120px;background:#FF8C42;left:70%;animation-duration:20s;animation-delay:5s"></div>
    <div class="floaty" style="width:60px;height:60px;background:#FF5A1F;left:40%;animation-duration:12s;animation-delay:2s"></div>
    <div class="floaty" style="width:200px;height:200px;background:#FF8C42;left:85%;animation-duration:25s;animation-delay:8s"></div>
  </div>
  <div class="hero-content">
    <span class="hero-badge">✦ Pakistan's Finest Food Platform</span>
    <h1>Hungry? <span>Order</span><br>in Minutes</h1>
    <p>Discover top-rated local restaurants and get fresh food delivered straight to your door.</p>
    <form class="search-form" method="GET" action="index.php">
      <div class="search-wrap">
        <span class="search-icon">🔍</span>
        <input type="text" name="search" placeholder="Search restaurants..." value="<?= htmlspecialchars($search) ?>">
      </div>
      <div class="search-wrap" style="max-width:180px">
        <span class="search-icon">📍</span>
        <select name="city">
          <option value="">All Cities</option>
          <?php while($c = mysqli_fetch_assoc($cities_res)): ?>
            <option value="<?= htmlspecialchars($c['city']) ?>" <?= ($city==$c['city'])?'selected':'' ?>><?= htmlspecialchars($c['city']) ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <button class="btn-search" type="submit">Find Food 🍕</button>
    </form>
    <div class="stats">
      <div class="stat"><div class="stat-num">50+</div><div class="stat-lbl">Restaurants</div></div>
      <div class="stat"><div class="stat-num">1000+</div><div class="stat-lbl">Happy Customers</div></div>
      <div class="stat"><div class="stat-num">30 min</div><div class="stat-lbl">Avg Delivery</div></div>
    </div>
  </div>
</section>
<section class="section">
  <h2 class="section-title">How It Works</h2>
  <p class="section-sub">3 easy steps to get your food</p>
  <div class="steps">
    <div class="step"><span class="step-num">1</span><span class="step-icon">🔍</span><div class="step-title">Browse Restaurants</div><div class="step-desc">Search by name or filter by your city to find your favorite cuisine.</div></div>
    <div class="step"><span class="step-num">2</span><span class="step-icon">🛒</span><div class="step-title">Add to Cart</div><div class="step-desc">Pick your favorite items, check prices and images, build your perfect meal.</div></div>
    <div class="step"><span class="step-num">3</span><span class="step-icon">🚀</span><div class="step-title">Fast Delivery</div><div class="step-desc">Place order with Cash on Delivery and track it live in your dashboard.</div></div>
  </div>
</section>
<section class="section" style="padding-top:0">
  <h2 class="section-title"><?= ($search||$city)?'Search Results':'Top Restaurants' ?></h2>
  <p class="section-sub"><?= ($search||$city)?'Showing results for your search':'Highest rated restaurants near you' ?></p>
  <?php if(mysqli_num_rows($result)>0): ?>
  <div class="cards-grid">
    <?php while($r=mysqli_fetch_assoc($result)): ?>
    <a href="customer/menu.php?restaurant_id=<?= $r['id'] ?>" class="card">
      <?php if($r['logo']&&file_exists('uploads/'.$r['logo'])): ?>
        <img src="uploads/<?= htmlspecialchars($r['logo']) ?>" class="card-img" alt="">
      <?php else: ?><div class="card-img-placeholder">🍽</div><?php endif; ?>
      <div class="card-body">
        <div class="card-name"><?= htmlspecialchars($r['name']) ?></div>
        <div class="card-city">📍 <?= htmlspecialchars($r['city']) ?></div>
        <div class="card-footer">
          <div class="stars">⭐ <?= number_format($r['avg_rating'],1) ?> <span style="color:var(--muted);font-weight:400">(<?= $r['total_reviews'] ?>)</span></div>
          <span class="badge-free">COD Available</span>
        </div>
      </div>
    </a>
    <?php endwhile; ?>
  </div>
  <?php else: ?>
  <div class="empty"><span class="empty-icon">🍽</span><h3>No Restaurants Found</h3><p>Try a different search or city</p></div>
  <?php endif; ?>
</section>
<footer><span class="logo-f">Eato</span>&copy; <?= date('Y') ?> Eato — CS619 Project, Virtual University of Pakistan</footer>
</body>
</html>
