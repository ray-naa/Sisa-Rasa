<?php
session_start();
// XAMPP lokal: biarkan default. Hosting online: isi sesuai data database dari panel hosting.
const DB_HOST='127.0.0.1', DB_USER='root', DB_PASS='', DB_NAME='sisarasa';

function db(): PDO {
  static $p;
  if($p) return $p;
  $o=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC];
  try{ $r=new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4",DB_USER,DB_PASS,$o); }
  catch(PDOException $x){ // database belum ada: coba buat (XAMPP lokal). Di hosting, buat DB lewat panel hosting.
    $t=new PDO("mysql:host=".DB_HOST.";charset=utf8mb4",DB_USER,DB_PASS,$o);
    $t->exec("CREATE DATABASE `".DB_NAME."` CHARACTER SET utf8mb4");
    $r=new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4",DB_USER,DB_PASS,$o);
  }
  if(!$r->query("SHOW TABLES LIKE 'users'")->fetch()) install($r);
  $r->setAttribute(PDO::ATTR_EMULATE_PREPARES,false);
  $p=$r; expire_claims($r);
  return $p;
}
function install(PDO $r){ // otomatis: buat tabel + data dummy
  $r->exec(file_get_contents(__DIR__.'/database.sql'));
  $s=$r->prepare("INSERT INTO users(nama,email,password,role,telepon) VALUES(?,?,?,?,?)");
  foreach([['Admin SisaRasa','admin@sisarasa.test','admin123','admin','0811'],['Warung Bu Sari','donatur@sisarasa.test','donatur123','donatur','0812'],['Budi Penerima','penerima@sisarasa.test','penerima123','penerima','0813']] as $x)
    $s->execute([$x[0],$x[1],password_hash($x[2],PASSWORD_DEFAULT),$x[3],$x[4]]);
  $r->exec("INSERT INTO kategori(nama_kategori) VALUES('Makanan Berat'),('Roti & Kue'),('Minuman'),('Buah & Sayur'),('Lainnya')");
  $r->exec("INSERT INTO makanan(id_donatur,id_kategori,nama,deskripsi,lokasi,porsi_total,porsi_tersedia,batas_ambil) VALUES
   (2,1,'Nasi Kotak Ayam Goreng','Sisa catering, masih hangat dan higienis','Yogyakarta - Malioboro',20,15,NOW()+INTERVAL 1 DAY),
   (2,2,'Roti Manis Aneka','Roti toko produksi hari ini, masih lembut','Sleman - Condongcatur',30,30,NOW()+INTERVAL 6 HOUR),
   (2,4,'Sayur Segar','Sayur segar siap olah untuk anak kos','Bantul - Kota',10,10,NOW()+INTERVAL 2 DAY),
   (2,3,'Es Teh Kemasan','Minuman berlebih dari acara seminar kampus','Yogyakarta - UGM',12,12,NOW()+INTERVAL 3 HOUR)");
  $r->exec("INSERT INTO klaim(id_makanan,id_penerima,jumlah_porsi,kode_klaim,status) VALUES(1,3,5,'DEMO0001','diambil')");
  $r->exec("INSERT INTO konfirmasi_pengambilan(id_klaim,dikonfirmasi_oleh) VALUES(1,2)");
  @mkdir(__DIR__.'/uploads');
}
// klaim 'menunggu' yang lewat batas waktu -> kadaluarsa, stok dikembalikan (atomik)
function expire_claims(PDO $d){
  $d->beginTransaction();
  $d->exec("UPDATE makanan m JOIN (SELECT k.id_makanan, SUM(k.jumlah_porsi) s FROM klaim k JOIN makanan x ON x.id_makanan=k.id_makanan WHERE k.status='menunggu' AND x.batas_ambil<NOW() GROUP BY k.id_makanan) t ON t.id_makanan=m.id_makanan SET m.porsi_tersedia=m.porsi_tersedia+t.s");
  $d->exec("UPDATE klaim k JOIN makanan m ON m.id_makanan=k.id_makanan SET k.status='kadaluarsa' WHERE k.status='menunggu' AND m.batas_ambil<NOW()");
  $d->commit();
}
function e($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function me(){return $_SESSION['u']??null;}
function go($u){header("Location: $u");exit;}
function flash($m=null,$t='info'){ if($m){$_SESSION['f']=[$m,$t];return;} $f=$_SESSION['f']??null; unset($_SESSION['f']); return $f; }
function need(array $roles=[]){
  if(!me()){flash('Silakan login dulu.','warning');go('auth.php');}
  if($roles&&!in_array(me()['role'],$roles)){http_response_code(403);exit('Akses ditolak');}
}
function csrf(){return $_SESSION['t']??=bin2hex(random_bytes(16));}
function csrf_field(){return '<input type="hidden" name="_t" value="'.csrf().'">';}
function post_ok(){
  if($_SERVER['REQUEST_METHOD']!=='POST') return false;
  if(!hash_equals(csrf(),$_POST['_t']??'')) exit('Token CSRF tidak valid');
  return true;
}
function head($t, $full=false){
  $u=me(); $f=flash();
  $cur=basename($_SERVER['PHP_SELF']);
  echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($t).' — SisaRasa</title>';
  echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
  echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">';
  echo '<link href="assets/style.css" rel="stylesheet"></head><body>';

  echo '<nav class="navbar navbar-expand-lg navbar-sr sticky-top"><div class="container">';
  echo '<a class="brand-logo" href="index.php"><span class="brand-icon"><i class="bi bi-flower1"></i></span> SisaRasa</a>';
  echo '<button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#srNav"><span class="navbar-toggler-icon"></span></button>';
  echo '<div class="collapse navbar-collapse" id="srNav"><ul class="navbar-nav me-auto ms-lg-4 gap-1 mt-2 mt-lg-0">';
  echo '<li class="nav-item"><a class="nav-link nav-link-sr '.($cur==='index.php'?'active':'').'" href="index.php"><i class="bi bi-compass me-1"></i>Jelajahi</a></li>';
  if($u){
    if($u['role']==='penerima') echo '<li class="nav-item"><a class="nav-link nav-link-sr '.($cur==='my.php'?'active':'').'" href="my.php"><i class="bi bi-bag-check me-1"></i>Klaim Saya</a></li>';
    if($u['role']==='donatur') echo '<li class="nav-item"><a class="nav-link nav-link-sr '.($cur==='donor.php'?'active':'').'" href="donor.php"><i class="bi bi-box2-heart me-1"></i>Dashboard Donatur</a></li>';
    if($u['role']==='admin') echo '<li class="nav-item"><a class="nav-link nav-link-sr '.($cur==='admin.php'?'active':'').'" href="admin.php"><i class="bi bi-shield-check me-1"></i>Admin Panel</a></li>';
  }
  echo '</ul><div class="d-flex align-items-center gap-2 mt-3 mt-lg-0">';
  if($u){
    if($u['role']==='donatur') echo '<a href="donor.php" class="btn btn-sr-primary btn-sm"><i class="bi bi-plus-circle me-1"></i>Donasi Makanan</a>';
    echo '<div class="dropdown"><button class="btn btn-light border rounded-pill px-3 py-1 d-flex align-items-center gap-2 dropdown-toggle" data-bs-toggle="dropdown">';
    echo '<i class="bi bi-person-circle text-success"></i><span class="fw-semibold small">'.e($u['nama']).'</span></button>';
    echo '<ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 mt-2">';
    echo '<li><span class="dropdown-item-text small text-muted">Peran: <strong class="text-capitalize">'.e($u['role']).'</strong></span></li><li><hr class="dropdown-divider"></li>';
    if($u['role']==='penerima') echo '<li><a class="dropdown-item" href="my.php"><i class="bi bi-bag-check me-2"></i>Klaim & Riwayat</a></li>';
    if($u['role']==='donatur') echo '<li><a class="dropdown-item" href="donor.php"><i class="bi bi-speedometer2 me-2"></i>Panel Donatur</a></li>';
    if($u['role']==='admin') echo '<li><a class="dropdown-item" href="admin.php"><i class="bi bi-sliders me-2"></i>Admin Panel</a></li>';
    echo '<li><a class="dropdown-item text-danger" href="auth.php?out=1"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li></ul></div>';
  } else {
    echo '<a class="btn btn-outline-success rounded-3 fw-semibold px-3" href="auth.php">Login</a>';
    echo '<a class="btn btn-sr-primary px-3" href="auth.php?m=register">Daftar / Donatur</a>';
  }
  echo '</div></div></div></nav>';

  if(!$full) echo '<div class="container py-4 pb-5">';
  if($f){
    if($full) echo '<div class="container pt-3">';
    echo '<div class="alert alert-'.$f[1].' alert-dismissible fade show rounded-3 border-0 shadow-sm" role="alert">'.e($f[0]).'<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    if($full) echo '</div>';
  }
}
function foot($full=false){
  if(!$full) echo '</div>';
  echo '<footer class="border-top bg-white py-4 mt-5"><div class="container d-flex flex-wrap justify-content-between align-items-center gap-2 small text-muted">';
  echo '<div class="fw-semibold text-dark"><i class="bi bi-flower1 text-success me-1"></i> SisaRasa — Komunitas Penyalur Makanan Berlebih</div>';
  echo '<div>Kurangi food waste di sekitar kampus, kos, warung makan & katering.</div></div></footer>';
  echo '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>';
}
function tbl(array $rows){
  if(!$rows){echo '<div class="text-center text-muted py-4 small">Belum ada data tersedia.</div>';return;}
  echo '<div class="card-sr overflow-hidden mb-4"><div class="table-responsive"><table class="table table-sr mb-0"><thead><tr>';
  foreach(array_keys($rows[0]) as $c) echo '<th>'.e(str_replace('_',' ',$c)).'</th>';
  echo '</tr></thead><tbody>';
  foreach($rows as $r){echo '<tr>';foreach($r as $v)echo '<td>'.e($v).'</td>';echo '</tr>';}
  echo '</tbody></table></div></div>';
}
