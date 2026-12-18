<?php

use CodeIgniter\Test\CIUnitTestCase;

final class ComplaintMenuTest extends CIUnitTestCase
{
    public function testEnvironmentSwitchControlsPublicNavigation(): void
    {
        helper('complaint');
        $key = 'complaint.menuEnabled';
        $previousEnv = $_ENV[$key] ?? null;
        $previousServer = $_SERVER[$key] ?? null;
        $previousProcess = getenv($key);
        try {
            foreach (['true' => true, 'false' => false] as $value => $expected) {
                $_ENV[$key] = $_SERVER[$key] = $value;
                putenv($key . '=' . $value);
                $this->assertSame($expected, complaint_menu_enabled());
                foreach (['layouts/header' => 2, 'layouts/footer' => 1] as $view => $count) {
                    $dom = new DOMDocument();
                    @$dom->loadHTML(view($view));
                    $xpath = new DOMXPath($dom);
                    $this->assertSame($expected ? $count : 0, $xpath->query('//a[@href="' . base_url('pengaduan') . '"]')->length);
                }
            }
            unset($_ENV[$key], $_SERVER[$key]);
            putenv($key);
            $this->assertTrue(complaint_menu_enabled());
        } finally {
            if ($previousEnv === null) unset($_ENV[$key]); else $_ENV[$key] = $previousEnv;
            if ($previousServer === null) unset($_SERVER[$key]); else $_SERVER[$key] = $previousServer;
            putenv($previousProcess === false ? $key : $key . '=' . $previousProcess);
        }
    }
}
