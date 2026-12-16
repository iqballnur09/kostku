<?php require 'config.php';
if (isset($_GET['keluar'])) { session_destroy(); header('Location: admin.php'); exit; }
if (isset($_POST['pass'])) { if (hash_equals(ADMIN_PASS, $_POST['pass'])) { $_SESSION['adm'] = 1; header('Location: admin.php'); exit; } $err = 'Kata sandi salah.'; }
if (empty($_SESSION['adm'])) { head('Login Admin'); ?>
<form class="panel form narrow" method="post"><h1>Masuk admin</h1><?php if(!empty($err)) echo '<p class="notice err-n">'.e($err).'</p>'; ?>
<label>Kata sandi<input type="password" name="pass" required autofocus></label><button class="btn">Masuk</button></form><?php foot(); exit; }

function tambah_foto($kid) { global $db; foreach (simpan_banyak('fotos') as $f) $db->prepare("INSERT INTO foto_kost(kost_id,file) VALUES(?,?)")->execute([$kid, $f]); }
$a = $_POST['aksi'] ?? ''; $to = 'admin.php'; $id = (int)($_POST['id'] ?? 0);
if ($a === 'tanggapi') $db->prepare("UPDATE pengaduan SET status=?, tanggapan=?, selesai_at=IF(?='Selesai', COALESCE(selesai_at, NOW()), NULL) WHERE id=?")->execute([$_POST['status'], trim($_POST['tanggapan']), $_POST['status'], $id]);
if ($a === 'booking') $db->prepare("UPDATE booking SET status=?, tanggapan=? WHERE id=?")->execute([$_POST['status'], trim($_POST['tanggapan']), $id]);
if ($a === 'stok') $db->prepare("UPDATE kost SET kamar_tersedia=?, harga=? WHERE id=?")->execute([(int)$_POST['tersedia'], (int)$_POST['harga'], $id]);
if ($a === 'tambah') { $db->prepare("INSERT INTO kost(nama,tipe,lokasi,harga,kamar_total,kamar_tersedia,deskripsi,fasilitas,peraturan) VALUES(?,?,?,?,?,?,?,?,?)")->execute([trim($_POST['nama']),$_POST['tipe'],trim($_POST['lokasi']),(int)$_POST['harga'],(int)$_POST['kamar_total'],(int)$_POST['kamar_tersedia'],trim($_POST['deskripsi']),trim($_POST['fasilitas']),trim($_POST['peraturan'])]); tambah_foto($db->lastInsertId()); }
if ($a === 'edit') { $db->prepare("UPDATE kost SET nama=?,tipe=?,lokasi=?,harga=?,kamar_total=?,kamar_tersedia=?,deskripsi=?,fasilitas=?,peraturan=? WHERE id=?")->execute([trim($_POST['nama']),$_POST['tipe'],trim($_POST['lokasi']),(int)$_POST['harga'],(int)$_POST['kamar_total'],(int)$_POST['kamar_tersedia'],trim($_POST['deskripsi']),trim($_POST['fasilitas']),trim($_POST['peraturan']),$id]); tambah_foto($id); $to = "admin.php?edit=$id&ok=1"; }
if ($a === 'hapus_foto') { $s = $db->prepare("SELECT * FROM foto_kost WHERE id=?"); $s->execute([$id]); if ($r = $s->fetch()) { hapus_file($r['file']); $db->prepare("DELETE FROM foto_kost WHERE id=?")->execute([$id]); $to = 'admin.php?edit='.$r['kost_id']; } }
if ($a === 'sampul') { $s = $db->prepare("SELECT * FROM foto_kost WHERE id=?"); $s->execute([$id]); if ($r = $s->fetch()) { $m = $db->prepare("SELECT MIN(id) FROM foto_kost WHERE kost_id=?"); $m->execute([$r['kost_id']]); $first = (int)$m->fetchColumn();
  if ($first && $first != $id) { $db->prepare("UPDATE foto_kost SET file=? WHERE id=?")->execute(['__tmp', $id]); $fa = $db->query("SELECT file FROM foto_kost WHERE id=$first")->fetchColumn(); $db->prepare("UPDATE foto_kost SET file=? WHERE id=?")->execute([$r['file'], $first]); $db->prepare("UPDATE foto_kost SET file=? WHERE id=?")->execute([$fa, $id]); } $to = 'admin.php?edit='.$r['kost_id']; } }
if ($a === 'hapus') { foreach ($db->query("SELECT file FROM foto_kost WHERE kost_id=$id") as $r) hapus_file($r['file']); foreach ($db->query("SELECT foto FROM pengaduan WHERE kost_id=$id") as $r) hapus_file($r['foto']);
  foreach (['foto_kost','pengaduan','booking'] as $t) $db->exec("DELETE FROM $t WHERE kost_id=$id"); $db->exec("DELETE FROM kost WHERE id=$id"); }
if ($a) { header("Location: $to"); exit; }

if (isset($_GET['edit'])) { $st = $db->prepare("SELECT * FROM kost WHERE id=?"); $st->execute([(int)$_GET['edit']]); $k = $st->fetch();
if ($k) { $fs = $db->prepare("SELECT * FROM foto_kost WHERE kost_id=? ORDER BY id"); $fs->execute([$k['id']]); $fotos = $fs->fetchAll(); head('Edit kost'); ?>
<p><a href="admin.php">← Kembali ke panel</a></p><h1>Edit <?=e($k['nama'])?></h1>
<?php if(isset($_GET['ok'])) echo '<p class="notice ok-n">Perubahan tersimpan.</p>'; ?>
<h2>Foto</h2><?php if(!$fotos) echo '<p class="muted">Belum ada foto. Unggah lewat form di bawah.</p>'; ?>
<div class="adm-foto"><?php foreach($fotos as $i => $f): ?><div class="af"><div class="thumb big" style="background-image:url('uploads/<?=e($f['file'])?>')"></div>
<form method="post" class="inl"><input type="hidden" name="id" value="<?=$f['id']?>"><?php if($i>0) echo '<button class="btn ghost" name="aksi" value="sampul">Jadikan sampul</button>'; else echo '<span class="st s-selesai">Sampul</span>'; ?><button class="btn ghost" name="aksi" value="hapus_foto" onclick="return confirm('Hapus foto ini?')">Hapus</button></form></div><?php endforeach; ?></div>
<form class="panel form" method="post" enctype="multipart/form-data"><input type="hidden" name="aksi" value="edit"><input type="hidden" name="id" value="<?=$k['id']?>">
<label>Tambah foto (boleh pilih beberapa)<input type="file" name="fotos[]" accept="image/*" multiple></label>
<label>Nama<input name="nama" value="<?=e($k['nama'])?>" required></label>
<label>Tipe<select name="tipe"><?php foreach(['Putra','Putri','Campur'] as $t) echo '<option'.($k['tipe']===$t?' selected':'').'>'.$t.'</option>'; ?></select></label>
<label>Alamat / lokasi<input name="lokasi" value="<?=e($k['lokasi'])?>" required></label>
<label>Harga per bulan<input type="number" name="harga" value="<?=$k['harga']?>" required></label>
<label>Jumlah kamar<input type="number" name="kamar_total" value="<?=$k['kamar_total']?>" required></label>
<label>Kamar kosong<input type="number" name="kamar_tersedia" value="<?=$k['kamar_tersedia']?>" required></label>
<label>Deskripsi<textarea name="deskripsi" rows="3"><?=e($k['deskripsi'])?></textarea></label>
<label>Fasilitas (pisahkan dengan koma)<input name="fasilitas" value="<?=e($k['fasilitas'])?>"></label>
<label>Peraturan (satu per baris)<textarea name="peraturan" rows="6"><?=e($k['peraturan'])?></textarea></label>
<button class="btn">Simpan perubahan</button></form><?php foot(); exit; } }

$ps = $db->query("SELECT p.*, k.nama AS kost FROM pengaduan p JOIN kost k ON k.id=p.kost_id WHERE ".PENGADUAN_AKTIF." ORDER BY (p.status='Selesai'), p.id DESC")->fetchAll();
$bs = $db->query("SELECT b.*, k.nama AS kost FROM booking b JOIN kost k ON k.id=b.kost_id ORDER BY (b.status IN ('Disetujui','Ditolak')), b.id DESC LIMIT 50")->fetchAll();
$ks = $db->query("SELECT * FROM kost ORDER BY nama")->fetchAll();
head('Admin'); ?>
<div class="row"><h1>Panel pengelola</h1><a href="?keluar=1">Keluar</a></div>
<p><b><?=count(array_filter($ps, fn($p)=>$p['status']==='Baru'))?></b> pengaduan baru · <b><?=count(array_filter($bs, fn($b)=>$b['status']==='Baru'))?></b> pengajuan sewa baru</p>
<h2>Pengajuan sewa</h2><?php if(!$bs) echo '<p class="empty">Belum ada pengajuan.</p>'; foreach($bs as $b): ?>
<form class="item" method="post"><input type="hidden" name="aksi" value="booking"><input type="hidden" name="id" value="<?=$b['id']?>">
<b>#<?=$b['id']?> <?=e($b['nama'])?></b> <span class="muted">· <?=e($b['kost'])?> · masuk <?=e($b['tanggal_masuk'])?> · <?=$b['durasi']?> bulan</span>
<?php if($b['catatan']) echo '<p>'.nl2br(e($b['catatan'])).'</p>'; ?>
<div class="inl"><a class="btn ghost" href="<?=e(wa_link('Halo '.$b['nama'].', kami dari '.$b['kost'].' '.sprintf(['Baru'=>'menanggapi pengajuan sewa Anda #%d.','Dihubungi'=>'menindaklanjuti pengajuan sewa Anda #%d.','Disetujui'=>'mengabarkan bahwa pengajuan sewa Anda #%d disetujui.','Ditolak'=>'mengabarkan bahwa pengajuan sewa Anda #%d belum dapat disetujui.'][$b['status']] ?? 'menanggapi pengajuan #%d.', $b['id']).($b['tanggapan'] ? ' '.$b['tanggapan'] : ''), hp_intl($b['hp'])))?>" target="_blank" rel="noopener">WhatsApp <?=e($b['hp'])?></a>
<input name="tanggapan" placeholder="Pesan untuk calon penghuni (opsional)" value="<?=e($b['tanggapan'])?>"><select name="status"><?php foreach(['Baru','Dihubungi','Disetujui','Ditolak'] as $s) echo '<option'.($b['status']===$s?' selected':'').'>'.$s.'</option>'; ?></select><button class="btn">Simpan</button></div></form><?php endforeach; ?>
<h2>Pengaduan masuk</h2><p class="muted">Pengaduan berstatus Selesai otomatis hilang dari web setelah 24 jam (data tetap ada di MySQL).</p>
<?php if(!$ps) echo '<p class="empty">Belum ada pengaduan.</p>'; foreach($ps as $p): ?>
<form class="item" method="post"><input type="hidden" name="aksi" value="tanggapi"><input type="hidden" name="id" value="<?=$p['id']?>">
<b>#<?=$p['id']?> <?=e($p['judul'])?></b><p class="muted"><?=e($p['kost'])?> · Kamar <?=e($p['kamar'])?> · <?=e($p['nama'])?> · <?=e($p['dibuat'])?></p><p><?=nl2br(e($p['isi']))?></p>
<?php if($p['foto']) echo '<a href="uploads/'.e($p['foto']).'" target="_blank"><img class="lamp" src="uploads/'.e($p['foto']).'" alt="Foto laporan" loading="lazy"></a>'; ?>
<div class="inl"><select name="status"><?php foreach(['Baru','Diproses','Selesai'] as $s) echo '<option'.($p['status']===$s?' selected':'').'>'.$s.'</option>'; ?></select>
<input name="tanggapan" placeholder="Tanggapan untuk penghuni" value="<?=e($p['tanggapan'])?>"><button class="btn">Simpan</button></div></form><?php endforeach; ?>
<h2>Kelola kost</h2><?php foreach($ks as $k): ?>
<form class="item inl" method="post"><input type="hidden" name="id" value="<?=$k['id']?>"><b><?=e($k['nama'])?></b>
<label>Kamar kosong <input type="number" name="tersedia" min="0" max="<?=$k['kamar_total']?>" value="<?=$k['kamar_tersedia']?>"></label>
<label>Harga <input type="number" name="harga" value="<?=$k['harga']?>"></label>
<button class="btn" name="aksi" value="stok">Perbarui</button><a class="btn ghost" href="?edit=<?=$k['id']?>">Edit lengkap & foto</a><button class="btn ghost" name="aksi" value="hapus" onclick="return confirm('Hapus kost ini beserta foto, pengaduan, dan pengajuannya?')">Hapus</button></form><?php endforeach; ?>
<h3>Tambah kost baru</h3><form class="panel form" method="post" enctype="multipart/form-data"><input type="hidden" name="aksi" value="tambah">
<label>Foto (boleh pilih beberapa, foto pertama jadi sampul)<input type="file" name="fotos[]" accept="image/*" multiple></label>
<label>Nama<input name="nama" required></label><label>Tipe<select name="tipe"><option>Putra</option><option>Putri</option><option>Campur</option></select></label>
<label>Alamat / lokasi<input name="lokasi" required></label><label>Harga per bulan<input type="number" name="harga" required></label>
<label>Jumlah kamar<input type="number" name="kamar_total" required></label><label>Kamar kosong<input type="number" name="kamar_tersedia" required></label>
<label>Deskripsi<textarea name="deskripsi" rows="3"></textarea></label>
<label>Fasilitas (pisahkan dengan koma)<input name="fasilitas"></label><label>Peraturan (satu per baris)<textarea name="peraturan" rows="3"></textarea></label><button class="btn">Tambah kost</button></form>
<?php foot();
