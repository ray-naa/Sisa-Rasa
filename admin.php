<?php
require 'config.php'; need(['admin']); $d=db(); $t=$_GET['t']??'laporan';
if(post_ok()){
  try{
    $a=$_POST['act']; $id=(int)($_POST['id']??0);
    if($a==='role'&&in_array($_POST['role'],['donatur','penerima','admin'])&&$id!=me()['id']) $d->prepare("UPDATE users SET role=? WHERE id_user=?")->execute([$_POST['role'],$id]);
    elseif($a==='deluser'&&$id!=me()['id']) $d->prepare("DELETE FROM users WHERE id_user=?")->execute([$id]);
    elseif($a==='addkat'&&trim($_POST['nama'])!=='') $d->prepare("INSERT INTO kategori(nama_kategori) VALUES(?)")->execute([trim($_POST['nama'])]);
    elseif($a==='renkat'&&trim($_POST['nama'])!=='') $d->prepare("UPDATE kategori SET nama_kategori=? WHERE id_kategori=?")->execute([trim($_POST['nama']),$id]);
    elseif($a==='delkat') $d->prepare("DELETE FROM kategori WHERE id_kategori=?")->execute([$id]);
    elseif($a==='delmak') $d->prepare("DELETE FROM makanan WHERE id_makanan=?")->execute([$id]);
    flash('Perubahan berhasil diproses.','success');
  }catch(PDOException $x){flash('Gagal: data masih dipakai relasi lain atau nama duplikat.','danger');}
  go("admin.php?t=$t");
}

$sum=$d->query("SELECT
 (SELECT COUNT(*) FROM users) users,
 (SELECT COUNT(*) FROM makanan) makanan,
 (SELECT COUNT(*) FROM klaim) klaim,
 (SELECT COALESCE(SUM(jumlah_porsi),0) FROM klaim WHERE status='diambil') tersalur")->fetch();

head('Admin Monitoring'); ?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
  <div>
    <h3 class="fw-bold mb-1">Dashboard Monitoring Admin</h3>
    <p class="text-muted small mb-0">Pantau statistik penyaluran, manajemen pengguna, kategori, dan daftar makanan.</p>
  </div>
</div>

<!-- 4 Kartu Statistik Admin -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-people"></i></div>
      <div><div class="fs-4 fw-bold"><?= (int)$sum['users'] ?></div><div class="small text-muted">Total Pengguna</div></div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon bg-success-subtle text-success"><i class="bi bi-bowl-hot"></i></div>
      <div><div class="fs-4 fw-bold"><?= (int)$sum['makanan'] ?></div><div class="small text-muted">Total Makanan</div></div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon bg-warning-subtle text-warning"><i class="bi bi-receipt"></i></div>
      <div><div class="fs-4 fw-bold"><?= (int)$sum['klaim'] ?></div><div class="small text-muted">Transaksi Klaim</div></div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon" style="background:#ECFDF5;color:#059669;"><i class="bi bi-check2-circle"></i></div>
      <div><div class="fs-4 fw-bold"><?= (int)$sum['tersalur'] ?></div><div class="small text-muted">Porsi Tersalur</div></div>
    </div>
  </div>
</div>

<!-- Tab Navigasi -->
<ul class="nav nav-pills gap-2 mb-4">
  <?php
  $tabs=['laporan'=>['Laporan & Log','bi-bar-chart'],'users'=>['Pengguna','bi-people'],'kategori'=>['Kategori','bi-tags'],'makanan'=>['Daftar Makanan','bi-box-seam']];
  foreach($tabs as $x=>$meta) echo '<li class="nav-item"><a class="nav-link rounded-pill px-4 '.($t==$x?'active':'').'" href="?t='.$x.'"><i class="bi '.$meta[1].' me-1"></i>'.$meta[0].'</a></li>';
  ?>
</ul>

<?php
function btn($act,$id,$label,$cls='danger'){return '<form method="post" class="d-inline" onsubmit="return confirm('Yakin?')">'.csrf_field().'<input type="hidden" name="act" value="'.$act.'"><input type="hidden" name="id" value="'.$id.'"><button class="btn btn-sm btn-outline-'.$cls.' rounded-3">'.$label.'</button></form>';}
if($t==='users'){
  echo '<div class="card-sr overflow-hidden"><div class="table-responsive"><table class="table table-sr mb-0"><thead><tr><th>ID</th><th>Nama</th><th>Email</th><th>Telepon</th><th>Role</th><th>Aksi</th></tr></thead><tbody>';
  foreach($d->query("SELECT * FROM users ORDER BY id_user") as $u){
    echo '<tr><td>#'.$u['id_user'].'</td><td class="fw-bold">'.e($u['nama']).'</td><td>'.e($u['email']).'</td><td class="small text-muted">'.e($u['telepon']?:'-').'</td><td><form method="post" class="d-flex gap-1">'.csrf_field().'<input type="hidden" name="act" value="role"><input type="hidden" name="id" value="'.$u['id_user'].'"><select name="role" class="form-select form-select-sm rounded-3">';
    foreach(['donatur','penerima','admin'] as $r) echo '<option'.($u['role']==$r?' selected':'').'>'.$r.'</option>';
    echo '</select><button class="btn btn-sm btn-outline-primary rounded-3">Ubah</button></form></td><td>'.btn('deluser',$u['id_user'],'Hapus').'</td></tr>';
  } echo '</tbody></table></div></div>';
} elseif($t==='kategori'){
  echo '<form method="post" class="d-flex gap-2 mb-3" style="max-width:440px">'.csrf_field().'<input type="hidden" name="act" value="addkat"><input class="form-control form-control-sr" name="nama" placeholder="Nama kategori baru..." required><button class="btn btn-sr-primary text-nowrap">Tambah</button></form>';
  echo '<div class="card-sr overflow-hidden" style="max-width:600px"><table class="table table-sr mb-0"><thead><tr><th>ID</th><th>Nama Kategori</th><th>Aksi</th></tr></thead><tbody>';
  foreach($d->query("SELECT * FROM kategori ORDER BY id_kategori") as $c)
    echo '<tr><td>#'.$c['id_kategori'].'</td><td><form method="post" class="d-flex gap-2">'.csrf_field().'<input type="hidden" name="act" value="renkat"><input type="hidden" name="id" value="'.$c['id_kategori'].'"><input class="form-control form-control-sm rounded-3" name="nama" value="'.e($c['nama_kategori']).'"><button class="btn btn-sm btn-outline-primary rounded-3">Simpan</button></form></td><td>'.btn('delkat',$c['id_kategori'],'Hapus').'</td></tr>';
  echo '</tbody></table></div>';
} elseif($t==='makanan'){
  echo '<div class="card-sr overflow-hidden"><div class="table-responsive"><table class="table table-sr mb-0"><thead><tr><th>ID</th><th>Makanan</th><th>Donatur</th><th>Kategori</th><th>Sisa</th><th>Batas Ambil</th><th>Aksi</th></tr></thead><tbody>';
  foreach($d->query("SELECT m.*,u.nama dn,k.nama_kategori FROM makanan m JOIN users u ON u.id_user=m.id_donatur JOIN kategori k ON k.id_kategori=m.id_kategori ORDER BY m.id_makanan DESC") as $m)
    echo '<tr><td>#'.$m['id_makanan'].'</td><td class="fw-bold">'.e($m['nama']).'</td><td>'.e($m['dn']).'</td><td><span class="badge bg-success-subtle text-success rounded-pill">'.e($m['nama_kategori']).'</span></td><td class="fw-bold text-success">'.$m['porsi_tersedia'].'/'.$m['porsi_total'].'</td><td class="small">'.e($m['batas_ambil']).'</td><td>'.btn('delmak',$m['id_makanan'],'Hapus').'</td></tr>';
  echo '</tbody></table></div></div>';
} else {
  echo '<h5 class="fw-bold mb-2">Penyaluran per Kategori</h5>';
  tbl($d->query("SELECT k.nama_kategori kategori, COUNT(m.id_makanan) jumlah_makanan, COALESCE(SUM(m.porsi_total),0) total_porsi,
    (SELECT COALESCE(SUM(c.jumlah_porsi),0) FROM klaim c JOIN makanan mm ON mm.id_makanan=c.id_makanan WHERE mm.id_kategori=k.id_kategori AND c.status='diambil') porsi_tersalur
    FROM kategori k LEFT JOIN makanan m ON m.id_kategori=k.id_kategori GROUP BY k.id_kategori,k.nama_kategori")->fetchAll());
  echo '<h5 class="fw-bold mb-2">Peringkat Donatur</h5>';
  tbl($d->query("SELECT u.nama donatur, COUNT(DISTINCT m.id_makanan) jumlah_makanan, COALESCE(SUM(c.jumlah_porsi),0) porsi_tersalur
    FROM users u JOIN makanan m ON m.id_donatur=u.id_user LEFT JOIN klaim c ON c.id_makanan=m.id_makanan AND c.status='diambil'
    GROUP BY u.id_user,u.nama ORDER BY porsi_tersalur DESC")->fetchAll());
  echo '<h5 class="fw-bold mb-2">Log Transaksi Klaim Terbaru</h5>';
  tbl($d->query("SELECT c.kode_klaim kode, m.nama makanan, u.nama penerima, c.jumlah_porsi porsi, c.status, c.tanggal_klaim waktu
    FROM klaim c JOIN makanan m ON m.id_makanan=c.id_makanan JOIN users u ON u.id_user=c.id_penerima ORDER BY c.tanggal_klaim DESC LIMIT 20")->fetchAll());
  echo '<h5 class="fw-bold mb-2">Status Klaim Keseluruhan</h5>';
  tbl($d->query("SELECT status, COUNT(*) jumlah_klaim, SUM(jumlah_porsi) total_porsi FROM klaim GROUP BY status")->fetchAll());
}
foot();
