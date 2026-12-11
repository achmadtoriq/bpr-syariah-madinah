<?php
namespace App\Libraries;
use App\Models\ComplaintModel;

class ComplaintReceiptQueue
{
    private function key(): string
    {
        $key=config('ComplaintEmail')->receiptKey;
        if (!preg_match('/^[a-f0-9]{64}$/i',$key)) throw new \RuntimeException('Kunci antrean pengaduan belum dikonfigurasi.');
        return hex2bin($key);
    }
    public function enqueue(int $complaintId,string $token): void
    {
        $nonce=random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $cipher=base64_encode($nonce.sodium_crypto_secretbox($token,$nonce,$this->key()));
        db_connect()->table('complaint_receipts')->insert([
            'complaint_id'=>$complaintId,'token_cipher'=>$cipher,'status'=>'pending','attempts'=>0,
            'created_at'=>date('Y-m-d H:i:s'),'available_at'=>date('Y-m-d H:i:s'),
        ]);
    }
    public function deliver(int $id): bool
    {
        $db=db_connect();$now=date('Y-m-d H:i:s');
        $db->table('complaint_receipts')->where('id',$id)->where('status','pending')->where('available_at <=',$now)
            ->update(['status'=>'sending','locked_at'=>$now]);
        if($db->affectedRows()!==1) return false;
        $row=$db->table('complaint_receipts')->where('id',$id)->get()->getRowArray();
        try {
            $raw=base64_decode($row['token_cipher'],true);
            if($raw===false) throw new \RuntimeException('Invalid queue payload');
            $token=sodium_crypto_secretbox_open(substr($raw,SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),substr($raw,0,SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),$this->key());
            $complaint=(new ComplaintModel())->find($row['complaint_id']);
            if(!$complaint || $token===false || !hash_equals($complaint['token_hash'],hash('sha256',$token))) {
                $db->table('complaint_receipts')->where('id',$id)->update(['status'=>'cancelled','token_cipher'=>null]);
                return false;
            }
            $sent=(new ComplaintNotifications())->send($complaint,
                'Pengaduan Anda telah kami terima. Petugas akan memeriksa laporan pada jam layanan. Simpan nomor tiket dan tautan pribadi berikut untuk memantau perkembangannya.',
                base_url('pengaduan/lacak/'.$token));
            if($sent) {
                $db->table('complaint_receipts')->where('id',$id)->update(['status'=>'sent','token_cipher'=>null,'sent_at'=>$now,'locked_at'=>null,'attempts'=>(int)$row['attempts']+1]);
                (new ComplaintModel())->update($complaint['id'],['email_sent'=>true]);
                return true;
            }
        } catch(\Throwable $e) {
            log_message('error','Pengiriman tanda terima pengaduan gagal, antrean {id}.',['id'=>$id]);
        }
        $attempts=(int)$row['attempts']+1;
        $db->table('complaint_receipts')->where('id',$id)->update([
            'status'=>'pending','attempts'=>$attempts,'locked_at'=>null,
            'available_at'=>date('Y-m-d H:i:s',time()+min(3600,60*(2**min($attempts,6)))),
        ]);
        return false;
    }
    public function deliverFor(int $complaintId): bool
    {
        $row=db_connect()->table('complaint_receipts')->where('complaint_id',$complaintId)->get()->getRowArray();
        return $row ? $this->deliver((int)$row['id']) : false;
    }
    public function process(int $limit=25): int
    {
        $db=db_connect();
        $db->table('complaint_receipts')->where('status','sending')->where('locked_at <',date('Y-m-d H:i:s',time()-900))->update(['status'=>'pending','locked_at'=>null]);
        $rows=$db->table('complaint_receipts')->where('status','pending')->where('available_at <=',date('Y-m-d H:i:s'))->orderBy('id')->limit($limit)->get()->getResultArray();
        $sent=0;foreach($rows as $row) $sent+=(int)$this->deliver((int)$row['id']);return $sent;
    }
}
