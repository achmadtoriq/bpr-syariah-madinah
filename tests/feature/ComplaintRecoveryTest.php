<?php

use App\Models\ComplaintModel;
use CodeIgniter\Email\Email;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class RecoveryEmailSpy extends Email
{
    public bool $succeeds = true;
    public array $messages = [];
    private string $bodyText = '';
    private string $recipient = '';

    public function setMessage($body)
    {
        $this->bodyText = (string) $body;
        return $this;
    }

    public function setTo($to)
    {
        $this->recipient = (string) $to;
        return $this;
    }

    public function send($autoClear = true)
    {
        $this->messages[] = ['to'=>$this->recipient, 'body'=>$this->bodyText];
        return $this->succeeds;
    }
}

final class ComplaintRecoveryTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $refresh = true;
    private RecoveryEmailSpy $mail;
    private int $id;
    private string $oldToken;

    protected function setUp(): void
    {
        parent::setUp();
        helper('form');
        service('cache')->clean();
        \Config\Services::injectMock('throttler', new \CodeIgniter\Throttle\Throttler(service('cache')));
        config('Email')->fromEmail = 'pengaduan@example.test';
        $this->mail = new RecoveryEmailSpy();
        \Config\Services::injectMock('email', $this->mail);
        $this->oldToken = str_repeat('a',64);
        $this->id = (new ComplaintModel())->insert([
            'ticket'=>'MDN-RECOVERY-001', 'token_hash'=>hash('sha256',$this->oldToken),
            'name'=>'Pelapor Pengujian', 'email'=>'pelapor@example.test', 'phone'=>'081234567890',
            'category'=>'Tabungan', 'subject'=>'Pengujian pemulihan tautan', 'message'=>'Data contoh untuk pengujian.',
            'status'=>'Diproses','email_sent'=>false,
        ],true);
    }

    public function testReplacementLinkIsOnlyEmailedAndOldTokenIsInvalidated(): void
    {
        $response=$this->post('pengaduan/tautan',$this->data());
        $response->assertRedirect();
        $this->assertStringContainsString('#pantau-pengaduan',$response->response()->getHeaderLine('Location'));
        $this->assertCount(1,$this->mail->messages);
        $this->assertSame('pelapor@example.test',$this->mail->messages[0]['to']);
        preg_match('~/pengaduan/lacak/([a-f0-9]{64})~',$this->mail->messages[0]['body'],$match);
        $this->assertCount(2,$match);
        $row=(new ComplaintModel())->find($this->id);
        $this->assertSame(hash('sha256',$match[1]),$row['token_hash']);
        $this->assertSame('Diproses',$row['status']);
        $this->assertSame(1,(new ComplaintModel())->countAllResults());
        $this->assertStringNotContainsString($match[1],$response->response()->getBody());
        $this->assertStringNotContainsString($match[1],session('complaint_recovery_notice'));
        $this->get('pengaduan/lacak/'.$this->oldToken)->assertStatus(404);
        $this->get('pengaduan/lacak/'.$match[1])->assertStatus(200);
    }

    public function testWrongEmailAndUnknownTicketHaveSameReplyWithoutSending(): void
    {
        $data=$this->data();$data['recovery_email']='another@example.test';
        $this->post('pengaduan/tautan',$data)->assertRedirect();
        $first=session('complaint_recovery_notice');
        $data=$this->data();$data['recovery_ticket']='MDN-NOT-FOUND';
        $this->post('pengaduan/tautan',$data)->assertRedirect();
        $this->assertSame($first,session('complaint_recovery_notice'));
        $this->assertCount(0,$this->mail->messages);
        $this->assertSame(hash('sha256',$this->oldToken),(new ComplaintModel())->find($this->id)['token_hash']);
    }

    public function testEmailFailurePreservesTheExistingLink(): void
    {
        $this->mail->succeeds=false;
        $this->post('pengaduan/tautan',$this->data())->assertRedirect();
        $this->assertSame(hash('sha256',$this->oldToken),(new ComplaintModel())->find($this->id)['token_hash']);
        $this->assertSame(0,(int)(new ComplaintModel())->find($this->id)['email_sent']);
        $this->get('pengaduan/lacak/'.$this->oldToken)->assertStatus(200);
    }

    public function testRecoveryRequiresCsrfAndLimitsEmailRequests(): void
    {
        $data=$this->data();unset($data[csrf_token()]);
        $response=$this->post('pengaduan/tautan',$data);
        $response->assertRedirect();
        $this->assertStringContainsString('/pengaduan#pantau-pengaduan',$response->response()->getHeaderLine('Location'));
        $this->assertCount(0,$this->mail->messages);
        for($i=0;$i<5;$i++) $this->post('pengaduan/tautan',$this->data())->assertRedirect();
        $this->assertCount(3,$this->mail->messages);
    }

    private function data(): array
    {
        return ['recovery_ticket'=>'mdn-recovery-001','recovery_email'=>'PELAPOR@example.test','recovery_website'=>'',csrf_token()=>csrf_hash()];
    }
}
