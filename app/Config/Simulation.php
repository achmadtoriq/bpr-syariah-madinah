<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Simulation extends BaseConfig
{
    // Asumsi simulasi, bukan penetapan tarif produk. Nilai dalam bentuk desimal.
    public float $monthlyFinancingMargin = 0.0175;
    public float $annualDepositReturn = 0.065;
}
