<?php
namespace App\Libraries;
use Webklex\PHPIMAP\ClientManager;
use Webklex\PHPIMAP\IMAP;

class ComplaintMailbox
{
    public function sync(bool $dryRun=false): array
    {
        $config=config('ComplaintEmail');$smtp=config('Email');
        $password=$config->password;
        if($password==='' && strcasecmp($config->username,$smtp->SMTPUser)===0) $password=$smtp->SMTPPass;
        if($config->username==='' || $password==='') throw new \RuntimeException('Konfigurasi IMAP pengaduan belum lengkap.');
        $lock=fopen(WRITEPATH.'cache/complaint-mailbox.lock','c');
        if(!$lock || !flock($lock,LOCK_EX|LOCK_NB)) return ['busy'=>1];
        $client=null;
        try {
            $client=(new ClientManager())->make(['host'=>$config->host,'port'=>$config->port,'encryption'=>$config->encryption,
                'validate_cert'=>$config->validateCert,'username'=>$config->username,'password'=>$password,'protocol'=>'imap','timeout'=>15]);
            $client->connect();$folder=$client->getFolder($config->folder);
            if(!$folder) throw new \RuntimeException('Folder email pengaduan tidak ditemukan.');
            $status=array_change_key_case($folder->examine(),CASE_LOWER);
            if(!isset($status['uidvalidity'],$status['uidnext'])) throw new \RuntimeException('Server IMAP tidak memberikan identitas UID mailbox.');
            $account=hash('sha256',strtolower($config->host.'|'.$config->username.'|'.$config->folder));
            $db=db_connect();$state=$db->table('complaint_mailboxes')->where('account_key',$account)->get()->getRowArray();
            $changed=$state && $state['uidvalidity']!==(string)$status['uidvalidity'];
            if($dryRun) return ['connection'=>'ok','initialized'=>(bool)$state,'mailbox_reset'=>$changed,'new_available'=>$state && !$changed ? max(0,(int)$status['uidnext']-1-(int)$state['last_uid']) : 0];
            if(!$state || $changed) {
                // First activation/reset watches future messages, not the historical archive.
                $record=['uidvalidity'=>(string)$status['uidvalidity'],'last_uid'=>max(0,(int)$status['uidnext']-1),'last_sync_at'=>date('Y-m-d H:i:s')];
                if($state) $db->table('complaint_mailboxes')->where('id',$state['id'])->update($record);
                else $db->table('complaint_mailboxes')->insert($record+['account_key'=>$account]);
                return ['initialized'=>1,'created'=>0,'sent'=>(new ComplaintReceiptQueue())->process()];
            }
            $cursor=(int)$state['last_uid'];$counts=['created'=>0,'followup'=>0,'ignored'=>0,'duplicate'=>0];
            $messages=$folder->messages()->where('UID',($cursor+1).':*')->setSequence(IMAP::ST_UID)->leaveUnread()->fetchBody(false)->setFetchOrder('asc')->limit(max(1,min(100,$config->batchSize)))->get();
            foreach($messages as $messageKey => $message) {
                $uid=(int)(string)$message->getUid();if($uid<=$cursor) continue;
                $from=$message->getFrom()[0]??null;
                $email=$from ? (string)$from->mail : '';
                $messageId=trim((string)$message->getMessageId());
                $key=hash('sha256',$account.'|'.strtolower($email).'|'.($messageId!==''?'mid:'.$messageId:'uid:'.$status['uidvalidity'].':'.$uid));
                $headers=[];foreach(['auto-submitted','precedence','list-id','content-type'] as $name) {
                    $value=(string)$message->getHeader()->get($name);if($value!=='') $headers[$name]=$value;
                }
                $attachments=[];
                $oversized=(int)$message->getSize()>20*1024*1024;
                if(!$oversized) {
                    $message->parseBody();
                    foreach($message->getAttachments() as $attachment) $attachments[]=['name'=>(string)$attachment->getName(),'content'=>(string)$attachment->getContent()];
                }
                $result=(new ComplaintEmailIntake())->import(['key'=>$key,'email'=>$email,'name'=>$from?(string)$from->personal:'',
                    'subject'=>(string)$message->getSubject(),'text'=>$oversized ? 'Email diterima dengan ukuran lebih dari 20 MB. Petugas perlu memeriksa isi dan lampiran pada mailbox pengaduan asli.' : (string)$message->getTextBody(),'html'=>$oversized ? '' : (string)$message->getHTMLBody(),
                    'headers'=>$headers,'attachments'=>$attachments]);
                $counts[$result['kind']]++;
                unset($messages[$messageKey]);
                $cursor=$uid;
                $db->table('complaint_mailboxes')->where('id',$state['id'])->update(['last_uid'=>$cursor,'last_sync_at'=>date('Y-m-d H:i:s')]);
            }
            $db->table('complaint_mailboxes')->where('id',$state['id'])->update(['last_sync_at'=>date('Y-m-d H:i:s')]);
            $counts['sent']=(new ComplaintReceiptQueue())->process();return $counts;
        } catch(\Throwable $e) {
            log_message('error','Sinkronisasi IMAP pengaduan gagal ({type}).',['type'=>get_class($e)]);
            throw new \RuntimeException('Sinkronisasi email pengaduan gagal. Periksa koneksi, sertifikat, dan kredensial IMAP di konfigurasi.');
        } finally {
            if($client) {try{$client->disconnect();}catch(\Throwable $e){}}
            flock($lock,LOCK_UN);fclose($lock);
        }
    }
}
