<?php

use App\Libraries\SeoMetadata;
use CodeIgniter\Test\CIUnitTestCase;

final class SeoMetadataTest extends CIUnitTestCase
{
    public function testPublicPagesHaveDistinctMetadataAndCanonicalUrls(): void
    {
        $paths = ['', 'profil', 'managemen', 'struktur_organisasi', 'awards', 'keuangan', 'piagam', 'tabungan', 'deposito', 'pembiayaan', 'pelayanan', 'galeri', 'berita', 'karir', 'hubungi_kami'];
        $titles = $descriptions = [];
        foreach ($paths as $path) {
            $seo = SeoMetadata::build($path);
            $titles[] = $seo['title'];
            $descriptions[] = $seo['description'];
            $this->assertSame(base_url($path), $seo['canonical']);
            $this->assertNotEmpty($seo['structuredData']['@graph']);
        }
        $this->assertCount(count($paths), array_unique($titles));
        $this->assertCount(count($paths), array_unique($descriptions));
    }

    public function testArticleMetadataUsesCanonicalSlugAndRealPublicationDate(): void
    {
        $seo = SeoMetadata::build('berita/42', [
            'canonicalPath' => 'berita/contoh-artikel',
            'article' => ['title' => 'Judul Artikel', 'content' => '<p>Isi &amp; informasi artikel.</p>', 'thumbnail' => 'foto.jpg', 'published_at' => '2026-08-10T10:00:00+07:00'],
        ]);
        $this->assertSame(base_url('berita/contoh-artikel'), $seo['canonical']);
        $this->assertSame('Isi & informasi artikel.', $seo['description']);
        $this->assertSame(base_url('articles/thumbnails/foto.jpg'), $seo['image']);
        $article = array_values(array_filter($seo['structuredData']['@graph'], static fn ($item) => $item['@type'] === 'Article'))[0];
        $this->assertSame('2026-08-10T10:00:00+07:00', $article['datePublished']);
        $this->assertArrayNotHasKey('dateModified', $article);
    }

    public function testPrivatePagesAreNotAdvertisedToSearchOrSocialCrawlers(): void
    {
        $seo = SeoMetadata::build('dashboard', [], true);
        $html = view('layouts/seo', ['seo' => $seo]);
        $this->assertStringContainsString('noindex, nofollow', $html);
        $this->assertStringNotContainsString('application/ld+json', $html);
        $this->assertStringNotContainsString('og:', $html);
    }

    public function testUntrustedArticleTextCannotBreakMetadataMarkup(): void
    {
        $seo = SeoMetadata::build('berita/contoh', ['article' => ['title' => '</script><script>alert(1)</script>', 'content' => '" onload="alert(1)']]);
        $html = view('layouts/seo', ['seo' => $seo]);
        $this->assertStringNotContainsString('</script><script>', $html);
        $this->assertSame(1, substr_count($html, '<script '));
        preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $html, $matches);
        $this->assertIsArray(json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR));
    }
}
