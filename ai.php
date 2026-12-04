<?php
// Saran kategori (AI sederhana berbasis kata kunci). Hasil HANYA saran; donatur wajib konfirmasi.
require 'config.php'; need(['donatur']); header('Content-Type: application/json');
$n=' '.strtolower($_GET['nama']??'').' ';
$map=['Makanan Berat'=>['nasi','ayam','soto','mie','mi ','bakso','rendang','lauk','sate','gulai','pecel','geprek'],
 'Roti & Kue'=>['roti','kue','donat','brownies','bolu','pastry','cake','martabak'],
 'Minuman'=>['teh','kopi','jus','susu','es ','air ','minuman'],
 'Buah & Sayur'=>['buah','sayur','apel','jeruk','pisang','bayam','wortel','salad','tomat']];
$best='';$max=0;
foreach($map as $kat=>$ws){$c=0;foreach($ws as $w)if(strpos($n,$w)!==false)$c++; if($c>$max){$max=$c;$best=$kat;}}
$s=db()->prepare("SELECT id_kategori,nama_kategori FROM kategori WHERE nama_kategori=?"); $s->execute([$best]); $r=$s->fetch();
echo json_encode($r?:['id_kategori'=>null,'nama_kategori'=>null]);
