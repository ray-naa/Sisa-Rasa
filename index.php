<?php
require 'config.php'; $d=db();
$q=trim($_GET['q']??''); $k=(int)($_GET['k']??0); $l=trim($_GET['l']??'');
$st=$d->query("SELECT
 (SELECT COUNT(*) FROM makanan WHERE porsi_tersedia>0 AND batas_ambil>NOW()) total_makanan,
 (SELECT COALESCE(SUM(porsi_tersedia),0) FROM makanan WHERE batas_ambil>NOW()) tersedia,
 (SELECT COALESCE(SUM(jumlah_porsi),0) FROM klaim WHERE status='diambil') tersalur,
 (SELECT COUNT(*) FROM users WHERE role='donatur') mitra_donatur")->fetch();
$sql="SELECT m.*,k.nama_kategori,u.nama donatur FROM makanan m JOIN kategori k ON k.id_kategori=m.id_kategori JOIN users u ON u.id_user=m.id_donatur
 WHERE m.porsi_tersedia>0 AND m.batas_ambil>NOW() AND m.nama LIKE ? AND m.lokasi LIKE ?";
$par=["%$q%","%$l%"]; if($k){$sql.=" AND m.id_kategori=?";$par[]=$k;}
$s=$d->prepare($sql." ORDER BY m.batas_ambil"); $s->execute($par); $rows=$s->fetchAll();
$kat=$d->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();
head('Beranda'); ?>

<!-- Hero Banner Kontras -->
<div class="hero-banner mb-4">
  <div class="row align-items-center">
    <div class="col-lg-8">
      <div class="hero-badge mb-3">
        <i class="bi bi-recycle"></i> Zero Food Waste Komunitas Kampus
      </div>
      <h1 class="fw-bold display-6 mb-2" style="letter-spacing: -0.02em;">
        Selamatkan Makanan Berlebih, <span style="color:#FDE68A;">Bagikan Kehangatan.</span>
      </h1>
      <p class="mb-0 text-white-50" style="max-width: 620px;">
        Salurkan dan temukan makanan layak konsumsi di sekitar kampus, kos, warung makan, katering, dan acara mahasiswa sebelum melewati batas waktu konsumsi.
      </p>
    </div>
  </div>
</div>

<!-- 4 Kartu Statistik Ringkas -->
<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon bg-success-subtle text-success"><i class="bi bi-basket2-fill"></i></div>
      <div>
        <div class="fs-4 fw-bold lh-1"><?= (int)$st['total_makanan'] ?></div>
        <div class="small text-muted mt-1">Makanan Tersedia</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon" style="background:#D1FAE5;color:#047857;"><i class="bi bi-box2-heart-fill"></i></div>
      <div>
        <div class="fs-4 fw-bold lh-1"><?= (int)$st['tersedia'] ?></div>
        <div class="small text-muted mt-1">Total Porsi Tersedia</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon bg-warning-subtle text-warning"><i class="bi bi-check-circle-fill"></i></div>
      <div>
        <div class="fs-4 fw-bold lh-1"><?= (int)$st['tersalur'] ?></div>
        <div class="small text-muted mt-1">Porsi Tersalurkan</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-shop"></i></div>
      <div>
        <div class="fs-4 fw-bold lh-1"><?= (int)$st['mitra_donatur'] ?></div>
        <div class="small text-muted mt-1">Mitra Donatur</div>
      </div>
    </div>
  </div>
</div>

<!-- Search & Filter Bar Terpadu -->
<form method="get" class="search-bar-wrapper mb-4">
  <div class="row g-2 align-items-center">
    <div class="col-12 col-md-4">
      <div class="input-group">
        <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
        <input class="form-control form-control-sr border-start-0" name="q" value="<?= e($q) ?>" placeholder="Cari nama makanan...">
      </div>
    </div>
    <div class="col-6 col-md-3">
      <select class="form-select form-select-sr" name="k">
        <option value="0">Semua kategori</option>
        <?php foreach($kat as $c) echo '<option value="'.$c['id_kategori'].'"'.($k==$c['id_kategori']?' selected':'').'>'.e($c['nama_kategori']).'</option>'; ?>
      </select>
    </div>
    <div class="col-6 col-md-3">
      <div class="input-group">
        <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-geo-alt"></i></span>
        <input class="form-control form-control-sr border-start-0" name="l" value="<?= e($l) ?>" placeholder="Lokasi kampus / kos...">
      </div>
    </div>
    <div class="col-12 col-md-2 d-flex gap-2">
      <button class="btn btn-sr-primary w-100"><i class="bi bi-funnel me-1"></i>Cari</button>
      <?php if($q!==''||$k||$l!==''): ?>
        <a href="index.php" class="btn btn-light border rounded-3" title="Reset Filter"><i class="bi bi-x-lg"></i></a>
      <?php endif; ?>
    </div>
  </div>
</form>

<!-- Grid Kartu Makanan -->
<div class="row g-4">
<?php
$catThemes = [
  'Makanan Berat' => ['cat-theme-berat', 'bi-egg-fried'],
  'Roti & Kue'    => ['cat-theme-roti', 'bi-cake2'],
  'Minuman'       => ['cat-theme-minuman', 'bi-cup-straw'],
  'Buah & Sayur'  => ['cat-theme-sayur', 'bi-flower2'],
];
foreach($rows as $m):
  $tot   = max(1, (int)$m['porsi_total']);
  $rem   = (int)$m['porsi_tersedia'];
  $pct   = min(100, round(($rem / $tot) * 100));
  $theme = $catThemes[$m['nama_kategori']] ?? ['cat-theme-default', 'bi-bag-heart'];
?>
 <div class="col-12 col-md-6 col-lg-4">
  <div class="card-sr card-food h-100 d-flex flex-column">
   <div class="food-img-wrapper">
    <?php if($m['foto'] && file_exists(__DIR__.'/uploads/'.$m['foto'])): ?>
      <img src="uploads/<?= e($m['foto']) ?>" alt="<?= e($m['nama']) ?>">
    <?php else: ?>
      <div class="food-placeholder <?= $theme[0] ?>">
        <i class="bi <?= $theme[1] ?> fs-1 mb-1"></i>
        <span class="small fw-bold"><?= e($m['nama_kategori']) ?></span>
      </div>
    <?php endif; ?>
    <span class="badge-category"><?= e($m['nama_kategori']) ?></span>
   </div>

   <div class="p-3 p-md-4 d-flex flex-column flex-grow-1">
    <h5 class="fw-bold mb-1 text-truncate" title="<?= e($m['nama']) ?>"><?= e($m['nama']) ?></h5>
    <p class="text-muted small mb-3" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
      <?= e($m['deskripsi'] ?: 'Makanan layak konsumsi siap diambil di lokasi.') ?>
    </p>

    <div class="small text-muted mb-1 d-flex align-items-center gap-2">
      <i class="bi bi-shop text-success"></i>
      <span class="fw-semibold text-dark"><?= e($m['donatur']) ?></span>
    </div>
    <div class="small text-muted mb-3 d-flex align-items-center gap-2">
      <i class="bi bi-geo-alt-fill text-danger"></i>
      <span><?= e($m['lokasi']) ?></span>
    </div>

    <div class="mb-3">
      <span class="badge-deadline">
        <i class="bi bi-clock-history"></i> Ambil sebelum <?= date('H:i, d M', strtotime($m['batas_ambil'])) ?>
      </span>
    </div>

    <div class="mt-auto pt-3 border-top">
      <div class="d-flex justify-content-between small mb-1">
        <span class="text-muted fw-medium">Sisa Stok</span>
        <span class="fw-bold text-success"><?= $rem ?> / <?= $tot ?> porsi</span>
      </div>
      <div class="progress-sr mb-3">
        <div class="progress-bar" style="width: <?= $pct ?>%"></div>
      </div>

      <?php if(me()&&me()['role']==='penerima'): ?>
      <form method="post" action="claim.php" class="d-flex gap-2"><?= csrf_field() ?>
       <input type="hidden" name="id" value="<?= $m['id_makanan'] ?>">
       <input class="form-control form-control-sr text-center fw-bold" style="width:80px;" type="number" name="jumlah" min="1" max="<?= $m['porsi_tersedia'] ?>" value="1" required>
       <button class="btn btn-sr-primary flex-grow-1"><i class="bi bi-bag-plus me-1"></i>Klaim Sekarang</button>
      </form>
      <?php elseif(!me()): ?>
      <a href="auth.php" class="btn btn-outline-success w-100 rounded-3 fw-semibold">Login sebagai Penerima</a>
      <?php endif; ?>
    </div>
   </div>
  </div>
 </div>
<?php endforeach; if(!$rows): ?>
 <div class="col-12">
  <div class="card-sr p-5 text-center">
   <i class="bi bi-emoji-smile fs-1 text-muted mb-2 d-block"></i>
   <h5 class="fw-bold">Tidak ada makanan tersedia saat ini</h5>
   <p class="text-muted small mb-0">Coba ubah filter pencarian atau cek kembali beberapa saat lagi.</p>
  </div>
 </div>
<?php endif; ?>
</div>
<?php foot();