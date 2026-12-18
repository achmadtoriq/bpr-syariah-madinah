<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

final class NotFoundResponseTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public function testMissingPageReturnsHtml404InsteadOf500(): void
    {
        $result = $this->get('/seo-verification-missing-page-20261208');
        $result->assertStatus(404);
        $result->assertSee('Halaman tidak ditemukan');
    }

    public function testMissingAjaxPageReturnsJson404(): void
    {
        $result = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])->get('/seo-verification-missing-page-20261208');
        $result->assertStatus(404);
        $result->assertJSONFragment(['message' => 'Halaman tidak ditemukan']);
    }

    public function testControllerThrown404UsesTheSameErrorHandler(): void
    {
        $result = $this->withRoutes([
            ['GET', 'seo-test/missing-article', static function () {
                throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
            }],
        ])->get('/seo-test/missing-article');

        $result->assertStatus(404);
        $result->assertSee('Halaman tidak ditemukan');
    }
}
