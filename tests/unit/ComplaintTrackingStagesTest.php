<?php

use CodeIgniter\Test\CIUnitTestCase;

final class ComplaintTrackingStagesTest extends CIUnitTestCase
{
    public function testSkippedStagesAreCheckedBeforeTheCurrentStage(): void
    {
        foreach (['Diterima' => 0, 'Diverifikasi' => 1, 'Menunggu data pelapor' => 1, 'Diproses' => 2, 'Selesai' => 3] as $status => $current) {
            $html = view('main/complaint_tracking', [
                'complaint' => [
                    'status' => $status, 'category' => 'Tabungan', 'subject' => 'Uji tahapan',
                    'ticket' => 'MDN-TEST', 'created_at' => '2026-12-19 08:00:00',
                    'message' => 'Kronologi pengaduan untuk pengujian.', 'email_sent' => false,
                ],
                // No intermediate status updates: the administrator skipped directly to this status.
                'updates' => [],
            ]);
            $dom = new DOMDocument();
            @$dom->loadHTML($html);
            $xpath = new DOMXPath($dom);
            $stages = $xpath->query('//ol[@aria-label="Tahap penanganan pengaduan"]/li');
            $this->assertCount(4, $stages);
            foreach ($stages as $index => $stage) {
                $this->assertSame($index < $current, str_contains($stage->getAttribute('class'), 'is-done'), $status . ' stage ' . $index);
                $this->assertSame($index === $current, $stage->getAttribute('aria-current') === 'step');
                $this->assertSame($index < $current ? 1 : 0, $xpath->query('.//span[@class="tracking-stage-marker"]/svg', $stage)->length);
            }
        }
    }
}
