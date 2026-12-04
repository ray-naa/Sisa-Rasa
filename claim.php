<?php
require 'config.php'; need(['penerima']);
if(!post_ok()) go('index.php');
$d=db(); $id=(int)($_POST['id']??0); $j=(int)($_POST['jumlah']??0);
if($j<1){flash('Jumlah porsi tidak valid.','danger');go('index.php');}
try{
  $d->beginTransaction();
  $s=$d->prepare("SELECT porsi_tersedia, batas_ambil>NOW() aktif FROM makanan WHERE id_makanan=? FOR UPDATE"); // kunci baris
  $s->execute([$id]); $r=$s->fetch();
  if(!$r||!$r['aktif']) throw new Exception('Makanan tidak tersedia / batas waktu lewat.');
  if($j>$r['porsi_tersedia']) throw new Exception('Jumlah melebihi stok tersedia ('.$r['porsi_tersedia'].' porsi).');
  $d->prepare("UPDATE makanan SET porsi_tersedia=porsi_tersedia-? WHERE id_makanan=?")->execute([$j,$id]);
  $kode=strtoupper(bin2hex(random_bytes(4)));
  $d->prepare("INSERT INTO klaim(id_makanan,id_penerima,jumlah_porsi,kode_klaim) VALUES(?,?,?,?)")->execute([$id,me()['id'],$j,$kode]);
  $d->commit();
  flash("Klaim berhasil! Kode pengambilan Anda: $kode",'success'); go('my.php');
}catch(Exception $x){
  if($d->inTransaction()) $d->rollBack();
  flash($x instanceof PDOException?'Gagal memproses klaim.':$x->getMessage(),'danger'); go('index.php');
}
