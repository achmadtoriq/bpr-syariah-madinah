<?php

use CodeIgniter\Test\CIUnitTestCase;
use Config\Analytics;

final class AnalyticsTest extends CIUnitTestCase
{
    public function testLoadsOnlyOnPublicProductionDomain(): void
    {
        $config = new Analytics();
        $this->assertTrue($config->shouldLoad('production', false, 'bprsmadinahlamongan.co.id'));
        $this->assertTrue($config->shouldLoad('production', false, 'www.bprsmadinahlamongan.co.id'));
        $this->assertFalse($config->shouldLoad('development', false, 'bprsmadinahlamongan.co.id'));
        $this->assertFalse($config->shouldLoad('production', true, 'bprsmadinahlamongan.co.id'));
        $this->assertFalse($config->shouldLoad('production', false, 'localhost'));
        $config->enabled = false;
        $this->assertFalse($config->shouldLoad('production', false, 'bprsmadinahlamongan.co.id'));
        $config->enabled = true;
        $config->measurementId = '"><script>alert(1)</script>';
        $this->assertFalse($config->shouldLoad('production', false, 'bprsmadinahlamongan.co.id'));
    }
}
