<?php require 'config.php';
$q = trim($_GET['q'] ?? ''); $tipe = $_GET['tipe'] ?? ''; $ada = isset($_GET['ada']); $urut = $_GET['urut'] ?? 'murah';
$order = ['murah'=>'k.harga ASC', 'mahal'=>'k.harga DESC', 'baru'=>'k.id DESC'][$urut] ?? 'k.harga ASC';
$w = "WHERE (k.nama LIKE :q1 OR k.lokasi LIKE :q2)"; $p = [':q1'=>"%$q%", ':q2'=>"%$q%"];
if ($tipe) { $w .= " AND k.tipe=:t"; $p[':t'] = $tipe; }
if ($ada) $w .= " AND k.kamar_tersedia>0";
$per = 9; $c = $db->prepare("SELECT COUNT(*) FROM kost k $w"); $c->execute($p); $total = (int)$c->fetchColumn();
$maks = max(1, (int)ceil($total / $per)); $hal = min($maks, max(1, (int)($_GET['hal'] ?? 1)));
$st = $db->prepare("SELECT k.*, (SELECT file FROM foto_kost f WHERE f.kost_id=k.id ORDER BY f.id LIMIT 1) AS cover FROM kost k $w ORDER BY $order LIMIT $per OFFSET " . (($hal-1)*$per));
$st->execute($p); $rows = $st->fetchAll();
head('Katalog Kost', 'index.php'); ?>
<section class="hero"><h1>Cari kost yang pas, tahu kondisinya sebelum pindah.</h1>
<p>Lihat harga, lokasi, fasilitas, dan kamar kosong. Ada masalah di kost? Laporkan dan pantau tindak lanjutnya.</p>
<form class="filter" method="get"><input name="q" value="<?=e($q)?>" placeholder="Cari nama atau lokasi">
<select name="tipe"><option value="">Semua tipe</option><?php foreach(['Putra','Putri','Campur'] as $t) echo '<option'.($tipe===$t?' selected':'').'>'.$t.'</option>'; ?></select>
<select name="urut"><?php foreach(['murah'=>'Termurah','mahal'=>'Termahal','baru'=>'Terbaru'] as $v=>$l) echo '<option value="'.$v.'"'.($urut===$v?' selected':'').'>'.$l.'</option>'; ?></select>
<label class="chk"><input type="checkbox" name="ada" <?=$ada?'checked':''?>> Ada kamar kosong</label><button>Cari kost</button></form></section>
<p class="muted"><?=$total?> kost ditemukan</p>
<?php if(!$rows): ?><p class="empty">Belum ada kost yang cocok. Coba ubah kata kunci atau filter.</p><?php endif; ?>
<div class="grid"><?php foreach($rows as $k): $u = foto_url($k); ?>
<a class="card" href="kost.php?id=<?=$k['id']?>">
<div class="foto" style="<?= $u ? "background-image:url('".e($u)."')" : '' ?>"><?= $u ? '' : e(mb_substr($k['nama'],5,1)) ?><span class="tag"><?=e($k['tipe'])?></span></div>
<div class="body"><h3><?=e($k['nama'])?></h3><p class="muted"><?=e($k['lokasi'])?></p>
<div class="row"><b class="harga"><?=rp($k['harga'])?><small>/bulan</small></b>
<span class="<?= $k['kamar_tersedia']>0?'ok':'full' ?>"><?= $k['kamar_tersedia']>0 ? $k['kamar_tersedia'].' kamar kosong' : 'Penuh' ?></span></div></div></a>
<?php endforeach; ?></div>
<?php if($maks > 1): $qs = $_GET; ?><nav class="pager"><?php for($i=1;$i<=$maks;$i++){ $qs['hal']=$i; echo $i==$hal ? '<b>'.$i.'</b>' : '<a href="?'.e(http_build_query($qs)).'">'.$i.'</a>'; } ?></nav><?php endif;
foot();
