<?php require 'config.php';
$kosts = $db->query("SELECT id,nama FROM kost ORDER BY nama")->fetchAll(); $pesan = ''; $err = ''; $wa = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $nama = trim($_POST['nama'] ?? ''); $kamar = trim($_POST['kamar'] ?? ''); $judul = trim($_POST['judul'] ?? ''); $isi = trim($_POST['isi'] ?? ''); $kid = (int)($_POST['kost_id'] ?? 0); $f = '';
  if (!$nama || !$kamar || !$judul || !$isi || !$kid) $err = 'Lengkapi semua kolom sebelum mengirim laporan.';
  elseif (!empty($_FILES['foto']['name']) && !($f = simpan_foto($_FILES['foto']))) $err = 'Foto gagal diunggah. Gunakan JPG, PNG, atau WEBP (maks. 10 MB).';
  if (!$err) {
    $db->prepare("INSERT INTO pengaduan(kost_id,nama,kamar,judul,isi,foto) VALUES(?,?,?,?,?,?)")->execute([$kid, mb_substr($nama,0,100), mb_substr($kamar,0,30), mb_substr($judul,0,120), mb_substr($isi,0,2000), $f]);
    $no = $db->lastInsertId(); $kn = ''; foreach ($kosts as $k) if ($k['id'] == $kid) $kn = $k['nama'];
    $pesan = "Laporan terkirim dengan nomor #$no. Pantau statusnya di daftar bawah."; $wa = wa_link("Halo pengelola, saya $nama (kamar $kamar) melaporkan masalah di $kn: $judul. Nomor laporan #$no."); $_POST = [];
  }
}
$list = $db->query("SELECT p.*, k.nama AS kost FROM pengaduan p JOIN kost k ON k.id=p.kost_id WHERE ".PENGADUAN_AKTIF." ORDER BY p.id DESC LIMIT 30")->fetchAll();
head('Pengaduan Fasilitas', 'pengaduan.php'); ?>
<h1>Pengaduan fasilitas</h1><p class="muted">Lampu mati, keran bocor, WiFi putus? Laporkan di sini, pengelola akan menanggapi.</p>
<?php if($pesan) echo '<p class="notice ok-n">'.e($pesan).' <a href="'.e($wa).'" target="_blank" rel="noopener">Kabari pengelola via WhatsApp</a></p>'; if($err) echo '<p class="notice err-n">'.e($err).'</p>'; ?>
<div class="two"><form class="panel form" method="post" enctype="multipart/form-data">
<label>Kost<select name="kost_id"><?php foreach($kosts as $k) echo '<option value="'.$k['id'].'"'.(($_POST['kost_id'] ?? $_GET['kost'] ?? 0)==$k['id']?' selected':'').'>'.e($k['nama']).'</option>'; ?></select></label>
<label>Nama<input name="nama" value="<?=e($_POST['nama'] ?? '')?>" required></label>
<label>Nomor kamar<input name="kamar" value="<?=e($_POST['kamar'] ?? '')?>" required></label>
<label>Masalah singkat<input name="judul" maxlength="120" placeholder="Contoh: Keran kamar mandi bocor" value="<?=e($_POST['judul'] ?? '')?>" required></label>
<label>Detail masalah<textarea name="isi" rows="4" required><?=e($_POST['isi'] ?? '')?></textarea></label>
<label>Foto kerusakan (opsional)<input type="file" name="foto" accept="image/*"></label>
<button class="btn">Kirim laporan</button></form>
<div><h2>Laporan terbaru</h2><?php if(!$list) echo '<p class="empty">Belum ada laporan.</p>'; foreach($list as $p): ?>
<div class="item"><div class="row"><b>#<?=$p['id']?> <?=e($p['judul'])?></b><span class="st s-<?=strtolower(str_replace(' ','',e($p['status'])))?>"><?=e($p['status'])?></span></div>
<p class="muted"><?=e($p['kost'])?> · Kamar <?=e($p['kamar'])?> · <?=e(date('d M Y', strtotime($p['dibuat'])))?></p>
<?php if($p['foto']) echo '<a href="uploads/'.e($p['foto']).'" target="_blank"><img class="lamp" src="uploads/'.e($p['foto']).'" alt="Foto laporan" loading="lazy"></a>'; ?>
<?php if($p['tanggapan']) echo '<p class="resp"><b>Tanggapan pengelola:</b> '.e($p['tanggapan']).'</p>'; ?></div><?php endforeach; ?></div></div>
<?php foot();
