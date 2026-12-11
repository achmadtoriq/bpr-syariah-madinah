<?php

namespace App\Controllers;

use App\Models\NewsModel;

class SitemapController extends BaseController
{
    public function index()
    {
        $paths = [
            '', 'profil', 'managemen', 'struktur_organisasi', 'awards',
            'keuangan', 'piagam', 'tabungan', 'deposito', 'pembiayaan',
            'pelayanan', 'galeri', 'berita', 'karir', 'hubungi_kami', 'pengaduan',
        ];

        // Artikel bawaan yang tersedia melalui BeritaController::detail().
        $slugs = [
            'mengenal-akad-mudharabah-wadiah',
            'bprs-madinah-edukasi-simpel',
            'tips-memilih-deposito-syariah',
            'madinah-payment-system-mps',
        ];

        try {
            $articles = (new NewsModel())->select('slug')
                ->where('status', 'published')->findAll();
        } catch (\Throwable $exception) {
            log_message('error', 'Gagal membuat sitemap: {message}', ['message' => $exception->getMessage()]);

            return $this->response->setStatusCode(503)
                ->setHeader('Retry-After', '300')
                ->setBody('Sitemap sementara tidak tersedia.');
        }

        foreach ($articles as $article) {
            if (!empty($article['slug'])) {
                $slugs[] = $article['slug'];
            }
        }

        foreach (array_unique($slugs) as $slug) {
            $paths[] = 'berita/' . rawurlencode($slug);
        }

        $xml = new \DOMDocument('1.0', 'UTF-8');
        $xml->formatOutput = true;
        $urlset = $xml->createElementNS('http://www.sitemaps.org/schemas/sitemap/0.9', 'urlset');
        $xml->appendChild($urlset);

        foreach ($paths as $path) {
            $url = $xml->createElement('url');
            $loc = $xml->createElement('loc');
            $loc->appendChild($xml->createTextNode(base_url($path)));
            $url->appendChild($loc);
            $urlset->appendChild($url);
        }

        return $this->response->setContentType('application/xml', 'UTF-8')
            ->setBody($xml->saveXML());
    }
}
