<?php

use App\Models\InboxEmailModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class InboxSearchTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $refresh = true;

    public function testSearchFiltersAllRecordsAndKeepsPagination(): void
    {
        $model = new InboxEmailModel();
        for ($i = 1; $i <= 17; $i++) {
            $model->insert($this->email('Kent layanan ' . $i));
        }
        $model->insert($this->email('Informasi deposito'));
        $response = $this->withHeaders(['X-Requested-With'=>'XMLHttpRequest'])->get('inbox?q=kent');
        $response->assertStatus(200);
        $data = json_decode($response->response()->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(17, $data['total']);
        $this->assertCount(15, $data['ids']);
        $this->assertStringNotContainsString('Informasi deposito', $data['html']);
        $this->assertStringNotContainsString('db-sidebar', $data['html']);
        $this->assertStringContainsString('data-inbox-pagination', $data['html']);
        $next = $this->withHeaders(['X-Requested-With'=>'XMLHttpRequest'])->get('inbox?q=kent&page=2');
        $nextData = json_decode($next->response()->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(17, $nextData['total']);
        $this->assertCount(2, $nextData['ids']);
        $this->assertSame([], array_intersect($data['ids'], $nextData['ids']));
    }

    public function testSearchBySenderAndBodyAndClearWithSafeEmptyResults(): void
    {
        $model = new InboxEmailModel();
        $model->insert($this->email('<script>Kent</script>'));
        $model->insert($this->email('Informasi deposito', 'Kent kantor', 'Bantuan nomor 0'));
        foreach (['Kent'=>2, 'Bantuan'=>1, '0'=>1, ''=>2, 'tidak-cocok'=>0] as $query=>$expected) {
            $response = $this->withHeaders(['X-Requested-With'=>'XMLHttpRequest'])->get('inbox?q=' . rawurlencode((string) $query));
            $response->assertStatus(200);
            $data = json_decode($response->response()->getBody(), true, 512, JSON_THROW_ON_ERROR);
            $this->assertSame($expected, $data['total']);
            $this->assertStringNotContainsString('<script>Kent</script>', $data['html']);
            if ($expected === 0) $this->assertStringContainsString('Tidak ada email yang cocok', $data['html']);
        }
    }

    private function email(string $subject, string $sender = 'Customer', string $body = 'Pertanyaan produk'): array
    {
        return ['subject'=>$subject,'sender_name'=>$sender,'sender_email'=>'customer@example.test','body_text'=>$body,'has_attachments'=>0,'is_read'=>0,'received_at'=>'2026-12-12 08:00:00'];
    }
}
