<?php

namespace App\Models;

use CodeIgniter\Model;

class ComplaintModel extends Model
{
    public const CATEGORIES = ['Tabungan', 'Deposito', 'Pembiayaan', 'Pelayanan', 'Lainnya'];
    public const STATUSES = ['Diterima', 'Diverifikasi', 'Menunggu data pelapor', 'Diproses', 'Selesai', 'Ditutup'];

    protected $table = 'complaints';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['ticket', 'token_hash', 'name', 'mother_name', 'email', 'phone', 'category', 'subject', 'message', 'status', 'attachment', 'attachment_name', 'email_sent', 'source'];
}
