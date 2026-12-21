<?php

namespace App\Models;

use CodeIgniter\Model;

class CareerVacancyModel extends Model
{
    public const STATUSES = ['draft' => 'Draft', 'published' => 'Dipublikasikan', 'closed' => 'Ditutup'];
    public const TYPES = ['Tetap', 'Kontrak', 'Magang', 'Lainnya'];
    protected $table = 'career_vacancies';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['title', 'location', 'employment_type', 'description', 'requirements', 'application_instructions', 'application_email', 'deadline', 'status'];

    public static function today(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
    }

    public function visible(): self
    {
        return $this->where('status', 'published')->groupStart()->where('deadline', null)->orWhere('deadline >=', self::today())->groupEnd();
    }
}
