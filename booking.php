<?php require 'config.php';
$st = $db->prepare("SELECT * FROM kost WHERE id=?"); $st->execute([(int)($_GET['kost'] ?? $_POST['kost_id'] ?? 0)]); $k = $st->fetch();
if (!$k) { http_response_code(404); head('Tidak ditemukan'); echo '<p class="empty">Kost tidak ditemukan. <a href="index.php">Kembali ke katalog</a></p>'; foot(); exit; }
$err = ''; $wa = ''; $ok = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $nama = trim($_POST['nama'] ?? ''); $hp = preg_replace('/\D/', '', $_POST['hp'] ?? ''); $tgl = $_POST['tanggal'] ?? ''; $dur = (int)($_POST['durasi'] ?? 0); $cat = trim($_POST['catatan'] ?? '');
  $d = DateTime::createFromFormat('Y-m-d', $tgl);
  if (!$nama) $err = 'Nama wajib diisi.';
  elseif (strlen($hp) < 9 || strlen($hp) > 15) $err = 'Nomor HP/WhatsApp tidak valid.';
  elseif (!$d || $tgl < date('Y-m-d')) $err = 'Pilih tanggal masuk hari ini atau setelahnya.';
  elseif ($dur < 1 || $dur > 36) $err = 'Durasi sewa 1 sampai 36 bulan.';
  elseif ($k['kamar_tersedia'] < 1) $err = 'Maaf, kamar sudah penuh.';
  else {
    $db->prepare("INSERT INTO booking(kost_id,nama,hp,tanggal_masuk,durasi,catatan) VALUES(?,?,?,?,?,?)")->execute([$k['id'], mb_substr($nama,0,100), $hp, $tgl, $dur, mb_substr($cat,0,1000)]);
    $no = $db->lastInsertId(); $ok = "Pengajuan #$no terkirim. Simpan nomor ini untuk mengecek status kapan saja di menu Cek Pengajuan.";
    $wa = wa_link("Halo, saya $nama ingin menyewa kamar di {$k['nama']} mulai $tgl selama $dur bulan. Nomor pengajuan #$no."); $_POST = [];
  }
}
head('Ajukan Sewa'); ?>
<p><a href="kost.php?id=<?=$k['id']?>">← <?=e($k['nama'])?></a></p><h1>Ajukan sewa kamar</h1>
<p class="muted"><?=e($k['nama'])?> · <?=rp($k['harga'])?>/bulan · <?=$k['kamar_tersedia']?> kamar kosong</p>
<?php if($ok) echo '<p class="notice ok-n">'.e($ok).'</p><p><a class="btn" href="'.e($wa).'" target="_blank" rel="noopener">Kabari pengelola via WhatsApp</a> <a class="btn ghost" href="cek_sewa.php?no='.$no.'&hp='.e($hp).'">Cek status pengajuan</a></p>'; if($err) echo '<p class="notice err-n">'.e($err).'</p>'; ?>
<form class="panel form narrow" method="post"><input type="hidden" name="kost_id" value="<?=$k['id']?>">
<label>Nama lengkap<input name="nama" value="<?=e($_POST['nama'] ?? '')?>" required></label>
<label>Nomor WhatsApp<input name="hp" inputmode="tel" placeholder="0857xxxxxxx" value="<?=e($_POST['hp'] ?? '')?>" required></label>
<label>Tanggal mulai masuk<input type="date" name="tanggal" min="<?=date('Y-m-d')?>" value="<?=e($_POST['tanggal'] ?? '')?>" required></label>
<label>Lama sewa (bulan)<input type="number" name="durasi" min="1" max="36" value="<?=e($_POST['durasi'] ?? 6)?>" required></label>
<label>Catatan (opsional)<textarea name="catatan" rows="3"><?=e($_POST['catatan'] ?? '')?></textarea></label>
<button class="btn">Kirim pengajuan</button></form>
<?php foot();