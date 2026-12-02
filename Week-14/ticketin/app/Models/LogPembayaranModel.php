<?php

namespace App\Models;

use CodeIgniter\Model;

class LogPembayaranModel extends Model
{
    protected $table         = 'log_pembayaran';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $updatedField  = '';
    protected $allowedFields = ['pembayaran_id', 'event_id', 'payload', 'signature_valid', 'hasil', 'ip'];
}
