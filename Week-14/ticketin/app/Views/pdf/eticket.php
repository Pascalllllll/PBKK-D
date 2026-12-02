<!DOCTYPE html>
<html><head><meta charset="utf-8"><style>
    @page { margin: 28px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #1f2937; }
    .tiket { border: 1px solid #c7d2fe; border-radius: 12px; overflow: hidden; }
    .kepala { background: #312e81; color: #fff; padding: 16px 20px; }
    .kepala .kecil { color: #c7d2fe; font-size: 10px; }
    .kepala h1 { margin: 4px 0 0; font-size: 18px; }
    .poster { width: 100%; height: 190px; }
    table.isi { width: 100%; border-collapse: collapse; }
    table.isi td { padding: 14px 20px; vertical-align: top; }
    .label { color: #6b7280; font-size: 9px; text-transform: uppercase; letter-spacing: 1px; }
    .nilai { font-size: 13px; font-weight: bold; margin-bottom: 10px; }
    .sobek { border-top: 2px dashed #d1d5db; }
    .kode { font-family: 'DejaVu Sans Mono', monospace; font-size: 16px; font-weight: bold; letter-spacing: 1px; }
    .catatan { color: #6b7280; font-size: 9px; padding: 0 20px 16px; }
</style></head>
<body>
<div class="tiket">
    <div class="kepala"><div class="kecil">TICKETIN · E-TICKET · <?= esc($t['kode_pesanan']) ?></div><h1><?= esc($t['acara']) ?></h1></div>
    <?php if ($poster): ?><img class="poster" src="<?= $poster ?>"><?php endif ?>
    <table class="isi"><tr>
        <td style="width:60%">
            <div class="label">Peserta</div><div class="nilai"><?= esc($t['nama_peserta']) ?></div>
            <div class="label">Kategori tiket</div><div class="nilai"><?= esc($t['nama_tiket']) ?></div>
            <div class="label">Tanggal &amp; jam</div><div class="nilai"><?= tanggal($t['tanggal']) ?>, <?= jam($t['jam_mulai'], $t['jam_selesai']) ?></div>
            <div class="label">Lokasi</div><div class="nilai"><?= esc($t['tempat']) ?>, <?= esc($t['kota']) ?></div>
        </td>
        <td style="width:40%; text-align:center">
            <img src="<?= $qr ?>" style="width:190px; height:190px">
            <div class="kode"><?= esc($t['kode']) ?></div>
        </td>
    </tr></table>
    <div class="sobek"></div>
    <p class="catatan" style="padding-top:12px">Tunjukkan QR Code ini di pintu masuk. Satu tiket berlaku untuk satu orang dan hanya bisa dipindai sekali. Jangan bagikan QR Code ke orang lain.</p>
</div>
</body></html>
