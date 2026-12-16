<?php require 'config.php';
$st = $db->prepare("SELECT * FROM kost WHERE id=?"); $st->execute([(int)($_GET['id'] ?? 0)]); $k = $st->fetch();
if (!$k) { http_response_code(404); head('Tidak ditemukan'); echo '<p class="empty">Kost tidak ditemukan. <a href="index.php">Kembali ke katalog</a></p>'; foot(); exit; }
$fs = $db->prepare("SELECT file FROM foto_kost WHERE kost_id=? ORDER BY id"); $fs->execute([$k['id']]);
$fotos = array_map(fn($r) => 'uploads/' . $r['file'], $fs->fetchAll()); if (!$fotos && $k['foto']) $fotos = [$k['foto']];
head($k['nama']); $wa = wa_link('Halo, saya tertarik dengan ' . $k['nama']); $mq = rawurlencode($k['lokasi']); ?>
<p><a href="index.php">← Semua kost</a></p>
<div class="detail"><div>
<div class="foto big" id="utama" style="<?= $fotos ? "background-image:url('".e($fotos[0])."')" : '' ?>"><?= $fotos ? '' : e(mb_substr($k['nama'],5,1)) ?></div>
<?php if(count($fotos) > 1): ?><div class="thumbs"><?php foreach($fotos as $f) echo '<button type="button" class="thumb" aria-label="Lihat foto" style="background-image:url(\''.e($f).'\')" onclick="document.getElementById(\'utama\').style.backgroundImage=this.style.backgroundImage"></button>'; ?></div><?php endif; ?>
<h1><?=e($k['nama'])?> <span class="tag in"><?=e($k['tipe'])?></span></h1>
<p class="muted"><?=e($k['lokasi'])?></p><p><?=nl2br(e($k['deskripsi']))?></p>
<h2>Fasilitas</h2><ul class="chips"><?php foreach(explode(',', $k['fasilitas']) as $f) if(trim($f)) echo '<li>'.e(trim($f)).'</li>'; ?></ul>
<h2>Peraturan kost</h2><ul class="rules"><?php foreach(preg_split('/\R/', $k['peraturan']) as $r) if(trim($r)) echo '<li>'.e(trim($r)).'</li>'; ?></ul>
<h2>Lokasi</h2><iframe class="map" loading="lazy" title="Peta lokasi" src="https://www.google.com/maps?q=<?=$mq?>&output=embed"></iframe>
<p><a class="btn ghost" href="https://www.google.com/maps/dir/?api=1&destination=<?=$mq?>" target="_blank" rel="noopener">Buka rute di Google Maps</a></p>
</div><aside class="panel"><b class="harga"><?=rp($k['harga'])?><small>/bulan</small></b>
<p class="<?= $k['kamar_tersedia']>0?'ok':'full' ?>"><?= $k['kamar_tersedia']>0 ? $k['kamar_tersedia'].' dari '.$k['kamar_total'].' kamar kosong' : 'Semua kamar terisi' ?></p>
<?php if($k['kamar_tersedia']>0) echo '<a class="btn" href="booking.php?kost='.$k['id'].'">Ajukan sewa kamar</a>'; ?>
<a class="btn ghost" href="<?=e($wa)?>" target="_blank" rel="noopener">Tanya via WhatsApp</a>
<a class="btn ghost" href="pengaduan.php?kost=<?=$k['id']?>">Laporkan masalah fasilitas</a></aside></div>
<?php foot();
