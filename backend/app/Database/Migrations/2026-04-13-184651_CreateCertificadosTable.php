<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCertificadosTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            // Inscrição no evento que originou o certificado
            // (inscricoes_eventos já carrega usuario_id + evento_id)
            'inscricao_evento_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            // Desnormalizado para queries diretas sem JOIN
            'usuario_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'evento_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            // Código único para validação/autenticidade do certificado
            'codigo_certificado' => [
                'type'       => 'VARCHAR',
                'constraint' => '64',
            ],
            // Carga horária declarada no certificado (em horas)
            'carga_horaria' => [
                'type'       => 'SMALLINT',
                'unsigned'   => true,
                'null'       => true,
            ],
            'data_emissao' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'deleted_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);

        // Um certificado por inscrição (evita duplicata)
        $this->forge->addUniqueKey('inscricao_evento_id');

        // Código de verificação deve ser globalmente único
        $this->forge->addUniqueKey('codigo_certificado');

        $this->forge->addForeignKey('inscricao_evento_id', 'inscricoes_eventos', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('usuario_id', 'users', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('evento_id', 'eventos', 'id', 'RESTRICT', 'CASCADE');

        $this->forge->createTable('certificados');
    }

    public function down()
    {
        $this->forge->dropTable('certificados');
    }
}
