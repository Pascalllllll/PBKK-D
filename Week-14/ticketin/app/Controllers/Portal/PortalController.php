<?php

namespace App\Controllers\Portal;

use App\Controllers\BaseController;
use App\Models\AcaraModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Dasar semua controller portal. Kepemilikan data diatur di satu tempat:
 * admin melihat semua acara, penyelenggara hanya acaranya, petugas hanya acara yang ditugaskan.
 */
abstract class PortalController extends BaseController
{
    /** ID acara yang boleh diakses user ini, atau null bila boleh semua (admin). */
    protected function lingkup(): ?array
    {
        return match (user('role')) {
            'admin'         => null,
            // Query builder baru, bukan model bersama yang mungkin sedang menyusun query lain
            'penyelenggara' => array_map('intval', array_column(db_connect()->table('acara')->select('id')->where(['penyelenggara_id' => user('id'), 'deleted_at' => null])->get()->getResultArray(), 'id')),
            'petugas'       => array_map('intval', array_column(db_connect()->table('petugas_acara')->select('acara_id')->where('petugas_id', user('id'))->get()->getResultArray(), 'acara_id')),
            default         => [],
        };
    }

    /** Acara di dalam lingkup user; acara di luar lingkup dianggap tidak ada (404). */
    protected function acara(int $id): array
    {
        $ids = $this->lingkup();
        if ($ids !== null && ! in_array($id, $ids, true)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return model(AcaraModel::class)->lengkap()->where('acara.id', $id)->first() ?? throw PageNotFoundException::forPageNotFound();
    }

    /** Daftar [id => nama] acara dalam lingkup, untuk dropdown filter. */
    protected function pilihanAcara(): array
    {
        $ids = $this->lingkup();
        $q   = db_connect()->table('acara')->select('id, nama')->where('deleted_at', null)->orderBy('tanggal', 'DESC');
        if ($ids !== null) {
            $q->whereIn('id', $ids ?: [0]);
        }

        return array_column($q->get()->getResultArray(), 'nama', 'id');
    }
}
