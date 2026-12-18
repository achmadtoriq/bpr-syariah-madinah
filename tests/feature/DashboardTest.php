<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

final class DashboardTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public function testDashboardRequiresAuthentication(): void
    {
        $this->get('dashboard')->assertRedirectTo('/login');
    }

    public function testRecentComplaintContentIsEscapedAndLinksToAdminDetail(): void
    {
        $html = view('dashboard/home', [
            'countImage' => [], 'countArtikel' => [], 'countDocs' => [], 'countManagement' => [],
            'complaintCounts' => [['status' => 'Diterima', 'total' => 1]], 'unreadEmails' => 0,
            'recentComplaints' => [[
                'id' => 42, 'ticket' => 'MDN-TEST', 'subject' => '<script>alert(1)</script>',
                'category' => 'Tabungan', 'status' => 'Diterima', 'created_at' => '2026-12-12 00:00:00',
            ]],
        ]);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('/admin/pengaduan/42', $html);
        $this->assertStringNotContainsString('/pengaduan/lacak/', $html);
        $this->assertStringNotContainsString('Belum ada pengaduan masuk', $html);
    }
    public function testAllAdminSectionsShareNavigationAndRetainModuleAssets(): void
    {
        $sections = [
            'dashboard/home' => 'dashboard',
            'dashboard/complaints/index' => 'admin/pengaduan',
            'dashboard/complaints/detail' => 'admin/pengaduan',
            'dashboard/inbox/index' => 'inbox',
            'dashboard/inbox/detail' => 'inbox',
            'dashboard/upload' => 'upload',
            'dashboard/artikel/main' => 'artikel-list',
            'dashboard/artikel/artikel' => 'artikel-list',
            'dashboard/Dokumen/docsList' => 'docs',
            'dashboard/managemen/main' => 'managemen-list',
        ];
        foreach ($sections as $pageView => $activeUrl) {
            $data = ['pageView' => $pageView, 'title' => 'Admin', 'seo' => [], 'content' => '<main>Module content</main>'];
            $data['header'] = view('layouts/header_dashboard', $data, ['saveData' => false]);
            $html = view('layouts/dashboard', $data, ['saveData' => false]);
            $dom = new DOMDocument();
            $dom->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new DOMXPath($dom);
            $this->assertSame(1, $xpath->query('//aside[contains(@class,"db-sidebar")]')->length, $pageView);
            $this->assertSame(1, $xpath->query('//header[contains(@class,"db-topbar")]')->length, $pageView);
            $this->assertSame(1, $xpath->query('//a[@aria-current="page"]')->length, $pageView);
            $this->assertSame(base_url($activeUrl), $xpath->query('//a[@aria-current="page"]')->item(0)->getAttribute('href'));
            $this->assertSame(1, $xpath->query('//div[contains(@class,"db-workspace")]//main')->length, $pageView);
            $this->assertStringNotContainsString('id="wa-contact-widget"', $html);
            $this->assertStringContainsString('alpinejs', $html);
            if ($pageView === 'dashboard/upload') {
                $this->assertStringContainsString('cropper.min.js', $html);
                $this->assertStringContainsString('select2.min.js', $html);
            }
            if ($pageView === 'dashboard/artikel/artikel') {
                $this->assertStringContainsString('ckeditor5.css', $html);
            }
        }
    }
}
