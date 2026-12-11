<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateComplaints extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'ticket' => ['type' => 'VARCHAR', 'constraint' => 40],
            'token_hash' => ['type' => 'VARCHAR', 'constraint' => 64],
            'name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'email' => ['type' => 'VARCHAR', 'constraint' => 254],
            'phone' => ['type' => 'VARCHAR', 'constraint' => 25],
            'category' => ['type' => 'VARCHAR', 'constraint' => 40],
            'subject' => ['type' => 'VARCHAR', 'constraint' => 160],
            'message' => ['type' => 'TEXT'],
            'status' => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'Diterima'],
            'attachment' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'attachment_name' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'email_sent' => ['type' => 'BOOLEAN', 'default' => false],
            'created_at' => ['type' => 'DATETIME'],
            'updated_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('ticket');
        $this->forge->addUniqueKey('token_hash');
        $this->forge->createTable('complaints', true);
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'complaint_id' => ['type' => 'INT', 'unsigned' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 40],
            'message' => ['type' => 'TEXT'],
            'is_internal' => ['type' => 'BOOLEAN', 'default' => false],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('complaint_id');
        $this->forge->addForeignKey('complaint_id', 'complaints', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('complaint_updates', true);
    }

    public function down()
    {
        $this->forge->dropTable('complaint_updates', true);
        $this->forge->dropTable('complaints', true);
    }
}
