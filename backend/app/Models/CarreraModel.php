<?php

namespace App\Models;

use CodeIgniter\Model;

class CarreraModel extends Model
{
    protected $table = 'carreras';
    protected $primaryKey = 'id_carrera';
    protected $returnType = 'array';
    protected $allowedFields = [
        'nombre_carrera', 'clave_carrera'
    ];
}
