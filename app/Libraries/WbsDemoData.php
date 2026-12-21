<?php

namespace App\Libraries;

/** Fictional cases for exercising the complete WBS handling workflow. */
final class WbsDemoData
{
    public function seed(): array
    {
        $db = db_connect();
        $created = [];
        $skipped = 0;
        try {
            $db->transStart();
            foreach ($this->cases() as $index => $case) {
                $ticket = sprintf('WBS-DEMO-%03d', $index + 1);
                if ($db->table('wbs_reports')->where('ticket', $ticket)->countAllResults() > 0) {
                    $skipped++;
                    continue;
                }
                $token = bin2hex(random_bytes(32));
                $start = new \DateTimeImmutable('-' . (7 + $index) . ' days');
                $history = $case['history'];
                unset($case['history']);
                $last = end($history);
                $status = 'Diterima';
                foreach ($history as $event) if (empty($event['internal'])) $status = $event['status'];
                $report = $case + [
                    'ticket' => $ticket, 'token_hash' => hash('sha256', $token),
                    'reporter_name' => null, 'reporter_email' => null, 'reporter_phone' => null,
                    'incident_date' => $start->modify('-1 day')->format('Y-m-d'),
                    'attachment' => null, 'attachment_name' => null, 'status' => $status,
                    'created_at' => $start->format('Y-m-d H:i:s'),
                    'updated_at' => $start->modify('+' . $last['hours'] . ' hours')->format('Y-m-d H:i:s'),
                ];
                if (!$db->table('wbs_reports')->insert($report)) throw new \RuntimeException('Laporan demo belum tersimpan.');
                $id = (int) $db->insertID();
                foreach ($history as $event) {
                    if (!$db->table('wbs_updates')->insert([
                        'report_id' => $id, 'status' => $event['status'], 'message' => $event['message'],
                        'is_internal' => !empty($event['internal']), 'actor' => $event['hours'] === 0 ? 'system' : 'dummy',
                        'created_at' => $start->modify('+' . $event['hours'] . ' hours')->format('Y-m-d H:i:s'),
                    ])) throw new \RuntimeException('Riwayat demo belum tersimpan.');
                }
                $created[] = ['ticket' => $ticket, 'status' => $status, 'tracking_url' => base_url('whistleblowing-system/lacak/' . $token)];
            }
            $db->transComplete();
            if (!$db->transStatus()) throw new \RuntimeException('Transaksi data demo gagal.');
        } catch (\Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }
        return ['created' => $created, 'skipped' => $skipped];
    }

    private function cases(): array
    {
        $received = ['hours' => 0, 'status' => 'Diterima', 'message' => '[DEMO] Laporan telah diterima dan menunggu pemeriksaan pengelola WBS.'];
        return [
            [
                'identity_mode' => 'anonymous', 'category' => 'Suap / gratifikasi',
                'subject' => '[DEMO] Dugaan permintaan imbalan di luar biaya resmi',
                'reported_person' => 'Petugas A (tokoh fiktif)', 'incident_location' => 'Loket simulasi layanan pembiayaan',
                'message' => "DATA FIKTIF UNTUK PENGUJIAN, BUKAN LAPORAN KEJADIAN NYATA.\n\nSaat menanyakan kelengkapan pengajuan pada pukul 10.15, saya diminta menyerahkan uang Rp250.000 agar berkas diprioritaskan. Tidak ada rincian biaya tertulis maupun kuitansi. Saya belum melakukan pembayaran. Mohon pengelola memeriksa kesesuaian biaya dan prosedur layanan pada skenario simulasi ini.",
                'history' => [$received],
            ],
            [
                'identity_mode' => 'confidential', 'reporter_name' => 'Nadia Pramesti (pelapor fiktif)',
                'reporter_email' => 'nadia.demo@example.test', 'category' => 'Benturan kepentingan',
                'subject' => '[DEMO] Klarifikasi hubungan pihak penilai dengan vendor',
                'reported_person' => 'Penilai B dan Vendor Contoh (keduanya fiktif)',
                'incident_location' => 'Ruang rapat simulasi pengadaan',
                'message' => "DATA FIKTIF UNTUK PENGUJIAN, BUKAN LAPORAN KEJADIAN NYATA.\n\nDalam rapat evaluasi pengadaan perlengkapan, seorang penilai meminta agar penawaran Vendor Contoh langsung dipilih. Saya mendengar penilai menyebut adanya hubungan keluarga dengan pemilik vendor tersebut. Saya belum mengetahui apakah hubungan itu telah dinyatakan dalam dokumen benturan kepentingan. Mohon dilakukan klarifikasi berdasarkan catatan rapat simulasi.",
                'history' => [$received,
                    ['hours' => 4, 'status' => 'Diverifikasi', 'message' => '[DEMO] Kelengkapan informasi awal sedang diperiksa. Pengelola akan memverifikasi dokumen terkait sebelum menentukan tindak lanjut.'],
                    ['hours' => 5, 'status' => 'Diverifikasi', 'internal' => true, 'message' => '[DEMO / INTERNAL] Cocokkan daftar peserta, formulir deklarasi kepentingan, dan notulen rapat simulasi. Identitas pelapor tidak dicantumkan pada tanggapan publik.'],
                ],
            ],
            [
                'identity_mode' => 'anonymous', 'category' => 'Kecurangan / fraud',
                'subject' => '[DEMO] Dugaan pencatatan penggantian biaya perjalanan ganda',
                'reported_person' => 'Pegawai C (tokoh fiktif)', 'incident_location' => 'Administrasi simulasi perjalanan dinas',
                'message' => "DATA FIKTIF UNTUK PENGUJIAN, BUKAN LAPORAN KEJADIAN NYATA.\n\nPada rekap penggantian biaya perjalanan, saya menemukan dua pengajuan senilai Rp475.000 dengan tanggal, tujuan perjalanan, dan nomor bukti yang sama. Kedua baris tercantum pada rekap periode yang sama. Saya belum dapat memastikan apakah ini salah input atau pengajuan ganda. Mohon periksa kesesuaian nomor bukti dan status pembayarannya.",
                'history' => [$received,
                    ['hours' => 3, 'status' => 'Diverifikasi', 'message' => '[DEMO] Informasi awal dinilai cukup untuk dilanjutkan ke pemeriksaan.'],
                    ['hours' => 20, 'status' => 'Diproses', 'message' => '[DEMO] Pengelola sedang menelusuri dokumen pendukung dan melakukan klarifikasi. Hasil pemeriksaan akan disampaikan melalui halaman ini.'],
                    ['hours' => 22, 'status' => 'Diproses', 'internal' => true, 'message' => '[DEMO / INTERNAL] Minta salinan rekap simulasi dan cocokkan nomor bukti dengan register pembayaran. Belum ada kesimpulan mengenai dugaan pelanggaran.'],
                ],
            ],
            [
                'identity_mode' => 'confidential', 'reporter_name' => 'Raka Aditya (pelapor fiktif)',
                'reporter_email' => 'raka.demo@example.test', 'category' => 'Pelanggaran kode etik',
                'subject' => '[DEMO] Pengiriman dokumen kerja melalui saluran pribadi',
                'reported_person' => 'Petugas D (tokoh fiktif)', 'incident_location' => 'Unit simulasi administrasi',
                'message' => "DATA FIKTIF UNTUK PENGUJIAN, BUKAN LAPORAN KEJADIAN NYATA.\n\nSaya melihat dokumen kerja simulasi dibagikan ke grup pesan pribadi untuk meminta bantuan pemeriksaan. Saya khawatir cara pengiriman tersebut tidak sesuai prosedur pengelolaan informasi. Tidak ada data nasabah nyata dalam laporan contoh ini. Mohon pengelola menilai prosedur yang digunakan dan memberikan arahan perbaikan.",
                'history' => [$received,
                    ['hours' => 2, 'status' => 'Diverifikasi', 'message' => '[DEMO] Informasi awal telah diperiksa dan diteruskan untuk penelaahan prosedur.'],
                    ['hours' => 24, 'status' => 'Diproses', 'message' => '[DEMO] Klarifikasi serta penelaahan penggunaan saluran komunikasi sedang dilakukan.'],
                    ['hours' => 45, 'status' => 'Diproses', 'internal' => true, 'message' => '[DEMO / INTERNAL] Dalam skenario pengujian, tindak lanjut berupa penghapusan salinan simulasi dan pengarahan penggunaan saluran resmi.'],
                    ['hours' => 48, 'status' => 'Selesai', 'message' => '[DEMO] Pemeriksaan simulasi telah selesai. Perbaikan prosedur komunikasi dan pengarahan kepada unit terkait telah dicatat. Terima kasih atas kepedulian Anda.'],
                ],
            ],
        ];
    }
}
