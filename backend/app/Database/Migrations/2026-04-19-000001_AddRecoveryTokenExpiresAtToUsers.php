<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddRecoveryTokenExpiresAtToUsers extends Migration
{
    public function up()
    {
        $db = \Config\Database::connect();
        if (! $db->fieldExists('recovery_token_expires_at', 'users')) {
            $this->forge->addColumn('users', [
                'recovery_token_expires_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                    'after' => 'recovery_token',
                ],
            ]);
        }
    }

    public function down()
    {
        $db = \Config\Database::connect();
        if ($db->fieldExists('recovery_token_expires_at', 'users')) {
            $this->forge->dropColumn('users', 'recovery_token_expires_at');
        }
    }
}
