<?php

namespace App\Models;

use CodeIgniter\Model;

class WbsReportModel extends Model
{
    public const CATEGORIES = ['Kecurangan / fraud', 'Penyalahgunaan wewenang', 'Suap / gratifikasi', 'Benturan kepentingan', 'Pelanggaran kode etik', 'Pelanggaran lainnya'];
    public const STATUSES = ['Diterima', 'Diverifikasi', 'Diproses', 'Menunggu informasi', 'Selesai', 'Ditutup'];
    protected $table = 'wbs_reports';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['ticket', 'token_hash', 'identity_mode', 'reporter_name', 'reporter_email', 'reporter_phone', 'category', 'subject', 'reported_person', 'incident_date', 'incident_location', 'message', 'attachment', 'attachment_name', 'status'];
}
