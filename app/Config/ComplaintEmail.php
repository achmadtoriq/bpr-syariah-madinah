<?php
namespace Config;
use CodeIgniter\Config\BaseConfig;

class ComplaintEmail extends BaseConfig
{
    public string $host = 'mail.bprsmadinahlamongan.co.id';
    public int $port = 993;
    public string $encryption = 'ssl';
    public bool $validateCert = true;
    public string $username = '';
    public string $password = '';
    public string $folder = 'INBOX';
    public string $receiptKey = '';
    public int $batchSize = 25;
}
