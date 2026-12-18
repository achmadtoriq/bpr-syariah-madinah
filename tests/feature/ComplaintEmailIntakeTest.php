<?php
use App\Libraries\ComplaintEmailIntake;
use App\Libraries\ComplaintReceiptQueue;
use App\Models\ComplaintModel;
use CodeIgniter\Email\Email;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

final class IntakeMailSpy extends Email
{
    public bool $succeeds=true;
    public array $messages=[];
    public string $capturedBody='';
    public function setMessage($body){$this->capturedBody=(string)$body;return $this;}
    public function send($autoClear=true){$this->messages[]=$this->capturedBody;return $this->succeeds;}
}
final class ComplaintEmailIntakeTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    protected $namespace='App';
    protected $refresh=true;
    private IntakeMailSpy $mail;
    protected function setUp():void
    {
        parent::setUp();
        config('Email')->fromEmail='pengaduan@example.test';
        config('ComplaintEmail')->username='pengaduan@example.test';
        config('ComplaintEmail')->receiptKey=str_repeat('b',64);
        $this->mail=new IntakeMailSpy();\Config\Services::injectMock('email',$this->mail);
    }
    public function testEmailCreatesOneTicketAndOneReceiptWithEncryptedToken():void
    {
        $intake=new ComplaintEmailIntake();$result=$intake->import($this->message('first'));
        $this->assertSame('created',$result['kind']);
        $this->assertSame('duplicate',$intake->import($this->message('first'))['kind']);
        $row=(new ComplaintModel())->find($result['id']);
        $this->assertSame('email',$row['source']);$this->assertSame('pelapor@example.test',$row['email']);
        $this->assertSame(1,(new ComplaintModel())->countAllResults());
        $queue=$this->db->table('complaint_receipts')->get()->getRowArray();
        $this->assertNotEmpty($queue['token_cipher']);
        $this->assertSame(1,(new ComplaintReceiptQueue())->process());
        preg_match('~/pengaduan/lacak/([a-f0-9]{64})~',$this->mail->messages[0],$match);
        $this->assertCount(2,$match);$this->assertSame($row['token_hash'],hash('sha256',$match[1]));
        $this->assertStringNotContainsString($match[1],$queue['token_cipher']);
        $sent=$this->db->table('complaint_receipts')->get()->getRowArray();
        $this->assertSame('sent',$sent['status']);$this->assertNull($sent['token_cipher']);
        $this->assertSame(0,(new ComplaintReceiptQueue())->process());
        $this->assertCount(1,$this->mail->messages);
    }
    public function testAutomatedAndSelfSentMessagesNeverCreateTicketsOrReplies():void
    {
        $cases=[['headers'=>['Auto-Submitted'=>'auto-replied']],['headers'=>['Precedence'=>'bulk']],['email'=>'mailer-daemon@example.test'],['email'=>'pengaduan@example.test'],['headers'=>['Content-Type'=>'multipart/report; report-type=delivery-status']]];
        foreach($cases as $i=>$override){$m=array_replace($this->message('auto'.$i),$override);$this->assertSame('ignored',(new ComplaintEmailIntake())->import($m)['kind']);}
        $this->assertSame(0,(new ComplaintModel())->countAllResults());$this->assertSame(0,(new ComplaintReceiptQueue())->process());$this->assertCount(0,$this->mail->messages);
    }
    public function testFollowUpIsAddedToExistingTicketWithoutAnotherReceipt():void
    {
        $first=(new ComplaintEmailIntake())->import($this->message('first'));
        $ticket=(new ComplaintModel())->find($first['id'])['ticket'];
        $reply=$this->message('reply');$reply['subject']='Re: ['.$ticket.'] Pembaruan pengaduan';$reply['text']='Tambahan data dari pelapor.';
        $result=(new ComplaintEmailIntake())->import($reply);
        $this->assertSame('followup',$result['kind']);$this->assertSame($first['id'],$result['id']);
        $this->assertSame(1,(new ComplaintModel())->countAllResults());
        $this->assertSame(2,$this->db->table('complaint_updates')->countAllResults());
        $this->assertSame(1,$this->db->table('complaint_receipts')->countAllResults());
    }
    public function testSmtpRetryKeepsTheSameSecretAndDoesNotDuplicateTicket():void
    {
        $result=(new ComplaintEmailIntake())->import($this->message('retry'));
        $hash=(new ComplaintModel())->find($result['id'])['token_hash'];$this->mail->succeeds=false;
        $this->assertFalse((new ComplaintReceiptQueue())->deliverFor($result['id']));
        $row=$this->db->table('complaint_receipts')->get()->getRowArray();
        $this->assertSame('pending',$row['status']);$this->assertSame(1,(int)$row['attempts']);
        $this->db->table('complaint_receipts')->where('id',$row['id'])->update(['available_at'=>'2000-01-01 00:00:00']);
        $this->mail->succeeds=true;$this->assertSame(1,(new ComplaintReceiptQueue())->process());
        $this->assertSame($this->mail->messages[0],$this->mail->messages[1]);
        $this->assertSame($hash,(new ComplaintModel())->find($result['id'])['token_hash']);
        $this->assertSame(1,(new ComplaintModel())->countAllResults());
    }
    public function testAttachmentsArePrivateAndUnsupportedFilesAreRejected():void
    {
        $m=$this->message('files');$m['attachments']=[['name'=>'../../bukti.pdf','content'=>"%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF"],['name'=>'virus.php','content'=>'<?php echo 1;']];
        $result=(new ComplaintEmailIntake())->import($m);
        $file=$this->db->table('complaint_email_attachments')->get()->getRowArray();
        $this->assertSame('bukti.pdf',$file['filename']);$this->assertFileExists(WRITEPATH.'uploads/complaints/'.$file['stored_name']);
        $this->assertSame(1,$this->db->table('complaint_email_attachments')->countAllResults());
        $this->assertStringContainsString('1 lampiran tidak disimpan',$this->db->table('complaint_updates')->get()->getRowArray()['message']);
        unlink(WRITEPATH.'uploads/complaints/'.$file['stored_name']);
    }
    private function message(string $id):array
    {
        return ['key'=>hash('sha256',$id),'email'=>'pelapor@example.test','name'=>'Pelapor Contoh','subject'=>'Kendala layanan tabungan','text'=>'Mohon pemeriksaan layanan tabungan saya.','html'=>'','headers'=>[],'attachments'=>[]];
    }
}
