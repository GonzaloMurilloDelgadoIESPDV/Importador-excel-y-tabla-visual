<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateUsuariosTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'auto_increment' => true
            ], 
            'dni' => [
                'type' => 'VARCHAR',
                'constraint' => 9,
            ],
            'nombre' => [
                'type' => 'VARCHAR',
                'constraint' => 50,
            ],
            'apellido' => [
                'type' => 'VARCHAR',
                'constraint' => 50,
            ],
            'email' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
            ],
            'contraseña' => [
                'type' => 'VARCHAR',
                'constraint' => 255,// Para almacenar contraseñas hasheadas
            ],
            'telefono' => [
                'type' => 'INT',
                'constraint' => 9,
                'null' => true,
            ],
            'sexo' => [
                'type' => 'ENUM',
                'constraint' => ['M', 'F', 'O'],
                'null' => true,
            ],
            'fecha_nacimiento' => [
                'type' => 'DATE',
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);

        $this->forge->addUniqueKey('dni');
        $this->forge->addUniqueKey('email');
        $this->forge->addUniqueKey('telefono');

        $this->forge->createTable('usuarios');
    }

    public function down()
    {
        $this->forge->dropTable('usuarios');
    }
}
