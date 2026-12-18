<?php

use CodeIgniter\Test\CIUnitTestCase;

final class PublicAccessibilityTest extends CIUnitTestCase
{
    public function testPublicControlsHaveAssociatedLabelsAndUniqueIds(): void
    {
        $docs = [];
        foreach ([1, 2, 3, 4] as $type) {
            $docs[] = ['type' => $type, 'name' => 'Dokumen 2026', 'path' => 'assets/test.pdf'];
        }
        $views = [
            'main/home' => ['articles' => []],
            'main/produk/tabungan' => [],
            'main/produk/deposito' => [],
            'main/produk/pembiayaan' => [],
            'main/berita' => ['articles' => []],
            'main/contact_us' => [],
            'main/tentang_kami/laporan' => ['docs' => $docs],
            'main/tentang_kami/piagam' => ['docs' => $docs],
        ];
        foreach ($views as $view => $data) {
            $dom = new DOMDocument();
            $dom->loadHTML(view($view, $data), LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new DOMXPath($dom);
            $ids = [];
            foreach ($xpath->query('//*[@id]') as $element) {
                $this->assertNotContains($element->getAttribute('id'), $ids, $view . ': duplicate ID');
                $ids[] = $element->getAttribute('id');
            }
            foreach ($xpath->query('//input[not(@type="hidden")]|//textarea|//select') as $control) {
                $id = $control->getAttribute('id');
                $hasLabel = $control->hasAttribute('aria-label') || $control->hasAttribute('aria-labelledby');
                if ($id !== '') {
                    foreach ($dom->getElementsByTagName('label') as $label) {
                        $hasLabel = $hasLabel || $label->getAttribute('for') === $id;
                    }
                }
                $this->assertTrue($hasLabel, $view . ': unlabelled ' . $control->tagName);
            }
        }
    }
}
