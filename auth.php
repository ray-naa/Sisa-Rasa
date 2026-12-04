<?php
require 'config.php';
if(isset($_GET['out'])){session_destroy();header('Location: index.php');exit;}
$mode=($_GET['m']??'')==='register'?'register':'login';
if(post_ok()){
  $d=db(); $em=strtolower(trim($_POST['email']??'')); $p=$_POST['password']??'';
  if($mode==='register'){
    $n=trim($_POST['nama']??''); $r=$_POST['role']??''; $t=trim($_POST['telepon']??'');
    if(strlen($n)<3||!filter_var($em,FILTER_VALIDATE_EMAIL)||strlen($p)<6||!in_array($r,['donatur','penerima']))
      flash('Input tidak valid (nama min 3, email valid, password min 6).','danger');
    else try{
      $d->prepare("INSERT INTO users(nama,email,password,role,telepon) VALUES(?,?,?,?,?)")->execute([$n,$em,password_hash($p,PASSWORD_DEFAULT),$r,$t]);
      flash('Registrasi berhasil, silakan login.','success'); go('auth.php');
    }catch(PDOException $x){flash('Email sudah terdaftar.','danger');}
  } else {
    $s=$d->prepare("SELECT * FROM users WHERE email=?"); $s->execute([$em]); $u=$s->fetch();
    if($u&&password_verify($p,$u['password'])){
      session_regenerate_id(true);
      $_SESSION['u']=['id'=>$u['id_user'],'nama'=>$u['nama'],'role'=>$u['role']];
      go(['admin'=>'admin.php','donatur'=>'donor.php','penerima'=>'index.php'][$u['role']]);
    } else flash('Email atau password salah.','danger');
  }
}
head($mode==='login'?'Login':'Daftar', true); ?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-10 col-xl-9">
      <div class="card-sr overflow-hidden">
        <div class="row g-0">
          <!-- Sisi Kiri Branding -->
          <div class="col-md-5 p-4 p-lg-5 text-white d-flex flex-column justify-content-between" style="background: linear-gradient(155deg, #10B981 0%, #047857 100%);">
            <div>
              <div class="fw-bold fs-4 d-inline-flex align-items-center gap-2 mb-4">
                <i class="bi bi-flower1"></i> SisaRasa
              </div>
              <h3 class="fw-bold mb-3">Kurangi Limbah Pangan Mulai dari Sekitar Kampus.</h3>
              <p class="small opacity-75">
                Jembatani penyaluran makanan berlebih dari warung makan, katering, kos, dan acara mahasiswa agar tidak terbuang sia-sia.
              </p>
            </div>
            <div class="small opacity-75 pt-4 border-top border-white border-opacity-25">
              <i class="bi bi-shield-check me-1"></i> Gratis untuk komunitas kampus & mitra lokal.
            </div>
          </div>

          <!-- Sisi Kanan Form -->
          <div class="col-md-7 p-4 p-lg-5 bg-white">
            <ul class="nav nav-pills nav-fill bg-light p-1 rounded-3 mb-4">
              <li class="nav-item">
                <a class="nav-link <?= $mode==='login'?'active':'' ?> rounded-3" href="auth.php">Masuk</a>
              </li>
              <li class="nav-item">
                <a class="nav-link <?= $mode==='register'?'active':'' ?> rounded-3" href="auth.php?m=register">Daftar Akun</a>
              </li>
            </ul>

            <h4 class="fw-bold mb-1"><?= $mode==='login'?'Selamat Datang Kembali':'Buat Akun SisaRasa' ?></h4>
            <p class="text-muted small mb-4"><?= $mode==='login'?'Masuk untuk mulai berbagi atau mengklaim makanan.':'Pilih peranmu dan bergabung dengan komunitas SisaRasa.' ?></p>

            <form method="post"><?= csrf_field() ?>
            <?php if($mode==='register'): ?>
              <div class="mb-3">
                <label class="form-label small fw-semibold">Daftar Sebagai</label>
                <div class="row g-2">
                  <div class="col-6">
                    <input type="radio" class="btn-check" name="role" id="rolePenerima" value="penerima" checked>
                    <label class="btn btn-outline-success w-100 text-start p-2 rounded-3" for="rolePenerima">
                      <div class="fw-bold small"><i class="bi bi-mortarboard me-1"></i>Penerima</div>
                      <div style="font-size:0.72rem;" class="text-muted">Mahasiswa / Anak Kos</div>
                    </label>
                  </div>
                  <div class="col-6">
                    <input type="radio" class="btn-check" name="role" id="roleDonatur" value="donatur">
                    <label class="btn btn-outline-success w-100 text-start p-2 rounded-3" for="roleDonatur">
                      <div class="fw-bold small"><i class="bi bi-shop me-1"></i>Donatur</div>
                      <div style="font-size:0.72rem;" class="text-muted">Warung / Katering / Acara</div>
                    </label>
                  </div>
                </div>
              </div>
              <div class="mb-3">
                <label class="form-label small fw-semibold">Nama Lengkap / Nama Usaha</label>
                <input class="form-control form-control-sr" name="nama" placeholder="Contoh: Budi / Warung Bu Sari" required>
              </div>
              <div class="mb-3">
                <label class="form-label small fw-semibold">Nomor Telepon / WhatsApp</label>
                <input class="form-control form-control-sr" name="telepon" placeholder="0812xxxxxxxx">
              </div>
            <?php endif; ?>

              <div class="mb-3">
                <label class="form-label small fw-semibold">Email</label>
                <input class="form-control form-control-sr" type="email" name="email" placeholder="nama@sisarasa.test" required>
              </div>
              <div class="mb-4">
                <label class="form-label small fw-semibold">Password</label>
                <input class="form-control form-control-sr" type="password" name="password" placeholder="Minimal 6 karakter" required>
              </div>

              <button class="btn btn-sr-primary w-100 py-2"><?= $mode==='login'?'Masuk':'Daftar Sekarang' ?></button>
            </form>

            <?php if($mode==='login'): ?>
              <div class="bg-light border rounded-3 p-3 mt-4 small text-muted">
                <div class="fw-bold text-dark mb-1"><i class="bi bi-info-circle text-success me-1"></i>Akun Demo Otomatis:</div>
                <div>Admin: <code>admin@sisarasa.test</code> / <code>admin123</code></div>
                <div>Donatur: <code>donatur@sisarasa.test</code> / <code>donatur123</code></div>
                <div>Penerima: <code>penerima@sisarasa.test</code> / <code>penerima123</code></div>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php foot(true);
