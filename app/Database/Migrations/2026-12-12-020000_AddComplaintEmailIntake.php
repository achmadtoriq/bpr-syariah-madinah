<?php
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;

class AddComplaintEmailIntake extends Migration
{
    public function up()
    {
        if (!$this->db->fieldExists('source', 'complaints')) {
            $this->forge->addColumn('complaints', ['source'=>['type'=>'VARCHAR','constraint'=>16,'default'=>'website']]);
        }
        $id=['type'=>'INT','unsigned'=>true,'auto_increment'=>true];
        $date=['type'=>'DATETIME'];
        $this->forge->addField([
            'id'=>$id,'account_key'=>['type'=>'VARCHAR','constraint'=>64],
            'uidvalidity'=>['type'=>'VARCHAR','constraint'=>40], 'last_uid'=>['type'=>'BIGINT','unsigned'=>true,'default'=>0],
            'last_sync_at'=>['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('id',true);$this->forge->addUniqueKey('account_key');
        $this->forge->createTable('complaint_mailboxes',true);
        $this->forge->addField([
            'id'=>$id,'dedupe_key'=>['type'=>'VARCHAR','constraint'=>64],
            'complaint_id'=>['type'=>'INT','unsigned'=>true,'null'=>true],
            'disposition'=>['type'=>'VARCHAR','constraint'=>30], 'created_at'=>$date,
        ]);
        $this->forge->addKey('id',true);$this->forge->addUniqueKey('dedupe_key');
        $this->forge->addForeignKey('complaint_id','complaints','id','CASCADE','CASCADE');
        $this->forge->createTable('complaint_email_imports',true);
        $this->forge->addField([
            'id'=>$id,'complaint_id'=>['type'=>'INT','unsigned'=>true],
            'token_cipher'=>['type'=>'TEXT','null'=>true], 'status'=>['type'=>'VARCHAR','constraint'=>16,'default'=>'pending'],
            'attempts'=>['type'=>'INT','default'=>0], 'available_at'=>$date, 'locked_at'=>['type'=>'DATETIME','null'=>true],
            'created_at'=>$date,'sent_at'=>['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('id',true);$this->forge->addUniqueKey('complaint_id');$this->forge->addKey(['status','available_at']);
        $this->forge->addForeignKey('complaint_id','complaints','id','CASCADE','CASCADE');
        $this->forge->createTable('complaint_receipts',true);
        $this->forge->addField([
            'id'=>$id,'complaint_id'=>['type'=>'INT','unsigned'=>true],
            'filename'=>['type'=>'VARCHAR','constraint'=>255], 'stored_name'=>['type'=>'VARCHAR','constraint'=>100],
            'created_at'=>$date,
        ]);
        $this->forge->addKey('id',true);$this->forge->addForeignKey('complaint_id','complaints','id','CASCADE','CASCADE');
        $this->forge->createTable('complaint_email_attachments',true);
    }
    public function down()
    {
        foreach(['complaint_email_attachments','complaint_receipts','complaint_email_imports','complaint_mailboxes'] as $table) $this->forge->dropTable($table,true);
        $this->forge->dropColumn('complaints','source');
    }
}
