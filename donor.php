<?php
require 'config.php'; need(['donatur']); $d=db(); $uid=me()['id'];
function upload(){
  if(empty($_FILES['foto']['name'])) return null;
  $f=$_FILES['foto']; if($f['error']!==0||$f['size']>2*1024*1024) throw new Exception('Foto gagal/lebih dari 2MB.');
  $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name'])]??null;
  if(!$ext) throw new Exception('Format foto harus JPG/PNG/WEBP.');
  if(!is_dir(__DIR__.'/uploads')) mkdir(__DIR__.'/uploads');
  $n=bin2hex(random_bytes(8)).".$ext"; move_uploaded_file($f['tmp_name'],__DIR__."/uploads/$n"); return $n;
}
if(post_ok()){
  $a=$_POST['act']??'';
  try{
    if($a==='simpan'){
      $id=(int)($_POST['id']??0); $nm=trim($_POST['nama']); $ds=trim($_POST['deskripsi']); $lk=trim($_POST['lokasi']);
      $kt=(int)$_POST['id_kategori']; $pt=(int)$_POST['porsi']; $bt=str_replace('T',' ',$_POST['batas']);
      if($nm===''||$lk===''||$pt<1||!strtotime($bt)||!$kt) throw new Exception('Input tidak valid.');
      if(!$id && strtotime($bt)<=time()) throw new Exception('Batas waktu harus di masa depan.');
      $foto=upload();
      if($id){
        $d->beginTransaction();
        $s=$d->prepare("SELECT porsi_total,porsi_tersedia,foto FROM makanan WHERE id_makanan=? AND id_donatur=? FOR UPDATE"); $s->execute([$id,$uid]); $o=$s->fetch();
        if(!$o) throw new Exception('Data tidak ditemukan.');
        $diklaim=$o['porsi_total']-$o['porsi_tersedia']; if($pt<$diklaim) throw new Exception("Total porsi minimal $diklaim (sudah diklaim).");
        $d->prepare("UPDATE makanan SET nama=?,deskripsi=?,lokasi=?,id_kategori=?,porsi_total=?,porsi_tersedia=?,batas_ambil=?,foto=COALESCE(?,foto) WHERE id_makanan=?")->execute([$nm,$ds,$lk,$kt,$pt,$pt-$diklaim,$bt,$foto,$id]);
        $d->commit();
      } else $d->prepare("INSERT INTO makanan(id_donatur,id_kategori,nama,deskripsi,lokasi,foto,porsi_total,porsi_tersedia,batas_ambil) VALUES(?,?,?,?,?,?,?,?,?)")->execute([$uid,$kt,$nm,$ds,$lk,$foto,$pt,$pt,$bt]);
      flash('Data makanan berhasil disimpan.','success');
    } elseif($a==='habis'){
      $id=(int)($_POST['id']??0);
      $d->prepare("UPDATE makanan SET porsi_tersedia=0 WHERE id_makanan=? AND id_donatur=?")->execute([$id,$uid]);
      flash('Stok makanan ditandai habis.','info');
    } elseif($a==='hapus'){
      $d->prepare("DELETE FROM makanan WHERE id_makanan=? AND id_donatur=?")->execute([(int)$_POST['id'],$uid]); flash('Makanan dihapus.','success');
    } elseif($a==='konfirmasi'){
      $kode=strtoupper(trim($_POST['kode']));
      $d->beginTransaction();
      $s=$d->prepare("SELECT c.id_klaim,c.jumlah_porsi,m.nama,m.batas_ambil>NOW() aktif FROM klaim c JOIN makanan m ON m.id_makanan=c.id_makanan WHERE c.kode_klaim=? AND m.id_donatur=? AND c.status='menunggu' FOR UPDATE");
      $s->execute([$kode,$uid]); $c=$s->fetch();
      if(!$c) throw new Exception('Kode tidak valid / bukan milik donasi Anda / sudah diproses.');
      if(!$c['aktif']) throw new Exception('Batas waktu pengambilan sudah lewat.');
      $d->prepare("INSERT INTO konfirmasi_pengambilan(id_klaim,dikonfirmasi_oleh) VALUES(?,?)")->execute([$c['id_klaim'],$uid]);
      $d->prepare("UPDATE klaim SET status='diambil' WHERE id_klaim=?")->execute([$c['id_klaim']]);
      $d->commit(); flash("Pengambilan terkonfirmasi: {$c['jumlah_porsi']} porsi {$c['nama']}.",'success');
    }
  }catch(Exception $x){ if($d->inTransaction())$d->rollBack(); flash($x instanceof PDOException?'Gagal: data masih terkait relasi / error database.':$x->getMessage(),'danger'); }
  go('donor.php');
}
$kat=$d->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();
$edit=null; if(isset($_GET['edit'])){$s=$d->prepare("SELECT * FROM makanan WHERE id_makanan=? AND id_donatur=?");$s->execute([(int)$_GET['edit'],$uid]);$edit=$s->fetch();}
$s=$d->prepare("SELECT m.id_makanan,m.nama,m.foto,k.nama_kategori kategori,m.lokasi,m.porsi_tersedia,m.porsi_total,m.batas_ambil FROM makanan m JOIN kategori k ON k.id_kategori=m.id_kategori WHERE m.id_donatur=? ORDER BY m.created_at DESC");
$s->execute([$uid]); $list=$s->fetchAll();
$s=$d->prepare("SELECT m.nama makanan,u.nama penerima,c.jumlah_porsi porsi,c.kode_klaim kode,c.status,c.tanggal_klaim FROM klaim c JOIN makanan m ON m.id_makanan=c.id_makanan JOIN users u ON u.id_user=c.id_penerima WHERE m.id_donatur=? ORDER BY c.tanggal_klaim DESC");
$s->execute([$uid]); $riw=$s->fetchAll();
$s=$d->prepare("SELECT COUNT(DISTINCT m.id_makanan) makanan, COALESCE(SUM(m.porsi_total),0) porsi_didonasikan, (SELECT COALESCE(SUM(c.jumlah_porsi),0) FROM klaim c JOIN makanan x ON x.id_makanan=c.id_makanan WHERE x.id_donatur=? AND c.status='diambil') porsi_tersalur FROM makanan m WHERE m.id_donatur=?");
$s->execute([$uid,$uid]); $st=$s->fetch();
head('Dashboard Donatur'); ?>

<h3 class="fw-bold mb-1">Dashboard Donatur</h3>
<p class="text-muted small mb-4">Kelola stok makanan berlebih dan konfirmasi kode pengambilan penerima.</p>

<!-- Statistik Donatur -->
<div class="row g-3 mb-4">
  <div class="col-4">
    <div class="stat-card">
      <div class="stat-icon bg-success-subtle text-success"><i class="bi bi-bowl-hot"></i></div>
      <div><div class="fs-4 fw-bold"><?= (int)$st['makanan'] ?></div><div class="small text-muted">Post Makanan</div></div>
    </div>
  </div>
  <div class="col-4">
    <div class="stat-card">
      <div class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-box2-heart"></i></div>
      <div><div class="fs-4 fw-bold"><?= (int)$st['porsi_didonasikan'] ?></div><div class="small text-muted">Porsi Didonasikan</div></div>
    </div>
  </div>
  <div class="col-4">
    <div class="stat-card">
      <div class="stat-icon bg-warning-subtle text-warning"><i class="bi bi-check2-circle"></i></div>
      <div><div class="fs-4 fw-bold"><?= (int)$st['porsi_tersalur'] ?></div><div class="small text-muted">Porsi Tersalur</div></div>
    </div>
  </div>
</div>

<div class="row g-4">
  <!-- Kolom Kiri: Form Makanan + Konfirmasi Kode -->
  <div class="col-lg-5">
    <div class="card-sr p-4 mb-4">
      <h5 class="fw-bold mb-1"><i class="bi bi-plus-circle-fill text-success me-2"></i><?= $edit?'Edit':'Tambah' ?> Makanan</h5>
      <p class="text-muted small mb-3">Lengkapi detail makanan layak konsumsi yang siap disalurkan.</p>

      <form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
        <input type="hidden" name="act" value="simpan">
        <input type="hidden" name="id" value="<?= $edit['id_makanan']??0 ?>">

        <div class="mb-3">
          <label class="form-label small fw-semibold">Nama Makanan</label>
          <input class="form-control form-control-sr" id="nama" name="nama" placeholder="Contoh: Nasi Kotak Ayam Bakar" value="<?= e($edit['nama']??'') ?>" required>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold">Kategori (Bisa pakai Saran AI)</label>
          <div class="input-group">
            <select class="form-select form-select-sr" id="kat" name="id_kategori" required>
              <option value="">-- Pilih Kategori --</option>
              <?php foreach($kat as $c) echo '<option value="'.$c['id_kategori'].'"'.(($edit['id_kategori']??0)==$c['id_kategori']?' selected':'').'>'.e($c['nama_kategori']).'</option>'; ?>
            </select>
            <button type="button" class="btn btn-outline-success" onclick="saran()"><i class="bi bi-stars me-1"></i>Saran AI</button>
          </div>
          <div id="ai" class="small mt-1 text-muted"></div>
        </div>

        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label small fw-semibold">Jumlah Porsi</label>
            <input class="form-control form-control-sr" type="number" min="1" name="porsi" placeholder="10" value="<?= e($edit['porsi_total']??'') ?>" required>
          </div>
          <div class="col-6">
            <label class="form-label small fw-semibold">Batas Pengambilan</label>
            <input class="form-control form-control-sr" type="datetime-local" name="batas" value="<?= $edit?date('Y-m-d\TH:i',strtotime($edit['batas_ambil'])):'' ?>" required>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold">Lokasi Pickup</label>
          <input class="form-control form-control-sr" name="lokasi" placeholder="Contoh: Kantin Teknik / Kos Melati" value="<?= e($edit['lokasi']??'') ?>" required>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold">Deskripsi Singkat</label>
          <textarea class="form-control form-control-sr" rows="2" name="deskripsi" placeholder="Catatan kemasan, kehalalan, dll."><?= e($edit['deskripsi']??'') ?></textarea>
        </div>

        <div class="mb-4">
          <label class="form-label small fw-semibold">Foto Makanan (JPG/PNG/WEBP, maks 2MB)</label>
          <input class="form-control form-control-sr" id="fotoInput" type="file" name="foto" accept="image/*">
          <img id="fotoPreview" src="<?= !empty($edit['foto'])?'uploads/'.e($edit['foto']):'#' ?>" class="img-fluid rounded-3 mt-2 <?= empty($edit['foto'])?'d-none':'' ?>" style="max-height:150px;object-fit:cover;">
        </div>

        <div class="d-flex gap-2">
          <button class="btn btn-sr-primary flex-grow-1 py-2"><i class="bi bi-check2-circle me-1"></i>Simpan Makanan</button>
          <?php if($edit): ?><a class="btn btn-light border rounded-3 py-2" href="donor.php">Batal</a><?php endif; ?>
        </div>
      </form>
    </div>

    <!-- Form Konfirmasi Pengambilan -->
    <div class="card-sr p-4 border-start border-4 border-success">
      <h5 class="fw-bold mb-1"><i class="bi bi-qr-code-scan text-success me-2"></i>Konfirmasi Pengambilan</h5>
      <p class="text-muted small mb-3">Masukkan 8 digit kode klaim dari penerima saat makanan diserahkan.</p>
      <form method="post" class="d-flex gap-2"><?= csrf_field() ?>
        <input type="hidden" name="act" value="konfirmasi">
        <input class="form-control form-control-sr font-monospace text-uppercase fw-bold" name="kode" maxlength="8" placeholder="KODE 8 DIGIT" required>
        <button class="btn btn-sr-primary px-4">Konfirmasi</button>
      </form>
    </div>
  </div>

  <!-- Kolom Kanan: Stok Makanan & Klaim Masuk -->
  <div class="col-lg-7">
    <div class="card-sr p-4 mb-4">
      <h5 class="fw-bold mb-3"><i class="bi bi-box-seam text-success me-2"></i>Stok Makanan Aktif</h5>
      <div class="table-responsive">
        <table class="table table-sr mb-0">
          <thead><tr><th>Makanan</th><th>Lokasi</th><th>Sisa Stok</th><th>Batas</th><th>Aksi</th></tr></thead>
          <tbody>
          <?php if(!$list): ?>
            <tr><td colspan="5" class="text-center text-muted py-4 small">Belum ada makanan yang didonasikan.</td></tr>
          <?php else: foreach($list as $r): ?>
            <tr>
              <td>
                <div class="fw-bold"><?= e($r['nama']) ?></div>
                <span class="badge bg-success-subtle text-success rounded-pill"><?= e($r['kategori']) ?></span>
              </td>
              <td class="small text-muted"><?= e($r['lokasi']) ?></td>
              <td class="fw-bold text-success"><?= $r['porsi_tersedia'] ?> / <?= $r['porsi_total'] ?></td>
              <td class="small"><?= date('d M, H:i', strtotime($r['batas_ambil'])) ?></td>
              <td class="text-nowrap">
                <a class="btn btn-sm btn-outline-primary rounded-3" href="?edit=<?= $r['id_makanan'] ?>" title="Edit"><i class="bi bi-pencil"></i></a>
                <?php if($r['porsi_tersedia']>0): ?>
                <form method="post" class="d-inline" onsubmit="return confirm('Tandai stok makanan ini habis?')"><?= csrf_field() ?>
                  <input type="hidden" name="act" value="habis"><input type="hidden" name="id" value="<?= $r['id_makanan'] ?>">
                  <button class="btn btn-sm btn-outline-warning rounded-3" title="Tandai Habis">Habis</button>
                </form>
                <?php endif; ?>
                <form method="post" class="d-inline" onsubmit="return confirm('Hapus makanan ini?')"><?= csrf_field() ?>
                  <input type="hidden" name="act" value="hapus"><input type="hidden" name="id" value="<?= $r['id_makanan'] ?>">
                  <button class="btn btn-sm btn-outline-danger rounded-3" title="Hapus"><i class="bi bi-trash"></i></button>
                </form>
              </td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <h5 class="fw-bold mb-3"><i class="bi bi-clock-history text-warning me-2"></i>Klaim Masuk & Riwayat Donasi</h5>
    <?php tbl($riw); ?>
  </div>
</div>

<script>
document.getElementById('fotoInput')?.addEventListener('change', function(e){
  const file = e.target.files[0];
  const img = document.getElementById('fotoPreview');
  if(file){ img.src = URL.createObjectURL(file); img.classList.remove('d-none'); }
});
async function saran(){
  const n=document.getElementById('nama').value, box=document.getElementById('ai');
  const r=await (await fetch('ai.php?nama='+encodeURIComponent(n))).json();
  if(!r.id_kategori){box.textContent='AI tidak menemukan saran, pilih manual.';return;}
  box.innerHTML='Saran AI: <b>'+r.nama_kategori+'</b> <button type="button" class="btn btn-sm btn-success py-0 ms-1" id="ok">Konfirmasi & pakai</button>';
  document.getElementById('ok').onclick=()=>{document.getElementById('kat').value=r.id_kategori;box.textContent='✔ Kategori dikonfirmasi: '+r.nama_kategori;};
}
</script>
<?php foot();
