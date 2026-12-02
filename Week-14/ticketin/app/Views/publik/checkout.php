<?= $this->extend('layouts/publik') ?>

<?= $this->section('content') ?>
<?php $a = $acara; $n = array_sum($jumlah); $peserta = old('peserta') ?? []; $gratis = $subtotal === 0; ?>
<div class="container">
    <a class="small" href="<?= url_to('acara.detail', $a['slug']) ?>"><i class="bi bi-arrow-left"></i> Kembali ke acara</a>
    <h1 class="h4 fw-bold mt-1 mb-3">Checkout</h1>
    <?= form_open(url_to('pesan.buat', $a['slug']), ['novalidate' => true]) ?>
    <?php foreach ($jumlah as $id => $q): ?><input type="hidden" name="jumlah[<?= $id ?>]" value="<?= $q ?>"><?php endforeach ?>
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="kotak p-4 mb-3">
                <h2 class="h6 fw-bold mb-3">1. Data pemesan</h2>
                <div class="mb-3">
                    <label class="form-label" for="nama">Nama lengkap</label>
                    <input class="form-control<?= invalid('nama') ?>" id="nama" name="nama" value="<?= old('nama', user('nama')) ?>"><?= field_error('nama') ?>
                </div>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label" for="email">Email</label><input class="form-control<?= invalid('email') ?>" type="email" id="email" name="email" value="<?= old('email', user('email')) ?>"><?= field_error('email') ?></div>
                    <div class="col-md-6"><label class="form-label" for="telepon">Nomor HP</label><input class="form-control<?= invalid('telepon') ?>" id="telepon" name="telepon" value="<?= old('telepon', model(\App\Models\UserModel::class)->find(user('id'))['telepon'] ?? '') ?>" placeholder="08..."><?= field_error('telepon') ?></div>
                </div>
            </div>
            <div class="kotak p-4 mb-3">
                <h2 class="h6 fw-bold mb-1">2. Data peserta</h2>
                <p class="small text-secondary">Nama peserta dicetak di e-ticket. Satu tiket untuk satu orang.</p>
                <?php $i = 0; foreach ($baris as $b): for ($k = 1; $k <= $b['qty']; $k++, $i++): ?>
                    <div class="mb-2">
                        <label class="form-label small mb-1" for="peserta<?= $i ?>"><?= esc($b['nama']) ?> · peserta <?= $k ?></label>
                        <input class="form-control<?= isset(session('errors')["peserta.{$i}"]) ? ' is-invalid' : '' ?>" id="peserta<?= $i ?>" name="peserta[]" value="<?= esc($peserta[$i] ?? ($i === 0 ? user('nama') : '')) ?>" placeholder="Nama sesuai identitas">
                    </div>
                <?php endfor; endforeach ?>
            </div>
            <?php if (! $gratis): ?>
            <div class="kotak p-4">
                <h2 class="h6 fw-bold mb-3">3. Metode pembayaran</h2>
                <div class="row g-2">
                    <?php foreach ($metode as $k => $v): ?>
                        <div class="col-sm-6">
                            <label class="baris-tiket d-flex align-items-center gap-2 h-100" style="cursor:pointer">
                                <input class="form-check-input mt-0" type="radio" name="metode" value="<?= $k ?>" <?= old('metode', 'va_bca') === $k ? 'checked' : '' ?>>
                                <i class="bi <?= $k === 'qris' ? 'bi-qr-code' : 'bi-bank' ?>"></i> <?= $v ?>
                            </label>
                        </div>
                    <?php endforeach ?>
                </div>
            </div>
            <?php endif ?>
        </div>
        <div class="col-lg-5">
            <div class="kotak p-4 panel-tiket">
                <div class="d-flex gap-3 mb-3">
                    <img class="thumb" style="width:96px" src="<?= poster_url($a['poster']) ?>" alt="">
                    <div><div class="fw-bold"><?= esc($a['nama']) ?></div><div class="small text-secondary"><?= tanggal($a['tanggal']) ?> · <?= jam($a['jam_mulai']) ?><br><?= esc($a['tempat']) ?>, <?= esc($a['kota']) ?></div></div>
                </div>
                <?php foreach ($baris as $b): ?>
                    <div class="d-flex justify-content-between small mb-1"><span><?= esc($b['nama']) ?> × <?= $b['qty'] ?></span><span><?= rupiah($b['harga'] * $b['qty']) ?></span></div>
                <?php endforeach ?>
                <hr>
                <div class="d-flex justify-content-between small mb-1"><span class="text-secondary">Subtotal</span><span><?= rupiah($subtotal) ?></span></div>
                <div class="d-flex justify-content-between small mb-1"><span class="text-secondary">Biaya layanan</span><span><?= rupiah($biaya) ?></span></div>
                <div class="d-flex justify-content-between fw-bold fs-5 my-3"><span>Total</span><span class="harga"><?= rupiah($subtotal + $biaya) ?></span></div>
                <button class="btn btn-primary btn-lg w-100"><?= $gratis ? 'Ambil Tiket Gratis' : 'Buat Pesanan' ?></button>
                <p class="small text-secondary mt-2 mb-0"><?= $gratis ? 'E-ticket langsung terbit setelah pesanan dibuat.' : 'Kuota tiket ditahan selama ' . pengaturan('batas_bayar_menit') . ' menit sampai pembayaran selesai.' ?></p>
            </div>
        </div>
    </div>
    <?= form_close() ?>
</div>
<?= $this->endSection() ?>
