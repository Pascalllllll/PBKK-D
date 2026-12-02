<?= $this->extend('layouts/portal') ?>

<?= $this->section('content') ?>
<div class="stat p-0">
    <div class="table-responsive"><table class="table align-middle mb-0 small">
        <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Keterangan</th><th>IP</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr><td class="text-nowrap"><?= tanggal($r['created_at'], false, true) ?></td><td><?= $r['nama'] ? esc($r['nama']) . ' <span class="badge peran-' . $r['role'] . '">' . \App\Models\UserModel::ROLE[$r['role']] . '</span>' : '<span class="text-secondary">-</span>' ?></td>
                <td><code><?= esc($r['aktivitas']) ?></code></td><td><?= esc($r['keterangan']) ?></td><td class="font-monospace"><?= esc($r['ip'] ?? '-') ?></td></tr>
        <?php endforeach ?>
        </tbody>
    </table></div>
    <div class="p-3"><?= $pager->links('default', 'bs5') ?></div>
</div>
<?= $this->endSection() ?>
