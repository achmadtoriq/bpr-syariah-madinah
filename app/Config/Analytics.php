<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Analytics extends BaseConfig
{
    public bool $enabled = true;
    public string $measurementId = 'G-SFW0V8Q25M';

    public function shouldLoad(string $environment, bool $private, string $hostname): bool
    {
        return $this->enabled
            && $environment === 'production'
            && !$private
            && in_array(strtolower($hostname), ['bprsmadinahlamongan.co.id', 'www.bprsmadinahlamongan.co.id'], true)
            && preg_match('/^G-[A-Z0-9]+$/', $this->measurementId) === 1;
    }
}
