<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class CheckComplaints extends BaseCommand
{
    protected $group = 'Pengaduan';
    protected $name = 'complaints:check';
    protected $description = 'Periksa kebutuhan penyimpanan pengaduan tanpa mengubah data atau mengirim email.';

    public function run(array $params)
    {
        $healthy = true;
        $check = static function (bool $ok, string $label) use (&$healthy): void {
            $healthy = $healthy && $ok;
            CLI::write(($ok ? '[OK] ' : '[GAGAL] ') . $label, $ok ? 'green' : 'red');
        };
        $check(function_exists('sodium_crypto_secretbox'), 'Ekstensi PHP Sodium (PHP CLI ' . PHP_VERSION . ')');
        $check((bool) preg_match('/^[a-f0-9]{64}$/i', config('ComplaintEmail')->receiptKey), 'complaintemail.receiptKey berisi kunci hex 64 karakter');
        $directory = WRITEPATH . 'uploads/complaints';
        while (!is_dir($directory) && dirname($directory) !== $directory) {
            $directory = dirname($directory);
        }
        $check(is_writable($directory), 'Direktori penyimpanan lampiran dapat ditulis');
        try {
            $db = db_connect();
            $db->initialize();
            $schemas = [
                'complaints' => ['id', 'ticket', 'token_hash', 'name', 'mother_name', 'email', 'phone', 'category', 'subject', 'message', 'status', 'attachment', 'attachment_name', 'email_sent', 'source', 'created_at', 'updated_at'],
                'complaint_updates' => ['id', 'complaint_id', 'status', 'message', 'is_internal', 'created_at'],
                'complaint_receipts' => ['id', 'complaint_id', 'token_cipher', 'status', 'attempts', 'created_at', 'available_at', 'locked_at', 'sent_at'],
            ];
            foreach ($schemas as $table => $fields) {
                $exists = $db->tableExists($table);
                $missing = $exists ? array_diff($fields, $db->getFieldNames($table)) : $fields;
                $check($exists && !$missing, 'Skema tabel ' . $table . ($exists && $missing ? ' (kolom belum ada: ' . implode(', ', $missing) . ')' : ''));
            }
        } catch (\Throwable $exception) {
            // Avoid exposing database credentials or complaint data in diagnostic output.
            $check(false, 'Koneksi/pemeriksaan database (' . get_class($exception) . ')');
        }
        CLI::write('Pastikan versi PHP dan ekstensi website di cPanel sama dengan PHP CLI yang diperiksa.');
        return $healthy ? EXIT_SUCCESS : EXIT_ERROR;
    }
}
