<?php
session_start();
header('Content-Type: text/html; charset=utf-8');

$dbFile = __DIR__ . '/store.db';
try {
    $pdo = new PDO('sqlite:' . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die("Gagal koneksi ke database: " . htmlspecialchars($e->getMessage()));
}

// Ambil data
$products = $pdo->query("SELECT * FROM products ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$users = $pdo->query("SELECT * FROM users ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

// Statistik
$totalProduk = count($products);
$totalUser = count($users);
$totalSaldo = (int)$pdo->query("SELECT SUM(saldo) FROM users")->fetchColumn();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>PINN STORE PRO — CRUD Produk & User</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
:root {
  --bg:#0e1523;
  --card:#162032;
  --accent:#00bcd4;
  --accent2:#7c3aed;
  --muted:#94a3b8;
  font-family:Arial,Helvetica,sans-serif;
}
body {background:var(--bg);color:#fff;margin:0;padding:0;}
.container {max-width:1100px;margin:auto;padding:20px;}
h1 {margin:0;}
.navbar {display:flex;gap:10px;margin:20px 0;}
.tab-btn {
  background:linear-gradient(90deg,var(--accent),var(--accent2));
  color:#000;border:none;padding:10px 20px;
  border-radius:6px;cursor:pointer;font-weight:bold;
}
.tab-btn.ghost {background:transparent;border:1px solid #333;color:var(--muted);}
.tab-btn.active {background:var(--accent2);color:#fff;}
section {display:none;}
section.active {display:block;}
.card {background:var(--card);padding:16px;border-radius:10px;margin-bottom:15px;}
table {width:100%;border-collapse:collapse;}
th,td {padding:8px;border-bottom:1px solid #222;text-align:left;}
.btn {background:var(--accent);color:#000;padding:6px 12px;border:0;border-radius:6px;cursor:pointer;font-weight:bold;}
.btn-red {background:#ff4444;color:#fff;}
.btn-yellow {background:#ffc107;color:#000;}
.flash {background:#063;color:#bdf;padding:10px;border-radius:6px;margin-bottom:10px;}
.modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.6);justify-content:center;align-items:center;}
.modal-content{background:var(--card);padding:20px;border-radius:10px;width:90%;max-width:400px;}
input,textarea{width:100%;padding:8px;margin:6px 0;border-radius:6px;border:1px solid #333;background:#101625;color:#fff;}
.stats {display:flex;gap:12px;flex-wrap:wrap;margin-top:20px;}
.stat-card {background:var(--card);padding:14px 20px;border-radius:8px;min-width:160px;}
.stat-card strong {display:block;font-size:20px;margin-bottom:5px;}
.searchBox{margin:10px 0;display:flex;gap:8px;}
.searchBox input{flex:1;padding:8px;border-radius:6px;border:1px solid #333;background:#101625;color:#fff;}
</style>
</head>
<body>
<div class="container">
  <h1>🧠 PINN STORE PRO</h1>
  <p style="color:var(--muted);margin-top:4px;">Dashboard SPA — Produk & Saldo User</p>

  <!-- Statistik -->
  <div class="stats">
    <div class="stat-card"><strong><?= $totalProduk ?></strong><span>Produk</span></div>
    <div class="stat-card"><strong><?= $totalUser ?></strong><span>User</span></div>
    <div class="stat-card"><strong>Rp <?= number_format($totalSaldo,0,',','.') ?></strong><span>Total Saldo User</span></div>
  </div>

  <div class="navbar">
    <button class="tab-btn active" onclick="showTab('produk')">Produk</button>
    <button class="tab-btn ghost" onclick="showTab('user')">User / Saldo</button>
  </div>

  <?php if($flash): ?><div class="flash"><?= htmlspecialchars($flash) ?></div><?php endif; ?>

  <!-- Tab Produk -->
  <section id="tab_produk" class="active">
    <div class="card">
      <div style="display:flex;justify-content:space-between;align-items:center;">
        <strong>Daftar Produk</strong>
        <button class="btn" onclick="openModal('addProductModal')">➕ Add Produk</button>
      </div>

      <div class="searchBox">
        <input type="text" id="searchProduk" placeholder="Cari produk..." onkeyup="filterProduk()">
      </div>

      <table id="produkTable">
        <tr><th>ID</th><th>Nama</th><th>Harga</th><th>Stok</th><th>Deskripsi</th><th>Aksi</th></tr>
        <?php foreach($products as $p): ?>
        <tr>
          <td><?= $p['id'] ?></td>
          <td><?= htmlspecialchars($p['nama']) ?></td>
          <td>Rp <?= number_format($p['harga'],0,',','.') ?></td>
          <td><?= $p['stok'] ?></td>
          <td><?= htmlspecialchars($p['deskripsi']) ?></td>
          <td>
            <button class="btn-yellow" onclick="openEditProduct(<?= $p['id'] ?>,'<?= htmlspecialchars(addslashes($p['nama'])) ?>',<?= $p['harga'] ?>,<?= $p['stok'] ?>,'<?= htmlspecialchars(addslashes($p['deskripsi'])) ?>')">Edit</button>
            <form method="post" style="display:inline;">
              <input type="hidden" name="action" value="delete_product">
              <input type="hidden" name="id" value="<?= $p['id'] ?>">
              <button class="btn-red" onclick="return confirm('Hapus produk ini?')">Hapus</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($products)): ?><tr><td colspan="6">Belum ada produk.</td></tr><?php endif; ?>
      </table>
    </div>
  </section>
  <!-- TAB USER -->
  <section id="tab_user">
    <div class="card">
      <div style="display:flex;justify-content:space-between;align-items:center;">
        <strong>Daftar User & Saldo</strong>
        <button class="btn" onclick="openModal('addUserModal')">➕ Add User</button>
      </div>

      <div class="searchBox">
        <input type="text" id="searchUser" placeholder="Cari user..." onkeyup="filterUser()">
      </div>

      <table id="userTable">
        <tr><th>ID</th><th>Username</th><th>Total Transaksi</th><th>Saldo</th><th>Aksi</th></tr>
        <?php foreach($users as $u): ?>
        <tr>
          <td><?= $u['id'] ?></td>
          <td><?= htmlspecialchars($u['username']) ?></td>
          <td><?= $u['total_transaksi'] ?></td>
          <td>Rp <?= number_format($u['saldo'],0,',','.') ?></td>
          <td>
            <button class="btn-yellow" onclick="openEditUser(<?= $u['id'] ?>,'<?= htmlspecialchars(addslashes($u['username'])) ?>',<?= $u['total_transaksi'] ?>,<?= $u['saldo'] ?>)">Edit</button>
            <button class="btn" style="background:#3ddc97;color:#000" onclick="openTopupUser(<?= $u['id'] ?>,'<?= htmlspecialchars(addslashes($u['username'])) ?>')">💰 Top Up</button>
            <form method="post" style="display:inline;">
              <input type="hidden" name="action" value="delete_user">
              <input type="hidden" name="id" value="<?= $u['id'] ?>">
              <button class="btn-red" onclick="return confirm('Hapus user ini?')">Hapus</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($users)): ?><tr><td colspan="5">Belum ada user.</td></tr><?php endif; ?>
      </table>
    </div>
  </section>

  <!-- MODAL ADD USER -->
  <div id="addUserModal" class="modal">
    <div class="modal-content">
      <h3>Tambah User Baru</h3>
      <form method="post">
        <input type="hidden" name="action" value="add_user">
        <label>Username</label>
        <input type="text" name="username" required>
        <label>Total Transaksi</label>
        <input type="number" name="total_transaksi" value="0" required>
        <label>Saldo</label>
        <input type="number" name="saldo" value="0" required>
        <button type="submit" class="btn">Simpan</button>
        <button type="button" class="btn-red" onclick="closeModal('addUserModal')">Batal</button>
      </form>
    </div>
  </div>

  <!-- MODAL EDIT USER -->
  <div id="editUserModal" class="modal">
    <div class="modal-content">
      <h3>Edit User</h3>
      <form method="post">
        <input type="hidden" name="action" value="edit_user">
        <input type="hidden" name="id" id="edit_uid">
        <label>Username</label>
        <input type="text" name="username" id="edit_uname" required>
        <label>Total Transaksi</label>
        <input type="number" name="total_transaksi" id="edit_utran" required>
        <label>Saldo</label>
        <input type="number" name="saldo" id="edit_usal" required>
        <button type="submit" class="btn">Simpan Perubahan</button>
        <button type="button" class="btn-red" onclick="closeModal('editUserModal')">Batal</button>
      </form>
    </div>
  </div>

  <!-- MODAL TOPUP -->
  <div id="topupModal" class="modal">
    <div class="modal-content">
      <h3>💰 Top Up Saldo User</h3>
      <form method="post">
        <input type="hidden" name="action" value="topup_user">
        <input type="hidden" name="id" id="top_uid">
        <p id="top_user" style="margin:5px 0 10px 0;color:#ccc;"></p>
        <label>Nominal (Rp)</label>
        <input type="number" name="nominal" required>
        <button type="submit" class="btn">Tambah Saldo</button>
        <button type="button" class="btn-red" onclick="closeModal('topupModal')">Batal</button>
      </form>
    </div>
  </div>
</div>

<script>
// SPA Tab Logic
function showTab(tab){document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active','ghost'));document.querySelectorAll('section').forEach(s=>s.classList.remove('active'));
if(tab==='produk'){document.querySelector('#tab_produk').classList.add('active');document.querySelectorAll('.tab-btn')[0].classList.add('active');document.querySelectorAll('.tab-btn')[1].classList.add('ghost');}
else{document.querySelector('#tab_user').classList.add('active');document.querySelectorAll('.tab-btn')[1].classList.add('active');document.querySelectorAll('.tab-btn')[0].classList.add('ghost');}}
function openModal(id){document.getElementById(id).style.display='flex';}
function closeModal(id){document.getElementById(id).style.display='none';}
window.onclick=function(e){if(e.target.classList.contains('modal'))document.querySelectorAll('.modal').forEach(m=>m.style.display='none');}
// Produk edit
function openEditProduct(id,nama,harga,stok,desc){edit_pid.value=id;edit_pnama.value=nama;edit_pharga.value=harga;edit_pstok.value=stok;edit_pdesc.value=desc;openModal('editProductModal');}
// User edit
function openEditUser(id,name,tran,sal){edit_uid.value=id;edit_uname.value=name;edit_utran.value=tran;edit_usal.value=sal;openModal('editUserModal');}
// User topup
function openTopupUser(id,name){top_uid.value=id;top_user.innerText='User: '+name;openModal('topupModal');}
// Filter produk & user
function filterProduk(){let q=document.getElementById('searchProduk').value.toLowerCase();document.querySelectorAll('#produkTable tr').forEach((r,i)=>{if(i===0)return;let t=r.innerText.toLowerCase();r.style.display=t.includes(q)?'':'none';});}
function filterUser(){let q=document.getElementById('searchUser').value.toLowerCase();document.querySelectorAll('#userTable tr').forEach((r,i)=>{if(i===0)return;let t=r.innerText.toLowerCase();r.style.display=t.includes(q)?'':'none';});}
</script>
</body>
</html>

<?php
// === BACKEND CRUD ===
if($_SERVER['REQUEST_METHOD']==='POST'){
  $action=$_POST['action']??'';
  switch($action){
    // Produk
    case'add_product':
      $pdo->prepare("INSERT INTO products (nama,harga,stok,deskripsi) VALUES (?,?,?,?)")
         ->execute([$_POST['nama'],$_POST['harga'],$_POST['stok'],$_POST['deskripsi']]);
      $_SESSION['flash']="✅ Produk berhasil ditambahkan.";break;
    case'edit_product':
      $pdo->prepare("UPDATE products SET nama=?,harga=?,stok=?,deskripsi=? WHERE id=?")
         ->execute([$_POST['nama'],$_POST['harga'],$_POST['stok'],$_POST['deskripsi'],$_POST['id']]);
      $_SESSION['flash']="✏️ Produk diperbarui.";break;
    case'delete_product':
      $pdo->prepare("DELETE FROM products WHERE id=?")->execute([$_POST['id']]);
      $_SESSION['flash']="🗑️ Produk dihapus.";break;

    // User
    case'add_user':
      $pdo->prepare("INSERT INTO users (username,total_transaksi,saldo) VALUES (?,?,?)")
         ->execute([$_POST['username'],$_POST['total_transaksi'],$_POST['saldo']]);
      $_SESSION['flash']="✅ User berhasil ditambahkan.";break;
    case'edit_user':
      $pdo->prepare("UPDATE users SET username=?,total_transaksi=?,saldo=? WHERE id=?")
         ->execute([$_POST['username'],$_POST['total_transaksi'],$_POST['saldo'],$_POST['id']]);
      $_SESSION['flash']="✏️ User diperbarui.";break;
    case'delete_user':
      $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$_POST['id']]);
      $_SESSION['flash']="🗑️ User dihapus.";break;
    case'topup_user':
      $pdo->prepare("UPDATE users SET saldo = saldo + ? WHERE id=?")
         ->execute([$_POST['nominal'],$_POST['id']]);
      $_SESSION['flash']="💰 Saldo berhasil ditambah.";break;
  }
  header("Location: ".$_SERVER['PHP_SELF']);
  exit;
}
?>
