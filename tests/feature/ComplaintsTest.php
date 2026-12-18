<?php

use App\Models\ComplaintModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class ComplaintsTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        helper('form');
        config('Email')->fromEmail = '';
        service('cache')->clean();
        \Config\Services::injectMock('throttler', new \CodeIgniter\Throttle\Throttler(service('cache')));
    }

    public function testSubmissionIsStoredAndSecretLinkWorksWithoutEmailTransport(): void
    {
        $result = $this->post('pengaduan', $this->validData());
        $result->assertRedirect();
        $location = $result->response()->getHeaderLine('Location');
        $this->assertMatchesRegularExpression('~/pengaduan/lacak/[a-f0-9]{64}$~', $location);
        $token = basename($location);
        $complaint = (new ComplaintModel())->first();
        $this->assertSame(hash('sha256', $token), $complaint['token_hash']);
        $this->assertSame(0, (int) $complaint['email_sent']);
        $this->assertSame(1, $this->db->table('complaint_updates')->countAllResults());
        $page = $this->get('pengaduan/lacak/' . $token);
        $page->assertStatus(200);
        $page->assertSee($complaint['ticket']);
        $page->assertSee('no-referrer');
        $this->assertStringContainsString('private', $page->response()->getHeaderLine('Cache-Control'));
        $this->assertStringContainsString('no-store', $page->response()->getHeaderLine('Cache-Control'));
        $page->assertDontSee('google-analytics');
    }

    public function testValidationAndHoneypotDoNotCreateTickets(): void
    {
        $data = $this->validData();
        $data['email'] = 'invalid';
        $data['website'] = 'spam';
        $this->post('pengaduan', $data)->assertRedirect();
        $this->assertSame(0, (new ComplaintModel())->countAllResults());
    }

    public function testRepeatedSubmissionsAreLimited(): void
    {
        for ($i = 0; $i < 4; $i++) {
            $this->post('pengaduan', $this->validData())->assertRedirect();
        }
        $this->assertSame(3, (new ComplaintModel())->countAllResults());
    }

    public function testUnsupportedUploadIsRejectedBeforeCreatingTicket(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'complaint-test-');
        file_put_contents($path, '<?php echo "untrusted";');
        $_FILES['attachment'] = ['name' => 'proof.php', 'type' => 'application/x-php', 'size' => filesize($path), 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK];
        try {
            $this->post('pengaduan', $this->validData())->assertRedirect();
            $this->assertSame(0, (new ComplaintModel())->countAllResults());
        } finally {
            unset($_FILES['attachment']);
            unlink($path);
        }
    }

    public function testPublicFormHasCsrfCookieAndAssociatedLabels(): void
    {
        $response = $this->get('pengaduan');
        $response->assertStatus(200);
        $response->assertSee('multipart/form-data');
        $dom = new DOMDocument();
        @$dom->loadHTML($response->response()->getBody());
        $xpath = new DOMXPath($dom);
        foreach ($xpath->query('//form[@id="complaint-form"]//input[not(@type="hidden")]|//form[@id="complaint-form"]//textarea|//form[@id="complaint-form"]//select') as $control) {
            $id = $control->getAttribute('id');
            $this->assertNotSame('', $id);
            $this->assertSame(1, $xpath->query('//label[@for="' . $id . '"]')->length);
        }
        $this->assertTrue($response->response()->hasCookie(config('Security')->cookieName));
    }

    public function testSecretLinkCannotReadInternalUpdatesOrAnotherTicket(): void
    {
        $token = bin2hex(random_bytes(32));
        $model = new ComplaintModel();
        $id = $model->insert(array_diff_key($this->validData(), ['consent' => 1, 'website' => 1]) + [
            'ticket' => 'MDN-TEST-1', 'token_hash' => hash('sha256', $token),
        ], true);
        $this->db->table('complaint_updates')->insert([
            'complaint_id' => $id, 'status' => 'Diterima', 'message' => 'RAHASIA_INTERNAL',
            'is_internal' => 1, 'created_at' => date('Y-m-d H:i:s'),
        ]);
        $this->get('pengaduan/lacak/' . $token)->assertDontSee('RAHASIA_INTERNAL');
        $this->get('pengaduan/lacak/' . str_repeat('f', 64))->assertStatus(404);
        $this->get('pengaduan/lacak/MDN-TEST-1')->assertStatus(404);
    }

    public function testAdminRoutesRequireAuthenticationAndCsrf(): void
    {
        $result = $this->get('admin/pengaduan');
        $result->assertRedirectTo('/login');
        $this->assertSame(0, (new ComplaintModel())->countAllResults());
        $data = $this->validData();
        unset($data[csrf_token()]);
        $rejected = $this->post('pengaduan', $data);
        $rejected->assertRedirect();
        $this->assertStringContainsString('#form-pengaduan', $rejected->response()->getHeaderLine('Location'));
        $this->assertSame(0, (new ComplaintModel())->countAllResults());
        $this->assertStringContainsString('Sesi keamanan', session('complaint_error'));
    }

    public function testTokenRefreshIsNotCachedAndRotatedCookiesSurviveRedirects(): void
    {
        $response = $this->get('pengaduan/csrf');
        $response->assertStatus(200);
        $token = json_decode($response->response()->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(csrf_token(), $token['name']);
        $this->assertSame(csrf_hash(), $token['hash']);
        $this->assertStringContainsString('no-store', $response->response()->getHeaderLine('Cache-Control'));
        $response->assertCookie(config('Security')->cookieName);
        $oldHash = $token['hash'];
        $data = $this->validData();
        $data['email'] = 'invalid';
        $redirect = $this->post('pengaduan', $data);
        $redirect->assertRedirect();
        $redirect->assertCookie(config('Security')->cookieName, csrf_hash());
        $this->assertNotSame($oldHash, csrf_hash());
        $this->assertSame(0, (new ComplaintModel())->countAllResults());
    }

    public function testMismatchedTokenDoesNotStoreComplaintAndPreservesInput(): void
    {
        $data = $this->validData();
        $data[csrf_token()] = 'invalid-token';
        $response = $this->post('pengaduan', $data);
        $response->assertRedirect();
        $response->assertCookie(config('Security')->cookieName, csrf_hash());
        $this->assertSame($data['subject'], session('_ci_old_input')['post']['subject']);
        $this->assertSame(0, (new ComplaintModel())->countAllResults());
    }

    public function testAdminInternalNoteDoesNotChangePublicStatus(): void
    {
        $id = $this->seedComplaint();
        $this->withRoutes([['POST', 'complaint-test/update/(:num)', '\\App\\Controllers\\AdminComplaintsController::update/$1']])
            ->post('complaint-test/update/' . $id, ['status' => 'Selesai', 'visibility' => 'internal', 'message' => 'Catatan internal pengujian'])
            ->assertRedirect();
        $this->assertSame('Diterima', (new ComplaintModel())->find($id)['status']);
        $update = $this->db->table('complaint_updates')->where('complaint_id', $id)->get()->getRowArray();
        $this->assertSame(1, (int) $update['is_internal']);
    }

    public function testAdminPublicResponsePersistsEvenWhenEmailIsUnavailable(): void
    {
        $id = $this->seedComplaint();
        $this->withRoutes([['POST', 'complaint-test/update/(:num)', '\\App\\Controllers\\AdminComplaintsController::update/$1']])
            ->post('complaint-test/update/' . $id, ['status' => 'Diproses', 'visibility' => 'public', 'message' => 'Sedang diperiksa oleh petugas.'])
            ->assertRedirect();
        $this->assertSame('Diproses', (new ComplaintModel())->find($id)['status']);
        $update = $this->db->table('complaint_updates')->where('complaint_id', $id)->get()->getRowArray();
        $this->assertSame(0, (int) $update['is_internal']);
        $this->assertSame('Sedang diperiksa oleh petugas.', $update['message']);
    }

    public function testRotatingTrackingLinkInvalidatesPreviousToken(): void
    {
        $id = $this->seedComplaint();
        $old = (new ComplaintModel())->find($id)['token_hash'];
        $this->withRoutes([['POST', 'complaint-test/rotate/(:num)', '\\App\\Controllers\\AdminComplaintsController::renewLink/$1']])
            ->post('complaint-test/rotate/' . $id)->assertRedirect();
        $this->assertNotSame($old, (new ComplaintModel())->find($id)['token_hash']);
    }

    private function seedComplaint(): int
    {
        return (int) (new ComplaintModel())->insert($this->validData() + [
            'ticket' => 'MDN-TEST-' . bin2hex(random_bytes(4)),
            'token_hash' => hash('sha256', bin2hex(random_bytes(32))), 'status' => 'Diterima',
        ], true);
    }

    private function validData(): array
    {
        return [
            'name' => 'Pelapor Pengujian', 'email' => 'pelapor@example.test', 'phone' => '081234567890',
            'category' => 'Tabungan', 'subject' => 'Transaksi belum tercatat',
            'message' => 'Setoran tabungan pada hari ini belum tercatat. Mohon bantu periksa transaksi saya.',
            'consent' => '1', 'website' => '',
            csrf_token() => csrf_hash(),
        ];
    }
}
