<?php
namespace App\Libraries;
use App\Models\ComplaintModel;

/** Converts a normalized mailbox message into a ticket or a follow-up exactly once. */
class ComplaintEmailIntake
{
    public function import(array $mail): array
    {
        $db=db_connect();
        if($db->table('complaint_email_imports')->where('dedupe_key',$mail['key'])->countAllResults()) return ['kind'=>'duplicate'];
        $sender=strtolower(trim($mail['email']??''));
        $headers=array_change_key_case($mail['headers']??[],CASE_LOWER);
        $auto=strtolower(trim($headers['auto-submitted']??''));
        $ignored=!filter_var($sender,FILTER_VALIDATE_EMAIL)
            || in_array($sender,[strtolower(config('ComplaintEmail')->username),strtolower(config('Email')->fromEmail)],true)
            || ($auto!=='' && $auto!=='no') || isset($headers['list-id'])
            || preg_match('/bulk|list|junk/i',$headers['precedence']??'')
            || preg_match('/mailer-daemon|postmaster|no-?reply/i',strstr($sender,'@',true)?:'')
            || str_contains(strtolower($headers['content-type']??''),'multipart/report');
        $files=[];
        $db->transBegin();
        try {
            $ok=$db->table('complaint_email_imports')->insert(['dedupe_key'=>$mail['key'],'disposition'=>$ignored?'ignored':'processing','created_at'=>date('Y-m-d H:i:s')]);
            if(!$ok) throw new \RuntimeException('Could not reserve message');
            $importId=$db->insertID();
            if($ignored) {$db->transCommit();return ['kind'=>'ignored'];}
            $body=trim((string)($mail['text']??''));
            if($body==='') {
                $html=preg_replace('~<(br\s*/?|/p|/div|/li)>~i',"\n",(string)($mail['html']??''));
                $body=trim(html_entity_decode(strip_tags($html),ENT_QUOTES|ENT_HTML5,'UTF-8'));
            }
            $body=mb_strcut(str_replace("\0",'',$body),0,60000,'UTF-8');
            if($body==='') $body='Email diterima tanpa isi teks. Periksa lampiran atau hubungi pelapor untuk melengkapi pengaduan.';
            $subject=mb_substr(trim((string)($mail['subject']??'')),0,160) ?: 'Pengaduan melalui email';
            $existing=null;
            if(preg_match('/\b(MDN-[A-Z0-9-]{6,36})\b/i',$subject,$match)) {
                $existing=(new ComplaintModel())->where('ticket',strtoupper($match[1]))->where('LOWER(email)',$sender)->first();
            }
            if($existing) {
                $id=(int)$existing['id'];$kind='followup';
            } else {
                $token=bin2hex(random_bytes(32));
                $id=(int)(new ComplaintModel())->insert([
                    'ticket'=>'MDN-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(5))),
                    'token_hash'=>hash('sha256',$token),'source'=>'email',
                    'name'=>mb_substr(trim($mail['name']??'') ?: $sender,0,120), 'email'=>$sender, 'phone'=>'',
                    'category'=>'Lainnya','subject'=>$subject,'message'=>$body,'status'=>'Diterima','email_sent'=>false,
                ],true);
                if(!$id) throw new \RuntimeException('Could not create ticket');
                (new ComplaintReceiptQueue())->enqueue($id,$token);
                $kind='created';
            }
            $skipped=0;$saved=0;
            foreach($mail['attachments']??[] as $attachment) {
                $content=(string)($attachment['content']??'');
                $filename=mb_substr(basename(str_replace('\\','/',(string)($attachment['name']??'lampiran'))),0,255);
                $ext=strtolower(pathinfo($filename,PATHINFO_EXTENSION));
                $types=['pdf'=>'application/pdf','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png'];
                if($saved>=5 || strlen($content)>5*1024*1024 || !isset($types[$ext]) || (new \finfo(FILEINFO_MIME_TYPE))->buffer($content)!==$types[$ext]) {$skipped++;continue;}
                $stored=bin2hex(random_bytes(16)).'.'.$ext;
                $dir=WRITEPATH.'uploads/complaints/';
                if(!is_dir($dir)) mkdir($dir,0700,true);
                if(file_put_contents($dir.$stored,$content)===false) throw new \RuntimeException('Could not save evidence');
                $files[]=$dir.$stored;chmod($dir.$stored,0600);
                $db->table('complaint_email_attachments')->insert(['complaint_id'=>$id,'filename'=>$filename,'stored_name'=>$stored,'created_at'=>date('Y-m-d H:i:s')]);
                $saved++;
            }
            $note=$existing ? 'Tambahan informasi dari email pelapor:'."\n\n".$body : 'Pengaduan dari email telah diterima dan menunggu pemeriksaan petugas.';
            if($skipped) $note.="\nSebanyak {$skipped} lampiran tidak disimpan (batas 5 berkas PDF/JPG/PNG, maksimal 5 MB per berkas). Berkas asli tetap ada di email.";
            $db->table('complaint_updates')->insert(['complaint_id'=>$id,'status'=>$existing['status']??'Diterima','message'=>$note,'is_internal'=>0,'created_at'=>date('Y-m-d H:i:s')]);
            $db->table('complaint_email_imports')->where('id',$importId)->update(['complaint_id'=>$id,'disposition'=>$kind]);
            if(!$db->transStatus()) throw new \RuntimeException('Import transaction failed');
            $db->transCommit();return ['kind'=>$kind,'id'=>$id];
        } catch(\Throwable $e) {
            $db->transRollback();foreach($files as $file) if(is_file($file)) unlink($file);
            if($db->table('complaint_email_imports')->where('dedupe_key',$mail['key'])->countAllResults()) return ['kind'=>'duplicate'];
            throw new \RuntimeException('Pengaduan email belum dapat disimpan.',0,$e);
        }
    }
}
