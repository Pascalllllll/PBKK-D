<!DOCTYPE html>
<html><head><meta charset="utf-8"><style>
    @page { margin: 28px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5px; color: #1f2937; }
    h1 { font-size: 15px; margin: 0; color: #312e81; }
    .sub { color: #6b7280; margin-bottom: 10px; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #312e81; color: #fff; text-align: left; padding: 5px; }
    td { padding: 4px 5px; border-bottom: 1px solid #e5e7eb; }
    tr:nth-child(even) td { background: #f9fafb; }
    .kanan { text-align: right; }
    tfoot td { font-weight: bold; border-top: 2px solid #312e81; background: #fff !important; }
</style></head>
<body>
<h1>Ticketin · <?= esc($lap['judul']) ?></h1>
<div class="sub">Periode <?= tanggal($lap['filter']['dari'], false) ?> s.d. <?= tanggal($lap['filter']['sampai'], false) ?> · <?= esc($acaraNama) ?> · dicetak <?= tanggal(date('Y-m-d H:i:s'), false, true) ?></div>
<table>
    <thead><tr><?php foreach ($lap['kolom'] as $k): ?><th class="<?= in_array($k, $lap['uang'], true) ? 'kanan' : '' ?>"><?= $k ?></th><?php endforeach ?></tr></thead>
    <tbody>
    <?php foreach ($lap['rows'] as $r): ?><tr><?php foreach ($lap['kolom'] as $k): ?><td class="<?= in_array($k, $lap['uang'], true) ? 'kanan' : '' ?>"><?= in_array($k, $lap['uang'], true) ? rupiah($r[$k]) : (str_contains($k, 'Tanggal') || str_contains($k, 'Waktu') ? tanggal($r[$k], false, str_contains($k, 'Waktu')) : esc($r[$k])) ?></td><?php endforeach ?></tr><?php endforeach ?>
    <?php if ($lap['rows'] === []): ?><tr><td colspan="<?= count($lap['kolom']) ?>">Tidak ada data.</td></tr><?php endif ?>
    </tbody>
    <?php if ($lap['total'] && $lap['rows']): ?><tfoot><tr><?php foreach ($lap['kolom'] as $i => $k): ?><td class="<?= isset($lap['total'][$k]) ? 'kanan' : '' ?>"><?= isset($lap['total'][$k]) ? rupiah($lap['total'][$k]) : ($i === 0 ? 'Total' : '') ?></td><?php endforeach ?></tr></tfoot><?php endif ?>
</table>
</body></html>
