<?php

namespace App\Libraries;

final class SeoMetadata
{
    public static function articleImage(?string $thumbnail): string
    {
        if (empty($thumbnail)) {
            return base_url('assets/rumah_bprs.jpg');
        }
        if (preg_match('~^https?://~i', $thumbnail)) {
            return $thumbnail;
        }

        return base_url(str_contains($thumbnail, '/') ? ltrim($thumbnail, '/') : 'articles/thumbnails/' . $thumbnail);
    }

    public static function build(string $path, array $data = [], bool $private = false): array
    {
        $pages = [
            '' => ['Bank Syariah di Lamongan | BPRS Madinah', 'Kenali BPRS Madinah Lamongan: tabungan syariah, deposito mudharabah, dan pembiayaan untuk kebutuhan pribadi serta usaha. Hubungi kantor kami.'],
            'profil' => ['Profil Perusahaan | BPRS Madinah Lamongan', 'Kenali profil, sejarah, visi, dan misi BPRS Madinah Lamongan dalam menyediakan layanan perbankan syariah bagi masyarakat.'],
            'managemen' => ['Manajemen Perusahaan | BPRS Madinah Lamongan', 'Informasi jajaran manajemen BPRS Madinah Lamongan dan pengelolaan perusahaan dalam memberikan layanan perbankan syariah.'],
            'struktur_organisasi' => ['Struktur Organisasi | BPRS Madinah Lamongan', 'Lihat struktur organisasi BPRS Madinah Lamongan serta susunan pengurus dan fungsi dalam perusahaan.'],
            'awards' => ['Penghargaan | BPRS Madinah Lamongan', 'Dokumentasi penghargaan dan pencapaian BPRS Madinah Lamongan dalam pengembangan layanan perbankan syariah.'],
            'keuangan' => ['Laporan Keuangan | BPRS Madinah Lamongan', 'Akses laporan keuangan dan informasi publikasi BPRS Madinah Lamongan untuk mengetahui perkembangan kinerja perusahaan.'],
            'piagam' => ['Piagam dan Dokumen Audit | BPRS Madinah Lamongan', 'Informasi piagam dan dokumen audit yang dipublikasikan oleh BPRS Madinah Lamongan.'],
            'tabungan' => ['Tabungan Syariah di Lamongan | BPRS Madinah', 'Temukan pilihan tabungan syariah BPRS Madinah Lamongan. Pelajari akad, manfaat, persyaratan, dan cara pembukaan rekening.'],
            'deposito' => ['Deposito Syariah di Lamongan | BPRS Madinah', 'Pelajari deposito mudharabah BPRS Madinah Lamongan, pilihan tenor, persyaratan penempatan dana, dan simulasi estimasi bagi hasil.'],
            'pembiayaan' => ['Pembiayaan Syariah di Lamongan | BPRS Madinah', 'Kenali pembiayaan syariah BPRS Madinah Lamongan untuk kebutuhan usaha dan pribadi. Lihat pilihan akad, persyaratan, serta simulasi angsuran.'],
            'pelayanan' => ['Layanan Perbankan Syariah | BPRS Madinah Lamongan', 'Informasi layanan BPRS Madinah Lamongan untuk membantu kebutuhan transaksi dan pengelolaan keuangan nasabah.'],
            'galeri' => ['Galeri Kegiatan | BPRS Madinah Lamongan', 'Dokumentasi kegiatan BPRS Madinah Lamongan, pengembangan SDI, serta program inklusi dan literasi keuangan syariah.'],
            'berita' => ['Berita dan Edukasi Syariah | BPRS Madinah Lamongan', 'Baca berita kegiatan, informasi layanan, dan artikel edukasi perbankan syariah dari BPRS Madinah Lamongan.'],
            'karir' => ['Karir dan Lowongan Kerja | BPRS Madinah Lamongan', 'Lihat informasi karir, lowongan kerja, persyaratan, dan proses rekrutmen yang dipublikasikan BPRS Madinah Lamongan.'],
            'hubungi_kami' => ['Alamat dan Kontak | BPRS Madinah Lamongan', 'Hubungi BPRS Madinah Lamongan. Temukan alamat kantor, nomor telepon, WhatsApp, email, jam layanan, dan petunjuk lokasi.'],
            'whistleblowing-system' => ['Whistleblowing System | BPRS Madinah', 'Saluran khusus pelaporan dugaan pelanggaran di lingkungan BPRS Madinah.'],
            'pengaduan' => ['Pengaduan Nasabah | BPRS Madinah Lamongan', 'Sampaikan pengaduan layanan BPRS Madinah melalui formulir online. Ikuti perkembangan penanganan melalui tautan pribadi yang diberikan kepada Anda.'],
        ];

        $path = trim($data['canonicalPath'] ?? $path, '/');
        [$title, $description] = $pages[$path] ?? [
            $data['title'] ?? 'BPRS Madinah Lamongan',
            'Informasi dan layanan perbankan syariah BPRS Madinah Lamongan.',
        ];
        $article = $data['article'] ?? null;
        if ($article) {
            $title = ($article['clean_title'] ?? $article['title']) . ' | BPRS Madinah';
            $text = html_entity_decode(strip_tags($article['clean_content'] ?? $article['content'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $text = trim(preg_replace('/\s+/u', ' ', $text));
            $description = $text === '' ? 'Baca ' . ($article['clean_title'] ?? $article['title']) . ' di BPRS Madinah Lamongan.' : mb_strimwidth($text, 0, 160, '…', 'UTF-8');
        }

        $canonical = base_url($path);
        $home = base_url();
        $organization = $home . '#organization';
        $image = self::articleImage($article['thumbnail'] ?? null);

        $graph = [[
            '@type' => 'BankOrCreditUnion', '@id' => $organization,
            'name' => 'PT BPRS Madinah Lamongan', 'url' => $home,
            'logo' => base_url('assets/madinah.webp'), 'image' => base_url('assets/rumah_bprs.jpg'),
            'telephone' => '+62322314999', 'email' => 'bank.madinah@gmail.com',
            'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'Jl. Lamongrejo No.77, Krajan, Jetis', 'addressLocality' => 'Lamongan', 'addressRegion' => 'Jawa Timur', 'postalCode' => '62214', 'addressCountry' => 'ID'],
        ], [
            '@type' => 'WebSite', '@id' => $home . '#website', 'url' => $home,
            'name' => 'BPRS Madinah Lamongan', 'inLanguage' => 'id-ID',
            'publisher' => ['@id' => $organization],
        ], [
            '@type' => 'WebPage', '@id' => $canonical . '#webpage', 'url' => $canonical,
            'name' => $title, 'description' => $description, 'inLanguage' => 'id-ID',
            'isPartOf' => ['@id' => $home . '#website'],
        ]];

        if ($path !== '') {
            $items = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => $home]];
            if ($article) {
                $items[] = ['@type' => 'ListItem', 'position' => 2, 'name' => 'Berita', 'item' => base_url('berita')];
            }
            $items[] = ['@type' => 'ListItem', 'position' => count($items) + 1, 'name' => explode(' | ', $title)[0], 'item' => $canonical];
            $graph[] = ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
        }
        if ($article) {
            $schema = [
                '@type' => 'Article', '@id' => $canonical . '#article',
                'headline' => $article['clean_title'] ?? $article['title'],
                'description' => $description, 'image' => [$image], 'inLanguage' => 'id-ID',
                'mainEntityOfPage' => ['@id' => $canonical . '#webpage'],
                'publisher' => ['@id' => $organization],
            ];
            // Identitas penulis menggunakan data yang juga ditampilkan pada artikel.
            if (!empty($article['user_id']) && !is_numeric($article['user_id'])) {
                $schema['author'] = ['@type' => 'Organization', 'name' => (string) $article['user_id']];
            }
            foreach (['published_at' => 'datePublished', 'updated_at' => 'dateModified'] as $field => $property) {
                if (!empty($article[$field]) && strtotime($article[$field]) !== false) {
                    $schema[$property] = (new \DateTimeImmutable($article[$field], new \DateTimeZone(config('App')->appTimezone)))->format(DATE_ATOM);
                }
            }
            $graph[] = $schema;
        }

        return compact('title', 'description', 'canonical', 'image') + [
            'type' => $article ? 'article' : 'website', 'private' => $private,
            'structuredData' => $private ? null : ['@context' => 'https://schema.org', '@graph' => $graph],
        ];
    }
}
