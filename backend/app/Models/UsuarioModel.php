<?php

namespace App\Models;

use CodeIgniter\Model;

class UsuarioModel extends Model
{
    protected $table = 'usuarios';
    protected $primaryKey = 'id_usuario';
    protected $returnType = 'array';
    protected $allowedFields = [
        'nombre', 'apellidos', 'correo', 'usuario', 'contrasena', 'id_rol', 'activo', 'created_at', 'updated_at'
    ];
}
