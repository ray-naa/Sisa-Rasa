<?php
require 'config.php'; need(['penerima']); $d=db();
if(post_ok()){ // batalkan klaim -> stok kembali
  try{
    $d->beginTransaction();
    $s=$d->prepare("SELECT id_makanan,jumlah_porsi FROM klaim WHERE id_klaim=? AND id_penerima=? AND status='menunggu' FOR UPDATE");
    $s->execute([(int)$_POST['id'],me()['id']]); $k=$s->fetch();
    if(!$k) throw new Exception('Klaim tidak bisa dibatalkan.');
    $d->prepare("UPDATE klaim SET status='batal' WHERE id_klaim=?")->execute([(int)$_POST['id']]);
    $d->prepare("UPDATE makanan SET porsi_tersedia=porsi_tersedia+? WHERE id_makanan=?")->execute([$k['jumlah_porsi'],$k['id_makanan']]);
    $d->commit(); flash('Klaim dibatalkan dan stok dikembalikan.','success');
  }catch(Exception $x){ if($d->inTransaction())$d->rollBack(); flash($x->getMessage(),'danger'); }
  go('my.php');
}
$s=$d->prepare("SELECT c.*,m.nama,m.lokasi,m.batas_ambil,u.nama donatur,kf.waktu_konfirmasi FROM klaim c JOIN makanan m ON m.id_makanan=c.id_makanan JOIN users u ON u.id_user=m.id_donatur LEFT JOIN konfirmasi_pengambilan kf ON kf.id_klaim=c.id_klaim WHERE c.id_penerima=? ORDER BY c.tanggal_klaim DESC");
$s->execute([me()['id']]); $rows=$s->fetchAll();
$aktif=array_filter($rows, fn($r)=>$r['status']==='menunggu');
$riwayat=array_filter($rows, fn($r)=>$r['status']!=='menunggu');
$cls=['menunggu'=>'warning','diambil'=>'success','batal'=>'secondary','kadaluarsa'=>'danger'];
head('Klaim Saya'); ?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
  <div>
    <h3 class="fw-bold mb-1">Klaim & Riwayat Penyaluran</h3>
    <p class="text-muted small mb-0">Tunjukkan kode pengambilan kepada donatur saat menjemput makanan di lokasi.</p>
  </div>
  <a href="index.php" class="btn btn-sr-primary"><i class="bi bi-plus-circle me-1"></i>Cari Makanan Lain</a>
</div>

<ul class="nav nav-pills gap-2 mb-4">
  <li class="nav-item">
    <button class="nav-link active rounded-pill px-4" data-bs-toggle="pill" data-bs-target="#tab-aktif" type="button">
      Klaim Aktif <span class="badge bg-white text-success ms-1"><?= count($aktif) ?></span>
    </button>
  </li>
  <li class="nav-item">
    <button class="nav-link rounded-pill px-4" data-bs-toggle="pill" data-bs-target="#tab-riwayat" type="button">
      Riwayat Penyaluran <span class="badge bg-secondary-subtle text-dark ms-1"><?= count($riwayat) ?></span>
    </button>
  </li>
</ul>

<div class="tab-content">
  <!-- Tab Klaim Aktif -->
  <div class="tab-pane fade show active" id="tab-aktif">
    <?php if(!$aktif): ?>
      <div class="card-sr p-5 text-center">
        <i class="bi bi-bag-dash fs-1 text-muted mb-2 d-block"></i>
        <h6 class="fw-bold">Belum ada klaim aktif</h6>
        <p class="text-muted small mb-3">Jelajahi makanan berlebih di sekitar kampusmu sekarang.</p>
        <a href="index.php" class="btn btn-sr-primary">Jelajahi Makanan</a>
      </div>
    <?php else: ?>
      <div class="row g-3">
      <?php foreach($aktif as $r): ?>
        <div class="col-md-6">
          <div class="card-sr p-4 border-start border-4 border-warning h-100 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="badge bg-warning-subtle text-warning-emphasis px-3 py-1 rounded-pill fw-semibold">
                <i class="bi bi-hourglass-split me-1"></i>Menunggu Diambil
              </span>
              <span class="small text-muted">Jumlah: <strong><?= $r['jumlah_porsi'] ?> porsi</strong></span>
            </div>

            <h5 class="fw-bold mt-2 mb-1"><?= e($r['nama']) ?></h5>
            <div class="small text-muted mb-1"><i class="bi bi-shop text-success me-1"></i>Donatur: <strong><?= e($r['donatur']) ?></strong></div>
            <div class="small text-muted mb-3"><i class="bi bi-geo-alt-fill text-danger me-1"></i><?= e($r['lokasi']) ?></div>

            <div class="bg-light border rounded-3 p-3 text-center mb-3">
              <div class="small text-muted text-uppercase fw-semibold" style="letter-spacing:0.05em;">Kode Pengambilan</div>
              <div class="fs-3 fw-bold text-success font-monospace"><?= e($r['kode_klaim']) ?></div>
              <div class="small text-muted">Tunjukkan kode ini kepada donatur</div>
            </div>

            <div class="mb-3">
              <span class="badge-deadline"><i class="bi bi-clock"></i> Ambil sebelum <?= date('H:i, d M Y', strtotime($r['batas_ambil'])) ?></span>
            </div>

            <form method="post" class="mt-auto" onsubmit="return confirm('Yakin ingin membatalkan klaim ini?')"><?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= $r['id_klaim'] ?>">
              <button class="btn btn-outline-danger w-100 rounded-3">Batalkan Klaim</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- Tab Riwayat -->
  <div class="tab-pane fade" id="tab-riwayat">
    <div class="card-sr overflow-hidden">
      <div class="table-responsive">
        <table class="table table-sr mb-0">
          <thead>
            <tr><th>Makanan</th><th>Lokasi & Donatur</th><th>Porsi</th><th>Kode</th><th>Batas Ambil</th><th>Status</th></tr>
          </thead>
          <tbody>
          <?php if(!$riwayat): ?>
            <tr><td colspan="6" class="text-center text-muted py-4 small">Belum ada riwayat penyaluran.</td></tr>
          <?php else: foreach($riwayat as $r): ?>
            <tr>
              <td class="fw-bold"><?= e($r['nama']) ?></td>
              <td class="small text-muted"><?= e($r['donatur']) ?> — <?= e($r['lokasi']) ?></td>
              <td><?= $r['jumlah_porsi'] ?> porsi</td>
              <td><code class="fw-bold text-dark"><?= e($r['kode_klaim']) ?></code></td>
              <td class="small"><?= e($r['batas_ambil']) ?></td>
              <td>
                <span class="badge bg-<?= $cls[$r['status']] ?>-subtle text-<?= $cls[$r['status']] ?> rounded-pill px-3 text-capitalize"><?= e($r['status']) ?></span>
                <?= $r['waktu_konfirmasi']?'<br><small class="text-muted">'.e($r['waktu_konfirmasi']).'</small>':'' ?>
              </td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php foot();
