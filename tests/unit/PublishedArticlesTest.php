<?php

use App\Controllers\BeritaController;
use App\Models\NewsModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\CIUnitTestCase;

final class PublishedArticlesTest extends CIUnitTestCase
{
    private function controller(): BeritaController
    {
        return new class extends BeritaController {
            protected function newsModel(): NewsModel
            {
                return new class extends NewsModel {
                    private array $filters = [];
                    public function __construct() {}
                    public function where($key, $value = null) { $this->filters[$key] = $value; return $this; }
                    public function orderBy($field, $order) { return $this; }
                    public function limit($limit) { return $this; }
                    public function findAll(?int $limit = null, int $offset = 0) {
                        $rows = [
                            ['id' => 1, 'slug' => 'berita-publik', 'title' => 'Berita Publik', 'content' => 'Isi publik', 'status' => 'published'],
                            ['id' => 2, 'slug' => 'rahasia-draft', 'title' => 'Draft', 'content' => 'Belum terbit', 'status' => 'draft'],
                        ];
                        $filters = $this->filters;
                        $this->filters = [];
                        return array_values(array_filter($rows, static function ($row) use ($filters) {
                            foreach ($filters as $key => $value) if ($row[$key] != $value) return false;
                            return true;
                        }));
                    }
                    public function first() { return $this->findAll()[0] ?? null; }
                    public function find($id = null) { return $this->where('id', $id)->first(); }
                };
            }
            protected function render(string $view, array $data = [], string $layout = 'layouts/main') { return $data; }
        };
    }

    public function testOnlyPublishedArticlesAppearInListing(): void
    {
        $data = $this->controller()->index();
        $this->assertSame(['berita-publik'], array_column($data['articles'], 'slug'));
    }

    public function testPublishedArticleAliasesPointToSameCanonical(): void
    {
        foreach (['berita-publik', '1'] as $slug) {
            $data = $this->controller()->detail($slug);
            $this->assertSame('berita/berita-publik', $data['canonicalPath']);
            $this->assertSame(['berita-publik'], array_column($data['otherArticles'], 'slug'));
        }
    }

    public function testDraftArticleCannotBeOpenedBySlug(): void
    {
        $this->expectException(PageNotFoundException::class);
        $this->controller()->detail('rahasia-draft');
    }

    public function testDraftArticleCannotBeOpenedById(): void
    {
        $this->expectException(PageNotFoundException::class);
        $this->controller()->detail('2');
    }

    public function testUnknownArticleDoesNotShowDefaultContent(): void
    {
        $this->expectException(PageNotFoundException::class);
        $this->controller()->detail('mengenal-akad-mudharabah-wadiah-salah');
    }
}
