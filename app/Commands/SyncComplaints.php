<?php
namespace App\Commands;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Libraries\ComplaintMailbox;
use App\Libraries\ComplaintReceiptQueue;

class SyncComplaints extends BaseCommand
{
    protected $group='Pengaduan';
    protected $name='complaints:sync';
    protected $description='Ambil email pengaduan baru dan kirim tanda terima yang tertunda.';
    protected $usage='complaints:sync [--dry-run] [--receipts-only]';
    protected $options=['--dry-run'=>'Cek koneksi tanpa impor atau mengirim email.','--receipts-only'=>'Proses tanda terima tanpa mengakses IMAP.'];
    public function run(array $params)
    {
        try {
            if (CLI::getOption('dry-run') && CLI::getOption('receipts-only')) throw new \RuntimeException('Gunakan --dry-run atau --receipts-only, bukan keduanya.');
            if (!CLI::getOption('dry-run')) {
                $url = config('App')->baseURL;
                $host = strtolower((string) parse_url($url, PHP_URL_HOST));
                if (parse_url($url, PHP_URL_SCHEME) !== 'https' || in_array($host, ['localhost','127.0.0.1','::1',''], true)) {
                    throw new \RuntimeException('Atur app.baseURL ke URL HTTPS publik website sebelum mengirim balasan otomatis.');
                }
            }
            if(CLI::getOption('receipts-only')) $result=['sent'=>(new ComplaintReceiptQueue())->process()];
            else {
                $sent = CLI::getOption('dry-run') ? 0 : (new ComplaintReceiptQueue())->process();
                $result=(new ComplaintMailbox())->sync((bool)CLI::getOption('dry-run'));
                if (!CLI::getOption('dry-run')) $result['sent']=($result['sent']??0)+$sent;
            }
            CLI::write(json_encode($result,JSON_UNESCAPED_UNICODE));
            return EXIT_SUCCESS;
        } catch(\Throwable $e) {CLI::error($e->getMessage());return EXIT_ERROR;}
    }
}
