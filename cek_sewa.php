<?php require 'config.php';
$no = (int)($_GET['no'] ?? 0); $hp = preg_replace('/\D/', '', $_GET['hp'] ?? ''); $b = null; $err = '';
if ($no || $hp) {
  if (!$no || !$hp) $err = 'Isi nomor pengajuan dan nomor WhatsApp.';
  else { $s = $db->prepare("SELECT b.*, k.nama AS kost FROM booking b JOIN kost k ON k.id=b.kost_id WHERE b.id=?"); $s->execute([$no]); $r = $s->fetch();
    if ($r && hp_intl($r['hp']) === hp_intl($hp)) $b = $r; else $err = 'Nomor pengajuan atau nomor WhatsApp tidak cocok.'; }
}
$arti = ['Baru'=>'Pengajuan diterima dan menunggu ditinjau pengelola.', 'Dihubungi'=>'Pengelola sudah memproses pengajuan Anda. Cek WhatsApp untuk informasi lanjutan.', 'Disetujui'=>'Pengajuan disetujui. Silakan hubungi pengelola untuk pembayaran dan serah terima kamar.', 'Ditolak'=>'Mohon maaf, pengajuan belum dapat disetujui. Anda bisa mengajukan ke kost lain atau menanyakan alasannya ke pengelola.'];
head('Cek Pengajuan', 'cek_sewa.php'); ?>
<h1>Cek status pengajuan sewa</h1><p class="muted">Masukkan nomor pengajuan dan nomor WhatsApp yang Anda pakai saat mengajukan.</p>
<?php if($err) echo '<p class="notice err-n">'.e($err).'</p>'; ?>
<form class="panel form narrow" method="get"><label>Nomor pengajuan<input name="no" inputmode="numeric" placeholder="Contoh: 5" value="<?=$no?:''?>" required></label>
<label>Nomor WhatsApp<input name="hp" inputmode="tel" placeholder="0857xxxxxxx" value="<?=e($_GET['hp'] ?? '')?>" required></label><button class="btn">Cek status</button></form>
<?php if($b): ?><div class="item"><div class="row"><b>Pengajuan #<?=$b['id']?> · <?=e($b['kost'])?></b><span class="st s-<?=strtolower($b['status'])==='baru'?'baru':(in_array($b['status'],['Disetujui'])?'selesai':'diproses')?>"><?=e($b['status'])?></span></div>
<p class="muted">Atas nama <?=e($b['nama'])?> · masuk <?=e($b['tanggal_masuk'])?> · <?=$b['durasi']?> bulan</p>
<p><?=e($arti[$b['status']] ?? '')?></p>
<?php if($b['tanggapan']) echo '<p class="resp"><b>Pesan pengelola:</b> '.e($b['tanggapan']).'</p>'; ?>
<?php if($b['status']==='Disetujui') echo '<p><a class="btn" href="'.e(wa_link('Halo, saya '.$b['nama'].', pengajuan sewa saya #'.$b['id'].' di '.$b['kost'].' sudah disetujui. Saya ingin lanjut ke pembayaran.')).'" target="_blank" rel="noopener">Hubungi pengelola via WhatsApp</a></p>'; ?></div><?php endif; ?>
<?php foot();
