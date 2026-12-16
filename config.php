<?php
session_start();
define('ADMIN_PASS', '123admin');          // GANTI sebelum online!
define('WA', '6285786115563');             // Nomor WhatsApp pengelola (awali 62, tanpa + dan spasi)
define('NAMA_SITUS', 'KostKu');

// ===== Pengaturan MySQL (XAMPP: biarkan bawaan) =====
define('DB_HOST', 'localhost');
define('DB_NAME', 'kostku11');
define('DB_USER', 'root');
define('DB_PASS', '');
// ====================================================

try {
  $db = new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS);
} catch (PDOException $x) {
  try { // coba buat database otomatis (berhasil di XAMPP; di hosting buat database lewat cPanel)
    $tmp = new PDO('mysql:host='.DB_HOST.';charset=utf8mb4', DB_USER, DB_PASS);
    $tmp->exec('CREATE DATABASE IF NOT EXISTS `'.DB_NAME.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $db = new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS);
  } catch (PDOException $y) { http_response_code(500); exit('Tidak bisa terhubung ke MySQL. Periksa DB_HOST, DB_NAME, DB_USER, DB_PASS di config.php dan pastikan MySQL sudah menyala.'); }
}
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$db->exec("CREATE TABLE IF NOT EXISTS kost(id INT AUTO_INCREMENT PRIMARY KEY, nama VARCHAR(100), tipe VARCHAR(10), lokasi VARCHAR(255), harga INT, kamar_total INT, kamar_tersedia INT, foto VARCHAR(500) DEFAULT '', deskripsi TEXT, fasilitas TEXT, peraturan TEXT) CHARACTER SET utf8mb4");
$db->exec("CREATE TABLE IF NOT EXISTS pengaduan(id INT AUTO_INCREMENT PRIMARY KEY, kost_id INT, nama VARCHAR(100), kamar VARCHAR(30), judul VARCHAR(120), isi TEXT, status VARCHAR(20) DEFAULT 'Baru', tanggapan TEXT, dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP, selesai_at DATETIME NULL, foto VARCHAR(255) DEFAULT '') CHARACTER SET utf8mb4");
function ada_kolom($t, $k) { global $db; return (bool)$db->query("SHOW COLUMNS FROM `$t` LIKE '$k'")->fetch(); }
if (!ada_kolom('pengaduan', 'foto')) $db->exec("ALTER TABLE pengaduan ADD foto VARCHAR(255) DEFAULT ''");
$db->exec("CREATE TABLE IF NOT EXISTS foto_kost(id INT AUTO_INCREMENT PRIMARY KEY, kost_id INT, file VARCHAR(255)) CHARACTER SET utf8mb4");
$db->exec("CREATE TABLE IF NOT EXISTS booking(id INT AUTO_INCREMENT PRIMARY KEY, kost_id INT, nama VARCHAR(100), hp VARCHAR(20), tanggal_masuk DATE, durasi INT, catatan TEXT, status VARCHAR(20) DEFAULT 'Baru', dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP) CHARACTER SET utf8mb4");
if (!ada_kolom('booking', 'tanggapan')) $db->exec("ALTER TABLE booking ADD tanggapan TEXT");
// Pengaduan berstatus Selesai tidak ditampilkan lagi setelah 24 jam (datanya tetap tersimpan di MySQL)
define('PENGADUAN_AKTIF', "(p.status<>'Selesai' OR p.selesai_at IS NULL OR p.selesai_at > NOW() - INTERVAL 24 HOUR)");
if (!$db->query("SELECT COUNT(*) FROM kost")->fetchColumn()) {
  $s = $db->prepare("INSERT INTO kost(nama,tipe,lokasi,harga,kamar_total,kamar_tersedia,foto,deskripsi,fasilitas,peraturan) VALUES(?,?,?,?,?,?,?,?,?,?)");
  $s->execute(['Kost Melati','Putri','Jl. Merdeka No. 12, Ungaran',650000,12,3,'','Kost bersih dan tenang, 10 menit dari kampus dan pasar. Cocok untuk mahasiswi dan karyawati.','Kasur,Lemari,WiFi,Kamar mandi dalam,Dapur bersama,Parkir motor',"Jam malam 22.00\nTamu tidak boleh menginap\nDilarang merokok di dalam kamar\nBayar kost paling lambat tanggal 5"]);
  $s->execute(['Kost Anggrek','Putra','Jl. Diponegoro No. 5, Ungaran',550000,8,0,'','Kamar luas dengan sirkulasi udara baik, dekat terminal dan pusat kuliner.','Kasur,Lemari,WiFi,Kamar mandi luar,Parkir motor',"Jam malam 23.00\nDilarang membawa hewan peliharaan\nJaga kebersihan area bersama"]);
  $s->execute(['Kost Cemara','Campur','Jl. Soekarno-Hatta No. 88, Ungaran',900000,20,7,'','Kost modern dengan AC dan kamar mandi dalam, ada area jemur dan ruang santai.','AC,Kasur,Lemari,WiFi,Kamar mandi dalam,Dapur bersama,Parkir mobil & motor,CCTV',"Tamu lawan jenis hanya di ruang tamu\nListrik token terpisah\nDilarang membuat kebisingan setelah 22.00"]);
}
function simpan_foto($f) { // validasi, kecilkan (jika GD aktif), simpan ke folder uploads; mengembalikan nama file atau null
  if (!$f || ($f['error'] ?? 1) !== UPLOAD_ERR_OK || $f['size'] > 10*1024*1024) return null;
  $info = @getimagesize($f['tmp_name']);
  if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP])) return null;
  $dir = __DIR__ . '/uploads';
  if (!is_dir($dir)) { mkdir($dir, 0775, true); file_put_contents("$dir/.htaccess", "<FilesMatch \"\\.(php|phtml|phar)$\">\nRequire all denied\n</FilesMatch>\nOptions -Indexes\n"); }
  $nama = bin2hex(random_bytes(8));
  if (function_exists('imagecreatefromstring')) {
    $im = @imagecreatefromstring(file_get_contents($f['tmp_name'])); if (!$im) return null;
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) { $ex = @exif_read_data($f['tmp_name']); $rot = [3=>180, 6=>-90, 8=>90][$ex['Orientation'] ?? 1] ?? 0; if ($rot) $im = imagerotate($im, $rot, 0); }
    if (imagesx($im) > 1280) $im = imagescale($im, 1280);
    imagejpeg($im, "$dir/$nama.jpg", 82); imagedestroy($im); return "$nama.jpg";
  }
  $ext = [IMAGETYPE_JPEG=>'jpg', IMAGETYPE_PNG=>'png', IMAGETYPE_WEBP=>'webp'][$info[2]];
  return move_uploaded_file($f['tmp_name'], "$dir/$nama.$ext") ? "$nama.$ext" : null;
}
function simpan_banyak($key) { $out = [];
  if (!empty($_FILES[$key]['name']) && is_array($_FILES[$key]['name'])) foreach ($_FILES[$key]['name'] as $i => $n) if ($n !== '') $out[] = simpan_foto(['tmp_name'=>$_FILES[$key]['tmp_name'][$i], 'error'=>$_FILES[$key]['error'][$i], 'size'=>$_FILES[$key]['size'][$i]]);
  return array_values(array_filter($out)); }
function hapus_file($f) { $p = __DIR__ . '/uploads/' . basename((string)$f); if ($f && is_file($p)) @unlink($p); }
function foto_url($k) { return !empty($k['cover']) ? 'uploads/' . $k['cover'] : ($k['foto'] ?? ''); }
function wa_link($teks, $no = WA) { return 'https://wa.me/' . $no . '?text=' . rawurlencode($teks); }
function hp_intl($h) { $h = preg_replace('/\D/', '', $h); return $h[0] === '0' ? '62' . substr($h, 1) : $h; }
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function rp($n){ return 'Rp ' . number_format((int)$n, 0, ',', '.'); }
function head($judul, $aktif = '') {
  $m = ['index.php'=>'Katalog','pengaduan.php'=>'Pengaduan Fasilitas','cek_sewa.php'=>'Cek Pengajuan'];
  echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($judul).' – '.NAMA_SITUS.'</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;800&family=Figtree:wght@400;500;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="assets/style.css"></head><body>
<header class="top"><div class="wrap bar"><a class="logo" href="index.php">'.NAMA_SITUS.'</a><nav>';
  foreach ($m as $u => $t) echo '<a href="'.$u.'"'.($aktif===$u?' class="on"':'').'>'.$t.'</a>';
  echo '<a href="admin.php">Admin</a></nav></div></header><main class="wrap">';
}
function foot() { echo '</main><footer><div class="wrap">© '.date('Y').' '.NAMA_SITUS.' · Sistem informasi dan pengaduan kost</div></footer></body></html>'; }
