<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class BuatTabelTicketin extends Migration
{
    private function id(): array
    {
        return ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true];
    }

    private function fk(bool $null = false): array
    {
        return ['type' => 'INT', 'unsigned' => true, 'null' => $null];
    }

    private function waktu(bool $hapus = false): array
    {
        return [
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ] + ($hapus ? ['deleted_at' => ['type' => 'DATETIME', 'null' => true]] : []);
    }

    public function up()
    {
        $this->forge->addField([
            'id'                => $this->id(),
            'nama'              => ['type' => 'VARCHAR', 'constraint' => 100],
            'email'             => ['type' => 'VARCHAR', 'constraint' => 100],
            'telepon'           => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'password'          => ['type' => 'VARCHAR', 'constraint' => 255],
            'role'              => ['type' => 'ENUM', 'constraint' => ['admin', 'penyelenggara', 'petugas', 'pelanggan'], 'default' => 'pelanggan'],
            'aktif'             => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            // Token reset sandi disimpan sebagai hash, jadi bocornya tabel tidak membocorkan tautan reset
            'reset_hash'        => ['type' => 'CHAR', 'constraint' => 64, 'null' => true],
            'reset_kedaluwarsa' => ['type' => 'DATETIME', 'null' => true],
        ] + $this->waktu(true));
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('email');
        $this->forge->createTable('users');

        $this->forge->addField([
            'id'   => $this->id(),
            'nama' => ['type' => 'VARCHAR', 'constraint' => 60],
            'slug' => ['type' => 'VARCHAR', 'constraint' => 70],
            'ikon' => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'tag'],
        ] + $this->waktu(true));
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('slug');
        $this->forge->createTable('kategori_acara');

        $this->forge->addField([
            'id'               => $this->id(),
            'penyelenggara_id' => $this->fk(),
            'kategori_id'      => $this->fk(),
            'nama'             => ['type' => 'VARCHAR', 'constraint' => 150],
            'slug'             => ['type' => 'VARCHAR', 'constraint' => 170],
            'deskripsi'        => ['type' => 'TEXT'],
            'syarat'           => ['type' => 'TEXT', 'null' => true],
            'poster'           => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'tanggal'          => ['type' => 'DATE'],
            'jam_mulai'        => ['type' => 'TIME'],
            'jam_selesai'      => ['type' => 'TIME', 'null' => true],
            'tempat'           => ['type' => 'VARCHAR', 'constraint' => 150],
            'kota'             => ['type' => 'VARCHAR', 'constraint' => 60],
            'status'           => ['type' => 'ENUM', 'constraint' => ['draf', 'review', 'terbit', 'arsip'], 'default' => 'draf'],
            'catatan_review'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ] + $this->waktu(true));
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('slug');
        $this->forge->addKey(['status', 'tanggal']);
        $this->forge->addForeignKey('penyelenggara_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('kategori_id', 'kategori_acara', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('acara');

        // Kategori tiket. Stok tersedia = kuota - dipesan - terjual
        $this->forge->addField([
            'id'               => $this->id(),
            'acara_id'         => $this->fk(),
            'nama'             => ['type' => 'VARCHAR', 'constraint' => 80],
            'deskripsi'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'harga'            => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'kuota'            => ['type' => 'INT', 'unsigned' => true],
            'dipesan'          => ['type' => 'INT', 'unsigned' => true, 'default' => 0, 'comment' => 'direservasi, belum dibayar'],
            'terjual'          => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'maks_per_pesanan' => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 5],
            'mulai_jual'       => ['type' => 'DATETIME', 'null' => true],
            'akhir_jual'       => ['type' => 'DATETIME', 'null' => true],
            'aktif'            => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ] + $this->waktu(true));
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('acara_id', 'acara', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('tiket');

        $this->forge->addField([
            'id'              => $this->id(),
            'kode'            => ['type' => 'CHAR', 'constraint' => 13],
            'user_id'         => $this->fk(),
            'acara_id'        => $this->fk(),
            'nama_pemesan'    => ['type' => 'VARCHAR', 'constraint' => 100],
            'email_pemesan'   => ['type' => 'VARCHAR', 'constraint' => 100],
            'telepon_pemesan' => ['type' => 'VARCHAR', 'constraint' => 20],
            'peserta'         => ['type' => 'TEXT', 'comment' => 'JSON: nama peserta, satu per tiket'],
            'subtotal'        => ['type' => 'INT', 'unsigned' => true],
            'biaya_layanan'   => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'total'           => ['type' => 'INT', 'unsigned' => true],
            'status'          => ['type' => 'ENUM', 'constraint' => ['menunggu', 'lunas', 'kedaluwarsa', 'batal'], 'default' => 'menunggu'],
            'kedaluwarsa_at'  => ['type' => 'DATETIME'],
            'lunas_at'        => ['type' => 'DATETIME', 'null' => true],
        ] + $this->waktu());
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('kode');
        $this->forge->addKey(['status', 'kedaluwarsa_at']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('acara_id', 'acara', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('pemesanan');

        // Nama dan harga tiket disalin (snapshot), jadi riwayat tidak berubah saat harga diubah
        $this->forge->addField([
            'id'           => $this->id(),
            'pemesanan_id' => $this->fk(),
            'tiket_id'     => $this->fk(),
            'nama_tiket'   => ['type' => 'VARCHAR', 'constraint' => 80],
            'harga'        => ['type' => 'INT', 'unsigned' => true],
            'qty'          => ['type' => 'TINYINT', 'unsigned' => true],
            'subtotal'     => ['type' => 'INT', 'unsigned' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('pemesanan_id', 'pemesanan', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('tiket_id', 'tiket', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('pemesanan_item');

        $this->forge->addField([
            'id'                => $this->id(),
            'pemesanan_id'      => $this->fk(),
            'referensi'         => ['type' => 'VARCHAR', 'constraint' => 30],
            'metode'            => ['type' => 'ENUM', 'constraint' => ['va_bca', 'va_bni', 'va_mandiri', 'qris', 'gratis']],
            'nomor_va'          => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'jumlah'            => ['type' => 'INT', 'unsigned' => true],
            'status'            => ['type' => 'ENUM', 'constraint' => ['menunggu', 'lunas', 'kedaluwarsa', 'batal'], 'default' => 'menunggu'],
            'diverifikasi_oleh' => $this->fk(true),
            'lunas_at'          => ['type' => 'DATETIME', 'null' => true],
        ] + $this->waktu());
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('pemesanan_id');
        $this->forge->addUniqueKey('referensi');
        $this->forge->addForeignKey('pemesanan_id', 'pemesanan', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('diverifikasi_oleh', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('pembayaran');

        // Semua callback payment gateway dicatat, termasuk yang ditolak
        $this->forge->addField([
            'id'              => $this->id(),
            'pembayaran_id'   => $this->fk(true),
            'event_id'        => ['type' => 'VARCHAR', 'constraint' => 60],
            'payload'         => ['type' => 'TEXT'],
            'signature_valid' => ['type' => 'TINYINT', 'constraint' => 1],
            'hasil'           => ['type' => 'VARCHAR', 'constraint' => 30],
            'ip'              => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['event_id', 'signature_valid']);
        $this->forge->addForeignKey('pembayaran_id', 'pembayaran', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('log_pembayaran');

        // Satu e-ticket per peserta
        $this->forge->addField([
            'id'                => $this->id(),
            'pemesanan_item_id' => $this->fk(),
            'kode'              => ['type' => 'CHAR', 'constraint' => 13],
            'token_qr'          => ['type' => 'CHAR', 'constraint' => 40],
            'nama_peserta'      => ['type' => 'VARCHAR', 'constraint' => 100],
            'status'            => ['type' => 'ENUM', 'constraint' => ['valid', 'terpakai', 'batal'], 'default' => 'valid'],
            'dipakai_at'        => ['type' => 'DATETIME', 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('kode');
        $this->forge->addUniqueKey('token_qr');
        $this->forge->addForeignKey('pemesanan_item_id', 'pemesanan_item', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('e_tiket');

        $this->forge->addField([
            'id'            => $this->id(),
            'e_tiket_id'    => $this->fk(true),
            'acara_id'      => $this->fk(),
            'petugas_id'    => $this->fk(),
            'kode_dipindai' => ['type' => 'VARCHAR', 'constraint' => 100],
            'hasil'         => ['type' => 'ENUM', 'constraint' => ['berhasil', 'sudah_dipakai', 'tidak_valid', 'acara_lain', 'dibatalkan']],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['acara_id', 'created_at']);
        $this->forge->addForeignKey('e_tiket_id', 'e_tiket', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('acara_id', 'acara', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('petugas_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('check_in');

        $this->forge->addField([
            'id'         => $this->id(),
            'acara_id'   => $this->fk(),
            'petugas_id' => $this->fk(),
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['acara_id', 'petugas_id']);
        $this->forge->addForeignKey('acara_id', 'acara', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('petugas_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('petugas_acara');

        $this->forge->addField([
            'id'         => $this->id(),
            'user_id'    => $this->fk(true),
            'aktivitas'  => ['type' => 'VARCHAR', 'constraint' => 40],
            'keterangan' => ['type' => 'VARCHAR', 'constraint' => 255],
            'ip'         => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('log_aktivitas');

        $this->forge->addField([
            'kunci' => ['type' => 'VARCHAR', 'constraint' => 40],
            'nilai' => ['type' => 'VARCHAR', 'constraint' => 255],
        ]);
        $this->forge->addPrimaryKey('kunci');
        $this->forge->createTable('pengaturan');
    }

    public function down()
    {
        foreach (['pengaturan', 'log_aktivitas', 'petugas_acara', 'check_in', 'e_tiket', 'log_pembayaran', 'pembayaran',
            'pemesanan_item', 'pemesanan', 'tiket', 'acara', 'kategori_acara', 'users'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
