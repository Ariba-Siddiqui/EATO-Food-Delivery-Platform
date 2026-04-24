<?php
session_start();
if(!isset($_SESSION['restaurant_id'])){ header("Location: login.php"); exit; }
include '../includes/db.php';
$rid = intval($_SESSION['restaurant_id']);
$msg='';

// Delete
if(isset($_GET['delete'])){
    $iid=intval($_GET['delete']);
    mysqli_query($conn,"DELETE FROM menu_items WHERE id=$iid AND restaurant_id=$rid");
    header("Location: menu_manage.php?deleted=1"); exit;
}
// Toggle availability
if(isset($_GET['toggle'])){
    $iid=intval($_GET['toggle']);
    mysqli_query($conn,"UPDATE menu_items SET is_available=1-is_available WHERE id=$iid AND restaurant_id=$rid");
    header("Location: menu_manage.php"); exit;
}
// Add / Edit
if($_SERVER['REQUEST_METHOD']=='POST'){
    $iid=intval($_POST['item_id']??0);
    $name=trim($_POST['name']); $desc=trim($_POST['description']); $price=floatval($_POST['price']); $cat=trim($_POST['category']);
    $image=''; 
    if(!empty($_FILES['image']['name'])){ $ext=pathinfo($_FILES['image']['name'],PATHINFO_EXTENSION); $image='item_'.time().'.'.$ext; move_uploaded_file($_FILES['image']['tmp_name'],'../uploads/'.$image); }
    if($iid){
        $sql="UPDATE menu_items SET name='".mysqli_real_escape_string($conn,$name)."',description='".mysqli_real_escape_string($conn,$desc)."',price=$price,category='".mysqli_real_escape_string($conn,$cat)."'".($image?",image='$image'":'')." WHERE id=$iid AND restaurant_id=$rid";
    } else {
        $sql="INSERT INTO menu_items (restaurant_id,name,description,price,category,image) VALUES ($rid,'".mysqli_real_escape_string($conn,$name)."','".mysqli_real_escape_string($conn,$desc)."',$price,'".mysqli_real_escape_string($conn,$cat)."','$image')";
    }
    mysqli_query($conn,$sql);
    header("Location: menu_manage.php?saved=1"); exit;
}
$items_res = mysqli_query($conn,"SELECT * FROM menu_items WHERE restaurant_id=$rid ORDER BY category,name");
// Edit mode
$edit_item=null;
if(isset($_GET['edit'])) $edit_item=mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM menu_items WHERE id=".intval($_GET['edit'])." AND restaurant_id=$rid"));
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Menu Management — Eato</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--orange:#FF5A1F;--dark:#0D0D0D;--card:#161616;--text:#F5F0EB;--muted:#888;--border:rgba(255,255,255,.07);--grad:linear-gradient(135deg,#FF5A1F,#FF8C42)}
*{margin:0;padding:0;box-sizing:border-box}
body{background:var(--dark);color:var(--text);font-family:'DM Sans',sans-serif;display:flex;min-height:100vh}
.sidebar{width:240px;min-height:100vh;background:var(--card);border-right:1px solid var(--border);padding:28px 20px;display:flex;flex-direction:column;gap:4px;position:fixed;top:0;left:0}
.logo{font-family:'Syne',sans-serif;font-size:22px;font-weight:800;background:var(--grad);-webkit-background-clip:text;-webkit-text-fill-color:transparent;text-decoration:none;display:block;margin-bottom:8px}
.rest-badge{background:rgba(255,90,31,.1);border:1px solid rgba(255,90,31,.2);border-radius:12px;padding:10px 14px;margin-bottom:20px;font-size:13px;font-weight:600;color:var(--orange)}
.nav-item{display:flex;align-items:center;gap:10px;padding:12px 14px;border-radius:12px;color:var(--muted);text-decoration:none;font-size:14px;font-weight:500;transition:.2s}
.nav-item:hover,.nav-item.active{background:rgba(255,255,255,.06);color:var(--text)}
.nav-item.active{color:var(--orange)}
.main{margin-left:240px;flex:1;padding:40px;display:grid;grid-template-columns:1fr 380px;gap:28px;align-items:start}
.page-title{font-family:'Syne',sans-serif;font-size:24px;font-weight:800;margin-bottom:20px;grid-column:1/-1}
.card{background:var(--card);border:1px solid var(--border);border-radius:18px;padding:24px}
.card h3{font-family:'Syne',sans-serif;font-size:18px;font-weight:700;margin-bottom:18px}
.field{margin-bottom:15px}
label{display:block;font-size:12px;font-weight:600;color:var(--muted);margin-bottom:7px;text-transform:uppercase;letter-spacing:.3px}
input,textarea,select{width:100%;padding:12px 14px;background:rgba(255,255,255,.05);border:1px solid var(--border);border-radius:10px;color:var(--text);font-size:14px;font-family:'DM Sans',sans-serif;outline:none;transition:.3s}
input:focus,textarea:focus,select:focus{border-color:var(--orange)}
select option{background:#1a1a1a}
.btn{padding:13px 22px;background:var(--grad);border:none;border-radius:12px;color:#fff;font-size:14px;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;transition:.3s}
.btn-full{width:100%}
.btn:hover{transform:translateY(-1px)}
.item-row{display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid var(--border)}
.item-row:last-child{border:none}
.item-thumb{width:50px;height:50px;border-radius:12px;object-fit:cover;flex-shrink:0;background:rgba(255,255,255,.05);display:flex;align-items:center;justify-content:center;font-size:22px}
.item-name{font-weight:600;font-size:14px;margin-bottom:2px}
.item-cat{font-size:12px;color:var(--muted)}
.item-price{font-family:'Syne',sans-serif;font-weight:700;color:var(--orange);font-size:15px;white-space:nowrap}
.actions{display:flex;gap:6px;flex-shrink:0}
.btn-sm{padding:6px 12px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;border:none;font-family:'DM Sans',sans-serif;text-decoration:none;display:inline-block;transition:.2s}
.btn-edit{background:rgba(96,165,250,.15);color:#60a5fa}
.btn-del{background:rgba(239,68,68,.12);color:#f87171}
.btn-toggle-on{background:rgba(74,222,128,.12);color:#4ade80}
.btn-toggle-off{background:rgba(255,180,0,.12);color:#FFB800}
.toast{position:fixed;bottom:20px;right:20px;background:var(--grad);color:#fff;padding:12px 20px;border-radius:12px;font-weight:600;font-size:14px;animation:slideUp .3s ease}
@keyframes slideUp{from{transform:translateY(10px);opacity:0}to{transform:translateY(0);opacity:1}}
.avail-badge{font-size:11px;padding:2px 8px;border-radius:50px;font-weight:600}
.avail-yes{background:rgba(74,222,128,.12);color:#4ade80}
.avail-no{background:rgba(255,180,0,.12);color:#FFB800}
</style>
</head><body>
<div class="sidebar">
  <a href="../index.php" class="logo">🍽 Eato</a>
  <div class="rest-badge">🍴 <?= htmlspecialchars($_SESSION['restaurant_name']) ?></div>
  <a href="dashboard.php" class="nav-item">📊 Dashboard</a>
  <a href="orders.php" class="nav-item">📦 All Orders</a>
  <a href="menu_manage.php" class="nav-item active">🍲 Menu</a>
  <a href="reports.php" class="nav-item">📈 Reports</a>
  <a href="profile.php" class="nav-item">⚙️ Profile</a>
  <a href="logout.php" class="nav-item" style="margin-top:auto">🚪 Logout</a>
</div>
<div class="main">
  <div class="page-title">🍲 Menu Management</div>
  
  <!-- Items List -->
  <div class="card">
    <h3>All Menu Items (<?= mysqli_num_rows($items_res) ?>)</h3>
    <?php if(mysqli_num_rows($items_res)>0): while($i=mysqli_fetch_assoc($items_res)): ?>
    <div class="item-row">
      <?php if($i['image']&&file_exists('../uploads/'.$i['image'])): ?><img src="../uploads/<?= htmlspecialchars($i['image']) ?>" class="item-thumb" alt=""><?php else: ?><div class="item-thumb">🍲</div><?php endif; ?>
      <div style="flex:1;min-width:0">
        <div class="item-name"><?= htmlspecialchars($i['name']) ?> <span class="avail-badge <?= $i['is_available']?'avail-yes':'avail-no' ?>"><?= $i['is_available']?'Available':'Hidden' ?></span></div>
        <div class="item-cat"><?= htmlspecialchars($i['category']) ?></div>
      </div>
      <div class="item-price">Rs <?= number_format($i['price']) ?></div>
      <div class="actions">
        <a href="menu_manage.php?edit=<?= $i['id'] ?>" class="btn-sm btn-edit">Edit</a>
        <a href="menu_manage.php?toggle=<?= $i['id'] ?>" class="btn-sm <?= $i['is_available']?'btn-toggle-on':'btn-toggle-off' ?>"><?= $i['is_available']?'Hide':'Show' ?></a>
        <a href="menu_manage.php?delete=<?= $i['id'] ?>" class="btn-sm btn-del" onclick="return confirm('Delete this item?')">Del</a>
      </div>
    </div>
    <?php endwhile; else: ?>
    <p style="color:var(--muted);text-align:center;padding:30px">No items yet. Add your first item!</p>
    <?php endif; ?>
  </div>

  <!-- Add/Edit Form -->
  <div class="card" style="position:sticky;top:20px">
    <h3><?= $edit_item ? '✏️ Edit Item' : '➕ Add New Item' ?></h3>
    <form method="POST" enctype="multipart/form-data">
      <?php if($edit_item): ?><input type="hidden" name="item_id" value="<?= $edit_item['id'] ?>"><?php endif; ?>
      <div class="field"><label>Item Name *</label><input type="text" name="name" value="<?= htmlspecialchars($edit_item['name']??'') ?>" placeholder="e.g. Chicken Biryani" required></div>
      <div class="field"><label>Category</label>
        <select name="category">
          <?php foreach(['Biryani','Rice','Burger','Pizza','BBQ','Karahi','Drinks','Desserts','Snacks','Other'] as $c): ?>
          <option <?= ($edit_item['category']??'')==$c?'selected':'' ?>><?= $c ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label>Price (Rs) *</label><input type="number" name="price" value="<?= $edit_item['price']??'' ?>" placeholder="e.g. 450" min="1" step="1" required></div>
      <div class="field"><label>Description</label><textarea name="description" rows="2" placeholder="Describe the item..."><?= htmlspecialchars($edit_item['description']??'') ?></textarea></div>
      <div class="field"><label>Image <?= $edit_item?'(leave blank to keep current)':'' ?></label><input type="file" name="image" accept="image/*"></div>
      <button class="btn btn-full" type="submit"><?= $edit_item ? 'Update Item →' : 'Add Item →' ?></button>
      <?php if($edit_item): ?><a href="menu_manage.php" style="display:block;text-align:center;margin-top:10px;color:var(--muted);font-size:13px;text-decoration:none">Cancel Edit</a><?php endif; ?>
    </form>
  </div>
</div>
<?php if(isset($_GET['saved'])): ?><div class="toast">✅ Item saved!</div><script>setTimeout(()=>document.querySelector('.toast').remove(),2500)</script><?php endif; ?>
<?php if(isset($_GET['deleted'])): ?><div class="toast" style="background:rgba(239,68,68,.9)">🗑 Item deleted</div><script>setTimeout(()=>document.querySelector('.toast').remove(),2500)</script><?php endif; ?>
</body></html>
