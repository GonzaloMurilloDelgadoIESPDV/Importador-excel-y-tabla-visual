<?php

namespace App\Models;

use CodeIgniter\Model;

class UsuarioModel extends Model 
{
    protected $table = 'usuarios';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'dni', 
        'nombre', 
        'apellido', 
        'email', 
        'contraseña', 
        'telefono', 
        'sexo', 
        'fecha_nacimiento'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'dni'              => 'required|regex_match[/^[0-9]{8}[A-Z]$/]|is_unique[usuarios.dni,id,{id}]',
        
        // Admite letras, tildes, eñes y espacios
        'nombre'           => 'required|regex_match[/^[a-zA-ZáéíóúÁÉÍÓÚñÑ ]+$/]|max_length[50]',
        
        // Expresión idéntica para el apellido que permite espacios intermedios obligatoriamente
        'apellido'         => 'required|regex_match[/^[a-zA-ZáéíóúÁÉÍÓÚñÑ ]+$/]|max_length[50]',
        
        'email'            => 'required|valid_email|is_unique[usuarios.email,id,{id}]',
        'contraseña'       => 'required|min_length[8]',
        'telefono'         => 'required|regex_match[/^[0-9]{9}$/]',
        'sexo'             => 'required|in_list[M,F,O]',
        'fecha_nacimiento' => 'required|valid_date[Y-m-d]',
    ];
}